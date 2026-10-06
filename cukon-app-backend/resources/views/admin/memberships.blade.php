@extends('admin.layout')

@section('title', 'CUKON Club (VIP) — CUKON Admin')
@section('page-title', 'Manajemen CUKON Club VIP Membership')

@section('content')
<div x-data="membershipsApp()" x-init="initData()" class="space-y-8">

    <!-- Section 1: Paket Membership -->
    <div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <div>
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:18px;font-weight:700;color:#1A1A1D;">Paket Membership VIP</h3>
                <p style="font-size:13px;color:#9A9CA3;margin-top:2px;">Atur harga dan keuntungan berlangganan untuk pelanggan CUKON Club.</p>
            </div>
            <button class="btn btn-primary" @click="openAddModal()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
                Tambah Paket
            </button>
        </div>

        <div class="grid-2" style="display:grid;grid-template-columns:repeat(auto-fit, minmax(320px, 1fr));gap:20px;">
            <template x-for="pkg in memberships" :key="pkg.id">
                <div class="card" style="position:relative;overflow:hidden;border-top:4px solid #B8862E;padding:24px;background:#FFFFFF;border-radius:16px;box-shadow:0 2px 12px rgba(0,0,0,0.04);">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <div style="width:44px;height:44px;border-radius:12px;background:#FBF3E3;color:#B8862E;display:flex;align-items:center;justify-content:center;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                            </div>
                            <div>
                                <h4 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:700;color:#1A1A1D;" x-text="pkg.name"></h4>
                                <span class="badge" :class="pkg.is_active ? 'badge-success' : 'badge-danger'" x-text="pkg.is_active ? 'Aktif' : 'Nonaktif'"></span>
                            </div>
                        </div>
                        <div style="display:flex;gap:8px;">
                            <button class="btn btn-secondary btn-sm" @click="openEditModal(pkg)" title="Edit">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
                            </button>
                            <button class="btn btn-sm" :class="pkg.is_active ? 'btn-danger' : 'btn-primary'" @click="toggleStatus(pkg)" x-text="pkg.is_active ? 'Nonaktifkan' : 'Aktifkan'"></button>
                        </div>
                    </div>

                    <div style="margin-bottom:20px;">
                        <div style="font-size:24px;font-weight:700;color:#1A1A1D;font-family:'Plus Jakarta Sans',sans-serif;">
                            Rp <span x-text="formatNumber(pkg.price)"></span>
                            <span style="font-size:13px;font-weight:500;color:#9A9CA3;">/ <span x-text="pkg.duration_days"></span> hari</span>
                        </div>
                        <p style="font-size:13px;color:#6B6E76;margin-top:8px;line-height:1.5;" x-text="pkg.description || 'Tidak ada deskripsi'"></p>
                    </div>

                    <div style="border-top:1px solid #E5E5E7;padding-top:16px;display:flex;flex-direction:column;gap:8px;">
                        <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:#1A1A1D;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                            <span>Gratis Biaya Transport: <strong x-text="pkg.free_travel_fee ? 'Ya' : 'Tidak'"></strong></span>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:#1A1A1D;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                            <span>Diskon Layanan: <strong x-text="pkg.discount_percentage + '%'"></strong></span>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Section 2: Daftar Pelanggan VIP Aktif -->
    <div style="margin-top:32px;">
        <div style="margin-bottom:16px;">
            <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:18px;font-weight:700;color:#1A1A1D;">Pelanggan VIP Aktif</h3>
            <p style="font-size:13px;color:#9A9CA3;margin-top:2px;">Daftar pelanggan yang saat ini sedang berlangganan CUKON Club VIP.</p>
        </div>

        <div class="card">
            <div class="card-body" style="padding:0;">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Paket</th>
                                <th>Harga Dibayar</th>
                                <th>Tanggal Mulai</th>
                                <th>Berlaku Hingga</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="subscribers.length === 0">
                                <tr>
                                    <td colspan="6" style="text-align:center;color:#9A9CA3;padding:32px;">
                                        <div class="empty-state">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/></svg>
                                            <h4>Belum ada pelanggan VIP aktif</h4>
                                            <p>Saat ini belum ada pengguna yang mendaftar membership VIP.</p>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                            <template x-for="sub in subscribers" :key="sub.id">
                                <tr>
                                    <td>
                                        <div style="font-weight:600;color:#1A1A1D;" x-text="sub.user ? sub.user.name : 'Unknown'"></div>
                                        <div style="font-size:12px;color:#9A9CA3;" x-text="sub.user ? sub.user.email : ''"></div>
                                    </td>
                                    <td>
                                        <span class="badge badge-warning" style="background:#FBF3E3;color:#B8862E;font-weight:600;" x-text="sub.membership ? sub.membership.name : '-'"></span>
                                    </td>
                                    <td style="font-weight:600;">Rp <span x-text="formatNumber(sub.price_paid)"></span></td>
                                    <td x-text="formatDate(sub.started_at)"></td>
                                    <td x-text="formatDate(sub.expires_at)"></td>
                                    <td>
                                        <span class="badge badge-success">Aktif</span>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah/Edit Paket -->
    <div x-show="showModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.3);z-index:100;align-items:center;justify-content:center;" :style="showModal ? 'display:flex;' : 'display:none;'" @click.self="showModal = false">
        <div style="background:#FFFFFF;border-radius:12px;padding:24px;width:480px;max-width:90vw;max-height:90vh;overflow-y:auto;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;color:#1A1A1D;" x-text="isEditing ? 'Edit Paket VIP' : 'Tambah Paket VIP'"></h3>
                <button @click="showModal = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form @submit.prevent="savePackage()">
                <div class="form-group">
                    <label class="form-label">Nama Paket</label>
                    <input type="text" class="form-input" x-model="form.name" placeholder="Mis: CUKON Gold VIP Club" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea class="form-input" x-model="form.description" rows="2" placeholder="Keuntungan paket..."></textarea>
                </div>

                <div class="grid-2" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Harga (Rp)</label>
                        <input type="number" class="form-input" x-model="form.price" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Durasi (Hari)</label>
                        <input type="number" class="form-input" x-model="form.duration_days" min="1" required>
                    </div>
                </div>

                <div class="grid-2" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label class="form-label">Diskon Layanan (%)</label>
                        <input type="number" class="form-input" x-model="form.discount_percentage" min="0" max="100" required>
                    </div>
                    <div class="form-group" style="display:flex;align-items:center;padding-top:20px;">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                            <input type="checkbox" x-model="form.free_travel_fee">
                            <span class="form-label" style="margin:0;">Gratis Biaya Transport</span>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" x-model="form.is_active">
                        <span class="form-label" style="margin:0;">Aktifkan Paket</span>
                    </label>
                </div>

                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" @click="showModal = false">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
