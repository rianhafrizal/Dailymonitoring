<?php
// app/Http/Controllers/DailyTargetController.php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class DailyTargetController extends Controller
{
    use LogsActivity;
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Method khusus untuk search/filter (GET)
     * Menangani URL: /daily-targets/search?date=2026-03-03&project_id=1&foreman_id=2
     */
    public function search(Request $request)
    {
        // Ambil parameter dari URL
        $date = $request->get('date', date('Y-m-d'));
        $projectId = $request->get('project_id');
        $foremanId = $request->get('foreman_id');
        $status = $request->get('status');
        $activityId = $request->get('activity_id');

        // Log untuk debugging
        \Log::info('Search daily targets', [
            'date' => $date,
            'project_id' => $projectId,
            'foreman_id' => $foremanId,
            'status' => $status,
            'activity_id' => $activityId
        ]);

        // Query builder dengan DB raw
        $sql = "
            SELECT 
                dt.*,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                p.name as project_name,
                p.code as project_code,
                u.name as foreman_name,
                da.id as report_id,
                da.actual_qty,
                da.progress_percent
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE 1=1
        ";

        $params = [];

        // Filter berdasarkan tanggal
        if ($date) {
            $sql .= " AND dt.target_date = ?";
            $params[] = $date;
        }

        // Filter berdasarkan proyek
        if ($projectId) {
            $sql .= " AND p.id = ?";
            $params[] = $projectId;
        }

        // Filter berdasarkan foreman
        if ($foremanId) {
            $sql .= " AND u.id = ?";
            $params[] = $foremanId;
        }

        // Filter berdasarkan status
        if ($status) {
            $sql .= " AND dt.status = ?";
            $params[] = $status;
        }

        // Filter berdasarkan aktivitas
        if ($activityId) {
            $sql .= " AND a.id = ?";
            $params[] = $activityId;
        }

        // Filter berdasarkan role (foreman hanya bisa lihat target sendiri)
        if (Auth::user()->role == 'foreman') {
            $sql .= " AND dt.foreman_id = ?";
            $params[] = Auth::id();
        }

        $sql .= " ORDER BY dt.target_date DESC, p.name, a.code";

        $targets = DB::select($sql, $params);

        // Ambil data untuk dropdown filter
        $projects = DB::select("SELECT id, code, name FROM projects WHERE status = 'active' ORDER BY code");
        $foremen = DB::select("SELECT id, name FROM users WHERE role = 'foreman' ORDER BY name");
        $activities = DB::select("
            SELECT a.id, a.code, a.name, p.code as project_code 
            FROM activities a
            JOIN projects p ON a.project_id = p.id
            WHERE a.status != 'completed'
            ORDER BY p.code, a.code
        ");

        return view('daily-targets.index', compact(
            'targets',
            'projects',
            'foremen',
            'activities',
            'date',
            'projectId',
            'foremanId',
            'status',
            'activityId'
        ));
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $date = $request->get('date', date('Y-m-d'));

        if ($user->role == 'foreman') {
            $targets = DB::select("
                SELECT dt.*, a.name as activity_name, a.code as activity_code, a.unit,
                       p.name as project_name, da.id as has_report, da.actual_qty, da.progress_percent
                FROM daily_targets dt
                JOIN activities a ON dt.activity_id = a.id
                JOIN projects p ON a.project_id = p.id
                LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
                WHERE dt.foreman_id = ? AND dt.target_date = ?
                ORDER BY a.code
            ", [$user->id, $date]);
        } else {
            $projectId = $request->get('project_id');

            $targets = DB::select("
                SELECT dt.*, a.name as activity_name, a.code as activity_code, a.unit,
                       p.name as project_name, u.name as foreman_name,
                       da.id as has_report, da.actual_qty, da.progress_percent
                FROM daily_targets dt
                JOIN activities a ON dt.activity_id = a.id
                JOIN projects p ON a.project_id = p.id
                JOIN users u ON dt.foreman_id = u.id
                LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
                WHERE (? IS NULL OR p.id = ?) AND dt.target_date = ?
                ORDER BY p.name, a.code
            ", [$projectId, $projectId, $date]);
        }

        $projects = DB::select("SELECT id, name, code FROM projects WHERE status = 'active'");

        return view('daily-targets.index', compact('targets', 'projects', 'date'));
    }

    public function create(Request $request)
    {
        try {
            $this->logInfo('daily_target', 'view_create', "Membuka form tambah target harian");

            $activities = DB::select("
        SELECT a.*, p.name as project_name, p.code as project_code
        FROM activities a
        JOIN projects p ON a.project_id = p.id
        WHERE p.status = 'active' AND a.status != 'completed'
        ORDER BY p.name, a.code  ");

            $foremen = DB::select("
        SELECT id, name FROM users WHERE role = 'foreman' AND deleted_at IS NULL ");

            $selectedDate = $request->get('date', date('Y-m-d'));
        } catch (\Exception $e) {
            $this->logError('daily_target', 'view_create', $e);
            throw $e;
        }
        return view('daily-targets.create', compact('activities', 'foremen', 'selectedDate'));
    }

    /**
     * Store a newly created daily target
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'activity_id' => 'required|exists:activities,id',
            'foreman_id' => 'required|exists:users,id',
            'target_date' => 'required|date',
            'planned_qty' => 'required|numeric|min:0',
            'assigned_team' => 'nullable|string|max:255',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        DB::beginTransaction();

        try {
            // Ambil data untuk log
            $activity = DB::selectOne("SELECT code, name FROM activities WHERE id = ?", [$request->activity_id]);
            $foreman = DB::selectOne("SELECT name FROM users WHERE id = ?", [$request->foreman_id]);

            $data = [
                'activity_id' => $request->activity_id,
                'activity_code' => $activity->code,
                'activity_name' => $activity->name,
                'foreman_id' => $request->foreman_id,
                'foreman_name' => $foreman->name,
                'target_date' => $request->target_date,
                'planned_qty' => $request->planned_qty,
                'assigned_team' => $request->assigned_team,
                'notes' => $request->notes,
                'status' => 'pending'
            ];

            // Check duplicate
            $exists = DB::selectOne("
                SELECT id FROM daily_targets 
                WHERE activity_id = ? AND foreman_id = ? AND target_date = ?
            ", [$request->activity_id, $request->foreman_id, $request->target_date]);

            if ($exists) {
                return redirect()->back()
                    ->with('error', 'Target untuk aktivitas, foreman, dan tanggal tersebut sudah ada')
                    ->withInput();
            }

            DB::insert("
                INSERT INTO daily_targets (activity_id, foreman_id, target_date, planned_qty, 
                                          assigned_team, notes, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())
            ", [
                $request->activity_id,
                $request->foreman_id,
                $request->target_date,
                $request->planned_qty,
                $request->assigned_team,
                $request->notes
            ]);

            $targetId = DB::getPdo()->lastInsertId();

            // LOG INSERT
            $this->logInsert(
                'daily_target',
                'daily_targets',
                $targetId,
                $data,
                "Target harian dibuat: {$activity->code} untuk {$foreman->name} tanggal {$request->target_date}"
            );

            DB::commit();

            return redirect()->route('daily-targets.index', ['date' => $request->target_date])
                ->with('success', 'Target harian berhasil ditambahkan');
        } catch (\Exception $e) {
            DB::rollBack();

            // LOG ERROR
            $this->logError('daily_target', 'insert', $e, [
                'request_data' => $request->all(),
                'activity' => $activity ?? null,
                'foreman' => $foreman ?? null
            ]);

            return redirect()->back()
                ->with('error', 'Gagal menambah target: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit($id)
    {    // Cek apakah user punya akses
        if (Auth::user()->role == 'foreman') {
            abort(403, 'Foreman tidak diizinkan mengedit target');
        }

        $target = DB::selectOne("SELECT * FROM daily_targets WHERE id = ?", [$id]);

        if (!$target) {
            abort(404, 'Target tidak ditemukan');
        }

        $target = DB::selectOne("
            SELECT dt.*, a.name as activity_name, a.code as activity_code, a.unit,
                   p.name as project_name, u.name as foreman_name
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            WHERE dt.id = ?
        ", [$id]);

        if (!$target) {
            abort(404);
        }

        $activities = DB::select("
            SELECT a.*, p.name as project_name 
            FROM activities a
            JOIN projects p ON a.project_id = p.id
            WHERE p.status = 'active'
        ");

        $foremen = DB::select("SELECT id, name FROM users WHERE role = 'foreman'");

        return view('daily-targets.edit', compact('target', 'activities', 'foremen'));
    }

    /**
     * Update the specified daily target
     */
    public function update(Request $request, $id)
    {   // Cek apakah user punya akses
        if (Auth::user()->role == 'foreman') {
            abort(403, 'Foreman tidak diizinkan mengupdate target');
        }

        $validator = Validator::make($request->all(), [
            'activity_id' => 'required|exists:activities,id',
            'foreman_id' => 'required|exists:users,id',
            'target_date' => 'required|date',
            'planned_qty' => 'required|numeric|min:0',
            'assigned_team' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'required|in:pending,in_progress,completed,delayed'
        ]);


        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        DB::beginTransaction();

        try {
            // Ambil data lama
            $oldData = $this->getOldData('daily_targets', $id);

            // Ambil data untuk log
            $activity = DB::selectOne("SELECT code, name FROM activities WHERE id = ?", [$request->activity_id]);
            $foreman = DB::selectOne("SELECT name FROM users WHERE id = ?", [$request->foreman_id]);

            $newData = [
                'activity_id' => $request->activity_id,
                'activity_code' => $activity->code,
                'activity_name' => $activity->name,
                'foreman_id' => $request->foreman_id,
                'foreman_name' => $foreman->name,
                'target_date' => $request->target_date,
                'planned_qty' => $request->planned_qty,
                'assigned_team' => $request->assigned_team,
                'notes' => $request->notes,
                'status' => $request->status
            ];

            DB::update("
                UPDATE daily_targets 
                SET activity_id = ?, foreman_id = ?, target_date = ?, planned_qty = ?,
                    assigned_team = ?, notes = ?, status = ?, updated_at = NOW()
                WHERE id = ?
            ", [
                $request->activity_id,
                $request->foreman_id,
                $request->target_date,
                $request->planned_qty,
                $request->assigned_team,
                $request->notes,
                $request->status,
                $id
            ]);

            // LOG UPDATE dengan perubahan
            $changes = $this->getChanges($oldData, $newData);
            $this->logUpdate(
                'daily_target',
                'daily_targets',
                $id,
                $oldData,
                $newData,
                "Target harian ID {$id} diperbarui. Perubahan: " . json_encode($changes)
            );

            DB::commit();

            return redirect()->route('daily-targets.index', ['date' => $request->target_date])
                ->with('success', 'Target harian berhasil diupdate');
        } catch (\Exception $e) {
            DB::rollBack();

            $this->logError('daily_target', 'update', $e, [
                'target_id' => $id,
                'request_data' => $request->all()
            ]);

            return redirect()->back()
                ->with('error', 'Gagal update target: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            // Ambil data lama sebelum delete
            $oldData = $this->getOldData('daily_targets', $id);

            if (!$oldData) {
                return redirect()->back()->with('error', 'Target tidak ditemukan');
            }

            // Ambil info tambahan untuk log
            $activity = DB::selectOne("SELECT code FROM activities WHERE id = ?", [$oldData->activity_id]);
            $foreman = DB::selectOne("SELECT name FROM users WHERE id = ?", [$oldData->foreman_id]);

            DB::delete("DELETE FROM daily_targets WHERE id = ?", [$id]);

            // LOG DELETE
            $this->logDelete(
                'daily_target',
                'daily_targets',
                $id,
                $oldData,
                "Target harian dihapus: {$activity->code} untuk {$foreman->name} tanggal {$oldData->target_date}"
            );
            // Update progress activity - jika target dihapus
            $target = DB::selectOne("SELECT activity_id FROM daily_targets WHERE id = ?", [$id]);
            if ($target) {
                Activity::updateProgress($target->activity_id);
            }

            DB::commit();

            return redirect()->back()->with('success', 'Target harian berhasil dihapus');
        } catch (\Exception $e) {
            DB::rollBack();

            $this->logError('daily_target', 'delete', $e, ['target_id' => $id]);

            return redirect()->back()
                ->with('error', 'Gagal hapus target: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $target = DB::selectOne("
        SELECT dt.*, 
               a.name as activity_name, 
               a.code as activity_code, 
               a.unit,
               a.planned_qty_total as activity_total_target,
               a.actual_qty_total as activity_total_actual,
               a.progress_percent as activity_progress,
               p.name as project_name,
               p.code as project_code,
               u.name as foreman_name,
               u.phone as foreman_phone,
               da.id as actual_id,
               da.actual_qty,
               da.manpower,
               da.equipment,
               da.working_hours,
               da.progress_percent as actual_progress,
               da.remarks as actual_remarks,
               da.photo,
               da.created_at as report_date,
               CASE WHEN da.id IS NOT NULL THEN true ELSE false END as has_report  
        FROM daily_targets dt
        JOIN activities a ON dt.activity_id = a.id
        JOIN projects p ON a.project_id = p.id
        JOIN users u ON dt.foreman_id = u.id
        LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
        WHERE dt.id = ?
    ", [$id]);

        if (!$target) {
            abort(404, 'Target tidak ditemukan');
        }

        // Ambil photos jika ada laporan
        $photos = [];
        if ($target->has_report) {
            $photos = DB::select("
            SELECT * FROM report_photos 
            WHERE daily_actual_id = ?
            ORDER BY is_primary DESC, created_at ASC
        ", [$target->actual_id]);
        }


        // Ambil constraints untuk target ini
        $constraints = DB::select("
        SELECT c.*, u.name as resolved_by_name
        FROM constraints c
        LEFT JOIN users u ON c.resolved_by = u.id
        WHERE c.daily_target_id = ?
        ORDER BY c.created_at DESC
    ", [$id]);

        return view('daily-targets.show', compact('target', 'photos', 'constraints'));
    }
}
