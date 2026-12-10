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
    .settings-password-wrap { position: relative; }
    .settings-password-input { padding-right: 40px; }
    .settings-password-toggle {
        position: absolute;
        top: 50%;
        right: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        padding: 0;
        border: 0;
        background: transparent;
        color: #777A82;
        cursor: pointer;
        transform: translateY(-50%);
    }
    .settings-password-toggle:hover { color: #8C5E14; }
    .settings-password-toggle:focus-visible {
        border-radius: 4px;
        outline: 2px solid rgba(184, 134, 46, 0.45);
        outline-offset: 2px;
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
                        @php
                            $rawPhone = old('phone', auth()->user()->phone ?? '');
                            $displayPhone = preg_replace('/^\+?62/', '0', $rawPhone);
                        @endphp
                        <input id="admin-phone" name="phone" type="tel" class="settings-input" value="{{ $displayPhone }}" autocomplete="tel" maxlength="20" required>
                    </div>
                    <div class="settings-section">
                        <h4 class="settings-section-title">Ubah Password</h4>
                        <div class="settings-form">
                            <div class="settings-field">
                                <label for="admin-password">Password Baru</label>
                                <div class="settings-password-wrap" x-data="{ showNewPassword: false }">
                                    <input id="admin-password" name="password" :type="showNewPassword ? 'text' : 'password'" class="settings-input settings-password-input" autocomplete="new-password" minlength="8">
                                    <button type="button" class="settings-password-toggle" @click="showNewPassword = !showNewPassword" :aria-label="showNewPassword ? 'Sembunyikan password baru' : 'Tampilkan password baru'" :aria-pressed="showNewPassword">
                                        <svg x-show="!showNewPassword" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg x-show="showNewPassword" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.3 0 2.5-.3 3.5-.8"/></svg>
                                    </button>
                                </div>
                                <span class="settings-help">Opsional. Kosongkan jika tidak ingin mengubah password (minimal 8 karakter).</span>
                            </div>
                            <div class="settings-field">
                                <label for="admin-password-confirmation">Konfirmasi Password Baru</label>
                                <div class="settings-password-wrap" x-data="{ showConfirmPassword: false }">
                                    <input id="admin-password-confirmation" name="password_confirmation" :type="showConfirmPassword ? 'text' : 'password'" class="settings-input settings-password-input" autocomplete="new-password" minlength="8">
                                    <button type="button" class="settings-password-toggle" @click="showConfirmPassword = !showConfirmPassword" :aria-label="showConfirmPassword ? 'Sembunyikan konfirmasi password' : 'Tampilkan konfirmasi password'" :aria-pressed="showConfirmPassword">
                                        <svg x-show="!showConfirmPassword" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg x-show="showConfirmPassword" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.3 0 2.5-.3 3.5-.8"/></svg>
                                    </button>
                                </div>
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
                <p class="settings-card-description">Kelola tarif transportasi, jangkauan layanan, batas waktu pesanan, dan limit kas kantor.</p>
            </header>
            <div class="settings-card-body">
                <form class="settings-form" @submit.prevent="saveSettings">
                    <div class="settings-section">
                        <h4 class="settings-section-title">Tarif &amp; Jangkauan Layanan</h4>
                        <div class="settings-fields-grid">
                            <div class="settings-field">
                                <label for="travel-fee">Biaya Transportasi per KM</label>
                                <div class="settings-input-group">
                                    <span class="settings-input-affix">Rp</span>
                                    <input id="travel-fee" type="text" inputmode="numeric" class="settings-input" x-model="currencyInputs.travel_fee_per_km" @input="formatCurrencyInput('travel_fee_per_km', $event)" autocomplete="off">
                                </div>
                                <span class="settings-help">Tarif ongkos perjalanan barber ke lokasi pelanggan per kilometer</span>
                            </div>
                            <div class="settings-field">
                                <label for="service-radius">Radius Layanan Maksimal</label>
                                <div class="settings-input-group">
                                    <input id="service-radius" type="number" class="settings-input" x-model.number="settings.max_service_radius_km" min="1" step="1">
                                    <span class="settings-input-affix">KM</span>
                                </div>
                                <span class="settings-help">Batas jarak maksimal pelanggan dapat memesan layanan cukur ke lokasi</span>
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
                        </div>
                    </div>

                    <div class="settings-section">
                        <h4 class="settings-section-title">Limit Kas Pegawai Barber</h4>
                        <div class="settings-fields-grid">
                            <div class="settings-field" style="grid-column:1 / -1;">
                                <label for="max-balance">Batas Maksimal Kas Dipegang Barber</label>
                                <div class="settings-input-group">
                                    <span class="settings-input-affix">Rp</span>
                                    <input id="max-balance" type="text" inputmode="numeric" class="settings-input" x-model="currencyInputs.max_outstanding_balance" @input="formatCurrencyInput('max_outstanding_balance', $event)" autocomplete="off">
                                </div>
                                <span class="settings-help">Jika kas tunai yang dipegang melewati batas ini, akun barber otomatis diblokir dari status Online sampai setoran diserahkan ke admin.</span>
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
            toast: { show: false, message: '', type: 'success' },
            toastTimeout: null,
            settings: {
                travel_fee_per_km: 3000,
                max_service_radius_km: 15,
                order_accept_timeout_seconds: 30,
                max_searching_wait_seconds: 900,
                max_outstanding_balance: 500000
            },
            currencyInputs: {
                travel_fee_per_km: new Intl.NumberFormat('id-ID').format(3000),
                max_outstanding_balance: new Intl.NumberFormat('id-ID').format(500000)
            },

            async init() {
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
                    for (const key of Object.keys(this.settings)) {
                        if (key in data.data) this.settings[key] = Number(data.data[key]);
                    }
                    this.currencyInputs.travel_fee_per_km = this.formatCurrency(this.settings.travel_fee_per_km);
                    this.currencyInputs.max_outstanding_balance = this.formatCurrency(this.settings.max_outstanding_balance);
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
                    const activeSettings = {
                        travel_fee_per_km: this.parseCurrency(this.currencyInputs.travel_fee_per_km),
                        max_service_radius_km: this.settings.max_service_radius_km,
                        order_accept_timeout_seconds: this.settings.order_accept_timeout_seconds,
                        max_searching_wait_seconds: this.settings.max_searching_wait_seconds,
                        max_outstanding_balance: this.parseCurrency(this.currencyInputs.max_outstanding_balance)
                    };
                    const res = await window.adminFetch('/api/v1/admin/settings', {
                        method: 'PUT',
                        headers: {
                            'Authorization': 'Bearer ' + token,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(activeSettings)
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

            formatCurrencyInput(key, event) {
                const digits = String(event.target.value).replace(/\D/g, '');
                const formatted = digits ? this.formatCurrency(Number(digits)) : '';
                this.currencyInputs[key] = formatted;
                event.target.value = formatted;
                event.target.setSelectionRange(formatted.length, formatted.length);
            },

            formatCurrency(value) {
                return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
            },

            parseCurrency(value) {
                return Number(String(value).replace(/\D/g, ''));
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
