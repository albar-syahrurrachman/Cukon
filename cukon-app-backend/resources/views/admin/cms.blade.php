@extends('admin.layout')

@section('title', 'Banner Promo — CUKON Admin')
@section('page-title', 'Banner Promo Website')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>

<style>
    .toast-banner {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 2000;
        padding: 12px 20px;
        border-radius: 10px;
        color: #FFFFFF;
        font-family: 'Manrope', sans-serif;
        font-weight: 600;
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        max-width: min(440px, calc(100vw - 32px));
        transition: opacity 0.25s ease, transform 0.25s ease;
    }
    .toast-success {
        background: #10B981;
        box-shadow: 0 10px 25px rgba(16, 185, 129, 0.35);
    }
    .toast-error {
        background: #EF4444;
        box-shadow: 0 10px 25px rgba(239, 68, 68, 0.35);
    }
    .toast-hidden {
        opacity: 0;
        transform: translateY(-8px) scale(0.96);
        pointer-events: none;
    }
    .toast-visible {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
    @media (max-width: 600px) {
        .toast-banner { top: 16px; right: 16px; left: 16px; max-width: none; }
    }

    /* Modal Backdrop & Card (Consistent with Admin Layout) */
    .cukon-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(18, 18, 18, 0.65);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 2050;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.2s ease;
    }
    .cukon-modal-backdrop.show {
        opacity: 1;
        pointer-events: auto;
    }
    .cukon-modal-card {
        background: #FFFFFF;
        border-radius: 18px;
        box-shadow: 0 20px 45px rgba(0, 0, 0, 0.22);
        overflow: hidden;
        width: 100%;
        max-width: 440px;
        transform: scale(0.95);
        transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .cukon-modal-backdrop.show .cukon-modal-card {
        transform: scale(1);
    }
</style>

<!-- Floating Toast Notifications (Matching Other Admin Pages) -->
@if(session('success'))
<div id="toastNotification" class="toast-banner toast-success toast-visible" role="status" aria-live="polite">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
        <polyline points="20 6 9 17 4 12"></polyline>
    </svg>
    <span>{{ session('success') }}</span>
</div>
@elseif($errors->any())
<div id="toastNotification" class="toast-banner toast-error toast-visible" role="status" aria-live="polite">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="12" y1="8" x2="12" y2="12"></line>
        <line x1="12" y1="16" x2="12.01" y2="16"></line>
    </svg>
    <span>{{ $errors->first() }}</span>
</div>
@endif

<div class="space-y-6">
    <!-- Top Action Bar (Specs + Actions without repetitive header) -->
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <!-- Compact Specs Bar -->
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/>
                    <path d="M3 9h18"/>
                </svg>
                <span>Rasio: <strong class="text-gray-900">16:9 Landscape</strong></span>
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200/70 bg-amber-50/80 px-2.5 py-1.5 text-xs font-medium text-[#7A5618] shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                <span>Ukuran Maksimal: <strong class="text-[#8C6420]">25 MB</strong></span>
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/>
                    <circle cx="9" cy="9" r="2"/>
                    <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                </svg>
                <span>Format: <strong class="text-gray-900">JPG, PNG, WebP</strong></span>
            </span>
        </div>

        <!-- Action Buttons: + Tambah Banner & Lihat Website -->
        <div class="flex items-center gap-2.5">
            <button type="button" onclick="addNewSlide()" class="inline-flex items-center gap-2 rounded-xl bg-[#FBF3E3] border border-[#E0BB6E] px-4 py-2 text-xs sm:text-sm font-semibold text-[#8C6420] shadow-sm transition hover:bg-[#B8862E] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#B8862E]">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"/>
                    <line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                <span>Tambah Banner</span>
            </button>

            <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-300">
                <span>Lihat Website</span>
                <svg class="h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                    <polyline points="15 3 21 3 21 9"/>
                    <line x1="10" y1="14" x2="21" y2="3"/>
                </svg>
            </a>
        </div>
    </div>

    <!-- Main Slider Form -->
    <form id="slider-form" action="{{ route('admin.cms.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- Dynamic Cards Grid -->
        <div id="banners-container" class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach($slides as $index => $slide)
                @php
                    $slideNumber = $index + 1;
                    $isActive = !empty($slide['is_active']);
                    $imageSrc = !empty($slide['image']) ? $slide['image'] : 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop';
                    $slideText = $slide['text'] ?? '';
                @endphp
                <div class="slide-card flex flex-col justify-between rounded-2xl border border-gray-200/90 bg-white p-5 shadow-sm transition duration-200 hover:shadow-md {{ $isActive ? '' : 'opacity-85' }}" data-index="{{ $index }}">
                    <!-- Hidden fields -->
                    <input type="hidden" name="slides[{{ $index }}][existing_image]" value="{{ $imageSrc }}" class="existing-image-input">

                    <div class="space-y-4">
                        <!-- Card Header: Number, Status Toggle, and Delete Button -->
                        <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                            <div class="flex items-center gap-2">
                                <span class="slide-badge flex h-6 w-6 items-center justify-center rounded-lg bg-gray-900 text-[11px] font-bold text-white">
                                    {{ sprintf('%02d', $slideNumber) }}
                                </span>
                                <div>
                                    <h2 class="slide-title text-sm font-semibold text-gray-900">Slide {{ sprintf('%02d', $slideNumber) }}</h2>
                                    <p class="slide-label text-[11px] text-gray-400">{{ $index === 0 ? 'Tampil Pertama (Hero)' : 'Slide Promo' }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <!-- Status Toggle Switch -->
                                <label class="inline-flex items-center cursor-pointer select-none" title="Aktifkan atau sembunyikan slide dari website">
                                    <input type="checkbox" name="slides[{{ $index }}][is_active]" value="1" class="sr-only peer status-toggle" {{ $isActive ? 'checked' : '' }} onchange="toggleSlideActive(this)">
                                    <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                                    <span class="status-text ml-1.5 text-xs font-semibold {{ $isActive ? 'text-emerald-700' : 'text-gray-400' }}">
                                        {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </label>

                                <!-- Delete Button (Hidden if only 1 slide remains) -->
                                <button type="button" onclick="openDeleteModal(this)" class="delete-btn rounded-lg p-1.5 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600 {{ count($slides) <= 1 ? 'hidden' : '' }}" title="Hapus Banner">
                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- 16:9 Image Preview Frame -->
                        <div class="group/image relative aspect-video w-full overflow-hidden rounded-xl border border-gray-200 bg-gray-900 shadow-inner">
                            <img src="{{ $imageSrc }}" alt="Preview Slide {{ $slideNumber }}" class="preview-img h-full w-full object-cover transition duration-300 group-hover/image:scale-105" data-initial="{{ $imageSrc }}">

                            <!-- Disabled Overlay Badge -->
                            <div class="disabled-overlay absolute inset-0 bg-black/60 backdrop-blur-[2px] flex items-center justify-center {{ $isActive ? 'hidden' : '' }}">
                                <span class="rounded-lg bg-gray-900/90 border border-gray-700 px-3 py-1.5 text-xs font-semibold text-gray-300 shadow">
                                    Disembunyikan dari Web
                                </span>
                            </div>

                            <!-- Live Simulation Gradient Overlay -->
                            <div class="simulation-overlay pointer-events-none absolute inset-0 bg-gradient-to-t from-black/90 via-black/30 to-transparent flex flex-col justify-end p-3.5 {{ $isActive ? '' : 'opacity-40' }}">
                                <span class="text-[9px] uppercase tracking-wider font-semibold text-amber-300 drop-shadow">Simulasi Tampilan Web</span>
                                <p class="overlay-text mt-0.5 line-clamp-2 text-xs font-medium leading-relaxed text-white drop-shadow">
                                    {{ $slideText ?: '(Teks headline banner)' }}
                                </p>
                            </div>
                        </div>

                        <!-- Upload Trigger & File Tag -->
                        <div>
                            <input type="file" name="slides[{{ $index }}][image_file]" accept="image/jpeg,image/png,image/webp" class="sr-only file-input" onchange="handleImageFileChange(this)">

                            <label class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50/90 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-[#B8862E] hover:bg-[#FBF3E3] hover:text-[#8C6420]" onclick="this.previousElementSibling.click()">
                                <svg class="h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="17 8 12 3 7 8"/>
                                    <line x1="12" y1="3" x2="12" y2="15"/>
                                </svg>
                                <span>Ganti Foto Banner</span>
                            </label>

                            <div class="file-info mt-2 hidden items-center justify-between rounded-lg border border-amber-200/70 bg-amber-50/60 px-2.5 py-1.5 text-[11px] text-[#7A5618]">
                                <div class="flex items-center gap-1.5 truncate">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                    <span class="truncate font-medium filename">foto.jpg</span>
                                    <span class="shrink-0 text-gray-400 filesize">• 0 MB</span>
                                </div>
                                <button type="button" onclick="cancelImageFile(this)" class="ml-2 shrink-0 rounded px-1.5 py-0.5 text-[10px] font-semibold text-rose-600 hover:bg-rose-100" title="Batalkan pilihan">
                                    Batal
                                </button>
                            </div>
                        </div>

                        <!-- Headline Text Area with Counter -->
                        <div>
                            <div class="mb-1.5 flex items-center justify-between text-xs">
                                <label class="font-semibold text-gray-700">Teks Headline Promo</label>
                                <span class="text-[11px] text-gray-400">
                                    <span class="char-count">{{ mb_strlen($slideText) }}</span>/120 karakter
                                </span>
                            </div>
                            <textarea name="slides[{{ $index }}][text]" rows="2" maxlength="120" placeholder="Tuliskan headline banner yang menarik..." oninput="handleTextareaInput(this)" class="headline-input w-full resize-none rounded-xl border border-gray-300 px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition focus:border-[#B8862E] focus:ring-2 focus:ring-[#B8862E]/20">{{ $slideText }}</textarea>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Sticky Floating Save Bar -->
        <div class="sticky bottom-4 z-20 flex flex-col items-center justify-between gap-3 rounded-2xl border border-gray-200/90 bg-white/95 p-4 shadow-lg backdrop-blur-sm sm:flex-row sm:px-6">
            <div class="flex items-center gap-2.5 text-xs text-gray-600 sm:text-sm">
                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-50 text-[#B8862E]">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                </div>
                <span id="save-status-text">Perubahan banner aktif akan langsung tampil di carousel beranda website.</span>
            </div>

            <div class="flex w-full sm:w-auto items-center gap-3">
                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-[#B8862E] px-7 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#9E7124] focus:outline-none focus:ring-2 focus:ring-[#B8862E] focus:ring-offset-2">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/>
                        <path d="M17 21v-8H7v8"/>
                        <path d="M7 3v5h8"/>
                    </svg>
                    <span>Simpan Perubahan Banner</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Template for Dynamically Added Slides -->
<template id="slide-template">
    <div class="slide-card flex flex-col justify-between rounded-2xl border border-gray-200/90 bg-white p-5 shadow-sm transition duration-200 hover:shadow-md animate-fade-in" data-index="__INDEX__">
        <input type="hidden" name="slides[__INDEX__][existing_image]" value="https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop" class="existing-image-input">

        <div class="space-y-4">
            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <div class="flex items-center gap-2">
                    <span class="slide-badge flex h-6 w-6 items-center justify-center rounded-lg bg-gray-900 text-[11px] font-bold text-white">
                        __NUMBER__
                    </span>
                    <div>
                        <h2 class="slide-title text-sm font-semibold text-gray-900">Slide __NUMBER__</h2>
                        <p class="slide-label text-[11px] text-gray-400">Slide Baru</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <label class="inline-flex items-center cursor-pointer select-none">
                        <input type="checkbox" name="slides[__INDEX__][is_active]" value="1" checked class="sr-only peer status-toggle" onchange="toggleSlideActive(this)">
                        <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                        <span class="status-text ml-1.5 text-xs font-semibold text-emerald-700">Aktif</span>
                    </label>

                    <button type="button" onclick="openDeleteModal(this)" class="delete-btn rounded-lg p-1.5 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus Banner">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="group/image relative aspect-video w-full overflow-hidden rounded-xl border border-gray-200 bg-gray-900 shadow-inner">
                <img src="https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop" alt="Preview Slide" class="preview-img h-full w-full object-cover transition duration-300 group-hover/image:scale-105" data-initial="https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop">

                <div class="disabled-overlay absolute inset-0 bg-black/60 backdrop-blur-[2px] flex items-center justify-center hidden">
                    <span class="rounded-lg bg-gray-900/90 border border-gray-700 px-3 py-1.5 text-xs font-semibold text-gray-300 shadow">
                        Disembunyikan dari Web
                    </span>
                </div>

                <div class="simulation-overlay pointer-events-none absolute inset-0 bg-gradient-to-t from-black/90 via-black/30 to-transparent flex flex-col justify-end p-3.5">
                    <span class="text-[9px] uppercase tracking-wider font-semibold text-amber-300 drop-shadow">Simulasi Tampilan Web</span>
                    <p class="overlay-text mt-0.5 line-clamp-2 text-xs font-medium leading-relaxed text-white drop-shadow">
                        (Tulis teks headline banner)
                    </p>
                </div>
            </div>

            <div>
                <input type="file" name="slides[__INDEX__][image_file]" accept="image/jpeg,image/png,image/webp" class="sr-only file-input" onchange="handleImageFileChange(this)">

                <label class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50/90 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-[#B8862E] hover:bg-[#FBF3E3] hover:text-[#8C6420]" onclick="this.previousElementSibling.click()">
                    <svg class="h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="17 8 12 3 7 8"/>
                        <line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <span>Ganti Foto Banner</span>
                </label>

                <div class="file-info mt-2 hidden items-center justify-between rounded-lg border border-amber-200/70 bg-amber-50/60 px-2.5 py-1.5 text-[11px] text-[#7A5618]">
                    <div class="flex items-center gap-1.5 truncate">
                        <svg class="h-3.5 w-3.5 shrink-0 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <span class="truncate font-medium filename">foto.jpg</span>
                        <span class="shrink-0 text-gray-400 filesize">• 0 MB</span>
                    </div>
                    <button type="button" onclick="cancelImageFile(this)" class="ml-2 shrink-0 rounded px-1.5 py-0.5 text-[10px] font-semibold text-rose-600 hover:bg-rose-100" title="Batalkan pilihan">
                        Batal
                    </button>
                </div>
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between text-xs">
                    <label class="font-semibold text-gray-700">Teks Headline Promo</label>
                    <span class="text-[11px] text-gray-400">
                        <span class="char-count">0</span>/120 karakter
                    </span>
                </div>
                <textarea name="slides[__INDEX__][text]" rows="2" maxlength="120" placeholder="Tuliskan headline banner yang menarik..." oninput="handleTextareaInput(this)" class="headline-input w-full resize-none rounded-xl border border-gray-300 px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition focus:border-[#B8862E] focus:ring-2 focus:ring-[#B8862E]/20"></textarea>
            </div>
        </div>
    </div>
</template>

<!-- Modal Konfirmasi Hapus Banner (Custom Center Modal) -->
<div id="deleteBannerModal" class="cukon-modal-backdrop" onclick="closeDeleteModal(event)">
    <div class="cukon-modal-card" onclick="event.stopPropagation()">
        <div class="p-6 text-center">
            <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full border border-rose-200 bg-rose-50 text-rose-500">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    <line x1="10" y1="11" x2="10" y2="17"/>
                    <line x1="14" y1="11" x2="14" y2="17"/>
                </svg>
            </div>
            <h3 class="mb-2 text-lg font-bold text-gray-900">Hapus Banner Ini?</h3>
            <p class="mb-6 text-xs text-gray-500 leading-relaxed sm:text-sm">
                Banner <strong id="deleteBannerTitle" class="text-gray-900 font-semibold">Slide</strong> akan dihapus dari daftar slider. Perubahan akan disimpan permanen ke website setelah Anda menekan tombol simpan.
            </p>
            <div class="flex items-center justify-center gap-3">
                <button type="button" onclick="closeDeleteModal()" class="rounded-xl border border-gray-300 bg-white px-5 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 hover:text-gray-900">
                    Batal
                </button>
                <button type="button" onclick="confirmDeleteSlide()" class="inline-flex items-center gap-2 rounded-xl bg-rose-600 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus:ring-2 focus:ring-rose-500 focus:ring-offset-2">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                    </svg>
                    <span>Ya, Hapus Banner</span>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    let toastTimer = null;
    let targetSlideCard = null;
    let isFormDirty = false;
    let isFormSubmitting = false;

    function markFormDirty() {
        isFormDirty = true;
        const statusEl = document.getElementById('save-status-text');
        if (statusEl) {
            statusEl.innerHTML = `<span class="text-amber-800 font-semibold flex items-center gap-1.5"><span class="h-2 w-2 rounded-full bg-amber-500 animate-pulse"></span> Terdapat perubahan yang belum disimpan. Klik 'Simpan Perubahan' di sebelah kanan.</span>`;
        }
        const saveBtn = document.querySelector('button[type="submit"]');
        if (saveBtn) {
            saveBtn.classList.add('ring-2', 'ring-[#B8862E]', 'ring-offset-2');
        }
    }

    function showToast(message, type = 'success') {
        let toast = document.getElementById('toastNotification');
        if (toast) {
            toast.remove();
        }
        if (toastTimer) clearTimeout(toastTimer);

        toast = document.createElement('div');
        toast.id = 'toastNotification';
        toast.className = `toast-banner toast-${type} toast-visible`;
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');

        const iconHtml = type === 'success' 
            ? `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><polyline points="20 6 9 17 4 12"></polyline></svg>`
            : `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>`;

        toast.innerHTML = `${iconHtml}<span>${message}</span>`;
        document.body.appendChild(toast);

        toastTimer = setTimeout(() => {
            toast.classList.remove('toast-visible');
            toast.classList.add('toast-hidden');
            setTimeout(() => toast.remove(), 300);
        }, 3500);
    }

    function toggleSlideActive(checkbox) {
        const card = checkbox.closest('.slide-card');
        const statusText = card.querySelector('.status-text');
        const disabledOverlay = card.querySelector('.disabled-overlay');
        const simulationOverlay = card.querySelector('.simulation-overlay');

        if (checkbox.checked) {
            statusText.textContent = 'Aktif';
            statusText.className = 'status-text ml-1.5 text-xs font-semibold text-emerald-700';
            disabledOverlay.classList.add('hidden');
            simulationOverlay.classList.remove('opacity-40');
            card.classList.remove('opacity-85');
        } else {
            statusText.textContent = 'Nonaktif';
            statusText.className = 'status-text ml-1.5 text-xs font-semibold text-gray-400';
            disabledOverlay.classList.remove('hidden');
            simulationOverlay.classList.add('opacity-40');
            card.classList.add('opacity-85');
        }
        updateSaveStatus();
        markFormDirty();
    }

    function handleImageFileChange(input) {
        const file = input.files[0];
        const card = input.closest('.slide-card');
        const preview = card.querySelector('.preview-img');
        const info = card.querySelector('.file-info');

        if (!file || !preview) return;

        // Check 25 MB Limit
        const maxBytes = 25 * 1024 * 1024;
        if (file.size > maxBytes) {
            showToast('Ukuran file melebihi batas maksimal 25 MB (' + (file.size / (1024 * 1024)).toFixed(1) + ' MB).', 'error');
            input.value = '';
            if (info) info.classList.add('hidden');
            return;
        }

        if (preview.dataset.objectUrl) {
            URL.revokeObjectURL(preview.dataset.objectUrl);
        }

        const objectUrl = URL.createObjectURL(file);
        preview.dataset.objectUrl = objectUrl;
        preview.src = objectUrl;

        if (info) {
            info.querySelector('.filename').textContent = file.name;
            info.querySelector('.filesize').textContent = '• ' + (file.size / (1024 * 1024)).toFixed(2) + ' MB';
            info.classList.remove('hidden');
            info.classList.add('flex');
        }

        markFormDirty();
    }

    function cancelImageFile(button) {
        const card = button.closest('.slide-card');
        const input = card.querySelector('.file-input');
        const preview = card.querySelector('.preview-img');
        const info = card.querySelector('.file-info');

        if (input) input.value = '';

        if (preview) {
            if (preview.dataset.objectUrl) {
                URL.revokeObjectURL(preview.dataset.objectUrl);
                delete preview.dataset.objectUrl;
            }
            if (preview.dataset.initial) {
                preview.src = preview.dataset.initial;
            }
        }

        if (info) {
            info.classList.add('hidden');
            info.classList.remove('flex');
        }
    }

    function handleTextareaInput(textarea) {
        const card = textarea.closest('.slide-card');
        const overlayText = card.querySelector('.overlay-text');
        const counter = card.querySelector('.char-count');

        if (overlayText) {
            overlayText.textContent = textarea.value.trim() ? textarea.value : '(Teks headline banner)';
        }
        if (counter) {
            counter.textContent = textarea.value.length;
        }

        markFormDirty();
    }

    function addNewSlide() {
        const container = document.getElementById('banners-container');
        const cards = container.querySelectorAll('.slide-card');
        const newIndex = cards.length;
        const newNumber = String(newIndex + 1).padStart(2, '0');

        const template = document.getElementById('slide-template').innerHTML;
        const newHtml = template
            .replace(/__INDEX__/g, newIndex)
            .replace(/__NUMBER__/g, newNumber);

        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = newHtml.trim();
        const newCard = tempDiv.firstChild;

        container.appendChild(newCard);
        reindexSlides();
        updateSaveStatus();
        markFormDirty();

        showToast('Banner baru berhasil ditambahkan. Klik Simpan untuk menyimpan ke database.', 'success');

        // Smooth scroll to the newly created card
        newCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function openDeleteModal(button) {
        const container = document.getElementById('banners-container');
        const cards = container.querySelectorAll('.slide-card');

        if (cards.length <= 1) {
            showToast('Minimal harus menyisakan 1 banner di sistem.', 'error');
            return;
        }

        targetSlideCard = button.closest('.slide-card');
        const titleEl = targetSlideCard.querySelector('.slide-title');
        const title = titleEl ? titleEl.textContent : 'Slide ini';
        document.getElementById('deleteBannerTitle').textContent = title;

        const modal = document.getElementById('deleteBannerModal');
        modal.classList.add('show');
    }

    function closeDeleteModal(event) {
        if (event && event.target !== event.currentTarget) return;
        const modal = document.getElementById('deleteBannerModal');
        modal.classList.remove('show');
        targetSlideCard = null;
    }

    function confirmDeleteSlide() {
        if (!targetSlideCard) return;

        targetSlideCard.remove();
        closeDeleteModal();
        reindexSlides();

        // Langsung simpan otomatis ke database saat banner dihapus!
        isFormSubmitting = true;
        document.getElementById('slider-form').submit();
    }

    function reindexSlides() {
        const container = document.getElementById('banners-container');
        const cards = container.querySelectorAll('.slide-card');
        const total = cards.length;

        cards.forEach((card, index) => {
            const numStr = String(index + 1).padStart(2, '0');
            card.dataset.index = index;

            // Update badges & labels
            const badge = card.querySelector('.slide-badge');
            if (badge) badge.textContent = numStr;

            const title = card.querySelector('.slide-title');
            if (title) title.textContent = 'Slide ' + numStr;

            const label = card.querySelector('.slide-label');
            if (label) {
                label.textContent = index === 0 ? 'Tampil Pertama (Hero)' : 'Slide Promo';
            }

            // Hide delete button if only 1 banner left, otherwise show it
            const deleteBtn = card.querySelector('.delete-btn');
            if (deleteBtn) {
                if (total <= 1) {
                    deleteBtn.classList.add('hidden');
                } else {
                    deleteBtn.classList.remove('hidden');
                }
            }

            // Update input names
            const existingInput = card.querySelector('.existing-image-input');
            if (existingInput) existingInput.name = `slides[${index}][existing_image]`;

            const statusToggle = card.querySelector('.status-toggle');
            if (statusToggle) statusToggle.name = `slides[${index}][is_active]`;

            const fileInput = card.querySelector('.file-input');
            if (fileInput) fileInput.name = `slides[${index}][image_file]`;

            const headlineInput = card.querySelector('.headline-input');
            if (headlineInput) headlineInput.name = `slides[${index}][text]`;
        });
    }

    function updateSaveStatus() {
        const container = document.getElementById('banners-container');
        const totalCards = container.querySelectorAll('.slide-card').length;
        const activeCards = container.querySelectorAll('.status-toggle:checked').length;
        const inactiveCards = totalCards - activeCards;

        const statusEl = document.getElementById('save-status-text');
        if (statusEl && !isFormDirty) {
            statusEl.textContent = `${activeCards} Banner Aktif (${inactiveCards} disembunyikan). Klik simpan untuk menerapkan ke website.`;
        }
    }

    // Auto-dismiss initial session toast if any & initialize slide UI
    document.addEventListener('DOMContentLoaded', () => {
        reindexSlides();
        updateSaveStatus();

        const toast = document.getElementById('toastNotification');
        if (toast) {
            setTimeout(() => {
                toast.classList.remove('toast-visible');
                toast.classList.add('toast-hidden');
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }

        const form = document.getElementById('slider-form');
        if (form) {
            form.addEventListener('submit', () => {
                isFormSubmitting = true;
            });
        }
    });

    // Prevent accidental page refresh / exit if there are unsaved changes
    window.addEventListener('beforeunload', (e) => {
        if (isFormDirty && !isFormSubmitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // Close modal on Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeDeleteModal();
        }
    });
</script>
@endsection