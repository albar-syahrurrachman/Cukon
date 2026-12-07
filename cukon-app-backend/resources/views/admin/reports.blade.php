@extends('admin.layout')

@section('title', 'Laporan Pendapatan — CUKON Admin')
@section('page-title', 'Laporan Pendapatan')

@section('content')
<style>
    .report-page { display: grid; gap: 20px; }
    .report-filter-card, .report-card, .report-stat-card {
        min-width: 0;
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    }
    .report-filter-card, .report-card { overflow: hidden; border-radius: 16px; }
    .report-filter-body { display: grid; gap: 16px; padding: 18px 20px; }
    .report-preset-row { display: flex; flex-wrap: wrap; gap: 8px; }
    .report-period {
        margin-top: -8px;
        color: #777A82;
        font-size: 12px;
        line-height: 1.5;
    }
    .report-preset {
        padding: 7px 12px;
        border: 1px solid #E0E1E4;
        border-radius: 8px;
        background: #FFFFFF;
        color: #555860;
        font: 600 12px 'Manrope', sans-serif;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .report-preset:hover, .report-preset-active {
        border-color: rgba(184, 134, 46, 0.45);
        background: #FDF8ED;
        color: #8C5E14;
    }
    .report-filter-form { display: flex; align-items: flex-end; flex-wrap: wrap; gap: 12px; }
    .report-date-field { display: grid; flex: 1 1 180px; gap: 6px; min-width: 160px; }
    .report-date-label {
        color: #555860;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.35px;
        text-transform: uppercase;
    }
    .report-date-input {
        width: 100%;
        min-height: 42px;
        padding: 9px 11px;
        border: 1px solid #E0E1E4;
        border-radius: 10px;
        outline: none;
        background: #FFFFFF;
        color: #1A1A1D;
        font: 500 13px 'Manrope', sans-serif;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .report-date-input:focus {
        border-color: #B8862E;
        box-shadow: 0 0 0 3px rgba(184, 134, 46, 0.12);
    }
    .report-filter-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .report-export-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 7px;
        min-height: 40px;
        padding: 8px 13px;
        border: 1px solid #B8862E;
        border-radius: 8px;
        background: #FDF8ED;
        color: #8C5E14;
        font: 700 12px 'Manrope', sans-serif;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .report-export-button:hover:not(:disabled) { background: #B8862E; color: #FFFFFF; }
    .report-filter-actions button:disabled { opacity: 0.55; cursor: not-allowed; }
    .report-stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
    .report-stat-card {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 18px 20px;
        border-radius: 14px;
    }
    .report-stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        border: 1px solid;
        border-radius: 12px;
    }
    .report-stat-value {
        color: #1A1A1D;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }
    .report-stat-label {
        margin-top: 3px;
        color: #777A82;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .report-orders-card {
        min-width: 0;
        overflow: hidden;
        border: 1px solid #E5E5E7;
        border-radius: 16px;
        background: #FFFFFF;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    }
    .report-orders-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding: 18px 20px;
        border-bottom: 1px solid #F0F0F2;
    }
    .report-orders-header h3 {
        color: #1A1A1D;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 16px;
        font-weight: 700;
    }
    .report-orders-count { color: #777A82; font-size: 12px; font-weight: 600; }
    .report-orders-scroll { overflow-x: auto; }
    .report-orders-table {
        width: 100%;
        min-width: 860px;
        border-collapse: collapse;
        table-layout: fixed;
        text-align: left;
    }
    .report-orders-table th {
        padding: 12px 14px;
        border-bottom: 1px solid #E5E5E7;
        background: #F9FAFB;
        color: #666971;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .report-orders-table td {
        padding: 13px 14px;
        border-bottom: 1px solid #F0F0F2;
        color: #555860;
        font-size: 12px;
        line-height: 1.5;
        vertical-align: middle;
    }
    .report-orders-table tbody tr:last-child td { border-bottom: 0; }
    .report-orders-table tbody tr:hover { background: #FCFCFD; }
    .report-order-id { color: #8C5E14 !important; font-weight: 700; white-space: nowrap; }
    .report-order-time { color: #6B6E76 !important; white-space: nowrap; }
    .report-order-person { color: #30323A !important; font-weight: 600; overflow-wrap: anywhere; }
    .report-order-items { overflow-wrap: anywhere; }
    .report-order-amount { color: #1A1A1D !important; font-weight: 700; white-space: nowrap; }
    .report-order-status {
        display: inline-flex;
        align-items: center;
        max-width: 100%;
        padding: 5px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
    }
    .report-order-status--success { background: #E8F7EF; color: #18804B; }
    .report-order-status--danger { background: #FDECEC; color: #C73535; }
    .report-order-status--progress { background: #EEF4FF; color: #3766B0; }
    .report-order-status--warning { background: #FFF4E5; color: #B86B17; }
    .report-order-status--neutral { background: #F1F2F4; color: #656872; }
    .report-orders-empty { padding: 36px 20px !important; color: #8A8D95 !important; text-align: center; }
    .report-orders-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 13px 20px;
        border-top: 1px solid #F0F0F2;
        color: #777A82;
        font-size: 12px;
    }
    .report-pagination { display: flex; align-items: center; gap: 10px; }
    .report-pagination button {
        min-height: 34px;
        padding: 6px 11px;
        border: 1px solid #E0E1E4;
        border-radius: 8px;
        background: #FFFFFF;
        color: #555860;
        font: 600 12px 'Manrope', sans-serif;
        cursor: pointer;
    }
    .report-pagination button:hover:not(:disabled) { border-color: #B8862E; color: #8C5E14; }
    .report-pagination button:disabled { opacity: 0.45; cursor: not-allowed; }
    .report-loading {
        display: grid;
        justify-items: center;
        gap: 12px;
        padding: 40px;
        color: #8A8D95;
        font-size: 13px;
    }
    @media (max-width: 1050px) {
        .report-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 720px) {
        .report-filter-actions { width: 100%; }
        .report-filter-actions button { flex: 1; }
        .report-orders-header, .report-orders-footer { padding-right: 16px; padding-left: 16px; }
    }
    @media (max-width: 480px) {
        .report-stat-grid { grid-template-columns: minmax(0, 1fr); gap: 10px; }
        .report-filter-body { padding: 16px; }
        .report-orders-footer { align-items: flex-start; flex-direction: column; }
    }
    @keyframes spin { 100% { transform: rotate(360deg); } }
</style>

<div class="report-page" x-data="reportManager()" x-init="init()">
    <div class="report-filter-card">
        <div class="report-filter-body">
            <div class="report-preset-row" aria-label="Preset rentang tanggal">
                <button type="button" class="report-preset" :class="activePreset === 'today' ? 'report-preset-active' : ''" @click="setPreset('today')">Hari Ini</button>
                <button type="button" class="report-preset" :class="activePreset === 'last7' ? 'report-preset-active' : ''" @click="setPreset('last7')">7 Hari Terakhir</button>
                <button type="button" class="report-preset" :class="activePreset === 'month' ? 'report-preset-active' : ''" @click="setPreset('month')">Bulan Ini</button>
                <button type="button" class="report-preset" :class="activePreset === 'all' ? 'report-preset-active' : ''" @click="setPreset('all')">Semua Waktu</button>
            </div>
            <p class="report-period">
                Menampilkan data dari <strong x-text="formatPeriodDate(filters.start_date)"></strong>
                s/d <strong x-text="formatPeriodDate(filters.end_date)"></strong>
            </p>
            <form class="report-filter-form" @submit.prevent="ordersPage = 1; fetchReport()">
                <div class="report-date-field">
                    <label class="report-date-label" for="report-start-date">Tanggal Mulai</label>
                    <input id="report-start-date" type="date" class="report-date-input" x-model="filters.start_date" @change="activePreset = ''; ordersPage = 1" required>
                </div>
                <div class="report-date-field">
                    <label class="report-date-label" for="report-end-date">Tanggal Akhir</label>
                    <input id="report-end-date" type="date" class="report-date-input" x-model="filters.end_date" @change="activePreset = ''; ordersPage = 1" required>
                </div>
                <div class="report-filter-actions">
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Memuat...' : 'Tampilkan'"></button>
                    <button type="button" class="report-export-button" @click="exportPdf()" :disabled="!reportData || loading">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
                        Export PDF
                    </button>
                </div>
            </form>
        </div>
    </div>

    <template x-if="loading">
        <div class="report-loading">
            <svg style="animation: spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="2" y2="6"/><line x1="12" x2="12" y1="18" y2="22"/><line x1="4.93" x2="7.76" y1="4.93" y2="7.76"/><line x1="16.24" x2="19.07" y1="16.24" y2="19.07"/><line x1="2" x2="6" y1="12" y2="12"/><line x1="18" x2="22" y1="12" y2="12"/><line x1="4.93" x2="7.76" y1="19.07" y2="16.24"/><line x1="16.24" x2="19.07" y1="7.76" y2="4.93"/></svg>
            <div>Menghitung laporan...</div>
        </div>
    </template>

    <template x-if="!loading && reportData">
        <div class="report-page">
            <section class="report-stat-grid" aria-label="Ringkasan pendapatan">
                <article class="report-stat-card">
                    <div class="report-stat-icon" style="background:#EFF6FF;color:#2563EB;border-color:rgba(37,99,235,0.2);">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/></svg>
                    </div>
                    <div><div class="report-stat-value" x-text="reportData.total_orders">0</div><div class="report-stat-label">Total Pesanan</div></div>
                </article>
                <article class="report-stat-card">
                    <div class="report-stat-icon" style="background:#FDF8ED;color:#B8862E;border-color:rgba(184,134,46,0.2);">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18M7 14h3m5-2h3"/></svg>
                    </div>
                    <div><div class="report-stat-value" style="color:#B8862E;" x-text="formatMoney(reportData.total_revenue)">Rp 0</div><div class="report-stat-label">Total Omzet Transaksi</div></div>
                </article>
                <article class="report-stat-card">
                    <div class="report-stat-icon" style="background:#FEF2F2;color:#EF4444;border-color:rgba(239,68,68,0.2);">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/><circle cx="16.5" cy="14.5" r="1.5"/></svg>
                    </div>
                    <div><div class="report-stat-value" style="color:#EF4444;" x-text="formatMoney(reportData.total_platform_fees)">Rp 0</div><div class="report-stat-label">Kas Dipegang Pegawai</div></div>
                </article>
                <article class="report-stat-card">
                    <div class="report-stat-icon" style="background:#ECFDF5;color:#10B981;border-color:rgba(16,185,129,0.2);">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 6v5c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-4.8"/></svg>
                    </div>
                    <div><div class="report-stat-value" style="color:#10B981;" x-text="formatMoney(reportData.total_settlement_amount)">Rp 0</div><div class="report-stat-label">Kas Diterima Kantor</div></div>
                </article>
            </section>

            <section class="report-orders-card" aria-labelledby="report-orders-title">
                <header class="report-orders-header">
                    <h3 id="report-orders-title">Rincian Transaksi Pesanan</h3>
                    <span class="report-orders-count" x-text="formatOrderCount()"></span>
                </header>
                <div class="report-orders-scroll">
                    <table class="report-orders-table">
                        <thead>
                            <tr>
                                <th style="width:8%;">No. Order</th>
                                <th style="width:14%;">Waktu</th>
                                <th style="width:13%;">Pelanggan</th>
                                <th style="width:13%;">Barber</th>
                                <th style="width:24%;">Layanan &amp; Produk</th>
                                <th style="width:14%; text-align:right;">Nominal</th>
                                <th style="width:14%;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="order in reportData.orders || []" :key="order.id">
                                <tr>
                                    <td class="report-order-id" x-text="'#' + order.id"></td>
                                    <td class="report-order-time" x-text="formatOrderDate(order.created_at)"></td>
                                    <td class="report-order-person" x-text="order.customer?.name || '—'"></td>
                                    <td class="report-order-person" x-text="order.barber?.name || '—'"></td>
                                    <td class="report-order-items" x-text="formatOrderItems(order)"></td>
                                    <td class="report-order-amount" style="text-align:right;" x-text="formatMoney(order.total_price)"></td>
                                    <td>
                                        <span class="report-order-status" :class="'report-order-status--' + getOrderStatusTone(order.status)" x-text="getOrderStatusLabel(order.status)"></span>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="(reportData.orders || []).length === 0">
                                <tr><td class="report-orders-empty" colspan="7">Tidak ada transaksi pesanan pada periode ini.</td></tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <footer class="report-orders-footer">
                    <span x-text="ordersRangeLabel()"></span>
                    <div class="report-pagination">
                        <button type="button" aria-label="Halaman sebelumnya" @click="loadOrdersPage(reportData.orders_pagination.current_page - 1)" :disabled="loading || reportData.orders_pagination.current_page <= 1">Sebelumnya</button>
                        <span x-text="'Halaman ' + reportData.orders_pagination.current_page + ' dari ' + reportData.orders_pagination.last_page"></span>
                        <button type="button" aria-label="Halaman berikutnya" @click="loadOrdersPage(reportData.orders_pagination.current_page + 1)" :disabled="loading || reportData.orders_pagination.current_page >= reportData.orders_pagination.last_page">Berikutnya</button>
                    </div>
                </footer>
            </section>
        </div>
    </template>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('reportManager', () => ({
        filters: {
            start_date: '',
            end_date: ''
        },
        loading: false,
        reportData: null,
        activePreset: 'month',
        ordersPage: 1,

        init() {
            this.setPreset('month', false);
            this.fetchReport();
        },

        formatDateInput(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        },

        setPreset(preset, load = true) {
            const today = new Date();
            const end = new Date(today.getFullYear(), today.getMonth(), today.getDate());
            const start = new Date(end);
            this.activePreset = preset;
            this.ordersPage = 1;

            if (preset === 'last7') {
                start.setDate(start.getDate() - 6);
            } else if (preset === 'month') {
                start.setDate(1);
            } else if (preset === 'all') {
                this.filters.start_date = '2026-01-01';
                this.filters.end_date = this.formatDateInput(end);
                if (load) this.fetchReport();
                return;
            }

            this.filters.start_date = this.formatDateInput(start);
            this.filters.end_date = this.formatDateInput(end);
            if (load) this.fetchReport();
        },

        formatPeriodDate(value) {
            if (!value) return '—';
            const [year, month, day] = value.split('-').map(Number);
            return new Intl.DateTimeFormat('id-ID', {
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            }).format(new Date(year, month - 1, day));
        },

        async fetchReport() {
            this.loading = true;
            const token = localStorage.getItem('admin_token');
            if (!token) {
                window.location.href = '/admin/login';
                this.loading = false;
                return;
            }

            try {
                const q = new URLSearchParams({
                    ...this.filters,
                    orders_page: String(this.ordersPage),
                }).toString();
                const res = await fetch('/api/v1/admin/reports/transactions?' + q, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) this.reportData = data.data;
                else alert(data.message || 'Gagal memuat laporan');
            } catch (e) {
                alert('Gagal memuat laporan');
            } finally {
                this.loading = false;
            }
        },

        loadOrdersPage(page) {
            this.ordersPage = page;
            this.fetchReport();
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

        formatOrderDate(value) {
            if (!value) return '—';

            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return '—';

            const parts = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23',
            }).formatToParts(date);
            const values = Object.fromEntries(parts.map(({ type, value }) => [type, value]));

            return `${values.day}/${values.month}/${values.year} ${values.hour}:${values.minute}`;
        },

        formatOrderItems(order) {
            const services = (order.items || [])
                .map(item => item.service?.name)
                .filter(Boolean);
            const products = (order.products || [])
                .filter(item => item.product?.name)
                .map(item => `${item.product.name} x${item.qty || 1}`);

            return [...services, ...products].join(', ') || '—';
        },

        getOrderStatusLabel(status) {
            const labels = {
                created: 'Menunggu',
                searching: 'Mencari Barber',
                accepted: 'Diterima',
                on_the_way: 'Menuju Lokasi',
                in_progress: 'Sedang Dikerjakan',
                completed: 'Selesai',
                canceled: 'Dibatalkan',
                expired: 'Kedaluwarsa',
            };

            return labels[status] || String(status || 'Status lainnya').replaceAll('_', ' ');
        },

        getOrderStatusTone(status) {
            const tones = {
                searching: 'warning',
                accepted: 'progress',
                on_the_way: 'progress',
                in_progress: 'progress',
                completed: 'success',
                canceled: 'danger',
            };

            return tones[status] || 'neutral';
        },

        formatOrderCount() {
            const total = this.reportData?.orders_pagination?.total || 0;
            return `${total.toLocaleString('id-ID')} pesanan`;
        },

        ordersRangeLabel() {
            const pagination = this.reportData?.orders_pagination;
            if (!pagination || pagination.total === 0) return 'Menampilkan 0 pesanan';

            const first = (pagination.current_page - 1) * pagination.per_page + 1;
            const last = Math.min(pagination.current_page * pagination.per_page, pagination.total);
            return `Menampilkan ${first}–${last} dari ${pagination.total} pesanan`;
        }
    }));
});
</script>
@endsection
