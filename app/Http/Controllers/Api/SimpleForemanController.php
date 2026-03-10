<?php
// app/Http/Controllers/Api/SimpleForemanController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SimpleForemanController extends Controller
{
    // ==================== DASHBOARD ====================

    /**
     * Dashboard utama foreman
     */
    public function dashboard(Request $request)
    {
        $user = $request->get('api_user');

        if ($user->role !== 'foreman') {
            return $this->error('Unauthorized role', 403);
        }

        // Today's targets
        $todayTargets = DB::select("
            SELECT 
                dt.id,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.name as project_name,
                dt.target_date,
                dt.planned_qty,
                dt.assigned_team,
                dt.notes,
                dt.status,
                da.id as report_id,
                da.actual_qty,
                da.progress_percent,
                CASE WHEN da.id IS NOT NULL THEN true ELSE false END as has_report
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.foreman_id = ? AND dt.target_date = CURDATE()
            ORDER BY a.code
        ", [$user->id]);

        // Upcoming targets
        $upcomingTargets = DB::select("
            SELECT 
                dt.id,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.name as project_name,
                dt.target_date,
                dt.planned_qty,
                dt.assigned_team,
                dt.status,
                DATEDIFF(dt.target_date, CURDATE()) as days_left
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            WHERE dt.foreman_id = ? 
                AND dt.target_date > CURDATE()
                AND dt.target_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                AND dt.status != 'completed'
            ORDER BY dt.target_date
        ", [$user->id]);

        // Recent reports
        $recentReports = DB::select("
            SELECT 
                da.id as report_id,
                dt.id as target_id,
                dt.target_date,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                da.actual_qty,
                dt.planned_qty,
                da.progress_percent,
                da.remarks,
                da.created_at as report_date,
                (SELECT COUNT(*) FROM report_photos WHERE daily_actual_id = da.id) as photo_count
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            WHERE dt.foreman_id = ?
            ORDER BY dt.target_date DESC
            LIMIT 10
        ", [$user->id]);

        // Active constraints
        $activeConstraints = DB::select("
            SELECT 
                c.id,
                c.category,
                c.description,
                c.severity,
                c.status,
                a.code as activity_code,
                a.name as activity_name,
                dt.target_date,
                DATEDIFF(CURDATE(), c.created_at) as days_open
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            WHERE dt.foreman_id = ? AND c.status != 'resolved'
            ORDER BY 
                CASE c.severity 
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END,
                c.created_at DESC
        ", [$user->id]);

        // Statistics
        $stats = DB::selectOne("
            SELECT 
                COUNT(DISTINCT dt.id) as total_targets_30days,
                COUNT(DISTINCT da.id) as total_reports_30days,
                COUNT(DISTINCT CASE WHEN dt.status = 'completed' THEN dt.id END) as completed_targets,
                COALESCE(AVG(da.progress_percent), 0) as avg_progress,
                COUNT(DISTINCT c.id) as total_constraints,
                COUNT(DISTINCT CASE WHEN c.status = 'open' THEN c.id END) as open_constraints
            FROM daily_targets dt
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id
            WHERE dt.foreman_id = ? 
                AND dt.target_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ", [$user->id]);

        return $this->success([
            'statistics' => [
                'total_targets_30days' => (int) ($stats->total_targets_30days ?? 0),
                'total_reports_30days' => (int) ($stats->total_reports_30days ?? 0),
                'completed_targets' => (int) ($stats->completed_targets ?? 0),
                'avg_progress' => round((float) ($stats->avg_progress ?? 0), 1),
                'total_constraints' => (int) ($stats->total_constraints ?? 0),
                'open_constraints' => (int) ($stats->open_constraints ?? 0),
            ],
            'today_summary' => [
                'total' => count($todayTargets),
                'reported' => count(array_filter($todayTargets, fn($t) => $t->has_report))
            ],
            'today_targets' => $todayTargets,
            'upcoming_targets' => $upcomingTargets,
            'recent_reports' => $recentReports,
            'active_constraints' => $activeConstraints
        ], 'Dashboard loaded');
    }


    // ==================== TARGETS ====================

    /**
     * Get today's targets
     */
    public function getTodayTargets(Request $request)
    {
        $user = $request->get('api_user');

        $targets = DB::select("
            SELECT 
                dt.*,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.name as project_name,
                da.id as report_id,
                da.actual_qty,
                da.progress_percent,
                CASE WHEN da.id IS NOT NULL THEN true ELSE false END as has_report
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.foreman_id = ? AND dt.target_date = CURDATE()
            ORDER BY a.code
        ", [$user->id]);

        return $this->success($targets);
    }

    /**
     * Get upcoming targets (next 7 days)
     */
    public function getUpcomingTargets(Request $request)
    {
        $user = $request->get('api_user');

        $targets = DB::select("
            SELECT 
                dt.*,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.name as project_name,
                DATEDIFF(dt.target_date, CURDATE()) as days_left
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            WHERE dt.foreman_id = ? 
                AND dt.target_date > CURDATE()
                AND dt.target_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                AND dt.status != 'completed'
            ORDER BY dt.target_date
        ", [$user->id]);

        return $this->success($targets);
    }

    /**
     * Get target detail
     */
    public function getTargetDetail(Request $request, $id)
    {
        $user = $request->get('api_user');

        $target = DB::selectOne("
            SELECT 
                dt.*,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.name as project_name,
                p.code as project_code,
                p.location as project_location,
                da.id as report_id,
                da.actual_qty,
                da.progress_percent,
                da.manpower,
                da.equipment,
                da.working_hours,
                da.remarks as report_remarks,
                CASE WHEN da.id IS NOT NULL THEN true ELSE false END as has_report,
                (
                    SELECT COUNT(*) FROM constraints 
                    WHERE daily_target_id = dt.id AND status != 'resolved'
                ) as active_constraints
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.id = ? AND dt.foreman_id = ?
        ", [$id, $user->id]);

        if (!$target) {
            return $this->error('Target not found', 404);
        }

        return $this->success($target);
    }


    // ==================== REPORTS ====================

    /**
     * Submit new report
     */
    public function storeReport(Request $request)
    {
        $user = $request->get('api_user');

        $validator = Validator::make($request->all(), [
            'daily_target_id' => 'required|exists:daily_targets,id',
            'actual_qty' => 'required|numeric|min:0',
            'manpower' => 'required|integer|min:0',
            'equipment' => 'required|integer|min:0',
            'working_hours' => 'required|numeric|min:0|max:24',
            'progress_percent' => 'required|numeric|min:0|max:100',
            'remarks' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'location_name' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        // Check if target belongs to user
        $target = DB::selectOne("
            SELECT id FROM daily_targets 
            WHERE id = ? AND foreman_id = ?
        ", [$request->daily_target_id, $user->id]);

        if (!$target) {
            return $this->error('Target not found or unauthorized', 404);
        }

        // Check if report already exists
        $existing = DB::selectOne("
            SELECT id FROM daily_actuals WHERE daily_target_id = ?
        ", [$request->daily_target_id]);

        if ($existing) {
            return $this->error('Report already exists for this target', 409);
        }

        DB::beginTransaction();

        try {
            DB::insert("
                INSERT INTO daily_actuals 
                (daily_target_id, actual_qty, manpower, equipment, working_hours, 
                 progress_percent, remarks, latitude, longitude, location_name, 
                 created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ", [
                $request->daily_target_id,
                $request->actual_qty,
                $request->manpower,
                $request->equipment,
                $request->working_hours,
                $request->progress_percent,
                $request->remarks,
                $request->latitude,
                $request->longitude,
                $request->location_name
            ]);

            $reportId = DB::getPdo()->lastInsertId();

            // Update target status
            DB::update("
                UPDATE daily_targets 
                SET status = CASE 
                    WHEN ? >= planned_qty THEN 'completed'
                    ELSE 'in_progress'
                END, updated_at = NOW()
                WHERE id = ?
            ", [$request->actual_qty, $request->daily_target_id]);

            DB::commit();

            return $this->success(['report_id' => $reportId], 'Report submitted successfully', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Failed to submit report: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get user's reports
     */
    public function getReports(Request $request)
    {
        $user = $request->get('api_user');

        $limit = $request->get('limit', 20);
        $offset = $request->get('offset', 0);

        $reports = DB::select("
            SELECT 
                da.*,
                dt.target_date,
                dt.planned_qty,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.name as project_name,
                (SELECT COUNT(*) FROM report_photos WHERE daily_actual_id = da.id) as photo_count
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            WHERE dt.foreman_id = ?
            ORDER BY da.created_at DESC
            LIMIT ? OFFSET ?
        ", [$user->id, $limit, $offset]);

        // Get total count
        $total = DB::selectOne("
            SELECT COUNT(*) as total
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            WHERE dt.foreman_id = ?
        ", [$user->id]);

        return $this->success([
            'reports' => $reports,
            'pagination' => [
                'total' => $total->total,
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => ($offset + $limit) < $total->total
            ]
        ]);
    }

    /**
     * Get report detail
     */
    public function getReportDetail(Request $request, $id)
    {
        $user = $request->get('api_user');

        $report = DB::selectOne("
            SELECT 
                da.*,
                dt.target_date,
                dt.planned_qty,
                dt.assigned_team,
                dt.notes as target_notes,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.name as project_name,
                p.code as project_code
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            WHERE da.id = ? AND dt.foreman_id = ?
        ", [$id, $user->id]);

        if (!$report) {
            return $this->error('Report not found', 404);
        }

        // Get photos
        $photos = DB::select("
            SELECT id, file_path, is_primary, created_at
            FROM report_photos
            WHERE daily_actual_id = ?
            ORDER BY is_primary DESC, created_at
        ", [$id]);

        $report->photos = $photos;

        return $this->success($report);
    }

    /**
     * Update report
     */
    public function updateReport(Request $request, $id)
    {
        $user = $request->get('api_user');

        $validator = Validator::make($request->all(), [
            'actual_qty' => 'required|numeric|min:0',
            'manpower' => 'required|integer|min:0',
            'equipment' => 'required|integer|min:0',
            'working_hours' => 'required|numeric|min:0|max:24',
            'progress_percent' => 'required|numeric|min:0|max:100',
            'remarks' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'location_name' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        // Check if report belongs to user
        $report = DB::selectOne("
            SELECT da.*, dt.foreman_id, dt.daily_target_id
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            WHERE da.id = ? AND dt.foreman_id = ?
        ", [$id, $user->id]);

        if (!$report) {
            return $this->error('Report not found or unauthorized', 404);
        }

        DB::beginTransaction();

        try {
            DB::update("
                UPDATE daily_actuals 
                SET actual_qty = ?, manpower = ?, equipment = ?, 
                    working_hours = ?, progress_percent = ?, remarks = ?,
                    latitude = ?, longitude = ?, location_name = ?,
                    updated_at = NOW()
                WHERE id = ?
            ", [
                $request->actual_qty,
                $request->manpower,
                $request->equipment,
                $request->working_hours,
                $request->progress_percent,
                $request->remarks,
                $request->latitude,
                $request->longitude,
                $request->location_name,
                $id
            ]);

            // Update target status
            DB::update("
                UPDATE daily_targets 
                SET status = CASE 
                    WHEN ? >= planned_qty THEN 'completed'
                    ELSE 'in_progress'
                END, updated_at = NOW()
                WHERE id = ?
            ", [$request->actual_qty, $report->daily_target_id]);

            DB::commit();

            return $this->success(null, 'Report updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Failed to update report: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete report
     */
    public function deleteReport(Request $request, $id)
    {
        $user = $request->get('api_user');

        // Check if report belongs to user
        $report = DB::selectOne("
            SELECT da.id, dt.daily_target_id
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            WHERE da.id = ? AND dt.foreman_id = ?
        ", [$id, $user->id]);

        if (!$report) {
            return $this->error('Report not found or unauthorized', 404);
        }

        DB::beginTransaction();

        try {
            // Delete photos
            $photos = DB::select("SELECT file_path FROM report_photos WHERE daily_actual_id = ?", [$id]);
            foreach ($photos as $photo) {
                $path = str_replace('/storage', 'public', $photo->file_path);
                Storage::delete($path);
            }

            // Delete report
            DB::delete("DELETE FROM daily_actuals WHERE id = ?", [$id]);

            // Update target status back to pending
            DB::update("
                UPDATE daily_targets 
                SET status = 'pending', updated_at = NOW()
                WHERE id = ?
            ", [$report->daily_target_id]);

            DB::commit();

            return $this->success(null, 'Report deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->error('Failed to delete report: ' . $e->getMessage(), 500);
        }
    }


    // ==================== PHOTOS ====================

    /**
     * Upload photos for report
     */
    public function uploadPhotos(Request $request, $reportId)
    {
        $user = $request->get('api_user');

        $validator = Validator::make($request->all(), [
            'photos' => 'required|array|max:10',
            'photos.*' => 'required|image|mimes:jpeg,png,jpg|max:5120'
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        // Check if report belongs to user
        $report = DB::selectOne("
            SELECT da.id
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            WHERE da.id = ? AND dt.foreman_id = ?
        ", [$reportId, $user->id]);

        if (!$report) {
            return $this->error('Report not found or unauthorized', 404);
        }

        $uploaded = [];

        foreach ($request->file('photos') as $index => $photo) {
            $year = date('Y');
            $month = date('m');
            $filename = 'report_' . $reportId . '_' . time() . '_' . Str::random(10) . '.' . $photo->getClientOriginalExtension();

            $path = $photo->storeAs("public/reports/{$year}/{$month}", $filename);
            $url = Storage::url($path);

            DB::insert("
                INSERT INTO report_photos 
                (daily_actual_id, file_name, file_path, file_size, mime_type, is_primary, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())
            ", [
                $reportId,
                $filename,
                $url,
                $photo->getSize(),
                $photo->getMimeType(),
                $index === 0 ? 1 : 0
            ]);

            $photoId = DB::getPdo()->lastInsertId();

            $uploaded[] = [
                'id' => $photoId,
                'url' => $url
            ];
        }

        return $this->success([
            'uploaded' => count($uploaded),
            'photos' => $uploaded
        ], 'Photos uploaded successfully');
    }


    // ==================== CONSTRAINTS ====================

    /**
     * Report new constraint
     */
    public function storeConstraint(Request $request)
    {
        $user = $request->get('api_user');

        $validator = Validator::make($request->all(), [
            'daily_target_id' => 'required|exists:daily_targets,id',
            'category' => 'required|in:tools,information,material,manpower,equipment,safety,space,other',
            'description' => 'required|string|min:5',
            'severity' => 'required|in:low,medium,high,critical'
        ]);

        if ($validator->fails()) {
            return $this->error('Validation failed', 422, $validator->errors());
        }

        // Check if target belongs to user
        $target = DB::selectOne("
            SELECT id FROM daily_targets 
            WHERE id = ? AND foreman_id = ?
        ", [$request->daily_target_id, $user->id]);

        if (!$target) {
            return $this->error('Target not found or unauthorized', 404);
        }

        DB::insert("
            INSERT INTO constraints 
            (daily_target_id, category, description, severity, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, 'open', NOW(), NOW())
        ", [
            $request->daily_target_id,
            $request->category,
            $request->description,
            $request->severity
        ]);

        $constraintId = DB::getPdo()->lastInsertId();

        // Update target status to delayed/blocked
        $status = $request->severity === 'critical' ? 'blocked' : 'delayed';
        DB::update("
            UPDATE daily_targets SET status = ?, updated_at = NOW() WHERE id = ?
        ", [$status, $request->daily_target_id]);

        return $this->success(['constraint_id' => $constraintId], 'Constraint reported successfully', 201);
    }

    /**
     * Get user's constraints
     */
    public function getConstraints(Request $request)
    {
        $user = $request->get('api_user');

        $status = $request->get('status'); // open, resolved, all

        $sql = "
            SELECT 
                c.*,
                a.code as activity_code,
                a.name as activity_name,
                dt.target_date,
                DATEDIFF(CURDATE(), c.created_at) as days_open
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            WHERE dt.foreman_id = ?
        ";

        $params = [$user->id];

        if ($status && $status !== 'all') {
            $sql .= " AND c.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY 
            CASE c.severity 
                WHEN 'critical' THEN 1
                WHEN 'high' THEN 2
                WHEN 'medium' THEN 3
                WHEN 'low' THEN 4
            END,
            c.created_at DESC";

        $constraints = DB::select($sql, $params);

        return $this->success($constraints);
    }

    /**
     * Get constraint detail
     */
    public function getConstraintDetail(Request $request, $id)
    {
        $user = $request->get('api_user');

        $constraint = DB::selectOne("
            SELECT 
                c.*,
                a.code as activity_code,
                a.name as activity_name,
                a.unit,
                p.name as project_name,
                p.code as project_code,
                dt.target_date,
                dt.planned_qty,
                DATEDIFF(CURDATE(), c.created_at) as days_open,
                resolver.name as resolved_by_name
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            LEFT JOIN users resolver ON c.resolved_by = resolver.id
            WHERE c.id = ? AND dt.foreman_id = ?
        ", [$id, $user->id]);

        if (!$constraint) {
            return $this->error('Constraint not found', 404);
        }

        return $this->success($constraint);
    }


    // ==================== HELPER METHODS ====================

    /**
     * Success response
     */
    private function success($data = null, $message = 'Success', $code = 200)
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], $code);
    }

    /**
     * Error response
     */
    private function error($message = 'Error', $code = 400, $errors = null)
    {
        $response = [
            'success' => false,
            'message' => $message
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }
}
