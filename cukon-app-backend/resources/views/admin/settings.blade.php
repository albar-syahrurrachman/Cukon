@extends('admin.layout')

@section('title', 'Pengaturan — CUKON Admin')
@section('page-title', 'Pengaturan Aplikasi')

@section('content')
<style>
    .settings-page {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.25fr);
        gap: 20px;
        align-items: start;
    }
    .settings-card {
        min-width: 0;
        overflow: hidden;
        background: #FFFFFF;
        border: 1px solid #E5E5E7;
        border-radius: 16px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.035);
    }
    .settings-card-header {
        padding: 18px 20px;
        border-bottom: 1px solid #F0F0F2;
    }
    .settings-card-header h3 {
        color: #1A1A1D;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 16px;
        font-weight: 700;
    }
    .settings-card-description {
        margin-top: 5px;
        color: #777A82;
        font-size: 12px;
        line-height: 1.5;
    }
    .settings-card-body { padding: 20px; }
    .settings-form { display: grid; gap: 16px; }
    .settings-field { display: grid; gap: 7px; min-width: 0; }
    .settings-field label {
        color: #34363D;
        font-size: 12px;
        font-weight: 700;
    }
    .settings-input {
        width: 100%;
        min-height: 42px;
        padding: 10px 12px;
        border: 1px solid #E0E1E4;
        border-radius: 10px;
        outline: none;
        background: #FFFFFF;
        color: #1A1A1D;
        font: 500 13px 'Manrope', sans-serif;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .settings-input:focus {
        border-color: #B8862E;
        box-shadow: 0 0 0 3px rgba(184, 134, 46, 0.12);
    }
    .settings-input-group {
        display: flex;
        align-items: stretch;
        min-width: 0;
    }
    .settings-input-group .settings-input {
        min-width: 0;
        border-radius: 0;
    }
    .settings-input-group .settings-input:first-child {
        border-radius: 10px 0 0 10px;
    }
    .settings-input-affix {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
        padding: 0 12px;
        border: 1px solid #E0E1E4;
        background: #FAFAFB;
        color: #777A82;
        font-size: 12px;
        font-weight: 700;
    }
    .settings-input-group .settings-input-affix:first-child {
        border-right: 0;
        border-radius: 10px 0 0 10px;
    }
    .settings-input-group .settings-input-affix:last-child {
        border-left: 0;
        border-radius: 0 10px 10px 0;
    }
    .settings-input-group .settings-input-affix:first-child + .settings-input {
        border-radius: 0 10px 10px 0;
    }
    .settings-help {
        color: #8A8D95;
        font-size: 11px;
        line-height: 1.5;
    }
    .settings-section + .settings-section {
        margin-top: 20px;
        padding-top: 18px;
        border-top: 1px solid #F0F0F2;
    }
    .settings-section-title {
        margin-bottom: 14px;
        color: #34363D;
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 13px;
        font-weight: 700;
    }
    .settings-fields-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px 12px;
    }
    .settings-action {
        display: flex;
        justify-content: flex-end;
        margin-top: 4px;
        padding-top: 16px;
        border-top: 1px solid #F0F0F2;
    }
    .settings-primary-button {
        min-height: 40px;
        padding: 9px 16px;
        border: 1px solid #B8862E;
        border-radius: 9px;
        background: #B8862E;
        color: #FFFFFF;
        font: 700 12px 'Manrope', sans-serif;
        cursor: pointer;
        transition: background 0.15s ease, transform 0.15s ease;
    }
    .settings-primary-button:hover:not(:disabled) {
        background: #9B6D1F;
        transform: translateY(-1px);
    }
    .settings-primary-button:disabled { opacity: 0.6; cursor: wait; }
    .settings-toast {
        position: fixed;
        z-index: 2000;
        top: 24px;
        right: 24px;
        display: flex;
        align-items: center;
        gap: 10px;
        max-width: min(440px, calc(100vw - 32px));
        padding: 13px 18px;
        border-radius: 12px;
        color: #FFFFFF;
        font-size: 13px;
        font-weight: 700;
        box-shadow: 0 12px 28px rgba(0, 0, 0, 0.18);
    }
    .toast-success { background: #10B981; }
    .toast-error { background: #EF4444; }
    .settings-toast-transition { transition: opacity 0.2s ease, transform 0.2s ease; }
    .settings-toast-hidden { opacity: 0; transform: translateY(-8px) scale(0.98); }
    .settings-toast-visible { opacity: 1; transform: translateY(0) scale(1); }
    @media (max-width: 1000px) {
        .settings-page { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 600px) {
        .settings-card-header, .settings-card-body { padding: 16px; }
        .settings-fields-grid { grid-template-columns: minmax(0, 1fr); }
        .settings-toast { top: 16px; right: 16px; left: 16px; max-width: none; }
        .settings-action .settings-primary-button { width: 100%; }
    }
</style>

<div
    x-data="settingsManager()"
    x-init="init()"
    data-profile-success="{{ session('success') }}"
    data-profile-error="{{ $errors->first() }}"
>
    <div
        x-show="toast.show"
        x-transition:enter="settings-toast-transition"
        x-transition:enter-start="settings-toast-hidden"
        x-transition:enter-end="settings-toast-visible"
        x-transition:leave="settings-toast-transition"
        x-transition:leave-start="settings-toast-visible"
        x-transition:leave-end="settings-toast-hidden"
        class="settings-toast"
        :class="toast.type === 'success' ? 'toast-success' : 'toast-error'"
        role="status"
        aria-live="polite"
        style="display:none;"
    >
        <template x-if="toast.type === 'success'">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="20 6 9 17 4 12"></polyline>
            </svg>
        </template>
        <template x-if="toast.type !== 'success'">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
        </template>
        <span x-text="toast.message"></span>
    </div>

    <div class="settings-page">
        <section class="settings-card">
            <header class="settings-card-header">
                <h3>Profil &amp; Keamanan Akun Admin</h3>
                <p class="settings-card-description">Perbarui identitas akun dan kata sandi admin.</p>
            </header>
            <div class="settings-card-body">
                <form class="settings-form" method="POST" action="{{ route('admin.profile.update') }}">
                    @csrf
                    <div class="settings-field">
                        <label for="admin-name">Nama Lengkap Admin</label>
                        <input id="admin-name" name="name" type="text" class="settings-input" value="{{ old('name', auth()->user()->name) }}" autocomplete="name" maxlength="255" required>
                    </div>
                    <div class="settings-field">
                        <label for="admin-email">Alamat Email Admin</label>
                        <input id="admin-email" name="email" type="email" class="settings-input" value="{{ old('email', auth()->user()->email) }}" autocomplete="email" maxlength="255" required>
                    </div>
                    <div class="settings-field">
                        <label for="admin-phone">Nomor Telepon/WhatsApp Admin</label>
                        <input id="admin-phone" name="phone" type="tel" class="settings-input" value="{{ old('phone', auth()->user()->phone) }}" autocomplete="tel" maxlength="20" required>
                    </div>
                    <div class="settings-section">
                        <h4 class="settings-section-title">Ubah Password</h4>
                        <div class="settings-form">
                            <div class="settings-field">
                                <label for="admin-password">Password Baru</label>
                                <input id="admin-password" name="password" type="password" class="settings-input" autocomplete="new-password" minlength="6">
                                <span class="settings-help">Opsional. Kosongkan jika tidak ingin mengubah password (minimal 6 karakter).</span>
                            </div>
                            <div class="settings-field">
                                <label for="admin-password-confirmation">Konfirmasi Password Baru</label>
                                <input id="admin-password-confirmation" name="password_confirmation" type="password" class="settings-input" autocomplete="new-password" minlength="6">
                            </div>
                        </div>
                    </div>
                    <div class="settings-action">
                        <button type="submit" class="settings-primary-button">Perbarui Profil &amp; Password</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="settings-card">
            <header class="settings-card-header">
                <h3>Konfigurasi Operasional CUKON</h3>
                <p class="settings-card-description">Kelola jangkauan layanan, respons pesanan, kas barber, dan loyalitas.</p>
            </header>
            <div class="settings-card-body">
                <form class="settings-form" @submit.prevent="saveSettings">
                    <div class="settings-section">
                        <h4 class="settings-section-title">Jangkauan &amp; Transportasi</h4>
                        <div class="settings-fields-grid">
                            <div class="settings-field">
                                <label for="travel-fee">Travel Fee per KM</label>
                                <div class="settings-input-group">
                                    <span class="settings-input-affix">Rp</span>
                                    <input id="travel-fee" type="number" class="settings-input" x-model.number="settings.travel_fee_per_km" min="0" step="500">
                                </div>
                            </div>
                            <div class="settings-field">
                                <label for="service-radius">Radius Layanan Maksimal</label>
                                <div class="settings-input-group">
                                    <input id="service-radius" type="number" class="settings-input" x-model.number="settings.max_service_radius_km" min="1" step="1">
                                    <span class="settings-input-affix">KM</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="settings-section">
                        <h4 class="settings-section-title">Waktu &amp; Respon Pesanan</h4>
                        <div class="settings-fields-grid">
                            <div class="settings-field">
                                <label for="order-timeout">Timeout Terima Order</label>
                                <div class="settings-input-group">
                                    <input id="order-timeout" type="number" class="settings-input" x-model.number="settings.order_accept_timeout_seconds" min="10" step="1">
                                    <span class="settings-input-affix">detik</span>
                                </div>
                            </div>
                            <div class="settings-field">
                                <label for="search-timeout">Maksimal Waktu Pencarian Barber</label>
                                <div class="settings-input-group">
                                    <input id="search-timeout" type="number" class="settings-input" x-model.number="settings.max_searching_wait_seconds" min="60" step="1">
                                    <span class="settings-input-affix">detik</span>
                                </div>
                            </div>
                            <div class="settings-field">
                                <label for="no-show-timeout">Waktu Tunggu Pelanggan No-Show</label>
                                <div class="settings-input-group">
                                    <input id="no-show-timeout" type="number" class="settings-input" x-model.number="settings.no_show_wait_seconds" min="60" step="1">
                                    <span class="settings-input-affix">detik</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="settings-section">
                        <h4 class="settings-section-title">Kas Barber &amp; Poin Loyalitas</h4>
                        <div class="settings-fields-grid">
                            <div class="settings-field">
                                <label for="max-balance">Batas Maksimal Kas Dipegang Barber</label>
                                <div class="settings-input-group">
                                    <span class="settings-input-affix">Rp</span>
                                    <input id="max-balance" type="number" class="settings-input" x-model.number="settings.max_outstanding_balance" min="0" step="50000">
                                </div>
                            </div>
                            <div class="settings-field">
                                <label for="loyalty-points">Poin Loyalitas per Rp Transaksi</label>
                                <input id="loyalty-points" type="number" class="settings-input" x-model.number="settings.loyalty_points_per_idr" min="0" step="0.001">
                            </div>
                            <div class="settings-field">
                                <label for="loyalty-value">Nilai Tukar 1 Poin</label>
                                <div class="settings-input-group">
                                    <span class="settings-input-affix">Rp</span>
                                    <input id="loyalty-value" type="number" class="settings-input" x-model.number="settings.loyalty_point_value_idr" min="1" step="1">
                                </div>
                            </div>
                            <div class="settings-field">
                                <label for="platform-fee">Platform Fee Rate Default</label>
                                <div class="settings-input-group">
                                    <input id="platform-fee" type="number" class="settings-input" x-model.number="displayPlatformFeeRate" min="0" max="100" step="1">
                                    <span class="settings-input-affix">%</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="settings-action">
                        <button type="submit" class="settings-primary-button" :disabled="loading" x-text="loading ? 'Menyimpan...' : 'Simpan Konfigurasi Operasional'"></button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('settingsManager', () => ({
            loading: false,
            displayPlatformFeeRate: 20,
            toast: { show: false, message: '', type: 'success' },
            toastTimeout: null,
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
                    this.settings.platform_fee_rate = Number(value) / 100;
                });
                const profileSuccess = this.$root.dataset.profileSuccess;
                const profileError = this.$root.dataset.profileError;
                if (profileError || profileSuccess) {
                    this.showToast(profileError || profileSuccess, profileError ? 'error' : 'success');
                }
                await this.fetchSettings();
            },

            destroy() {
                window.clearTimeout(this.toastTimeout);
            },

            async fetchSettings() {
                const token = localStorage.getItem('admin_token');
                if (!token) {
                    window.location.href = '/admin/login';
                    return;
                }
                try {
                    const res = await window.adminFetch('/api/v1/admin/settings', {
                        headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' }
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success || !data.data) {
                        throw new Error(data.message || 'Gagal memuat konfigurasi operasional.');
                    }
                    for (const [key, value] of Object.entries(data.data)) {
                        if (key in this.settings) {
                            this.settings[key] = Number(value);
                        }
                    }
                    this.displayPlatformFeeRate = Math.round(this.settings.platform_fee_rate * 100);
                } catch (error) {
                    if (error.message !== 'Unauthorized') {
                        console.error('Fetch settings error:', error);
                        this.showToast(error.message || 'Gagal memuat konfigurasi operasional.', 'error');
                    }
                }
            },

            async saveSettings() {
                const token = localStorage.getItem('admin_token');
                if (!token) {
                    window.location.href = '/admin/login';
                    return;
                }
                this.loading = true;
                try {
                    const res = await window.adminFetch('/api/v1/admin/settings', {
                        method: 'PUT',
                        headers: {
                            'Authorization': 'Bearer ' + token,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(this.settings)
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        throw new Error(data.message || 'Gagal menyimpan konfigurasi operasional.');
                    }
                    this.showToast(data.message || 'Konfigurasi operasional berhasil disimpan.', 'success');
                } catch (error) {
                    if (error.message !== 'Unauthorized') {
                        console.error('Save settings error:', error);
                        this.showToast(error.message || 'Gagal menyimpan konfigurasi operasional.', 'error');
                    }
                } finally {
                    this.loading = false;
                }
            },

            showToast(message, type = 'success') {
                window.clearTimeout(this.toastTimeout);
                this.toast = { show: true, message, type };
                this.toastTimeout = window.setTimeout(() => {
                    this.toast.show = false;
                }, 4000);
            }
        }));
    });
</script>
@endsection
