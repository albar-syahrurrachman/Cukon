@extends('admin.layout')

@section('title', 'Laporan Pendapatan — CUKON Admin')
@section('page-title', 'Laporan Pendapatan')

@section('content')
<div x-data="reportManager()" x-init="init()">
    <div class="card" style="margin-bottom:24px;">
        <div class="card-body">
            <form @submit.prevent="fetchReport" style="display:flex;gap:16px;align-items:flex-end;flex-wrap:wrap;">
                <div class="form-group" style="margin-bottom:0;flex:1;min-width:200px;">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" class="form-input" x-model="filters.start_date" required>
                </div>
                <div class="form-group" style="margin-bottom:0;flex:1;min-width:200px;">
                    <label class="form-label">Tanggal Akhir</label>
                    <input type="date" class="form-input" x-model="filters.end_date" required>
                </div>
                <div style="display:flex;gap:12px;">
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Memuat...' : 'Tampilkan'"></button>
                    <button type="button" class="btn btn-secondary" @click="exportPdf()" :disabled="!reportData">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                        Export PDF
                    </button>
                </div>
            </form>
        </div>
    </div>

    <template x-if="loading">
        <div style="text-align:center;padding:40px;color:#9A9CA3;">
            <svg style="animation: spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="2" y2="6"/><line x1="12" x2="12" y1="18" y2="22"/><line x1="4.93" x2="7.76" y1="4.93" y2="7.76"/><line x1="16.24" x2="19.07" y1="16.24" y2="19.07"/><line x1="2" x2="6" y1="12" y2="12"/><line x1="18" x2="22" y1="12" y2="12"/><line x1="4.93" x2="7.76" y1="19.07" y2="16.24"/><line x1="16.24" x2="19.07" y1="7.76" y2="4.93"/></svg>
            <div style="margin-top:12px;">Menghitung laporan...</div>
        </div>
    </template>

    <template x-if="!loading && reportData">
        <div>
            <div class="kpi-grid">
                <div class="kpi-card">
                    <div>
                        <div class="kpi-label" style="margin-top:0;margin-bottom:8px;">Total Pesanan</div>
                        <div class="kpi-value" style="font-size:24px;" x-text="reportData.total_orders"></div>
                    </div>
                </div>
                <div class="kpi-card">
                    <div>
                        <div class="kpi-label" style="margin-top:0;margin-bottom:8px;">Total Pendapatan Transaksi</div>
                        <div class="kpi-value" style="font-size:24px;" x-text="formatMoney(reportData.total_revenue)"></div>
                    </div>
                </div>
                <div class="kpi-card">
                    <div>
                        <div class="kpi-label" style="margin-top:0;margin-bottom:8px;">Platform Fee (Utang Pegawai)</div>
                        <div class="kpi-value" style="font-size:24px;" x-text="formatMoney(reportData.total_platform_fees)"></div>
                    </div>
                </div>
                <div class="kpi-card" style="border-color:#2E9E5B;background:rgba(46,158,91,0.02);">
                    <div>
                        <div class="kpi-label" style="margin-top:0;margin-bottom:8px;color:#2E9E5B;">Setoran Fee Diterima</div>
                        <div class="kpi-value" style="font-size:24px;color:#2E9E5B;" x-text="formatMoney(reportData.total_settlement_amount)"></div>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <div class="card">
                    <div class="card-header">
                        <h3>Pesanan Berdasarkan Status</h3>
                    </div>
                    <div class="card-body" style="padding:0;">
                        <table>
                            <tbody>
                                <template x-for="(count, status) in reportData.orders_by_status" :key="status">
                                    <tr>
                                        <td x-html="getStatusBadge(status)"></td>
                                        <td style="font-weight:600;text-align:right;" x-text="count"></td>
                                    </tr>
                                </template>
                                <template x-if="Object.keys(reportData.orders_by_status || {}).length === 0">
                                    <tr>
                                        <td colspan="2" style="text-align:center;color:#9A9CA3;padding:24px;">Tidak ada data</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3>Ringkasan Transaksi</h3>
                    </div>
                    <div class="card-body">
                        <div style="display:flex;justify-content:space-between;margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid #E5E5E7;">
                            <span style="color:#6B6E76;">Subtotal Layanan & Produk</span>
                            <span style="font-weight:600;" x-text="formatMoney(reportData.total_service_revenue)"></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid #E5E5E7;">
                            <span style="color:#6B6E76;">Biaya Perjalanan</span>
                            <span style="font-weight:600;" x-text="formatMoney(reportData.total_travel_fee)"></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid #E5E5E7;">
                            <span style="color:#6B6E76;">Platform Fee Terbayar (Settled)</span>
                            <span style="font-weight:600;color:#2E9E5B;" x-text="formatMoney(reportData.total_settled)"></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;">
                            <span style="color:#6B6E76;">Platform Fee Belum Terbayar</span>
                            <span style="font-weight:600;color:#D64545;" x-text="formatMoney(reportData.total_outstanding)"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

<style>
@keyframes spin { 100% { transform: rotate(360deg); } }
</style>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('reportManager', () => ({
        filters: {
            start_date: '',
            end_date: ''
        },
        loading: false,
        reportData: null,

        init() {
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            this.filters.start_date = firstDay.toISOString().split('T')[0];
            this.filters.end_date = today.toISOString().split('T')[0];
            this.fetchReport();
        },

        async fetchReport() {
            this.loading = true;
            const token = localStorage.getItem('admin_token');
            if (!token) { window.location.href = '/admin/login'; return; }
            
            try {
                const q = new URLSearchParams(this.filters).toString();
                const res = await fetch('/api/v1/admin/reports/transactions?' + q, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) {
                    this.reportData = data.data;
                }
            } catch (e) {
                alert('Gagal memuat laporan');
            } finally {
                this.loading = false;
            }
        },
        
        async exportPdf() {
            const token = localStorage.getItem('admin_token');
            if (!token) return;

            const q = new URLSearchParams(this.filters).toString();
            try {
                const response = await fetch(`/api/v1/admin/reports/transactions/export?${q}`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (response.status === 401) { window.location.href = '/admin/login'; return; }

                if (!response.ok) {
                    alert('Gagal mendownload PDF');
                    return;
                }

                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.style.display = 'none';
                a.href = url;
                a.download = `laporan-transaksi-${this.filters.start_date}-to-${this.filters.end_date}.pdf`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
            } catch (error) {
                alert('Gagal mendownload PDF');
            }
        },

        formatMoney(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        },

        getStatusBadge(status) {
            const map = {
                'searching': '<span class="badge badge-warning">Mencari</span>',
                'accepted': '<span class="badge badge-progress">Diterima</span>',
                'on_the_way': '<span class="badge badge-progress">Menuju</span>',
                'in_progress': '<span class="badge badge-progress">Cukur</span>',
                'completed': '<span class="badge badge-success">Selesai</span>',
                'canceled': '<span class="badge badge-danger">Dibatalkan</span>',
                'expired': '<span class="badge badge-neutral">Kedaluwarsa</span>',
            };
            return map[status] || '<span class="badge badge-neutral">' + status + '</span>';
        }
    }));
});
</script>
@endsection
