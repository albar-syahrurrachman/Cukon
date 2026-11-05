@extends('admin.layout')

@section('title', 'Produk — CUKON Admin')
@section('page-title', 'Manajemen Produk')

@section('content')
<style>
    /* Styling & Animations for Products Page */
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
    .product-btn-edit {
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
    .product-btn-edit:hover {
        background: #FBF3E3;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(184, 134, 46, 0.15);
    }
    .product-btn-action {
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
    .product-btn-action:hover {
        background: #F8F9FA;
        border-color: #B8862E;
        color: #B8862E;
        transform: translateY(-1px);
    }
    .prod-dropdown-box {
        position: fixed;
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        z-index: 1060;
        min-width: 170px;
        padding: 6px;
    }
    .prod-dropdown-item {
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
    .prod-dropdown-item:hover {
        background: #F8F9FA;
    }
    .prod-dropdown-item.danger {
        color: #EF4444;
    }
    .prod-dropdown-item.danger:hover {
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
    .stock-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
    }
    .stock-badge-safe {
        background: #E8F8F0;
        color: #10B981;
        border: 1px solid rgba(16, 185, 129, 0.25);
    }
    .stock-badge-warning {
        background: #FFFBEB;
        color: #D97706;
        border: 1px solid rgba(217, 119, 6, 0.25);
    }
    .stock-badge-danger {
        background: #FEE2E2;
        color: #EF4444;
        border: 1px solid rgba(239, 68, 68, 0.25);
    }
    @keyframes modalPop {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
</style>

<div x-data="productManager()" x-init="init()">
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
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
            </div>
            <div>
                <div class="val" x-text="products.length">0</div>
                <div class="lbl">Total Produk</div>
            </div>
        </div>
        <div class="stat-card-mini">
            <div class="icon-box" style="background:#E8F8F0;color:#10B981;border-color:rgba(16,185,129,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <div>
                <div class="val" style="color:#10B981;" x-text="activeProductsCount">0</div>
                <div class="lbl">Produk Aktif</div>
            </div>
        </div>
        <div class="stat-card-mini">
            <div class="icon-box" style="background:#EFF6FF;color:#2563EB;border-color:rgba(37,99,235,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
            </div>
            <div>
                <div class="val" style="color:#2563EB;" x-text="totalStockUnits + ' unit'">0 unit</div>
                <div class="lbl">Total Stok Barang</div>
            </div>
        </div>
        <div class="stat-card-mini">
            <div class="icon-box" style="background:#FAF5FF;color:#7C3AED;border-color:rgba(124,58,237,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
            <div>
                <div class="val" style="color:#7C3AED;" x-text="formatMoney(totalInventoryValue)">Rp 0</div>
                <div class="lbl">Nilai Aset Stok</div>
            </div>
        </div>
    </div>

    <!-- Filter & Action Bar -->
    <div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center;justify-content:space-between;">
        <div style="display:flex;gap:12px;flex-wrap:wrap;flex:1;">
            <div style="position:relative;min-width:260px;flex:1;max-width:360px;">
                <input type="text" class="form-input" x-model="searchQuery" placeholder="Cari nama produk..." style="padding-left:36px;">
                <svg style="position:absolute;left:12px;top:12px;color:#9A9CA3;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <select class="form-select filter-select" x-model="stockFilter" style="width:auto;min-width:160px;">
                <option value="">Semua Stok</option>
                <option value="available">Tersedia (> 0)</option>
                <option value="low">Menipis (≤ 10)</option>
                <option value="out">Habis (0)</option>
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
                <option value="stock_desc">Stok Terbanyak</option>
                <option value="orders_desc">Paling Sering Terjual</option>
            </select>
        </div>

        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <button class="btn btn-primary" @click="showAddModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Produk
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
                            <th>Produk</th>
                            <th>Harga Satuan</th>
                            <th>Stok Barang</th>
                            <th>Total Terjual</th>
                            <th>Status Listing</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-if="loading">
                            <tr>
                                <td colspan="6" style="text-align:center;padding:40px;color:#9A9CA3;">
                                    <div style="display:inline-flex;align-items:center;gap:8px;font-weight:600;">
                                        <svg class="animate-spin" style="animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                                        <span>Memuat data produk...</span>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <template x-if="!loading && filteredProducts.length === 0">
                            <tr>
                                <td colspan="6" style="text-align:center;color:#9A9CA3;padding:48px 24px;">
                                    <div class="empty-state">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:12px;"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                        <h4 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;margin-bottom:4px;">Tidak Ada Produk Ditemukan</h4>
                                        <p style="font-size:13px;color:#6B6E76;margin-bottom:16px;">Sesuaikan kata kunci pencarian atau tambahkan produk baru.</p>
                                        <button class="btn btn-primary" @click="showAddModal()" style="font-size:13px;padding:8px 16px;">
                                            + Tambah Produk Baru
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <template x-for="p in filteredProducts" :key="p.id">
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:14px;">
                                        <div 
                                            style="width:42px;height:42px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 1px 3px rgba(0,0,0,0.03);"
                                            :style="getProductAvatarStyle(p.name)"
                                        >
                                            <template x-if="p.photo_url">
                                                <img :src="p.photo_url" :alt="p.name" style="width:100%;height:100%;object-fit:cover;border-radius:12px;">
                                            </template>
                                            <template x-if="!p.photo_url">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                                            </template>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;color:#1A1A1D;font-size:14px;" x-text="p.name"></div>
                                            <div style="font-size:12px;color:#6B6E76;margin-top:3px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                <span x-text="getProductSubtitle(p.name)"></span>
                                                <template x-if="(p.orders_count || 0) > 0">
                                                    <span style="font-size:10.5px;font-weight:700;color:#B8862E;background:#FDF8ED;padding:1px 6px;border-radius:4px;border:1px solid rgba(184,134,46,0.25);">
                                                        Laris
                                                    </span>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-family:'Plus Jakarta Sans',sans-serif;font-weight:700;color:#1A1A1D;font-size:14px;" x-text="formatMoney(p.price)"></span>
                                </td>
                                <td>
                                    <div 
                                        class="stock-badge"
                                        :class="p.stock > 10 ? 'stock-badge-safe' : (p.stock > 0 ? 'stock-badge-warning' : 'stock-badge-danger')"
                                    >
                                        <span style="width:7px;height:7px;border-radius:50%;display:inline-block;" :style="p.stock > 10 ? 'background:#10B981;' : (p.stock > 0 ? 'background:#D97706;' : 'background:#EF4444;')"></span>
                                        <span x-text="p.stock + ' unit (' + (p.stock > 10 ? 'Aman' : (p.stock > 0 ? 'Menipis' : 'Habis')) + ')'"></span>
                                    </div>
                                </td>
                                <td>
                                    <span style="font-weight:600;color:#1A1A1D;background:#F0F0F2;padding:4px 10px;border-radius:8px;font-size:12px;" x-text="(p.orders_count || 0) + ' kali'"></span>
                                </td>
                                <td>
                                    <div 
                                        class="status-toggle-pill"
                                        :class="p.is_active ? 'active' : 'inactive'"
                                        @click="toggleProductStatus(p)"
                                        :title="p.is_active ? 'Klik untuk menyembunyikan produk' : 'Klik untuk menampilkan produk di aplikasi'"
                                    >
                                        <span style="width:7px;height:7px;border-radius:50%;display:inline-block;" :style="p.is_active ? 'background:#10B981;' : 'background:#9CA3AF;'"></span>
                                        <span x-text="p.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                    </div>
                                </td>
                                <td style="text-align:right;" @click.stop x-data="{ openMenu: false, mx: 0, my: 0 }">
                                    <div style="display:inline-flex;gap:6px;align-items:center;">
                                        <button class="product-btn-edit" @click="editProduct(p)" title="Edit Produk">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                            Edit
                                        </button>
                                        <button 
                                            class="product-btn-action" 
                                            @click="
                                                const r = $el.getBoundingClientRect();
                                                mx = r.right - 170;
                                                my = r.bottom + 4;
                                                openMenu = !openMenu;
                                            " 
                                            title="Opsi Produk"
                                        >
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                        </button>

                                        <!-- Dropdown Menu -->
                                        <div 
                                            class="prod-dropdown-box" 
                                            x-show="openMenu" 
                                            @click.away="openMenu = false"
                                            :style="`top: ${my}px; left: ${mx}px;`"
                                            style="display:none;"
                                        >
                                            <button class="prod-dropdown-item" @click="openMenu = false; detailProduct(p)">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                                Lihat Detail
                                            </button>
                                            <button class="prod-dropdown-item" @click="openMenu = false; toggleProductStatus(p)">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>
                                                <span x-text="p.is_active ? 'Nonaktifkan' : 'Aktifkan'"></span>
                                            </button>
                                            <button class="prod-dropdown-item danger" @click="openMenu = false; openDeleteModal(p)">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                                Hapus Produk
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

    <!-- Modal Tambah / Edit Produk -->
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
        @click.self="modal.show = false"
    >
        <div class="cukon-modal-card" @click.stop>
            <div style="padding:20px 24px;border-bottom:1px solid #E5E5E7;display:flex;align-items:center;justify-content:space-between;background:#FFFFFF;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:10px;background:#FDF8ED;color:#B8862E;display:flex;align-items:center;justify-content:center;border:1px solid rgba(184,134,46,0.3);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    </div>
                    <div>
                        <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;margin:0;" x-text="modal.title"></h3>
                        <p style="font-size:12px;color:#6B6E76;margin-top:2px;">Kelola informasi produk grooming barbershop</p>
                    </div>
                </div>
                <button type="button" @click="modal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;padding:4px;display:flex;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form @submit.prevent="saveProduct" style="padding:24px;">
                <div class="form-group" style="margin-bottom:16px;">
                    <label class="form-label" style="font-size:13px;font-weight:600;color:#1A1A1D;margin-bottom:6px;display:block;">
                        Nama Produk <span style="color:#EF4444;">*</span>
                    </label>
                    <input 
                        type="text" 
                        class="form-input" 
                        x-model="form.name" 
                        placeholder="Misal: Pomade Matte Clay 100gr" 
                        required
                        style="width:100%;font-size:14px;padding:10px 14px;border:1px solid #D5D5D8;border-radius:10px;"
                    >
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" style="font-size:13px;font-weight:600;color:#1A1A1D;margin-bottom:6px;display:block;">
                            Harga Satuan (Rp) <span style="color:#EF4444;">*</span>
                        </label>
                        <input 
                            type="number" 
                            class="form-input" 
                            x-model.number="form.price" 
                            placeholder="Mis: 50000" 
                            min="0" 
                            step="500"
                            required
                            style="width:100%;font-size:14px;padding:10px 14px;border:1px solid #D5D5D8;border-radius:10px;"
                        >
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label class="form-label" style="font-size:13px;font-weight:600;color:#1A1A1D;margin-bottom:6px;display:block;">
                            Stok Unit <span style="color:#EF4444;">*</span>
                        </label>
                        <input 
                            type="number" 
                            class="form-input" 
                            x-model.number="form.stock" 
                            placeholder="Mis: 20" 
                            min="0" 
                            required
                            style="width:100%;font-size:14px;padding:10px 14px;border:1px solid #D5D5D8;border-radius:10px;"
                        >
                    </div>
                </div>

                <!-- Status Aktif Box -->
                <div style="background:#FBF3E3;border:1px solid rgba(184,134,46,0.25);border-radius:10px;padding:12px 14px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;">
                    <div>
                        <div style="font-size:13px;font-weight:600;color:#1A1A1D;">Tampilkan di Katalog Aplikasi</div>
                        <div style="font-size:12px;color:#6B6E76;margin-top:2px;">Jika aktif, pelanggan dapat melihat dan memesan produk ini</div>
                    </div>
                    <label style="position:relative;display:inline-block;width:44px;height:24px;cursor:pointer;">
                        <input type="checkbox" x-model="form.is_active" style="opacity:0;width:0;height:0;">
                        <span 
                            :style="form.is_active ? 'background:#B8862E;' : 'background:#D5D5D8;'" 
                            style="position:absolute;top:0;left:0;right:0;bottom:0;border-radius:24px;transition:0.2s;"
                        >
                            <span 
                                :style="form.is_active ? 'transform:translateX(20px);' : 'transform:translateX(0);'" 
                                style="position:absolute;content:'';height:18px;width:18px;left:3px;bottom:3px;background:white;border-radius:50%;transition:0.2s;"
                            ></span>
                        </span>
                    </label>
                </div>

                <div style="display:flex;gap:10px;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" @click="modal.show = false" :disabled="submitting" style="border-radius:8px;padding:10px 18px;font-size:13px;">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="submitting" style="border-radius:8px;padding:10px 22px;font-size:13px;display:inline-flex;align-items:center;gap:8px;">
                        <span x-show="submitting" class="animate-spin">
                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"/><path d="M12 2a10 10 0 0 1 10 10"/></svg>
                        </span>
                        <span x-text="form.id ? 'Simpan Perubahan' : 'Tambah Produk'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Detail Modal -->
    <div 
        class="cukon-modal-backdrop"
        x-show="detailModal.show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        style="display:none;"
        @click.self="detailModal.show = false"
    >
        <div class="cukon-modal-card" style="max-width:480px;" @click.stop>
            <div style="padding:20px 24px;border-bottom:1px solid #E5E5E7;display:flex;align-items:center;justify-content:space-between;background:#FFFFFF;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:10px;background:#EFF6FF;color:#2563EB;display:flex;align-items:center;justify-content:center;border:1px solid rgba(37,99,235,0.25);">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </div>
                    <div>
                        <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;margin:0;">Detail Informasi Produk</h3>
                        <p style="font-size:12px;color:#6B6E76;margin-top:2px;">Ringkasan inventaris & status listing</p>
                    </div>
                </div>
                <button type="button" @click="detailModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;padding:4px;display:flex;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <div style="padding:24px;">
                <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;padding:16px;background:#F8F9FA;border-radius:12px;border:1px solid #E5E5E7;">
                    <div 
                        style="width:54px;height:54px;border-radius:14px;display:flex;align-items:center;justify-content:center;flex-shrink:0;"
                        :style="getProductAvatarStyle(detailData.name)"
                    >
                        <template x-if="detailData.photo_url">
                            <img :src="detailData.photo_url" :alt="detailData.name" style="width:100%;height:100%;object-fit:cover;border-radius:14px;">
                        </template>
                        <template x-if="!detailData.photo_url">
                            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                        </template>
                    </div>
                    <div>
                        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;" x-text="detailData.name"></div>
                        <div style="font-size:12px;color:#6B6E76;margin-top:3px;" x-text="getProductSubtitle(detailData.name)"></div>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">
                    <div style="background:#FFFFFF;border:1px solid #E5E5E7;border-radius:10px;padding:12px 14px;">
                        <div style="font-size:11px;font-weight:600;color:#6B6E76;text-transform:uppercase;letter-spacing:0.5px;">Harga Satuan</div>
                        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#B8862E;margin-top:4px;" x-text="formatMoney(detailData.price)"></div>
                    </div>
                    <div style="background:#FFFFFF;border:1px solid #E5E5E7;border-radius:10px;padding:12px 14px;">
                        <div style="font-size:11px;font-weight:600;color:#6B6E76;text-transform:uppercase;letter-spacing:0.5px;">Sisa Stok</div>
                        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;margin-top:4px;" :style="detailData.stock > 0 ? 'color:#10B981;' : 'color:#EF4444;'" x-text="detailData.stock + ' unit'"></div>
                    </div>
                    <div style="background:#FFFFFF;border:1px solid #E5E5E7;border-radius:10px;padding:12px 14px;">
                        <div style="font-size:11px;font-weight:600;color:#6B6E76;text-transform:uppercase;letter-spacing:0.5px;">Nilai Stok Aset</div>
                        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#7C3AED;margin-top:4px;" x-text="formatMoney((detailData.price || 0) * (detailData.stock || 0))"></div>
                    </div>
                    <div style="background:#FFFFFF;border:1px solid #E5E5E7;border-radius:10px;padding:12px 14px;">
                        <div style="font-size:11px;font-weight:600;color:#6B6E76;text-transform:uppercase;letter-spacing:0.5px;">Total Terjual</div>
                        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;margin-top:4px;" x-text="(detailData.orders_count || 0) + ' kali'"></div>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;">
                    <button type="button" class="btn btn-secondary" @click="detailModal.show = false" style="border-radius:8px;padding:10px 20px;font-size:13px;">
                        Tutup
                    </button>
                </div>
            </div>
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
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:17px;font-weight:700;color:#1A1A1D;margin-bottom:8px;">Hapus Produk Ini?</h3>
                <p style="font-size:13px;color:#6B6E76;line-height:1.5;margin-bottom:16px;">
                    Anda akan menghapus <strong style="color:#1A1A1D;" x-text="deleteModal.product?.name"></strong>. Jika produk memiliki riwayat transaksi, sistem akan otomatis menonaktifkannya agar data pembukuan kas aman.
                </p>
                <div style="display:flex;gap:10px;justify-content:center;">
                    <button type="button" class="btn btn-secondary" @click="deleteModal.show = false" :disabled="deleteModal.submitting" style="border-radius:8px;padding:9px 18px;font-size:13px;">
                        Batal
                    </button>
                    <button type="button" @click="confirmDeleteProduct()" :disabled="deleteModal.submitting" style="background:#EF4444;color:white;border:none;border-radius:8px;padding:9px 20px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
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
    function productManager() {
        return {
            products: [],
            loading: false,
            searchQuery: '',
            stockFilter: '',
            statusFilter: '',
            sortBy: 'name_asc',
            submitting: false,
            toast: {
                show: false,
                message: '',
                type: 'success',
                timer: null
            },
            modal: { 
                show: false, 
                title: 'Tambah Produk Baru' 
            },
            detailModal: { 
                show: false 
            },
            deleteModal: {
                show: false,
                product: null,
                submitting: false
            },
            detailData: {},
            form: { 
                id: null, 
                name: '', 
                price: '', 
                stock: '', 
                is_active: true 
            },

            init() {
                this.fetchProducts();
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

            async fetchProducts() {
                this.loading = true;
                try {
                    const res = await window.adminFetch('/api/v1/admin/products', {
                        headers: this.getAuthHeaders()
                    });
                    const data = await res.json();
                    if (data.success && Array.isArray(data.data)) {
                        this.products = data.data;
                    }
                } catch (e) {
                    console.error('Fetch products error:', e);
                    this.showToast('Gagal memuat daftar produk.', 'error');
                } finally {
                    this.loading = false;
                }
            },

            get activeProductsCount() {
                return this.products.filter(p => !!p.is_active).length;
            },

            get totalStockUnits() {
                return this.products.reduce((acc, p) => acc + (parseInt(p.stock) || 0), 0);
            },

            get totalInventoryValue() {
                return this.products.reduce((acc, p) => acc + ((parseFloat(p.price) || 0) * (parseInt(p.stock) || 0)), 0);
            },

            get filteredProducts() {
                let list = [...this.products];

                // Search query
                if (this.searchQuery.trim() !== '') {
                    const q = this.searchQuery.toLowerCase();
                    list = list.filter(p => p.name.toLowerCase().includes(q));
                }

                // Stock filter
                if (this.stockFilter === 'available') {
                    list = list.filter(p => p.stock > 0);
                } else if (this.stockFilter === 'low') {
                    list = list.filter(p => p.stock > 0 && p.stock <= 10);
                } else if (this.stockFilter === 'out') {
                    list = list.filter(p => p.stock === 0);
                }

                // Status filter
                if (this.statusFilter === 'active') {
                    list = list.filter(p => !!p.is_active);
                } else if (this.statusFilter === 'inactive') {
                    list = list.filter(p => !p.is_active);
                }

                // Sorting
                if (this.sortBy === 'name_asc') {
                    list.sort((a, b) => a.name.localeCompare(b.name));
                } else if (this.sortBy === 'price_asc') {
                    list.sort((a, b) => a.price - b.price);
                } else if (this.sortBy === 'price_desc') {
                    list.sort((a, b) => b.price - a.price);
                } else if (this.sortBy === 'stock_desc') {
                    list.sort((a, b) => b.stock - a.stock);
                } else if (this.sortBy === 'orders_desc') {
                    list.sort((a, b) => (b.orders_count || 0) - (a.orders_count || 0));
                }

                return list;
            },

            getProductAvatarStyle(name) {
                const lower = (name || '').toLowerCase();
                if (lower.includes('pomade') || lower.includes('clay') || lower.includes('wax')) {
                    return 'background:linear-gradient(135deg, #FEFBF4 0%, #FDF4DF 100%);color:#B8862E;border:1px solid #ECCB87;';
                } else if (lower.includes('tonic') || lower.includes('oil') || lower.includes('minyak') || lower.includes('serum')) {
                    return 'background:linear-gradient(135deg, #F4F8FF 0%, #E6F1FE 100%);color:#2563EB;border:1px solid #BFDBFE;';
                }
                return 'background:linear-gradient(135deg, #FAF7FF 0%, #F2E8FE 100%);color:#7C3AED;border:1px solid #E9D5FF;';
            },

            getProductSubtitle(name) {
                const lower = (name || '').toLowerCase();
                if (lower.includes('tonic') || lower.includes('minyak')) {
                    return 'Nutrisi & perawatan kesegaran rambut';
                } else if (lower.includes('pomade') || lower.includes('clay') || lower.includes('wax')) {
                    return 'Styling rambut & daya tahan maksimal';
                } else if (lower.includes('shampoo') || lower.includes('sabun')) {
                    return 'Pembersih higienis & kulit kepala';
                }
                return 'Produk grooming barbershop • Tersedia di App';
            },

            showAddModal() {
                this.modal.title = 'Tambah Produk Baru';
                this.form = { id: null, name: '', price: '', stock: '', is_active: true };
                this.modal.show = true;
            },

            editProduct(p) {
                this.modal.title = 'Edit Produk';
                this.form = { id: p.id, name: p.name, price: p.price, stock: p.stock, is_active: !!p.is_active };
                this.modal.show = true;
            },

            detailProduct(p) {
                this.detailData = p;
                this.detailModal.show = true;
            },

            openDeleteModal(product) {
                this.deleteModal.product = product;
                this.deleteModal.submitting = false;
                this.deleteModal.show = true;
            },

            async confirmDeleteProduct() {
                if (!this.deleteModal.product) return;
                this.deleteModal.submitting = true;
                try {
                    const res = await window.adminFetch(`/api/v1/admin/products/${this.deleteModal.product.id}`, {
                        method: 'DELETE',
                        headers: this.getAuthHeaders()
                    });

                    const result = await res.json();
                    if (res.ok && result.success) {
                        this.showToast(result.message || 'Produk berhasil dihapus.', 'success');
                        this.deleteModal.show = false;
                        await this.fetchProducts();
                    } else {
                        this.showToast(result.message || 'Gagal menghapus produk.', 'error');
                    }
                } catch (e) {
                    console.error('Error deleting product:', e);
                    this.showToast('Gagal menghapus produk.', 'error');
                } finally {
                    this.deleteModal.submitting = false;
                }
            },

            async toggleProductStatus(product) {
                try {
                    const newStatus = !product.is_active;
                    const res = await window.adminFetch(`/api/v1/admin/products/${product.id}`, {
                        method: 'PUT',
                        headers: this.getAuthHeaders(),
                        body: JSON.stringify({
                            is_active: newStatus
                        })
                    });

                    const result = await res.json();
                    if (res.ok && result.success) {
                        product.is_active = newStatus;
                        this.showToast(`Produk "${product.name}" kini ${newStatus ? 'Aktif' : 'Nonaktif'}.`, 'success');
                    } else {
                        this.showToast(result.message || 'Gagal mengubah status produk.', 'error');
                    }
                } catch (e) {
                    console.error('Toggle product status error:', e);
                    this.showToast('Gagal mengubah status produk.', 'error');
                }
            },

            async saveProduct() {
                if (this.form.stock < 0) {
                    this.showToast('Stok barang tidak boleh negatif!', 'error');
                    return;
                }
                this.submitting = true;
                const isEdit = !!this.form.id;
                const url = isEdit ? `/api/v1/admin/products/${this.form.id}` : '/api/v1/admin/products';
                const method = isEdit ? 'PUT' : 'POST';

                try {
                    const res = await window.adminFetch(url, {
                        method: method,
                        headers: this.getAuthHeaders(),
                        body: JSON.stringify({
                            name: this.form.name,
                            price: parseFloat(this.form.price),
                            stock: parseInt(this.form.stock),
                            is_active: !!this.form.is_active
                        })
                    });

                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.modal.show = false;
                        this.showToast(data.message || (isEdit ? 'Produk berhasil diperbarui.' : 'Produk baru berhasil ditambahkan.'), 'success');
                        await this.fetchProducts();
                    } else {
                        this.showToast(data.message || 'Terjadi kesalahan saat menyimpan produk.', 'error');
                    }
                } catch (e) {
                    console.error('Save product error:', e);
                    this.showToast('Gagal menghubungi server.', 'error');
                } finally {
                    this.submitting = false;
                }
            },

            formatMoney(amount) {
                return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
            }
        };
    }
</script>
@endsection
