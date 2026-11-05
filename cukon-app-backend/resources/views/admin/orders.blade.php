@extends('admin.layout')

@section('title', 'Pesanan — CUKON Admin')
@section('page-title', 'Manajemen Pesanan')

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
    @keyframes modalPop {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
    @media (max-width: 600px) {
        .toast-banner { top: 16px; right: 16px; left: 16px; max-width: none; }
    }
</style>
<div x-data="ordersManager()" x-init="init()">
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

    <!-- Filter -->
    <div style="display:flex;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
        <select class="form-select filter-select" x-model="statusFilter" style="width:auto;min-width:160px;">
            <option value="">Semua Status</option>
            <option value="searching">Mencari Barber</option>
            <option value="accepted">Barber Ditugaskan</option>
            <option value="on_the_way">Menuju Lokasi</option>
            <option value="arrived">Tiba di Lokasi</option>
            <option value="in_progress">Sedang Dicukur</option>
            <option value="completed">Selesai</option>
            <option value="canceled">Dibatalkan</option>
        </select>
        <input type="text" class="form-input" x-model="searchQuery" placeholder="Cari ID, nama, atau layanan..." style="width:300px;max-width:100%;min-width:280px;">
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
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
                                <td style="font-weight:600;" x-text="'#' + String(o.id).padStart(7, '0')"></td>
                                <td x-text="o.customer"></td>
                                <td x-html="o.barber || '<span style=\'color:#9A9CA3;\'>—</span>'"></td>
                                <td x-text="o.services"></td>
                                <td style="font-weight:600;" x-text="'Rp ' + Number(o.total).toLocaleString('id-ID')"></td>
                                <td x-html="getStatusBadge(o.status)"></td>
                                <td style="font-size:13px;color:#6B6E76;" x-text="o.time"></td>
                                <td>
                                    <button class="btn btn-secondary btn-sm" @click="viewOrder(o.id)">Detail</button>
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

    <!-- Detail Modal -->
    <div x-show="detailModal.show" class="cukon-modal-backdrop" style="display:none;" @click.self="detailModal.show = false">
        <div class="cukon-modal-card" style="padding:24px;width:600px;max-width:95vw;max-height:90vh;overflow-y:auto;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;" x-text="'Detail Pesanan #' + String(detailModal.order?.id || '').padStart(7, '0')"></h3>
                <button @click="detailModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            
            <template x-if="loadingDetail">
                <div style="text-align:center;padding:20px;color:#9A9CA3;">Memuat detail...</div>
            </template>

            <template x-if="!loadingDetail && detailModal.order">
                <div>
                    <div class="grid-2" style="margin-bottom:20px;">
                        <div>
                            <div style="font-size:12px;color:#9A9CA3;margin-bottom:4px;">Pelanggan</div>
                            <div style="font-weight:600;" x-text="detailModal.order.customer?.name || '-'"></div>
                            <div style="font-size:13px;" x-text="formatPhone(detailModal.order.customer?.phone)"></div>
                        </div>
                        <div>
                            <div style="font-size:12px;color:#9A9CA3;margin-bottom:4px;">Pegawai Barber</div>
                            <div style="font-weight:600;" x-text="detailModal.order.barber?.name || 'Belum ada'"></div>
                            <div style="font-size:13px;" x-text="formatPhone(detailModal.order.barber?.phone)"></div>
                        </div>
                    </div>

                    <div x-show="detailModal.order.address_detail" style="margin-bottom:20px;">
                        <div style="font-size:12px;color:#9A9CA3;margin-bottom:4px;">Alamat / Catatan Pesanan</div>
                        <div style="font-size:13px;white-space:pre-line;" x-text="detailModal.order.address_detail"></div>
                    </div>

                    <div style="margin-bottom:20px;">
                        <h4 style="font-size:14px;font-weight:600;margin-bottom:8px;">Layanan Dipesan</h4>
                        <div style="border:1px solid #E5E5E7;border-radius:8px;padding:12px;">
                            <template x-for="item in (detailModal.order.items || [])" :key="item.id">
                                <div style="display:flex;justify-content:space-between;gap:12px;padding:6px 0;">
                                    <span style="font-size:13px;" x-text="item.service_name || 'Layanan'"></span>
                                    <span style="font-size:13px;font-weight:600;white-space:nowrap;" x-text="formatMoney(item.price_at_order)"></span>
                                </div>
                            </template>
                            <template x-if="!detailModal.order.items || detailModal.order.items.length === 0">
                                <div style="font-size:13px;color:#9A9CA3;">Tidak ada rincian layanan.</div>
                            </template>
                        </div>
                    </div>

                    <div style="margin-bottom:20px;background:#F7F7F8;padding:12px;border-radius:8px;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                            <span style="font-size:13px;">Metode Pembayaran</span>
                            <span style="font-weight:600;" x-text="getPaymentMethodLabel(detailModal.order.payment_method)"></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                            <span style="font-size:13px;">Subtotal Layanan</span>
                            <span style="font-weight:600;" x-text="formatMoney(detailModal.order.service_price_subtotal)"></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
                            <span style="font-size:13px;">Biaya Perjalanan</span>
                            <span style="font-weight:600;" x-text="formatMoney(detailModal.order.travel_fee)"></span>
                        </div>
                        <div style="display:flex;justify-content:space-between;border-top:1px solid #E5E5E7;padding-top:8px;">
                            <span style="font-size:13px;font-weight:600;">Total</span>
                            <span style="font-weight:700;color:#B8862E;" x-text="formatMoney(detailModal.order.total_price)"></span>
                        </div>
                    </div>

                    <div style="margin-bottom:20px;">
                        <h4 style="font-size:14px;font-weight:600;margin-bottom:8px;">Riwayat Status Pesanan</h4>
                        <div style="border-left:2px solid #E5E5E7;margin-left:8px;padding-left:16px;">
                            <template x-for="log in detailModal.order.status_logs" :key="log.id">
                                <div style="margin-bottom:12px;position:relative;">
                                    <div style="position:absolute;left:-23px;top:2px;width:12px;height:12px;border-radius:50%;background:#B8862E;border:2px solid #FFFFFF;"></div>
                                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                        <span x-html="getStatusBadge(log.to_status || log.from_status)"></span>
                                        <span style="font-size:13px;font-weight:600;" x-text="getStatusDescription(log.to_status || log.from_status)"></span>
                                    </div>
                                    <div style="font-size:11px;color:#9A9CA3;margin-top:4px;" x-text="formatDate(log.created_at)"></div>
                                    <div style="font-size:12px;margin-top:2px;" x-text="log.note || ''"></div>
                                </div>
                            </template>
                            <template x-if="!detailModal.order.status_logs || detailModal.order.status_logs.length === 0">
                                <div style="font-size:13px;color:#9A9CA3;">Belum ada riwayat status.</div>
                            </template>
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;justify-content:flex-end;border-top:1px solid #E5E5E7;padding-top:16px;">
                        <button type="button" class="btn btn-secondary" @click="detailModal.show = false">Tutup</button>
                        <template x-if="detailModal.order.status === 'searching' && !detailModal.order.barber_id">
                            <button type="button" class="btn btn-primary" style="background:#B8862E;border-color:#B8862E;color:#FFFFFF;" @click="openReassignModal()">Tugaskan Barber</button>
                        </template>
                        <template x-if="detailModal.order.status === 'searching' && detailModal.order.barber_id">
                            <span style="font-size:12px;font-weight:600;color:#B8862E;padding:6px 12px;background:#FDF8ED;border-radius:8px;border:1px solid #F1DEC0;">
                                Menunggu Konfirmasi Barber
                            </span>
                        </template>
                        <template x-if="!['completed', 'canceled', 'expired'].includes(detailModal.order.status)">
                            <button type="button" class="btn btn-danger" @click="cancelOrder(detailModal.order.id)">Batalkan Pesanan</button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Reassign Modal -->
    <div x-show="reassignModal.show" class="cukon-modal-backdrop" style="display:none;" @click.self="closeReassignModal()">
        <div class="cukon-modal-card" style="padding:24px;width:400px;max-width:90vw;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;">Tugaskan Barber</h3>
                <button @click="closeReassignModal()" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitReassign">
                <div class="form-group">
                    <label class="form-label">Pilih Pegawai Barber Baru</label>
                    <select class="form-select" x-model="reassignForm.barber_id" required>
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
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" @click="closeReassignModal()">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loadingReassign">Tugaskan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('ordersManager', () => ({
        orders: [],
        statusFilter: '',
        searchQuery: '',
        
        detailModal: { show: false, order: null },
        loadingDetail: false,
        toast: { show: false, message: '', type: 'success' },
        toastTimeout: null,
        
        reassignModal: { show: false },
        reassignForm: { barber_id: '' },
        loadingReassign: false,
        barbers: [],
        silentSyncTimer: null,
        silentSyncInFlight: false,

        async init() {
            await this.fetchOrders();
            this.listenEcho();
            this.fetchBarbers();
            this.silentSyncTimer = window.setInterval(() => {
                this.fetchOrdersSilent();
            }, 8000);
        },

        destroy() {
            window.clearInterval(this.silentSyncTimer);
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
                    this.orders = (data.data.orders || []).map(o => this.formatOrderSummary(o));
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

                const freshOrders = (data.data.orders || []).map(order =>
                    this.formatOrderSummary(order)
                );
                this.orders.splice(0, this.orders.length, ...freshOrders);

                const modalOrder = this.detailModal.order;
                if ((this.detailModal.show || this.reassignModal.show) && modalOrder?.id) {
                    const detailResponse = await window.adminFetch(
                        '/api/v1/admin/orders/' + modalOrder.id,
                        { headers: { 'Authorization': 'Bearer ' + token } }
                    );
                    if (detailResponse.ok) {
                        const detailData = await detailResponse.json();
                        if (
                            detailData.success &&
                            detailData.data &&
                            String(detailData.data.id) === String(modalOrder.id)
                        ) {
                            Object.assign(modalOrder, detailData.data);
                        }
                    }
                }
            } catch (e) {
                console.debug('Silent orders sync failed:', e);
            } finally {
                this.silentSyncInFlight = false;
            }
        },
        
        async fetchBarbers() {
            const token = localStorage.getItem('admin_token');
            try {
                const res = await fetch('/api/v1/admin/barbers', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await res.json();
                if (data.success) this.barbers = data.data || [];
            } catch (e) {}
        },

        formatOrderSummary(o) {
            return {
                id: o.id,
                customer: o.customer?.name || '-',
                barber: o.barber?.name || null,
                services: (o.items || []).map(i => i.service_name || '').join(', '),
                total: o.total_price || 0,
                status: o.status,
                time: this.formatDate(o.created_at) || '-',
            };
        },

        listenEcho() {
            if (window.Echo) {
                window.Echo.private('admin.dashboard')
                    .listen('OrderCreated', () => {
                        this.fetchOrdersSilent();
                    })
                    .listen('OrderStatusUpdated', () => {
                        this.fetchOrdersSilent();
                    });
            }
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
        
        async viewOrder(id) {
            this.detailModal.show = true;
            this.loadingDetail = true;
            this.detailModal.order = null;
            const token = localStorage.getItem('admin_token');
            try {
                const res = await window.adminFetch('/api/v1/admin/orders/' + id, {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                const data = await res.json();
                if (data.success) {
                    this.detailModal.order = data.data;
                }
            } catch(e) {
                this.showToast('Gagal memuat detail pesanan.', 'error');
            } finally {
                this.loadingDetail = false;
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
                    this.detailModal.show = false;
                    await this.fetchOrders();
                } else {
                    this.showToast(data.message || 'Gagal membatalkan pesanan.', 'error');
                }
            } catch(e) {
                this.showToast('Terjadi kesalahan koneksi atau server.', 'error');
            }
        },

        async openReassignModal() {
            await this.fetchBarbers();
            this.reassignForm.barber_id = '';
            this.detailModal.show = false;
            this.reassignModal.show = true;
        },

        closeReassignModal() {
            this.reassignModal.show = false;
            this.detailModal.show = true;
        },

        async submitReassign() {
            if(!this.reassignForm.barber_id) return;
            const selectedBarber = this.barbers.find(b => String(b.id) === String(this.reassignForm.barber_id));
            if (selectedBarber && selectedBarber.availability_status !== 'online') {
                const errorMsg = this.barbers.length > 1
                    ? `Barber ${selectedBarber.name} sedang offline dan tidak dapat ditugaskan, Silahkan pilh Barber lain yang sedang Online.`
                    : `Barber ${selectedBarber.name} sedang offline dan tidak dapat ditugaskan.`;
                this.showToast(errorMsg, 'error');
                return;
            }
            this.loadingReassign = true;
            const token = localStorage.getItem('admin_token');
            try {
                const res = await window.adminFetch('/api/v1/admin/orders/' + this.detailModal.order.id + '/reassign', {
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
                    this.showToast(data.message || 'Pesanan berhasil di-reassign.', 'success');
                    this.reassignModal.show = false;
                    this.detailModal.show = false;
                    await this.fetchOrders();
                } else {
                    this.showToast(data.message || 'Gagal reassign pesanan.', 'error');
                }
            } catch(e) {
                this.showToast('Terjadi kesalahan koneksi atau server.', 'error');
            } finally {
                this.loadingReassign = false;
            }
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
            let p = String(phone).trim();
            if (p.startsWith('+62')) p = '0' + p.slice(3);
            else if (p.startsWith('62')) p = '0' + p.slice(2);
            return p;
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
