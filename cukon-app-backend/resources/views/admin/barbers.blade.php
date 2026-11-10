@extends('admin.layout')

@section('title', 'Pegawai Barber — CUKON Admin')
@section('page-title', 'Manajemen Pegawai Barber')

@section('content')
<style>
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
    .toast-success {
        background: #10B981;
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.35);
    }
    .toast-error {
        background: #EF4444;
        box-shadow: 0 10px 25px rgba(239, 68, 68, 0.35);
    }
    .barber-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        flex: 0 0 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        color: #B8862E;
        background: #FDF8ED;
        font-weight: 700;
    }
    .barber-detail-btn {
        padding: 7px 11px;
        border: 1px solid rgba(184, 134, 46, 0.3);
        border-radius: 8px;
        background: #FDF8ED;
        color: #B8862E;
        font-weight: 600;
        cursor: pointer;
    }
    .barber-detail-btn:hover { background: #FBF3E3; }
    .barber-detail-layout {
        display: flex;
        gap: 24px;
        flex-wrap: wrap;
        align-items: flex-start;
    }
    .barber-profile-column {
        flex: 0 0 320px;
        display: grid;
        gap: 16px;
    }
    .barber-orders-column {
        flex: 1;
        min-width: 320px;
    }
    .barber-detail-card {
        padding: 20px;
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 14px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
    }
    .barber-profile-card { text-align: center; }
    .barber-profile-avatar {
        width: 96px;
        height: 96px;
        margin: 0 auto 14px;
        border: 2px solid #E0BB6E;
        border-radius: 50%;
        background: #FBF3E3;
        color: #B8862E;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        font-weight: 700;
        overflow: hidden;
    }
    .barber-profile-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .barber-back-button {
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
    }
    .barber-back-button:hover { background: #F8F9FA; }
    .barber-stat-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }
    .barber-stat-card {
        padding: 16px;
        border: 1px solid rgba(184, 134, 46, 0.2);
        border-radius: 12px;
        background: #FBF3E3;
        text-align: center;
    }
    .barber-stat-value {
        color: #B8862E;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 22px;
        font-weight: 700;
    }
    .barber-stat-label {
        margin-top: 4px;
        color: #6B6E76;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }
    .barber-detail-header { margin-bottom: 24px; }
    .barber-action-item {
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
        transition: background-color 0.15s ease;
    }
    .barber-action-item:hover:not(:disabled) {
        background: #F8F9FA;
    }
    .barber-action-item:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }
    .barber-action-item-danger {
        color: #D64545;
        border-top: 1px solid #F0F0F2;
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
    @media (max-width: 700px) {
        .barber-profile-column,
        .barber-orders-column { flex: 1 1 100%; min-width: 0; }
        .barber-detail-header { align-items: flex-start !important; flex-direction: column; }
        .barber-detail-actions { width: 100%; flex-wrap: wrap; }
    }
    @media (max-width: 480px) {
        .barber-stat-grid { grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; }
    }
</style>
<div x-data="barberManager()" x-init="init()">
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
    <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
        <button class="btn btn-primary" @click="showInviteModal()">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
            Tambah Barber
        </button>
    </div>

    <div style="display:flex;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
        <input type="search" class="form-input" x-model="searchQuery" placeholder="Cari nama atau no. telepon..." aria-label="Cari nama atau nomor telepon barber" style="width:360px;max-width:100%;min-width:260px;">
        <select class="form-select filter-select" x-model="statusFilter" aria-label="Filter status barber" style="width:auto;min-width:160px;">
            <option value="">Semua</option>
            <option value="online">Online</option>
            <option value="offline">Offline</option>
            <option value="suspended">Suspended</option>
        </select>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kontak</th>
                            <th>Status</th>
                            <th>Kas Dipegang (Kewajiban Setor)</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="b in filteredBarbers" :key="b.id">
                            <tr @click="openBarberDetail(b)" style="cursor:pointer;">
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <template x-if="b.photo_url">
                                            <img class="barber-avatar" :src="b.photo_url" :alt="'Foto ' + b.name">
                                        </template>
                                        <template x-if="!b.photo_url">
                                            <div class="barber-avatar" aria-hidden="true" x-text="getInitials(b.name)"></div>
                                        </template>
                                        <span style="font-weight:600;" x-text="b.name"></span>
                                    </div>
                                </td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:7px;font-weight:600;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#6B6E76" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.2 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.8a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.84.58 2.8.7a2 2 0 0 1 1.73 2.03z"/></svg>
                                        <span x-text="formatPhoneLocal(b.phone)"></span>
                                    </div>
                                    <div style="display:flex;align-items:center;gap:7px;font-size:12px;color:#9A9CA3;margin-top:4px;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                        <span x-text="b.email || 'Email belum diatur'"></span>
                                    </div>
                                </td>
                                <td>
                                    <span :class="'badge ' + (b.status === 'suspended' ? 'badge-danger' : (b.availability_status === 'online' ? 'badge-success' : 'badge-neutral'))" 
                                          x-text="b.status === 'suspended' ? 'Suspended' : (b.availability_status === 'online' ? 'Online' : 'Offline')"></span>
                                </td>
                                <td :style="'font-weight:600;color:' + (b.outstanding_balance > 0 ? '#D64545' : '#2E9E5B')" 
                                    x-text="formatMoney(b.outstanding_balance)"></td>
                                <td @click.stop x-data="{ openMenu: false, mx: 0, my: 0 }">
                                    <div style="display:flex;align-items:center;gap:6px;">
                                        <button type="button" class="barber-detail-btn" @click="openBarberDetail(b)" title="Lihat detail barber">Detail</button>
                                        <button class="btn btn-secondary btn-sm" @click="const r=$event.currentTarget.getBoundingClientRect(); mx=r.right-200; my=r.bottom+4; openMenu=!openMenu" @click.outside="openMenu = false" style="padding:5px 8px;display:inline-flex;align-items:center;justify-content:center;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                    </button>
                                    <div x-show="openMenu" 
                                         x-transition
                                         :style="{ position: 'fixed', left: mx + 'px', top: my + 'px', background: '#FFFFFF', border: '1px solid #E5E5E7', borderRadius: '12px', boxShadow: '0 10px 25px -5px rgba(0,0,0,0.1)', zIndex: 9999, minWidth: '200px', padding: '6px' }">
                                        
                                        <button class="barber-action-item" @click="openMenu = false; showSettleModal(b)"
                                                :disabled="b.outstanding_balance <= 0">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                            <span>Catat Setoran Kas</span>
                                        </button>

                                        <button class="barber-action-item" @click="openMenu = false; showAccountModal(b)">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><line x1="12" x2="12.01" y1="18" y2="18"/></svg>
                                            <span>Kelola Akun Mobile</span>
                                        </button>

                                        <button class="barber-action-item" @click="openMenu = false; toggleStatus(b.id)">
                                            <template x-if="b.status === 'suspended'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                            </template>
                                            <template x-if="b.status !== 'suspended'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="10" x2="10" y1="15" y2="9"/><line x1="14" x2="14" y1="15" y2="9"/></svg>
                                            </template>
                                            <span x-text="b.status === 'suspended' ? 'Aktifkan Pegawai' : 'Suspend Pegawai'"></span>
                                        </button>

                                        <button class="barber-action-item barber-action-item-danger" @click="openMenu = false; deleteBarber(b)">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                            <span>Hapus Pegawai</span>
                                        </button>
                                    </div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="filteredBarbers.length === 0">
                            <td colspan="5" style="text-align:center;color:#9A9CA3;padding:32px;">
                                <div class="empty-state">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                    <h4>Belum ada pegawai barber</h4>
                                    <p>Tambah pegawai barber baru ke sistem.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>

    <div x-show="currentView === 'detail'" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display:none;">
        <div class="barber-detail-header" style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
                <button class="barber-back-button" @click="backToList()">← Kembali ke Daftar Pegawai Barber</button>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <h2 style="margin:0;font-family:'Plus Jakarta Sans',sans-serif;font-size:20px;font-weight:700;color:#1A1A1D;" x-text="selectedBarber?.name || 'Detail Barber'"></h2>
                    <span :class="'badge ' + (selectedBarber?.status === 'suspended' ? 'badge-danger' : (selectedBarber?.availability_status === 'online' ? 'badge-success' : 'badge-neutral'))" 
                          x-text="selectedBarber?.status === 'suspended' ? 'Suspended' : (selectedBarber?.availability_status === 'online' ? 'Online' : 'Offline')"></span>
                </div>
            </div>
            <div class="barber-detail-actions" style="display:flex;align-items:center;gap:8px;">
                <button class="btn btn-secondary" @click="showSettleModal(selectedBarber)" :disabled="Number(selectedBarber?.outstanding_balance || 0) <= 0">Catat Setoran Kas</button>
                <button class="btn btn-secondary" @click="showAccountModal(selectedBarber)">Edit Akun</button>
                <button class="btn" :class="selectedBarber?.status === 'suspended' ? 'btn-primary' : 'btn-danger'" @click="toggleStatus(selectedBarber.id)" x-text="selectedBarber?.status === 'suspended' ? 'Aktifkan Barber' : 'Nonaktifkan Barber'"></button>
            </div>
        </div>

        <div x-show="loadingDetail" style="text-align:center;padding:48px;color:#9A9CA3;">Memuat detail barber...</div>
        <div x-show="!loadingDetail && selectedBarber" class="barber-detail-layout">
            <div class="barber-profile-column">
                <div class="barber-detail-card barber-profile-card">
                    <div class="barber-profile-avatar">
                        <template x-if="selectedBarber?.photo_url">
                            <img :src="selectedBarber.photo_url" :alt="'Foto ' + selectedBarber.name">
                        </template>
                        <span x-show="!selectedBarber?.photo_url" x-text="getInitials(selectedBarber?.name)"></span>
                    </div>
                    <h3 style="margin:0 0 6px;font-size:18px;font-weight:700;color:#1A1A1D;" x-text="selectedBarber?.name"></h3>
                    <div style="font-size:13px;color:#6B6E76;margin-top:4px;" x-text="formatPhoneLocal(selectedBarber?.phone)"></div>
                    <div style="font-size:13px;color:#6B6E76;overflow-wrap:anywhere;margin-top:4px;" x-text="selectedBarber?.email || 'Email belum diatur'"></div>
                    <div style="font-size:11px;color:#9A9CA3;margin-top:10px;" x-text="'Terdaftar sejak ' + formatDate(selectedBarber?.created_at)"></div>
                </div>
            </div>
            <div class="barber-orders-column">
                <div class="barber-stat-grid">
                    <div class="barber-stat-card" style="background:#FFF5F5;border-color:rgba(214,69,69,0.2);">
                        <div class="barber-stat-value" style="color:#D64545;" x-text="formatMoney(selectedBarber?.outstanding_balance)"></div>
                        <div class="barber-stat-label">Kas Dipegang (Kewajiban Setor)</div>
                    </div>
                    <div class="barber-stat-card" style="background:#F4F9F6;border-color:rgba(46,158,91,0.2);">
                        <div class="barber-stat-value" style="color:#2E9E5B;" x-text="Number(selectedBarber?.orders_count_completed || 0).toLocaleString('id-ID')"></div>
                        <div class="barber-stat-label">Total Pesanan Cukur Selesai</div>
                    </div>
                </div>
                <div class="barber-detail-card">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px;">
                        <h3 style="margin:0;font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;">Riwayat Pesanan Cukur yang Ditangani</h3>
                        <span class="badge badge-neutral" x-text="barberOrders.length + ' pesanan'"></span>
                    </div>
                    <template x-if="barberOrders.length > 0">
                        <div class="table-container" style="border:1px solid #E5E5E7;border-radius:10px;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>ID Pesanan</th>
                                        <th>Pelanggan</th>
                                        <th>Layanan</th>
                                        <th>Total Biaya</th>
                                        <th>Tanggal &amp; Jam</th>
                                        <th>Status Pesanan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="order in barberOrders" :key="order.id">
                                        <tr>
                                            <td style="font-weight:600;" x-text="'#' + String(order.id).padStart(7, '0')"></td>
                                            <td x-text="order.customer || '—'"></td>
                                            <td style="font-size:13px;" x-text="order.items_summary || 'Layanan Cukur'"></td>
                                            <td style="font-weight:600;" x-text="formatMoney(order.total_price)"></td>
                                            <td style="font-size:12px;color:#6B6E76;" x-text="formatDateTime(order.created_at)"></td>
                                            <td>
                                                <span :class="'badge ' + orderStatusClass(order.status)" x-text="orderStatusLabel(order.status)"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <div x-show="barberOrders.length === 0" style="text-align:center;padding:32px 12px;color:#9A9CA3;font-size:13px;">Belum ada riwayat pesanan cukur.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div x-show="inviteModal.show" class="cukon-modal-backdrop" style="display:none;" @click.self="inviteModal.show = false">
        <div class="cukon-modal-card" style="padding:24px;width:480px;max-width:95vw;max-height:90vh;overflow-y:auto;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;">Tambah Pegawai Barber Baru</h3>
                <button @click="inviteModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form @submit.prevent="inviteBarber">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-input" x-model="inviteForm.name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nomor HP</label>
                    <input type="tel" class="form-input" x-model="inviteForm.phone" placeholder="08xx / 628xx" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span style="font-weight:400;color:#9A9CA3;">(opsional)</span></label>
                    <input type="email" class="form-input" x-model="inviteForm.email">
                </div>
                <div class="form-group">
                    <label class="form-label">Password Awal <span style="font-weight:400;color:#9A9CA3;">(opsional)</span></label>
                    <div style="display:flex;gap:8px;">
                        <div style="position:relative;flex:1;">
                            <input :type="showInvitePassword ? 'text' : 'password'" class="form-input" x-model="inviteForm.password" minlength="6" placeholder="Kosongkan untuk dibuat otomatis" autocomplete="new-password" style="padding-right:42px;">
                            <button type="button" @click="showInvitePassword = !showInvitePassword" :aria-label="showInvitePassword ? 'Sembunyikan password' : 'Tampilkan password'" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:#6B6E76;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:4px;">
                                <template x-if="!showInvitePassword">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </template>
                                <template x-if="showInvitePassword">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 3 18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9"></path><path d="M6.6 6.6C3.6 8.5 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3.4-.6"></path></svg>
                                </template>
                            </button>
                        </div>
                        <button type="button" class="btn btn-secondary" @click="makeRandomPassword()" style="white-space:nowrap;">Buat Acak</button>
                    </div>
                    <div style="font-size:12px;color:#85878D;margin-top:7px;line-height:1.4;">
                        <span style="color:#A9782F;font-weight:600;">Catatan:</span> Jika kolom password dikosongkan dan Anda klik Tambah, sistem akan otomatis membuatkan password acak yang aman.
                    </div>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" @click="inviteModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Menambahkan...' : 'Tambah'"></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Informasi Akun Barber -->
    <div x-show="credentialModal.show" class="cukon-modal-backdrop" style="display:none;z-index:1100;" @click.self="credentialModal.show = false">
        <div class="cukon-modal-card" style="padding:24px;width:480px;max-width:95vw;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;">Informasi Akun Barber</h3>
                <button @click="credentialModal.show = false" aria-label="Tutup" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div style="display:grid;gap:14px;margin-bottom:22px;">
                <div>
                    <div style="font-size:12px;color:#9A9CA3;margin-bottom:4px;">Nama</div>
                    <div style="font-weight:600;" x-text="credentialModal.credentials?.name"></div>
                </div>
                <div>
                    <div style="font-size:12px;color:#9A9CA3;margin-bottom:4px;">No. HP / Email (ID Login)</div>
                    <div style="font-weight:600;" x-text="credentialModal.credentials ? [formatPhoneLocal(credentialModal.credentials.phone), credentialModal.credentials.email].filter(Boolean).join(' / ') : ''"></div>
                </div>
                <div>
                    <div style="font-size:12px;color:#9A9CA3;margin-bottom:4px;">Password Login</div>
                    <div style="font-weight:600;word-break:break-all;" x-text="credentialModal.credentials?.temp_password"></div>
                </div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
                <button type="button" class="btn btn-secondary" @click="credentialModal.show = false">Tutup</button>
                <button type="button" class="btn btn-primary" @click="copyCredentialsForWhatsApp()">Salin Info Akun untuk WhatsApp</button>
            </div>
        </div>
    </div>

    <!-- Modal Kelola Akun Mobile -->
    <div x-show="accountModal.show" class="cukon-modal-backdrop" style="display:none;" @click.self="accountModal.show = false">
        <div class="cukon-modal-card" style="width:480px;max-width:92vw;padding:24px;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;" x-text="'Kelola Akun Mobile: ' + (accountModal.barber ? accountModal.barber.name : '')"></h3>
                <button @click="accountModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitAccountUpdate">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" class="form-input" x-model="accountForm.name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Akses Mobile</label>
                    <input type="email" class="form-input" x-model="accountForm.email" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nomor Telepon (OTP Mobile)</label>
                    <input type="tel" class="form-input" x-model="accountForm.phone" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Reset Password Akun Mobile (Opsional)</label>
                    <div style="position:relative;">
                        <input :type="showAccountPassword ? 'text' : 'password'" 
                               class="form-input" 
                               x-model="accountForm.new_password" 
                               minlength="6"
                               placeholder="Kosongkan jika tidak diubah (min 6 karakter)" 
                               autocomplete="new-password" 
                               style="padding-right:42px;">
                        <button type="button" 
                                @click="showAccountPassword = !showAccountPassword" 
                                :aria-label="showAccountPassword ? 'Sembunyikan password' : 'Tampilkan password'" 
                                style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;color:#6B6E76;cursor:pointer;display:flex;align-items:center;justify-content:center;padding:4px;">
                            <template x-if="!showAccountPassword">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            </template>
                            <template x-if="showAccountPassword">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 3 18 18"></path><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9"></path><path d="M6.6 6.6C3.6 8.5 2 12 2 12s3.6 7 10 7a10 10 0 0 0 3.4-.6"></path></svg>
                            </template>
                        </button>
                    </div>
                    <small style="font-size:11px;color:#9A9CA3;margin-top:4px;display:block;">Kosongkan jika tidak ingin mengubah password akun.</small>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" @click="accountModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Simpan...' : 'Simpan Perubahan'"></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Setor -->
    <div x-show="settleModal.show" class="cukon-modal-backdrop" style="display:none;" @click.self="settleModal.show = false">
        <div class="cukon-modal-card" style="width:480px;max-width:92vw;padding:24px;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;" x-text="'Catat Setoran Kas: ' + (settleModal.barber ? settleModal.barber.name : '')"></h3>
                <button @click="settleModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div style="background:#FDF8ED;border:1px solid #F1DEC0;border-radius:10px;padding:12px 14px;margin-bottom:16px;display:flex;gap:10px;align-items:flex-start;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:1px;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
                <div style="font-size:12px;color:#785215;line-height:1.5;">
                    <strong>Panduan Admin:</strong> Gunakan formulir ini saat pegawai menyerahkan uang tunai pembayaran pelanggan ke kasir/kantor. Saldo kas yang dipegang pegawai akan otomatis berkurang setelah setoran dicatat.
                </div>
            </div>
            <div style="margin-bottom: 16px; font-size: 13px;">
                Kas Dipegang Saat Ini: <strong style="color: #D64545;" x-text="settleModal.barber ? formatMoney(settleModal.barber.outstanding_balance) : 'Rp 0'"></strong>
            </div>
            <form @submit.prevent="submitSettlement">
                <div class="form-group">
                    <label class="form-label">Nominal Setoran</label>
                    <div style="position:relative;display:flex;align-items:center;">
                        <span style="position:absolute;left:14px;font-weight:700;color:#6B6E76;font-size:14px;pointer-events:none;">Rp</span>
                        <input type="text" 
                               inputmode="numeric" 
                               class="form-input" 
                               style="padding-left:42px;font-weight:600;font-size:15px;color:#1A1A1D;"
                               :value="formatInputRupiah(settleForm.amount)" 
                               @input="handleAmountInput($event)"
                               placeholder="0" 
                               required>
                    </div>
                    <div style="font-size:12px;color:#9A9CA3;margin-top:6px;">Maksimal setoran: <span style="font-weight:600;color:#D64545;" x-text="formatMoney(settleModal.barber?.outstanding_balance)"></span></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Metode Pembayaran</label>
                    <select class="form-select" x-model="settleForm.method" required>
                        <option value="cash">Tunai (Cash)</option>
                        <option value="transfer">Transfer Bank / E-Wallet</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan (Opsional)</label>
                    <input type="text" class="form-input" x-model="settleForm.note">
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" @click="settleModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Memproses...' : 'Catat Setoran'"></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('barberManager', () => ({
            barbers: [],
            loading: false,
            searchQuery: '',
            statusFilter: '',
            currentView: 'list',
            selectedBarber: null,
            barberOrders: [],
            loadingDetail: false,
            toast: { show: false, message: '', type: 'success' },
            toastTimeout: null,
            inviteModal: { show: false },
            inviteForm: { name: '', email: '', phone: '', password: '', must_change_password: false },
            showInvitePassword: false,
            credentialModal: { show: false, credentials: null },
            accountModal: { show: false, barber: null },
            accountForm: { id: null, name: '', email: '', phone: '', new_password: '' },
            showAccountPassword: false,
            settleModal: { show: false, barber: null },
            settleForm: { amount: '', method: 'cash', note: '' },

            get filteredBarbers() {
                const query = this.searchQuery.trim().toLowerCase();

                return this.barbers.filter((barber) => {
                    const status = barber.status === 'suspended'
                        ? 'suspended'
                        : (barber.availability_status === 'online' ? 'online' : 'offline');
                    const matchesStatus = !this.statusFilter || status === this.statusFilter;
                    const matchesSearch = !query
                        || String(barber.name || '').toLowerCase().includes(query)
                        || String(barber.phone || '').toLowerCase().includes(query);

                    return matchesStatus && matchesSearch;
                });
            },

            async init() {
                await this.fetchBarbers();
                if (!localStorage.getItem('admin_token')) return;
                const barberId = new URLSearchParams(window.location.search).get('id');
                if (barberId) {
                    const barber = this.barbers.find((item) => String(item.id) === barberId) || { id: barberId };
                    await this.openBarberDetail(barber);
                }
            },

            async fetchBarbers() {
                const token = localStorage.getItem('admin_token');
                if (!token) { window.location.href = '/admin/login'; return; }
                try {
                    const res = await fetch('/api/v1/admin/barbers', {
                        headers: { 'Authorization': `Bearer ${token}` }
                    });
                    if (res.status === 401) { window.location.href = '/admin/login'; return; }
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.barbers = data.data || [];
                    } else {
                        this.showToast(data.message || 'Gagal memuat data barber.', 'error');
                    }
                } catch (e) {
                    this.showToast('Terjadi kesalahan saat memuat data barber.', 'error');
                }
            },

            async openBarberDetail(barber) {
                const token = localStorage.getItem('admin_token');
                if (!token) {
                    window.location.href = '/admin/login';
                    return;
                }

                this.selectedBarber = barber;
                this.currentView = 'detail';
                this.loadingDetail = true;
                this.barberOrders = [];
                const url = new URL(window.location.href);
                url.searchParams.set('id', barber.id);
                window.history.replaceState({}, '', url);
                window.scrollTo({ top: 0, behavior: 'smooth' });

                try {
                    const res = await fetch(`/api/v1/admin/barbers/${barber.id}`, {
                        headers: { 'Authorization': `Bearer ${token}` }
                    });
                    if (res.status === 401) {
                        window.location.href = '/admin/login';
                        return;
                    }
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.selectedBarber = data.data.barber;
                        this.barberOrders = data.data.orders || [];
                    } else {
                        this.showToast(data.message || 'Gagal memuat detail barber.', 'error');
                    }
                } catch (e) {
                    console.error('Fetch barber detail error:', e);
                    this.showToast('Terjadi kesalahan saat memuat detail barber.', 'error');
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

            async toggleStatus(id) {
                const barber = this.barbers.find((item) => String(item.id) === String(id))
                    || (this.selectedBarber && String(this.selectedBarber.id) === String(id) ? this.selectedBarber : null);
                const action = barber?.status === 'suspended' ? 'mengaktifkan kembali' : 'menonaktifkan';
                if (!confirm(`Yakin ingin ${action} barber ini?`)) return;
                const token = localStorage.getItem('admin_token');
                try {
                    const res = await fetch(`/api/v1/admin/barbers/${id}/toggle-status`, {
                        method: 'POST',
                        headers: { 'Authorization': `Bearer ${token}` }
                    });
                    if (res.status === 401) { window.location.href = '/admin/login'; return; }
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.showToast(data.message || 'Status barber berhasil diperbarui.', 'success');
                        await this.fetchBarbers();
                        if (this.currentView === 'detail' && String(this.selectedBarber?.id) === String(id)) {
                            await this.openBarberDetail(this.selectedBarber);
                        }
                    } else {
                        this.showToast(data.message || 'Gagal mengubah status.', 'error');
                    }
                } catch (e) {
                    this.showToast('Gagal mengubah status.', 'error');
                }
            },

            showInviteModal() {
                this.inviteForm = { name: '', email: '', phone: '', password: '', must_change_password: false };
                this.showInvitePassword = false;
                this.inviteModal.show = true;
            },

            makeRandomPassword() {
                const characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
                const randomValues = new Uint32Array(8);
                window.crypto.getRandomValues(randomValues);
                this.inviteForm.password = Array.from(randomValues, (value) => characters[value % characters.length]).join('');
                this.showInvitePassword = true;
            },

            async inviteBarber() {
                this.loading = true;
                const token = localStorage.getItem('admin_token');
                try {
                    const res = await fetch('/api/v1/admin/barbers/invite', {
                        method: 'POST',
                        headers: { 
                            'Authorization': `Bearer ${token}`,
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(this.inviteForm)
                    });
                    if (res.status === 401) { window.location.href = '/admin/login'; return; }
                    const data = await res.json();
                    if (res.ok && data.success && data.data?.temp_password) {
                        this.inviteModal.show = false;
                        this.credentialModal.credentials = {
                            name: data.data.name,
                            phone: this.formatPhoneLocal(data.data.phone),
                            email: data.data.email,
                            temp_password: data.data.temp_password
                        };
                        this.credentialModal.show = true;
                        await this.fetchBarbers();
                    } else if (res.ok && data.success) {
                        this.showToast('Akun dibuat, tetapi informasi login tidak diterima dari server.', 'error');
                        this.inviteModal.show = false;
                        await this.fetchBarbers();
                    } else {
                        const validationMessage = res.status === 422 && data.errors
                            ? Object.values(data.errors).flat()[0]
                            : null;
                        this.showToast(validationMessage || data.message || 'Gagal menambahkan pegawai.', 'error');
                    }
                } catch (e) {
                    this.showToast('Gagal menambahkan pegawai.', 'error');
                } finally {
                    this.loading = false;
                }
            },

            async copyCredentialsForWhatsApp() {
                const credentials = this.credentialModal.credentials;
                if (!credentials) {
                    this.showToast('Informasi akun tidak tersedia untuk disalin.', 'error');
                    return;
                }

                const localPhone = this.formatPhoneLocal(credentials.phone);
                const message = `Halo ${credentials.name}, Akun CUKON Barber Anda telah aktif.\nNo. HP: ${localPhone}\nPassword: ${credentials.temp_password}\nSilakan buka aplikasi Cukon dan login sekarang.`;
                try {
                    await navigator.clipboard.writeText(message);
                    this.showToast('Informasi akun berhasil disalin untuk WhatsApp.', 'success');
                } catch (e) {
                    this.showToast('Gagal menyalin informasi akun. Periksa izin clipboard browser.', 'error');
                }
            },

            showAccountModal(barber) {
                this.accountModal.barber = barber;
                this.showAccountPassword = false;
                this.accountForm = {
                    id: barber.id,
                    name: barber.name,
                    email: barber.email,
                    phone: this.formatPhoneLocal(barber.phone),
                    new_password: ''
                };
                this.accountModal.show = true;
            },

            async submitAccountUpdate() {
                this.loading = true;
                const token = localStorage.getItem('admin_token');
                try {
                    const res = await fetch(`/api/v1/admin/barbers/${this.accountForm.id}`, {
                        method: 'PUT',
                        headers: { 
                            'Authorization': `Bearer ${token}`,
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(this.accountForm)
                    });
                    if (res.status === 401) { window.location.href = '/admin/login'; return; }
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.showToast(data.message || 'Akun mobile barber berhasil diperbarui.', 'success');
                        this.accountModal.show = false;
                        await this.fetchBarbers();
                        if (this.currentView === 'detail' && String(this.selectedBarber?.id) === String(this.accountForm.id)) {
                            await this.openBarberDetail(this.selectedBarber);
                        }
                    } else {
                        this.showToast(data.message || 'Gagal memperbarui akun.', 'error');
                    }
                } catch (e) {
                    this.showToast('Gagal memperbarui akun.', 'error');
                } finally {
                    this.loading = false;
                }
            },

            async deleteBarber(barber) {
                if (!confirm(`Yakin ingin menghapus pegawai ${barber.name}?`)) return;
                const token = localStorage.getItem('admin_token');
                try {
                    const res = await fetch(`/api/v1/admin/barbers/${barber.id}`, {
                        method: 'DELETE',
                        headers: { 'Authorization': `Bearer ${token}` }
                    });
                    if (res.status === 401) { window.location.href = '/admin/login'; return; }
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.showToast(data.message || 'Pegawai barber berhasil dihapus.', 'success');
                        await this.fetchBarbers();
                    } else {
                        this.showToast(data.message || 'Gagal menghapus pegawai.', 'error');
                    }
                } catch (e) {
                    this.showToast('Gagal menghapus pegawai.', 'error');
                }
            },

            showSettleModal(barber) {
                this.settleModal.barber = barber;
                this.settleForm = { amount: Math.round(Number(barber.outstanding_balance) || 0), method: 'cash', note: '' };
                this.settleModal.show = true;
            },

            async submitSettlement() {
                if (this.settleForm.amount <= 0 || this.settleForm.amount > this.settleModal.barber.outstanding_balance) {
                    this.showToast('Nominal setoran tidak valid.', 'error');
                    return;
                }
                this.loading = true;
                const token = localStorage.getItem('admin_token');
                try {
                    const res = await fetch(`/api/v1/admin/barbers/${this.settleModal.barber.id}/fee-settlements`, {
                        method: 'POST',
                        headers: { 
                            'Authorization': `Bearer ${token}`,
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(this.settleForm)
                    });
                    if (res.status === 401) { window.location.href = '/admin/login'; return; }
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.showToast(data.message || 'Setoran berhasil dicatat.', 'success');
                        this.settleModal.show = false;
                        await this.fetchBarbers();
                        if (this.currentView === 'detail' && String(this.selectedBarber?.id) === String(this.settleModal.barber.id)) {
                            await this.openBarberDetail(this.selectedBarber);
                        }
                    } else {
                        this.showToast(data.message || 'Gagal mencatat setoran.', 'error');
                    }
                } catch (e) {
                    this.showToast('Gagal mencatat setoran.', 'error');
                } finally {
                    this.loading = false;
                }
            },

            showToast(message, type = 'success') {
                window.clearTimeout(this.toastTimeout);
                this.toast = { show: true, message, type };
                this.toastTimeout = window.setTimeout(() => {
                    this.toast.show = false;
                }, 4000);
            },

            getInitials(name) {
                return String(name || '')
                    .trim()
                    .split(/\s+/)
                    .filter(Boolean)
                    .slice(0, 2)
                    .map((part) => part.charAt(0).toUpperCase())
                    .join('') || '?';
            },

            formatPhoneLocal(phone) {
                if (!phone) return '-';
                let str = String(phone).replace(/\D/g, '');
                if (str.startsWith('62')) {
                    str = '0' + str.substring(2);
                }
                return str;
            },

            formatInputRupiah(val) {
                if (val === null || val === undefined || val === '') return '';
                const num = typeof val === 'number' ? Math.round(val) : parseInt(String(val).replace(/\D/g, ''), 10);
                return isNaN(num) ? '' : num.toLocaleString('id-ID');
            },

            handleAmountInput(e) {
                const raw = e.target.value.replace(/\D/g, '');
                const num = raw === '' ? 0 : parseInt(raw, 10);
                this.settleForm.amount = num;
                e.target.value = this.formatInputRupiah(num);
            },

            formatMoney(amount) {
                return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
            },

            formatDate(dateString) {
                if (!dateString) return '-';
                return new Date(dateString).toLocaleDateString('id-ID', {
                    day: 'numeric',
                    month: 'short',
                    year: 'numeric'
                });
            },

            formatDateTime(dateString) {
                if (!dateString) return '-';
                const date = new Date(dateString);
                return `${date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })} ${date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}`;
            },

            orderStatusLabel(status) {
                const labels = {
                    searching: 'Mencari Barber',
                    accepted: 'Diterima',
                    on_the_way: 'Menuju Lokasi',
                    in_progress: 'Sedang Cukur',
                    completed: 'Selesai',
                    canceled: 'Dibatalkan'
                };
                return labels[status] || String(status || 'Tidak diketahui');
            },

            orderStatusClass(status) {
                const classes = {
                    searching: 'badge-neutral',
                    accepted: 'badge-neutral',
                    on_the_way: 'badge-neutral',
                    in_progress: 'badge-neutral',
                    completed: 'badge-success',
                    canceled: 'badge-danger'
                };
                return classes[status] || 'badge-neutral';
            }
        }));
    });
</script>
@endsection
