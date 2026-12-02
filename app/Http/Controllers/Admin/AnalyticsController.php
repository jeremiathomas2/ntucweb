<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Analytics;
use Illuminate\Http\Request;

/**
 * Thin HTTP layer over the {@see Analytics} service: aggregated JSON for the
 * dashboard charts and a CSV export that honours the active filters.
 */
class AnalyticsController extends Controller
{
    public function __construct(private readonly Analytics $analytics) {}

    public function index(Request $request)
    {
        return response()->json($this->analytics->cached($this->analytics->params($request)));
    }

    public function export(Request $request)
    {
        $data = $this->analytics->build($this->analytics->params($request));

        $filename = 'tucasa-analytics-'.$data['range']['from'].'_to_'.$data['range']['to'].'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');

            fputcsv($out, ['TUCASA CMS — Analytics export']);
            fputcsv($out, ['Period', $data['range']['label']]);
            fputcsv($out, ['Compared with', $data['range']['prev_label']]);
            fputcsv($out, ['Generated', $data['generated_at']]);
            fputcsv($out, []);
            fputcsv($out, ['Metric', 'Value', 'Previous', 'Change %']);

            foreach ($data['kpis'] as $kpi) {
                fputcsv($out, [
                    $kpi['label'],
                    $kpi['value'],
                    $kpi['prev'] ?? '',
                    $kpi['change'] === null ? '' : $kpi['change'],
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Trend', 'Period start', 'Content', 'Messages', 'Media']);
            $trend = $data['trend'];
            foreach ($trend['labels'] as $i => $label) {
                fputcsv($out, [
                    $label,
                    $trend['keys'][$i] ?? '',
                    $trend['datasets'][0]['data'][$i] ?? 0,
                    $trend['datasets'][1]['data'][$i] ?? 0,
                    $trend['datasets'][2]['data'][$i] ?? 0,
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['Category', 'Total', 'Published', 'Drafts', 'Share %', 'Completion %', 'Change %']);
            foreach ($data['table'] as $row) {
                fputcsv($out, [
                    $row['label'],
                    $row['total'],
                    $row['published'],
                    $row['draft'],
                    $row['share'],
                    $row['completion'],
                    $row['change'] === null ? '' : $row['change'],
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
