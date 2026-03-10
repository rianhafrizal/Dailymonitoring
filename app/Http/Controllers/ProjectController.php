<?php
// app/Http/Controllers/ProjectController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Traits\LogsActivity;

class ProjectController extends Controller
{
    use LogsActivity;
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin,engineer,scheduler');
    }

    public function index(Request $request)
    {
        $search = $request->get('search');

        $projects = DB::select("
            SELECT * FROM projects 
            WHERE (name LIKE ? OR code LIKE ? OR location LIKE ?)
            ORDER BY created_at DESC
        ", ["%$search%", "%$search%", "%$search%"]);

        return view('projects.index', compact('projects'));
    }

    public function create()
    {
        return view('projects.create');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:projects,code',
            'location' => 'nullable|string',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'status' => 'required|in:active,completed,on_hold'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = [
            'name' => $request->name,
            'code' => $request->code,
            'location' => $request->location,
            'description' => $request->description,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => $request->status,
            'created_at' => now(),
            'updated_at' => now()
        ];

        DB::insert("
                INSERT INTO projects (name, code, location, description, start_date, end_date, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ", array_values($data));

        $projectId = DB::getPdo()->lastInsertId();


        // LOG INSERT
        $this->logInsert('project', 'projects', $projectId, $data, "Proyek {$request->code} - {$request->name} berhasil dibuat");

        DB::commit();
        return redirect()->route('projects.index')
            ->with('success', 'Proyek berhasil ditambahkan');
    }

    public function show($id)
    {
        $project = DB::selectOne("SELECT * FROM projects WHERE id = ?", [$id]);

        if (!$project) {
            abort(404);
        }

        $stats = DB::selectOne("
            SELECT 
                COUNT(DISTINCT a.id) as total_activities,
                SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed_activities,
                SUM(CASE WHEN a.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_activities,
                SUM(CASE WHEN a.status = 'delayed' THEN 1 ELSE 0 END) as delayed_activities,
                COALESCE(AVG(a.progress_percent), 0) as avg_progress,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                COUNT(DISTINCT c.id) as total_constraints
            FROM projects p
            LEFT JOIN activities a ON p.id = a.project_id
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id
            WHERE p.id = ?
        ", [$id]);

        $activities = DB::select("
            SELECT * FROM activities WHERE project_id = ? ORDER BY code
        ", [$id]);

        return view('projects.show', compact('project', 'stats', 'activities'));
    }

    public function edit($id)
    {
        $project = DB::selectOne("SELECT * FROM projects WHERE id = ?", [$id]);

        if (!$project) {
            abort(404);
        }

        return view('projects.edit', compact('project'));
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:projects,code,' . $id,
            'location' => 'nullable|string',
            'description' => 'nullable|string',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after:start_date',
            'status' => 'required|in:active,completed,on_hold'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        DB::beginTransaction();

        try {
            // Ambil data lama
            $oldData = $this->getOldData('projects', $id);

            $data = [
                'name' => $request->name,
                'code' => $request->code,
                'location' => $request->location,
                'description' => $request->description,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'status' => $request->status,
                'updated_at' => now()
            ];

            DB::update("
                UPDATE projects 
                SET name = ?, code = ?, location = ?, description = ?, 
                    start_date = ?, end_date = ?, status = ?, updated_at = ?
                WHERE id = ?
            ", [...array_values($data), $id]);

            // LOG UPDATE
            $changes = $this->getChanges($oldData, $data);
            $this->logUpdate(
                'project',
                'projects',
                $id,
                $oldData,
                $data,
                "Proyek {$request->code} diperbarui. Perubahan: " . json_encode($changes)
            );

            DB::commit();

            return redirect()->route('projects.index')
                ->with('success', 'Proyek berhasil diupdate');
        } catch (\Exception $e) {
            DB::rollBack();

            // LOG ERROR
            $this->logError('project', 'update', $e, [
                'project_id' => $id,
                'request_data' => $request->all()
            ]);

            return redirect()->back()
                ->with('error', 'Gagal update proyek: ' . $e->getMessage())
                ->withInput();
        }
    }
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            // Ambil data lama sebelum delete
            $oldData = $this->getOldData('projects', $id);

            DB::delete("DELETE FROM projects WHERE id = ?", [$id]);

            // LOG DELETE
            $this->logDelete(
                'project',
                'projects',
                $id,
                $oldData,
                "Proyek {$oldData->code} - {$oldData->name} dihapus"
            );

            DB::commit();

            return redirect()->route('projects.index')
                ->with('success', 'Proyek berhasil dihapus');
        } catch (\Exception $e) {
            DB::rollBack();

            // LOG ERROR
            $this->logError('project', 'delete', $e, ['project_id' => $id]);

            return redirect()->back()
                ->with('error', 'Gagal hapus proyek: ' . $e->getMessage());
        }
    }
}
