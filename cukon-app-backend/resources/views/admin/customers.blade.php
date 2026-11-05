@extends('admin.layout')

@section('title', 'Pelanggan — CUKON Admin')
@section('page-title', 'Manajemen Pelanggan')

@section('content')
<style>
    /* Custom Animations & Styles for Customers Page */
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
    .customer-detail-btn {
        padding: 7px 11px;
        border: 1px solid rgba(184, 134, 46, 0.3);
        border-radius: 8px;
        background: #FDF8ED;
        color: #B8862E;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    }
    .customer-detail-btn:hover {
        background: #FBF3E3;
        transform: translateY(-1px);
        box-shadow: 0 3px 8px rgba(184, 134, 46, 0.12);
    }
    .customer-action-toggle {
        padding: 8px 10px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
    }
    .customer-action-toggle:hover {
        background: #F8F9FA;
        transform: translateY(-1px);
    }
    .customer-action-menu button {
        width: 100%;
        border: 0;
        border-radius: 8px;
        background: transparent;
        text-align: left;
        padding: 9px 12px;
        font-size: 13px;
        font-weight: 500;
        color: #1A1A1D;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .customer-action-menu button:hover {
        background: #F8F9FA;
    }
    .customer-action-menu button.action-danger {
        color: #D64545;
    }
    .customer-action-menu button.action-danger:hover {
        background: #FFF1F1;
    }
    .customer-action-menu button.action-divider {
        border-top: 1px solid #F0F0F2;
        border-radius: 0 0 8px 8px;
        margin-top: 4px;
        padding-top: 12px;
    }
    @keyframes modalPop {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
    @media (max-width: 600px) {
        .toast-banner { top: 16px; right: 16px; left: 16px; max-width: none; }
    }
    .badge-loyalty {
        background: linear-gradient(135deg, #FBF3E3 0%, #F5E6CA 100%);
        color: #B8862E;
        border: 1px solid rgba(184, 134, 46, 0.3);
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 12px;
        border-radius: 20px;
        box-shadow: 0 2px 6px rgba(184, 134, 46, 0.08);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .badge-loyalty:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 10px rgba(184, 134, 46, 0.15);
    }
    .badge-loyalty svg {
        color: #E0BB6E;
        flex-shrink: 0;
    }
    .table-hover tbody tr {
        transition: background-color 0.15s ease;
    }
    .table-hover tbody tr:hover {
        background-color: #FBF3E3 !important;
    }
    .modal-backdrop-anim {
        transition: opacity 0.25s ease-out;
    }
    .modal-content-anim {
        transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.25s ease-out;
    }
    .preset-btn {
        background: #F0F0F2;
        border: 1px solid #E5E5E7;
        color: #1A1A1D;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .preset-btn:hover {
        background: #FBF3E3;
        border-color: #B8862E;
        color: #B8862E;
        transform: translateY(-1px);
    }
    .preset-btn.active {
        background: #B8862E;
        border-color: #B8862E;
        color: #FFFFFF;
    }
    .tab-btn {
        padding: 10px 18px;
        font-family: 'Manrope', sans-serif;
        font-size: 14px;
        font-weight: 600;
        color: #9A9CA3;
        background: none;
        border: none;
        border-bottom: 2px solid transparent;
        cursor: pointer;
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    .tab-btn:hover {
        color: #1A1A1D;
    }
    .tab-btn.active {
        color: #B8862E;
        border-bottom-color: #B8862E;
    }
    .stat-card-mini {
        background: #FBF3E3;
        border: 1px solid rgba(184, 134, 46, 0.2);
        border-radius: 12px;
        padding: 16px;
        text-align: center;
    }
    .stat-card-mini .val {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 22px;
        font-weight: 700;
        color: #B8862E;
    }
    .stat-card-mini .lbl {
        font-size: 12px;
        font-weight: 600;
        color: #6B6E76;
        margin-top: 4px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .action-btn-anim {
        transition: transform 0.15s ease, background-color 0.15s ease;
    }
    .action-btn-anim:hover {
        transform: scale(1.08);
    }
    .modal-tabs {
        display: flex;
        border-bottom: 1px solid #E5E5E7;
        background: #F7F7F8;
        padding: 0 24px;
        overflow-x: auto;
        flex-wrap: nowrap;
        -webkit-overflow-scrolling: touch;
    }
    .stat-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 480px) {
        .stat-grid-3 {
            grid-template-columns: repeat(auto-fit, minmax(90px, 1fr));
            gap: 10px;
        }
    }
</style>

<div x-data="customersManager()" x-init="init()">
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

    <!-- Top Filter Bar -->
    <div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap;align-items:center;justify-content:space-between;">
        <div style="display:flex;gap:12px;flex-wrap:wrap;flex:1;">
            <div style="position:relative;min-width:260px;flex:1;max-width:360px;">
                <input type="text" class="form-input" x-model="searchQuery" placeholder="Cari nama, email, atau no HP..." style="padding-left:36px;">
                <svg style="position:absolute;left:12px;top:12px;color:#9A9CA3;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <select class="form-select filter-select" x-model="statusFilter" style="width:auto;min-width:160px;">
                <option value="">Semua Status</option>
                <option value="active">Aktif</option>
                <option value="suspended">Suspended</option>
            </select>
            <select class="form-select filter-select" x-model="sortBy" style="width:auto;min-width:200px;">
                <option value="name">Urutkan: Nama (A-Z)</option>
                <option value="spent_desc">Total Belanja Terbanyak</option>
                <option value="points_desc">Poin Loyalitas Terbanyak</option>
                <option value="orders_desc">Jumlah Order Terbanyak</option>
                <option value="newest">Terdaftar Baru</option>
            </select>
        </div>

        <div style="font-size:13px;font-weight:600;color:#6B6E76;background:#FFFFFF;border:1px solid #E5E5E7;padding:10px 16px;border-radius:10px;display:flex;align-items:center;gap:6px;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Total Pelanggan: <strong style="color:#1A1A1D;" x-text="filteredCustomers.length"></strong></span>
        </div>
    </div>

    <!-- Table Card -->
    <div class="card">
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table class="table-hover">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>Kontak</th>
                            <th>Status</th>
                            <th>Poin Loyalitas</th>
                            <th>Order Selesai</th>
                            <th>Total Pengeluaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="c in filteredCustomers" :key="c.id">
                            <tr @click="openDetailModal(c)" style="cursor:pointer;">
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <div style="width:36px;height:36px;border-radius:50%;background:#FBF3E3;color:#B8862E;font-weight:700;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;border:1px solid rgba(184,134,46,0.3);" x-text="getInitials(c.name)"></div>
                                        <div>
                                            <div style="font-weight:600;color:#1A1A1D;" x-text="c.name"></div>
                                            <div style="font-size:11px;color:#9A9CA3;" x-text="'ID: #' + c.id + ' • ' + formatDate(c.created_at)"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-size:13px;color:#1A1A1D;" x-text="c.email"></div>
                                    <div style="font-size:12px;color:#9A9CA3;" x-text="formatPhoneLocal(c.phone)"></div>
                                </td>
                                <td>
                                    <span :class="'badge ' + (c.status === 'suspended' ? 'badge-danger' : 'badge-success')" 
                                          x-text="c.status === 'suspended' ? 'Suspended' : 'Aktif'"></span>
                                </td>
                                <td>
                                    <span class="badge-loyalty">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" stroke="none"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                        <span x-text="Number(c.loyalty_points).toLocaleString('id-ID') + ' Pts'"></span>
                                    </span>
                                </td>
                                <td>
                                    <span style="font-weight:600;color:#1A1A1D;background:#F0F0F2;padding:4px 10px;border-radius:8px;font-size:13px;" x-text="c.orders_count + ' kali'"></span>
                                </td>
                                <td style="font-weight:700;color:#2E9E5B;" x-text="formatMoney(c.total_spent)"></td>
                                <td @click.stop x-data="{ openMenu: false, mx: 0, my: 0 }">
                                    <div style="display:flex;gap:6px;align-items:center;">
                                        <button class="customer-detail-btn" @click="openDetailModal(c)" title="Lihat detail pelanggan">
                                            Detail
                                        </button>

                                        <!-- Dropdown Menu Button -->
                                        <button class="btn btn-secondary btn-sm customer-action-toggle" @click="const r=$event.currentTarget.getBoundingClientRect(); mx=Math.max(8, Math.min(r.right-210, window.innerWidth-210-8)); my=Math.max(8, Math.min(r.bottom+4, window.innerHeight-220-8)); openMenu=!openMenu" @click.outside="openMenu = false">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                        </button>
                                    </div>

                                    <div x-show="openMenu" 
                                         class="customer-action-menu"
                                         x-transition:enter="transition ease-out duration-100"
                                         x-transition:enter-start="transform opacity-0 scale-95"
                                         x-transition:enter-end="transform opacity-100 scale-100"
                                         :style="{ position: 'fixed', left: mx + 'px', top: my + 'px', background: '#FFFFFF', border: '1px solid #E5E5E7', borderRadius: '10px', boxShadow: '0 6px 20px rgba(0,0,0,0.14)', zIndex: 9999, minWidth: '210px', padding: '6px 0' }">
                                        
                                        <button @click="openMenu = false; openDetailModal(c)">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <span>Lihat Detail & Riwayat</span>
                                        </button>

                                        <button @click="openMenu = false; openAdjustModal(c)" style="color:#B8862E;font-weight:600;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                            <span>Sesuaikan Poin Loyalitas</span>
                                        </button>

                                        <button @click="openMenu = false; openEditModal(c)">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                            <span>Edit Profil Pelanggan</span>
                                        </button>

                                        <button @click="openMenu = false; toggleStatus(c.id)">
                                            <template x-if="c.status === 'suspended'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2E9E5B" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="10 15 15 12 10 9"/></svg>
                                            </template>
                                            <template x-if="c.status !== 'suspended'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#D64545" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="10" x2="10" y1="15" y2="9"/><line x1="14" x2="14" y1="15" y2="9"/></svg>
                                            </template>
                                            <span x-text="c.status === 'suspended' ? 'Aktifkan Kembali Akun' : 'Nonaktifkan (Suspend)'" :style="c.status === 'suspended' ? 'color:#2E9E5B;font-weight:600;' : 'color:#D64545;'"></span>
                                        </button>

                                        <button class="action-danger action-divider" @click="openMenu = false; deleteCustomer(c)">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                            <span>Hapus Pelanggan</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>

                        <tr x-show="filteredCustomers.length === 0">
                            <td colspan="7" style="text-align:center;color:#9A9CA3;padding:48px 20px;">
                                <div class="empty-state">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                    <h4 style="margin-top:12px;font-size:18px;">Tidak ada data pelanggan yang cocok</h4>
                                    <p style="margin-top:4px;">Coba sesuaikan kata kunci pencarian atau filter status Anda.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 1. MODAL DETAIL PELANGGAN & HISTORI PESANAN/POIN -->
    <div x-show="detailModal.show"
         class="cukon-modal-backdrop"
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         style="display:none;"
         @click.self="detailModal.show = false">
        
        <div class="cukon-modal-card" style="width:820px;max-width:95vw;max-height:90vh;display:flex;flex-direction:column;" @click.stop
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="transform scale-95 opacity-0"
             x-transition:enter-end="transform scale-100 opacity-100">
            
            <!-- Modal Header -->
            <div style="padding:20px 24px;border-bottom:1px solid #E5E5E7;display:flex;justify-content:space-between;align-items:center;background:#FBF3E3;">
                <div style="display:flex;align-items:center;gap:14px;">
                    <div style="width:44px;height:44px;border-radius:50%;background:#E0BB6E;color:#FFFFFF;font-weight:700;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 4px 10px rgba(184,134,46,0.3);" x-text="detailModal.customer ? getInitials(detailModal.customer.name) : 'C'"></div>
                    <div>
                        <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:18px;font-weight:700;color:#1A1A1D;display:flex;align-items:center;gap:8px;">
                            <span x-text="detailModal.customer ? detailModal.customer.name : ''"></span>
                            <span :class="'badge ' + (detailModal.customer && detailModal.customer.status === 'suspended' ? 'badge-danger' : 'badge-success')" 
                                  x-text="detailModal.customer && detailModal.customer.status === 'suspended' ? 'Suspended' : 'Aktif'" style="font-size:11px;"></span>
                        </h3>
                        <div style="font-size:13px;color:#6B6E76;margin-top:2px;" x-text="detailModal.customer ? (detailModal.customer.email || '-') + ' • ' + formatPhoneLocal(detailModal.customer.phone) : ''"></div>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <button class="btn btn-secondary btn-sm" @click="detailModal.show = false; openAdjustModal(detailModal.customer)" style="background:#FFFFFF;border-color:#B8862E;color:#B8862E;font-weight:600;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        Sesuaikan Poin
                    </button>
                    <button @click="detailModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:6px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            </div>

            <!-- Tabs Header -->
            <div class="modal-tabs">
                <button class="tab-btn" :class="{ 'active': detailModal.tab === 'stats' }" @click="detailModal.tab = 'stats'">
                    📊 Ringkasan & Alamat
                </button>
                <button class="tab-btn" :class="{ 'active': detailModal.tab === 'orders' }" @click="detailModal.tab = 'orders'">
                    ✂️ Riwayat Pesanan (<span x-text="detailModal.orders.length"></span>)
                </button>
                <button class="tab-btn" :class="{ 'active': detailModal.tab === 'loyalty' }" @click="detailModal.tab = 'loyalty'">
                    ⭐ Transaksi Poin (<span x-text="detailModal.loyaltyTransactions.length"></span>)
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div style="padding:24px;overflow-y:auto;flex:1;">
                <div x-show="detailModal.loading" style="text-align:center;padding:40px;color:#9A9CA3;">
                    Memuat data detail pelanggan...
                </div>

                <!-- TAB 1: STATS & INFO -->
                <div x-show="!detailModal.loading && detailModal.tab === 'stats'">
                    <div class="stat-grid-3">
                        <div class="stat-card-mini">
                            <div class="val" x-text="detailModal.customer ? Number(detailModal.customer.loyalty_points).toLocaleString('id-ID') + ' Pts' : '0 Pts'"></div>
                            <div class="lbl">Total Poin Loyalitas</div>
                        </div>
                        <div class="stat-card-mini" style="background:#F4F9F6;border-color:rgba(46,158,91,0.2);">
                            <div class="val" style="color:#2E9E5B;" x-text="detailModal.customer ? formatMoney(detailModal.customer.total_spent) : 'Rp 0'"></div>
                            <div class="lbl">Total Pengeluaran Selesai</div>
                        </div>
                        <div class="stat-card-mini" style="background:#F5F5F7;border-color:#E5E5E7;">
                            <div class="val" style="color:#1A1A1D;" x-text="detailModal.customer ? detailModal.customer.orders_count + ' Kali' : '0 Kali'"></div>
                            <div class="lbl">Total Pesanan Dibuat</div>
                        </div>
                    </div>

                    <h4 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;font-weight:700;margin-bottom:12px;color:#1A1A1D;">Alamat Tersimpan</h4>
                    <template x-if="detailModal.customer && detailModal.customer.addresses && detailModal.customer.addresses.length > 0">
                        <div style="display:grid;gap:10px;">
                            <template x-for="addr in detailModal.customer.addresses" :key="addr.id">
                                <div style="padding:14px;border:1px solid #E5E5E7;border-radius:10px;background:#FAFAFB;display:flex;align-items:flex-start;justify-content:space-between;">
                                    <div>
                                        <div style="font-weight:600;color:#1A1A1D;display:flex;align-items:center;gap:6px;">
                                            <span x-text="addr.label || 'Alamat'"></span>
                                            <span x-show="addr.is_default" style="font-size:10px;background:#E0BB6E;color:#FFF;padding:2px 6px;border-radius:6px;font-weight:700;">Utama</span>
                                        </div>
                                        <div style="font-size:13px;color:#6B6E76;margin-top:4px;" x-text="addr.detail"></div>
                                    </div>
                                    <div style="font-size:12px;color:#9A9CA3;text-align:right;" x-text="addr.recipient_phone || ''"></div>
                                </div>
                            </template>
                        </div>
                    </template>
                    <template x-if="!detailModal.customer || !detailModal.customer.addresses || detailModal.customer.addresses.length === 0">
                        <div style="text-align:center;padding:24px;border:1px dashed #E5E5E7;border-radius:10px;color:#9A9CA3;font-size:13px;">
                            Belum ada alamat tersimpan untuk pelanggan ini.
                        </div>
                    </template>
                </div>

                <!-- TAB 2: ORDERS HISTORY -->
                <div x-show="!detailModal.loading && detailModal.tab === 'orders'">
                    <template x-if="detailModal.orders.length > 0">
                        <div class="table-container" style="border:1px solid #E5E5E7;border-radius:10px;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID Order</th>
                                        <th>Layanan & Produk</th>
                                        <th>Barber</th>
                                        <th>Total Bayar</th>
                                        <th>Status</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="o in detailModal.orders" :key="o.id">
                                        <tr>
                                            <td style="font-weight:600;" x-text="'#' + o.id"></td>
                                            <td style="font-size:13px;font-weight:500;" x-text="o.items_summary"></td>
                                            <td x-text="o.barber"></td>
                                            <td style="font-weight:600;" x-text="formatMoney(o.total_price)"></td>
                                            <td x-html="getStatusBadge(o.status)"></td>
                                            <td style="font-size:12px;color:#6B6E76;" x-text="formatDateTime(o.created_at)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <template x-if="detailModal.orders.length === 0">
                        <div style="text-align:center;padding:40px;color:#9A9CA3;">
                            Pelanggan ini belum memiliki riwayat pesanan.
                        </div>
                    </template>
                </div>

                <!-- TAB 3: LOYALTY HISTORY -->
                <div x-show="!detailModal.loading && detailModal.tab === 'loyalty'">
                    <template x-if="detailModal.loyaltyTransactions.length > 0">
                        <div class="table-container" style="border:1px solid #E5E5E7;border-radius:10px;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Tipe Transaksi</th>
                                        <th>Keterangan</th>
                                        <th>Ref. Order</th>
                                        <th>Perubahan Poin</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="tx in detailModal.loyaltyTransactions" :key="tx.id">
                                        <tr>
                                            <td style="font-size:12px;color:#6B6E76;" x-text="formatDateTime(tx.created_at)"></td>
                                            <td>
                                                <span :style="'font-weight:600;padding:3px 8px;border-radius:6px;font-size:12px;' + getLoyaltyTypeStyle(tx.type)" x-text="formatLoyaltyType(tx.type)"></span>
                                            </td>
                                            <td style="font-size:13px;" x-text="tx.description || '-'"></td>
                                            <td style="font-size:13px;font-weight:600;" x-text="tx.order_id ? '#' + tx.order_id : '—'"></td>
                                            <td :style="'font-weight:700;font-size:14px;' + (tx.points >= 0 ? 'color:#2E9E5B;' : 'color:#D64545;')" 
                                                x-text="(tx.points > 0 ? '+' : '') + tx.points + ' Pts'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <template x-if="detailModal.loyaltyTransactions.length === 0">
                        <div style="text-align:center;padding:40px;color:#9A9CA3;">
                            Belum ada histori transaksi poin loyalitas.
                        </div>
                    </template>
                </div>
            </div>

            <!-- Modal Footer -->
            <div style="padding:16px 24px;border-top:1px solid #E5E5E7;display:flex;justify-content:flex-end;background:#FAFAFB;">
                <button type="button" class="btn btn-secondary" @click="detailModal.show = false">Tutup</button>
            </div>
        </div>
    </div>

    <!-- 2. MODAL SESUAIKAN POIN (LOYALTY POINTS ADJUSTMENT) -->
    <div x-show="adjustModal.show"
         class="cukon-modal-backdrop"
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         style="display:none;"
         @click.self="adjustModal.show = false">
        
        <div class="cukon-modal-card" style="width:500px;max-width:95vw;" @click.stop
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="transform scale-95 opacity-0"
             x-transition:enter-end="transform scale-100 opacity-100">
            
            <div style="padding:20px 24px;border-bottom:1px solid #E5E5E7;display:flex;justify-content:space-between;align-items:center;background:linear-gradient(135deg, #FBF3E3 0%, #F5E6CA 100%);">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:36px;height:36px;border-radius:50%;background:#B8862E;color:#FFF;display:flex;align-items:center;justify-content:center;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    </div>
                    <div>
                        <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;">Sesuaikan Poin Loyalitas</h3>
                        <div style="font-size:12px;color:#6B6E76;" x-text="adjustModal.customer ? adjustModal.customer.name : ''"></div>
                    </div>
                </div>
                <button @click="adjustModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form @submit.prevent="submitPointsAdjustment" style="padding:24px;">
                <div style="background:#FBF3E3;border:1px solid rgba(184,134,46,0.3);border-radius:12px;padding:16px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div style="font-size:12px;color:#6B6E76;font-weight:600;text-transform:uppercase;">Poin Saat Ini</div>
                        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:24px;font-weight:700;color:#B8862E;margin-top:2px;" x-text="adjustModal.customer ? Number(adjustModal.customer.loyalty_points).toLocaleString('id-ID') + ' Pts' : '0 Pts'"></div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:12px;color:#6B6E76;font-weight:600;text-transform:uppercase;">Setelah Penyesuaian</div>
                        <div style="font-family:'Plus Jakarta Sans',sans-serif;font-size:24px;font-weight:700;color:#1A1A1D;margin-top:2px;" x-text="calculateNewPoints() + ' Pts'"></div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Nominal Penyesuaian Poin (+ / -)</label>
                    <input type="number" class="form-input" x-model.number="adjustForm.points" required placeholder="Contoh: 50 untuk bonus, -20 untuk kurangi">
                    <small style="font-size:12px;color:#6B6E76;margin-top:6px;display:block;">Gunakan angka positif untuk menambah poin (bonus), atau angka negatif untuk mengurangi poin.</small>
                </div>

                <!-- Preset Buttons -->
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
                    <button type="button" class="preset-btn" :class="{ 'active': adjustForm.points === 10 }" @click="adjustForm.points = 10">+10 Poin</button>
                    <button type="button" class="preset-btn" :class="{ 'active': adjustForm.points === 50 }" @click="adjustForm.points = 50">+50 Poin</button>
                    <button type="button" class="preset-btn" :class="{ 'active': adjustForm.points === 100 }" @click="adjustForm.points = 100">+100 Poin</button>
                    <button type="button" class="preset-btn" :class="{ 'active': adjustForm.points === -10 }" @click="adjustForm.points = -10">-10 Poin</button>
                    <button type="button" class="preset-btn" :class="{ 'active': adjustForm.points === -50 }" @click="adjustForm.points = -50">-50 Poin</button>
                </div>

                <div class="form-group">
                    <label class="form-label">Tipe Transaksi</label>
                    <select class="form-select" x-model="adjustForm.type">
                        <option value="bonus">Bonus / Hadiah Admin</option>
                        <option value="adjustment">Penyesuaian Manual (Correction)</option>
                        <option value="promo">Promo / Event Spesial</option>
                        <option value="penalty">Pengurangan / Penalti</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan / Catatan</label>
                    <input type="text" class="form-input" x-model="adjustForm.description" required placeholder="Contoh: Bonus kompensasi keterlambatan barber">
                </div>

                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:24px;">
                    <button type="button" class="btn btn-secondary" @click="adjustModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loading || !adjustForm.points || adjustForm.points === 0" x-text="loading ? 'Memproses...' : 'Simpan Penyesuaian'"></button>
                </div>
            </form>
        </div>
    </div>

    <!-- 3. MODAL EDIT PROFIL PELANGGAN -->
    <div x-show="editModal.show"
         class="cukon-modal-backdrop"
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         style="display:none;"
         @click.self="editModal.show = false">
        
        <div class="cukon-modal-card" style="width:480px;max-width:95vw;" @click.stop
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="transform scale-95 opacity-0"
             x-transition:enter-end="transform scale-100 opacity-100">
            
            <div style="padding:20px 24px;border-bottom:1px solid #E5E5E7;display:flex;justify-content:space-between;align-items:center;background:#FBF3E3;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;" x-text="'Edit Profil: ' + (editModal.customer ? editModal.customer.name : '')"></h3>
                <button @click="editModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form @submit.prevent="submitProfileUpdate" style="padding:24px;">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-input" x-model="editForm.name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-input" x-model="editForm.email">
                </div>
                <div class="form-group">
                    <label class="form-label">Nomor Telepon</label>
                    <input type="tel" class="form-input" x-model="editForm.phone" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Ganti Password (Opsional)</label>
                    <input type="password" class="form-input" x-model="editForm.new_password" placeholder="Kosongkan jika tidak ingin ganti password (min 6 karakter)">
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:24px;">
                    <button type="button" class="btn btn-secondary" @click="editModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Menyimpan...' : 'Simpan Perubahan'"></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('customersManager', () => ({
        customers: [],
        searchQuery: '',
        statusFilter: '',
        sortBy: 'name',
        loading: false,
        toast: {
            show: false,
            message: '',
            type: 'success'
        },
        toastTimeout: null,

        detailModal: {
            show: false,
            loading: false,
            tab: 'stats',
            customer: null,
            orders: [],
            loyaltyTransactions: []
        },

        adjustModal: {
            show: false,
            customer: null
        },
        adjustForm: {
            points: 50,
            type: 'bonus',
            description: 'Bonus poin loyalitas dari Admin'
        },

        editModal: {
            show: false,
            customer: null
        },
        editForm: {
            name: '',
            email: '',
            phone: '',
            new_password: ''
        },

        async init() {
            await this.fetchCustomers();
        },

        showToast(message, type = 'success') {
            this.toast.message = message;
            this.toast.type = type;
            this.toast.show = true;
            clearTimeout(this.toastTimeout);
            this.toastTimeout = setTimeout(() => {
                this.toast.show = false;
            }, 3500);
        },

        async fetchCustomers() {
            this.loading = true;
            const token = localStorage.getItem('admin_token');
            if (!token) { window.location.href = '/admin/login'; return; }
            try {
                const res = await fetch('/api/v1/admin/customers', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) {
                    this.customers = data.data || [];
                }
            } catch (e) {
                console.error('Fetch customers error:', e);
            } finally {
                this.loading = false;
            }
        },

        get filteredCustomers() {
            let list = [...this.customers];

            // Status filter
            if (this.statusFilter) {
                list = list.filter(c => c.status === this.statusFilter);
            }

            // Search query
            if (this.searchQuery.trim() !== '') {
                const q = this.searchQuery.toLowerCase().trim();
                list = list.filter(c => 
                    (c.name && c.name.toLowerCase().includes(q)) ||
                    (c.email && c.email.toLowerCase().includes(q)) ||
                    (c.phone && c.phone.toLowerCase().includes(q))
                );
            }

            // Sort
            if (this.sortBy === 'name') {
                list.sort((a, b) => (a.name || '').localeCompare(b.name || ''));
            } else if (this.sortBy === 'spent_desc') {
                list.sort((a, b) => Number(b.total_spent || 0) - Number(a.total_spent || 0));
            } else if (this.sortBy === 'points_desc') {
                list.sort((a, b) => Number(b.loyalty_points || 0) - Number(a.loyalty_points || 0));
            } else if (this.sortBy === 'orders_desc') {
                list.sort((a, b) => Number(b.orders_count || 0) - Number(a.orders_count || 0));
            } else if (this.sortBy === 'newest') {
                list.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            }

            return list;
        },

        async openDetailModal(customer) {
            this.detailModal.customer = customer;
            this.detailModal.tab = 'stats';
            this.detailModal.show = true;
            this.detailModal.loading = true;

            const token = localStorage.getItem('admin_token');
            try {
                const res = await fetch(`/api/v1/admin/customers/${customer.id}`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) {
                    this.detailModal.customer = data.data.customer;
                    this.detailModal.orders = data.data.orders || [];
                    this.detailModal.loyaltyTransactions = data.data.loyalty_transactions || [];
                }
            } catch (e) {
                console.error('Fetch customer detail error:', e);
            } finally {
                this.detailModal.loading = false;
            }
        },

        openAdjustModal(customer) {
            this.adjustModal.customer = customer;
            this.adjustForm = {
                points: 50,
                type: 'bonus',
                description: 'Bonus poin loyalitas dari Admin'
            };
            this.adjustModal.show = true;
        },

        calculateNewPoints() {
            if (!this.adjustModal.customer) return 0;
            const current = Number(this.adjustModal.customer.loyalty_points || 0);
            const adj = Number(this.adjustForm.points || 0);
            return Math.max(0, current + adj).toLocaleString('id-ID');
        },

        async submitPointsAdjustment() {
            if (!this.adjustModal.customer) return;
            this.loading = true;
            const token = localStorage.getItem('admin_token');
            try {
                const res = await fetch(`/api/v1/admin/customers/${this.adjustModal.customer.id}/adjust-points`, {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(this.adjustForm)
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message || 'Poin berhasil disesuaikan!', 'success');
                    this.adjustModal.show = false;
                    await this.fetchCustomers();
                    if (this.detailModal.show && this.detailModal.customer?.id === this.adjustModal.customer.id) {
                        await this.openDetailModal(this.adjustModal.customer);
                    }
                } else {
                    this.showToast(data.message || 'Gagal menyesuaikan poin.', 'error');
                }
            } catch (e) {
                this.showToast('Terjadi kesalahan saat menyesuaikan poin.', 'error');
                console.error(e);
            } finally {
                this.loading = false;
            }
        },

        openEditModal(customer) {
            this.editModal.customer = customer;
            this.editForm = {
                name: customer.name || '',
                email: customer.email || '',
                phone: this.formatPhoneLocal(customer.phone || ''),
                new_password: ''
            };
            this.editModal.show = true;
        },

        async submitProfileUpdate() {
            if (!this.editModal.customer) return;
            this.loading = true;
            const token = localStorage.getItem('admin_token');
            try {
                const res = await fetch(`/api/v1/admin/customers/${this.editModal.customer.id}`, {
                    method: 'PUT',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(this.editForm)
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast('Profil pelanggan berhasil diperbarui!', 'success');
                    this.editModal.show = false;
                    await this.fetchCustomers();
                    if (this.detailModal.show && this.detailModal.customer?.id === this.editModal.customer.id) {
                        await this.openDetailModal(this.editModal.customer);
                    }
                } else {
                    this.showToast(data.message || 'Gagal memperbarui profil.', 'error');
                }
            } catch (e) {
                this.showToast('Terjadi kesalahan saat memperbarui profil.', 'error');
                console.error(e);
            } finally {
                this.loading = false;
            }
        },

        async toggleStatus(id) {
            const customer = this.customers.find(c => c.id === id);
            const actionText = customer && customer.status === 'suspended' ? 'mengaktifkan kembali' : 'menonaktifkan (suspend)';
            if (!confirm(`Yakin ingin ${actionText} akun pelanggan ini?`)) return;

            const token = localStorage.getItem('admin_token');
            try {
                const res = await fetch(`/api/v1/admin/customers/${id}/toggle-status`, {
                    method: 'POST',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message || 'Status pelanggan berhasil diperbarui.', 'success');
                    await this.fetchCustomers();
                    if (this.detailModal.show && this.detailModal.customer?.id === id) {
                        this.detailModal.customer.status = data.data.status;
                    }
                } else {
                    this.showToast(data.message || 'Gagal mengubah status.', 'error');
                }
            } catch (e) {
                this.showToast('Terjadi kesalahan saat mengubah status.', 'error');
                console.error(e);
            }
        },

        async deleteCustomer(customer) {
            if (!confirm(`Yakin ingin HAPUS PERMANEN pelanggan "${customer.name}"?\nSemua riwayat dan data akan hilang!`)) return;
            const token = localStorage.getItem('admin_token');
            try {
                const res = await fetch(`/api/v1/admin/customers/${customer.id}`, {
                    method: 'DELETE',
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast('Pelanggan berhasil dihapus.', 'success');
                    if (this.detailModal.show && this.detailModal.customer?.id === customer.id) {
                        this.detailModal.show = false;
                    }
                    await this.fetchCustomers();
                } else {
                    this.showToast(data.message || 'Gagal menghapus pelanggan.', 'error');
                }
            } catch (e) {
                this.showToast('Terjadi kesalahan saat menghapus pelanggan.', 'error');
                console.error(e);
            }
        },

        getInitials(name) {
            if (!name) return 'C';
            const parts = name.trim().split(' ');
            if (parts.length >= 2) {
                return (parts[0][0] + parts[1][0]).toUpperCase();
            }
            return name.substring(0, 2).toUpperCase();
        },

        formatMoney(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        },

        formatPhoneLocal(phone) {
            const value = String(phone || '');
            return value ? value.replace(/^\+?628/, '08') : '-';
        },

        formatDate(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(dateStr);
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        },

        formatDateTime(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(dateStr);
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) + ' ' +
                   d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        },

        getStatusBadge(status) {
            const badges = {
                'searching': '<span class="badge" style="background:#FFF3DC;color:#B8862E;">Mencari Barber</span>',
                'accepted': '<span class="badge" style="background:#E3F2FD;color:#1976D2;">Diterima</span>',
                'on_the_way': '<span class="badge" style="background:#E8EAF6;color:#3F51B5;">Menuju Lokasi</span>',
                'in_progress': '<span class="badge" style="background:#E0F7FA;color:#0097A7;">Sedang Cukur</span>',
                'completed': '<span class="badge" style="background:#E8F5E9;color:#2E9E5B;">Selesai</span>',
                'canceled': '<span class="badge badge-danger">Dibatalkan</span>',
            };
            return badges[status] || `<span class="badge badge-neutral">${status}</span>`;
        },

        formatLoyaltyType(type) {
            const types = {
                'bonus': '🎁 Bonus Admin',
                'adjustment': '🔧 Penyesuaian',
                'promo': '🎉 Promo Event',
                'penalty': '⚠️ Pengurangan',
                'earn': '➕ Dari Pesanan',
                'redeem': '🛍️ Tukar Poin'
            };
            return types[type] || type;
        },

        getLoyaltyTypeStyle(type) {
            if (type === 'bonus' || type === 'promo' || type === 'earn') {
                return 'background:#E8F5E9;color:#2E9E5B;';
            }
            if (type === 'penalty' || type === 'redeem') {
                return 'background:#FFEBEE;color:#D64545;';
            }
            return 'background:#F0F0F2;color:#6B6E76;';
        }
    }));
});
</script>
@endsection
