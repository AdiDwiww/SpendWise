<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function index(Request $request, Group $group): View
    {
        Gate::authorize('viewReports', $group);

        $fromDate = (string) $request->query('from_date', '');
        $toDate = (string) $request->query('to_date', '');

        $report = $this->reportService->getGroupReportData($group, $fromDate, $toDate);

        return view('reports.index', [
            'group' => $group->load('settings'),
            'report' => $report,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'role' => $request->user()->roleInGroup($group),
        ]);
    }

    public function exportCsv(Request $request, Group $group): StreamedResponse
    {
        Gate::authorize('exportReports', $group);

        $fromDate = (string) $request->query('from_date', '');
        $toDate = (string) $request->query('to_date', '');

        $query = $group->transactions()
            ->with(['category', 'creator', 'payer'])
            ->orderBy('transaction_date')
            ->orderBy('id');

        if ($fromDate !== '') {
            $query->whereDate('transaction_date', '>=', $fromDate);
        }

        if ($toDate !== '') {
            $query->whereDate('transaction_date', '<=', $toDate);
        }

        $transactions = $query->get();
        $filename = 'laporan-'.$group->slug.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($transactions): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Microsoft Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Kode Referensi',
                'Tanggal',
                'Jenis',
                'Judul',
                'Kategori',
                'Sumber Dana',
                'Status',
                'Dicatat Oleh',
                'Pembayar',
                'Nominal',
            ]);

            foreach ($transactions as $txn) {
                fputcsv($handle, [
                    $txn->reference_code,
                    $txn->transaction_date->format('Y-m-d'),
                    $txn->type->label(),
                    $txn->title,
                    $txn->category?->name ?? '-',
                    $txn->funding_source->label(),
                    $txn->status->label(),
                    $txn->creator->name,
                    $txn->payer?->name ?? 'Kas Grup',
                    number_format((float) $txn->amount, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request, Group $group): Response
    {
        Gate::authorize('exportReports', $group);

        $fromDate = (string) $request->query('from_date', '');
        $toDate = (string) $request->query('to_date', '');

        $report = $this->reportService->getGroupReportData($group, $fromDate, $toDate);

        $pdf = Pdf::loadView('reports.pdf', [
            'group' => $group->load('owner'),
            'report' => $report,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'generatedAt' => now(),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('laporan-'.$group->slug.'-'.now()->format('Ymd').'.pdf');
    }
}
