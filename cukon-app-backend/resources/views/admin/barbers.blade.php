@extends('admin.layout')

@section('title', 'Pegawai Barber — CUKON Admin')
@section('page-title', 'Manajemen Pegawai Barber')

@section('content')
<div x-data="barberManager()" x-init="init()">
    <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
        <button class="btn btn-primary" @click="showInviteModal()">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
            Tambah Barber
        </button>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email & Telepon</th>
                            <th>Status</th>
                            <th>Fee Rate</th>
                            <th>Outstanding (Utang)</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="b in barbers" :key="b.id">
                            <tr>
                                <td style="font-weight:600;" x-text="b.name"></td>
                                <td>
                                    <div x-text="b.email"></div>
                                    <div style="font-size:12px;color:#9A9CA3;" x-text="b.phone || '-'"></div>
                                </td>
                                <td>
                                    <span :class="'badge ' + (b.status === 'suspended' ? 'badge-danger' : (b.availability_status === 'online' ? 'badge-success' : 'badge-neutral'))" 
                                          x-text="b.status === 'suspended' ? 'Suspended' : (b.availability_status === 'online' ? 'Online' : 'Offline')"></span>
                                </td>
                                <td x-text="b.platform_fee_rate !== null && b.platform_fee_rate !== undefined ? (b.platform_fee_rate * 100) + '%' : '20%'"></td>
                                <td :style="'font-weight:600;color:' + (b.outstanding_balance > 0 ? '#D64545' : '#2E9E5B')" 
                                    x-text="formatMoney(b.outstanding_balance)"></td>
                                <td x-data="{ openMenu: false, mx: 0, my: 0 }">
                                    <button class="btn btn-secondary btn-sm" @click="const r=$event.currentTarget.getBoundingClientRect(); mx=r.right-188; my=r.bottom+4; openMenu=!openMenu" @click.outside="openMenu = false" style="padding:5px 8px;display:inline-flex;align-items:center;justify-content:center;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                    </button>
                                    <div x-show="openMenu" 
                                         x-transition
                                         :style="{ position: 'fixed', left: mx + 'px', top: my + 'px', background: '#FFFFFF', border: '1px solid #E5E5E7', borderRadius: '8px', boxShadow: '0 4px 16px rgba(0,0,0,0.12)', zIndex: 9999, minWidth: '188px', padding: '4px 0' }">
                                        
                                        <button @click="openMenu = false; showSettleModal(b)" 
                                                :disabled="b.outstanding_balance <= 0"
                                                :style="b.outstanding_balance <= 0 ? 'opacity:0.5;cursor:not-allowed;' : ''"
                                                style="width:100%;background:none;border:none;text-align:left;padding:8px 14px;font-size:13px;color:#1A1A1D;cursor:pointer;display:flex;align-items:center;gap:8px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                                            <span>Setor Fee</span>
                                        </button>

                                        <button @click="openMenu = false; showAccountModal(b)" 
                                                style="width:100%;background:none;border:none;text-align:left;padding:8px 14px;font-size:13px;color:#1A1A1D;cursor:pointer;display:flex;align-items:center;gap:8px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="20" x="5" y="2" rx="2" ry="2"/><line x1="12" x2="12.01" y1="18" y2="18"/></svg>
                                            <span>Kelola Akun Mobile</span>
                                        </button>

                                        <button @click="openMenu = false; toggleStatus(b.id)" 
                                                style="width:100%;background:none;border:none;text-align:left;padding:8px 14px;font-size:13px;color:#1A1A1D;cursor:pointer;display:flex;align-items:center;gap:8px;">
                                            <template x-if="b.status === 'suspended'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                            </template>
                                            <template x-if="b.status !== 'suspended'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="10" x2="10" y1="15" y2="9"/><line x1="14" x2="14" y1="15" y2="9"/></svg>
                                            </template>
                                            <span x-text="b.status === 'suspended' ? 'Aktifkan Pegawai' : 'Suspend Pegawai'"></span>
                                        </button>

                                        <button @click="openMenu = false; deleteBarber(b)" 
                                                style="width:100%;background:none;border:none;text-align:left;padding:8px 14px;font-size:13px;color:#D64545;cursor:pointer;display:flex;align-items:center;gap:8px;border-top:1px solid #F0F0F2;margin-top:4px;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>
                                            <span>Hapus Pegawai</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="barbers.length === 0">
                            <td colspan="6" style="text-align:center;color:#9A9CA3;padding:32px;">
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

    <!-- Modal Tambah -->
    <div x-show="inviteModal.show" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.3);z-index:100;align-items:center;justify-content:center;" @click="inviteModal.show = false">
        <div style="background:#FFFFFF;border-radius:12px;padding:24px;width:480px;max-width:90vw;" @click.stop>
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
                    <label class="form-label">Email</label>
                    <input type="email" class="form-input" x-model="inviteForm.email" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nomor Telepon</label>
                    <input type="tel" class="form-input" x-model="inviteForm.phone" required>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" @click="inviteModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Menambahkan...' : 'Tambah'"></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Kelola Akun Mobile -->
    <div x-show="accountModal.show" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.3);z-index:100;align-items:center;justify-content:center;" @click="accountModal.show = false">
        <div style="background:#FFFFFF;border-radius:12px;padding:24px;width:480px;max-width:90vw;" @click.stop>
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
                    <label class="form-label">Platform Fee Rate (contoh: 0.20 untuk 20%)</label>
                    <input type="number" step="0.01" min="0" max="1" class="form-input" x-model.number="accountForm.platform_fee_rate">
                </div>
                <div class="form-group">
                    <label class="form-label">Reset Password Akun Mobile (Opsional)</label>
                    <input type="password" class="form-input" x-model="accountForm.new_password" placeholder="Kosongkan jika tidak diubah (min 6 karakter)">
                    <small style="font-size:11px;color:#9A9CA3;margin-top:4px;display:block;">Jika diisi, pegawai akan diminta ganti password saat login di HP.</small>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" @click="accountModal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Simpan...' : 'Simpan Perubahan'"></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Setor -->
    <div x-show="settleModal.show" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.3);z-index:100;align-items:center;justify-content:center;" @click="settleModal.show = false">
        <div style="background:#FFFFFF;border-radius:12px;padding:24px;width:480px;max-width:90vw;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;" x-text="'Setor Fee: ' + (settleModal.barber ? settleModal.barber.name : '')"></h3>
                <button @click="settleModal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div style="margin-bottom: 16px; font-size: 13px;">
                Utang Saat Ini: <strong style="color: #D64545;" x-text="settleModal.barber ? formatMoney(settleModal.barber.outstanding_balance) : 'Rp 0'"></strong>
            </div>
            <form @submit.prevent="submitSettlement">
                <div class="form-group">
                    <label class="form-label">Nominal Setoran (Rp)</label>
                    <input type="number" class="form-input" x-model.number="settleForm.amount" min="1" :max="settleModal.barber ? settleModal.barber.outstanding_balance : 0" required>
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
            inviteModal: { show: false },
            inviteForm: { name: '', email: '', phone: '' },
            accountModal: { show: false, barber: null },
            accountForm: { id: null, name: '', email: '', phone: '', platform_fee_rate: 0.20, new_password: '' },
            settleModal: { show: false, barber: null },
            settleForm: { amount: '', method: 'cash', note: '' },

            async init() {
                await this.fetchBarbers();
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
                    if (data.success) {
                        this.barbers = data.data || [];
                    }
                } catch (e) {
                    console.error('Fetch error:', e);
                }
            },

            async toggleStatus(id) {
                if (!confirm('Yakin ingin mengubah status suspend pegawai ini?')) return;
                const token = localStorage.getItem('admin_token');
                try {
                    const res = await fetch(`/api/v1/admin/barbers/${id}/toggle-status`, {
                        method: 'POST',
                        headers: { 'Authorization': `Bearer ${token}` }
                    });
                    if (res.status === 401) { window.location.href = '/admin/login'; return; }
                    if (res.ok) {
                        await this.fetchBarbers();
                    }
                } catch (e) {
                    alert('Gagal mengubah status.');
                }
            },

            showInviteModal() {
                this.inviteForm = { name: '', email: '', phone: '' };
                this.inviteModal.show = true;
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
                    if (res.ok && data.success) {
                        alert('Pegawai Barber berhasil ditambahkan!\n\nEmail/HP: ' + (this.inviteForm.email || this.inviteForm.phone) + '\nPassword Sementara: ' + (data.data?.temp_password || 'Lihat log') + '\n\nSilakan berikan kredensial ini kepada pegawai untuk login di aplikasi mobile.');
                        this.inviteModal.show = false;
                        await this.fetchBarbers();
                    } else {
                        alert(data.message || 'Gagal menambahkan pegawai.');
                    }
                } catch (e) {
                    alert('Gagal menambahkan pegawai.');
                } finally {
                    this.loading = false;
                }
            },

            showAccountModal(barber) {
                this.accountModal.barber = barber;
                this.accountForm = {
                    id: barber.id,
                    name: barber.name,
                    email: barber.email,
                    phone: barber.phone,
                    platform_fee_rate: barber.platform_fee_rate !== null && barber.platform_fee_rate !== undefined ? barber.platform_fee_rate : 0.20,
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
                        alert('Akun mobile barber berhasil diperbarui.');
                        this.accountModal.show = false;
                        await this.fetchBarbers();
                    } else {
                        alert(data.message || 'Gagal memperbarui akun.');
                    }
                } catch (e) {
                    alert('Gagal memperbarui akun.');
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
                        alert('Pegawai barber berhasil dihapus.');
                        await this.fetchBarbers();
                    } else {
                        alert(data.message || 'Gagal menghapus pegawai.');
                    }
                } catch (e) {
                    alert('Gagal menghapus pegawai.');
                }
            },

            showSettleModal(barber) {
                this.settleModal.barber = barber;
                this.settleForm = { amount: barber.outstanding_balance, method: 'cash', note: '' };
                this.settleModal.show = true;
            },

            async submitSettlement() {
                if (this.settleForm.amount <= 0 || this.settleForm.amount > this.settleModal.barber.outstanding_balance) {
                    alert('Nominal setoran tidak valid.');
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
                        alert('Setoran berhasil dicatat.');
                        this.settleModal.show = false;
                        await this.fetchBarbers();
                    } else {
                        alert(data.message || 'Gagal mencatat setoran.');
                    }
                } catch (e) {
                    alert('Gagal mencatat setoran.');
                } finally {
                    this.loading = false;
                }
            },

            formatMoney(amount) {
                return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
            }
        }));
    });
</script>
@endsection
