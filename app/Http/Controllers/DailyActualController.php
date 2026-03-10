<?php
// app/Http/Controllers/DailyActualController.php

namespace App\Http\Controllers;

use App\Models\DailyTarget; // <-- TAMBAHKAN INI
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Traits\LogsActivity;
use App\Helpers\LocationHelper;
use App\Models\Activity;

class DailyActualController extends Controller
{
    use LogsActivity;
    public function __construct()
    {
        $this->middleware('auth');
    }
    /**
     * Show form to create a new report for a specific target
     */
    public function create($targetId)
    {
        try {

            $target = $this->getTargetWithDetails($targetId);

            if (!$target) {
                abort(404, 'Target tidak ditemukan');
            }

            // Check authorization
            if (Auth::user()->role == 'foreman' && Auth::id() != $target->foreman_id) {
                abort(403, 'Anda tidak diizinkan melaporkan target ini');
            }

            // Check if report already exists
            $existingReport = DB::selectOne("
                SELECT id FROM daily_actuals WHERE daily_target_id = ?
            ", [$targetId]);

            if ($existingReport) {
                $this->logInfo(
                    'daily_actual',
                    'view_create',
                    "Mencoba membuat laporan untuk target ID {$targetId} tapi sudah ada, redirect ke edit"
                );

                return redirect()->route('daily-actuals.edit', $existingReport->id)
                    ->with('info', 'Laporan sudah ada, silakan edit');
            }

            $this->logInfo(
                'daily_actual',
                'view_create',
                "Membuka form laporan untuk target ID {$targetId}: {$target->activity_code}"
            );

            $deviceInfo = [
                'userAgent' => request()->userAgent(),
                'ip' => request()->ip(),
                'platform' => $this->getPlatform(request()->userAgent()),
                'timestamp' => now()->toDateTimeString()
            ];

            return view('daily-actuals.create', compact('target', 'deviceInfo'));
        } catch (\Exception $e) {
            $this->logError('daily_actual', 'view_create', $e, ['target_id' => $targetId]);
            throw $e;
        }
    }
    public function store(Request $request)
    {
        // Batasi panjang location_name sebelum validasi
        if ($request->has('location_name') && strlen($request->location_name) > 355) {
            // Potong menjadi 350 karakter + ...
            $request->merge([
                'location_name' => substr($request->location_name, 0, 350) . '...'
            ]);
        }
        $validator = Validator::make($request->all(), [
            'daily_target_id' => 'required|exists:daily_targets,id',
            'actual_qty' => 'required|numeric|min:0',
            'manpower' => 'required|integer|min:0',
            'equipment' => 'required|integer|min:0',
            'working_hours' => 'required|numeric|min:0|max:24',
            'progress_percent' => 'required|numeric|min:0|max:100',
            'remarks' => 'nullable|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'location_name' => 'nullable|string|max:355',
            'photos' => 'nullable|array|max:10',
            'photos.*' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'device_info' => 'nullable|json'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Check if report already exists
        $existingReport = DB::selectOne("
            SELECT id FROM daily_actuals WHERE daily_target_id = ?
        ", [$request->daily_target_id]);

        if ($existingReport) {
            return redirect()->route('daily-actuals.edit', $existingReport->id)
                ->with('error', 'Laporan sudah ada');
        }

        DB::beginTransaction();

        try {
            // Get target info
            $target = DB::selectOne("
                SELECT dt.*, a.code as activity_code, a.name as activity_name, u.name as foreman_name
                FROM daily_targets dt
                JOIN activities a ON dt.activity_id = a.id
                JOIN users u ON dt.foreman_id = u.id
                WHERE dt.id = ?
            ", [$request->daily_target_id]);

            // Calculate progress
            $progressPercent = $request->progress_percent;
            if ($target && $target->planned_qty > 0) {
                $progressPercent = ($request->actual_qty / $target->planned_qty) * 100;
                if ($progressPercent > 100) $progressPercent = 100;
            }

            // Data untuk log
            $logData = [
                'daily_target_id' => $request->daily_target_id,
                'activity_code' => $target->activity_code,
                'activity_name' => $target->activity_name,
                'foreman_name' => $target->foreman_name,
                'target_date' => $target->target_date,
                'planned_qty' => $target->planned_qty,
                'actual_qty' => $request->actual_qty,
                'progress_percent' => $progressPercent,
                'manpower' => $request->manpower,
                'equipment' => $request->equipment,
                'working_hours' => $request->working_hours,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'location_name' => $request->location_name,
                'has_photos' => $request->hasFile('photos') ? count($request->file('photos')) : 0
            ];

            // Insert daily actual
            DB::insert("
                INSERT INTO daily_actuals 
                (daily_target_id, actual_qty, manpower, equipment, working_hours, 
                 progress_percent, remarks, latitude, longitude, location_name, 
                 device_info, is_offline, sync_status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ", [
                $request->daily_target_id,
                $request->actual_qty,
                $request->manpower,
                $request->equipment,
                $request->working_hours,
                $progressPercent,
                $request->remarks,
                $request->latitude,
                $request->longitude,
                $request->location_name,
                $request->device_info,
                0,
                'synced'
            ]);

            $actualId = DB::getPdo()->lastInsertId();

            // Handle photo uploads
            $uploadedPhotos = [];
            if ($request->hasFile('photos')) {
                $uploadedPhotos = $this->handlePhotoUploads($request->file('photos'), $actualId);
                $logData['uploaded_photos'] = count($uploadedPhotos);
                $logData['photo_names'] = array_column($uploadedPhotos, 'filename');
            }

            // LOG INSERT
            $this->logInsert(
                'daily_actual',
                'daily_actuals',
                $actualId,
                $logData,
                "Laporan harian dibuat untuk target ID {$request->daily_target_id}: {$target->activity_code} - progress {$progressPercent}%"
            );

            // Update target status
            DailyTarget::updateStatus($request->daily_target_id);
            Activity::updateProgressByTarget($request->daily_target_id);
            DB::commit();

            return redirect()->route('daily-actuals.show', $actualId)
                ->with('success', 'Laporan berhasil disimpan dengan ' . count($uploadedPhotos) . ' foto');
        } catch (\Exception $e) {
            DB::rollBack();

            $this->logError('daily_actual', 'insert', $e, [
                'request_data' => $request->all(),
                'target' => $target ?? null
            ]);

            return redirect()->back()
                ->with('error', 'Gagal menyimpan laporan: ' . $e->getMessage())
                ->withInput();
        }
    }


    /**
     * Display the specified report
     */
    public function show($id)
    {

        $actual = DB::selectOne("
            SELECT 
                da.*,
                dt.id as target_id,
                dt.activity_id,
                dt.foreman_id,
                dt.target_date,
                dt.planned_qty,
                dt.assigned_team,
                dt.notes as target_notes,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                p.name as project_name,
                p.code as project_code,
                u.name as foreman_name,
                u.phone as foreman_phone
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            WHERE da.id = ?
        ", [$id]);

        if (!$actual) {
            abort(404, 'Laporan tidak ditemukan');
        }

        // Get photos
        $photos = DB::select("
            SELECT * FROM report_photos 
            WHERE daily_actual_id = ?
            ORDER BY is_primary DESC, created_at ASC
        ", [$id]);

        // Decode device info
        $deviceInfo = $actual->device_info ? json_decode($actual->device_info, true) : null;

        return view('daily-actuals.show', compact('actual', 'photos', 'deviceInfo'));
    }

    /**
     * Show form to edit report
     */
    public function edit($id)
    {
        $actual = DB::selectOne("
            SELECT 
                da.*,
                dt.id as target_id,
                dt.activity_id,
                dt.foreman_id,
                dt.target_date,
                dt.planned_qty,
                dt.assigned_team,
                dt.notes as target_notes,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                p.name as project_name,
                p.code as project_code,
                u.name as foreman_name
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            WHERE da.id = ?
        ", [$id]);

        if (!$actual) {
            abort(404, 'Laporan tidak ditemukan');
        }

        // Check authorization
        if (Auth::user()->role == 'foreman' && Auth::id() != $actual->foreman_id) {
            abort(403, 'Anda tidak diizinkan mengedit laporan ini');
        }

        // Get photos
        $photos = DB::select("
            SELECT * FROM report_photos 
            WHERE daily_actual_id = ?
            ORDER BY is_primary DESC, created_at ASC
        ", [$id]);

        return view('daily-actuals.edit', compact('actual', 'photos'));
    }

    /**
     * Update the specified report
     */
    /**
     * Update the specified report
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'actual_qty' => 'required|numeric|min:0',
            'manpower' => 'required|integer|min:0',
            'equipment' => 'required|integer|min:0',
            'working_hours' => 'required|numeric|min:0|max:24',
            'progress_percent' => 'required|numeric|min:0|max:100',
            'remarks' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'location_name' => 'nullable|string',
            'photos' => 'nullable|array|max:10',
            'photos.*' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'deleted_photos' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        DB::beginTransaction();

        try {
            // Ambil data lama
            $oldData = $this->getOldData('daily_actuals', $id);

            // Get current report to check target_id
            $current = DB::selectOne("SELECT daily_target_id FROM daily_actuals WHERE id = ?", [$id]);

            // Ambil info target untuk log
            $target = DB::selectOne("
                SELECT a.code as activity_code, a.name as activity_name 
                FROM daily_targets dt
                JOIN activities a ON dt.activity_id = a.id
                WHERE dt.id = ?
            ", [$current->daily_target_id]);

            // Update main report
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

            // Handle deleted photos
            $deletedPhotos = [];
            if ($request->deleted_photos) {
                foreach ($request->deleted_photos as $photoId) {
                    $photo = DB::selectOne("SELECT file_path FROM report_photos WHERE id = ?", [$photoId]);
                    if ($photo) {
                        $path = str_replace('/storage', 'public', $photo->file_path);
                        Storage::delete($path);
                        DB::delete("DELETE FROM report_photos WHERE id = ?", [$photoId]);
                        $deletedPhotos[] = $photoId;
                    }
                }
            }

            // Handle new photos
            $uploadedPhotos = [];
            if ($request->hasFile('photos')) {
                $uploadedPhotos = $this->handlePhotoUploads($request->file('photos'), $id);
            }

            // Data baru untuk log
            $newData = [
                'actual_qty' => $request->actual_qty,
                'manpower' => $request->manpower,
                'equipment' => $request->equipment,
                'working_hours' => $request->working_hours,
                'progress_percent' => $request->progress_percent,
                'remarks' => $request->remarks,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'location_name' => $request->location_name,
                'deleted_photos' => $deletedPhotos,
                'new_photos' => count($uploadedPhotos)
            ];

            // LOG UPDATE
            $changes = $this->getChanges($oldData, $newData);
            $this->logUpdate(
                'daily_actual',
                'daily_actuals',
                $id,
                $oldData,
                $newData,
                "Laporan ID {$id} untuk {$target->activity_code} diperbarui. Perubahan: " . json_encode($changes)
            );

            // Update target status
            DailyTarget::updateStatus($current->daily_target_id);
            Activity::updateProgressByTarget($request->daily_target_id);
            DB::commit();

            return redirect()->route('daily-actuals.show', $id)
                ->with('success', 'Laporan berhasil diupdate dengan ' . count($uploadedPhotos) . ' foto baru');
        } catch (\Exception $e) {
            DB::rollBack();

            $this->logError('daily_actual', 'update', $e, [
                'actual_id' => $id,
                'request_data' => $request->all()
            ]);

            return redirect()->back()
                ->with('error', 'Gagal update laporan: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified report
     */
    public function destroy($id)
    {
        DB::beginTransaction();

        try {
            // Get target_id before delete
            $actual = DB::selectOne("SELECT daily_target_id FROM daily_actuals WHERE id = ?", [$id]);

            // Ambil data lama untuk log
            $oldData = $this->getOldData('daily_actuals', $id);

            // Ambil info target
            $target = DB::selectOne("
                SELECT a.code as activity_code 
                FROM daily_targets dt
                JOIN activities a ON dt.activity_id = a.id
                WHERE dt.id = ?
            ", [$actual->daily_target_id]);

            // Get photos to delete files
            $photos = DB::select("SELECT file_path FROM report_photos WHERE daily_actual_id = ?", [$id]);

            foreach ($photos as $photo) {
                $path = str_replace('/storage', 'public', $photo->file_path);
                Storage::delete($path);
            }

            // Delete report
            DB::delete("DELETE FROM daily_actuals WHERE id = ?", [$id]);

            // LOG DELETE
            $this->logDelete(
                'daily_actual',
                'daily_actuals',
                $id,
                $oldData,
                "Laporan ID {$id} untuk {$target->activity_code} dihapus. Foto: " . count($photos) . " file"
            );

            // Update target status
            if ($actual) {
                DailyTarget::updateStatus($actual->daily_target_id);
            }

            DB::commit();
            Activity::updateProgressByActual($id);
            return redirect()->route('dashboard')
                ->with('success', 'Laporan berhasil dihapus');
        } catch (\Exception $e) {
            DB::rollBack();

            $this->logError('daily_actual', 'delete', $e, ['actual_id' => $id]);

            return redirect()->back()
                ->with('error', 'Gagal hapus laporan: ' . $e->getMessage());
        }
    }



    /**
     * Handle multiple photo uploads
     */
    private function handlePhotoUploads($photos, $actualId)
    {
        $uploadedPhotos = [];
        $primarySet = false;

        // Create directory if not exists
        $year = date('Y');
        $month = date('m');
        $uploadPath = "public/reports/{$year}/{$month}";

        if (!Storage::exists($uploadPath)) {
            Storage::makeDirectory($uploadPath);
        }

        foreach ($photos as $index => $photo) {
            // Generate unique filename
            $extension = $photo->getClientOriginalExtension();
            $filename = 'report_' . $actualId . '_' . time() . '_' . Str::random(10) . '.' . $extension;

            // Store file
            $path = $photo->storeAs($uploadPath, $filename);

            // Get public URL
            $url = Storage::url($path);

            // Get file info
            $fileSize = $photo->getSize();
            $mimeType = $photo->getMimeType();

            // Get EXIF data for photos (if available)
            $metadata = null;
            if (in_array($extension, ['jpg', 'jpeg', 'JPG', 'JPEG'])) {
                try {
                    $exif = @exif_read_data($photo->getRealPath());
                    if ($exif) {
                        $metadata = [
                            'datetime' => $exif['DateTimeOriginal'] ?? null,
                            'make' => $exif['Make'] ?? null,
                            'model' => $exif['Model'] ?? null,
                            'gps' => $this->extractGPSFromExif($exif)
                        ];
                    }
                } catch (\Exception $e) {
                    // Ignore EXIF errors
                }
            }

            // Insert into report_photos table
            DB::insert("
                INSERT INTO report_photos 
                (daily_actual_id, file_name, file_path, file_size, mime_type, is_primary, metadata, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
            ", [
                $actualId,
                $filename,
                $url,
                $fileSize,
                $mimeType,
                !$primarySet && $index === 0 ? 1 : 0,
                $metadata ? json_encode($metadata) : null
            ]);

            $photoId = DB::getPdo()->lastInsertId();

            if (!$primarySet && $index === 0) {
                $primarySet = true;
            }

            $uploadedPhotos[] = [
                'id' => $photoId,
                'filename' => $filename,
                'url' => $url,
                'is_primary' => !$primarySet && $index === 0
            ];
        }

        // Update the photos JSON field in daily_actuals
        $allPhotos = DB::select("
            SELECT id, file_name, file_path, is_primary, metadata 
            FROM report_photos 
            WHERE daily_actual_id = ? 
            ORDER BY is_primary DESC, created_at
        ", [$actualId]);

        DB::update("
            UPDATE daily_actuals 
            SET photos = ?, photo = ?
            WHERE id = ?
        ", [
            json_encode($allPhotos),
            !empty($allPhotos) ? $allPhotos[0]->file_path : null,
            $actualId
        ]);

        return $uploadedPhotos;
    }

    /**
     * Extract GPS data from EXIF
     */
    private function extractGPSFromExif($exif)
    {
        if (!isset($exif['GPSLatitude']) || !isset($exif['GPSLongitude'])) {
            return null;
        }

        try {
            $lat = $this->gpsToDecimal($exif['GPSLatitude'], $exif['GPSLatitudeRef'] ?? 'N');
            $lng = $this->gpsToDecimal($exif['GPSLongitude'], $exif['GPSLongitudeRef'] ?? 'E');

            return [
                'lat' => $lat,
                'lng' => $lng
            ];
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Convert GPS coordinates to decimal
     */
    private function gpsToDecimal($gps, $ref)
    {
        $degrees = count($gps) > 0 ? $this->gpsPartToFloat($gps[0]) : 0;
        $minutes = count($gps) > 1 ? $this->gpsPartToFloat($gps[1]) : 0;
        $seconds = count($gps) > 2 ? $this->gpsPartToFloat($gps[2]) : 0;

        $decimal = $degrees + ($minutes / 60) + ($seconds / 3600);

        if ($ref == 'S' || $ref == 'W') {
            $decimal = -$decimal;
        }

        return round($decimal, 8);
    }

    /**
     * Convert GPS part to float
     */
    private function gpsPartToFloat($part)
    {
        if (is_string($part) && strpos($part, '/') !== false) {
            $parts = explode('/', $part);
            if (count($parts) == 2) {
                return floatval($parts[0]) / floatval($parts[1]);
            }
        }
        return floatval($part);
    }

    /**
     * Get platform from user agent
     */
    private function getPlatform($userAgent)
    {
        if (strpos($userAgent, 'Windows') !== false) return 'Windows';
        if (strpos($userAgent, 'Mac') !== false) return 'macOS';
        if (strpos($userAgent, 'Linux') !== false) return 'Linux';
        if (strpos($userAgent, 'Android') !== false) return 'Android';
        if (strpos($userAgent, 'iOS') !== false || strpos($userAgent, 'iPhone') !== false) return 'iOS';
        return 'Unknown';
    }

    /**
     * API endpoint for mobile app to save draft
     */
    public function saveDraft(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'daily_target_id' => 'required|exists:daily_targets,id',
            'draft_data' => 'required|json',
            'photos' => 'nullable|array',
            'device_info' => 'nullable|json'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        // Save or update draft
        DB::insert("
            INSERT INTO report_drafts (user_id, daily_target_id, draft_data, photos, device_info, last_modified, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, NOW(), NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                draft_data = VALUES(draft_data),
                photos = VALUES(photos),
                device_info = VALUES(device_info),
                last_modified = NOW(),
                updated_at = NOW()
        ", [
            Auth::id(),
            $request->daily_target_id,
            $request->draft_data,
            $request->photos ? json_encode($request->photos) : null,
            $request->device_info ? json_encode($request->device_info) : null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Draft saved successfully'
        ]);
    }

    /**
     * Sync offline reports
     */
    public function syncOfflineReports(Request $request)
    {
        $reports = $request->input('reports', []);
        $synced = [];
        $failed = [];

        DB::beginTransaction();

        try {
            foreach ($reports as $reportData) {
                try {
                    // Process each offline report
                    $validator = Validator::make($reportData, [
                        'daily_target_id' => 'required|exists:daily_targets,id',
                        'actual_qty' => 'required|numeric',
                        'manpower' => 'required|integer',
                        'equipment' => 'required|integer',
                        'working_hours' => 'required|numeric',
                        'progress_percent' => 'required|numeric',
                        'photos' => 'nullable|array'
                    ]);

                    if ($validator->fails()) {
                        $failed[] = [
                            'report' => $reportData,
                            'error' => $validator->errors()->first()
                        ];
                        continue;
                    }

                    // Check if already exists
                    $existing = DB::selectOne("
                        SELECT id FROM daily_actuals WHERE daily_target_id = ?
                    ", [$reportData['daily_target_id']]);

                    if ($existing) {
                        $failed[] = [
                            'report' => $reportData,
                            'error' => 'Laporan sudah ada'
                        ];
                        continue;
                    }

                    // Insert report
                    DB::insert("
                        INSERT INTO daily_actuals 
                        (daily_target_id, actual_qty, manpower, equipment, working_hours, 
                         progress_percent, remarks, latitude, longitude, location_name,
                         device_info, is_offline, sync_status, submitted_at, created_at, updated_at)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'synced', NOW(), NOW(), NOW())
                    ", [
                        $reportData['daily_target_id'],
                        $reportData['actual_qty'],
                        $reportData['manpower'],
                        $reportData['equipment'],
                        $reportData['working_hours'],
                        $reportData['progress_percent'],
                        $reportData['remarks'] ?? null,
                        $reportData['latitude'] ?? null,
                        $reportData['longitude'] ?? null,
                        $reportData['location_name'] ?? null,
                        $reportData['device_info'] ?? null
                    ]);

                    $actualId = DB::getPdo()->lastInsertId();

                    // Handle photos if any
                    if (!empty($reportData['photos'])) {
                        // Process base64 photos or URLs
                        foreach ($reportData['photos'] as $photoData) {
                            // Save photo logic here
                        }
                    }

                    // Update status target
                    DailyTarget::updateStatus($reportData['daily_target_id']);

                    $synced[] = $actualId;
                } catch (\Exception $e) {
                    $failed[] = [
                        'report' => $reportData,
                        'error' => $e->getMessage()
                    ];
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'synced' => count($synced),
                'failed' => count($failed),
                'failed_details' => $failed
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Sync failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get report with photos (API)
     */
    public function getReportWithPhotos($id)
    {
        $report = DB::selectOne("
            SELECT 
                da.*,
                dt.planned_qty,
                dt.target_date,
                a.name as activity_name,
                a.code as activity_code,
                a.unit,
                p.name as project_name,
                u.name as foreman_name
            FROM daily_actuals da
            JOIN daily_targets dt ON da.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            WHERE da.id = ?
        ", [$id]);

        if (!$report) {
            return response()->json(['success' => false, 'message' => 'Report not found'], 404);
        }

        // Get photos
        $photos = DB::select("
            SELECT id, file_name, file_path, is_primary, metadata
            FROM report_photos
            WHERE daily_actual_id = ?
            ORDER BY is_primary DESC, created_at
        ", [$id]);

        return response()->json([
            'success' => true,
            'data' => [
                'report' => $report,
                'photos' => $photos,
                'location' => $report->latitude && $report->longitude ? [
                    'lat' => $report->latitude,
                    'lng' => $report->longitude,
                    'name' => $report->location_name
                ] : null
            ]
        ]);
    }

    /**
     * Delete draft
     */
    public function deleteDraft($targetId)
    {
        DB::delete("
            DELETE FROM report_drafts 
            WHERE user_id = ? AND daily_target_id = ?
        ", [Auth::id(), $targetId]);

        return response()->json([
            'success' => true,
            'message' => 'Draft deleted'
        ]);
    }

    // PASTIKAN METHOD INI ADA - getTargetWithDetails
    private function getTargetWithDetails($targetId)
    {
        return DB::selectOne("
        SELECT 
            dt.*,
            a.name as activity_name,
            a.code as activity_code,
            a.unit,
            p.name as project_name,
            p.location as project_location,
            u.name as foreman_name,
            u.id as foreman_id
        FROM daily_targets dt
        JOIN activities a ON dt.activity_id = a.id
        JOIN projects p ON a.project_id = p.id
        JOIN users u ON dt.foreman_id = u.id
        WHERE dt.id = ?
    ", [$targetId]);
    }
}
