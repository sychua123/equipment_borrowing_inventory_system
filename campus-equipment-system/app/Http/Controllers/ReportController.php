<?php
// Author: Lai Chee Kit
// Module 4: shows a report on screen and exports it as CSV or PDF (Admin only)

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Reports\BorrowingReport;
use App\Reports\InventoryReport;
use App\Reports\Report;
use App\Reports\TicketReport;
use App\Services\CsvExporter;
use App\Services\PdfExporter;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ReportController extends Controller
{
    // URL word => [menu label, report class]. An unknown word never reaches this controller (see routes/web.php).
    public const REPORTS = [
        'tickets' => ['Tickets', TicketReport::class],
        'inventory' => ['Inventory', InventoryReport::class],
        'borrowing' => ['Borrowing usage', BorrowingReport::class],
    ];

    // Show one report on screen. $type is tickets, inventory or borrowing.
    public function show(ReportFilterRequest $request, string $type): View
    {
        $filter = $request->toFilter();
        $report = $this->report($type)->build($filter);

        // Each on-screen table has its own page. Exports use the full report.
        foreach ($report->sections as $index => $section) {
            $name = "table_$index";
            $rows = $section['rows'];
            $perPage = 10;
            $page = min(LengthAwarePaginator::resolveCurrentPage($name), max(1, (int) ceil(count($rows) / $perPage)));
            $report->sections[$index]['rows'] = (new LengthAwarePaginator(
                array_slice($rows, ($page - 1) * $perPage, $perPage), count($rows), $perPage, $page,
                ['path' => $request->url(), 'pageName' => $name],
            ))->withQueryString()->fragment("section-$index");
        }

        return view('reports.show', [
            'type' => $type,
            'filter' => $filter,
            'report' => $report,
        ]);
    }

    // Download the same report as a CSV or PDF file
    public function export(ReportFilterRequest $request, string $type, string $format, CsvExporter $csv, PdfExporter $pdf): Response
    {
        $filter = $request->toFilter();
        $report = $this->report($type)->build($filter);
        $fileName = "{$type}-report-".now()->format('Ymd-His').".{$format}";

        // The export contains exactly what the screen shows, because both read the same ReportData
        [$content, $contentType] = $format === 'pdf'
            ? [$pdf->toPdf($report, $filter), 'application/pdf']
            : [$csv->toCsv($report, $filter), 'text/csv; charset=UTF-8'];

        return response($content, 200, [
            'Content-Type' => $contentType,
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    // Pick the report class for this type, e.g. 'tickets' => TicketReport
    private function report(string $type): Report
    {
        return app(self::REPORTS[$type][1]);
    }
}
