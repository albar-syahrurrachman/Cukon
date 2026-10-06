<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TransactionReportRequest;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function transactions(TransactionReportRequest $request): JsonResponse
    {
        $report = $this->reportService->transactionReport(
            $request->validated()['start_date'] ?? null,
            $request->validated()['end_date'] ?? null,
        );

        return response()->json([
            'success' => true,
            'data' => $report,
            'message' => 'Laporan transaksi.',
        ]);
    }

    public function exportTransactions(TransactionReportRequest $request)
    {
        $report = $this->reportService->transactionReport(
            $request->validated()['start_date'] ?? null,
            $request->validated()['end_date'] ?? null,
        );

        $pdf = Pdf::loadView('reports.transactions_pdf', ['report' => $report]);

        return $pdf->download('laporan-transaksi.pdf');
    }
}
