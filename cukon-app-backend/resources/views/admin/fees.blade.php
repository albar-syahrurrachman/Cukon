@extends('admin.layout')

@section('title', 'Setoran Kas Kantor — CUKON Admin')
@section('page-title', 'Manajemen Setoran Kas Kantor')

@section('content')
    <!-- Summary -->
    <div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);">
        <div class="kpi-card">
            <div>
                <div class="kpi-value" style="color:#D64545;" id="totalOutstanding">Rp 0</div>
                <div class="kpi-label">Total Kas Belum Disetor</div>
            </div>
            <div class="kpi-icon" style="background:rgba(214,69,69,0.12);">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#D64545" stroke-width="1.75"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
        </div>
        <div class="kpi-card">
            <div>
                <div class="kpi-value" style="color:#2E9E5B;" id="totalSettled">Rp 0</div>
                <div class="kpi-label">Total Kas Sudah Disetor</div>
            </div>
            <div class="kpi-icon" style="background:rgba(46,158,91,0.12);">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#2E9E5B" stroke-width="1.75"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
        </div>
        <div class="kpi-card">
            <div>
                <div class="kpi-value" id="totalBarbers">0</div>
                <div class="kpi-label">Pegawai Terdaftar</div>
            </div>
            <div class="kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </div>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:24px;">
        <!-- Daftar Fee per Pegawai -->
        <div class="card">
            <div class="card-header">
                <h3>Fee per Pegawai</h3>
            </div>
            <div class="card-body" style="padding:0;">
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Pegawai</th>
                                <th>Rate</th>
                                <th>Kas Dipegang</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="feeTableBody">
                            <tr><td colspan="4" style="text-align:center;color:#9A9CA3;padding:32px;">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Catat Setoran -->
        <div class="card">
            <div class="card-header">
                <h3>Penerimaan Kas dari Pegawai</h3>
            </div>
            <div class="card-body">
                <form id="settlementForm" onsubmit="recordSettlement(event)">
                    <div class="form-group">
                        <label class="form-label">Pegawai</label>
                        <select class="form-select" id="settlementBarber" required>
                            <option value="">Pilih pegawai</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah Setoran (Rp)</label>
                        <input type="number" class="form-input" id="settlementAmount" placeholder="100000" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Metode Pembayaran</label>
                        <select class="form-select" id="settlementMethod" required>
                            <option value="cash">Tunai</option>
                            <option value="transfer">Transfer</option>
                        </select>
                    </div>
                    <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:16px;">
                        <button type="submit" class="btn btn-primary">Konfirmasi Terima Kas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Riwayat Setoran -->
    <div class="card">
        <div class="card-header">
            <h3>Riwayat Setoran</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Pegawai</th>
                            <th>Jumlah</th>
                            <th>Metode</th>
                            <th>Dikonfirmasi Oleh</th>
                        </tr>
                    </thead>
                    <tbody id="settlementsTableBody">
                        <tr><td colspan="5" style="text-align:center;color:#9A9CA3;padding:32px;">Belum ada setoran tercatat.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let feeData = [];
        let settlements = [];
        let barberList = [];

        function fetchFeeData() {
            barberList = [
                { id: 1, name: 'Ahmad Syarif', fee_rate: 20, utang: 0 },
                { id: 2, name: 'Budi Santoso', fee_rate: null, utang: 150000 },
                { id: 3, name: 'Charlie Putra', fee_rate: 18, utang: 45000 },
            ];
            
            settlements = [
                { date: '2026-07-22', barber: 'Ahmad Syarif', amount: 50000, method: 'transfer', by: 'Admin' },
                { date: '2026-07-20', barber: 'Charlie Putra', amount: 75000, method: 'cash', by: 'Admin' },
            ];

            renderFeeData();
        }

        function renderFeeData() {
            const totalOutstanding = barberList.reduce((sum, b) => sum + b.utang, 0);
            const totalSettled = settlements.reduce((sum, s) => sum + s.amount, 0);
            document.getElementById('totalOutstanding').textContent = 'Rp ' + totalOutstanding.toLocaleString('id-ID');
            document.getElementById('totalSettled').textContent = 'Rp ' + totalSettled.toLocaleString('id-ID');
            document.getElementById('totalBarbers').textContent = barberList.length;

            // Fee per barber table
            const tbody = document.getElementById('feeTableBody');
            tbody.innerHTML = barberList.map(b => `
                <tr>
                    <td style="font-weight:600;">${b.name}</td>
                    <td>${b.fee_rate ? b.fee_rate + '%' : 'Default (20%)'}</td>
                    <td style="font-weight:600;color:${b.utang > 0 ? '#D64545' : '#2E9E5B'};">Rp ${b.utang.toLocaleString('id-ID')}</td>
                    <td>
                        <button class="btn btn-secondary btn-sm" onclick="quickSettle(${b.id})">Setor</button>
                    </td>
                </tr>
            `).join('');

            // Barber select
            const select = document.getElementById('settlementBarber');
            select.innerHTML = '<option value="">Pilih pegawai</option>' + 
                barberList.map(b => `<option value="${b.id}">${b.name}</option>`).join('');

            // Settlements history
            const sbody = document.getElementById('settlementsTableBody');
            sbody.innerHTML = settlements.length === 0
                ? `<tr><td colspan="5" style="text-align:center;color:#9A9CA3;padding:32px;">Belum ada setoran tercatat.</td></tr>`
                : settlements.map(s => `
                    <tr>
                        <td>${s.date}</td>
                        <td style="font-weight:600;">${s.barber}</td>
                        <td style="font-weight:600;">Rp ${s.amount.toLocaleString('id-ID')}</td>
                        <td><span class="badge badge-neutral">${s.method}</span></td>
                        <td>${s.by}</td>
                    </tr>
                `).join('');
        }

        function recordSettlement(e) {
            e.preventDefault();
            const barberId = parseInt(document.getElementById('settlementBarber').value);
            const amount = parseInt(document.getElementById('settlementAmount').value);
            const method = document.getElementById('settlementMethod').value;

            if (!barberId || !amount) return;

            const barber = barberList.find(b => b.id === barberId);
            if (!barber) return;

            settlements.unshift({
                date: new Date().toISOString().split('T')[0],
                barber: barber.name,
                amount: amount,
                method: method,
                by: 'Admin',
            });

            barber.utang = Math.max(0, barber.utang - amount);
            
            renderFeeData();
            document.getElementById('settlementAmount').value = '';
            alert('Setoran Rp ' + amount.toLocaleString('id-ID') + ' dari ' + barber.name + ' berhasil dicatat.');
        }

        function quickSettle(barberId) {
            const barber = barberList.find(b => b.id === barberId);
            if (!barber || barber.utang <= 0) {
                alert('Pegawai ini tidak memiliki utang.');
                return;
            }
            document.getElementById('settlementBarber').value = barberId;
            document.getElementById('settlementAmount').value = barber.utang;
            document.getElementById('settlementMethod').value = 'cash';
            document.getElementById('settlementForm').scrollIntoView({ behavior: 'smooth' });
        }

        fetchFeeData();
    </script>
@endsection
