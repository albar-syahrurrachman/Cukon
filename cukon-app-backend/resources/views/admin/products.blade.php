@extends('admin.layout')

@section('title', 'Produk — CUKON Admin')
@section('page-title', 'Manajemen Produk')

@section('content')
<div x-data="productManager()" x-init="init()">
    <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
        <button class="btn btn-primary" @click="showAddModal()">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
            Tambah Produk
        </button>
    </div>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="p in products" :key="p.id">
                            <tr>
                                <td style="font-weight:600;" x-text="p.name"></td>
                                <td style="font-weight:600;" x-text="formatMoney(p.price)"></td>
                                <td>
                                    <span :style="'font-weight:600;color:' + (p.stock > 0 ? '#2E9E5B' : '#D64545')" x-text="p.stock"></span>
                                </td>
                                <td>
                                    <span :class="'badge ' + (p.is_active ? 'badge-success' : 'badge-danger')" x-text="p.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                </td>
                                <td>
                                    <div x-data="{ open: false }" style="position:relative;display:inline-block;">
                                        <button @click="open = !open" @click.away="open = false" style="background:none;border:none;cursor:pointer;padding:6px;color:#9A9CA3;border-radius:6px;display:flex;align-items:center;justify-content:center;transition:all 0.2s;" onmouseover="this.style.backgroundColor='#F3F4F6';this.style.color='#15171B'" onmouseout="this.style.backgroundColor='transparent';this.style.color='#9A9CA3'">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"/><circle cx="12" cy="5" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                                        </button>
                                        <div x-show="open" style="position:absolute;right:0;top:100%;margin-top:4px;background:#fff;border:1px solid #E5E7EB;border-radius:8px;box-shadow:0 10px 15px -3px rgba(0,0,0,0.1);min-width:140px;z-index:50;overflow:hidden;display:none;" x-transition.opacity.duration.200ms>
                                            <button @click="detailProduct(p); open = false" style="width:100%;text-align:left;padding:10px 16px;background:none;border:none;cursor:pointer;font-size:13px;color:#374151;display:flex;align-items:center;gap:10px;transition:background 0.2s;" onmouseover="this.style.backgroundColor='#F9FAFB'" onmouseout="this.style.backgroundColor='transparent'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#6B7280"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg> Detail
                                            </button>
                                            <button @click="editProduct(p); open = false" style="width:100%;text-align:left;padding:10px 16px;background:none;border:none;cursor:pointer;font-size:13px;color:#374151;display:flex;align-items:center;gap:10px;transition:background 0.2s;" onmouseover="this.style.backgroundColor='#F9FAFB'" onmouseout="this.style.backgroundColor='transparent'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#6B7280"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg> Edit
                                            </button>
                                            <div style="height:1px;background:#E5E7EB;width:100%;"></div>
                                            <button @click="deleteProduct(p.id); open = false" style="width:100%;text-align:left;padding:10px 16px;background:none;border:none;cursor:pointer;font-size:13px;color:#DC2626;display:flex;align-items:center;gap:10px;transition:background 0.2s;" onmouseover="this.style.backgroundColor='#FEF2F2'" onmouseout="this.style.backgroundColor='transparent'">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg> Hapus
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="products.length === 0">
                            <td colspan="5" style="text-align:center;color:#9A9CA3;padding:32px;">
                                <div class="empty-state">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                                    <h4>Belum ada produk</h4>
                                    <p>Tambahkan produk grooming untuk dijual.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div x-show="modal.show" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.3);z-index:100;align-items:center;justify-content:center;" @click="modal.show = false">
        <div style="background:#FFFFFF;border-radius:12px;padding:24px;width:480px;max-width:90vw;" @click.stop>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;" x-text="modal.title"></h3>
                <button @click="modal.show = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <form @submit.prevent="saveProduct">
                <div class="form-group">
                    <label class="form-label">Nama Produk</label>
                    <input type="text" class="form-input" x-model="form.name" placeholder="Mis: Pomade Classic" required>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Harga (Rp)</label>
                        <input type="number" class="form-input" x-model.number="form.price" placeholder="35000" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Stok</label>
                        <input type="number" class="form-input" x-model.number="form.stock" placeholder="10" min="0" required>
                    </div>
                </div>
                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" x-model="form.is_active">
                        <span class="form-label" style="margin:0;">Aktif</span>
                    </label>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" @click="modal.show = false">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Detail Modal -->
    <div x-show="detailModal.show" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.4);z-index:100;align-items:center;justify-content:center;backdrop-filter:blur(2px);" @click="detailModal.show = false" x-transition.opacity.duration.200ms>
        <div style="background:#FFFFFF;border-radius:16px;padding:32px;width:480px;max-width:90vw;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);" @click.stop x-show="detailModal.show" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;border-bottom:1px solid #F3F4F6;padding-bottom:16px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:18px;font-weight:700;color:#111827;display:flex;align-items:center;gap:10px;">
                    <div style="background:#F3F4F6;color:#4B5563;padding:8px;border-radius:8px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    </div>
                    Informasi Produk
                </h3>
                <button @click="detailModal.show = false" style="background:#F9FAFB;border:none;cursor:pointer;color:#9CA3AF;display:flex;align-items:center;justify-content:center;padding:8px;border-radius:50%;transition:all 0.2s;" onmouseover="this.style.backgroundColor='#F3F4F6';this.style.color='#4B5563'" onmouseout="this.style.backgroundColor='#F9FAFB';this.style.color='#9CA3AF'">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div style="grid-column:1 / -1;">
                    <label style="font-size:12px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:0.05em;display:block;margin-bottom:6px;">Nama Produk</label>
                    <div style="font-size:16px;font-weight:600;color:#111827;" x-text="detailData.name"></div>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:0.05em;display:block;margin-bottom:6px;">Harga (Rp)</label>
                    <div style="font-size:16px;font-weight:600;color:#059669;" x-text="formatMoney(detailData.price)"></div>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:0.05em;display:block;margin-bottom:6px;">Stok Tersedia</label>
                    <div style="font-size:16px;font-weight:600;color:#111827;display:flex;align-items:center;gap:6px;">
                        <span :style="'width:8px;height:8px;border-radius:50%;background-color:' + (detailData.stock > 0 ? '#10B981' : '#EF4444')"></span>
                        <span x-text="detailData.stock"></span>
                    </div>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:0.05em;display:block;margin-bottom:6px;">Status Listing</label>
                    <span :class="'badge ' + (detailData.is_active ? 'badge-success' : 'badge-danger')" x-text="detailData.is_active ? 'Aktif Dijual' : 'Disembunyikan'" style="font-size:13px;padding:4px 10px;"></span>
                </div>
                <div>
                    <label style="font-size:12px;font-weight:600;color:#6B7280;text-transform:uppercase;letter-spacing:0.05em;display:block;margin-bottom:6px;">Ditambahkan Pada</label>
                    <div style="font-size:14px;color:#4B5563;font-weight:500;" x-text="detailData.created_at ? new Date(detailData.created_at).toLocaleDateString('id-ID', {day:'numeric', month:'short', year:'numeric'}) : '-'"></div>
                </div>
            </div>
            
            <div style="display:flex;justify-content:flex-end;margin-top:32px;padding-top:16px;border-top:1px solid #F3F4F6;">
                <button type="button" @click="detailModal.show = false" style="background:#111827;color:white;border:none;padding:10px 24px;border-radius:8px;font-weight:600;font-size:14px;cursor:pointer;transition:background 0.2s;" onmouseover="this.style.backgroundColor='#374151'" onmouseout="this.style.backgroundColor='#111827'">Tutup Detail</button>
            </div>
        </div>
    </div>
