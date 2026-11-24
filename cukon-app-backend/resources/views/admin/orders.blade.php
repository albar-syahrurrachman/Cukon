@extends('admin.layout')

@section('title', 'Pesanan — CUKON Admin')
@section('page-title', 'Manajemen Pesanan')

@section('content')
<style>
    .orders-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 20px;
    }
    .orders-summary-card {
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
    .orders-summary-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        flex: 0 0 44px;
        border: 1px solid;
        border-radius: 12px;
    }
    .orders-summary-icon-blue { border-color: rgba(37, 99, 235, 0.2); background: rgba(37, 99, 235, 0.08); color: #2563EB; }
    .orders-summary-icon-green { border-color: rgba(16, 185, 129, 0.2); background: rgba(16, 185, 129, 0.08); color: #10B981; }
    .orders-summary-icon-gold { border-color: rgba(184, 134, 46, 0.2); background: rgba(184, 134, 46, 0.1); color: #B8862E; }
    .orders-summary-icon-red { border-color: rgba(239, 68, 68, 0.2); background: rgba(239, 68, 68, 0.08); color: #EF4444; }
    .orders-summary-value {
        color: #1A1A1D;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 22px;
        font-weight: 700;
        line-height: 1.2;
        overflow-wrap: anywhere;
    }
    .orders-summary-label {
        margin-top: 3px;
        color: #777A82;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .orders-filter-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 16px;
    }
    .orders-search-wrap {
        position: relative;
        flex: 1;
        min-width: 0;
    }
    .orders-search-wrap svg {
        position: absolute;
        top: 50%;
        left: 13px;
        width: 17px;
        height: 17px;
        color: #8A8D95;
        transform: translateY(-50%);
        pointer-events: none;
    }
    .orders-search-input {
        width: 100%;
        min-height: 42px;
        padding-left: 40px !important;
        border: 1px solid #E0E1E4 !important;
        border-radius: 10px !important;
    }
    .filter-select {
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236B6E76' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        border: 1px solid #E0E1E4 !important;
        border-radius: 10px !important;
        padding-right: 38px !important;
        cursor: pointer;
    }
    .orders-customer, .orders-barber {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 160px;
    }
    .orders-customer-avatar, .orders-barber-avatar {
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
    .orders-customer-avatar img, .orders-barber-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .orders-customer-name, .orders-barber-name {
        color: #1A1A1D;
        font-weight: 700;
    }
    .orders-customer-phone {
        margin-top: 3px;
        color: #8A8D95;
        font-size: 11px;
        white-space: nowrap;
    }
    .orders-unassigned {
        display: inline-flex;
        align-items: center;
        padding: 5px 9px;
        border: 1px solid #E5E7EB;
        border-radius: 999px;
        background: #F3F4F6;
        color: #6B7280;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }
    .orders-id-badge {
        display: inline-flex;
        align-items: center;
        padding: 5px 9px;
        border-radius: 7px;
        background: #F3F4F6;
        color: #3F4148;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }
    .orders-total { color: #1A1A1D; font-weight: 700; white-space: nowrap; }
    .orders-detail-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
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
    .orders-detail-button:hover { background: #B8862E; color: #FFFFFF; }
    
    /* Full Page Order Detail Styles */
    .orders-detail-view {
        display: flex;
        flex-direction: column;
        gap: 20px;
        animation: fadeIn 0.2s ease-in-out;
    }
    .orders-detail-header-card {
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 14px;
        padding: 20px 24px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
    }
    .orders-detail-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }
    .orders-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 10px;
        color: #4B4D52;
        font-family: 'Manrope', sans-serif;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .orders-back-btn:hover {
        background: #F7F7F8;
        border-color: #D1D2D5;
        color: #1A1A1D;
    }
    .orders-detail-title-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .orders-detail-main-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #1A1A1D;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .orders-detail-subtitle {
        color: #777A82;
        font-size: 13px;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .orders-detail-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .orders-detail-grid {
        display: grid;
        grid-template-columns: 1.65fr 1fr;
        gap: 20px;
        align-items: start;
    }
    .order-detail-card {
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 14px;
        padding: 22px 24px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
        margin-bottom: 20px;
    }
    .order-detail-card:last-child {
        margin-bottom: 0;
    }
    .order-detail-card-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 15px;
        font-weight: 700;
        color: #1A1A1D;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .order-detail-card-title span {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    /* Full Page Timeline (NO scrollbar) */
    .order-full-timeline {
        position: relative;
        padding-left: 28px;
        margin-top: 12px;
    }
    .order-full-timeline::before {
        content: '';
        position: absolute;
        top: 8px;
        bottom: 8px;
        left: 7px;
        width: 2px;
        background: #E5E5E7;
    }
    .order-timeline-step {
        position: relative;
        padding-bottom: 22px;
    }
    .order-timeline-step:last-child {
        padding-bottom: 0;
    }
    .order-timeline-marker {
        position: absolute;
        left: -28px;
        top: 2px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #FFFFFF;
        border: 3px solid #B8862E;
        box-shadow: 0 0 0 3px rgba(184, 134, 46, 0.15);
    }
    .order-timeline-marker.completed {
        border-color: #10B981;
        background: #10B981;
        box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15);
    }
    .order-timeline-marker.canceled {
        border-color: #EF4444;
        background: #EF4444;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15);
    }
    .btn-whatsapp-chat {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        background: #EBFBF0;
        border: 1px solid #A6E9B8;
        color: #0E7036;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .btn-whatsapp-chat:hover {
        background: #25D366;
        color: #FFFFFF;
        border-color: #25D366;
    }
    
    .cukon-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(18, 18, 18, 0.6);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 1050;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .cukon-modal-card {
        background: #FFFFFF;
        border-radius: 16px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        border: 1px solid #EFEFEF;
        overflow: hidden;
        animation: modalPop 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .toast-banner {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 2000;
        padding: 12px 20px;
        border-radius: 10px;
        color: #FFFFFF;
        font-weight: 600;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        max-width: min(440px, calc(100vw - 32px));
    }
    .toast-success { background: #10B981; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.35); }
    .toast-error { background: #EF4444; box-shadow: 0 10px 25px rgba(239, 68, 68, 0.35); }
    @keyframes modalPop {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(4px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @media (max-width: 992px) {
        .orders-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .orders-detail-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 600px) {
        .orders-summary-grid { gap: 10px; }
        .orders-summary-card { gap: 10px; padding: 14px; }
        .orders-filter-row { align-items: stretch; flex-direction: column; }
        .orders-filter-row .filter-select { width: 100% !important; }
        .orders-detail-title-row { flex-direction: column; align-items: flex-start; }
    }
</style>

<div x-data="ordersManager()" x-init="init()" @destroy.window="destroy()">
    <!-- Toast Notification Banner -->
    <div
        x-show="toast.show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 transform translate-y--2 scale-95"
        x-transition:enter-end="opacity-100 transform translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 transform translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 transform translate-y--2 scale-95"
        class="toast-banner"
        :class="toast.type === 'success' ? 'toast-success' : 'toast-error'"
        role="status"
        aria-live="polite"
        style="display:none;"
    >
        <template x-if="toast.type === 'success'">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </template>
        <template x-if="toast.type !== 'success'">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
        </template>
        <span x-text="toast.message"></span>
    </div>

    <!-- ========================================== -->
    <!-- VIEW 1: DAFTAR PESANAN (TABLE & KPI CARDS) -->
    <!-- ========================================== -->
    <div x-show="currentView === 'list'">
        <!-- Summary Cards -->
        <section class="orders-summary-grid" aria-label="Ringkasan operasional pesanan">
            <article class="orders-summary-card">
                <div class="orders-summary-icon orders-summary-icon-blue">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4.5h6a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1ZM9 10h6M9 14h6M9 18h3"/></svg>
                </div>
                <div>
                    <div class="orders-summary-value" x-text="orders.length"></div>
                    <div class="orders-summary-label">Total Pesanan</div>
                </div>
            </article>
            <article class="orders-summary-card">
                <div class="orders-summary-icon orders-summary-icon-green">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                </div>
                <div>
                    <div class="orders-summary-value" x-text="completedOrdersCount"></div>
                    <div class="orders-summary-label">Pesanan Selesai</div>
                </div>
            </article>
            <article class="orders-summary-card">
                <div class="orders-summary-icon orders-summary-icon-gold">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </div>
                <div>
                    <div class="orders-summary-value" x-text="activeOrdersCount"></div>
                    <div class="orders-summary-label">Pesanan Aktif / Proses</div>
                </div>
            </article>
            <article class="orders-summary-card">
                <div class="orders-summary-icon orders-summary-icon-red">
                    <svg xmlns="http://www.w3.org/2000/svg" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"/></svg>
                </div>
                <div>
                    <div class="orders-summary-value" x-text="canceledOrdersCount"></div>
                    <div class="orders-summary-label">Pesanan Dibatalkan</div>
                </div>
            </article>
        </section>

        <!-- Filter Row -->
        <div class="orders-filter-row">
            <label class="orders-search-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                <input type="text" class="form-input orders-search-input" x-model="searchQuery" placeholder="Cari ID pesanan, nama pelanggan, atau barber..." aria-label="Cari pesanan">
            </label>
            <select class="form-select filter-select" x-model="statusFilter" style="width:auto;min-width:160px;">
                <option value="">Filter Status</option>
                <option value="searching">Mencari Barber</option>
                <option value="accepted">Barber Ditugaskan</option>
                <option value="on_the_way">Menuju Lokasi</option>
                <option value="arrived">Tiba di Lokasi</option>
                <option value="in_progress">Sedang Dicukur</option>
                <option value="completed">Selesai</option>
                <option value="canceled">Dibatalkan</option>
            </select>
        </div>

        <!-- Orders Table -->
        <div class="card">
            <div class="card-body" style="padding:0;">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Pelanggan</th>
                                <th>Barber</th>
                                <th>Layanan</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Waktu</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="o in filteredOrders" :key="o.id">
                                <tr>
                                    <td>
                                        <span class="orders-id-badge" x-text="'#' + String(o.id).padStart(7, '0')"></span>
                                    </td>
                                    <td>
                                        <div class="orders-customer">
                                            <span class="orders-customer-avatar">
                                                <template x-if="o.customerPhoto">
                                                    <img :src="o.customerPhoto" :alt="o.customer">
                                                </template>
                                                <template x-if="!o.customerPhoto">
                                                    <span x-text="o.customerInitials"></span>
                                                </template>
                                            </span>
                                            <div>
                                                <div class="orders-customer-name" x-text="o.customer"></div>
                                                <div class="orders-customer-phone" x-text="formatPhone(o.customerPhone)"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <template x-if="o.barber">
                                            <div class="orders-barber">
                                                <span class="orders-barber-avatar">
                                                    <template x-if="o.barberPhoto">
                                                        <img :src="o.barberPhoto" :alt="o.barber">
                                                    </template>
                                                    <template x-if="!o.barberPhoto">
                                                        <span x-text="o.barberInitials"></span>
                                                    </template>
                                                </span>
                                                <span class="orders-barber-name" x-text="o.barber"></span>
                                            </div>
                                        </template>
                                        <template x-if="!o.barber">
                                            <span class="orders-unassigned">Belum Ditugaskan</span>
                                        </template>
                                    </td>
                                    <td x-text="o.services"></td>
                                    <td class="orders-total" x-text="formatMoney(o.total)"></td>
                                    <td x-html="getStatusBadge(o.status)"></td>
                                    <td style="font-size:13px;color:#6B6E76;" x-text="o.time"></td>
                                    <td>
                                        <button class="orders-detail-button" @click="viewOrder(o.id)">Detail</button>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="filteredOrders.length === 0">
                                <td colspan="8" style="text-align:center;color:#9A9CA3;padding:32px;">
                                    <div class="empty-state">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                        <h4>Tidak ada pesanan</h4>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================================================== -->
    <!-- VIEW 2: HALAMAN PENUH DETAIL PESANAN (ENTERPRISE UX) -->
    <!-- ==================================================== -->
    <div x-show="currentView === 'detail'" class="orders-detail-view" style="display:none;">
        <!-- Loading State -->
        <template x-if="loadingDetail">
            <div class="card" style="padding:48px;text-align:center;">
                <div style="display:inline-block;width:36px;height:36px;border:3px solid #E5E5E7;border-top-color:#B8862E;border-radius:50%;animation:spin 0.8s linear infinite;margin-bottom:12px;"></div>
                <div style="font-size:15px;font-weight:600;color:#6B6E76;">Memuat detail pesanan...</div>
            </div>
        </template>

        <!-- Order Content -->
        <template x-if="!loadingDetail && selectedOrder">
            <div>
                <!-- Header Card with Back Button, Status & Actions -->
                <div class="orders-detail-header-card" style="margin-bottom:20px;">
                    <div class="orders-detail-nav">
                        <button type="button" class="orders-back-btn" @click="backToList()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                            <span>Kembali ke Daftar Pesanan</span>
                        </button>
                        
                        <div class="orders-detail-actions">
                            <template x-if="selectedOrder.status === 'searching' && !selectedOrder.barber_id">
                                <button type="button" class="btn btn-primary" style="background:#B8862E;border-color:#B8862E;color:#FFFFFF;padding:8px 16px;border-radius:8px;font-size:13px;font-weight:700;" @click="openReassignModal(selectedOrder.id)">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:6px;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                                    Tugaskan Barber
                                </button>
                            </template>
                            <template x-if="selectedOrder.status === 'searching' && selectedOrder.barber_id">
                                <span style="font-size:12px;font-weight:700;color:#B8862E;padding:7px 14px;background:#FDF8ED;border-radius:8px;border:1px solid #F1DEC0;">
                                    Menunggu Konfirmasi Barber
                                </span>
                            </template>
                            <template x-if="!['completed', 'canceled', 'expired'].includes(selectedOrder.status)">
                                <button type="button" class="btn btn-danger" style="padding:8px 16px;border-radius:8px;font-size:13px;font-weight:700;" @click="cancelOrder(selectedOrder.id)">
                                    Batalkan Pesanan
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="orders-detail-title-row">
                        <div>
                            <div class="orders-detail-main-title">
                                <span x-text="'Pesanan #' + String(selectedOrder.id || '').padStart(7, '0')"></span>
                                <span x-html="getStatusBadge(selectedOrder.status)"></span>
                            </div>
                            <div class="orders-detail-subtitle">
                                <span>Waktu Pemesanan: <strong x-text="formatDate(selectedOrder.created_at)"></strong></span>
                                <span>•</span>
                                <span>Metode: <strong x-text="getPaymentMethodLabel(selectedOrder.payment_method)"></strong></span>
                                <span>•</span>
                                <span>Total: <strong style="color:#B8862E;" x-text="formatMoney(selectedOrder.total_price)"></strong></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2-Column Responsive Layout -->
                <div class="orders-detail-grid">
                    <!-- LEFT COLUMN (Items & Timeline) -->
                    <div>
                        <!-- Card: Layanan & Produk Dipesan -->
                        <div class="order-detail-card">
                            <div class="order-detail-card-title">
                                <span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>
                                    Rincian Layanan & Produk Dipesan
                                </span>
                            </div>

                            <div style="border:1px solid #E5E5E7;border-radius:10px;overflow:hidden;margin-bottom:16px;">
                                <table style="width:100%;border-collapse:collapse;font-size:13px;">
                                    <thead>
                                        <tr style="background:#F7F7F8;border-bottom:1px solid #E5E5E7;text-align:left;color:#777A82;">
                                            <th style="padding:10px 14px;font-weight:600;">Layanan / Produk</th>
                                            <th style="padding:10px 14px;font-weight:600;text-align:right;">Harga Satuan</th>
                                            <th style="padding:10px 14px;font-weight:600;text-align:right;">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="item in (selectedOrder.items || [])" :key="item.id">
                                            <tr style="border-bottom:1px solid #F0F0F2;">
                                                <td style="padding:12px 14px;font-weight:600;color:#1A1A1D;">
                                                    <div x-text="item.service_name || 'Layanan Cukur'"></div>
                                                </td>
                                                <td style="padding:12px 14px;text-align:right;color:#6B6E76;" x-text="formatMoney(item.price_at_order)"></td>
                                                <td style="padding:12px 14px;text-align:right;font-weight:700;color:#1A1A1D;" x-text="formatMoney(item.price_at_order)"></td>
                                            </tr>
                                        </template>
                                        <template x-if="!selectedOrder.items || selectedOrder.items.length === 0">
                                            <tr>
                                                <td colspan="3" style="padding:16px;text-align:center;color:#9A9CA3;">Tidak ada rincian item.</td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Cost Breakdown Box -->
                            <div style="background:#F7F7F8;border:1px solid #EFEFEF;border-radius:10px;padding:16px;">
                                <div style="display:flex;justify-content:space-between;margin-bottom:10px;font-size:13px;">
                                    <span style="color:#6B6E76;">Subtotal Layanan</span>
                                    <span style="font-weight:600;" x-text="formatMoney(selectedOrder.service_price_subtotal)"></span>
                                </div>
                                <div style="display:flex;justify-content:space-between;margin-bottom:10px;font-size:13px;">
                                    <span style="color:#6B6E76;">Biaya Perjalanan (Ongkir)</span>
                                    <span style="font-weight:600;" x-text="formatMoney(selectedOrder.travel_fee)"></span>
                                </div>
                                <div style="display:flex;justify-content:space-between;border-top:1px solid #E2E2E5;padding-top:12px;margin-top:6px;">
                                    <div>
                                        <div style="font-size:14px;font-weight:700;color:#1A1A1D;">Total Pembayaran</div>
                                        <div style="font-size:12px;color:#777A82;margin-top:2px;">
                                            Metode: <span style="font-weight:600;" x-text="getPaymentMethodLabel(selectedOrder.payment_method)"></span>
                                        </div>
                                    </div>
                                    <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:20px;font-weight:800;color:#B8862E;" x-text="formatMoney(selectedOrder.total_price)"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Card: Riwayat Status & Timeline (NO SCROLLBAR, FULL HEIGHT) -->
                        <div class="order-detail-card">
                            <div class="order-detail-card-title">
                                <span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                    Riwayat Status & Aktivitas Pesanan
                                </span>
                                <span style="font-size:12px;font-weight:600;color:#777A82;" x-text="(selectedOrder.status_logs?.length || 0) + ' Tahap Tercatat'"></span>
                            </div>

                            <div class="order-full-timeline">
                                <template x-for="(log, idx) in (selectedOrder.status_logs || [])" :key="log.id || idx">
                                    <div class="order-timeline-step">
                                        <div class="order-timeline-marker" :class="{
                                            'completed': (log.to_status || log.from_status) === 'completed',
                                            'canceled': (log.to_status || log.from_status) === 'canceled'
                                        }"></div>
                                        <div>
                                            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                                <span x-html="getStatusBadge(log.to_status || log.from_status)"></span>
                                                <span style="font-size:14px;font-weight:700;color:#1A1A1D;" x-text="getStatusDescription(log.to_status || log.from_status)"></span>
                                                <span style="font-size:12px;color:#8A8D95;" x-text="formatDate(log.created_at)"></span>
                                            </div>
                                            <template x-if="log.note">
                                                <div style="font-size:13px;color:#55575D;margin-top:6px;background:#F9F9FB;padding:8px 12px;border-radius:8px;border-left:3px solid #D1D2D5;" x-text="log.note"></div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!selectedOrder.status_logs || selectedOrder.status_logs.length === 0">
                                    <div style="font-size:13px;color:#9A9CA3;padding:12px 0;">Belum ada riwayat status tercatat.</div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN (Pelanggan, Barber, Alamat) -->
                    <div>
                        <!-- Card: Informasi Pelanggan -->
                        <div class="order-detail-card">
                            <div class="order-detail-card-title">
                                <span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    Data Pelanggan
                                </span>
                            </div>

                            <div style="display:flex;align-items:center;gap:14px;margin-bottom:14px;">
                                <div class="orders-customer-avatar" style="width:48px;height:48px;font-size:16px;">
                                    <template x-if="selectedOrder.customer?.photo_url">
                                        <img :src="selectedOrder.customer.photo_url" :alt="selectedOrder.customer?.name">
                                    </template>
                                    <template x-if="!selectedOrder.customer?.photo_url">
                                        <span x-text="getInitials(selectedOrder.customer?.name)"></span>
                                    </template>
                                </div>
                                <div style="flex:1;min-width:0;">
                                    <div style="font-size:15px;font-weight:700;color:#1A1A1D;" x-text="selectedOrder.customer?.name || '-'"></div>
                                    <div style="font-size:13px;color:#6B6E76;margin-top:2px;" x-text="formatPhone(selectedOrder.customer?.phone)"></div>
                                </div>
                            </div>

                            <template x-if="selectedOrder.customer?.phone">
                                <a :href="'https://wa.me/' + cleanPhoneForWa(selectedOrder.customer.phone)" target="_blank" rel="noopener noreferrer" class="btn-whatsapp-chat" style="width:100%;justify-content:center;margin-top:4px;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                    Hubungi WhatsApp Pelanggan
                                </a>
                            </template>
                        </div>

                        <!-- Card: Pegawai Barber yang Ditugaskan -->
                        <div class="order-detail-card">
                            <div class="order-detail-card-title">
                                <span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    Pegawai Barber
                                </span>
                            </div>

                            <template x-if="selectedOrder.barber">
                                <div>
                                    <div style="display:flex;align-items:center;gap:14px;margin-bottom:14px;">
                                        <div class="orders-barber-avatar" style="width:48px;height:48px;font-size:16px;">
                                            <template x-if="selectedOrder.barber?.photo_url">
                                                <img :src="selectedOrder.barber.photo_url" :alt="selectedOrder.barber?.name">
                                            </template>
                                            <template x-if="!selectedOrder.barber?.photo_url">
                                                <span x-text="getInitials(selectedOrder.barber?.name)"></span>
                                            </template>
                                        </div>
                                        <div style="flex:1;min-width:0;">
                                            <div style="font-size:15px;font-weight:700;color:#1A1A1D;" x-text="selectedOrder.barber?.name"></div>
                                            <div style="font-size:13px;color:#6B6E76;margin-top:2px;" x-text="formatPhone(selectedOrder.barber?.phone)"></div>
                                        </div>
                                    </div>

                                    <template x-if="selectedOrder.barber?.phone">
                                        <a :href="'https://wa.me/' + cleanPhoneForWa(selectedOrder.barber.phone)" target="_blank" rel="noopener noreferrer" class="btn-whatsapp-chat" style="width:100%;justify-content:center;margin-top:4px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                            Hubungi WhatsApp Barber
                                        </a>
                                    </template>
                                </div>
                            </template>

                            <template x-if="!selectedOrder.barber">
                                <div style="text-align:center;padding:20px 12px;background:#F9F9FB;border:1px dashed #D1D2D5;border-radius:10px;">
                                    <div style="font-size:13px;color:#777A82;margin-bottom:12px;">Belum ada pegawai barber yang ditugaskan untuk pesanan ini.</div>
                                    <template x-if="selectedOrder.status === 'searching'">
                                        <button type="button" class="btn btn-primary" style="background:#B8862E;border-color:#B8862E;color:#FFFFFF;padding:6px 14px;border-radius:8px;font-size:12px;font-weight:700;" @click="openReassignModal(selectedOrder.id)">
                                            Tugaskan Barber Sekarang
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <!-- Card: Alamat Lokasi Pelanggan -->
                        <div class="order-detail-card">
                            <div class="order-detail-card-title">
                                <span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    Alamat & Lokasi Penjemputan
                                </span>
                            </div>

                            <div style="font-size:13px;line-height:1.6;color:#2D2F33;margin-bottom:14px;white-space:pre-line;" x-text="selectedOrder.address_detail || 'Tidak ada detail alamat.'"></div>

                            <template x-if="selectedOrder.address_lat && selectedOrder.address_lng">
                                <a :href="'https://www.google.com/maps/search/?api=1&query=' + selectedOrder.address_lat + ',' + selectedOrder.address_lng" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#2563EB;text-decoration:none;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                                    Lihat di Google Maps
                                </a>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <!-- Reassign Modal (Used in both List & Detail views) -->
    <div x-show="reassignModal.show" class="cukon-modal-backdrop" style="display:none;" @click.self="closeReassignModal()">
        <div class="cukon-modal-card" style="padding:24px;width:420px;max-width:90vw;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;">Tugaskan Pegawai Barber</h3>
                <button @click="closeReassignModal()" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitReassign">
                <div class="form-group" style="margin-bottom:18px;">
                    <label class="form-label" style="font-size:13px;font-weight:600;margin-bottom:6px;display:block;">Pilih Pegawai Barber</label>
                    <select class="form-select" x-model="reassignForm.barber_id" required style="width:100%;border-radius:8px;">
                        <option value="">-- Pilih Barber --</option>
                        <template x-for="b in barbers" :key="b.id">
                            <option
                                :value="b.id"
                                :disabled="b.availability_status !== 'online'"
                                x-text="b.name + ' (' + (b.availability_status === 'online' ? 'Online' : 'Offline - Tidak Tersedia') + ')'">
                            </option>
                        </template>
                    </select>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" @click="closeReassignModal()" style="padding:8px 16px;border-radius:8px;font-size:13px;">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loadingReassign" style="background:#B8862E;border-color:#B8862E;color:#FFFFFF;padding:8px 16px;border-radius:8px;font-size:13px;font-weight:700;">Tugaskan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('ordersManager', () => ({
        currentView: 'list', // 'list' | 'detail'
        orders: [],
        statusFilter: '',
        searchQuery: '',
        
        selectedOrder: null,
        loadingDetail: false,
        toast: { show: false, message: '', type: 'success' },
        toastTimeout: null,
        
        reassignModal: { show: false, orderId: null },
        reassignForm: { barber_id: '' },
        loadingReassign: false,
        barbers: [],
        silentSyncTimer: null,
        silentSyncInFlight: false,

        detectOrderEvents(freshOrders) {
            if (window.AdminNotif && Array.isArray(freshOrders)) {
                window.AdminNotif.processOrders(freshOrders);
            }
        },

        async init() {
            window.isOrdersViewActive = true;
            await this.fetchOrders();
            this.listenEcho();
            this.fetchBarbers();

            // Check URL for deep-linked order id: /admin/orders/14 or ?id=14 or ?order=14 or ?detail=14
            let initialOrderId = null;
            const pathParts = window.location.pathname.split('/').filter(Boolean);
            const ordersIndex = pathParts.indexOf('orders');
            if (ordersIndex !== -1 && pathParts[ordersIndex + 1] && !isNaN(pathParts[ordersIndex + 1])) {
                initialOrderId = pathParts[ordersIndex + 1];
            } else {
                const urlParams = new URLSearchParams(window.location.search);
                initialOrderId = urlParams.get('id') || urlParams.get('order') || urlParams.get('detail');
            }
            if (initialOrderId) {
                await this.viewOrder(initialOrderId, false);
            }

            // Handle browser Back / Forward buttons
            window.addEventListener('popstate', (e) => {
                const params = new URLSearchParams(window.location.search);
                const orderId = params.get('id') || params.get('order') || params.get('detail');
                if (orderId) {
                    this.viewOrder(orderId, false);
                } else {
                    this.currentView = 'list';
                    this.selectedOrder = null;
                }
            });

            this.silentSyncTimer = window.setInterval(() => {
                this.fetchOrdersSilent();
            }, 8000);
        },

        destroy() {
            window.isOrdersViewActive = false;
            if (this.silentSyncTimer) {
                window.clearInterval(this.silentSyncTimer);
            }
        },

        async fetchOrders() {
            const token = localStorage.getItem('admin_token');
            if (!token) { window.location.href = '/admin/login'; return; }
            try {
                const res = await window.adminFetch('/api/v1/admin/orders', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await res.json();
                if (data.success) {
                    const rawOrders = data.data.orders || [];
                    this.detectOrderEvents(rawOrders);
                    this.orders = rawOrders.map(o => this.formatOrderSummary(o));
                }
            } catch (e) {
                console.error('Fetch orders error:', e);
            }
        },

        async fetchOrdersSilent() {
            if (this.silentSyncInFlight) return;
            const token = localStorage.getItem('admin_token');
            if (!token) return;
            this.silentSyncInFlight = true;
            try {
                const res = await window.adminFetch('/api/v1/admin/orders', {
                    headers: { 'Authorization': 'Bearer ' + token }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.success) return;

                const rawOrders = data.data.orders || [];
                this.detectOrderEvents(rawOrders);
                const freshOrders = rawOrders.map(order => this.formatOrderSummary(order));
                this.orders.splice(0, this.orders.length, ...freshOrders);

                // If currently viewing detail, refresh selectedOrder in background
                if (this.currentView === 'detail' && this.selectedOrder?.id) {
                    const detailResponse = await window.adminFetch(
                        '/api/v1/admin/orders/' + this.selectedOrder.id,
                        { headers: { 'Authorization': 'Bearer ' + token } }
                    );
                    if (detailResponse.ok) {
                        const detailData = await detailResponse.json();
                        if (detailData.success && detailData.data && String(detailData.data.id) === String(this.selectedOrder.id)) {
                            this.selectedOrder = detailData.data;
                        }
                    }
                }
            } catch (e) {
                console.debug('Silent sync orders error:', e);
            } finally {
                this.silentSyncInFlight = false;
            }
        },

        async fetchBarbers() {
            const token = localStorage.getItem('admin_token');
            if (!token) return;
            try {
                const res = await window.adminFetch('/api/v1/admin/barbers', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await res.json();
                if (data.success) this.barbers = data.data || [];
            } catch (e) {}
        },

        formatOrderSummary(o) {
            const customer = o.customer || {};
            const barber = o.barber || {};
            return {
                id: o.id,
                customer: customer.name || '-',
                customerPhone: customer.phone || '',
                customerPhoto: customer.photo_url || '',
                customerInitials: this.getInitials(customer.name),
                barber: barber.name || null,
                barberPhoto: barber.photo_url || '',
                barberInitials: this.getInitials(barber.name),
                services: (o.items || []).map(i => i.service_name || '').join(', '),
                total: o.total_price || 0,
                status: o.status,
                time: this.formatDate(o.created_at) || '-',
            };
        },

        listenEcho() {
            if (window.Echo) {
                window.Echo.private('admin.dashboard')
                    .listen('OrderCreated', (e) => {
                        if (window.AdminNotif) {
                            window.AdminNotif.handleEchoOrderCreated(e);
                        }
                        this.fetchOrdersSilent();
                    })
                    .listen('OrderStatusUpdated', () => {
                        this.fetchOrdersSilent();
                    });
            }
        },

        get completedOrdersCount() {
            return this.orders.filter(order => order.status === 'completed').length;
        },

        get activeOrdersCount() {
            return this.orders.filter(order => !['completed', 'canceled'].includes(order.status)).length;
        },

        get canceledOrdersCount() {
            return this.orders.filter(order => order.status === 'canceled').length;
        },

        get filteredOrders() {
            return this.orders.filter(o => {
                if (this.statusFilter && o.status !== this.statusFilter) return false;
                if (this.searchQuery) {
                    const search = this.searchQuery.trim().toLowerCase();
                    const paddedId = '#' + String(o.id).padStart(7, '0');
                    const match = [
                        String(o.id),
                        paddedId,
                        o.customer,
                        o.customerPhone || '',
                        o.barber || '',
                        o.services || '',
                    ].some(value => String(value).toLowerCase().includes(search));
                    if (!match) return false;
                }
                return true;
            });
        },

        getStatusBadge(status) {
            const map = {
                'created': '<span class="badge badge-neutral">Dibuat</span>',
                'searching': '<span class="badge badge-warning">Mencari</span>',
                'accepted': '<span class="badge badge-progress">Diterima</span>',
                'on_the_way': '<span class="badge badge-progress">Menuju</span>',
                'arrived': '<span class="badge badge-progress">Tiba</span>',
                'in_progress': '<span class="badge badge-progress">Cukur</span>',
                'completed': '<span class="badge badge-success">Selesai</span>',
                'canceled': '<span class="badge badge-danger">Dibatalkan</span>',
            };
            return map[status] || '<span class="badge badge-neutral">' + status + '</span>';
        },

        getStatusDescription(status) {
            const map = {
                'created': 'Pesanan Dibuat oleh Pelanggan',
                'searching': 'Menunggu Penugasan Barber',
                'accepted': 'Barber Ditugaskan',
                'on_the_way': 'Barber Menuju Lokasi',
                'arrived': 'Barber Tiba di Lokasi',
                'in_progress': 'Layanan Cukur Berlangsung',
                'completed': 'Selesai & Kas Tunai Diterima',
                'canceled': 'Pesanan Dibatalkan',
            };
            return map[status] || 'Status pesanan diperbarui';
        },

        getPaymentMethodLabel(method) {
            const labels = {
                cash: 'Tunai (Cash)',
                transfer: 'Transfer',
                wallet: 'CUKON Wallet',
            };
            return labels[method] || method || '-';
        },
        
        async viewOrder(id, pushHistory = true) {
            this.currentView = 'detail';
            this.loadingDetail = true;
            this.selectedOrder = null;

            if (pushHistory) {
                window.history.pushState({ orderId: id }, '', '/admin/orders/' + id);
            }

            // Scroll top smoothly
            window.scrollTo({ top: 0, behavior: 'smooth' });

            const token = localStorage.getItem('admin_token');
            try {
                const res = await window.adminFetch('/api/v1/admin/orders/' + id, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await res.json();
                if (data.success) {
                    this.selectedOrder = data.data;
                } else {
                    this.showToast(data.message || 'Gagal memuat detail pesanan.', 'error');
                }
            } catch(e) {
                this.showToast('Gagal memuat detail pesanan.', 'error');
            } finally {
                this.loadingDetail = false;
            }
        },

        backToList(pushHistory = true) {
            this.currentView = 'list';
            this.selectedOrder = null;
            if (pushHistory) {
                window.history.pushState({}, '', '/admin/orders');
            }
        },

        async cancelOrder(id) {
            if(!confirm('Yakin ingin membatalkan pesanan ini secara paksa?')) return;
            const token = localStorage.getItem('admin_token');
            try {
                const res = await window.adminFetch('/api/v1/admin/orders/' + id + '/cancel', {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await res.json();
                if(res.ok && data.success) {
                    this.showToast(data.message || 'Pesanan dibatalkan.', 'success');
                    if (this.currentView === 'detail') {
                        await this.viewOrder(id, false);
                    }
                    await this.fetchOrders();
                } else {
                    this.showToast(data.message || 'Gagal membatalkan pesanan.', 'error');
                }
            } catch(e) {
                this.showToast('Terjadi kesalahan koneksi atau server.', 'error');
            }
        },

        async openReassignModal(orderId = null) {
            await this.fetchBarbers();
            this.reassignForm.barber_id = '';
            this.reassignModal.orderId = orderId || this.selectedOrder?.id;
            this.reassignModal.show = true;
        },

        closeReassignModal() {
            this.reassignModal.show = false;
            this.reassignModal.orderId = null;
        },

        async submitReassign() {
            if(!this.reassignForm.barber_id || !this.reassignModal.orderId) return;
            const selectedBarber = this.barbers.find(b => String(b.id) === String(this.reassignForm.barber_id));
            if (selectedBarber && selectedBarber.availability_status !== 'online') {
                const errorMsg = this.barbers.length > 1
                    ? `Barber ${selectedBarber.name} sedang offline dan tidak dapat ditugaskan, Silahkan pilih Barber lain yang sedang Online.`
                    : `Barber ${selectedBarber.name} sedang offline dan tidak dapat ditugaskan.`;
                this.showToast(errorMsg, 'error');
                return;
            }
            this.loadingReassign = true;
            const token = localStorage.getItem('admin_token');
            const targetOrderId = this.reassignModal.orderId;
            try {
                const res = await window.adminFetch('/api/v1/admin/orders/' + targetOrderId + '/reassign', {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        barber_id: Number.parseInt(this.reassignForm.barber_id, 10)
                    })
                });
                const data = await res.json();
                if(res.ok && data.success) {
                    this.showToast(data.message || 'Pesanan berhasil ditugaskan ke barber.', 'success');
                    this.reassignModal.show = false;
                    if (this.currentView === 'detail') {
                        await this.viewOrder(targetOrderId, false);
                    }
                    await this.fetchOrders();
                } else {
                    this.showToast(data.message || 'Gagal menugaskan pesanan.', 'error');
                }
            } catch(e) {
                this.showToast('Terjadi kesalahan koneksi atau server.', 'error');
            } finally {
                this.loadingReassign = false;
            }
        },

        cleanPhoneForWa(phone) {
            if (!phone) return '';
            let digits = String(phone).replace(/\D/g, '');
            if (digits.startsWith('0')) {
                digits = '62' + digits.slice(1);
            }
            return digits;
        },

        showToast(message, type = 'success') {
            window.clearTimeout(this.toastTimeout);
            this.toast = { show: true, message, type };
            this.toastTimeout = window.setTimeout(() => {
                this.toast.show = false;
            }, 4000);
        },

        formatMoney(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        },

        formatPhone(phone) {
            if (!phone) return '-';
            let digits = String(phone).replace(/\D/g, '');
            if (digits.startsWith('62')) digits = '0' + digits.slice(2);
            if (digits.length >= 9 && digits.startsWith('0')) {
                return digits.replace(/^(0\d{3})(\d{4})(\d+)$/, '$1-$2-$3');
            }
            return digits || '-';
        },

        getInitials(name) {
            return String(name || '-')
                .trim()
                .split(/\s+/)
                .slice(0, 2)
                .map(part => part.charAt(0))
                .join('')
                .toUpperCase();
        },
        
        formatDate(dateStr) {
            if(!dateStr) return '';
            const date = new Date(dateStr);
            if (Number.isNaN(date.getTime())) return '';
            return date.toLocaleString('id-ID', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23'
            }) + ' WIB';
        }
    }));
});
</script>
@endsection
