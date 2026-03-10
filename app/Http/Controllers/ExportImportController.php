<?php
// app/Http/Controllers/ExportImportController.php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\PDF;
use App\Exports\DailyReportExport;
use App\Exports\ProjectProgressExport;
use App\Imports\DailyTargetImport;

class ExportImportController extends Controller
{
    // ==================== EXPORT EXCEL ====================

    public function exportDailyReport(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $fileName = 'daily_report_' . date('Ymd') . '.xlsx';

        return Excel::download(
            new DailyReportExport(
                $request->project_id,
                $request->start_date,
                $request->end_date
            ),
            $fileName
        );
    }

    public function exportProjectProgress($projectId)
    {
        $project = DB::selectOne("SELECT * FROM projects WHERE id = ?", [$projectId]);
        $fileName = 'progress_' . $project->code . '_' . date('Ymd') . '.xlsx';

        return Excel::download(new ProjectProgressExport($projectId), $fileName);
    }

    public function exportTemplate()
    {
        $headers = [
            'kode_aktivitas',
            'foreman',
            'tanggal',
            'target',
            'tim',
            'catatan'
        ];

        $data = [
            $headers,
            ['STR-001', 'Foreman Lapangan', '2024-01-15', '25.5', 'Tim A', 'Pekerjaan struktur lantai 1'],
            ['ARC-001', 'Foreman Lapangan', '2024-01-15', '50.0', 'Tim B', 'Pemasangan dinding'],
        ];

        return Excel::download(new class($data) implements \Maatwebsite\Excel\Concerns\FromArray {
            protected $data;
            public function __construct($data)
            {
                $this->data = $data;
            }
            public function array(): array
            {
                return $this->data;
            }
        }, 'template_import_target.xlsx');
    }

    // ==================== IMPORT EXCEL ====================

    public function showImportForm()
    {
        $projects = DB::select("SELECT id, name, code FROM projects WHERE status = 'active'");
        return view('import.form', compact('projects'));
    }

