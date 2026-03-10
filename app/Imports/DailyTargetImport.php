<?php
// app/Imports/DailyTargetImport.php
namespace App\Imports;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\SkipOnError;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\WithChunkReading;

class DailyTargetImport implements ToModel, WithHeadingRow, WithValidation, SkipOnError, WithChunkReading
{
    use Importable;

    protected $projectId;
    protected $successCount = 0;
    protected $errorCount = 0;
    protected $errors = [];

    public function __construct($projectId)
    {
        $this->projectId = $projectId;
    }

    public function model(array $row)
    {
        // Cari activity_id berdasarkan kode aktivitas
        $activity = DB::selectOne("
            SELECT id FROM activities 
            WHERE project_id = ? AND code = ?
        ", [$this->projectId, $row['kode_aktivitas']]);

        if (!$activity) {
            $this->errors[] = "Aktivitas dengan kode {$row['kode_aktivitas']} tidak ditemukan";
            $this->errorCount++;
            return null;
        }

        // Cari foreman_id berdasarkan nama
        $foreman = DB::selectOne("
            SELECT id FROM users 
            WHERE role = 'foreman' AND name LIKE ?
        ", ["%{$row['foreman']}%"]);

        if (!$foreman) {
            $this->errors[] = "Foreman dengan nama {$row['foreman']} tidak ditemukan";
            $this->errorCount++;
            return null;
        }

        // Parse tanggal
        $targetDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row['tanggal'])
            ->format('Y-m-d');

        // Insert daily target
        DB::insert("
            INSERT INTO daily_targets 
            (activity_id, foreman_id, target_date, planned_qty, assigned_team, notes, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())
        ", [
            $activity->id,
            $foreman->id,
            $targetDate,
            $row['target'],
            $row['tim'] ?? null,
            $row['catatan'] ?? null
        ]);

        $this->successCount++;
        return null;
    }

    public function rules(): array
    {
        return [
            'kode_aktivitas' => 'required|string',
            'foreman' => 'required|string',
            'tanggal' => 'required',
            'target' => 'required|numeric|min:0',
            'tim' => 'nullable|string',
            'catatan' => 'nullable|string',
        ];
    }

    public function chunkSize(): int
    {
        return 100;
    }

    public function onError(\Throwable $e)
    {
        $this->errors[] = $e->getMessage();
        $this->errorCount++;
    }

    public function getResults()
    {
        return [
            'success' => $this->successCount,
            'error' => $this->errorCount,
            'errors' => $this->errors
        ];
    }
}
