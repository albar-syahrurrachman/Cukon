@extends('admin.layout')

@section('title', 'Setoran Kas Kantor — CUKON Admin')
@section('page-title', 'Manajemen Setoran Kas Kantor')

@section('content')
<style>
    .fee-page { display: grid; gap: 20px; }
    .fee-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
    }
    .fee-summary-card {
        display: flex;
        align-items: center;
        gap: 16px;
        min-width: 0;
        padding: 18px 20px;
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 14px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    }
    .fee-summary-value {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }
    .fee-summary-label {
        margin-top: 3px;
        color: #777A82;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .fee-summary-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        border: 1px solid rgba(184, 134, 46, 0.2);
        border-radius: 12px;
    }
    .fee-summary-icon-red { border-color: rgba(239, 68, 68, 0.2); }
    .fee-summary-icon-green { border-color: rgba(16, 185, 129, 0.2); }
    .fee-summary-icon-blue { border-color: rgba(37, 99, 235, 0.2); }
    .fee-summary-icon-purple { border-color: rgba(124, 58, 237, 0.2); }
    .fee-main-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(340px, 0.85fr);
        align-items: stretch;
        gap: 16px;
    }
    .fee-card {
        display: flex;
        flex-direction: column;
        min-width: 0;
        overflow: hidden;
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 16px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.035);
    }
    .fee-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 20px;
        border-bottom: 1px solid #F0F0F2;
    }
    .fee-card-header h3 {
        color: #1A1A1D;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 16px;
        font-weight: 700;
    }
    .fee-card-body { padding: 20px; }
    .fee-table-wrap { flex: 1; width: 100%; min-height: 0; overflow-x: auto; }
    .fee-table { width: 100%; border-collapse: collapse; text-align: left; }
    .fee-table th {
        padding: 12px 14px;
        background: #FAFAFB;
        color: #777A82;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.45px;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .fee-table td {
        padding: 14px;
        border-top: 1px solid #F0F0F2;
        color: #3F4148;
        font-size: 13px;
        vertical-align: middle;
    }
    .fee-employee { display: flex; align-items: center; gap: 10px; min-width: 170px; }
    .fee-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        flex: 0 0 38px;
        overflow: hidden;
        border-radius: 50%;
        background: #FBF3E3;
        color: #B8862E;
        font-size: 13px;
        font-weight: 700;
    }
    .fee-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .fee-employee-name { color: #1A1A1D; font-weight: 700; }
    .fee-employee-phone { margin-top: 3px; color: #8A8D95; font-size: 11px; }
    .fee-method-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .fee-method-cash { background: #ECFDF5; color: #07875E; }
    .fee-method-transfer { background: #EFF6FF; color: #2563EB; }
    .fee-status-badge {
        display: inline-flex;
        align-items: center;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }
    .fee-status-pending { background: #FEF2F2; color: #DC2626; }
    .fee-status-settled { background: #ECFDF5; color: #07875E; }
    .fee-action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 6px 12px;
        border: 1px solid #B8862E;
        border-radius: 8px;
        background: #FDF8ED;
        color: #8C5E14;
        font-family: 'Manrope', sans-serif;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        cursor: pointer;
        transition: background 0.15s ease, color 0.15s ease;
    }
    .fee-action-button:hover:not(:disabled) { background: #B8862E; color: #FFFFFF; }
    .fee-action-button:disabled { opacity: 0.55; cursor: not-allowed; }
    .fee-form { display: grid; gap: 17px; }
    .fee-field { display: grid; gap: 7px; }
    .fee-field label { color: #34363D; font-size: 12px; font-weight: 700; }
    .fee-input, .fee-select, .fee-textarea {
        width: 100%;
        min-height: 42px;
        padding: 10px 12px;
        border: 1px solid #E0E1E4;
        border-radius: 10px;
        outline: none;
        background: #FFFFFF;
        color: #1A1A1D;
        font: 500 13px 'Manrope', sans-serif;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .fee-input:focus, .fee-select:focus, .fee-textarea:focus {
        border-color: #B8862E;
        box-shadow: 0 0 0 3px rgba(184, 134, 46, 0.12);
    }
    .fee-textarea { min-height: 76px; resize: vertical; }
    .fee-currency-input { position: relative; }
    .fee-currency-prefix {
        position: absolute;
        top: 50%;
        left: 13px;
        color: #777A82;
        font-size: 13px;
        font-weight: 700;
        transform: translateY(-50%);
        pointer-events: none;
    }
    .fee-currency-input .fee-input { padding-left: 42px; }
    .fee-field-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .fee-shortcut {
        padding: 0;
        border: 0;
        background: transparent;
        color: #9B6D1F;
        font: 700 11px 'Manrope', sans-serif;
        cursor: pointer;
    }
    .fee-shortcut:hover:not(:disabled) { color: #6F4A10; text-decoration: underline; }
    .fee-shortcut:disabled { color: #A0A3AB; cursor: not-allowed; }
    .fee-selected-info {
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 4px;
        color: #777A82;
        font-size: 11px;
        line-height: 1.5;
    }
    .fee-selected-info strong { color: #DC2626; font-weight: 700; }
    .fee-selected-info .fee-info-divider { color: #B7B9BF; padding: 0 2px; }
    .fee-selected-phone { color: #555860; font-weight: 600; }
    .fee-balance-amount {
        color: #DC2626;
        font-size: 14px;
        font-weight: 700;
    }
    .fee-submit {
        width: 100%;
        min-height: 44px;
        margin-top: 2px;
        border-color: #B8862E;
        background: #B8862E;
        color: #FFFFFF;
        font-size: 13px;
    }
    .fee-submit:hover:not(:disabled) { background: #9B6D1F; color: #FFFFFF; }
    .fee-main-grid > .fee-card .fee-card-body { flex: 1; }
    .fee-filter-row { display: flex; gap: 9px; width: min(100%, 440px); }
    .fee-search-wrap {
        position: relative;
        flex: 1;
        min-width: 150px;
    }
    .fee-search-wrap svg {
        position: absolute;
        top: 50%;
        left: 12px;
        width: 16px;
        height: 16px;
        color: #9A9CA3;
        transform: translateY(-50%);
        pointer-events: none;
    }
    .fee-search-input { padding-left: 36px; }
    .fee-filter-row .fee-select { width: 145px; flex: 0 0 145px; }
    .fee-empty, .fee-loading, .fee-error {
        padding: 30px 16px !important;
        color: #8A8D95 !important;
        text-align: center;
    }
    .fee-error { color: #D64545 !important; }
    .fee-empty-state {
        display: flex;
        min-height: 220px;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 28px 20px;
        text-align: center;
    }
    .fee-empty-icon {
        display: flex;
        width: 52px;
        height: 52px;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        border-radius: 16px;
        background: #F5F5F6;
        color: #A0A3AB;
    }
    .fee-empty-title {
        color: #34363D;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 14px;
        font-weight: 700;
    }
    .fee-empty-description {
        max-width: 360px;
        margin-top: 6px;
        color: #8A8D95;
        font-size: 12px;
        line-height: 1.6;
    }
    .fee-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 20px;
        border-top: 1px solid #F0F0F2;
        color: #777A82;
        font-size: 12px;
    }
    .fee-page-button {
        padding: 7px 11px;
        border: 1px solid #E0E1E4;
        border-radius: 8px;
        background: #FFFFFF;
        color: #34363D;
        font: 600 12px 'Manrope', sans-serif;
        cursor: pointer;
    }
    .fee-page-button:disabled { opacity: 0.45; cursor: not-allowed; }
    .fee-toast {
        position: fixed;
        z-index: 2000;
        top: 24px;
        right: 24px;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: min(440px, calc(100vw - 32px));
        padding: 13px 18px;
        border-radius: 12px;
        color: #FFFFFF;
        font-size: 13px;
        font-weight: 700;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.18);
    }
    .fee-toast-success { background: #10B981; }
    .fee-toast-error { background: #EF4444; }
    @media (max-width: 1000px) {
        .fee-main-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 700px) {
        .fee-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .fee-summary-card { padding: 16px; }
        .fee-card-header { align-items: flex-start; flex-direction: column; }
        .fee-filter-row { width: 100%; }
        .fee-toast { top: 16px; right: 16px; left: 16px; max-width: none; }
    }
    @media (max-width: 480px) {
        .fee-summary-grid { grid-template-columns: 1fr; }
        .fee-filter-row { flex-direction: column; }
        .fee-filter-row .fee-select { width: 100%; flex-basis: auto; }
    }
</style>

<div class="fee-page" x-data="feeSettlementManager()" x-init="init()">
    <div
        class="fee-toast"
        :class="toast.type === 'success' ? 'fee-toast-success' : 'fee-toast-error'"
        x-show="toast.show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 transform translate-y-2 scale-95"
        x-transition:enter-end="opacity-100 transform translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 transform translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 transform translate-y-2 scale-95"
        role="status"
        aria-live="polite"
        x-cloak
    >
        <svg x-show="toast.type === 'success'" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
        <svg x-show="toast.type === 'error'" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg>
        <span x-text="toast.message"></span>
    </div>

    <section class="fee-summary-grid" aria-label="Ringkasan setoran kas">
        <article class="fee-summary-card">
            <div class="fee-summary-icon fee-summary-icon-red" style="background:rgba(239,68,68,0.11);color:#EF4444;">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h3"/><circle cx="16.5" cy="14.5" r="1.5"/>
                </svg>
            </div>
            <div>
                <div class="fee-summary-value" style="color:#EF4444;" x-text="formatRupiah(summary.total_outstanding)">Rp 0</div>
                <div class="fee-summary-label">Total Kas Belum Disetor</div>
            </div>
        </article>
        <article class="fee-summary-card">
            <div class="fee-summary-icon fee-summary-icon-green" style="background:rgba(16,185,129,0.11);color:#10B981;">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3 4 6v5c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-3Z"/><path d="m8.5 12 2.2 2.2 4.8-4.8"/>
                </svg>
            </div>
            <div>
                <div class="fee-summary-value" style="color:#10B981;" x-text="formatRupiah(summary.total_settled)">Rp 0</div>
                <div class="fee-summary-label">Total Kas Sudah Disetor</div>
            </div>
        </article>
        <article class="fee-summary-card">
            <div class="fee-summary-icon fee-summary-icon-blue" style="background:rgba(37,99,235,0.1);color:#2563EB;">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 3h12v18l-2-1.5L14 21l-2-1.5L10 21l-2-1.5L6 21V3Z"/><path d="M9 8h6M9 12h6M9 16h3"/>
                </svg>
            </div>
            <div>
                <div class="fee-summary-value" style="color:#2563EB;" x-text="pagination.total">0</div>
                <div class="fee-summary-label">Total Transaksi Setoran</div>
            </div>
        </article>
        <article class="fee-summary-card">
            <div class="fee-summary-icon fee-summary-icon-purple" style="background:rgba(124,58,237,0.1);color:#7C3AED;">
                <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="7" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M19 8v6m3-3h-6"/>
                </svg>
            </div>
            <div>
                <div class="fee-summary-value" style="color:#7C3AED;" x-text="summary.total_barbers">0</div>
                <div class="fee-summary-label">Pegawai Barber Terdaftar</div>
            </div>
        </article>
    </section>

    <section class="fee-main-grid">
        <article class="fee-card">
            <header class="fee-card-header">
                <div>
                    <h3>Kas Dipegang per Pegawai</h3>
                    <p style="margin-top:4px;color:#8A8D95;font-size:12px;">Pantau kewajiban setoran kas setiap barber.</p>
                </div>
            </header>
            <div class="fee-table-wrap">
                <table class="fee-table">
                    <thead>
                        <tr><th>Pegawai</th><th>Kas Dipegang</th><th>Status Kas</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <template x-if="loadingBarbers">
                            <tr><td class="fee-loading" colspan="4">Memuat daftar barber...</td></tr>
                        </template>
                        <template x-if="!loadingBarbers && barberError">
                            <tr><td class="fee-error" colspan="4" x-text="barberError"></td></tr>
                        </template>
                        <template x-if="!loadingBarbers && !barberError && barbers.length === 0">
                            <tr><td class="fee-empty" colspan="4">Belum ada data pegawai barber.</td></tr>
                        </template>
                        <template x-for="barber in barbers" :key="barber.id">
                            <tr>
                                <td>
                                    <div class="fee-employee">
                                        <div class="fee-avatar">
                                            <template x-if="barber.photo_url"><img :src="barber.photo_url" :alt="`Foto ${barber.name}`"></template>
                                            <span x-show="!barber.photo_url" x-text="initials(barber.name)"></span>
                                        </div>
                                        <div>
                                            <div class="fee-employee-name" x-text="barber.name"></div>
                                            <div class="fee-employee-phone" x-text="formatPhone(barber.phone)"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <strong class="fee-balance-amount"
                                            :style="{color: Number(barber.outstanding_balance) > 0 ? '#DC2626' : '#10B981'}"
                                            x-text="formatRupiah(barber.outstanding_balance)"></strong>
                                </td>
                                <td>
                                    <span class="fee-status-badge"
                                          :class="Number(barber.outstanding_balance) > 0 ? 'fee-status-pending' : 'fee-status-settled'"
                                          x-text="Number(barber.outstanding_balance) > 0 ? 'Perlu Disetor' : 'Lunas'"></span>
                                </td>
                                <td>
                                    <button type="button" class="fee-action-button"
                                            :disabled="Number(barber.outstanding_balance) <= 0"
                                            @click="selectBarber(barber)">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14m-7-7h14"/></svg>
                                        Terima Kas
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </article>

        <article class="fee-card">
            <header class="fee-card-header">
                <div>
                    <h3>Penerimaan Kas dari Pegawai</h3>
                    <p style="margin-top:4px;color:#8A8D95;font-size:12px;">Catat setoran yang diterima oleh admin.</p>
                </div>
            </header>
            <div class="fee-card-body">
                <form class="fee-form" @submit.prevent="recordSettlement()">
                    <div class="fee-field">
                        <label for="fee-barber">Pegawai Barber</label>
                        <select id="fee-barber" class="fee-select" x-model="form.barber_id" @change="onBarberChange($event.target.value)" required>
                            <option value="">Pilih pegawai barber</option>
                            <template x-for="barber in barbers" :key="barber.id">
                                <option :value="String(barber.id)" x-text="barber.name"></option>
                            </template>
                        </select>
                        <div class="fee-selected-info" x-show="selectedBarber" x-cloak>
                            <span>Kas wajib disetor:</span>
                            <strong x-text="formatRupiah(selectedBarber ? selectedBarber.outstanding_balance : 0)"></strong>
                            <span class="fee-info-divider">•</span>
                            <span>No. HP:</span>
                            <span class="fee-selected-phone" x-text="selectedBarber ? formatPhone(selectedBarber.phone) : ''"></span>
                        </div>
                    </div>
                    <div class="fee-field">
                        <div class="fee-field-label-row">
                            <label for="fee-amount">Jumlah Setoran</label>
                            <button type="button" class="fee-shortcut"
                                    :disabled="!selectedBarber || Number(selectedBarber.outstanding_balance) <= 0"
                                    @click="fillFullAmount()">Setor Penuh</button>
                        </div>
                        <div class="fee-currency-input">
                            <span class="fee-currency-prefix">Rp</span>
                            <input id="fee-amount" class="fee-input" type="text" inputmode="numeric"
                                   placeholder="0" x-model="form.amount" @input="formatAmountInput()" required>
                        </div>
                    </div>
                    <div class="fee-field">
                        <label for="fee-method">Metode Pembayaran</label>
                        <select id="fee-method" class="fee-select" x-model="form.method" required>
                            <option value="cash">Tunai (Cash)</option>
                            <option value="transfer">Transfer Bank / E-Wallet</option>
                        </select>
                    </div>
                    <div class="fee-field">
                        <label for="fee-note">Catatan <span style="color:#8A8D95;font-weight:500;">(opsional)</span></label>
                        <textarea id="fee-note" class="fee-textarea" maxlength="255" placeholder="Tambahkan catatan jika diperlukan" x-model="form.note"></textarea>
                    </div>
                    <button class="fee-action-button fee-submit" type="submit" :disabled="saving || !barbers.length">
                        <span x-show="!saving">Konfirmasi Terima Kas</span>
                        <span x-show="saving">Menyimpan setoran...</span>
                    </button>
                </form>
            </div>
        </article>
    </section>

    <section class="fee-card">
        <header class="fee-card-header">
            <div>
                <h3>Riwayat Transaksi Setoran Kas</h3>
                <p style="margin-top:4px;color:#8A8D95;font-size:12px;">Daftar penerimaan kas seluruh pegawai barber.</p>
            </div>
            <div class="fee-filter-row">
                <div class="fee-search-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>
                    </svg>
                    <input class="fee-input fee-search-input" type="search" placeholder="Cari nama pegawai..."
                           aria-label="Cari nama pegawai" x-model="filters.search" @input.debounce.350ms="loadSettlements(1)">
                </div>
                <select class="fee-select" aria-label="Filter metode pembayaran" x-model="filters.method" @change="loadSettlements(1)">
                    <option value="">Semua metode</option>
                    <option value="cash">Tunai (Cash)</option>
                    <option value="transfer">Transfer Bank / E-Wallet</option>
                </select>
            </div>
        </header>
        <div class="fee-table-wrap">
            <table class="fee-table">
                <thead>
                    <tr><th>Tanggal &amp; Jam</th><th>Pegawai Barber</th><th>Nominal Setoran</th><th>Metode Pembayaran</th><th>Admin Pengonfirmasi</th><th>Catatan</th></tr>
                </thead>
                <tbody>
                    <template x-if="loadingSettlements">
                        <tr><td class="fee-loading" colspan="6">Memuat riwayat setoran...</td></tr>
                    </template>
                    <template x-if="!loadingSettlements && settlementError">
                        <tr><td class="fee-error" colspan="6" x-text="settlementError"></td></tr>
                    </template>
                    <template x-if="!loadingSettlements && !settlementError && settlements.length === 0">
                        <tr>
                            <td colspan="6" style="padding:0;">
                                <div class="fee-empty-state">
                                    <div class="fee-empty-icon">
                                        <svg width="27" height="27" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M6 3h12v18l-2-1.5L14 21l-2-1.5L10 21l-2-1.5L6 21V3Z"/><path d="M9 8h6M9 12h6M9 16h3"/>
                                        </svg>
                                    </div>
                                    <div class="fee-empty-title">Belum Ada Riwayat Setoran</div>
                                    <p class="fee-empty-description">Setiap setoran kas yang dikonfirmasi oleh admin akan tercatat otomatis di sini.</p>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <template x-for="settlement in settlements" :key="settlement.id">
                        <tr>
                            <td x-text="formatDate(settlement.settled_at)"></td>
                            <td><strong style="color:#1A1A1D;" x-text="settlement.barber ? settlement.barber.name : 'Pegawai tidak tersedia'"></strong></td>
                            <td><strong style="color:#1A1A1D;" x-text="formatRupiah(settlement.amount)"></strong></td>
                            <td>
                                <span class="fee-method-badge"
                                      :class="settlement.method === 'cash' ? 'fee-method-cash' : 'fee-method-transfer'"
                                      x-text="settlement.method === 'cash' ? 'Tunai (Cash)' : 'Transfer Bank / E-Wallet'"></span>
                            </td>
                            <td x-text="settlement.confirmed_by ? settlement.confirmed_by.name : '—'"></td>
                            <td x-text="settlement.note || '—'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
        <footer class="fee-pagination" x-show="pagination.last_page > 1">
            <span x-text="`Halaman ${pagination.current_page} dari ${pagination.last_page} · ${pagination.total} transaksi`"></span>
            <div style="display:flex;gap:8px;">
                <button type="button" class="fee-page-button" :disabled="pagination.current_page <= 1 || loadingSettlements"
                        @click="loadSettlements(pagination.current_page - 1)">Sebelumnya</button>
                <button type="button" class="fee-page-button" :disabled="pagination.current_page >= pagination.last_page || loadingSettlements"
                        @click="loadSettlements(pagination.current_page + 1)">Berikutnya</button>
            </div>
        </footer>
    </section>
</div>

<script>
    function feeSettlementManager() {
        return {
            barbers: [],
            settlements: [],
            summary: { total_outstanding: 0, total_settled: 0, total_barbers: 0 },
            pagination: { current_page: 1, last_page: 1, per_page: 50, total: 0 },
            filters: { search: '', method: '' },
            form: { barber_id: '', amount: '', method: 'cash', note: '' },
            toast: { show: false, type: 'success', message: '' },
            loadingBarbers: true,
            loadingSettlements: true,
            barberError: '',
            settlementError: '',
            saving: false,
            toastTimer: null,
            settlementRequestId: 0,

            get selectedBarber() {
                return this.barbers.find((barber) => String(barber.id) === String(this.form.barber_id)) || null;
            },

            init() {
                return Promise.all([this.loadBarbers(), this.loadSettlements(1)]);
            },

            async request(url, options = {}) {
                const token = localStorage.getItem('admin_token');
                const response = await window.adminFetch(url, {
                    ...options,
                    headers: {
                        Accept: 'application/json',
                        ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                        Authorization: `Bearer ${token}`,
                        ...options.headers,
                    },
                });
                const result = await response.json();
                if (!response.ok || result.success === false) {
                    throw new Error(result.message || 'Permintaan gagal diproses.');
                }
                return result;
            },

            async loadBarbers() {
                this.loadingBarbers = true;
                this.barberError = '';
                try {
                    const result = await this.request('/api/v1/admin/barbers');
                    this.barbers = Array.isArray(result.data) ? result.data : [];
                    this.summary.total_barbers = this.barbers.length;
                } catch (error) {
                    this.barberError = error.message || 'Daftar barber gagal dimuat.';
                    this.showToast(this.barberError, 'error');
                } finally {
                    this.loadingBarbers = false;
                }
            },

            async loadSettlements(page = 1) {
                const requestId = ++this.settlementRequestId;
                this.loadingSettlements = true;
                this.settlementError = '';
                const params = new URLSearchParams({
                    page: String(page),
                    per_page: '50',
                });
                if (this.filters.method) params.set('method', this.filters.method);
                if (this.filters.search.trim()) params.set('search', this.filters.search.trim());

                try {
                    const result = await this.request(`/api/v1/admin/fee-settlements?${params.toString()}`);
                    if (requestId !== this.settlementRequestId) return;
                    this.settlements = result.data.settlements || [];
                    this.summary = { ...this.summary, ...(result.data.summary || {}) };
                    this.pagination = { ...this.pagination, ...(result.data.pagination || {}) };
                } catch (error) {
                    if (requestId !== this.settlementRequestId) return;
                    this.settlementError = error.message || 'Riwayat setoran gagal dimuat.';
                    this.showToast(this.settlementError, 'error');
                } finally {
                    if (requestId === this.settlementRequestId) this.loadingSettlements = false;
                }
            },

            selectBarber(barber) {
                this.form.barber_id = String(barber.id);
                this.onBarberChange();
                this.form.method = 'cash';
                document.getElementById('fee-barber')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                document.getElementById('fee-amount')?.focus({ preventScroll: true });
            },

            onBarberChange(barberId = this.form.barber_id) {
                this.form.barber_id = barberId;
                this.form.amount = this.selectedBarber
                    ? this.formatAmount(this.selectedBarber.outstanding_balance)
                    : '';
            },

            fillFullAmount() {
                if (this.selectedBarber) {
                    this.form.amount = this.formatAmount(this.selectedBarber.outstanding_balance);
                }
            },

            async recordSettlement() {
                if (this.saving || !this.selectedBarber) return;

                const amount = Number(String(this.form.amount).replace(/\D/g, ''));
                const outstanding = Number(this.selectedBarber.outstanding_balance);
                if (!Number.isFinite(amount) || amount <= 0) {
                    this.showToast('Jumlah setoran harus lebih dari 0.', 'error');
                    return;
                }
                if (amount > outstanding) {
                    this.showToast('Jumlah setoran melebihi kas yang dipegang pegawai.', 'error');
                    return;
                }

                this.saving = true;
                try {
                    const barberId = this.selectedBarber.id;
                    const result = await this.request(`/api/v1/admin/barbers/${barberId}/fee-settlements`, {
                        method: 'POST',
                        body: JSON.stringify({
                            amount,
                            method: this.form.method,
                            note: this.form.note.trim() || null,
                        }),
                    });
                    this.form.amount = '';
                    this.form.note = '';
                    this.showToast(result.message || 'Setoran kas berhasil dikonfirmasi.', 'success');
                    await Promise.all([this.loadBarbers(), this.loadSettlements(1)]);
                } catch (error) {
                    this.showToast(error.message || 'Setoran gagal disimpan.', 'error');
                } finally {
                    this.saving = false;
                }
            },

            formatRupiah(value) {
                const amount = Number(value) || 0;
                return `Rp ${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(amount)}`;
            },

            formatAmount(value, fromInput = false) {
                const amount = fromInput
                    ? Number(String(value ?? '').replace(/\D/g, ''))
                    : Math.round(Number(value));
                if (!Number.isFinite(amount) || amount <= 0) return '';
                return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(amount);
            },

            formatAmountInput() {
                this.form.amount = this.formatAmount(this.form.amount, true);
            },

            formatPhone(phone) {
                if (!phone) return 'No. HP belum tersedia';
                let digits = String(phone).replace(/\D/g, '');
                if (digits.startsWith('62')) {
                    digits = `0${digits.slice(2)}`;
                } else if (digits.startsWith('8')) {
                    digits = `0${digits}`;
                }
                if (!digits) return 'No. HP belum tersedia';
                return digits.match(/.{1,4}/g).join('-');
            },

            formatDate(value) {
                if (!value) return '—';
                const date = new Date(value);
                if (Number.isNaN(date.getTime())) return '—';
                return new Intl.DateTimeFormat('id-ID', {
                    dateStyle: 'medium',
                    timeStyle: 'short',
                    timeZone: 'Asia/Jakarta',
                }).format(date);
            },

            initials(name) {
                return String(name || '?')
                    .trim()
                    .split(/\s+/)
                    .slice(0, 2)
                    .map((part) => part.charAt(0))
                    .join('')
                    .toUpperCase();
            },

            showToast(message, type = 'success') {
                clearTimeout(this.toastTimer);
                this.toast = { show: true, type, message };
                this.toastTimer = setTimeout(() => {
                    this.toast.show = false;
                }, 3500);
            },
        };
    }
</script>
@endsection