function membershipsApp() {
    return {
        memberships: [],
        subscribers: [],
        showModal: false,
        isEditing: false,
        form: {
            id: null,
            name: '',
            description: '',
            price: 0,
            duration_days: 30,
            discount_percentage: 0,
            free_travel_fee: true,
            is_active: true,
            badge_icon: 'crown'
        },
        async initData() {
            await this.fetchMemberships();
            await this.fetchSubscribers();
        },
        async fetchMemberships() {
            const token = localStorage.getItem('admin_token');
            if (!token) { window.location.href = '/admin/login'; return; }
            try {
                const res = await fetch('/api/v1/admin/memberships', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) {
                    this.memberships = data.data || [];
                }
            } catch (e) {
                console.error('Error fetching memberships:', e);
            }
        },
        async fetchSubscribers() {
            const token = localStorage.getItem('admin_token');
            if (!token) return;
            try {
                const res = await fetch('/api/v1/admin/memberships/subscribers', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) {
                    this.subscribers = data.data || [];
                }
            } catch (e) {
                console.error('Error fetching subscribers:', e);
            }
        },
        openAddModal() {
            this.isEditing = false;
            this.form = { id: null, name: '', description: '', price: 79000, duration_days: 30, discount_percentage: 0, free_travel_fee: true, is_active: true, badge_icon: 'crown' };
            this.showModal = true;
        },
        openEditModal(pkg) {
            this.isEditing = true;
            this.form = { ...pkg, price: parseFloat(pkg.price) };
            this.showModal = true;
        },
        async savePackage() {
            const token = localStorage.getItem('admin_token');
            const url = this.isEditing ? `/api/v1/admin/memberships/${this.form.id}` : '/api/v1/admin/memberships';
            const method = this.isEditing ? 'PUT' : 'POST';
            try {
                const res = await fetch(url, {
                    method: method,
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(this.form)
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) {
                    this.showModal = false;
                    await this.fetchMemberships();
                } else {
                    alert(data.message || 'Gagal menyimpan paket');
                }
            } catch (e) {
                console.error('Error saving package:', e);
                alert('Terjadi kesalahan sistem');
            }
        },
        async toggleStatus(pkg) {
            const token = localStorage.getItem('admin_token');
            try {
                const res = await fetch(`/api/v1/admin/memberships/${pkg.id}`, {
                    method: 'PUT',
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ ...pkg, is_active: !pkg.is_active })
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) {
                    await this.fetchMemberships();
                } else {
                    alert(data.message || 'Gagal merubah status');
                }
            } catch (e) {
                console.error('Error toggling status:', e);
            }
        },
        formatNumber(num) {
            if (!num && num !== 0) return '0';
            return parseInt(num).toLocaleString('id-ID');
        },
        formatDate(dateStr) {
            if (!dateStr) return '-';
            const d = new Date(dateStr);
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        }
    };
}
</script>
@endsection
