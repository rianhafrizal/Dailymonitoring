<?php
// app/Http/Controllers/ConstraintController.php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Constraint;
use App\Models\DailyTarget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ConstraintController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $status = $request->get('status');
        $filters = [
            'status' => $request->get('status', 'open'),
            'severity' => $request->get('severity'),
            'category' => $request->get('category'),
            'project_id' => $request->get('project_id')
        ];

        // Jika foreman, filter by foreman_id
        if (Auth::user()->role == 'foreman') {
            $filters['foreman_id'] = Auth::id();
        }

        // Gunakan method yang sudah diperbaiki (tanpa deleted_at)
        $constraints = Constraint::getAllWithRelations($filters);

        $projects = DB::select("SELECT id, name, code FROM projects WHERE status = 'active'");

        $stats = Constraint::getTimnessStats($filters);
        $severityStats = Constraint::getSeverityDistribution($filters);

        return view('constraints.index', compact(
            'constraints',
            'projects',
            'stats',
            'severityStats'
        ) + $filters);
    }

    /**
     * Show form to create constraint for a specific target
     */
    public function createFromTarget($targetId)
    {
        // Ambil data target menggunakan query builder (tetap di controller karena spesifik)
        $target = DB::selectOne("
            SELECT 
                dt.*,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                p.name as project_name,
                p.code as project_code,
                u.name as foreman_name,
                u.id as foreman_id
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            WHERE dt.id = ?
        ", [$targetId]);

        if (!$target) {
            abort(404, 'Target tidak ditemukan');
        }

        // Cek authorization
        if (Auth::user()->role == 'foreman' && Auth::id() != $target->foreman_id) {
            abort(403, 'Anda tidak diizinkan melaporkan kendala untuk target ini');
        }

        // Ambil data kategori dan severity dari model (constants)
        $categories = Constraint::CATEGORIES;
        $severities = Constraint::SEVERITIES;

        return view('constraints.create', compact('target', 'categories', 'severities'));
    }

    /**
     * Store a newly created constraint
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'daily_target_id' => 'required|exists:daily_targets,id',
            'category' => 'required|in:' . implode(',', array_keys(Constraint::CATEGORIES)),
            'description' => 'required|string|min:5',
            'severity' => 'required|in:' . implode(',', array_keys(Constraint::SEVERITIES))
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        DB::beginTransaction();

        try {
            // Simpan constraint
            $constraintId = Constraint::createConstraint($request->all());

            // Update status target (panggil model)
            DailyTarget::updateStatus($request->daily_target_id);

            DB::commit();

            return redirect()->route('dashboard')
                ->with('success', 'Kendala berhasil dilaporkan');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Gagal melaporkan kendala: ' . $e->getMessage())
                ->withInput();
        }
    }


    /**
     * Display the specified constraint
     */
    public function show($id)
    {
        $constraint = Constraint::getWithRelations($id);

        if (!$constraint) {
            abort(404, 'Kendala tidak ditemukan');
        }

        return view('constraints.show', compact('constraint'));
    }

    /**
     * Show form to edit constraint
     */
    public function edit($id)
    {
        $constraint = Constraint::find($id);

        if (!$constraint) {
            abort(404, 'Kendala tidak ditemukan');
        }

        // Only admin/engineer can edit
        if (!in_array(Auth::user()->role, ['admin', 'engineer'])) {
            abort(403, 'Unauthorized');
        }

        $categories = Constraint::CATEGORIES;
        $severities = Constraint::SEVERITIES;

        return view('constraints.edit', compact('constraint', 'categories', 'severities'));
    }

    /**
     * Update the specified constraint
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'category' => 'required|in:' . implode(',', array_keys(Constraint::CATEGORIES)),
            'description' => 'required|string',
            'severity' => 'required|in:' . implode(',', array_keys(Constraint::SEVERITIES)),
            'status' => 'required|in:' . implode(',', array_keys(Constraint::STATUSES))
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        Constraint::updateConstraint($id, $request->all());

        return redirect()->route('constraints.show', $id)
            ->with('success', 'Kendala berhasil diupdate');
    }

    /**
     * Show form to resolve constraint
     */
    public function resolve($id)
    {
        $constraint = Constraint::getWithRelations($id);

        if (!$constraint) {
            abort(404, 'Kendala tidak ditemukan');
        }

        return view('constraints.resolve', compact('constraint'));
    }

    /**
     * Mark constraint as resolved
     */
    // Di method markResolved, setelah update constraint
    public function markResolved(Request $request, $id)
    {
        DB::beginTransaction();

        try {
            // Mark constraint as resolved
            Constraint::markAsResolved($id, $request->resolution, Auth::id());

            // Get target ID
            $constraint = DB::selectOne("
            SELECT daily_target_id FROM constraints WHERE id = ?
        ", [$id]);

            // 🔄 UPDATE STATUS TARGET (OTOMATIS)
            DailyTarget::updateStatus($constraint->daily_target_id);

            DB::commit();
            $target = DB::selectOne("
                    SELECT u.id as foreman_id, u.name as foreman_name
                    FROM daily_targets dt
                    JOIN users u ON dt.foreman_id = u.id
                    WHERE dt.id = ?
                ", [$constraint->daily_target_id]);

            // Log untuk notifikasi (bisa diintegrasikan dengan sistem notifikasi)
            $this->logInfo(
                'notification',
                'constraint_resolved',
                "Kendala pada target {$constraint->daily_target_id} telah diselesaikan oleh " . Auth::user()->name,
                [
                    'foreman_id' => $target->foreman_id,
                    'foreman_name' => $target->foreman_name,
                    'constraint_id' => $id,
                    'resolution' => $request->resolution
                ]
            );

            // Update progress activity - karena status target bisa berubah
            $constraint = DB::selectOne("
        SELECT dt.activity_id 
        FROM constraints c
        JOIN daily_targets dt ON c.daily_target_id = dt.id
        WHERE c.id = ?
    ", [$id]);

            if ($constraint) {
                Activity::updateProgress($constraint->activity_id);
            }

            return redirect()->route('constraints.show', $id)
                ->with('success', 'Kendala berhasil diselesaikan');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Remove the specified constraint
     */
    public function destroy($id)
    {
        Constraint::deleteConstraint($id);

        return redirect()->route('dashboard')
            ->with('success', 'Kendala berhasil dihapus');
    }

    /**
     * API: Get constraint statistics for dashboard
     */
    public function apiStatistics(Request $request)
    {
        $filters = [
            'project_id' => $request->get('project_id'),
            'foreman_id' => $request->get('foreman_id')
        ];

        $categoryStats = Constraint::getCategoryStats($filters);
        $severityStats = Constraint::getSeverityStats($filters);
        $avgResolutionTime = Constraint::getAvgResolutionTime($filters);

        return response()->json([
            'success' => true,
            'data' => [
                'categories' => $categoryStats,
                'severities' => $severityStats,
                'avg_resolution_days' => round($avgResolutionTime, 1)
            ]
        ]);
    }
}
