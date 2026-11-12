@extends('admin.layout')

@section('title', 'Layanan — CUKON Admin')
@section('page-title', 'Manajemen Layanan')

@section('content')
<style>
    /* Styling & Animations for Services Page */
    .filter-select {
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236B6E76' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        padding-right: 38px !important;
        cursor: pointer;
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
        background: #FFF;
        border-radius: 16px;
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        overflow: hidden;
        animation: modalPop 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        width: 100%;
        max-width: 500px;
    }
    .toast-banner {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 2000;
        padding: 12px 20px;
        border-radius: 10px;
        color: #FFF;
        font-weight: 600;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        max-width: min(440px, calc(100vw - 32px));
    }
    .toast-success {
        background: #10B981;
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.35);
    }
    .toast-error {
        background: #EF4444;
        box-shadow: 0 10px 25px rgba(239, 68, 68, 0.35);
    }
    .table-hover tbody tr {
        transition: background-color 0.15s ease;
    }
    .table-hover tbody tr:hover {
        background-color: #FBF3E3 !important;
    }
    .stat-card-mini {
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 14px;
        padding: 18px 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.03);
        display: flex;
        align-items: center;
        gap: 16px;
    }
    .stat-card-mini .icon-box {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #FDF8ED;
        color: #B8862E;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid rgba(184, 134, 46, 0.2);
    }
    .stat-card-mini .val {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #1A1A1D;
        line-height: 1.2;
    }
    .stat-card-mini .lbl {
        font-size: 12px;
        font-weight: 600;
        color: #6B6E76;
        margin-top: 3px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .stat-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 992px) {
        .stat-grid-4 {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .stat-grid-4 {
            grid-template-columns: 1fr;
        }
    }
    .service-btn-edit {
        padding: 6px 12px;
        border: 1px solid rgba(184, 134, 46, 0.3);
        border-radius: 8px;
        background: #FDF8ED;
        color: #B8862E;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
    }
    .service-btn-edit:hover {
        background: #FBF3E3;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(184, 134, 46, 0.15);
    }
    .service-btn-action {
        background: transparent;
        border: 1px solid #E5E5E7;
        border-radius: 8px;
        padding: 6px 8px;
        cursor: pointer;
        color: #6B6E76;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
    }
    .service-btn-action:hover {
        background: #F8F9FA;
        border-color: #B8862E;
        color: #B8862E;
        transform: translateY(-1px);
    }
    .svc-dropdown-box {
        position: fixed;
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        z-index: 1060;
        min-width: 170px;
        padding: 6px;
    }
    .svc-dropdown-item {
        width: 100%;
        background: none;
        border: none;
        text-align: left;
        padding: 9px 12px;
        font-size: 13px;
        font-family: 'Manrope', sans-serif;
        font-weight: 500;
        color: #1A1A1D;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        border-radius: 6px;
        transition: background 0.12s ease;
    }
    .svc-dropdown-item:hover {
        background: #F8F9FA;
    }
    .svc-dropdown-item.danger {
        color: #EF4444;
    }
    .svc-dropdown-item.danger:hover {
        background: #FEE2E2;
    }
    .status-toggle-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        user-select: none;
        transition: all 0.2s ease;
    }
    .status-toggle-pill.active {
        background: #E8F8F0;
        color: #10B981;
        border: 1px solid rgba(16, 185, 129, 0.3);
    }
    .status-toggle-pill.inactive {
        background: #F3F4F6;
        color: #6B7280;
        border: 1px solid #E5E7EB;
    }
    .status-toggle-pill:hover {
        transform: scale(1.03);
    }
    /* Modern Category Badges */
    .category-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.25px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .category-pill:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
    }
    .category-pill-haircut {
        background: linear-gradient(180deg, #FEFBF4 0%, #FDF5E3 100%);
        border: 1px solid #ECCB87;
        color: #8C5E14;
    }
    .category-pill-shaving {
        background: linear-gradient(180deg, #F4F8FF 0%, #E8F2FE 100%);
        border: 1px solid #BFDBFE;
        color: #1D4ED8;
    }
    .category-pill-styling {
        background: linear-gradient(180deg, #FAF7FF 0%, #F3EBFF 100%);
        border: 1px solid #E9D5FF;
        color: #6D28D9;
    }
    .category-pill-lainnya {
        background: linear-gradient(180deg, #F8FAFC 0%, #F1F5F9 100%);
        border: 1px solid #CBD5E1;
        color: #334155;
    }
    @keyframes modalPop {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
</style>

<div x-data="servicesManager()" x-init="init()">
    <!-- Toast Notification -->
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

    <!-- Stat Summary Cards -->
    <div class="stat-grid-4">
        <div class="stat-card-mini">
            <div class="icon-box">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
            </div>
            <div>
                <div class="val" x-text="services.length">0</div>
                <div class="lbl">Total Layanan</div>
            </div>
        </div>
        <div class="stat-card-mini">
            <div class="icon-box" style="background:#E8F8F0;color:#10B981;border-color:rgba(16,185,129,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div>
                <div class="val" style="color:#10B981;" x-text="activeServicesCount">0</div>
                <div class="lbl">Layanan Aktif</div>
            </div>
        </div>
        <div class="stat-card-mini">
            <div class="icon-box" style="background:#EFF6FF;color:#2563EB;border-color:rgba(37,99,235,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            </div>
            <div>
                <div class="val" style="color:#2563EB;" x-text="categoriesCount">0</div>
                <div class="lbl">Kategori Layanan</div>
            </div>
        </div>
        <div class="stat-card-mini">
            <div class="icon-box" style="background:#FAF5FF;color:#7C3AED;border-color:rgba(124,58,237,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
            <div>
                <div class="val" style="color:#7C3AED;" x-text="averageDuration + ' mnt'">0 mnt</div>
                <div class="lbl">Rata-rata Durasi</div>
            </div>
        </div>
    </div>

    <!-- Filter & Action Bar -->
    <div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center;justify-content:space-between;">
        <div style="display:flex;gap:12px;flex-wrap:wrap;flex:1;">
            <div style="position:relative;min-width:260px;flex:1;max-width:360px;">
                <input type="text" class="form-input" x-model="searchQuery" placeholder="Cari nama layanan..." style="padding-left:36px;">
                <svg style="position:absolute;left:12px;top:12px;color:#9A9CA3;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <select class="form-select filter-select" x-model="categoryFilter" style="width:auto;min-width:180px;">
                <option value="">Semua Kategori</option>
                <option value="Potong Rambut">Potong Rambut</option>
                <option value="Cukur Kumis & Jenggot">Cukur Kumis & Jenggot</option>
                <option value="Penataan Rambut">Penataan Rambut</option>
                <option value="Lainnya">Lainnya</option>
            </select>
            <select class="form-select filter-select" x-model="statusFilter" style="width:auto;min-width:150px;">
                <option value="">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
            </select>
            <select class="form-select filter-select" x-model="sortBy" style="width:auto;min-width:190px;">
                <option value="name_asc">Urutkan: Nama (A-Z)</option>
                <option value="price_asc">Harga Terendah</option>
                <option value="price_desc">Harga Tertinggi</option>
                <option value="duration_asc">Durasi Tercepat</option>
                <option value="orders_desc">Paling Sering Dipesan</option>
            </select>
        </div>

        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <button class="btn btn-primary" @click="openCreateModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Layanan
            </button>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card">
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table class="table-hover">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Durasi</th>
                            <th>Total Dipesan</th>
                            <th>Status</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="loading">
                            <tr>
                                <td colspan="7" style="text-align:center;padding:40px;color:#9A9CA3;">
                                    <div style="display:inline-flex;align-items:center;gap:8px;font-weight:600;">
                                        <svg class="animate-spin" style="animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                                        <span>Memuat data layanan...</span>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <template x-if="!loading && filteredServices.length === 0">
                            <tr>
                                <td colspan="7" style="text-align:center;color:#9A9CA3;padding:48px 24px;">
                                    <div class="empty-state">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:12px;"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                        <h4 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;margin-bottom:4px;">Tidak Ada Layanan Ditemukan</h4>
                                        <p style="font-size:13px;color:#6B6E76;margin-bottom:16px;">Sesuaikan kata kunci pencarian atau tambah layanan baru.</p>
                                        <button class="btn btn-primary" @click="openCreateModal()" style="font-size:13px;padding:8px 16px;">
                                            + Tambah Layanan Baru
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <template x-for="s in filteredServices" :key="s.id">
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:14px;">
                                        <div 
                                            style="width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 1px 3px rgba(0,0,0,0.03);"
                                            :style="getCategoryAvatarStyle(s.category)"
                                        >
                                            <template x-if="isCategory(s.category, 'haircut')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>
                                            </template>
                                            <template x-if="isCategory(s.category, 'shaving')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m14 12-8.5 8.5a2.12 2.12 0 1 1-3-3L11 9"/><path d="M16 16l4-4"/><path d="m18 8 2-2a2.83 2.83 0 1 0-4-4l-2 2"/></svg>
                                            </template>
                                            <template x-if="isCategory(s.category, 'styling')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>
                                            </template>
                                            <template x-if="!isCategory(s.category, 'haircut') && !isCategory(s.category, 'shaving') && !isCategory(s.category, 'styling')">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/></svg>
                                            </template>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;color:#1A1A1D;font-size:14px;" x-text="s.name"></div>
                                            <div style="font-size:12px;color:#6B6E76;margin-top:3px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                <span x-text="getServiceSubtitle(s)"></span>
                                                <template x-if="(s.orders_count || 0) > 0">
                                                    <span style="font-size:10.5px;font-weight:700;color:#B8862E;background:#FDF8ED;padding:1px 6px;border-radius:4px;border:1px solid rgba(184,134,46,0.25);">
                                                        Populer
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="category-pill" :class="getCategoryPillClass(s.category)">
                                        <template x-if="isCategory(s.category, 'haircut')">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/></svg>
                                        </template>
                                        <template x-if="isCategory(s.category, 'shaving')">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m14 12-8.5 8.5a2.12 2.12 0 1 1-3-3L11 9"/><path d="M16 16l4-4"/><path d="m18 8 2-2a2.83 2.83 0 1 0-4-4l-2 2"/></svg>
                                        </template>
                                        <template x-if="isCategory(s.category, 'styling')">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>
                                        </template>
                                        <template x-if="!isCategory(s.category, 'haircut') && !isCategory(s.category, 'shaving') && !isCategory(s.category, 'styling')">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/></svg>
                                        </template>
                                        <span x-text="formatCategoryLabel(s.category)"></span>
                                    </span>
                                </td>
                                <td>
                                    <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;color:#1A1A1D;font-size:14px;" x-text="formatMoney(s.price)"></span>
                                </td>
                                <td>
                                    <div style="display:inline-flex;align-items:center;gap:6px;color:#4B5563;font-size:13px;font-weight:500;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        <span x-text="s.estimated_duration_minutes + ' menit'"></span>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-weight:600;color:#1A1A1D;background:#F0F0F2;padding:4px 10px;border-radius:8px;font-size:12px;" x-text="(s.orders_count || 0) + ' kali'"></span>
                                </td>
                                <td>
                                    <div 
                                        class="status-toggle-pill"
                                        :class="s.is_active ? 'active' : 'inactive'"
                                        @click="toggleServiceStatus(s)"
                                        :title="s.is_active ? 'Klik untuk menonaktifkan layanan' : 'Klik untuk mengaktifkan layanan'"
                                    >
                                        <span style="width:7px;height:7px;border-radius:50%;display:inline-block;" :style="s.is_active ? 'background:#10B981;' : 'background:#9CA3AF;'"></span>
                                        <span x-text="s.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                    </div>
                                </td>
                                <td style="text-align:right;" @click.stop x-data="{ openMenu: false, mx: 0, my: 0 }">
                                    <div style="display:inline-flex;gap:6px;align-items:center;">
                                        <button class="service-btn-edit" @click="openEditModal(s)" title="Edit Layanan">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                            Edit
                                        </button>
                                        <button 
                                            class="service-btn-action" 
                                            @click="
                                                const r = $el.getBoundingClientRect();
                                                mx = r.right - 170;
                                                my = r.bottom + 4;
                                                openMenu = !openMenu;
                                            " 
                                            title="Opsi Layanan"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                        </button>

                                        <!-- Dropdown Menu -->
                                        <div 
                                            class="svc-dropdown-box" 
                                            x-show="openMenu" 
                                            @click.away="openMenu = false"
                                            :style="`top: ${my}px; left: ${mx}px;`"
                                            style="display:none;"
                                        >
                                            <button class="svc-dropdown-item" @click="openMenu = false; toggleServiceStatus(s)">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>
                                                <span x-text="s.is_active ? 'Nonaktifkan' : 'Aktifkan'"></span>
                                            </button>
                                            <button class="svc-dropdown-item danger" @click="openMenu = false; openDeleteModal(s)">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                                Hapus Layanan
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Tambah / Edit Layanan -->
    <div 
        class="cukon-modal-backdrop"
        x-show="modal.show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        style="display:none;"
        @click.self="closeModal()"
    >
        <div class="cukon-modal-card" @click.stop>
            <div style="padding:20px 24px;border-bottom:1px solid #E5E5E7;display:flex;align-items:center;justify-content:space-between;background:#FFFFFF;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:10px;background:#FDF8ED;color:#B8862E;display:flex;align-items:center;justify-content:center;border:1px solid rgba(184,134,46,0.3);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    </div>
                    <div>
                        <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;margin:0;" x-text="modal.isEdit ? 'Edit Layanan' : 'Tambah Layanan Baru'"></h3>
                        <p style="font-size:12px;color:#6B6E76;margin-top:2px;" x-text="modal.isEdit ? 'Perbarui detail layanan cukur' : 'Tambahkan jenis layanan cukur ke katalog'"></p>
                    </div>
                </div>
                <button type="button" @click="closeModal()" style="background:none;border:none;cursor:pointer;color:#9A9CA3;padding:4px;display:flex;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form @submit.prevent="submitModalForm()" style="padding:24px;">
                <div class="form-group" style="margin-bottom:16px;">
                    <label class="form-label" style="font-size:13px;font-weight:600;color:#1A1A1D;margin-bottom:6px;display:block;">
                        Nama Layanan <span style="color:#EF4444;">*</span>
                    </label>
                    <input 
                        type="text" 
                        class="form-input" 
                        x-model="modal.name" 
                        placeholder="Misal: Cukur Rambut Premium" 
                        required
                        style="width:100%;font-size:14px;padding:10px 14px;border:1px solid #D5D5D8;border-radius:10px;"
                    >
                </div>

                <div class="form-group" style="margin-bottom:16px;">
                    <label class="form-label" style="font-size:13px;font-weight:600;color:#1A1A1D;margin-bottom:6px;display:block;">
                        Kategori Layanan <span style="color:#EF4444;">*</span>
                    </label>
                    <select 
                        class="form-select filter-select" 
                        x-model="modal.category" 
                        required
                        style="width:100%;font-size:14px;padding:10px 14px;border:1px solid #D5D5D8;border-radius:10px;"
                    >
                        <option value="Potong Rambut">Potong Rambut</option>
                        <option value="Cukur Kumis & Jenggot">Cukur Kumis & Jenggot</option>
                        <option value="Penataan Rambut">Penataan Rambut</option>
                        <option value="Lainnya">Lainnya (Perawatan Tambahan)</option>
                    </select>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" style="font-size:13px;font-weight:600;color:#1A1A1D;margin-bottom:6px;display:block;">
                            Harga Layanan (Rp) <span style="color:#EF4444;">*</span>
                        </label>
                        <input 
                            type="number" 
                            class="form-input" 
                            x-model.number="modal.price" 
                            placeholder="Mis: 25000" 
                            min="0" 
                            step="500"
                            required
                            style="width:100%;font-size:14px;padding:10px 14px;border:1px solid #D5D5D8;border-radius:10px;"
                        >
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" style="font-size:13px;font-weight:600;color:#1A1A1D;margin-bottom:6px;display:block;">
                            Estimasi Durasi (Menit) <span style="color:#EF4444;">*</span>
                        </label>
                        <input 
                            type="number" 
                            class="form-input" 
                            x-model.number="modal.estimated_duration_minutes" 
                            placeholder="Mis: 30" 
                            min="1" 
                            max="360"
                            required
                            style="width:100%;font-size:14px;padding:10px 14px;border:1px solid #D5D5D8;border-radius:10px;"
                        >
                    </div>
                </div>

                <!-- Status Aktif Box -->
                <div style="background:#FBF3E3;border:1px solid rgba(184,134,46,0.25);border-radius:10px;padding:12px 14px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;">
                    <div>
                        <div style="font-size:13px;font-weight:600;color:#1A1A1D;">Tampilkan di Aplikasi</div>
                        <div style="font-size:12px;color:#6B6E76;margin-top:2px;">Jika aktif, pelanggan dapat memilih layanan ini</div>
                    </div>
                    <label style="position:relative;display:inline-block;width:44px;height:24px;cursor:pointer;">
                        <input type="checkbox" x-model="modal.is_active" style="opacity:0;width:0;height:0;">
                        <span 
                            :style="modal.is_active ? 'background:#B8862E;' : 'background:#D5D5D8;'" 
                            style="position:absolute;top:0;left:0;right:0;bottom:0;border-radius:24px;transition:0.2s;"
                        >
                            <span 
                                :style="modal.is_active ? 'transform:translateX(20px);' : 'transform:translateX(0);'" 
                                style="position:absolute;content:'';height:18px;width:18px;left:3px;bottom:3px;background:white;border-radius:50%;transition:0.2s;"
                            ></span>
                        </span>
                    </label>
                </div>

                <div style="display:flex;gap:10px;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" @click="closeModal()" :disabled="modal.submitting" style="border-radius:8px;padding:10px 18px;font-size:13px;">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="modal.submitting" style="border-radius:8px;padding:10px 22px;font-size:13px;display:inline-flex;align-items:center;gap:8px;">
                        <span x-show="modal.submitting" class="animate-spin">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                        </span>
                        <span x-text="modal.isEdit ? 'Simpan Perubahan' : 'Tambah Layanan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Konfirmasi Hapus -->
    <div 
        class="cukon-modal-backdrop"
        x-show="deleteModal.show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        style="display:none;"
        @click.self="deleteModal.show = false"
    >
        <div class="cukon-modal-card" style="max-width:440px;" @click.stop>
            <div style="padding:24px;text-align:center;">
                <div style="width:52px;height:52px;border-radius:50%;background:#FEE2E2;color:#EF4444;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;border:1px solid rgba(239,68,68,0.2);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                </div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:17px;font-weight:700;color:#1A1A1D;margin-bottom:8px;">Hapus Layanan Ini?</h3>
                <p style="font-size:13px;color:#6B6E76;line-height:1.5;margin-bottom:16px;">
                    Anda akan menghapus <strong style="color:#1A1A1D;" x-text="deleteModal.service?.name"></strong>. Jika layanan memiliki histori pesanan, layanan akan otomatis dinonaktifkan agar data pembukuan aman.
                </p>
                <div style="display:flex;gap:10px;justify-content:center;">
                    <button type="button" class="btn btn-secondary" @click="deleteModal.show = false" :disabled="deleteModal.submitting" style="border-radius:8px;padding:9px 18px;font-size:13px;">
                        Batal
                    </button>
                    <button type="button" @click="confirmDeleteService()" :disabled="deleteModal.submitting" style="background:#EF4444;color:white;border:none;border-radius:8px;padding:9px 20px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                        <span x-show="deleteModal.submitting" class="animate-spin">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                        </span>
                        Ya, Hapus
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function servicesManager() {
        return {
            services: [],
            loading: false,
            searchQuery: '',
            categoryFilter: '',
            statusFilter: '',
            sortBy: 'name_asc',
            toast: {
                show: false,
                message: '',
                type: 'success',
                timer: null
            },
            modal: {
                show: false,
                isEdit: false,
                id: null,
                name: '',
                category: 'Haircut',
                price: '',
                estimated_duration_minutes: 30,
                is_active: true,
                submitting: false
            },
            deleteModal: {
                show: false,
                service: null,
                submitting: false
            },

            init() {
                this.loadServices();
            },

            showToast(message, type = 'success') {
                if (this.toast.timer) clearTimeout(this.toast.timer);
                this.toast.message = message;
                this.toast.type = type;
                this.toast.show = true;
                this.toast.timer = setTimeout(() => {
                    this.toast.show = false;
                }, 3500);
            },

            getAuthHeaders() {
                const token = localStorage.getItem('admin_token');
                return {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': token ? `Bearer ${token}` : ''
                };
            },

            async loadServices() {
                this.loading = true;
                try {
                    const res = await window.adminFetch('/api/v1/admin/services', {
                        headers: this.getAuthHeaders()
                    });
                    const result = await res.json();
                    if (result.success && Array.isArray(result.data)) {
                        this.services = result.data;
                    }
                } catch (e) {
                    console.error('Failed to load services:', e);
                    this.showToast('Gagal memuat daftar layanan.', 'error');
                } finally {
                    this.loading = false;
                }
            },

            get activeServicesCount() {
                return this.services.filter(s => !!s.is_active).length;
            },

            get categoriesCount() {
                const set = new Set(this.services.map(s => s.category));
                return set.size;
            },

            get averageDuration() {
                if (this.services.length === 0) return 0;
                const total = this.services.reduce((acc, s) => acc + (parseInt(s.estimated_duration_minutes) || 0), 0);
                return Math.round(total / this.services.length);
            },

            get filteredServices() {
                let list = [...this.services];

                // Search query
                if (this.searchQuery.trim() !== '') {
                    const q = this.searchQuery.toLowerCase();
                    list = list.filter(s => s.name.toLowerCase().includes(q) || s.category.toLowerCase().includes(q));
                }

                // Category filter
                if (this.categoryFilter !== '') {
                    list = list.filter(s => this.formatCategoryLabel(s.category) === this.categoryFilter || s.category === this.categoryFilter);
                }

                // Status filter
                if (this.statusFilter === 'active') {
                    list = list.filter(s => !!s.is_active);
                } else if (this.statusFilter === 'inactive') {
                    list = list.filter(s => !s.is_active);
                }

                // Sorting
                if (this.sortBy === 'name_asc') {
                    list.sort((a, b) => a.name.localeCompare(b.name));
                } else if (this.sortBy === 'price_asc') {
                    list.sort((a, b) => a.price - b.price);
                } else if (this.sortBy === 'price_desc') {
                    list.sort((a, b) => b.price - a.price);
                } else if (this.sortBy === 'duration_asc') {
                    list.sort((a, b) => a.estimated_duration_minutes - b.estimated_duration_minutes);
                } else if (this.sortBy === 'orders_desc') {
                    list.sort((a, b) => (b.orders_count || 0) - (a.orders_count || 0));
                }

                return list;
            },

            formatCategoryLabel(category) {
                const cat = (category || '').toLowerCase();
                if (cat.includes('haircut') || cat.includes('potong')) return 'Potong Rambut';
                if (cat.includes('shav') || cat.includes('jenggot') || cat.includes('kumis')) return 'Cukur Kumis & Jenggot';
                if (cat.includes('styl') || cat.includes('penataan') || cat.includes('pomade')) return 'Penataan Rambut';
                return category || 'Lainnya';
            },

            isCategory(category, type) {
                const cat = (category || '').toLowerCase();
                if (type === 'haircut') return cat.includes('haircut') || cat.includes('potong');
                if (type === 'shaving') return cat.includes('shav') || cat.includes('jenggot') || cat.includes('kumis');
                if (type === 'styling') return cat.includes('styl') || cat.includes('penataan') || cat.includes('pomade');
                return false;
            },

            getCategoryAvatarStyle(category) {
                if (this.isCategory(category, 'haircut')) {
                    return 'background:linear-gradient(135deg, #FEFBF4 0%, #FDF4DF 100%);color:#B8862E;border:1px solid #ECCB87;';
                }
                if (this.isCategory(category, 'shaving')) {
                    return 'background:linear-gradient(135deg, #F4F8FF 0%, #E6F1FE 100%);color:#2563EB;border:1px solid #BFDBFE;';
                }
                if (this.isCategory(category, 'styling')) {
                    return 'background:linear-gradient(135deg, #FAF7FF 0%, #F2E8FE 100%);color:#7C3AED;border:1px solid #E9D5FF;';
                }
                return 'background:linear-gradient(135deg, #F8FAFC 0%, #EEF2F6 100%);color:#475569;border:1px solid #CBD5E1;';
            },

            getCategoryPillClass(category) {
                if (this.isCategory(category, 'haircut')) return 'category-pill-haircut';
                if (this.isCategory(category, 'shaving')) return 'category-pill-shaving';
                if (this.isCategory(category, 'styling')) return 'category-pill-styling';
                return 'category-pill-lainnya';
            },

            getServiceSubtitle(s) {
                const nameLower = (s.name || '').toLowerCase();
                if (nameLower.includes('cuci') || nameLower.includes('wash')) {
                    return 'Paket cuci & potong rambut bersih';
                } else if (nameLower.includes('anak')) {
                    return 'Khusus balita & anak-anak rapi';
                } else if (nameLower.includes('jenggot') || nameLower.includes('kumis')) {
                    return 'Perapian kumis, jenggot & jambang';
                } else if (nameLower.includes('reguler') || nameLower.includes('biasa')) {
                    return 'Potongan rambut standar presisi';
                } else if (nameLower.includes('pomade') || nameLower.includes('styling')) {
                    return 'Penataan gaya rambut & pomade';
                }
                return `Layanan ${s.category} • ~${s.estimated_duration_minutes} mnt`;
            },

            formatMoney(amount) {
                return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
            },

            openCreateModal() {
                this.modal.isEdit = false;
                this.modal.id = null;
                this.modal.name = '';
                this.modal.category = 'Potong Rambut';
                this.modal.price = '';
                this.modal.estimated_duration_minutes = 30;
                this.modal.is_active = true;
                this.modal.submitting = false;
                this.modal.show = true;
            },

            openEditModal(service) {
                this.modal.isEdit = true;
                this.modal.id = service.id;
                this.modal.name = service.name;
                this.modal.category = this.formatCategoryLabel(service.category);
                this.modal.price = service.price;
                this.modal.estimated_duration_minutes = service.estimated_duration_minutes;
                this.modal.is_active = !!service.is_active;
                this.modal.submitting = false;
                this.modal.show = true;
            },

            closeModal() {
                this.modal.show = false;
            },

            async submitModalForm() {
                this.modal.submitting = true;
                try {
                    const payload = {
                        name: this.modal.name,
                        category: this.modal.category,
                        price: parseFloat(this.modal.price),
                        estimated_duration_minutes: parseInt(this.modal.estimated_duration_minutes),
                        is_active: !!this.modal.is_active
                    };

                    let url = '/api/v1/admin/services';
                    let method = 'POST';

                    if (this.modal.isEdit) {
                        url = `/api/v1/admin/services/${this.modal.id}`;
                        method = 'PUT';
                    }

                    const res = await window.adminFetch(url, {
                        method: method,
                        headers: this.getAuthHeaders(),
                        body: JSON.stringify(payload)
                    });

                    const result = await res.json();
                    if (res.ok && result.success) {
                        this.showToast(result.message || 'Layanan berhasil disimpan.', 'success');
                        this.closeModal();
                        await this.loadServices();
                    } else {
                        this.showToast(result.message || 'Terjadi kesalahan saat menyimpan layanan.', 'error');
                    }
                } catch (e) {
                    console.error('Error saving service:', e);
                    this.showToast('Gagal menghubungi server.', 'error');
                } finally {
                    this.modal.submitting = false;
                }
            },

            async toggleServiceStatus(service) {
                try {
                    const newStatus = !service.is_active;
                    const res = await window.adminFetch(`/api/v1/admin/services/${service.id}`, {
                        method: 'PUT',
                        headers: this.getAuthHeaders(),
                        body: JSON.stringify({
                            is_active: newStatus
                        })
                    });

                    const result = await res.json();
                    if (res.ok && result.success) {
                        service.is_active = newStatus;
                        this.showToast(`Layanan "${service.name}" kini ${newStatus ? 'Aktif' : 'Nonaktif'}.`, 'success');
                    } else {
                        this.showToast(result.message || 'Gagal mengubah status layanan.', 'error');
                    }
                } catch (e) {
                    console.error('Toggle status error:', e);
                    this.showToast('Gagal mengubah status layanan.', 'error');
                }
            },

            openDeleteModal(service) {
                this.deleteModal.service = service;
                this.deleteModal.submitting = false;
                this.deleteModal.show = true;
            },

            async confirmDeleteService() {
                if (!this.deleteModal.service) return;
                this.deleteModal.submitting = true;
                try {
                    const res = await window.adminFetch(`/api/v1/admin/services/${this.deleteModal.service.id}`, {
                        method: 'DELETE',
                        headers: this.getAuthHeaders()
                    });

                    const result = await res.json();
                    if (res.ok && result.success) {
                        this.showToast(result.message || 'Layanan berhasil dihapus.', 'success');
                        this.deleteModal.show = false;
                        await this.loadServices();
                    } else {
                        this.showToast(result.message || 'Gagal menghapus layanan.', 'error');
                    }
                } catch (e) {
                    console.error('Error deleting service:', e);
                    this.showToast('Gagal menghapus layanan.', 'error');
                } finally {
                    this.deleteModal.submitting = false;
                }
            }
        };
    }
</script>
@endsection
