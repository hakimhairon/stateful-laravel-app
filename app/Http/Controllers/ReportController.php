<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ReportController
{
    /**
     * STATEFUL: Generates reports and stores them on local disk.
     * Reports won't be accessible if subsequent request hits a different container.
     */
    public function generate(Request $request)
    {
        $type = $request->input('type', 'sales');
        $filename = "report_{$type}_" . now()->format('Ymd_His') . '.csv';

        // STATEFUL: Writing report to local filesystem
        $reportPath = storage_path("app/reports/{$filename}");
        $dir = dirname($reportPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $data = $this->generateReportData($type);
        $fp = fopen($reportPath, 'w');
        fputcsv($fp, array_keys($data[0]));
        foreach ($data as $row) {
            fputcsv($fp, $row);
        }
        fclose($fp);

        // STATEFUL: Storing report reference in session
        $reports = session('generated_reports', []);
        $reports[] = [
            'filename' => $filename,
            'type' => $type,
            'generated_at' => now()->toISOString(),
            'path' => $reportPath,
        ];
        session()->put('generated_reports', $reports);

        return response()->json([
            'message' => 'Report generated',
            'filename' => $filename,
            'download_url' => "/api/reports/download/{$filename}",
        ]);
    }

    /**
     * STATEFUL: Downloads report from local storage.
     */
    public function download(string $filename)
    {
        $path = storage_path("app/reports/{$filename}");
        if (!file_exists($path)) {
            abort(404, 'Report not found - may be on a different server instance');
        }
        return response()->download($path);
    }

    public function listReports()
    {
        // STATEFUL: Only shows reports generated on this specific container
        $reports = session('generated_reports', []);
        return response()->json($reports);
    }

    private function generateReportData(string $type): array
    {
        $rows = [];
        for ($i = 0; $i < 50; $i++) {
            $rows[] = [
                'id' => $i + 1,
                'date' => now()->subDays(rand(0, 30))->toDateString(),
                'amount' => rand(100, 9999) / 100,
                'type' => $type,
                'status' => ['completed', 'pending', 'cancelled'][rand(0, 2)],
            ];
        }
        return $rows;
    }
}
