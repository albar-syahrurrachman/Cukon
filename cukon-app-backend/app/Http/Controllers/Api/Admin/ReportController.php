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
        $filters = $request->validated();
        $report = $this->reportService->transactionReport(
            $filters['start_date'] ?? null,
            $filters['end_date'] ?? null,
        );
        $orders = $this->reportService->transactionOrders(
            $filters['start_date'] ?? null,
            $filters['end_date'] ?? null,
            (int) ($filters['orders_page'] ?? 1),
        );
        $report['orders'] = $orders->items();
        $report['orders_pagination'] = [
            'current_page' => $orders->currentPage(),
            'last_page' => $orders->lastPage(),
            'per_page' => $orders->perPage(),
            'total' => $orders->total(),
        ];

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
            true,
        );

        $pdf = Pdf::loadView('reports.transactions_pdf', ['report' => $report]);
        $pdf->render();
        $canvas = $pdf->getDomPDF()->getCanvas();
        $font = $pdf->getDomPDF()->getFontMetrics()->getFont('Helvetica', 'normal');
        $canvas->page_text(
            38,
            $canvas->get_height() - 24,
            'Dokumen Sah Internal CUKON Barbershop - Halaman {PAGE_NUM} dari {PAGE_COUNT}',
            $font,
            7,
            [0.55, 0.57, 0.60],
        );

        return $pdf->download('laporan-transaksi.pdf');
    }
}
