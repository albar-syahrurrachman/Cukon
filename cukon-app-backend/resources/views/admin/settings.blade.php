@extends('admin.layout')

@section('title', 'Pengaturan — CUKON Admin')
@section('page-title', 'Pengaturan Aplikasi')

@section('content')
    <div class="card" style="max-width:640px;" x-data="settingsManager()" x-init="init()">
        <div class="card-header">
            <h3>Konfigurasi Umum</h3>
        </div>
        <div class="card-body">
            <form @submit.prevent="saveSettings">
                <div class="form-group">
                    <label class="form-label">Travel Fee per KM (Rp)</label>
                    <input type="number" class="form-input" x-model.number="settings.travel_fee_per_km" min="0" step="500">
                </div>
                <div class="form-group">
                    <label class="form-label">Radius Layanan Maksimal (KM)</label>
                    <input type="number" class="form-input" x-model.number="settings.max_service_radius_km" min="1">
                </div>
                <div class="form-group">
                    <label class="form-label">Platform Fee Rate Default (%)</label>
                    <input type="number" class="form-input" x-model.number="displayPlatformFeeRate" min="0" max="100">
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Timeout Terima Order (detik)</label>
                        <input type="number" class="form-input" x-model.number="settings.order_accept_timeout_seconds" min="10">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Maks Waktu Cari (detik)</label>
                        <input type="number" class="form-input" x-model.number="settings.max_searching_wait_seconds" min="60">
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">No-Show Tunggu (detik)</label>
                        <input type="number" class="form-input" x-model.number="settings.no_show_wait_seconds" min="60">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Maks Utang (Rp)</label>
                        <input type="number" class="form-input" x-model.number="settings.max_outstanding_balance" min="0" step="50000">
                    </div>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Poin per IDR</label>
                        <input type="number" class="form-input" x-model.number="settings.loyalty_points_per_idr" step="0.001">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nilai 1 Poin (Rp)</label>
                        <input type="number" class="form-input" x-model.number="settings.loyalty_point_value_idr" min="0">
                    </div>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:20px;">
                    <button type="submit" class="btn btn-primary" :disabled="loading" x-text="loading ? 'Menyimpan...' : 'Simpan Pengaturan'"></button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('settingsManager', () => ({
                loading: false,
                displayPlatformFeeRate: 20,
                settings: {
                    travel_fee_per_km: 3000,
                    max_service_radius_km: 15,
                    platform_fee_rate: 0.20,
                    order_accept_timeout_seconds: 30,
                    max_searching_wait_seconds: 900,
                    no_show_wait_seconds: 300,
                    max_outstanding_balance: 500000,
                    loyalty_points_per_idr: 0.001,
                    loyalty_point_value_idr: 100
                },

                async init() {
                    this.$watch('displayPlatformFeeRate', (value) => {
                        this.settings.platform_fee_rate = value / 100;
                    });
                    await this.fetchSettings();
                },

                async fetchSettings() {
                    const token = localStorage.getItem('admin_token');
                    if (!token) { window.location.href = '/admin/login'; return; }
                    try {
                        const res = await fetch('/api/v1/admin/settings', {
                            headers: { 'Authorization': `Bearer ${token}` }
                        });
                        if (res.status === 401) { window.location.href = '/admin/login'; return; }
                        const data = await res.json();
                        if (data.success && data.data) {
                            for (const [key, value] of Object.entries(data.data)) {
                                if (key in this.settings) {
                                    this.settings[key] = Number(value);
                                }
                            }
                            this.displayPlatformFeeRate = Math.round(this.settings.platform_fee_rate * 100);
                        }
                    } catch (e) {
                        console.error('Fetch error:', e);
                    }
                },

                async saveSettings() {
                    const token = localStorage.getItem('admin_token');
                    this.loading = true;
                    try {
                        const res = await fetch('/api/v1/admin/settings', {
                            method: 'PUT',
                            headers: { 
                                'Authorization': `Bearer ${token}`,
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(this.settings)
                        });
                        if (res.status === 401) { window.location.href = '/admin/login'; return; }
                        const data = await res.json();
                        if (res.ok && data.success) {
                            alert('Pengaturan berhasil disimpan.');
                        } else {
                            alert(data.message || 'Gagal menyimpan.');
                        }
                    } catch (e) {
                        alert('Gagal menyimpan pengaturan.');
                    } finally {
                        this.loading = false;
                    }
                }
            }));
        });
    </script>
@endsection
