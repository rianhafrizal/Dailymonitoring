{{-- resources/views/pdf/daily-report.blade.php --}}
<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            line-height: 1.4;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .header h1 {
            margin: 0;
            font-size: 18px;
            text-transform: uppercase;
        }

        .header h3 {
            margin: 5px 0;
            font-size: 14px;
            color: #555;
        }

        .info-section {
            margin-bottom: 20px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 5px;
            border: 1px solid #ddd;
        }

        .info-table td.label {
            font-weight: bold;
            width: 150px;
            background-color: #e9ecef;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        table.data-table th {
            background-color: #007bff;
            color: white;
            padding: 8px;
            text-align: center;
            font-weight: bold;
            border: 1px solid #0056b3;
        }

        table.data-table td {
            padding: 6px;
            border: 1px solid #ddd;
            text-align: center;
        }

        table.data-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .summary-box {
            display: inline-block;
            width: 23%;
            margin: 0 1%;
            padding: 10px;
            background-color: #28a745;
            color: white;
            text-align: center;
            border-radius: 5px;
        }

        .summary-box .label {
            font-size: 10px;
            text-transform: uppercase;
        }

        .summary-box .value {
            font-size: 18px;
            font-weight: bold;
        }

        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 5px;
        }

        .badge {
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
        }

        .badge-success {
            background-color: #28a745;
            color: white;
        }

        .badge-warning {
            background-color: #ffc107;
            color: black;
        }

        .badge-danger {
            background-color: #dc3545;
            color: white;
        }

        .text-danger {
            color: #dc3545;
        }

        .text-success {
            color: #28a745;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>{{ $title }}</h1>
        <h3>{{ $project->name }} ({{ $project->code }})</h3>
        <h4>Tanggal: {{ date('d F Y', strtotime($date)) }}</h4>
    </div>

    <div class="info-section">
        <table class="info-table">
            <tr>
                <td class="label">Lokasi Proyek:</td>
                <td>{{ $project->location }}</td>
                <td class="label">Status Proyek:</td>
                <td>{{ ucfirst($project->status) }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal Laporan:</td>
                <td>{{ date('d/m/Y', strtotime($date)) }}</td>
                <td class="label">Generated At:</td>
                <td>{{ $generated_at }}</td>
            </tr>
        </table>
    </div>

    <div style="margin: 20px 0; text-align: center;">
        <div class="summary-box">
            <div class="label">Total Target</div>
            <div class="value">{{ $summary->total_targets ?? 0 }}</div>
        </div>
        <div class="summary-box">
            <div class="label">Sudah Lapor</div>
            <div class="value">{{ $summary->reported ?? 0 }}</div>
        </div>
        <div class="summary-box">
            <div class="label">Ada Kendala</div>
            <div class="value">{{ $summary->has_constraint ?? 0 }}</div>
        </div>
        <div class="summary-box">
            <div class="label">Rata-rata</div>
            <div class="value">{{ number_format($summary->avg_achievement ?? 0, 2) }}%</div>
        </div>
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Aktivitas</th>
                <th>Foreman</th>
                <th>Target</th>
                <th>Aktual</th>
                <th>Progress</th>
                <th>Pencapaian</th>
                <th>Kendala</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($reports as $index => $report)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $report->activity_code }} - {{ $report->activity_name }}</td>
                    <td>{{ $report->foreman_name }}</td>
                    <td>{{ number_format($report->planned_qty, 2) }}</td>
                    <td>{{ number_format($report->actual_qty, 2) }}</td>
                    <td>{{ number_format($report->progress_percent, 2) }}%</td>
                    <td>
                        @if ($report->achievement_percent >= 100)
                            <span
                                class="badge badge-success">{{ number_format($report->achievement_percent, 2) }}%</span>
                        @elseif($report->achievement_percent >= 80)
                            <span
                                class="badge badge-warning">{{ number_format($report->achievement_percent, 2) }}%</span>
                        @else
                            <span
                                class="badge badge-danger">{{ number_format($report->achievement_percent, 2) }}%</span>
                        @endif
                    </td>
                    <td>
                        @if ($report->constraint_category)
                            <span class="badge badge-danger">{{ $report->constraint_category }}</span>
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ ucfirst($report->target_status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if (count($constraints) > 0)
        <div style="margin-top: 20px;">
            <h4>Kendala yang Dilaporkan:</h4>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Aktivitas</th>
                        <th>Foreman</th>
                        <th>Kategori</th>
                        <th>Severity</th>
                        <th>Deskripsi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($constraints as $constraint)
                        <tr>
                            <td>{{ $constraint->activity_name }}</td>
                            <td>{{ $constraint->foreman_name }}</td>
                            <td>
                                <span
                                    class="badge badge-{{ $constraint->severity == 'critical' ? 'danger' : ($constraint->severity == 'high' ? 'warning' : 'info') }}">
                                    {{ ucfirst($constraint->category ?? $constraint->constraint_category) }}
                                </span>
                            </td>
                            <td>{{ ucfirst($constraint->severity ?? $constraint->constraint_severity) }}</td>
                            <td>{{ $constraint->description ?? $constraint->constraint_description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="footer">
        <p>Laporan ini digenerate otomatis oleh Daily Reporting System pada {{ $generated_at }}</p>
    </div>
</body>

</html>
