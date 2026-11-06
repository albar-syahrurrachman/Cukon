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
    .report-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: stretch;
        gap: 16px;
    }
    .report-card { display: flex; flex-direction: column; border-radius: 16px; }
    .report-card-header { padding: 18px 20px; border-bottom: 1px solid #F0F0F2; }
    .report-card-header h3 {
        color: #1A1A1D;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 16px;
        font-weight: 700;
    }
    .report-status-list { flex: 1; padding: 6px 20px; }
    .report-status-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 0;
        border-bottom: 1px solid #F0F0F2;
    }
    .report-status-row:last-child { border-bottom: 0; }
    .report-status-pill {
        min-width: 34px;
        padding: 5px 10px;
        border-radius: 999px;
        background: #F3F4F6;
        color: #3F4148;
        font-size: 12px;
        font-weight: 700;
        text-align: center;
    }
    .report-status-empty { padding: 28px 16px; color: #8A8D95; font-size: 13px; text-align: center; }
    .report-summary-list { flex: 1; padding: 10px 20px; }
    .report-summary-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        padding: 13px 0;
        border-bottom: 1px solid #F0F0F2;
        color: #6B6E76;
        font-size: 13px;
    }
    .report-summary-row:last-child { border-bottom: 0; }
    .report-summary-value { color: #1A1A1D; font-weight: 700; white-space: nowrap; }
    .report-summary-positive { color: #10B981; }
    .report-summary-negative { color: #EF4444; }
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
        .report-detail-grid { grid-template-columns: minmax(0, 1fr); }
        .report-filter-actions { width: 100%; }
        .report-filter-actions button { flex: 1; }
    }
    @media (max-width: 480px) {
        .report-stat-grid { grid-template-columns: minmax(0, 1fr); gap: 10px; }
        .report-filter-body { padding: 16px; }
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
            <form class="report-filter-form" @submit.prevent="fetchReport()">
                <div class="report-date-field">
                    <label class="report-date-label" for="report-start-date">Tanggal Mulai</label>
                    <input id="report-start-date" type="date" class="report-date-input" x-model="filters.start_date" @change="activePreset = ''" required>
                </div>
                <div class="report-date-field">
                    <label class="report-date-label" for="report-end-date">Tanggal Akhir</label>
                    <input id="report-end-date" type="date" class="report-date-input" x-model="filters.end_date" @change="activePreset = ''" required>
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

            <section class="report-detail-grid">
                <article class="report-card">
                    <header class="report-card-header"><h3>Pesanan Berdasarkan Status</h3></header>
                    <div class="report-status-list">
                        <template x-for="(count, status) in reportData.orders_by_status" :key="status">
                            <div class="report-status-row">
                                <span x-html="getStatusBadge(status)"></span>
                                <span class="report-status-pill" x-text="count"></span>
                            </div>
                        </template>
                        <template x-if="Object.keys(reportData.orders_by_status || {}).length === 0">
                            <div class="report-status-empty">Tidak ada data</div>
                        </template>
                    </div>
                </article>

                <article class="report-card">
                    <header class="report-card-header"><h3>Ringkasan Transaksi</h3></header>
                    <div class="report-summary-list">
                        <div class="report-summary-row">
                            <span>Subtotal Layanan &amp; Produk</span>
                            <strong class="report-summary-value" x-text="formatMoney(reportData.total_service_revenue)"></strong>
                        </div>
                        <div class="report-summary-row">
                            <span>Biaya Transportasi / Perjalanan</span>
                            <strong class="report-summary-value" x-text="formatMoney(reportData.total_travel_fee)"></strong>
                        </div>
                        <div class="report-summary-row">
                            <span>Kas Disetor (Terkonfirmasi)</span>
                            <strong class="report-summary-value report-summary-positive" x-text="formatMoney(reportData.total_settled)"></strong>
                        </div>
                        <div class="report-summary-row">
                            <span>Sisa Kas Belum Disetor</span>
                            <strong class="report-summary-value report-summary-negative" x-text="formatMoney(reportData.total_outstanding)"></strong>
                        </div>
                    </div>
                </article>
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
                const q = new URLSearchParams(this.filters).toString();
                const res = await fetch('/api/v1/admin/reports/transactions?' + q, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) this.reportData = data.data;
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
