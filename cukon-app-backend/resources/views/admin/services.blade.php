@extends('admin.layout')

@section('title', 'Layanan — CUKON Admin')
@section('page-title', 'Manajemen Layanan')

@section('content')
    <div style="display:flex;justify-content:flex-end;margin-bottom:16px;">
        <button class="btn btn-primary" onclick="showAddModal()">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="5" y2="19"/><line x1="5" x2="19" y1="12" y2="12"/></svg>
            Tambah Layanan
        </button>
    </div>

    <style>
        .svc-menu-wrap {
            position: relative;
            display: inline-block;
        }
        .svc-menu-btn {
            background: transparent;
            border: 1px solid #E5E5E7;
            border-radius: 8px;
            padding: 5px 8px;
            cursor: pointer;
            color: #6B6E76;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }
        .svc-menu-btn:hover {
            background: #F7F7F8;
            border-color: #B8862E;
            color: #B8862E;
        }
        .svc-dropdown {
            display: none;
            position: fixed;
            background: #FFFFFF;
            border: 1px solid #E5E5E7;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            z-index: 9999;
            min-width: 160px;
            padding: 4px 0;
        }
        .svc-dropdown.open {
            display: block;
        }
        .svc-dropdown-item {
            width: 100%;
            background: none;
            border: none;
            text-align: left;
            padding: 9px 14px;
            font-size: 13px;
            font-family: 'Manrope', sans-serif;
            font-weight: 500;
            color: #1A1A1D;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: background 0.1s ease;
        }
        .svc-dropdown-item:hover {
            background: #F7F7F8;
        }
        .svc-dropdown-item.danger {
            color: #D64545;
            border-top: 1px solid #F0F0F2;
            margin-top: 2px;
        }
        .svc-dropdown-item.danger:hover {
            background: rgba(214,69,69,0.06);
        }
    </style>

    <div class="card">
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th>Harga</th>
                            <th>Durasi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="servicesTableBody">
                        <tr>
                            <td colspan="6" style="text-align:center;color:#9A9CA3;padding:32px;">
                                <div class="empty-state">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                    <h4>Belum ada layanan</h4>
                                    <p>Tambahkan layanan potong rambut pertama.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Tambah/Edit -->
    <div id="serviceModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.3);z-index:100;align-items:center;justify-content:center;" onclick="closeModal(event)">
        <div style="background:#FFFFFF;border-radius:12px;padding:24px;width:480px;max-width:90vw;max-height:90vh;overflow-y:auto;" onclick="event.stopPropagation()">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <h3 style="font-family:'Plus Jakarta Sans',sans-serif;font-size:16px;font-weight:600;color:#1A1A1D;" id="modalTitle">Tambah Layanan</h3>
                <button onclick="hideModal()" style="background:none;border:none;cursor:pointer;color:#9A9CA3;display:flex;align-items:center;justify-content:center;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form id="serviceForm" onsubmit="saveService(event)">
                <input type="hidden" id="serviceId" value="">
                
                <div class="form-group">
                    <label class="form-label">Nama Layanan</label>
                    <input type="text" class="form-input" id="serviceName" placeholder="Mis: Potong Rambut Standar" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Kategori</label>
                    <select class="form-select" id="serviceCategory" required>
                        <option value="">Pilih kategori</option>
                        <option value="Haircut">Haircut</option>
                        <option value="Shaving">Shaving</option>
                        <option value="Styling">Styling</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Harga (Rp)</label>
                        <input type="number" class="form-input" id="servicePrice" placeholder="50000" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Durasi (menit)</label>
                        <input type="number" class="form-input" id="serviceDuration" placeholder="30" min="1" required>
                    </div>
                </div>

                <div class="form-group">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" id="serviceActive" checked>
                        <span class="form-label" style="margin:0;">Aktif</span>
                    </label>
                </div>

                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="button" class="btn btn-secondary" onclick="hideModal()">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let services = [];

        async function fetchServices() {
            const token = localStorage.getItem('admin_token');
            if (!token) { window.location.href = '/admin/login'; return; }
            try {
                const res = await fetch('/api/v1/admin/services', {
                    headers: { 'Authorization': `Bearer ${token}` }
                });
                if (res.status === 401) { window.location.href = '/admin/login'; return; }
                const data = await res.json();
                if (data.success) {
                    services = data.data || [];
                    renderServices();
                }
            } catch (e) {
                console.error('Fetch services error:', e);
            }
        }

        function renderServices() {
            const tbody = document.getElementById('servicesTableBody');
            if (services.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;color:#9A9CA3;padding:32px;">
                    <div class="empty-state">
                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        <h4>Belum ada layanan</h4>
                        <p>Tambahkan layanan potong rambut pertama.</p>
                    </div></td></tr>`;
                return;
            }
            tbody.innerHTML = services.map(s => `
                <tr>
                    <td style="font-weight:600;">${s.name}</td>
                    <td><span class="badge badge-neutral">${s.category}</span></td>
                    <td style="font-weight:600;">Rp ${s.price.toLocaleString('id-ID')}</td>
                    <td>${s.estimated_duration_minutes} menit</td>
                    <td><span class="badge ${s.is_active ? 'badge-success' : 'badge-danger'}">${s.is_active ? 'Aktif' : 'Nonaktif'}</span></td>
                    <td>
                        <div class="svc-menu-wrap">
                            <button class="svc-menu-btn" onclick="toggleSvcMenu(${s.id}, event)" title="Opsi">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="12" cy="19" r="1"/></svg>
                            </button>
                            <div class="svc-dropdown" id="svc-menu-${s.id}">
                                <button class="svc-dropdown-item" onclick="closeSvcMenus(); editService(${s.id})">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/></svg>
                                    Edit Layanan
                                </button>
                                <button class="svc-dropdown-item danger" onclick="closeSvcMenus(); deleteService(${s.id})">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                    Hapus Layanan
                                </button>
                            </div>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function showAddModal() {
            document.getElementById('modalTitle').textContent = 'Tambah Layanan';
            document.getElementById('serviceId').value = '';
            document.getElementById('serviceName').value = '';
            document.getElementById('serviceCategory').value = '';
            document.getElementById('servicePrice').value = '';
            document.getElementById('serviceDuration').value = '';
            document.getElementById('serviceActive').checked = true;
            document.getElementById('serviceModal').style.display = 'flex';
        }

        function editService(id) {
            const s = services.find(x => x.id === id);
            if (!s) return;
            document.getElementById('modalTitle').textContent = 'Edit Layanan';
            document.getElementById('serviceId').value = s.id;
            document.getElementById('serviceName').value = s.name;
            document.getElementById('serviceCategory').value = s.category;
            document.getElementById('servicePrice').value = s.price;
            document.getElementById('serviceDuration').value = s.estimated_duration_minutes;
            document.getElementById('serviceActive').checked = s.is_active;
            document.getElementById('serviceModal').style.display = 'flex';
        }

        function deleteService(id) {
            if (confirm('Yakin ingin menghapus layanan ini?')) {
                services = services.filter(s => s.id !== id);
                renderServices();
            }
        }

        function saveService(e) {
            e.preventDefault();
            const id = document.getElementById('serviceId').value;
            const data = {
                name: document.getElementById('serviceName').value,
                category: document.getElementById('serviceCategory').value,
                price: parseInt(document.getElementById('servicePrice').value),
                estimated_duration_minutes: parseInt(document.getElementById('serviceDuration').value),
                is_active: document.getElementById('serviceActive').checked,
            };

            if (id) {
                const idx = services.findIndex(s => s.id === parseInt(id));
                if (idx >= 0) services[idx] = { ...services[idx], ...data };
            } else {
                data.id = Date.now();
                services.unshift(data);
            }

            renderServices();
            hideModal();
        }

        function hideModal() {
            document.getElementById('serviceModal').style.display = 'none';
        }

        function closeModal(e) {
            if (e.target === e.currentTarget) hideModal();
        }

        function toggleSvcMenu(id, event) {
            event.stopPropagation();
            const btn = event.currentTarget;
            const rect = btn.getBoundingClientRect();
            const target = document.getElementById('svc-menu-' + id);
            const isOpen = target.classList.contains('open');
            closeSvcMenus();
            if (!isOpen) {
                target.style.left = (rect.right - 164) + 'px';
                target.style.top = (rect.bottom + 4) + 'px';
                target.classList.add('open');
            }
        }

        function closeSvcMenus() {
            document.querySelectorAll('.svc-dropdown.open').forEach(el => el.classList.remove('open'));
        }

        document.addEventListener('click', closeSvcMenus);

        fetchServices();
    </script>
@endsection
