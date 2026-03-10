{{-- resources/views/pdf/weekly-report.blade.php --}}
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

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th {
            background-color: #007bff;
            color: white;
            padding: 8px;
            text-align: center;
            border: 1px solid #0056b3;
        }

        td {
            padding: 6px;
            border: 1px solid #ddd;
            text-align: center;
        }

        tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .section-title {
            background-color: #17a2b8;
            color: white;
            padding: 8px;
            margin-top: 20px;
            border-radius: 3px;
        }

        .badge-success {
            background-color: #28a745;
            color: white;
            padding: 3px 6px;
            border-radius: 3px;
        }

        .badge-warning {
            background-color: #ffc107;
            color: black;
            padding: 3px 6px;
            border-radius: 3px;
        }

        .badge-danger {
            background-color: #dc3545;
            color: white;
            padding: 3px 6px;
            border-radius: 3px;
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>{{ $title }}</h1>
        <h3>{{ $project->name }} ({{ $project->code }})</h3>
        <h4>Periode: {{ date('d F Y', strtotime($start_date)) }} - {{ date('d F Y', strtotime($end_date)) }}</h4>
    </div>

    <h4 class="section-title">Rekapitulasi Harian</h4>
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Total Target</th>
                <th>Selesai</th>
                <th>Rata-rata Pencapaian</th>
                <th>Total Kendala</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($reports as $report)
                <tr>
                    <td>{{ date('d/m/Y', strtotime($report->target_date)) }}</td>
                    <td>{{ $report->total_targets }}</td>
                    <td>{{ $report->completed }}</td>
                    <td>{{ number_format($report->avg_achievement, 2) }}%</td>
                    <td>{{ $report->total_constraints }}</td>
                    <td>
                        @if ($report->avg_achievement >= 90)
                            <span class="badge-success">Baik</span>
                        @elseif($report->avg_achievement >= 70)
                            <span class="badge-warning">Cukup</span>
                        @else
                            <span class="badge-danger">Kurang</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h4 class="section-title">Performa per Aktivitas</h4>
    <table>
        <thead>
            <tr>
                <th>Aktivitas</th>
                <th>Total Target</th>
                <th>Total Aktual</th>
                <th>Pencapaian</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($activities as $activity)
                <tr>
                    <td>{{ $activity->activity_name }}</td>
                    <td>{{ number_format($activity->total_planned, 2) }}</td>
                    <td>{{ number_format($activity->total_actual, 2) }}</td>
                    <td>
                        @if ($activity->achievement >= 100)
                            <span class="badge-success">{{ number_format($activity->achievement, 2) }}%</span>
                        @elseif($activity->achievement >= 80)
                            <span class="badge-warning">{{ number_format($activity->achievement, 2) }}%</span>
                        @else
                            <span class="badge-danger">{{ number_format($activity->achievement, 2) }}%</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>
