<?php
// app/Exports/DailyReportExport.php
namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class DailyReportExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $projectId;
    protected $startDate;
    protected $endDate;

    public function __construct($projectId, $startDate, $endDate)
    {
        $this->projectId = $projectId;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
    }

    public function collection()
    {
        return DB::select("
            SELECT 
                p.name as project_name,
                a.code as activity_code,
                a.name as activity_name,
                dt.target_date,
                dt.planned_qty,
                COALESCE(da.actual_qty, 0) as actual_qty,
                COALESCE(da.manpower, 0) as manpower,
                COALESCE(da.equipment, 0) as equipment,
                COALESCE(da.working_hours, 0) as working_hours,
                COALESCE(da.progress_percent, 0) as progress_percent,
                CASE 
                    WHEN dt.planned_qty > 0 
                    THEN (COALESCE(da.actual_qty, 0) / dt.planned_qty) * 100
                    ELSE 0 
                END as achievement,
                u.name as foreman_name,
                c.category as constraint_category,
                c.description as constraint_description,
                dt.status
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status = 'open'
            WHERE p.id = ? 
                AND dt.target_date BETWEEN ? AND ?
            ORDER BY dt.target_date, a.code
        ", [$this->projectId, $this->startDate, $this->endDate]);
    }

    public function headings(): array
    {
        return [
            'Proyek',
            'Kode Aktivitas',
            'Aktivitas',
            'Tanggal',
            'Target',
            'Aktual',
            'Tenaga Kerja',
            'Alat',
            'Jam Kerja',
            'Progress (%)',
            'Pencapaian (%)',
            'Foreman',
            'Kategori Kendala',
            'Deskripsi Kendala',
            'Status'
        ];
    }

    public function map($row): array
    {
        return [
            $row->project_name,
            $row->activity_code,
            $row->activity_name,
            date('d/m/Y', strtotime($row->target_date)),
            number_format($row->planned_qty, 2),
            number_format($row->actual_qty, 2),
            $row->manpower,
            $row->equipment,
            number_format($row->working_hours, 2),
            number_format($row->progress_percent, 2),
            number_format($row->achievement, 2),
            $row->foreman_name,
            $row->constraint_category ?? '-',
            $row->constraint_description ?? '-',
            ucfirst($row->status)
        ];
    }

    public function styles(Worksheet $sheet)
    {
        // Style untuk header
        $sheet->getStyle('A1:O1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Style untuk seluruh data
        $sheet->getStyle('A2:O' . $sheet->getHighestRow())->applyFromArray([
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        return [];
    }
}
