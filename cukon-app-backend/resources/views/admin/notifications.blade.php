@extends('admin.layout')

@section('title', 'Notifikasi — CUKON Admin')
@section('page-title', 'Pusat Notifikasi')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>

<style>
    /* Styling & Luxury Elements for Push Notifications */
    .toast-banner {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 2000;
        padding: 14px 22px;
        border-radius: 12px;
        color: #FFFFFF;
        font-family: 'Manrope', sans-serif;
        font-weight: 600;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 12px;
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
        max-width: min(460px, calc(100vw - 32px));
        transition: opacity 0.3s ease, transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .toast-success {
        background: #10B981;
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
    }
    .toast-error {
        background: #EF4444;
        box-shadow: 0 10px 25px rgba(239, 68, 68, 0.3);
    }
    .toast-hidden {
        opacity: 0;
        transform: translateY(-16px);
        pointer-events: none;
    }

    /* Smartphone Mockup Preview */
    .phone-mockup {
        width: 320px;
        height: 620px;
        background: #0F1015;
        border-radius: 44px;
        box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.35), 0 0 0 10px #22232A, 0 0 0 12px #343640;
        position: relative;
        overflow: hidden;
        margin: 0 auto;
        border: 4px solid #14151B;
    }
    .phone-notch {
        width: 110px;
        height: 24px;
        background: #000;
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        border-bottom-left-radius: 16px;
        border-bottom-right-radius: 16px;
        z-index: 30;
    }
    .phone-camera {
        width: 10px;
        height: 10px;
        background: #1A1A24;
        border-radius: 50%;
        position: absolute;
        top: 6px;
        right: 28px;
    }
    .phone-speaker {
        width: 38px;
        height: 4px;
        background: #252630;
        border-radius: 4px;
        position: absolute;
        top: 8px;
        left: 50%;
        transform: translateX(-50%);
    }
    .phone-screen {
        width: 100%;
        height: 100%;
        background: linear-gradient(160deg, #181920 0%, #0D0E12 100%);
        padding: 42px 14px 20px 14px;
        display: flex;
        flex-direction: column;
        position: relative;
        color: #FFFFFF;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }
    .phone-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 11px;
        font-weight: 600;
        color: #A0A2B0;
        padding: 0 8px 16px 8px;
    }
    .phone-notification-card {
        background: rgba(255, 255, 255, 0.92);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        color: #1A1A1D;
        border-radius: 18px;
        padding: 12px 14px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: all 0.25s ease;
        animation: notificationPop 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }
    @keyframes notificationPop {
        0% { transform: scale(0.92) translateY(-8px); opacity: 0; }
        100% { transform: scale(1) translateY(0); opacity: 1; }
    }
    .phone-home-indicator {
        position: absolute;
        bottom: 8px;
        left: 50%;
        transform: translateX(-50%);
        width: 120px;
        height: 4px;
        background: rgba(255, 255, 255, 0.4);
        border-radius: 10px;
    }

    /* Category Badges */
    .badge-cat-update { background: #E0F2FE; color: #0369A1; border: 1px solid #BAE6FD; }
    .badge-cat-maintenance { background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; }
    .badge-cat-promo { background: #FBF3E3; color: #B8862E; border: 1px solid #E0BB6E; }
    .badge-cat-announcement { background: #DCFCE7; color: #15803D; border: 1px solid #BBF7D0; }

    /* Custom Input Focus */
    .cukon-input:focus {
        border-color: #B8862E !important;
        box-shadow: 0 0 0 3px rgba(184, 134, 46, 0.15) !important;
    }

    /* Preset Quick Buttons */
    .preset-pill {
        font-size: 11px;
        padding: 4px 10px;
        border-radius: 20px;
        background: #F1F2F4;
        color: #4B4D52;
        border: 1px solid #E5E5E7;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .preset-pill:hover {
        background: #FBF3E3;
        color: #B8862E;
        border-color: #E0BB6E;
    }
</style>

<div class="content-wrapper max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

    {{-- Toast Notification --}}
    @if(session('success'))
        <div id="toastSuccess" class="toast-banner toast-success">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div id="toastError" class="toast-banner toast-error">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
            </svg>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Header Page --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 tracking-tight font-heading">Pusat Notifikasi</h1>
            <p class="text-sm text-gray-500 mt-0.5">Kelola dan siarkan push notifikasi langsung ke smartphone pengguna CUKON (Firebase Cloud Messaging).</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="#history-section" class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition shadow-sm">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                Lihat Riwayat
            </a>
        </div>
    </div>

    {{-- KPI Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        {{-- Stat 1 --}}
        <div class="bg-white border border-gray-200/80 rounded-xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Total Notifikasi</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1 font-heading">{{ number_format($totalSent ?? 0) }}</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Terkirim sepanjang masa</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-[#B8862E] flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                </svg>
            </div>
        </div>

        {{-- Stat 2 --}}
        <div class="bg-white border border-gray-200/80 rounded-xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Bulan Ini</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1 font-heading">{{ number_format($thisMonthCount ?? 0) }}</h3>
                <p class="text-[11px] text-emerald-600 font-medium mt-0.5">{{ now()->translatedFormat('F Y') }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
            </div>
        </div>

        {{-- Stat 3 --}}
        <div class="bg-white border border-gray-200/80 rounded-xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Perangkat Aktif (FCM)</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1 font-heading">{{ number_format($activeDevicesCount ?? 0) }}</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">Token FCM terdaftar</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                </svg>
            </div>
        </div>

        {{-- Stat 4 --}}
        <div class="bg-white border border-gray-200/80 rounded-xl p-4 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Total Audiens</p>
                <h3 class="text-2xl font-bold text-gray-900 mt-1 font-heading">{{ number_format($totalUsersCount ?? 0) }}</h3>
                <p class="text-[11px] text-gray-400 mt-0.5">{{ $customerCount ?? 0 }} Pelanggan • {{ $barberCount ?? 0 }} Barber</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
            </div>
        </div>
    </div>

    {{-- Main 2-Column Split: Composer Form (Left) & Mobile Mockup (Right) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start mb-12">

        {{-- LEFT COLUMN: Notification Composer Form --}}
        <div class="lg:col-span-7 bg-white border border-gray-200/90 rounded-2xl p-6 shadow-sm">
            <div class="flex items-center justify-between pb-4 border-b border-gray-100 mb-6">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#B8862E]"></span>
                    <h2 class="text-base font-bold text-gray-900 font-heading">Siarkan Notifikasi Baru</h2>
                </div>
                <span class="text-xs text-gray-400 font-medium">FCM Broadcast Engine</span>
            </div>

            <form id="notificationForm" action="{{ route('admin.notifications.store') }}" method="POST">
                @csrf

                {{-- 1. Kategori Notifikasi --}}
                <div class="mb-5">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2.5">
                        Kategori Notifikasi <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="category" value="update" class="peer sr-only" checked onchange="updatePreview()">
                            <div class="p-3 text-center border-2 border-gray-200 rounded-xl peer-checked:border-sky-500 peer-checked:bg-sky-50/60 hover:bg-gray-50 transition">
                                <span class="text-xl block mb-1">🚀</span>
                                <span class="text-xs font-bold text-gray-800 peer-checked:text-sky-700 block">Update</span>
                                <span class="text-[10px] text-gray-400">Versi Baru</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="category" value="maintenance" class="peer sr-only" onchange="updatePreview()">
                            <div class="p-3 text-center border-2 border-gray-200 rounded-xl peer-checked:border-amber-500 peer-checked:bg-amber-50/60 hover:bg-gray-50 transition">
                                <span class="text-xl block mb-1">🛠️</span>
                                <span class="text-xs font-bold text-gray-800 peer-checked:text-amber-800 block">Maintenance</span>
                                <span class="text-[10px] text-gray-400">Pemeliharaan</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="category" value="promo" class="peer sr-only" onchange="updatePreview()">
                            <div class="p-3 text-center border-2 border-gray-200 rounded-xl peer-checked:border-[#B8862E] peer-checked:bg-amber-50/40 hover:bg-gray-50 transition">
                                <span class="text-xl block mb-1">🎁</span>
                                <span class="text-xs font-bold text-gray-800 peer-checked:text-[#B8862E] block">Promo</span>
                                <span class="text-[10px] text-gray-400">Diskon/Voucher</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="category" value="announcement" class="peer sr-only" onchange="updatePreview()">
                            <div class="p-3 text-center border-2 border-gray-200 rounded-xl peer-checked:border-emerald-500 peer-checked:bg-emerald-50/60 hover:bg-gray-50 transition">
                                <span class="text-xl block mb-1">📢</span>
                                <span class="text-xs font-bold text-gray-800 peer-checked:text-emerald-700 block">Pengumuman</span>
                                <span class="text-[10px] text-gray-400">Info Umum</span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- 2. Target Penerima --}}
                <div class="mb-5">
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2.5">
                        Target Penerima <span class="text-red-500">*</span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <label class="cursor-pointer">
                            <input type="radio" name="target" value="all" class="peer sr-only" checked onchange="updatePreview()">
                            <div class="p-3 border-2 border-gray-200 rounded-xl peer-checked:border-[#B8862E] peer-checked:bg-amber-50/30 hover:bg-gray-50 transition flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="text-base">👥</span>
                                    <div>
                                        <p class="text-xs font-bold text-gray-900">Semua Pengguna</p>
                                        <p class="text-[10px] text-gray-400">Pelanggan & Barber</p>
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-full">{{ $totalUsersCount ?? 0 }}</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="target" value="customer" class="peer sr-only" onchange="updatePreview()">
                            <div class="p-3 border-2 border-gray-200 rounded-xl peer-checked:border-[#B8862E] peer-checked:bg-amber-50/30 hover:bg-gray-50 transition flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="text-base">👤</span>
                                    <div>
                                        <p class="text-xs font-bold text-gray-900">Pelanggan</p>
                                        <p class="text-[10px] text-gray-400">Khusus Customer</p>
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-full">{{ $customerCount ?? 0 }}</span>
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="target" value="barber" class="peer sr-only" onchange="updatePreview()">
                            <div class="p-3 border-2 border-gray-200 rounded-xl peer-checked:border-[#B8862E] peer-checked:bg-amber-50/30 hover:bg-gray-50 transition flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="text-base">💇‍♂️</span>
                                    <div>
                                        <p class="text-xs font-bold text-gray-900">Mitra Barber</p>
                                        <p class="text-[10px] text-gray-400">Khusus Kapster</p>
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-full">{{ $barberCount ?? 0 }}</span>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Template Preset Cepat --}}
                <div class="mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Template Siap Pakai:</span>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button type="button" onclick="applyTemplate('update')" class="preset-pill">🚀 Update Versi Baru</button>
                        <button type="button" onclick="applyTemplate('maintenance')" class="preset-pill">🛠️ Jadwal Maintenance</button>
                        <button type="button" onclick="applyTemplate('promo')" class="preset-pill">🎁 Promo Diskon 20%</button>
                        <button type="button" onclick="applyTemplate('tips')" class="preset-pill">💡 Pengumuman Operasional</button>
                    </div>
                </div>

                {{-- 3. Judul Notifikasi --}}
                <div class="mb-4">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="inputTitle" class="text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Judul Notifikasi <span class="text-red-500">*</span>
                        </label>
                        <span id="titleCounter" class="text-[11px] text-gray-400 font-mono">0 / 60</span>
                    </div>
                    <input type="text" id="inputTitle" name="title" maxlength="60" required
                        placeholder="Contoh: Pembaruan Aplikasi CUKON v1.2 Tersedia!"
                        class="cukon-input w-full px-3.5 py-2.5 text-sm bg-gray-50/50 border border-gray-300 rounded-xl text-gray-900 placeholder-gray-400 focus:bg-white transition"
                        oninput="updatePreview()">
                </div>

                {{-- 4. Pesan Notifikasi --}}
                <div class="mb-4">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="inputMessage" class="text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Isi Pesan Notifikasi <span class="text-red-500">*</span>
                        </label>
                        <span id="messageCounter" class="text-[11px] text-gray-400 font-mono">0 / 200</span>
                    </div>
                    <textarea id="inputMessage" name="message" rows="3" maxlength="200" required
                        placeholder="Tuliskan isi pesan notifikasi yang jelas dan menarik untuk pengguna..."
                        class="cukon-input w-full px-3.5 py-2.5 text-sm bg-gray-50/50 border border-gray-300 rounded-xl text-gray-900 placeholder-gray-400 focus:bg-white transition"
                        oninput="updatePreview()"></textarea>
                </div>

                {{-- 5. URL Tindakan (Opsional) --}}
                <div class="mb-6">
                    <label for="inputActionUrl" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Tautan / URL Tindakan <span class="text-gray-400 font-normal">(Opsional)</span>
                    </label>
                    <input type="text" id="inputActionUrl" name="action_url" maxlength="255"
                        placeholder="https://cukon.cgn.my.id/download-apk atau deep-link aplikasi"
                        class="cukon-input w-full px-3.5 py-2.5 text-sm bg-gray-50/50 border border-gray-300 rounded-xl text-gray-900 placeholder-gray-400 focus:bg-white transition">
                    <p class="text-[11px] text-gray-400 mt-1">Jika diisi, user akan diarahkan ke tautan ini saat mengetuk notifikasi.</p>
                </div>

                {{-- Tombol Submit --}}
                <div class="pt-2">
                    <button type="button" onclick="confirmBroadcast()"
                        class="w-full inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-[#B8862E] to-[#9E7224] hover:from-[#9E7224] hover:to-[#835E1C] active:scale-[0.99] transition shadow-md shadow-[#B8862E]/25">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                        </svg>
                        Siarkan Notifikasi Sekarang
                    </button>
                    <p class="text-center text-[11px] text-gray-400 mt-2">Notifikasi akan langsung dikirim ke seluruh perangkat yang terhubung melalui FCM.</p>
                </div>
            </form>
        </div>

        {{-- RIGHT COLUMN: Interactive Smartphone Mockup Preview --}}
        <div class="lg:col-span-5 flex flex-col items-center">
            <div class="text-center mb-3">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Live Device Preview
                </span>
                <p class="text-xs text-gray-400 mt-1">Pratinjau tampilan notifikasi di layar smartphone pengguna</p>
            </div>

            <div class="phone-mockup">
                <div class="phone-notch">
                    <div class="phone-speaker"></div>
                    <div class="phone-camera"></div>
                </div>

                <div class="phone-screen">
                    {{-- Status Bar --}}
                    <div class="phone-bar">
                        <span id="previewTime">{{ now()->format('H:i') }}</span>
                        <div class="flex items-center gap-1.5">
                            {{-- Signal --}}
                            <svg class="w-3.5 h-3.5 text-gray-300" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 3c-4.97 0-9 4.03-9 9 0 2.12.74 4.07 1.97 5.61L4.35 18.25C3.52 16.51 3 14.33 3 12c0-4.97 4.03-9 9-9s9 4.03 9 9c0 2.33-.52 4.51-1.35 6.25l-.62-.64C20.26 16.07 21 14.12 21 12c0-4.97-4.03-9-9-9z"/>
                            </svg>
                            {{-- Wifi --}}
                            <svg class="w-3.5 h-3.5 text-gray-300" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M12 4C7.31 4 3.07 5.9 0 8.98L12 21 24 8.98C20.93 5.9 16.69 4 12 4z"/>
                            </svg>
                            {{-- Battery --}}
                            <div class="w-5 h-2.5 border border-gray-400 rounded-sm p-0.5 flex items-center">
                                <div class="w-full h-full bg-emerald-400 rounded-2xs"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Mockup Clock on Screen --}}
                    <div class="text-center my-4">
                        <div class="text-4xl font-light text-white/90 font-mono tracking-tight">{{ now()->format('H:i') }}</div>
                        <div class="text-xs text-white/60 font-medium mt-0.5">{{ now()->translatedFormat('l, d F') }}</div>
                    </div>

                    {{-- Live Push Notification Card --}}
                    <div class="phone-notification-card">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <div class="flex items-center gap-1.5">
                                {{-- App Icon --}}
                                <div class="w-4 h-4 rounded-md bg-[#1A1A1D] flex items-center justify-center p-0.5 flex-shrink-0">
                                    <img src="{{ asset('assets/cukon.png') }}" alt="CUKON" class="w-full h-full object-contain">
                                </div>
                                <span class="text-[11px] font-bold text-gray-800 tracking-tight">CUKON</span>
                                <span id="previewCatBadge" class="text-[9px] font-bold px-1.5 py-0.2 rounded-full badge-cat-update">Update</span>
                            </div>
                            <span class="text-[10px] text-gray-400 font-medium">Baru saja</span>
                        </div>

                        {{-- Notification Title --}}
                        <div id="previewTitle" class="text-xs font-bold text-gray-900 leading-snug line-clamp-2">
                            Pembaruan Aplikasi CUKON Tersedia!
                        </div>

                        {{-- Notification Body --}}
                        <div id="previewBody" class="text-[11px] text-gray-600 mt-1 leading-relaxed line-clamp-3">
                            Segera update aplikasi CUKON Anda ke versi terbaru untuk menikmati fitur dan peningkatan performa layanan.
                        </div>

                        <div class="mt-2.5 pt-2 border-t border-gray-100 flex items-center justify-between">
                            <span id="previewTarget" class="text-[9px] font-semibold text-gray-400 uppercase tracking-wider">👥 Semua Pengguna</span>
                            <span class="text-[9px] text-[#B8862E] font-bold flex items-center gap-0.5">
                                Geser untuk buka &rarr;
                            </span>
                        </div>
                    </div>

                    {{-- Bottom Home Indicator --}}
                    <div class="phone-home-indicator"></div>
                </div>
            </div>
        </div>

    </div>

    {{-- Confirmation Modal --}}
    <div id="confirmModal" class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-gray-100 transform transition-all">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-[#B8862E] flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-gray-900 font-heading">Konfirmasi Siaran Notifikasi</h3>
            <p class="text-xs text-gray-500 mt-1">Pastikan judul dan pesan sudah benar. Notifikasi akan langsung dikirimkan ke perangkat pengguna.</p>

            <div class="my-4 p-3.5 bg-gray-50 rounded-xl border border-gray-200/80 text-xs space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-gray-500">Kategori:</span>
                    <span id="modalCat" class="font-bold text-gray-800">Update</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Target Audiens:</span>
                    <span id="modalTarget" class="font-bold text-gray-800">Semua Pengguna</span>
                </div>
                <div class="pt-1.5 border-t border-gray-200">
                    <span class="text-gray-500 block mb-0.5">Judul:</span>
                    <span id="modalTitle" class="font-bold text-gray-900 block truncate">...</span>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="button" onclick="closeConfirmModal()"
                    class="px-4 py-2.5 text-xs font-bold text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition">
                    Batal
                </button>
                <button type="button" onclick="executeSubmit()"
                    class="px-5 py-2.5 text-xs font-bold text-white bg-[#B8862E] hover:bg-[#9E7224] rounded-xl transition shadow-md shadow-[#B8862E]/20">
                    Ya, Siarkan Sekarang
                </button>
            </div>
        </div>
    </div>

    {{-- BOTTOM SECTION: History & Logs Table --}}
    <div id="history-section" class="bg-white border border-gray-200/90 rounded-2xl shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-gray-900 font-heading">Riwayat Pengiriman Notifikasi</h3>
                <p class="text-xs text-gray-400 mt-0.5">Daftar notifikasi yang telah disiarkan ke pengguna</p>
            </div>

            {{-- Filter Bar --}}
            <form method="GET" action="{{ route('admin.notifications') }}" class="flex flex-wrap items-center gap-2">
                <select name="category" onchange="this.form.submit()" class="text-xs bg-gray-50 border border-gray-300 rounded-lg px-2.5 py-1.5 text-gray-700 focus:bg-white transition">
                    <option value="all">Semua Kategori</option>
                    <option value="update" {{ request('category') == 'update' ? 'selected' : '' }}>🚀 Update</option>
                    <option value="maintenance" {{ request('category') == 'maintenance' ? 'selected' : '' }}>🛠️ Maintenance</option>
                    <option value="promo" {{ request('category') == 'promo' ? 'selected' : '' }}>🎁 Promo</option>
                    <option value="announcement" {{ request('category') == 'announcement' ? 'selected' : '' }}>📢 Pengumuman</option>
                </select>

                <select name="target" onchange="this.form.submit()" class="text-xs bg-gray-50 border border-gray-300 rounded-lg px-2.5 py-1.5 text-gray-700 focus:bg-white transition">
                    <option value="all">Semua Target</option>
                    <option value="customer" {{ request('target') == 'customer' ? 'selected' : '' }}>👤 Pelanggan</option>
                    <option value="barber" {{ request('target') == 'barber' ? 'selected' : '' }}>💇‍♂️ Barber</option>
                </select>

                @if(request()->hasAny(['category', 'target', 'search']))
                    <a href="{{ route('admin.notifications') }}" class="text-xs text-red-600 hover:underline px-2">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200/80 text-[11px] font-bold text-gray-500 uppercase tracking-wider">
                        <th class="py-3 px-4">Waktu Kirim</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4">Target Audiens</th>
                        <th class="py-3 px-4">Konten Notifikasi</th>
                        <th class="py-3 px-4">Estimasi Penerima</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs text-gray-700">
                    @forelse($notifications as $notif)
                        <tr class="hover:bg-amber-50/30 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-semibold text-gray-900">{{ $notif->created_at->format('d M Y') }}</div>
                                <div class="text-[11px] text-gray-400">{{ $notif->created_at->format('H:i') }} WIB</div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($notif->category === 'update')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold badge-cat-update">🚀 Update</span>
                                @elseif($notif->category === 'maintenance')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold badge-cat-maintenance">🛠️ Maintenance</span>
                                @elseif($notif->category === 'promo')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold badge-cat-promo">🎁 Promo</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold badge-cat-announcement">📢 Pengumuman</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($notif->target === 'customer')
                                    <span class="inline-flex items-center gap-1 font-semibold text-blue-700">
                                        <span>👤</span> Pelanggan
                                    </span>
                                @elseif($notif->target === 'barber')
                                    <span class="inline-flex items-center gap-1 font-semibold text-amber-700">
                                        <span>💇‍♂️</span> Mitra Barber
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 font-semibold text-gray-800">
                                        <span>👥</span> Semua Pengguna
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 max-w-xs">
                                <div class="font-bold text-gray-900 truncate" title="{{ $notif->title }}">{{ $notif->title }}</div>
                                <div class="text-[11px] text-gray-500 line-clamp-1 mt-0.5" title="{{ $notif->message }}">{{ $notif->message }}</div>
                                @if($notif->action_url)
                                    <div class="text-[10px] text-[#B8862E] truncate mt-0.5">🔗 {{ $notif->action_url }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold text-gray-800">{{ number_format($notif->recipient_count) }}</span>
                                <span class="text-[10px] text-gray-400">user</span>
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Tersiar
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <form action="{{ route('admin.notifications.destroy', $notif->id) }}" method="POST" onsubmit="return confirm('Hapus log notifikasi ini dari riwayat?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-gray-400 hover:text-red-600 rounded-lg hover:bg-red-50 transition" title="Hapus Riwayat">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center">
                                <div class="w-14 h-14 rounded-2xl bg-amber-50 text-[#B8862E] flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                                    </svg>
                                </div>
                                <h4 class="text-sm font-bold text-gray-800">Belum Ada Riwayat Notifikasi</h4>
                                <p class="text-xs text-gray-400 mt-1">Gunakan formulir di atas untuk menyiarkan notifikasi pertama Anda.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($notifications, 'hasPages') && $notifications->hasPages())
            <div class="p-4 border-t border-gray-100">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>

</div>

<script>
    // Templates Presets
    const presets = {
        update: {
            category: 'update',
            target: 'all',
            title: 'Pembaruan CUKON v1.2 Siap Diunduh!',
            message: 'Nikmati performa pencarian barber lebih cepat dan tampilan baru yang lebih mulus. Buka dan perbarui aplikasi Anda sekarang.'
        },
        maintenance: {
            category: 'maintenance',
            target: 'all',
            title: 'Pemberitahuan Pemeliharaan Sistem',
            message: 'Halo Sobat CUKON, kami akan melakukan pemeliharaan server berkala malam ini pukul 23:00 - 01:00 WIB untuk peningkatan kualitas layanan.'
        },
        promo: {
            category: 'promo',
            target: 'customer',
            title: 'Potongan Rp 15.000 Spesial Hari Ini! ✂️',
            message: 'Gunakan promo CUKONGANTENG saat memesan barber hari ini. Kuota terbatas untuk 50 pelanggan pertama!'
        },
        tips: {
            category: 'announcement',
            target: 'all',
            title: 'Pengumuman Operasional CUKON',
            message: 'Layanan CUKON kini resmi menjangkau area baru di sekitarmu! Temukan mitra barber terbaik kami sekarang juga.'
        }
    };

    function applyTemplate(key) {
        const p = presets[key];
        if (!p) return;

        // Set category
        const catRadio = document.querySelector(`input[name="category"][value="${p.category}"]`);
        if (catRadio) catRadio.checked = true;

        // Set target
        const targetRadio = document.querySelector(`input[name="target"][value="${p.target}"]`);
        if (targetRadio) targetRadio.checked = true;

        // Set inputs
        document.getElementById('inputTitle').value = p.title;
        document.getElementById('inputMessage').value = p.message;

        updatePreview();
    }

    function updatePreview() {
        const titleInput = document.getElementById('inputTitle');
        const messageInput = document.getElementById('inputMessage');
        const titleVal = titleInput.value.trim();
        const messageVal = messageInput.value.trim();

        // Update counters
        document.getElementById('titleCounter').textContent = `${titleInput.value.length} / 60`;
        document.getElementById('messageCounter').textContent = `${messageInput.value.length} / 200`;

        // Update Mockup Title & Body
        document.getElementById('previewTitle').textContent = titleVal || 'Judul Notifikasi Anda Muncul Disini';
        document.getElementById('previewBody').textContent = messageVal || 'Isi pesan push notifikasi akan ditampilkan dengan rapi di sini persis seperti di ponsel pengguna.';

        // Category Badge
        const cat = document.querySelector('input[name="category"]:checked')?.value || 'announcement';
        const badge = document.getElementById('previewCatBadge');
        badge.className = 'text-[9px] font-bold px-1.5 py-0.2 rounded-full ';

        if (cat === 'update') {
            badge.textContent = '🚀 Update';
            badge.classList.add('badge-cat-update');
        } else if (cat === 'maintenance') {
            badge.textContent = '🛠️ Maintenance';
            badge.classList.add('badge-cat-maintenance');
        } else if (cat === 'promo') {
            badge.textContent = '🎁 Promo';
            badge.classList.add('badge-cat-promo');
        } else {
            badge.textContent = '📢 Pengumuman';
            badge.classList.add('badge-cat-announcement');
        }

        // Target label
        const target = document.querySelector('input[name="target"]:checked')?.value || 'all';
        const targetEl = document.getElementById('previewTarget');
        if (target === 'customer') {
            targetEl.textContent = '👤 Khusus Pelanggan';
        } else if (target === 'barber') {
            targetEl.textContent = '💇‍♂️ Khusus Barber';
        } else {
            targetEl.textContent = '👥 Semua Pengguna';
        }
    }

    // Modal Confirmation Handlers
    function confirmBroadcast() {
        const form = document.getElementById('notificationForm');
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const cat = document.querySelector('input[name="category"]:checked')?.value || 'announcement';
        const target = document.querySelector('input[name="target"]:checked')?.value || 'all';
        const title = document.getElementById('inputTitle').value;

        const catNames = { update: '🚀 Update Aplikasi', maintenance: '🛠️ Maintenance Sistem', promo: '🎁 Promo & Diskon', announcement: '📢 Pengumuman' };
        const targetNames = { all: '👥 Semua Pengguna (Pelanggan + Barber)', customer: '👤 Khusus Pelanggan', barber: '💇‍♂️ Khusus Mitra Barber' };

        document.getElementById('modalCat').textContent = catNames[cat] || cat;
        document.getElementById('modalTarget').textContent = targetNames[target] || target;
        document.getElementById('modalTitle').textContent = title;

        document.getElementById('confirmModal').classList.remove('hidden');
    }

    function closeConfirmModal() {
        document.getElementById('confirmModal').classList.add('hidden');
    }

    function executeSubmit() {
        closeConfirmModal();
        document.getElementById('notificationForm').submit();
    }

    // Auto dismiss toast after 4s
    setTimeout(() => {
        const toastS = document.getElementById('toastSuccess');
        const toastE = document.getElementById('toastError');
        if (toastS) toastS.classList.add('toast-hidden');
        if (toastE) toastE.classList.add('toast-hidden');
    }, 4500);

    // Initial render
    document.addEventListener('DOMContentLoaded', () => {
        updatePreview();
    });
</script>
@endsection
