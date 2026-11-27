@extends('admin.layout')

@section('title', 'Pesanan — CUKON Admin')
@section('page-title', 'Manajemen Pesanan')

@section('content')
<style>
    /* ======================================================== */
    /* 1. GLOBAL & TABLE LIST STYLES                           */
    /* ======================================================== */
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
        border: 1px solid #E5E7EB;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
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
    }
    .orders-summary-label {
        margin-top: 3px;
        color: #6B7280;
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
        color: #9CA3AF;
        transform: translateY(-50%);
        pointer-events: none;
    }
    .orders-search-input {
        width: 100%;
        min-height: 42px;
        padding-left: 40px !important;
        border: 1px solid #E5E7EB !important;
        border-radius: 10px !important;
        background: #FFFFFF;
    }
    .filter-select {
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236B7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        border: 1px solid #E5E7EB !important;
        border-radius: 10px !important;
        padding-right: 38px !important;
        cursor: pointer;
        background-color: #FFFFFF;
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
        background: #FDF8ED;
        color: #B8862E;
        font-size: 13px;
        font-weight: 700;
        border: 1px solid #F1DEC0;
    }
    .orders-customer-avatar img, .orders-barber-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .orders-customer-name, .orders-barber-name {
        color: #1A1A1D;
        font-weight: 700;
        font-size: 13.5px;
    }
    .orders-customer-phone {
        margin-top: 2px;
        color: #6B7280;
        font-size: 11px;
        white-space: nowrap;
    }
    .orders-unassigned {
        display: inline-flex;
        align-items: center;
        padding: 4px 10px;
        border: 1px solid #E5E7EB;
        border-radius: 999px;
        background: #F9FAFB;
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
        color: #374151;
        font-family: 'Plus Jakarta Sans', monospace;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }
    .orders-total { color: #1A1A1D; font-weight: 700; white-space: nowrap; font-family: 'Plus Jakarta Sans', sans-serif; }
    .orders-detail-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 6px 14px;
        border: 1px solid #B8862E;
        border-radius: 8px;
        background: #FDF8ED;
        color: #8C5E14;
        font-family: 'Manrope', sans-serif;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .orders-detail-button:hover { background: #B8862E; color: #FFFFFF; }

    /* ======================================================== */
    /* 2. ENTERPRISE FULL PAGE ORDER DETAIL STYLES             */
    /* ======================================================== */
    .order-page-wrapper {
        display: flex;
        flex-direction: column;
        gap: 20px;
        animation: fadeIn 0.2s ease-in-out;
    }

    /* Top Breadcrumb & Actions Bar */
    .order-breadcrumb-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .order-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        color: #374151;
        font-family: 'Manrope', sans-serif;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
        box-shadow: 0 1px 2px rgba(0,0,0,0.03);
    }
    .order-back-btn:hover {
        background: #F9FAFB;
        border-color: #D1D5DB;
        color: #111827;
        transform: translateX(-2px);
    }
    .order-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* Hero Header Card */
    .order-hero-card {
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 14px;
        padding: 16px 22px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }
    .order-hero-left {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
    }
    .order-hero-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #FDF8ED;
        border: 1px solid #F1DEC0;
        color: #B8862E;
        flex-shrink: 0;
    }
    .order-hero-id {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 19px;
        font-weight: 700;
        color: #111827;
        letter-spacing: -0.3px;
    }
    .order-hero-meta {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 3px;
        color: #6B7280;
        font-size: 12px;
        flex-wrap: wrap;
    }
    .order-hero-meta-dot {
        width: 4px;
        height: 4px;
        border-radius: 50%;
        background: #D1D5DB;
    }

    /* 4-Column Metric Ribbon */
    .order-metric-ribbon {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }
    .order-metric-chip {
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 12px 16px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-height: 84px;
    }
    .order-metric-chip-label {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6B7280;
        margin-bottom: 4px;
    }
    .order-metric-chip-value {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 15px;
        font-weight: 700;
        color: #111827;
        line-height: 1.3;
        word-break: break-word;
    }
    .order-metric-chip-sub {
        font-size: 11.5px;
        color: #9CA3AF;
        margin-top: 4px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Main 2-Column Balanced Grid */
    .order-content-grid {
        display: grid;
        grid-template-columns: 1.6fr 1fr;
        gap: 20px;
        align-items: start;
    }

    /* Card Panels */
    .order-panel-card {
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        overflow: hidden;
        margin-bottom: 20px;
    }
    .order-panel-card:last-child {
        margin-bottom: 0;
    }
    .order-panel-header {
        padding: 18px 22px;
        border-bottom: 1px solid #F3F4F6;
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #FFFFFF;
    }
    .order-panel-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 15px;
        font-weight: 700;
        color: #111827;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .order-panel-title svg {
        color: #B8862E;
    }
    .order-panel-body {
        padding: 20px 22px;
    }

    /* Invoice Items Table (Seamless) */
    .order-invoice-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .order-invoice-table th {
        background: #F9FAFB;
        color: #6B7280;
        font-weight: 600;
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 10px 14px;
        border-bottom: 1px solid #E5E7EB;
    }
    .order-invoice-table td {
        padding: 14px;
        border-bottom: 1px solid #F3F4F6;
        color: #374151;
    }
    .order-invoice-item-name {
        font-weight: 700;
        color: #111827;
        font-size: 13.5px;
    }
    .order-invoice-summary {
        background: #FAFAFB;
        border-top: 1px solid #E5E7EB;
        padding: 16px 20px;
    }
    .order-invoice-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        margin-bottom: 10px;
        color: #4B5563;
    }
    .order-invoice-row.total-row {
        border-top: 1px dashed #D1D5DB;
        padding-top: 12px;
        margin-top: 12px;
        margin-bottom: 0;
        color: #111827;
    }

    /* Clean Minimalist Activity Feed Timeline */
    .order-stepper {
        position: relative;
        padding-left: 32px;
    }
    .order-stepper::before {
        content: '';
        position: absolute;
        top: 10px;
        bottom: 10px;
        left: 11px;
        width: 2px;
        background: #E5E7EB;
    }
    .order-stepper-item {
        position: relative;
        padding-bottom: 18px;
    }
    .order-stepper-item:last-child {
        padding-bottom: 0;
    }
    .order-stepper-icon-node {
        position: absolute;
        left: -32px;
        top: 2px;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #FFFFFF;
        border: 2px solid #D1D5DB;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #6B7280;
        box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        transition: all 0.2s ease;
    }
    .order-stepper-icon-node.node-gold {
        border-color: #B8862E;
        background: #FDF8ED;
        color: #B8862E;
    }
    .order-stepper-icon-node.node-green {
        border-color: #10B981;
        background: #ECFDF5;
        color: #10B981;
    }
    .order-stepper-icon-node.node-red {
        border-color: #EF4444;
        background: #FEF2F2;
        color: #EF4444;
    }
    .order-stepper-content {
        display: flex;
        flex-direction: column;
        gap: 3px;
        padding: 2px 0;
    }
    .order-stepper-title-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .order-stepper-event-name {
        font-size: 13px;
        font-weight: 700;
        color: #111827;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .order-stepper-time {
        font-size: 11.5px;
        color: #9CA3AF;
        font-weight: 500;
        white-space: nowrap;
    }
    .order-stepper-detail-text {
        font-size: 12px;
        color: #6B7280;
        line-height: 1.4;
    }
    .order-stepper-detail-text.is-alert {
        color: #B45309;
        font-weight: 600;
    }

    /* Right Column Sticky Container */
    .order-sticky-sidebar {
        position: sticky;
        top: 88px;
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    /* Action Buttons (Enterprise) */
    .btn-action-wa {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 9px 16px;
        background: #25D366;
        color: #FFFFFF !important;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
        border: none;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(37, 211, 102, 0.2);
    }
    .btn-action-wa:hover {
        background: #20BD5A;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(37, 211, 102, 0.3);
    }
    .btn-action-maps {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 9px 16px;
        background: #F3F4F6;
        color: #2563EB !important;
        border: 1px solid #E5E7EB;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.15s ease;
        cursor: pointer;
    }
    .btn-action-maps:hover {
        background: #EFF6FF;
        border-color: #BFDBFE;
    }

    .btn-outline-print {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: #FFFFFF;
        border: 1px solid #E5E7EB;
        border-radius: 10px;
        color: #374151;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-outline-print:hover {
        background: #F9FAFB;
        border-color: #D1D5DB;
        color: #111827;
    }

    /* Modal Backdrop */
    .cukon-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(17, 24, 39, 0.6);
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
        border: 1px solid #E5E7EB;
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
        from { opacity: 0; transform: scale(0.96); }
        to { opacity: 1; transform: scale(1); }
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(4px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 992px) {
        .orders-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .order-metric-ribbon { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .order-content-grid { grid-template-columns: 1fr; }
        .order-sticky-sidebar { position: static; }
    }
    @media (max-width: 600px) {
        .orders-summary-grid { gap: 10px; }
        .orders-summary-card { gap: 10px; padding: 14px; }
        .order-metric-ribbon { grid-template-columns: 1fr; }
        .orders-filter-row { align-items: stretch; flex-direction: column; }
        .orders-filter-row .filter-select { width: 100% !important; }
        .order-hero-card { padding: 18px 20px; }
        .order-hero-left { gap: 12px; }
        .order-hero-id { font-size: 20px; }
    }

    /* Print Stylesheet for Official Invoice */
    @media print {
        body { background: #FFFFFF !important; }
        .sidebar, .topbar, .order-breadcrumb-bar, .btn-action-wa, .btn-action-maps, .btn-outline-print { display: none !important; }
        .order-content-grid { display: block !important; }
        .order-panel-card { border: 1px solid #CCCCCC !important; box-shadow: none !important; margin-bottom: 24px !important; }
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
    <!-- VIEW 2: HALAMAN PENUH DETAIL PESANAN (ULTRA CLEAN UX) -->
    <!-- ==================================================== -->
    <div x-show="currentView === 'detail'" class="order-page-wrapper" style="display:none;">
        <!-- Loading State -->
        <template x-if="loadingDetail">
            <div class="card" style="padding:60px;text-align:center;border-radius:16px;">
                <div style="display:inline-block;width:40px;height:40px;border:3px solid #E5E7EB;border-top-color:#B8862E;border-radius:50%;animation:spin 0.8s linear infinite;margin-bottom:16px;"></div>
                <div style="font-size:15px;font-weight:700;color:#111827;">Memuat Detail Pesanan...</div>
                <div style="font-size:13px;color:#6B7280;margin-top:4px;">Mengambil data transaksi dan log aktivitas terkini</div>
            </div>
        </template>

        <!-- Order Content -->
        <template x-if="!loadingDetail && selectedOrder">
            <div style="display:flex;flex-direction:column;gap:20px;">
                <!-- 1. Breadcrumbs & Top Action Bar -->
                <div class="order-breadcrumb-bar">
                    <button type="button" class="order-back-btn" @click="backToList()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                        <span>Kembali ke Daftar Pesanan</span>
                    </button>

                    <div class="order-header-actions">
                        <template x-if="selectedOrder.status === 'searching' && !selectedOrder.barber_id">
                            <button type="button" class="btn btn-primary" style="background:#B8862E;border-color:#B8862E;color:#FFFFFF;padding:8px 18px;border-radius:10px;font-size:13px;font-weight:700;display:inline-flex;align-items:center;gap:6px;" @click="openReassignModal(selectedOrder.id)">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                                <span>Tugaskan Barber</span>
                            </button>
                        </template>
                        <template x-if="!['completed', 'canceled', 'expired'].includes(selectedOrder.status)">
                            <button type="button" class="btn btn-danger" style="padding:8px 16px;border-radius:10px;font-size:13px;font-weight:700;" @click="cancelOrder(selectedOrder.id)">
                                Batalkan Pesanan
                            </button>
                        </template>
                    </div>
                </div>

                <!-- 2. Hero Header Card -->
                <div class="order-hero-card">
                    <div class="order-hero-left">
                        <div class="order-hero-icon-box">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                        </div>
                        <div>
                            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                                <h1 class="order-hero-id" x-text="'Pesanan #' + String(selectedOrder.id || '').padStart(7, '0')"></h1>
                                <span x-html="getStatusBadge(selectedOrder.status)"></span>
                            </div>
                            <div class="order-hero-meta">
                                <span>Waktu Pemesanan: <strong style="color:#111827;" x-text="formatDate(selectedOrder.created_at)"></strong></span>
                                <span class="order-hero-meta-dot"></span>
                                <span>Layanan: <strong style="color:#111827;" x-text="(selectedOrder.items || []).map(i => i.service_name).join(', ') || 'Cukur Panggilan'"></strong></span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div style="font-size:12px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:0.5px;text-align:right;">Total Transaksi</div>
                        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:19px;font-weight:700;color:#B8862E;text-align:right;margin-top:2px;" x-text="formatMoney(selectedOrder.total_price)"></div>
                    </div>
                </div>

                <!-- 3. Top Executive Metric Ribbon -->
                <div class="order-metric-ribbon">
                    <div class="order-metric-chip">
                        <div class="order-metric-chip-label">Metode Pembayaran</div>
                        <div class="order-metric-chip-value" x-text="getPaymentMethodLabel(selectedOrder.payment_method)"></div>
                        <div class="order-metric-chip-sub" x-text="selectedOrder.status === 'completed' ? '✓ Kas Tunai Lunas' : 'Menunggu Penyelesaian'"></div>
                    </div>
                    <div class="order-metric-chip">
                        <div class="order-metric-chip-label">Pelanggan Pemesan</div>
                        <div class="order-metric-chip-value" x-text="selectedOrder.customer?.name || '-'"></div>
                        <div class="order-metric-chip-sub" x-text="formatPhone(selectedOrder.customer?.phone)"></div>
                    </div>
                    <div class="order-metric-chip">
                        <div class="order-metric-chip-label">Mitra Barber Lapangan</div>
                        <div class="order-metric-chip-value" x-text="selectedOrder.barber?.name || 'Belum Ditugaskan'"></div>
                        <div class="order-metric-chip-sub" x-text="selectedOrder.barber ? formatPhone(selectedOrder.barber.phone) : 'Perlu Penugasan Admin'"></div>
                    </div>
                    <div class="order-metric-chip">
                        <div class="order-metric-chip-label">Status Terkini</div>
                        <div class="order-metric-chip-value" style="color:#059669;" x-text="getStatusDescription(selectedOrder.status)"></div>
                        <div class="order-metric-chip-sub" x-text="(selectedOrder.status_logs?.length || 0) + ' Riwayat Aktivitas'"></div>
                    </div>
                </div>

                <!-- 4. Main 2-Column Balanced Grid -->
                <div class="order-content-grid">
                    <!-- LEFT COLUMN (Invoice & Full Timeline) -->
                    <div>
                        <!-- Card 1: Rincian Layanan & Produk (Invoice Breakdown) -->
                        <div class="order-panel-card">
                            <div class="order-panel-header">
                                <div class="order-panel-title">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>
                                    <span>Rincian Layanan & Produk Dipesan</span>
                                </div>
                            </div>
                            
                            <table class="order-invoice-table">
                                <thead>
                                    <tr>
                                        <th>Item Layanan</th>
                                        <th style="text-align:right;">Harga Satuan</th>
                                        <th style="text-align:right;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="item in (selectedOrder.items || [])" :key="item.id">
                                        <tr>
                                            <td>
                                                <div class="order-invoice-item-name" x-text="item.service_name || 'Layanan Cukur'"></div>
                                                <div style="font-size:11.5px;color:#9CA3AF;margin-top:2px;">Kategori: Perawatan Rambut Panggilan</div>
                                            </td>
                                            <td style="text-align:right;color:#6B7280;font-family:'Plus Jakarta Sans',sans-serif;" x-text="formatMoney(item.price_at_order)"></td>
                                            <td style="text-align:right;font-weight:700;color:#111827;font-family:'Plus Jakarta Sans',sans-serif;" x-text="formatMoney(item.price_at_order)"></td>
                                        </tr>
                                    </template>
                                    <template x-if="!selectedOrder.items || selectedOrder.items.length === 0">
                                        <tr>
                                            <td colspan="3" style="text-align:center;padding:20px;color:#9CA3AF;">Tidak ada rincian item layanan.</td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>

                            <!-- Integrated Subtotal & Total Breakdown -->
                            <div class="order-invoice-summary">
                                <div class="order-invoice-row">
                                    <span>Subtotal Layanan</span>
                                    <span style="font-weight:600;color:#111827;font-family:'Plus Jakarta Sans',sans-serif;" x-text="formatMoney(selectedOrder.service_price_subtotal)"></span>
                                </div>
                                <div class="order-invoice-row">
                                    <span>Biaya Perjalanan / Transport (Ongkir)</span>
                                    <span style="font-weight:600;color:#111827;font-family:'Plus Jakarta Sans',sans-serif;" x-text="formatMoney(selectedOrder.travel_fee)"></span>
                                </div>
                                <div class="order-invoice-row total-row">
                                    <div>
                                        <div style="font-size:14px;font-weight:800;color:#111827;">Total Pembayaran</div>
                                        <div style="font-size:12px;color:#6B7280;margin-top:2px;">
                                            Metode: <strong x-text="getPaymentMethodLabel(selectedOrder.payment_method)"></strong>
                                        </div>
                                    </div>
                                    <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:22px;font-weight:800;color:#B8862E;" x-text="formatMoney(selectedOrder.total_price)"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Card 2: Kronologi Aktivitas & Status Pesanan (Intelligent Stepper Timeline) -->
                        <div class="order-panel-card">
                            <div class="order-panel-header">
                                <div class="order-panel-title">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                    <span>Kronologi & Log Aktivitas Pesanan</span>
                                </div>
                                <span style="font-size:12px;font-weight:600;color:#6B7280;background:#F3F4F6;padding:4px 10px;border-radius:999px;" x-text="(selectedOrder.status_logs?.length || 0) + ' Tahap Tercatat'"></span>
                            </div>

                            <div class="order-panel-body" style="padding:18px 22px;">
                                <div class="order-stepper">
                                    <template x-for="(log, idx) in (selectedOrder.status_logs || [])" :key="log.id || idx">
                                        <div class="order-stepper-item">
                                            <!-- Mini Stepper Node -->
                                            <div class="order-stepper-icon-node" :class="{
                                                'node-green': (log.to_status || log.from_status) === 'completed',
                                                'node-red': (log.to_status || log.from_status) === 'canceled' || (log.note && log.note.toLowerCase().includes('ditolak')),
                                                'node-gold': ['on_the_way', 'arrived', 'in_progress', 'accepted'].includes(log.to_status || log.from_status)
                                            }">
                                                <template x-if="(log.to_status || log.from_status) === 'completed'">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                </template>
                                                <template x-if="(log.note && log.note.toLowerCase().includes('ditolak')) || (log.to_status || log.from_status) === 'canceled'">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                                </template>
                                                <template x-if="!(log.note && log.note.toLowerCase().includes('ditolak')) && (log.to_status || log.from_status) !== 'completed' && (log.to_status || log.from_status) !== 'canceled'">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/></svg>
                                                </template>
                                            </div>

                                            <!-- Clean Feed Content -->
                                            <div class="order-stepper-content">
                                                <div class="order-stepper-title-row">
                                                    <div class="order-stepper-event-name">
                                                        <span x-html="getTimelineBadge(log)"></span>
                                                        <span x-text="getTimelineTitle(log)"></span>
                                                    </div>
                                                    <div class="order-stepper-time" x-text="formatDate(log.created_at)"></div>
                                                </div>
                                                <div class="order-stepper-detail-text" :class="{'is-alert': log.note && log.note.toLowerCase().includes('ditolak')}" x-text="getTimelineDescription(log)"></div>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="!selectedOrder.status_logs || selectedOrder.status_logs.length === 0">
                                        <div style="text-align:center;padding:20px;color:#9CA3AF;font-size:13px;">Belum ada riwayat aktivitas tercatat.</div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN (Sticky Sidebar: Customer, Barber, Address) -->
                    <div>
                        <div class="order-sticky-sidebar">
                            <!-- Card 3: Profil Pelanggan -->
                            <div class="order-panel-card">
                                <div class="order-panel-header">
                                    <div class="order-panel-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                        <span>Data Pelanggan</span>
                                    </div>
                                </div>
                                <div class="order-panel-body">
                                    <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px;">
                                        <div class="orders-customer-avatar" style="width:48px;height:48px;font-size:16px;border-radius:12px;">
                                            <template x-if="selectedOrder.customer?.photo_url">
                                                <img :src="selectedOrder.customer.photo_url" :alt="selectedOrder.customer?.name">
                                            </template>
                                            <template x-if="!selectedOrder.customer?.photo_url">
                                                <span x-text="getInitials(selectedOrder.customer?.name)"></span>
                                            </template>
                                        </div>
                                        <div style="flex:1;min-width:0;">
                                            <div style="font-size:15px;font-weight:700;color:#111827;" x-text="selectedOrder.customer?.name || '-'"></div>
                                            <div style="font-size:13px;color:#6B7280;margin-top:2px;" x-text="formatPhone(selectedOrder.customer?.phone)"></div>
                                        </div>
                                    </div>

                                    <template x-if="selectedOrder.customer?.phone">
                                        <a :href="'https://wa.me/' + cleanPhoneForWa(selectedOrder.customer.phone)" target="_blank" rel="noopener noreferrer" class="btn-action-wa">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                            <span>Chat WhatsApp Pelanggan</span>
                                        </a>
                                    </template>
                                </div>
                            </div>

                            <!-- Card 4: Mitra Barber Lapangan -->
                            <div class="order-panel-card">
                                <div class="order-panel-header">
                                    <div class="order-panel-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                        <span>Mitra Barber Bertugas</span>
                                    </div>
                                </div>
                                <div class="order-panel-body">
                                    <template x-if="selectedOrder.barber">
                                        <div>
                                            <div style="display:flex;align-items:center;gap:14px;margin-bottom:16px;">
                                                <div class="orders-barber-avatar" style="width:48px;height:48px;font-size:16px;border-radius:12px;">
                                                    <template x-if="selectedOrder.barber?.photo_url">
                                                        <img :src="selectedOrder.barber.photo_url" :alt="selectedOrder.barber?.name">
                                                    </template>
                                                    <template x-if="!selectedOrder.barber?.photo_url">
                                                        <span x-text="getInitials(selectedOrder.barber?.name)"></span>
                                                    </template>
                                                </div>
                                                <div style="flex:1;min-width:0;">
                                                    <div style="display:flex;align-items:center;gap:6px;">
                                                        <div style="font-size:15px;font-weight:700;color:#111827;" x-text="selectedOrder.barber?.name"></div>
                                                        <span style="width:8px;height:8px;border-radius:50%;background:#10B981;" title="Mitra Aktif"></span>
                                                    </div>
                                                    <div style="font-size:13px;color:#6B7280;margin-top:2px;" x-text="formatPhone(selectedOrder.barber?.phone)"></div>
                                                </div>
                                            </div>

                                            <template x-if="selectedOrder.barber?.phone">
                                                <a :href="'https://wa.me/' + cleanPhoneForWa(selectedOrder.barber.phone)" target="_blank" rel="noopener noreferrer" class="btn-action-wa">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                                    <span>Chat WhatsApp Barber</span>
                                                </a>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="!selectedOrder.barber">
                                        <div style="text-align:center;padding:24px 16px;background:#F9FAFB;border:1px dashed #D1D5DB;border-radius:12px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#9CA3AF" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 10px auto;display:block;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                            <div style="font-size:13.5px;font-weight:700;color:#374151;">Belum Ada Barber Ditugaskan</div>
                                            <div style="font-size:12px;color:#6B7280;margin:4px 0 14px 0;">Pesanan ini masih menunggu penugasan kapster dari kantor.</div>
                                            <template x-if="selectedOrder.status === 'searching'">
                                                <button type="button" class="btn btn-primary" style="background:#B8862E;border-color:#B8862E;color:#FFFFFF;padding:10px 18px;border-radius:9px;font-size:13px;font-weight:700;width:100%;display:flex;align-items:center;justify-content:center;text-align:center;gap:8px;box-shadow:0 2px 6px rgba(184,134,46,0.22);transition:all 0.2s;" @click="openReassignModal(selectedOrder.id)">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                                                    <span>Tugaskan Barber Sekarang</span>
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Card 5: Lokasi & Alamat Penjemputan -->
                            <div class="order-panel-card">
                                <div class="order-panel-header">
                                    <div class="order-panel-title">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                        <span>Alamat Penjemputan</span>
                                    </div>
                                </div>
                                <div class="order-panel-body">
                                    <div style="font-size:13px;line-height:1.6;color:#374151;margin-bottom:16px;white-space:pre-line;" x-text="selectedOrder.address_detail || 'Tidak ada catatan alamat khusus.'"></div>

                                    <template x-if="selectedOrder.address_lat && selectedOrder.address_lng">
                                        <a :href="'https://www.google.com/maps/search/?api=1&query=' + selectedOrder.address_lat + ',' + selectedOrder.address_lng" target="_blank" rel="noopener noreferrer" class="btn-action-maps">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                                            <span>Buka Navigasi di Google Maps</span>
                                        </a>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <!-- Reassign Modal (Used in both List & Detail views) -->
    <div x-show="reassignModal.show" class="cukon-modal-backdrop" style="display:none;" @click.self="closeReassignModal()">
        <div class="cukon-modal-card" style="padding:26px;width:420px;max-width:92vw;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:800;color:#111827;">Tugaskan Mitra Barber</h3>
                <button @click="closeReassignModal()" style="background:none;border:none;cursor:pointer;color:#9CA3AF;display:flex;align-items:center;justify-content:center;padding:4px;border-radius:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitReassign">
                <div class="form-group" style="margin-bottom:20px;">
                    <label class="form-label" style="font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;display:block;">Pilih Kapster Bertugas</label>
                    <select class="form-select filter-select" x-model="reassignForm.barber_id" required style="width:100%;">
                        <option value="">-- Pilih Barber Tersedia --</option>
                        <template x-for="b in barbers" :key="b.id">
                            <option
                                :value="b.id"
                                :disabled="b.availability_status !== 'online'"
                                x-text="b.name + ' (' + (b.availability_status === 'online' ? 'Online' : 'Offline - Tidak Tersedia') + ')'">
                            </option>
                        </template>
                    </select>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" @click="closeReassignModal()" style="padding:8px 16px;border-radius:9px;font-size:13px;font-weight:600;">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loadingReassign" style="background:#B8862E;border-color:#B8862E;color:#FFFFFF;padding:8px 18px;border-radius:9px;font-size:13px;font-weight:700;">Tugaskan</button>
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
                const parts = window.location.pathname.split('/').filter(Boolean);
                const idx = parts.indexOf('orders');
                let orderId = null;
                if (idx !== -1 && parts[idx + 1] && !isNaN(parts[idx + 1])) {
                    orderId = parts[idx + 1];
                } else {
                    const params = new URLSearchParams(window.location.search);
                    orderId = params.get('id') || params.get('order') || params.get('detail');
                }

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
                'created': '<span class="badge badge-neutral" style="background:#F3F4F6;color:#374151;border:1px solid #E5E7EB;">Dibuat</span>',
                'searching': '<span class="badge badge-warning" style="background:#FFFBEB;color:#D97706;border:1px solid #FDE68A;">Mencari</span>',
                'accepted': '<span class="badge badge-progress" style="background:#EFF6FF;color:#2563EB;border:1px solid #BFDBFE;">Diterima</span>',
                'on_the_way': '<span class="badge badge-progress" style="background:#EFF6FF;color:#2563EB;border:1px solid #BFDBFE;">Menuju</span>',
                'arrived': '<span class="badge badge-progress" style="background:#FDF8ED;color:#B8862E;border:1px solid #F1DEC0;">Tiba di Lokasi</span>',
                'in_progress': '<span class="badge badge-progress" style="background:#FDF8ED;color:#B8862E;border:1px solid #F1DEC0;">Sedang Cukur</span>',
                'completed': '<span class="badge badge-success" style="background:#ECFDF5;color:#059669;border:1px solid #A7F3D0;">✓ Selesai</span>',
                'canceled': '<span class="badge badge-danger" style="background:#FEF2F2;color:#DC2626;border:1px solid #FECACA;">Dibatalkan</span>',
            };
            return map[status] || '<span class="badge badge-neutral">' + status + '</span>';
        },

        getTimelineBadge(log) {
            const note = (log.note || '').toLowerCase();
            const status = log.to_status || log.from_status || '';
            if (note.includes('ditolak')) {
                return '<span class="badge" style="background:#FEF2F2;color:#DC2626;border:1px solid #FECACA;font-size:10.5px;padding:2px 7px;">Ditolak</span>';
            }
            if (note.includes('ditugaskan oleh admin')) {
                return '<span class="badge" style="background:#EFF6FF;color:#2563EB;border:1px solid #BFDBFE;font-size:10.5px;padding:2px 7px;">Penugasan</span>';
            }
            return this.getStatusBadge(status);
        },

        getTimelineTitle(log) {
            const note = (log.note || '').toLowerCase();
            const status = log.to_status || log.from_status || '';
            if (note.includes('ditolak')) return 'Penugasan Ditolak Mitra Barber';
            if (note.includes('ditugaskan oleh admin')) return 'Penugasan Barber oleh Admin';
            
            const titles = {
                'created': 'Pesanan Dibuat oleh Pelanggan',
                'searching': 'Mencari Barber Tersedia',
                'accepted': 'Barber Mengonfirmasi Penugasan',
                'on_the_way': 'Barber Menuju Lokasi Pelanggan',
                'arrived': 'Barber Tiba di Lokasi Tujuan',
                'in_progress': 'Layanan Cukur Sedang Berlangsung',
                'completed': 'Pesanan Selesai & Kas Tunai Diterima',
                'canceled': 'Pesanan Dibatalkan',
            };
            return titles[status] || 'Status Pesanan Diperbarui';
        },

        getTimelineDescription(log) {
            if (log.note && log.note.trim()) {
                return log.note;
            }
            const status = log.to_status || log.from_status || '';
            const desc = {
                'created': 'Pelanggan berhasil membuat reservasi layanan pangkas rambut.',
                'searching': 'Sistem mencari dan menyiarkan pesanan ke barber terdekat.',
                'accepted': 'Kapster menyetujui dan siap melayani pesanan ini.',
                'on_the_way': 'Kapster sedang berkendara menuju alamat pemesan.',
                'arrived': 'Kapster telah sampai di titik alamat penjemputan.',
                'in_progress': 'Pengerjaan potong dan perawatan rambut sedang dilakukan.',
                'completed': 'Seluruh layanan selesai dan kas tunai telah diserahkan oleh pelanggan.',
                'canceled': 'Pesanan telah dibatalkan dari sistem operasional.',
            };
            return desc[status] || '';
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
