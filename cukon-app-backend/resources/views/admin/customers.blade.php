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
    .table-hover tbody tr {
        transition: background-color 0.15s ease;
    }
    .table-hover tbody tr:hover {
        background-color: #FBF3E3 !important;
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
    .stat-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    .customer-detail-layout {
        display: flex;
        gap: 24px;
        flex-wrap: wrap;
        align-items: flex-start;
    }
    .customer-profile-column {
        flex: 0 0 340px;
        display: grid;
        gap: 16px;
    }
    .customer-orders-column {
        flex: 1;
        min-width: 320px;
    }
    .customer-back-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 16px;
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 8px;
        color: #1A1A1D;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .customer-back-button:hover {
        background: #F8F9FA;
        border-color: #D5D5D8;
    }
    .customer-profile-card,
    .customer-address-card,
    .customer-orders-card {
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 14px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
    }
    .customer-profile-card,
    .customer-address-card,
    .customer-orders-card {
        padding: 20px;
    }
    .customer-profile-card {
        text-align: center;
    }
    .customer-profile-avatar {
        width: 80px;
        height: 80px;
        margin: 0 auto 14px;
        border: 2px solid #E0BB6E;
        border-radius: 50%;
        background: #FBF3E3;
        color: #B8862E;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        font-weight: 700;
        overflow: hidden;
    }
    .customer-profile-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    @media (max-width: 480px) {
        .stat-grid-2 {
            grid-template-columns: repeat(auto-fit, minmax(90px, 1fr));
            gap: 10px;
        }
    }
    @media (max-width: 700px) {
        .customer-profile-column,
        .customer-orders-column {
            flex: 1 1 100%;
            min-width: 0;
        }
        .customer-detail-header {
            align-items: flex-start !important;
            flex-direction: column;
        }
        .customer-detail-actions {
            width: 100%;
            flex-wrap: wrap;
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

    <div x-show="currentView === 'list'">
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
                <option value="orders_desc">Jumlah Order Terbanyak</option>
                <option value="newest">Terdaftar Baru</option>
            </select>
        </div>

        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
            <div style="font-size:13px;font-weight:600;color:#6B6E76;background:#FFFFFF;border:1px solid #E5E5E7;padding:10px 16px;border-radius:10px;display:flex;align-items:center;gap:6px;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Total Pelanggan: <strong style="color:#1A1A1D;" x-text="filteredCustomers.length"></strong></span>
            </div>
            <button class="btn btn-primary" @click="showCreateModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Pelanggan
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
                            <th>Pelanggan</th>
                            <th>Kontak</th>
                            <th>Status</th>
                            <th>Order Selesai</th>
                            <th>Total Pengeluaran</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="c in filteredCustomers" :key="c.id">
                            <tr @click="openCustomerDetail(c)" style="cursor:pointer;">
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <div style="width:36px;height:36px;border-radius:50%;background:#FBF3E3;color:#B8862E;font-weight:700;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;border:1px solid rgba(184,134,46,0.3);overflow:hidden;">
                                            <img x-show="c.photo_url" :src="c.photo_url" :alt="c.name" style="width:100%;height:100%;object-fit:cover;">
                                            <span x-show="!c.photo_url" x-text="getInitials(c.name)"></span>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;color:#1A1A1D;" x-text="c.name"></div>
                                            <div style="font-size:11px;color:#9A9CA3;margin-top:2px;" x-text="'Terdaftar sejak ' + formatDate(c.created_at)"></div>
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
                                    <span style="font-weight:600;color:#1A1A1D;background:#F0F0F2;padding:4px 10px;border-radius:8px;font-size:13px;" x-text="c.orders_count + ' kali'"></span>
                                </td>
                                <td style="font-weight:700;color:#2E9E5B;" x-text="formatMoney(c.total_spent)"></td>
                                <td @click.stop x-data="{ openMenu: false, mx: 0, my: 0 }">
                                    <div style="display:flex;gap:6px;align-items:center;">
                                        <button class="customer-detail-btn" @click="openCustomerDetail(c)" title="Lihat detail pelanggan">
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
                                        
                                        <button @click="openMenu = false; openCustomerDetail(c)">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                            <span>Lihat Detail & Riwayat</span>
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
                            <td colspan="6" style="text-align:center;color:#9A9CA3;padding:48px 20px;">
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

    </div>

    <!-- Customer Full-Page Detail -->
    <div x-show="currentView === 'detail'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display:none;">
        <div class="customer-detail-header" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:24px;">
            <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
                <button class="customer-back-button" @click="backToList()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    Kembali ke Daftar Pelanggan
                </button>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <h2 style="margin:0;font-family:'Plus Jakarta Sans',sans-serif;font-size:20px;font-weight:700;color:#1A1A1D;" x-text="'Profil Pelanggan — ' + (selectedCustomer?.name || '')"></h2>
                    <span :class="'badge ' + (selectedCustomer?.status === 'suspended' ? 'badge-danger' : 'badge-success')" x-text="selectedCustomer?.status === 'suspended' ? 'Suspended' : 'Aktif'"></span>
                </div>
            </div>
            <div class="customer-detail-actions" style="display:flex;align-items:center;gap:10px;">
                <button class="btn btn-secondary" @click="openEditModal(selectedCustomer)">Edit Profil</button>
                <button class="btn" :class="selectedCustomer?.status === 'suspended' ? 'btn-primary' : 'btn-danger'" @click="toggleStatus(selectedCustomer.id)" x-text="selectedCustomer?.status === 'suspended' ? 'Aktifkan Akun' : 'Suspend Akun'"></button>
            </div>
        </div>

        <div x-show="loadingDetail" style="text-align:center;padding:48px;color:#9A9CA3;">Memuat detail pelanggan...</div>
        <div x-show="!loadingDetail && selectedCustomer" class="customer-detail-layout">
            <div class="customer-profile-column">
                <div class="customer-profile-card">
                    <div class="customer-profile-avatar">
                        <img x-show="selectedCustomer?.photo_url" :src="selectedCustomer?.photo_url || ''" :alt="selectedCustomer?.name || 'Foto pelanggan'">
                        <span x-show="!selectedCustomer?.photo_url" x-text="getInitials(selectedCustomer?.name)"></span>
                    </div>
                    <h3 style="margin:0 0 6px;font-size:18px;font-weight:700;color:#1A1A1D;" x-text="selectedCustomer?.name"></h3>
                    <div style="font-size:13px;color:#6B6E76;overflow-wrap:anywhere;" x-text="selectedCustomer?.email || '-'"></div>
                    <div style="font-size:13px;color:#6B6E76;margin-top:4px;" x-text="formatPhoneLocal(selectedCustomer?.phone)"></div>
                    <div style="font-size:11px;color:#9A9CA3;margin-top:10px;" x-text="'Terdaftar sejak ' + formatDate(selectedCustomer?.created_at)"></div>
                </div>

                <div class="customer-address-card">
                    <h3 style="margin:0 0 14px;font-family:'Plus Jakarta Sans',sans-serif;font-size:15px;font-weight:700;color:#1A1A1D;">Alamat Tersimpan</h3>
                    <template x-if="selectedCustomer?.addresses?.length">
                        <div style="display:grid;gap:10px;">
                            <template x-for="address in selectedCustomer.addresses" :key="address.id">
                                <div style="padding:12px;border:1px solid #E5E5E7;border-radius:10px;background:#FAFAFB;">
                                    <div style="display:flex;align-items:center;gap:6px;font-weight:600;color:#1A1A1D;">
                                        <span x-text="address.label || 'Alamat'"></span>
                                        <span x-show="address.is_default" style="font-size:10px;background:#E0BB6E;color:#FFF;padding:2px 6px;border-radius:6px;font-weight:700;">Utama</span>
                                    </div>
                                    <div style="font-size:13px;color:#6B6E76;margin-top:5px;" x-text="address.detail"></div>
                                    <div x-show="address.recipient_phone" style="font-size:12px;color:#9A9CA3;margin-top:5px;" x-text="formatPhoneLocal(address.recipient_phone)"></div>
                                </div>
                            </template>
                        </div>
                    </template>
                    <div x-show="!selectedCustomer?.addresses?.length" style="text-align:center;padding:20px 8px;color:#9A9CA3;font-size:13px;">Belum ada alamat tersimpan.</div>
                </div>
            </div>

            <div class="customer-orders-column">
                <div class="stat-grid-2">
                    <div class="stat-card-mini" style="background:#F4F9F6;border-color:rgba(46,158,91,0.2);">
                        <div class="val" style="color:#2E9E5B;" x-text="formatMoney(selectedCustomer?.total_spent)"></div>
                        <div class="lbl">Total Pengeluaran</div>
                    </div>
                    <div class="stat-card-mini" style="background:#F5F5F7;border-color:#E5E5E7;">
                        <div class="val" style="color:#1A1A1D;" x-text="Number(selectedCustomer?.orders_count || 0).toLocaleString('id-ID') + ' Kali'"></div>
                        <div class="lbl">Total Pesanan Cukur</div>
                    </div>
                </div>

                <div class="customer-orders-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;">
                        <h3 style="margin:0;font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;">Riwayat Pesanan Cukur</h3>
                        <span class="badge badge-neutral" x-text="customerOrders.length + ' pesanan'"></span>
                    </div>
                    <template x-if="customerOrders.length > 0">
                        <div class="table-container" style="border:1px solid #E5E5E7;border-radius:10px;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID Pesanan</th>
                                        <th>Layanan</th>
                                        <th>Pegawai Barber</th>
                                        <th>Total Biaya</th>
                                        <th>Tanggal & Jam</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="order in customerOrders" :key="order.id">
                                        <tr>
                                            <td style="font-weight:600;" x-text="'#' + String(order.id).padStart(7, '0')"></td>
                                            <td style="font-size:13px;" x-text="order.items_summary || 'Layanan Cukur'"></td>
                                            <td x-text="order.barber || '—'"></td>
                                            <td style="font-weight:600;" x-text="formatMoney(order.total_price)"></td>
                                            <td style="font-size:12px;color:#6B6E76;" x-text="formatDateTime(order.created_at)"></td>
                                            <td x-html="getStatusBadge(order.status)"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <div x-show="customerOrders.length === 0" style="text-align:center;padding:40px 16px;color:#9A9CA3;">Belum ada riwayat pesanan cukur.</div>
                </div>
            </div>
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
                    <label class="form-label">Nama Lengkap <span style="color:#D64545;">*</span></label>
                    <input type="text" class="form-input" x-model="editForm.name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span style="color:#D64545;">*</span></label>
                    <input type="email" class="form-input" x-model="editForm.email" placeholder="nama@email.com (bisa dipakai login di Trolia & Cukon)" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nomor Telepon (WhatsApp) <span style="color:#D64545;">*</span></label>
                    <input type="tel" class="form-input" x-model="editForm.phone" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Ganti Password (Opsional)</label>
                    <div style="position:relative;">
                        <input :type="showEditPassword ? 'text' : 'password'" 
                               class="form-input" 
                               x-model="editForm.new_password" 
                               minlength="6"
                               placeholder="Kosongkan jika tidak ingin ganti password (min 6 karakter)" 
                               autocomplete="new-password" 
                               style="padding-right:42px;">
                        <button type="button" 
                                @click="showEditPassword = !showEditPassword" 
                                :aria-label="showEditPassword ? 'Sembunyikan password' : 'Tampilkan password'" 
                                style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:#6B6E76;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:4px;">
                            <template x-if="!showEditPassword">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </template>
                            <template x-if="showEditPassword">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 3 18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9"></path><path d="M6.6 6.6C3.6 8.5 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3.4-.6"></path></svg>
                            </template>
                        </button>
                    </div>
                    <small style="font-size:11px;color:#9A9CA3;margin-top:4px;display:block;">Perubahan password otomatis disinkronkan ke Hub Auth (Trolia &amp; Cukon).</small>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:24px;">
                    <button type="button" class="btn btn-secondary" @click="editModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Menyimpan...' : 'Simpan Perubahan'"></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Tambah Pelanggan -->
    <div x-show="createModal.show" 
         class="cukon-modal-backdrop"
         x-transition:enter="transition ease-out duration-250"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         style="display:none;"
         @click.self="createModal.show = false">
        
        <div class="cukon-modal-card" style="width:480px;max-width:95vw;" @click.stop
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="transform scale-95 opacity-0"
             x-transition:enter-end="transform scale-100 opacity-100">
            
            <div style="padding:20px 24px;border-bottom:1px solid #E5E5E7;display:flex;justify-content:space-between;align-items:center;background:#FBF3E3;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;">Tambah Pelanggan Baru</h3>
                <button @click="createModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form @submit.prevent="submitCreateCustomer" style="padding:24px;">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span style="color:#D64545;">*</span></label>
                    <input type="text" class="form-input" x-model="createForm.name" placeholder="Nama lengkap pelanggan" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span style="color:#D64545;">*</span></label>
                    <input type="email" class="form-input" x-model="createForm.email" placeholder="nama@email.com (bisa dipakai login di Trolia & Cukon)" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nomor Telepon (WhatsApp) <span style="color:#D64545;">*</span></label>
                    <input type="tel" class="form-input" x-model="createForm.phone" placeholder="08xx / 628xx" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Password Akun <span style="color:#D64545;">*</span></label>
                    <div style="display:flex;gap:8px;">
                        <div style="position:relative;flex:1;">
                            <input :type="showCreatePassword ? 'text' : 'password'" 
                                   class="form-input" 
                                   x-model="createForm.password" 
                                   minlength="6" 
                                   placeholder="Minimal 6 karakter" 
                                   autocomplete="new-password" 
                                   style="padding-right:42px;"
                                   required>
                            <button type="button" 
                                    @click="showCreatePassword = !showCreatePassword" 
                                    :aria-label="showCreatePassword ? 'Sembunyikan password' : 'Tampilkan password'" 
                                    style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:#6B6E76;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:4px;">
                                <template x-if="!showCreatePassword">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </template>
                                <template x-if="showCreatePassword">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 3 18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9"></path><path d="M6.6 6.6C3.6 8.5 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3.4-.6"></path></svg>
                                </template>
                            </button>
                        </div>
                        <button type="button" class="btn btn-secondary" @click="makeRandomCustomerPassword()" style="white-space:nowrap;">Buat Acak</button>
                    </div>
                    <small style="font-size:11px;color:#9A9CA3;margin-top:4px;display:block;">Akun otomatis tersinkronisasi ke ekosistem Hub Auth (Trolia &amp; Cukon).</small>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:24px;">
                    <button type="button" class="btn btn-secondary" @click="createModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Mendaftarkan...' : 'Tambah Pelanggan'"></button>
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

        currentView: 'list',
        selectedCustomer: null,
        customerOrders: [],
        loadingDetail: false,

        createModal: {
            show: false
        },
        createForm: {
            name: '',
            email: '',
            phone: '',
            password: ''
        },
        showCreatePassword: false,
        showEditPassword: false,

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
            if (!localStorage.getItem('admin_token')) return;
            const customerId = new URLSearchParams(window.location.search).get('id');
            if (customerId) {
                const customer = this.customers.find(item => String(item.id) === customerId) || { id: customerId };
                await this.openCustomerDetail(customer);
            }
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
            } else if (this.sortBy === 'orders_desc') {
                list.sort((a, b) => Number(b.orders_count || 0) - Number(a.orders_count || 0));
            } else if (this.sortBy === 'newest') {
                list.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            }

            return list;
        },

        async openCustomerDetail(customer) {
            const token = localStorage.getItem('admin_token');
            if (!token) {
                window.location.href = '/admin/login';
                return;
            }

            this.selectedCustomer = customer;
            this.currentView = 'detail';
            this.loadingDetail = true;
            this.customerOrders = [];
            window.scrollTo({ top: 0, behavior: 'smooth' });

            try {
                const res = await fetch(`/api/v1/admin/customers/${customer.id}`, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (res.ok && data.success) {
                    this.selectedCustomer = data.data.customer;
                    this.customerOrders = data.data.orders || [];
                } else {
                    this.showToast(data.message || 'Gagal memuat detail pelanggan.', 'error');
                }
            } catch (e) {
                console.error('Fetch customer detail error:', e);
                this.showToast('Terjadi kesalahan saat memuat detail pelanggan.', 'error');
            } finally {
                this.loadingDetail = false;
            }
        },

        backToList() {
            this.currentView = 'list';
            const url = new URL(window.location.href);
            url.searchParams.delete('id');
            window.history.replaceState({}, '', url);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },

        
        showCreateModal() {
            this.createForm = {
                name: '',
                email: '',
                phone: '',
                password: ''
            };
            this.showCreatePassword = false;
            this.createModal.show = true;
        },

        makeRandomCustomerPassword() {
            const characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
            const randomValues = new Uint32Array(8);
            window.crypto.getRandomValues(randomValues);
            this.createForm.password = Array.from(randomValues, (value) => characters[value % characters.length]).join('');
            this.showCreatePassword = true;
        },

        async submitCreateCustomer() {
            this.loading = true;
            const token = localStorage.getItem('admin_token');
            try {
                const res = await fetch('/api/v1/admin/customers', {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(this.createForm)
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    this.showToast(data.message || 'Pelanggan berhasil ditambahkan dan disinkronkan ke Hub Auth.', 'success');
                    this.createModal.show = false;
                    await this.fetchCustomers();
                } else {
                    this.showToast(data.message || 'Gagal menambahkan pelanggan.', 'error');
                }
            } catch (e) {
                this.showToast('Terjadi kesalahan koneksi server.', 'error');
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
            this.showEditPassword = false;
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
                    if (this.currentView === 'detail' && this.selectedCustomer?.id === this.editModal.customer.id) {
                        this.selectedCustomer = this.customers.find(customer => customer.id === this.editModal.customer.id) || this.selectedCustomer;
                        await this.openCustomerDetail(this.selectedCustomer);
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
            const customer = this.customers.find(c => String(c.id) === String(id))
                || (this.selectedCustomer && String(this.selectedCustomer.id) === String(id) ? this.selectedCustomer : null);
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
                    if (this.currentView === 'detail' && this.selectedCustomer?.id === id) {
                        this.selectedCustomer.status = data.data.status;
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
                    if (this.currentView === 'detail' && this.selectedCustomer?.id === customer.id) {
                        this.backToList();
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

    }));
});
</script>
@endsection