    public function importDailyTarget(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'file' => 'required|mimes:xlsx,xls|max:5120', // max 5MB
        ]);

        try {
            $import = new DailyTargetImport($request->project_id);
            Excel::import($import, $request->file('file'));

            $results = $import->getResults();

            if ($results['error'] > 0) {
                return redirect()->back()
                    ->with('warning', "Import selesai dengan {$results['success']} sukses, {$results['error']} gagal")
                    ->with('errors', $results['errors']);
            }

            return redirect()->back()
                ->with('success', "Berhasil mengimport {$results['success']} data target harian");
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal import file: ' . $e->getMessage());
        }
    }

    // ==================== REPORT PDF ====================

    public function generatePDF(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'report_type' => 'required|in:daily,weekly,monthly,progress',
            'start_date' => 'required_if:report_type,daily,weekly,monthly|date',
            'end_date' => 'required_if:report_type,weekly,monthly|date|after_or_equal:start_date',
        ]);

        switch ($request->report_type) {
            case 'daily':
                return $this->generateDailyPDF($request);
            case 'weekly':
                return $this->generateWeeklyPDF($request);
            case 'monthly':
                return $this->generateMonthlyPDF($request);
            case 'progress':
                return $this->generateProgressPDF($request->project_id);
        }
    }

    // app/Http/Controllers/ExportImportController.php

    private function generateDailyPDF($request)
    {
        $project = DB::selectOne("SELECT * FROM projects WHERE id = ?", [$request->project_id]);

        $reports = DB::select("
        SELECT * FROM vw_daily_performance 
        WHERE project_id = ? AND target_date = ?
        ORDER BY activity_code
    ", [$request->project_id, $request->start_date]);

        $summary = DB::selectOne("
        SELECT 
            COUNT(*) as total_targets,
            SUM(CASE WHEN actual_qty > 0 THEN 1 ELSE 0 END) as reported,
            SUM(CASE WHEN constraint_id IS NOT NULL THEN 1 ELSE 0 END) as has_constraint,
            COALESCE(AVG(achievement_percent), 0) as avg_achievement
        FROM vw_daily_performance 
        WHERE project_id = ? AND target_date = ?
    ", [$request->project_id, $request->start_date]);

        // PERBAIKAN: Sesuaikan nama kolom dengan view yang baru
        $constraints = DB::select("
        SELECT 
            constraint_category as category,
            constraint_severity as severity,
            constraint_description as description,
            activity_name,
            foreman_name
        FROM vw_daily_performance 
        WHERE project_id = ? AND target_date = ? AND constraint_id IS NOT NULL
    ", [$request->project_id, $request->start_date]);

        $data = [
            'title' => 'LAPORAN HARIAN',
            'project' => $project,
            'date' => $request->start_date,
            'reports' => $reports,
            'summary' => $summary,
            'constraints' => $constraints,
            'generated_at' => date('d/m/Y H:i:s')
        ];

        $pdf = PDF::loadView('pdf.daily-report', $data);
        $pdf->setPaper('A4', 'landscape');

        $filename = 'daily_report_' . $project->code . '_' . $request->start_date . '.pdf';
        return $pdf->download($filename);
    }

    private function generateWeeklyPDF($request)
    {
        $project = DB::selectOne("SELECT * FROM projects WHERE id = ?", [$request->project_id]);

        $reports = DB::select("
            SELECT 
                target_date,
                COUNT(*) as total_targets,
                SUM(CASE WHEN actual_qty > 0 THEN 1 ELSE 0 END) as completed,
                COALESCE(AVG(achievement_percent), 0) as avg_achievement,
                COUNT(constraint_id) as total_constraints
            FROM vw_daily_performance 
            WHERE project_id = ? AND target_date BETWEEN ? AND ?
            GROUP BY target_date
            ORDER BY target_date
        ", [$request->project_id, $request->start_date, $request->end_date]);

        $activities = DB::select("
            SELECT 
                a.name as activity_name,
                SUM(dt.planned_qty) as total_planned,
                SUM(COALESCE(da.actual_qty, 0)) as total_actual,
                (SUM(COALESCE(da.actual_qty, 0)) / NULLIF(SUM(dt.planned_qty), 0)) * 100 as achievement
            FROM activities a
            JOIN daily_targets dt ON a.id = dt.activity_id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE a.project_id = ? AND dt.target_date BETWEEN ? AND ?
            GROUP BY a.id, a.name
        ", [$request->project_id, $request->start_date, $request->end_date]);

        $data = [
            'title' => 'LAPORAN MINGGUAN',
            'project' => $project,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'reports' => $reports,
            'activities' => $activities,
            'generated_at' => date('d/m/Y H:i:s')
        ];

        $pdf = PDF::loadView('pdf.weekly-report', $data);
        $pdf->setPaper('A4', 'landscape');

        $filename = 'weekly_report_' . $project->code . '_' . $request->start_date . '.pdf';
        return $pdf->download($filename);
    }

    private function generateMonthlyPDF($request)
    {
        $project = DB::selectOne("SELECT * FROM projects WHERE id = ?", [$request->project_id]);

        $monthly = DB::select("
            SELECT 
                DATE_FORMAT(target_date, '%Y-%m') as month,
                COUNT(DISTINCT target_date) as working_days,
                COUNT(*) as total_targets,
                SUM(planned_qty) as total_planned,
                SUM(actual_qty) as total_actual,
                (SUM(actual_qty) / NULLIF(SUM(planned_qty), 0)) * 100 as achievement
            FROM vw_daily_performance 
            WHERE project_id = ? 
                AND target_date BETWEEN ? AND ?
            GROUP BY DATE_FORMAT(target_date, '%Y-%m')
        ", [$request->project_id, $request->start_date, $request->end_date]);

        $data = [
            'title' => 'LAPORAN BULANAN',
            'project' => $project,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'monthly' => $monthly,
            'generated_at' => date('d/m/Y H:i:s')
        ];

        $pdf = PDF::loadView('pdf.monthly-report', $data);
        $pdf->setPaper('A4', 'portrait');

        $filename = 'monthly_report_' . $project->code . '_' . date('Ym', strtotime($request->start_date)) . '.pdf';
        return $pdf->download($filename);
    }

    private function generateProgressPDF($projectId)
    {
        $project = DB::selectOne("SELECT * FROM projects WHERE id = ?", [$projectId]);

        $progress = DB::select("
            SELECT * FROM vw_project_progress WHERE id = ?
        ", [$projectId]);

        $activities = DB::select("
            SELECT 
                code,
                name,
                unit,
                planned_qty_total,
                actual_qty_total,
                progress_percent,
                status,
                DATEDIFF(planned_end_date, CURDATE()) as days_remaining
            FROM activities 
            WHERE project_id = ?
            ORDER BY code
        ", [$projectId]);

        $constraints = DB::select("
            SELECT 
                c.category,
                c.severity,
                c.description,
                a.name as activity_name,
                c.status
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            JOIN activities a ON dt.activity_id = a.id
            WHERE a.project_id = ? AND c.status = 'open'
            ORDER BY c.severity DESC
        ", [$projectId]);

        $data = [
            'title' => 'LAPORAN PROGRES PROYEK',
            'project' => $project,
            'progress' => $progress[0] ?? null,
            'activities' => $activities,
            'constraints' => $constraints,
            'generated_at' => date('d/m/Y H:i:s')
        ];

        $pdf = PDF::loadView('pdf.progress-report', $data);
        $pdf->setPaper('A4', 'landscape');

        $filename = 'progress_report_' . $project->code . '_' . date('Ymd') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Export Weekly Report to Excel
     */
    public function exportWeekly(Request $request)
    {
        $weekStart = $request->get('week_start', date('Y-m-d', strtotime('monday this week')));
        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));

        $data = DB::select("
            SELECT 
                p.name as project_name,
                p.code as project_code,
                a.code as activity_code,
                a.name as activity_name,
                dt.target_date,
                dt.planned_qty,
                a.unit,
                COALESCE(da.actual_qty, 0) as actual_qty,
                COALESCE(da.progress_percent, 0) as progress_percent,
                u.name as foreman_name,
                dt.status as target_status,
                c.category as constraint_category,
                c.severity as constraint_severity
            FROM daily_targets dt
            JOIN activities a ON dt.activity_id = a.id
            JOIN projects p ON a.project_id = p.id
            JOIN users u ON dt.foreman_id = u.id
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status = 'open'
            WHERE dt.target_date BETWEEN ? AND ?
            ORDER BY p.code, a.code, dt.target_date
        ", [$weekStart, $weekEnd]);

        $summary = DB::selectOne("
            SELECT 
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as total_reports,
                COUNT(DISTINCT c.id) as total_constraints,
                ROUND(AVG(da.progress_percent), 2) as avg_progress,
                ROUND(
                    (SELECT COUNT(DISTINCT da2.id) * 100.0 / NULLIF(COUNT(DISTINCT dt.id), 0)
                     FROM daily_targets dt2
                     LEFT JOIN daily_actuals da2 ON dt2.id = da2.daily_target_id
                     WHERE dt2.target_date BETWEEN ? AND ?), 2
                ) as completion_rate
            FROM daily_targets dt
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            LEFT JOIN constraints c ON dt.id = c.daily_target_id AND c.status = 'open'
            WHERE dt.target_date BETWEEN ? AND ?
        ", [$weekStart, $weekEnd, $weekStart, $weekEnd]);

        $filename = 'weekly_report_' . date('Y-m-d', strtotime($weekStart)) . '.xlsx';

        return Excel::download(
            new class($data, $summary, $weekStart, $weekEnd) implements
                \Maatwebsite\Excel\Concerns\FromCollection,
                \Maatwebsite\Excel\Concerns\WithHeadings,
                \Maatwebsite\Excel\Concerns\WithMapping,
                \Maatwebsite\Excel\Concerns\WithTitle,
                \Maatwebsite\Excel\Concerns\WithStyles {

                protected $data;
                protected $summary;
                protected $weekStart;
                protected $weekEnd;

                public function __construct($data, $summary, $weekStart, $weekEnd)
                {
                    $this->data = $data;
                    $this->summary = $summary;
                    $this->weekStart = $weekStart;
                    $this->weekEnd = $weekEnd;
                }

                public function collection()
                {
                    return collect($this->data);
                }

                public function headings(): array
                {
                    return [
                        'Project',
                        'Project Code',
                        'Activity Code',
                        'Activity Name',
                        'Date',
                        'Planned Qty',
                        'Unit',
                        'Actual Qty',
                        'Progress %',
                        'Foreman',
                        'Status',
                        'Constraint Category',
                        'Constraint Severity'
                    ];
                }

                public function map($row): array
                {
                    return [
                        $row->project_name,
                        $row->project_code,
                        $row->activity_code,
                        $row->activity_name,
                        date('d/m/Y', strtotime($row->target_date)),
                        $row->planned_qty,
                        $row->unit,
                        $row->actual_qty,
                        $row->progress_percent,
                        $row->foreman_name,
                        ucfirst(str_replace('_', ' ', $row->target_status)),
                        $row->constraint_category ?? '-',
                        $row->constraint_severity ?? '-'
                    ];
                }

                public function title(): string
                {
                    return 'Weekly Report';
                }

                public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
                {
                    // Add summary at the top
                    $sheet->insertNewRowBefore(1, 2);
                    $sheet->setCellValue('A1', 'WEEKLY REPORT');
                    $sheet->setCellValue('A2', 'Period: ' . date('d/m/Y', strtotime($this->weekStart)) . ' - ' . date('d/m/Y', strtotime($this->weekEnd)));
                    $sheet->setCellValue('A3', 'Generated: ' . date('d/m/Y H:i:s'));

                    $sheet->getStyle('A1:A3')->getFont()->setBold(true);

                    // Style headers
                    $sheet->getStyle('A4:M4')->getFont()->setBold(true);
                    $sheet->getStyle('A4:M4')->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FF4472C4');
                    $sheet->getStyle('A4:M4')->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE);

                    return [];
                }
            },
            $filename
        );
    }

    /**
     * Export Weekly Report to PDF
     */
    public function exportWeeklyPDF(Request $request)
    {
        $weekStart = $request->get('week_start', date('Y-m-d', strtotime('monday this week')));
        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));

        $projects = DB::select("
            SELECT 
                p.*,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as completed_targets,
                ROUND(COUNT(DISTINCT da.id) * 100.0 / NULLIF(COUNT(DISTINCT dt.id), 0), 2) as completion_rate
            FROM projects p
            LEFT JOIN activities a ON p.id = a.project_id
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id AND dt.target_date BETWEEN ? AND ?
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            GROUP BY p.id
        ", [$weekStart, $weekEnd]);

        $activities = DB::select("
            SELECT 
                a.*,
                p.name as project_name,
                p.code as project_code,
                COUNT(DISTINCT dt.id) as total_targets,
                COUNT(DISTINCT da.id) as completed_targets,
                COALESCE(SUM(dt.planned_qty), 0) as total_planned,
                COALESCE(SUM(da.actual_qty), 0) as total_actual
            FROM activities a
            JOIN projects p ON a.project_id = p.id
            LEFT JOIN daily_targets dt ON a.id = dt.activity_id AND dt.target_date BETWEEN ? AND ?
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            GROUP BY a.id
            ORDER BY p.code, a.code
        ", [$weekStart, $weekEnd]);

        $constraints = DB::select("
            SELECT 
                c.category,
                c.severity,
                COUNT(*) as total
            FROM constraints c
            JOIN daily_targets dt ON c.daily_target_id = dt.id
            WHERE dt.target_date BETWEEN ? AND ?
            GROUP BY c.category, c.severity
            ORDER BY c.category, 
                CASE c.severity 
                    WHEN 'critical' THEN 1
                    WHEN 'high' THEN 2
                    WHEN 'medium' THEN 3
                    WHEN 'low' THEN 4
                END
        ", [$weekStart, $weekEnd]);

        $ppc = DB::selectOne("
            SELECT 
                COUNT(*) as total_planned,
                COUNT(da.id) as total_completed,
                ROUND(COUNT(da.id) * 100.0 / NULLIF(COUNT(*), 0), 2) as ppc
            FROM daily_targets dt
            LEFT JOIN daily_actuals da ON dt.id = da.daily_target_id
            WHERE dt.target_date BETWEEN ? AND ?
        ", [$weekStart, $weekEnd]);

        $data = [
            'title' => 'WEEKLY REPORT',
            'weekStart' => $weekStart,
            'weekEnd' => $weekEnd,
            'projects' => $projects,
            'activities' => $activities,
            'constraints' => $constraints,
            'ppc' => $ppc,
            'generated_at' => date('d/m/Y H:i:s')
        ];

        $pdf = PDF::loadView('pdf.weekly-report', $data);
        $pdf->setPaper('A4', 'landscape');

        $filename = 'weekly_report_' . date('Y-m-d', strtotime($weekStart)) . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Export Monthly Report to Excel
     */
    public function exportMonthly(Request $request)
    {
        $month = $request->get('month', date('Y-m'));
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        // Similar implementation as weekly but for monthly
        // ...
    }

    /**
     * Export Monthly Report to PDF
     */
    public function exportMonthlyPDF(Request $request)
    {
        $month = $request->get('month', date('Y-m'));
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        // Similar implementation as weekly but for monthly
        // ...
    }
}
