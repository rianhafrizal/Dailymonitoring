<?php
// app/Http/Controllers/ActivityController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Traits\LogsActivity;

class ActivityController extends Controller
{
    use LogsActivity; // <-- GUNAKAN TRAIT

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,engineer,scheduler');
    }

    public function index(Request $request)
    {
        $projectId = $request->get('project_id');

        $activities = DB::select("
            SELECT a.*, p.name as project_name, p.code as project_code
            FROM activities a
            JOIN projects p ON a.project_id = p.id
            WHERE (? IS NULL OR a.project_id = ?)
            ORDER BY p.code, a.code
        ", [$projectId, $projectId]);

        $projects = DB::select("SELECT id, code, name FROM projects WHERE status = 'active'");

        return view('activities.index', compact('activities', 'projects'));
    }

    /**
     * Show form for creating a new activity
     */
    public function create(Request $request)
    {
        try {
            $this->logInfo('activity', 'view_create', "Membuka form tambah aktivitas baru");

            $projects = DB::select("SELECT id, code, name FROM projects WHERE status = 'active'");
            $selectedProject = $request->get('project_id');

            return view('activities.create', compact('projects', 'selectedProject'));
        } catch (\Exception $e) {
            $this->logError('activity', 'view_create', $e);
            throw $e;
        }
    }

    /**
     * Store a newly created activity
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'project_id' => 'required|exists:projects,id',
            'code' => 'required|string|unique:activities,code,NULL,id,project_id,' . $request->project_id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'unit' => 'required|string|max:100',
            'planned_qty_total' => 'required|numeric|min:0',
            'planned_start_date' => 'nullable|date',
            'planned_end_date' => 'nullable|date|after:planned_start_date',
            'status' => 'required|in:planned,in_progress,completed,delayed'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        DB::beginTransaction();

        try {
            // Ambil data proyek untuk log
            $project = DB::selectOne("SELECT code, name FROM projects WHERE id = ?", [$request->project_id]);

            $data = [
                'project_id' => $request->project_id,
                'project_code' => $project->code,
                'project_name' => $project->name,
                'code' => $request->code,
                'name' => $request->name,
                'description' => $request->description,
                'unit' => $request->unit,
                'planned_qty_total' => $request->planned_qty_total,
                'planned_start_date' => $request->planned_start_date,
                'planned_end_date' => $request->planned_end_date,
                'status' => $request->status,
                'actual_qty_total' => 0,
                'progress_percent' => 0
            ];

            DB::insert("
                INSERT INTO activities 
                (project_id, code, name, description, unit, planned_qty_total, 
                 planned_start_date, planned_end_date, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ", [
                $request->project_id,
                $request->code,
                $request->name,
                $request->description,
                $request->unit,
                $request->planned_qty_total,
                $request->planned_start_date,
                $request->planned_end_date,
                $request->status
            ]);

            $activityId = DB::getPdo()->lastInsertId();

            // LOG INSERT
            $this->logInsert(
                'activity',
                'activities',
                $activityId,
                $data,
                "Aktivitas baru dibuat: {$request->code} - {$request->name} untuk proyek {$project->code}"
            );

            DB::commit();

            return redirect()->route('activities.index', ['project_id' => $request->project_id])
                ->with('success', 'Aktivitas berhasil ditambahkan');
        } catch (\Exception $e) {
            DB::rollBack();

            // LOG ERROR
            $this->logError('activity', 'insert', $e, [
                'request_data' => $request->all(),
                'project' => $project ?? null
            ]);

            return redirect()->back()
                ->with('error', 'Gagal menambah aktivitas: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified activity
     */

    public function show($id)
    {
        $activity = DB::selectOne("
            SELECT a.*, p.name as project_name, p.code as project_code
            FROM activities a
            JOIN projects p ON a.project_id = p.id
            WHERE a.id = ?
        ", [$id]);

        if (!$activity) {
            abort(404);
        }

        $stats = DB::selectOne("
            SELECT 
                COUNT(dt.id) as total_targets,
                COUNT(da.id) as total_reports,
                COALESCE(SUM(dt.planned_qty), 0) as total_planned,
                COALESCE(SUM(da.actual_qty), 0) as total_actual,
                COUNT(c.id) as total_constraints,
                SUM(CASE WHEN c.status = 'open' THEN 1 ELSE 0 END) as open_constraints
            FROM activities a
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id
            WHERE a.id = ?
        ", [$id]);

        $recentTargets = $this->getAllTargets($id);  // Ganti nama method

        return view('activities.show', compact('activity', 'stats', 'recentTargets'));
    }

    /**
     * Get ALL targets for activity (no limit)
     */
    private function getAllTargets($id)
    {
        return DB::select("
        SELECT 
            dt.*, 
            da.actual_qty, 
               da.id as actual_id, 
            da.progress_percent, 
            u.name as foreman_name,
            CASE 
                WHEN da.id IS NOT NULL THEN 'Sudah Lapor'
                ELSE 'Belum Lapor'
            END as report_status
        FROM daily_targets dt
        LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
        JOIN users u ON dt.foreman_id = u.id
        WHERE dt.activity_id = ?
        ORDER BY dt.target_date DESC, dt.id DESC
    ", [$id]);
    }

    public function edit($id)
    {
        $activity = DB::selectOne("SELECT * FROM activities WHERE id = ?", [$id]);

        if (!$activity) {
            abort(404);
        }

        $projects = DB::select("SELECT id, code, name FROM projects WHERE status = 'active'");

        return view('activities.edit', compact('activity', 'projects'));
    }


    /**
     * Update the specified activity
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'project_id' => 'required|exists:projects,id',
            'code' => 'required|string|unique:activities,code,' . $id . ',id,project_id,' . $request->project_id,
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'unit' => 'required|string|max:100',
            'planned_qty_total' => 'required|numeric|min:0',
            'planned_start_date' => 'nullable|date',
            'planned_end_date' => 'nullable|date|after:planned_start_date',
            'status' => 'required|in:planned,in_progress,completed,delayed'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        DB::beginTransaction();

        try {
            // Ambil data lama
            $oldData = $this->getOldData('activities', $id);

            // Ambil data proyek untuk log
            $project = DB::selectOne("SELECT code, name FROM projects WHERE id = ?", [$request->project_id]);

            $newData = [
                'project_id' => $request->project_id,
                'project_code' => $project->code,
                'project_name' => $project->name,
                'code' => $request->code,
                'name' => $request->name,
                'description' => $request->description,
                'unit' => $request->unit,
                'planned_qty_total' => $request->planned_qty_total,
                'planned_start_date' => $request->planned_start_date,
                'planned_end_date' => $request->planned_end_date,
                'status' => $request->status
            ];

            DB::update("
                UPDATE activities 
                SET project_id = ?, code = ?, name = ?, description = ?, unit = ?,
                    planned_qty_total = ?, planned_start_date = ?, planned_end_date = ?, 
                    status = ?, updated_at = NOW()
                WHERE id = ?
            ", [
                $request->project_id,
                $request->code,
                $request->name,
                $request->description,
                $request->unit,
                $request->planned_qty_total,
                $request->planned_start_date,
                $request->planned_end_date,
                $request->status,
                $id
            ]);

            // LOG UPDATE dengan perubahan
            $changes = $this->getChanges($oldData, $newData);
            $this->logUpdate(
                'activity',
                'activities',
                $id,
                $oldData,
                $newData,
                "Aktivitas {$request->code} - {$request->name} diperbarui. Perubahan: " . json_encode($changes)
            );

            DB::commit();

            return redirect()->route('activities.index')
                ->with('success', 'Aktivitas berhasil diupdate');
        } catch (\Exception $e) {
            DB::rollBack();

            $this->logError('activity', 'update', $e, [
                'activity_id' => $id,
                'request_data' => $request->all()
            ]);

            return redirect()->back()
                ->with('error', 'Gagal update aktivitas: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified activity
     */
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            // Ambil data lama sebelum delete
            $oldData = $this->getOldData('activities', $id);

            if (!$oldData) {
                return redirect()->back()->with('error', 'Aktivitas tidak ditemukan');
            }

            // Cek apakah ada target terkait
            $targetCount = DB::selectOne("
                SELECT COUNT(*) as total FROM daily_targets WHERE activity_id = ?
            ", [$id]);

            if ($targetCount->total > 0) {
                return redirect()->back()
                    ->with('error', 'Tidak dapat menghapus aktivitas karena masih memiliki ' . $targetCount->total . ' target harian');
            }

            DB::delete("DELETE FROM activities WHERE id = ?", [$id]);

            // LOG DELETE
            $this->logDelete(
                'activity',
                'activities',
                $id,
                $oldData,
                "Aktivitas dihapus: {$oldData->code} - {$oldData->name}"
            );

            DB::commit();

            return redirect()->route('activities.index')
                ->with('success', 'Aktivitas berhasil dihapus');
        } catch (\Exception $e) {
            DB::rollBack();

            $this->logError('activity', 'delete', $e, ['activity_id' => $id]);

            return redirect()->back()
                ->with('error', 'Gagal hapus aktivitas: ' . $e->getMessage());
        }
    }


    /**
     * Generate kode aktivitas otomatis berdasarkan proyek
     */
    public function generateCode($projectId)
    {
        // Ambil data proyek
        $project = DB::selectOne("SELECT code FROM projects WHERE id = ?", [$projectId]);

        if (!$project) {
            return response()->json(['error' => 'Proyek tidak ditemukan'], 404);
        }

        // Hitung jumlah aktivitas yang sudah ada untuk proyek ini
        $count = DB::selectOne("
            SELECT COUNT(*) as total FROM activities WHERE project_id = ?
        ", [$projectId]);

        // Generate nomor urut dengan padding 3 digit (001, 002, dst)
        $nextNumber = str_pad($count->total + 1, 3, '0', STR_PAD_LEFT);

        // Format kode: [KODE_PROYEK]-[NOMOR_URUT]
        $generatedCode = $project->code . '-' . $nextNumber;

        // Cek apakah kode sudah ada (untuk jaga-jaga)
        $existing = DB::selectOne("
            SELECT id FROM activities 
            WHERE project_id = ? AND code = ?
        ", [$projectId, $generatedCode]);

        // Jika sudah ada, generate dengan nomor berikutnya
        if ($existing) {
            $nextNumber = str_pad($count->total + 2, 3, '0', STR_PAD_LEFT);
            $generatedCode = $project->code . '-' . $nextNumber;
        }

        return response()->json([
            'success' => true,
            'code' => $generatedCode
        ]);
    }

    /**
     * Alternatif: Generate dengan kategori
     */
    public function generateCodeWithCategory($projectId, $category = null)
    {
        $project = DB::selectOne("SELECT code FROM projects WHERE id = ?", [$projectId]);

        if (!$project) {
            return response()->json(['error' => 'Proyek tidak ditemukan'], 404);
        }

        // Format dengan kategori: [KODE_PROYEK]-[KATEGORI]-[NOMOR]
        // Contoh: PGA-STR-001, PGA-ARC-001

        $prefix = $project->code;
        if ($category) {
            $prefix .= '-' . strtoupper($category);
        }

        $count = DB::selectOne("
            SELECT COUNT(*) as total FROM activities 
            WHERE project_id = ? AND code LIKE ?
        ", [$projectId, $prefix . '%']);

        $nextNumber = str_pad($count->total + 1, 3, '0', STR_PAD_LEFT);
        $generatedCode = $prefix . '-' . $nextNumber;

        return response()->json([
            'success' => true,
            'code' => $generatedCode
        ]);
    }
}
