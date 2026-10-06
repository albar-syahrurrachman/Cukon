@extends('admin.layout')

@section('title', 'Sengketa — CUKON Admin')
@section('page-title', 'Sengketa / Disputes')

@section('content')
<div class="card">
    <div class="card-header">
        <h3>Laporan Sengketa</h3>
    </div>
    <div class="card-body">
        <div class="empty-state">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            <h4>Belum Ada Laporan Sengketa</h4>
            <p>Sistem sengketa aktif, namun belum ada perselisihan transaksi antara Pelanggan dan Pegawai.</p>
        </div>
    </div>
</div>
@endsection
