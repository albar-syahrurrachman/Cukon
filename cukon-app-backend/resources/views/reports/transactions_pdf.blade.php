<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi - CUKON</title>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 14px; color: #1B1D21; line-height: 1.5; }
        h1 { font-size: 20px; font-weight: bold; margin-bottom: 5px; color: #B8862E; }
        h2 { font-size: 16px; margin-bottom: 15px; color: #3B3E45; }
        .period { font-size: 12px; color: #6B6E76; margin-bottom: 20px; }
        .grid { display: block; width: 100%; margin-bottom: 20px; }
        .card { display: inline-block; width: 48%; margin-bottom: 10px; padding: 10px; background: #F7F7F8; border-radius: 8px; vertical-align: top; }
        .card-title { font-size: 12px; color: #6B6E76; margin-bottom: 5px; }
        .card-value { font-size: 18px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #E5E5E7; }
        th { font-size: 12px; font-weight: bold; color: #3B3E45; background: #F7F7F8; }
        td { font-size: 13px; }
    </style>
</head>
<body>
    <h1>CUKON - Executive Barbershop</h1>
    <h2>Laporan Transaksi & Pendapatan</h2>
    <div class="period">
        Periode: {{ $report['period']['start'] }} s/d {{ $report['period']['end'] }}
    </div>

    <div class="grid">
        <div class="card">
            <div class="card-title">Total Pesanan</div>
            <div class="card-value">{{ $report['total_orders'] }}</div>
        </div>
        <div class="card">
            <div class="card-title">Total Pendapatan Transaksi</div>
            <div class="card-value">Rp {{ number_format($report['total_revenue'], 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-title">Pendapatan Platform Fee (Utang Pegawai)</div>
            <div class="card-value">Rp {{ number_format($report['total_platform_fees'], 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-title">Setoran Fee Diterima</div>
            <div class="card-value" style="color: #2E9E5B;">Rp {{ number_format($report['total_settled'], 0, ',', '.') }}</div>
        </div>
        <div class="card">
            <div class="card-title">Sisa Utang Fee Pegawai</div>
            <div class="card-value" style="color: #D64545;">Rp {{ number_format($report['total_outstanding'], 0, ',', '.') }}</div>
        </div>
    </div>

    <h3>Rincian Pesanan Berdasarkan Status</h3>
    <table>
        <thead>
            <tr>
                <th>Status</th>
                <th>Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach($report['orders_by_status'] as $status => $count)
            <tr>
                <td>{{ ucfirst(str_replace('_', ' ', $status)) }}</td>
                <td>{{ $count }}</td>
            </tr>
            @endforeach
            @if(empty($report['orders_by_status']))
            <tr>
                <td colspan="2" style="text-align: center; color: #9A9CA3;">Tidak ada data</td>
            </tr>
            @endif
        </tbody>
    </table>

    <div style="margin-top: 40px; font-size: 11px; color: #9A9CA3; text-align: center;">
        Dicetak pada: {{ now()->format('Y-m-d H:i:s') }}
    </div>
</body>
</html>
