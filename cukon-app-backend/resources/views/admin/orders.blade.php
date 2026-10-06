@extends('admin.layout')

@section('title', 'Pesanan — CUKON Admin')
@section('page-title', 'Monitoring Pesanan')

@section('content')
<div x-data="ordersManager()" x-init="init()">
    <!-- Filter -->
    <div style="display:flex;gap:12px;margin-bottom:16px;flex-wrap:wrap;">
        <select class="form-select" x-model="statusFilter" style="width:auto;min-width:160px;">
            <option value="">Semua Status</option>
            <option value="searching">Mencari</option>
            <option value="accepted">Diterima</option>
            <option value="on_the_way">Menuju Lokasi</option>
            <option value="in_progress">Sedang Cukur</option>
            <option value="completed">Selesai</option>
            <option value="canceled">Dibatalkan</option>
        </select>
        <input type="text" class="form-input" x-model="searchQuery" placeholder="Cari pelanggan/barber..." style="width:auto;min-width:240px;">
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
                                <td style="font-weight:600;" x-text="'#' + o.id"></td>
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
    <div x-show="detailModal.show" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.3);z-index:100;align-items:center;justify-content:center;" @click="detailModal.show = false">
        <div style="background:#FFFFFF;border-radius:12px;padding:24px;width:600px;max-width:95vw;max-height:90vh;overflow-y:auto;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;" x-text="'Detail Pesanan #' + (detailModal.order?.id || '')"></h3>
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
                            <div style="font-size:13px;" x-text="detailModal.order.customer?.phone || '-'"></div>
                        </div>
                        <div>
                            <div style="font-size:12px;color:#9A9CA3;margin-bottom:4px;">Pegawai Barber</div>
                            <div style="font-weight:600;" x-text="detailModal.order.barber?.name || 'Belum ada'"></div>
                            <div style="font-size:13px;" x-text="detailModal.order.barber?.phone || '-'"></div>
                        </div>
                    </div>

                    <div style="margin-bottom:20px;">
                        <div style="font-size:12px;color:#9A9CA3;margin-bottom:4px;">Alamat</div>
                        <div style="font-size:13px;" x-text="detailModal.order.address_detail"></div>
                    </div>

                    <div style="margin-bottom:20px;background:#F7F7F8;padding:12px;border-radius:8px;">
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
                        <h4 style="font-size:14px;font-weight:600;margin-bottom:8px;">Timeline Status</h4>
                        <div style="border-left:2px solid #E5E5E7;margin-left:8px;padding-left:16px;">
                            <template x-for="log in detailModal.order.status_logs" :key="log.id">
                                <div style="margin-bottom:12px;position:relative;">
                                    <div style="position:absolute;left:-23px;top:2px;width:12px;height:12px;border-radius:50%;background:#B8862E;border:2px solid #FFFFFF;"></div>
                                    <div style="font-size:13px;font-weight:600;" x-text="log.from_status + ' → ' + log.to_status"></div>
                                    <div style="font-size:11px;color:#9A9CA3;" x-text="formatDate(log.created_at)"></div>
                                    <div style="font-size:12px;margin-top:2px;" x-text="log.note || ''"></div>
                                </div>
                            </template>
                            <template x-if="!detailModal.order.status_logs || detailModal.order.status_logs.length === 0">
                                <div style="font-size:13px;color:#9A9CA3;">Belum ada log.</div>
                            </template>
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;justify-content:flex-end;border-top:1px solid #E5E5E7;padding-top:16px;">
                        <button type="button" class="btn btn-secondary" @click="detailModal.show = false">Tutup</button>
                        <template x-if="['searching', 'accepted'].includes(detailModal.order.status)">
                            <button type="button" class="btn btn-primary" @click="openReassignModal()">Reassign Barber</button>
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
    <div x-show="reassignModal.show" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.3);z-index:110;align-items:center;justify-content:center;" @click="reassignModal.show = false">
        <div style="background:#FFFFFF;border-radius:12px;padding:24px;width:400px;max-width:90vw;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;">Reassign Pesanan</h3>
                <button @click="reassignModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form @submit.prevent="submitReassign">
                <div class="form-group">
                    <label class="form-label">Pilih Pegawai Barber Baru</label>
                    <select class="form-select" x-model="reassignForm.barber_id" required>
                        <option value="">-- Pilih Barber --</option>
                        <template x-for="b in barbers" :key="b.id">
                            <option :value="b.id" x-text="b.name + ' (' + (b.availability_status === 'online' ? 'Online' : 'Offline') + ')'"></option>
                        </template>
                    </select>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" @click="reassignModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loadingReassign">Reassign</button>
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
        
        reassignModal: { show: false },
        reassignForm: { barber_id: '' },
        loadingReassign: false,
        barbers: [],

        async init() {
            await this.fetchOrders();
            this.listenEcho();
            this.fetchBarbers();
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
                time: o.created_at ? new Date(o.created_at).toLocaleString('id-ID') : '-',
            };
        },

        listenEcho() {
            if (window.Echo) {
                window.Echo.private('admin.dashboard')
                    .listen('OrderCreated', () => {
                        this.fetchOrders();
                    })
                    .listen('OrderStatusUpdated', () => {
                        this.fetchOrders();
                    });
            }
        },

        get filteredOrders() {
            return this.orders.filter(o => {
                if (this.statusFilter && o.status !== this.statusFilter) return false;
                if (this.searchQuery) {
                    const search = this.searchQuery.toLowerCase();
                    const match = (o.customer + ' ' + (o.barber || '')).toLowerCase().includes(search);
                    if (!match) return false;
                }
                return true;
            });
        },

        getStatusBadge(status) {
            const map = {
                'searching': '<span class="badge badge-warning">Mencari</span>',
                'accepted': '<span class="badge badge-progress">Diterima</span>',
                'on_the_way': '<span class="badge badge-progress">Menuju</span>',
                'in_progress': '<span class="badge badge-progress">Cukur</span>',
                'completed': '<span class="badge badge-success">Selesai</span>',
                'canceled': '<span class="badge badge-danger">Dibatalkan</span>',
            };
            return map[status] || '<span class="badge badge-neutral">' + status + '</span>';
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
                alert('Gagal memuat detail.');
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
                if(data.success) {
                    alert('Pesanan dibatalkan.');
                    this.detailModal.show = false;
                    this.fetchOrders();
                } else {
                    alert(data.message || 'Gagal membatalkan');
                }
            } catch(e) {
                alert('Terjadi kesalahan.');
            }
        },

        openReassignModal() {
            this.reassignForm.barber_id = '';
            this.reassignModal.show = true;
        },

        async submitReassign() {
            if(!this.reassignForm.barber_id) return;
            this.loadingReassign = true;
            const token = localStorage.getItem('admin_token');
            try {
                const res = await window.adminFetch('/api/v1/admin/orders/' + this.detailModal.order.id + '/reassign', {
                    method: 'POST',
                    headers: { 
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(this.reassignForm)
                });
                const data = await res.json();
                if(data.success) {
                    alert('Pesanan berhasil di-reassign.');
                    this.reassignModal.show = false;
                    this.detailModal.show = false;
                    this.fetchOrders();
                } else {
                    alert(data.message || 'Gagal reassign');
                }
            } catch(e) {
                alert('Terjadi kesalahan.');
            } finally {
                this.loadingReassign = false;
            }
        },

        formatMoney(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        },
        
        formatDate(dateStr) {
            if(!dateStr) return '';
            return new Date(dateStr).toLocaleString('id-ID');
        }
    }));
});
</script>
@endsection