</div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('productManager', () => ({
                products: [],
                modal: { show: false, title: 'Tambah Produk' },
                detailModal: { show: false },
                detailData: {},
                form: { id: null, name: '', price: '', stock: '', is_active: true },

                detailProduct(p) {
                    this.detailData = p;
                    this.detailModal.show = true;
                },

                async init() {
                    await this.fetchProducts();
                },

                async fetchProducts() {
                    const token = localStorage.getItem('admin_token');
                    if (!token) { window.location.href = '/admin/login'; return; }
                    try {
                        const res = await fetch('/api/v1/admin/products', {
                            headers: { 'Authorization': `Bearer ${token}` }
                        });
                        if (res.status === 401) { window.location.href = '/admin/login'; return; }
                        const data = await res.json();
                        if (data.success) {
                            this.products = data.data || [];
                        }
                    } catch (e) {
                        console.error('Fetch error:', e);
                    }
                },

                showAddModal() {
                    this.modal.title = 'Tambah Produk';
                    this.form = { id: null, name: '', price: '', stock: '', is_active: true };
                    this.modal.show = true;
                },

                editProduct(p) {
                    this.modal.title = 'Edit Produk';
                    this.form = { id: p.id, name: p.name, price: p.price, stock: p.stock, is_active: p.is_active };
                    this.modal.show = true;
                },

                async deleteProduct(id) {
                    if (!confirm('Yakin ingin menghapus produk ini?')) return;
                    const token = localStorage.getItem('admin_token');
                    try {
                        const res = await fetch(`/api/v1/admin/products/${id}`, {
                            method: 'DELETE',
                            headers: { 'Authorization': `Bearer ${token}` }
                        });
                        if (res.status === 401) { window.location.href = '/admin/login'; return; }
                        if (res.ok) {
                            await this.fetchProducts();
                        }
                    } catch (e) {
                        alert('Gagal menghapus produk');
                    }
                },

                async saveProduct() {
                    if (this.form.stock < 0) {
                        alert('Stok tidak boleh negatif!');
                        return;
                    }
                    const token = localStorage.getItem('admin_token');
                    const isEdit = !!this.form.id;
                    const url = isEdit ? `/api/v1/admin/products/${this.form.id}` : '/api/v1/admin/products';
                    const method = isEdit ? 'PUT' : 'POST';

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
                        if (res.ok && data.success) {
                            this.modal.show = false;
                            await this.fetchProducts();
                        } else {
                            alert(data.message || 'Terjadi kesalahan.');
                        }
                    } catch (e) {
                        alert('Gagal menyimpan produk.');
                    }
                },

                formatMoney(amount) {
                    return 'Rp ' + Number(amount).toLocaleString('id-ID');
                }
            }));
        });
    </script>
@endsection
