@extends('admin.layout')

@section('title', 'Loyalitas — CUKON Admin')
@section('page-title', 'Riwayat Loyalitas Pelanggan')

@section('content')
<div x-data="loyaltyManager()" x-init="init()">
    <div class="card">
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pelanggan</th>
                            <th>Tipe</th>
                            <th>Poin</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="item in transactions" :key="item.id">
                            <tr>
                                <td style="font-size:13px;color:#6B6E76;" x-text="formatDate(item.created_at)"></td>
                                <td>
                                    <div style="font-weight:600;" x-text="item.customer?.name || '-'"></div>
                                    <div style="font-size:12px;color:#9A9CA3;" x-text="item.customer?.phone || '-'"></div>
                                </td>
                                <td>
                                    <span :class="'badge ' + (item.type === 'earn' ? 'badge-success' : 'badge-warning')" x-text="item.type === 'earn' ? 'Dapat' : 'Tukar'"></span>
                                </td>
                                <td>
                                    <span :style="'font-weight:700;color:' + (item.type === 'earn' ? '#2E9E5B' : '#E08A2E')" x-text="(item.type === 'earn' ? '+' : '') + item.points"></span>
                                </td>
                                <td>
                                    <span x-text="item.description"></span>
                                    <template x-if="item.order">
                                        <span class="badge badge-neutral" style="margin-left:8px;" x-text="'Order: ' + item.order.status"></span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="transactions.length === 0">
                            <td colspan="5" style="text-align:center;color:#9A9CA3;padding:32px;">
                                <div class="empty-state">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                                    <h4>Belum ada riwayat poin</h4>
                                    <p>Data transaksi loyalitas akan muncul di sini.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div x-show="lastPage > 1" style="padding: 16px; display: flex; justify-content: center; gap: 8px; border-top: 1px solid #E5E5E7;">
                <button class="btn btn-secondary btn-sm" @click="changePage(currentPage - 1)" :disabled="currentPage === 1">Sebelumnya</button>
                <span style="font-size:13px; display:flex; align-items:center; font-weight:600;" x-text="'Halaman ' + currentPage + ' dari ' + lastPage"></span>
                <button class="btn btn-secondary btn-sm" @click="changePage(currentPage + 1)" :disabled="currentPage === lastPage">Selanjutnya</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('loyaltyManager', () => ({
            transactions: [],
            currentPage: 1,
            lastPage: 1,

            async init() {
                await this.fetchTransactions();
            },

            async fetchTransactions() {
                const token = localStorage.getItem('admin_token');
                if (!token) { window.location.href = '/admin/login'; return; }
                try {
                    const res = await fetch(`/api/v1/admin/loyalty?per_page=20&page=${this.currentPage}`, {
                        headers: { 'Authorization': `Bearer ${token}` }
                    });
                    if (res.status === 401) { window.location.href = '/admin/login'; return; }
                    const data = await res.json();
                    if (data.success) {
                        this.transactions = data.data.items || [];
                        this.currentPage = data.data.current_page;
                        this.lastPage = data.data.last_page;
                    }
                } catch (e) {
                    console.error('Fetch error:', e);
                }
            },

            async changePage(page) {
                if (page < 1 || page > this.lastPage) return;
                this.currentPage = page;
                await this.fetchTransactions();
            },

            formatDate(dateStr) {
                if (!dateStr) return '-';
                return new Date(dateStr).toLocaleString('id-ID');
            }
        }));
    });
</script>
@endsection
