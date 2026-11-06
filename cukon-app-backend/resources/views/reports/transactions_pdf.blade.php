<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi &amp; Pendapatan - CUKON</title>
    <style>
        @page { margin: 30px 34px 48px; }
        body {
            margin: 0;
            color: #25272C;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10px;
            line-height: 1.45;
        }
        table { width: 100%; border-collapse: collapse; }
        .header-table { margin-bottom: 0; }
        .header-left { width: 54%; vertical-align: top; }
        .header-right { width: 46%; text-align: right; vertical-align: top; }
        .brand-lockup { width: auto; }
        .brand-logo-cell { width: 48px; padding-right: 10px; vertical-align: middle; }
        .brand-logo { display: block; width: auto; height: 38px; }
        .brand-copy { vertical-align: middle; }
        .brand-name {
            margin: 0;
            color: #B8862E;
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 1px;
            line-height: 1.2;
        }
        .brand-tagline { margin-top: 3px; color: #45474D; font-size: 10px; font-weight: bold; }
        .office-info { margin-top: 7px; color: #777A82; font-size: 9px; }
        .report-title {
            margin: 2px 0 7px;
            color: #25272C;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 0.4px;
        }
        .report-meta { margin-top: 3px; color: #666971; font-size: 9px; }
        .report-reference { margin-top: 5px; color: #777A82; font-size: 8px; }
        .gold-rule { height: 0; margin: 15px 0 18px; border: 0; border-top: 3px solid #B8862E; }
        .section-title {
            margin: 20px 0 9px;
            color: #25272C;
            font-size: 12px;
            font-weight: bold;
        }
        .kpi-table { table-layout: fixed; border-spacing: 6px 0; }
        .kpi-cell {
            width: 25%;
            padding: 11px 10px;
            border: 1px solid #E5E7EB;
            border-top: 3px solid #2563EB;
            border-radius: 6px;
            background: #F9FAFB;
            vertical-align: top;
        }
        .kpi-gold { border-top-color: #B8862E; }
        .kpi-red { border-top-color: #DC2626; }
        .kpi-green { border-top-color: #10B981; }
        .kpi-label {
            min-height: 24px;
            color: #777A82;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 0.35px;
            text-transform: uppercase;
        }
        .kpi-value { margin-top: 6px; font-size: 15px; font-weight: bold; white-space: nowrap; }
        .summary-table { margin-top: 4px; }
        .summary-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #E8E9EC;
            font-size: 10px;
        }
        .summary-table td:last-child { width: 34%; text-align: right; font-weight: bold; white-space: nowrap; }
        .summary-table tr:last-child td { border-bottom: 0; }
        .status-table { margin-top: 4px; }
        .status-table th {
            padding: 8px 10px;
            border-top: 1px solid #E5E7EB;
            border-bottom: 1px solid #D9DBDF;
            background: #F9FAFB;
            color: #555860;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 0.35px;
            text-align: left;
            text-transform: uppercase;
        }
        .status-table td { padding: 8px 10px; border-bottom: 1px solid #E8E9EC; font-size: 9px; }
        .status-table .number, .status-table .percentage { text-align: right; }
        .order-table { margin-top: 4px; table-layout: fixed; }
        .order-table thead { display: table-header-group; }
        .order-table tr { page-break-inside: avoid; }
        .order-table th {
            padding: 6px 5px;
            border-top: 1px solid #E5E7EB;
            border-bottom: 1px solid #D9DBDF;
            background: #F9FAFB;
            color: #555860;
            font-size: 7px;
            font-weight: bold;
            text-align: left;
        }
        .order-table td {
            padding: 6px 5px;
            border-bottom: 1px solid #E8E9EC;
            color: #45474D;
            font-size: 7px;
            vertical-align: top;
            word-wrap: break-word;
        }
        .order-table .order-number { width: 9%; }
        .order-table .order-time { width: 13%; }
        .order-table .order-customer { width: 14%; }
        .order-table .order-barber { width: 14%; }
        .order-table .order-services { width: 22%; }
        .order-table .order-amount { width: 15%; text-align: right; white-space: nowrap; }
        .order-table .order-status { width: 13%; }
        .order-table .status-badge { white-space: normal; }
        .status-badge {
            display: inline-block;
            padding: 3px 7px;
            border-radius: 10px;
            font-size: 8px;
            font-weight: bold;
        }
        .status-completed { background: #ECFDF5; color: #07875E; }
        .status-canceled { background: #FEF2F2; color: #DC2626; }
        .status-progress { background: #EFF6FF; color: #2563EB; }
        .status-neutral { background: #F3F4F6; color: #555860; }
        .empty-row { padding: 14px 10px !important; color: #8A8D95; text-align: center; }
        .signature-wrap { margin-top: 30px; page-break-inside: avoid; }
        .signature-table { width: 100%; }
        .signature-spacer { width: 58%; }
        .signature-cell { width: 42%; text-align: center; }
        .signature-title { color: #45474D; font-size: 9px; }
        .signature-role { margin-top: 3px; color: #25272C; font-size: 10px; font-weight: bold; }
        .digital-seal {
            display: inline-block;
            margin-top: 10px;
            padding: 6px 9px;
            border: 1px solid #B8862E;
            border-radius: 4px;
            color: #8C6A2B;
            font-size: 7px;
            font-weight: bold;
            letter-spacing: 0.6px;
        }
        .signature-line { height: 48px; border-bottom: 1px solid #777A82; }
        .signature-name { margin-top: 5px; color: #777A82; font-size: 8px; }
        .footer-note {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #E5E7EB;
            color: #8A8D95;
            font-size: 8px;
            text-align: center;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td class="header-left">
                <table class="brand-lockup">
                    <tr>
                        @if(file_exists(public_path('assets/logo_cukon.png')))
                            <td class="brand-logo-cell"><img class="brand-logo" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('assets/logo_cukon.png'))) }}" alt="Logo CUKON"></td>
                        @endif
                        <td class="brand-copy">
                            <h1 class="brand-name">CUKON</h1>
                            <div class="brand-tagline">Executive Barbershop &amp; Grooming</div>
                        </td>
                    </tr>
                </table>
                <div class="office-info">Kantor Operasional CUKON<br>Laporan internal untuk administrasi dan keuangan</div>
            </td>
            <td class="header-right">
                <div class="report-title">LAPORAN TRANSAKSI &amp; PENDAPATAN</div>
                <div class="report-meta">
                    Periode:
                    {{ \Carbon\Carbon::parse($report['period']['start'])->locale('id')->translatedFormat('d M Y') }}
                    s/d
                    {{ \Carbon\Carbon::parse($report['period']['end'])->locale('id')->translatedFormat('d M Y') }}
                </div>
                <div class="report-reference">No. Referensi: CKN/FIN/{{ date('Ym') }}/{{ str_pad($report['total_orders'], 3, '0', STR_PAD_LEFT) }}</div>
                <div class="report-meta">Dicetak: {{ now('Asia/Jakarta')->format('d M Y, H:i') }} WIB</div>
            </td>
        </tr>
    </table>
    <hr class="gold-rule">

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Total Pesanan</div>
                <div class="kpi-value" style="color:#2563EB;">{{ number_format($report['total_orders'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-cell kpi-gold">
                <div class="kpi-label">Total Omzet Transaksi</div>
                <div class="kpi-value" style="color:#B8862E;">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-cell kpi-red">
                <div class="kpi-label">Kas Dipegang Pegawai</div>
                <div class="kpi-value" style="color:#DC2626;">Rp {{ number_format($report['total_platform_fees'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-cell kpi-green">
                <div class="kpi-label">Kas Diterima Kantor</div>
                <div class="kpi-value" style="color:#10B981;">Rp {{ number_format($report['total_settlement_amount'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <h2 class="section-title">Komponen Pendapatan &amp; Kas Kantor</h2>
    <table class="summary-table">
        <tbody>
            <tr>
                <td>Subtotal Layanan &amp; Produk</td>
                <td>Rp {{ number_format($report['total_service_revenue'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Biaya Transportasi / Perjalanan</td>
                <td>Rp {{ number_format($report['total_travel_fee'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Kas Kantor Diterima (Disahkan)</td>
                <td style="color:#10B981;">Rp {{ number_format($report['total_settlement_amount'], 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Sisa Kas Belum Disetor Pegawai</td>
                <td style="color:#DC2626;">Rp {{ number_format($report['total_outstanding'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    @php
        $statusCounts = $report['orders_by_status'] ?? [];
        $totalStatusOrders = array_sum($statusCounts);
        $statusLabels = [
            'completed' => 'Selesai',
            'canceled' => 'Dibatalkan',
            'in_progress' => 'Sedang Dikerjakan',
            'accepted' => 'Menuju Lokasi',
            'on_the_way' => 'Menuju Lokasi',
            'searching' => 'Mencari Barber',
            'expired' => 'Kedaluwarsa',
        ];
        $statusClasses = [
            'completed' => 'status-completed',
            'canceled' => 'status-canceled',
            'in_progress' => 'status-progress',
            'accepted' => 'status-progress',
            'on_the_way' => 'status-progress',
        ];
    @endphp
    <h2 class="section-title">Rincian Pesanan Berdasarkan Status</h2>
    <table class="status-table">
        <thead>
            <tr>
                <th>Status</th>
                <th style="text-align:right;">Jumlah Pesanan</th>
                <th style="text-align:right;">Persentase</th>
            </tr>
        </thead>
        <tbody>
            @forelse($statusCounts as $status => $count)
                <tr>
                    <td><span class="status-badge {{ $statusClasses[$status] ?? 'status-neutral' }}">{{ $statusLabels[$status] ?? \Illuminate\Support\Str::headline($status) }}</span></td>
                    <td class="number">{{ number_format($count, 0, ',', '.') }}</td>
                    <td class="percentage">{{ number_format($totalStatusOrders > 0 ? ($count / $totalStatusOrders) * 100 : 0, 1, ',', '.') }}%</td>
                </tr>
            @empty
                <tr>
                    <td class="empty-row" colspan="3">Tidak ada data pesanan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="section-title">Rincian Transaksi Pesanan</h2>
    <table class="order-table">
        <thead>
            <tr>
                <th class="order-number">No. Order</th>
                <th class="order-time">Waktu</th>
                <th class="order-customer">Pelanggan</th>
                <th class="order-barber">Barber</th>
                <th class="order-services">Layanan &amp; Produk</th>
                <th class="order-amount">Nominal</th>
                <th class="order-status">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['orders'] ?? [] as $order)
                @php
                    $orderLineItems = [];
                    foreach ($order->items as $item) {
                        if ($item->service) {
                            $orderLineItems[] = $item->service->name;
                        }
                    }
                    foreach ($order->products as $productItem) {
                        if ($productItem->product) {
                            $orderLineItems[] = $productItem->product->name . ' x' . $productItem->qty;
                        }
                    }
                    $orderStatusLabel = $statusLabels[$order->status] ?? \Illuminate\Support\Str::headline($order->status);
                    $orderStatusClass = $statusClasses[$order->status] ?? 'status-neutral';
                @endphp
                <tr>
                    <td>#{{ $order->id }}</td>
                    <td>{{ $order->created_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    <td>{{ $order->customer?->name ?? '—' }}</td>
                    <td>{{ $order->barber?->name ?? '—' }}</td>
                    <td>{{ $orderLineItems ? implode(', ', $orderLineItems) : '—' }}</td>
                    <td class="order-amount">Rp {{ number_format((float) $order->total_price, 0, ',', '.') }}</td>
                    <td><span class="status-badge {{ $orderStatusClass }}">{{ $orderStatusLabel }}</span></td>
                </tr>
            @empty
                <tr>
                    <td class="empty-row" colspan="7">Tidak ada transaksi pesanan pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="signature-wrap">
        <table class="signature-table">
            <tr>
                <td class="signature-spacer"></td>
                <td class="signature-cell">
                    <div class="signature-title">Mengetahui,</div>
                    <div class="signature-role">Admin / Finance CUKON</div>
                    <div class="digital-seal">DIBUAT OTOMATIS • SISTEM CUKON</div>
                    <div class="signature-line"></div>
                    <div class="signature-name">Nama &amp; tanda tangan</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer-note">Dokumen ini dihasilkan secara otomatis oleh Sistem Manajemen CUKON.</div>
</body>
</html>
