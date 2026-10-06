@extends('admin.layout')

@section('title', 'Verifikasi Top-Up Wallet — CUKON Admin')
@section('page-title', 'Verifikasi Top-Up Wallet')

@section('content')
<div x-data="walletAdminManager()" class="wallet-verification-wrapper">
    <!-- Alert Notifications -->
    @if(session('success'))
        <div style="background:#E8F5E9;border:1px solid #A5D6A7;color:#2E7D32;padding:14px 18px;border-radius:10px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div style="background:#FFEBEE;border:1px solid #FFCDD2;color:#C62828;padding:14px 18px;border-radius:10px;margin-bottom:20px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:500;">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div style="background:#FFEBEE;border:1px solid #FFCDD2;color:#C62828;padding:14px 18px;border-radius:10px;margin-bottom:20px;font-size:14px;">
            <ul style="margin:0;padding-left:20px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- KPI Summary Grid -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div>
                <div class="kpi-value" style="color: #E08A2E;">{{ number_format($pendingCount, 0, ',', '.') }}</div>
                <div class="kpi-label">Menunggu Verifikasi</div>
            </div>
            <div class="kpi-icon" style="background: rgba(224, 138, 46, 0.12); color: #E08A2E;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </div>
        </div>

        <div class="kpi-card">
            <div>
                <div class="kpi-value" style="font-size: 22px;">Rp {{ number_format($pendingAmount, 0, ',', '.') }}</div>
                <div class="kpi-label">Total Nominal Pending</div>
            </div>
            <div class="kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
        </div>

        <div class="kpi-card">
            <div>
                <div class="kpi-value" style="color: #2E9E5B;">{{ number_format($approvedCount, 0, ',', '.') }}</div>
                <div class="kpi-label">Total Top-Up Disetujui</div>
            </div>
            <div class="kpi-icon" style="background: rgba(46, 158, 91, 0.12); color: #2E9E5B;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
        </div>

        <div class="kpi-card">
            <div>
                <div class="kpi-value" style="font-size: 22px; color: #2E9E5B;">Rp {{ number_format($approvedAmount, 0, ',', '.') }}</div>
                <div class="kpi-label">Total Dana Disetujui</div>
            </div>
            <div class="kpi-icon" style="background: rgba(46, 158, 91, 0.12); color: #2E9E5B;">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
            </div>
        </div>
    </div>

    <!-- Pending Top-Up Requests Card -->
    <div class="card" style="margin-bottom: 28px;">
        <div class="card-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <h3 style="margin:0;">Permintaan Top-Up Menunggu Persetujuan</h3>
                @if($pendingCount > 0)
                    <span class="badge badge-warning">{{ $pendingCount }} Menunggu</span>
                @else
                    <span class="badge badge-success">Semua Selesai</span>
                @endif
            </div>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 100px;">ID TRX</th>
                            <th>Pelanggan</th>
                            <th>Saldo Saat Ini</th>
                            <th>Nominal Top-Up</th>
                            <th>Bukti Transfer</th>
                            <th>Waktu Pengajuan</th>
                            <th style="text-align:center; min-width: 200px;">Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingTopups as $topup)
                            @php
                                $user = $topup->wallet?->user;
                                $proofUrl = $topup->proof ? asset('storage/' . $topup->proof) : null;
                            @endphp
                            <tr>
                                <td style="font-weight:700; color:#B8862E;">
                                    #TRX-{{ str_pad($topup->id, 5, '0', STR_PAD_LEFT) }}
                                </td>
                                <td>
                                    <div style="font-weight:600; color:#1A1A1D;">{{ $user?->name ?? 'Pengguna Tidak Diketahui' }}</div>
                                    <div style="font-size:12px; color:#9A9CA3;">{{ $user?->email ?? '-' }} &bull; {{ $user?->phone ?? '-' }}</div>
                                </td>
                                <td>
                                    <span style="font-weight:600; color:#6B6E76;">
                                        Rp {{ number_format($topup->wallet?->balance ?? 0, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td>
                                    <div style="font-weight:700; font-size:15px; color:#1A1A1D;">
                                        Rp {{ number_format($topup->amount, 0, ',', '.') }}
                                    </div>
                                </td>
                                <td>
                                    @if($proofUrl)
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <button type="button" 
                                                    @click="openModal('{{ $proofUrl }}', '{{ $user?->name ?? 'Pelanggan' }}', '{{ number_format($topup->amount, 0, ',', '.') }}')" 
                                                    style="border:1px solid #E5E5E7;border-radius:8px;padding:2px;background:#fff;cursor:pointer;display:inline-flex;"
                                                    title="Klik untuk memperbesar bukti transfer">
                                                <img src="{{ $proofUrl }}" alt="Bukti Transfer" style="width:48px;height:48px;object-fit:cover;border-radius:6px;">
                                            </button>
                                            <a href="{{ $proofUrl }}" target="_blank" style="font-size:12px;color:#B8862E;text-decoration:none;display:inline-flex;align-items:center;gap:4px;">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" x2="21" y1="14" y2="3"/></svg>
                                                Buka
                                            </a>
                                        </div>
                                    @else
                                        <span style="color:#9A9CA3;font-size:12px;font-style:italic;">Tidak ada bukti</span>
                                    @endif
                                </td>
                                <td style="font-size:13px; color:#6B6E76;">
                                    <div>{{ $topup->created_at ? $topup->created_at->translatedFormat('d M Y') : '-' }}</div>
                                    <div style="font-size:11px; color:#9A9CA3;">{{ $topup->created_at ? $topup->created_at->format('H:i') . ' WIB' : '' }}</div>
                                </td>
                                <td style="text-align:center;">
                                    <div style="display:inline-flex;align-items:center;gap:8px;">
                                        <!-- Approve Form -->
                                        <form method="POST" action="{{ route('admin.wallet.topup.approve', $topup) }}" onsubmit="return confirm('Apakah Anda yakin ingin MENYETUJUI top-up sebesar Rp {{ number_format($topup->amount, 0, ',', '.') }} untuk {{ $user?->name ?? 'pelanggan' }}?')">
                                            @csrf
                                            <button type="submit" class="btn btn-primary btn-sm" style="background:#2E9E5B;border-color:#2E9E5B;color:#fff;">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                                Setujui
                                            </button>
                                        </form>

                                        <!-- Reject Form -->
                                        <form method="POST" action="{{ route('admin.wallet.topup.reject', $topup) }}" onsubmit="return confirm('Apakah Anda yakin ingin MENOLAK permintaan top-up ini?')">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
                                                Tolak
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="text-align:center;padding:48px 20px;">
                                    <div class="empty-state">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                        <h4>Tidak ada permintaan top-up yang menunggu</h4>
                                        <p>Semua permintaan top-up dari pelanggan telah diproses.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top-Up History Card -->
    <div class="card">
        <div class="card-header">
            <h3>Riwayat Top-Up Terakhir</h3>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 100px;">ID TRX</th>
                            <th>Pelanggan</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th>Bukti Transfer</th>
                            <th>Tanggal Diperbarui</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($historyTopups as $hist)
                            @php
                                $user = $hist->wallet?->user;
                                $proofUrl = $hist->proof ? asset('storage/' . $hist->proof) : null;
                            @endphp
                            <tr>
                                <td style="font-weight:600; color:#6B6E76;">
                                    #TRX-{{ str_pad($hist->id, 5, '0', STR_PAD_LEFT) }}
                                </td>
                                <td>
                                    <div style="font-weight:600; color:#1A1A1D;">{{ $user?->name ?? 'Pengguna' }}</div>
                                    <div style="font-size:12px; color:#9A9CA3;">{{ $user?->email ?? '-' }}</div>
                                </td>
                                <td style="font-weight:600;">
                                    Rp {{ number_format($hist->amount, 0, ',', '.') }}
                                </td>
                                <td>
                                    @if($hist->status === 'approved')
                                        <span class="badge badge-success">Disetujui</span>
                                    @elseif($hist->status === 'rejected')
                                        <span class="badge badge-danger">Ditolak</span>
                                    @else
                                        <span class="badge badge-neutral">{{ ucfirst($hist->status) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($proofUrl)
                                        <button type="button" 
                                                @click="openModal('{{ $proofUrl }}', '{{ $user?->name ?? 'Pelanggan' }}', '{{ number_format($hist->amount, 0, ',', '.') }}')" 
                                                style="border:1px solid #E5E5E7;border-radius:6px;padding:2px;background:#fff;cursor:pointer;display:inline-flex;"
                                                title="Lihat bukti">
                                            <img src="{{ $proofUrl }}" alt="Bukti Transfer" style="width:36px;height:36px;object-fit:cover;border-radius:4px;">
                                        </button>
                                    @else
                                        <span style="color:#9A9CA3;font-size:12px;">—</span>
                                    @endif
                                </td>
                                <td style="font-size:13px; color:#6B6E76;">
                                    {{ $hist->updated_at ? $hist->updated_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="text-align:center;padding:32px;color:#9A9CA3;">
                                    Belum ada riwayat verifikasi top-up sebelumnya.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Image Modal Zoom Preview -->
    <div x-show="modalOpen" 
         x-cloak
         style="position:fixed;inset:0;background:rgba(0,0,0,0.65);z-index:999;display:flex;align-items:center;justify-content:center;padding:20px;"
         @keydown.escape.window="modalOpen = false"
         @click.self="modalOpen = false">
        <div style="background:#fff;border-radius:14px;max-width:540px;width:100%;max-height:90vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 25px -5px rgba(0,0,0,0.2);">
            <div style="padding:16px 20px;border-bottom:1px solid #E5E5E7;display:flex;align-items:center;justify-content:space-between;">
                <div>
                    <h4 style="font-size:15px;font-weight:700;color:#1A1A1D;margin:0;" x-text="'Bukti Transfer — ' + modalCustomer"></h4>
                    <div style="font-size:12px;color:#6B6E76;" x-text="'Nominal: Rp ' + modalAmount"></div>
                </div>
                <button type="button" @click="modalOpen = false" style="background:none;border:none;cursor:pointer;color:#9A9CA3;padding:4px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" x2="6" y1="6" y2="18"/><line x1="6" x2="18" y1="6" y2="18"/></svg>
                </button>
            </div>
            <div style="padding:20px;overflow-y:auto;text-align:center;background:#F7F7F8;">
                <img :src="modalImage" alt="Bukti Transfer Penuh" style="max-width:100%;max-height:60vh;border-radius:8px;box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);object-fit:contain;">
            </div>
            <div style="padding:12px 20px;border-top:1px solid #E5E5E7;display:flex;justify-content:flex-end;gap:10px;">
                <a :href="modalImage" target="_blank" class="btn btn-secondary btn-sm">Buka Gambar Penuh</a>
                <button type="button" class="btn btn-primary btn-sm" @click="modalOpen = false">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function walletAdminManager() {
    return {
        modalOpen: false,
        modalImage: '',
        modalCustomer: '',
        modalAmount: '',

        openModal(imageUrl, customer, amount) {
            this.modalImage = imageUrl;
            this.modalCustomer = customer;
            this.modalAmount = amount;
            this.modalOpen = true;
        }
    };
}
</script>
@endsection
