<?php
// app/Exports/ProjectProgressExport.php
namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

class ProjectProgressExport implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize
{
    protected $projectId;

    public function __construct($projectId)
    {
        $this->projectId = $projectId;
    }

    public function collection()
    {
        return DB::select("
            SELECT 
                a.code,
                a.name as activity_name,
                a.unit,
                a.planned_qty_total,
                a.actual_qty_total,
                a.progress_percent,
                a.status,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                COUNT(DISTINCT c.id) as total_constraints,
                SUM(CASE WHEN c.status = 'open' THEN 1 ELSE 0 END) as open_constraints
            FROM activities a
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id
            WHERE a.project_id = ?
            GROUP BY a.id, a.code, a.name, a.unit, a.planned_qty_total, 
                     a.actual_qty_total, a.progress_percent, a.status
            ORDER BY a.code
        ", [$this->projectId]);
    }

    public function headings(): array
    {
        return [
            'Kode',
            'Aktivitas',
            'Unit',
            'Total Target',
            'Total Aktual',
            'Progress (%)',
            'Status',
            'Jumlah Target',
            'Jumlah Laporan',
            'Total Kendala',
            'Kendala Aktif'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->getStyle('A1:K1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FF4472C4');
        $sheet->getStyle('A1:K1')->getFont()->getColor()->setARGB(Color::COLOR_WHITE);

        return [];
    }
}
