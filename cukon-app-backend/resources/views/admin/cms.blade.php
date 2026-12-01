@extends('admin.layout')

@section('title', 'Konten Website (CMS) — CUKON Admin')
@section('page-title', 'Pengelolaan Konten Website')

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

    /* Modal Backdrop & Card */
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

    /* Tab Button Styles */
    .cms-tab-btn {
        transition: all 0.2s ease;
    }
    .cms-tab-btn.active {
        background-color: #FFFFFF;
        color: #8C6420;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        border-color: #E0BB6E;
    }
</style>

<!-- Floating Toast Notifications -->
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

@php
    $activeTab = request('tab', 'slider');
    $defaultAboutImage = 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5';
    $currentAboutImage = $aboutImage ?: $defaultAboutImage;
    $isCustomAboutImage = !empty($aboutImage);
@endphp

<div class="space-y-6">

    <!-- Top Navigation Header: Modern Tabs & External Preview -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-gray-200 pb-4">
        <!-- Navigation Tabs -->
        <div class="flex flex-wrap sm:inline-flex max-w-full gap-1 rounded-xl bg-gray-100 p-1.5 border border-gray-200/80">
            <button type="button" onclick="switchTab('slider')" id="btn-tab-slider" 
                    class="cms-tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs sm:text-sm font-medium text-gray-600 {{ $activeTab === 'slider' ? 'active' : '' }}">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/>
                    <path d="M3 9h18"/>
                </svg>
                <span>Banner Slider Beranda</span>
                <span id="slider-tab-count" class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">{{ count($slides) }}</span>
            </button>

            <button type="button" onclick="switchTab('about')" id="btn-tab-about" 
                    class="cms-tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs sm:text-sm font-medium text-gray-600 {{ $activeTab === 'about' ? 'active' : '' }}">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
                <span>Foto Keunggulan (Why Us)</span>
                @if($isCustomAboutImage)
                    <span class="h-2 w-2 rounded-full bg-emerald-500" title="Foto kustom aktif"></span>
                @endif
            </button>

            <button type="button" onclick="switchTab('gallery')" id="btn-tab-gallery" 
                    class="cms-tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs sm:text-sm font-medium text-gray-600 {{ $activeTab === 'gallery' ? 'active' : '' }}">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                </svg>
                <span>Galeri Hasil Cukur</span>
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">4</span>
            </button>

            <button type="button" onclick="switchTab('popup')" id="btn-tab-popup" 
                    class="cms-tab-btn inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs sm:text-sm font-medium text-gray-600 {{ $activeTab === 'popup' ? 'active' : '' }}">
                <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/>
                </svg>
                <span>Pop-up Promo (Modal)</span>
                @if($popupActive)
                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Aktif</span>
                @else
                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-500">Nonaktif</span>
                @endif
            </button>
        </div>

        <!-- External Website Link -->
        <div>
            <a href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" 
               class="inline-flex items-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs sm:text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-300">
                <span>Lihat Website CUKON</span>
                <svg class="h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                    <polyline points="15 3 21 3 21 9"/>
                    <line x1="10" y1="14" x2="21" y2="3"/>
                </svg>
            </a>
        </div>
    </div>


    <!-- ========================================== -->
    <!-- TAB 1: BANNER SLIDER BERANDA               -->
    <!-- ========================================== -->
    <div id="tab-content-slider" class="{{ $activeTab === 'slider' ? '' : 'hidden' }} space-y-6">
        
        <!-- Compact Specs Bar & Add Slide Button -->
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                    <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/>
                    </svg>
                    <span>Rasio: <strong class="text-gray-900">16:9 Landscape</strong></span>
                </span>

                <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200/70 bg-amber-50/80 px-2.5 py-1.5 text-xs font-medium text-[#7A5618] shadow-sm">
                    <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                    </svg>
                    <span>Ukuran Maksimal: <strong class="text-[#8C6420]">25 MB</strong></span>
                </span>

                <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                    <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                    </svg>
                    <span>Format: <strong class="text-gray-900">JPG, PNG, WebP</strong></span>
                </span>
            </div>

            <div>
                <button type="button" onclick="addNewSlide()" class="inline-flex items-center gap-2 rounded-xl bg-[#FBF3E3] border border-[#E0BB6E] px-4 py-2 text-xs sm:text-sm font-semibold text-[#8C6420] shadow-sm transition hover:bg-[#B8862E] hover:text-white focus:outline-none focus:ring-2 focus:ring-[#B8862E]">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                    </svg>
                    <span>Tambah Banner Slider</span>
                </button>
            </div>
        </div>

        <!-- Slider Cards Form -->
        <form id="slider-form" action="{{ route('admin.cms.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="target" value="slider">

            <div id="banners-container" class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($slides as $index => $slide)
                    @php
                        $slideNumber = $index + 1;
                        $isActive = !empty($slide['is_active']);
                        $imageSrc = !empty($slide['image']) ? $slide['image'] : 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop';
                        $slideText = $slide['text'] ?? '';
                    @endphp
                    <div class="slide-card flex flex-col justify-between rounded-2xl border border-gray-200/90 bg-white p-5 shadow-sm transition duration-200 hover:shadow-md {{ $isActive ? '' : 'opacity-85' }}" data-index="{{ $index }}">
                        <input type="hidden" name="slides[{{ $index }}][existing_image]" value="{{ $imageSrc }}" class="existing-image-input">

                        <div class="space-y-4">
                            <!-- Card Header -->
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
                                    <label class="inline-flex items-center cursor-pointer select-none" title="Aktifkan atau sembunyikan slide dari website">
                                        <input type="checkbox" name="slides[{{ $index }}][is_active]" value="1" class="sr-only peer status-toggle" {{ $isActive ? 'checked' : '' }} onchange="toggleSlideActive(this)">
                                        <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                                        <span class="status-text ml-1.5 text-xs font-semibold {{ $isActive ? 'text-emerald-700' : 'text-gray-400' }}">
                                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </label>

                                    <button type="button" onclick="openDeleteModal(this)" class="delete-btn rounded-lg p-1.5 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600 {{ count($slides) <= 1 ? 'hidden' : '' }}" title="Hapus Banner">
                                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- 16:9 Image Preview Frame -->
                            <div class="group/image relative aspect-video w-full overflow-hidden rounded-xl border border-gray-200 bg-gray-900 shadow-inner">
                                <img src="{{ $imageSrc }}" 
                                     onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop';"
                                     alt="Preview Slide {{ $slideNumber }}" 
                                     class="preview-img h-full w-full object-cover transition duration-300 group-hover/image:scale-105" 
                                     data-initial="{{ $imageSrc }}">

                                <div class="disabled-overlay absolute inset-0 bg-black/60 backdrop-blur-[2px] flex items-center justify-center {{ $isActive ? 'hidden' : '' }}">
                                    <span class="rounded-lg bg-gray-900/90 border border-gray-700 px-3 py-1.5 text-xs font-semibold text-gray-300 shadow">
                                        Disembunyikan dari Web
                                    </span>
                                </div>

                                <div class="simulation-overlay pointer-events-none absolute inset-0 bg-gradient-to-t from-black/90 via-black/30 to-transparent flex flex-col justify-end p-3.5 {{ $isActive ? '' : 'opacity-40' }}">
                                    <span class="text-[9px] uppercase tracking-wider font-semibold text-amber-300 drop-shadow">Simulasi Tampilan Web</span>
                                    <p class="overlay-text mt-0.5 line-clamp-2 text-xs font-medium leading-relaxed text-white drop-shadow">
                                        {{ $slideText ?: '(Teks headline banner)' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Upload Button & File Info -->
                            <div>
                                <input type="file" name="slides[{{ $index }}][image_file]" accept="image/jpeg,image/png,image/webp" class="sr-only file-input" onchange="handleImageFileChange(this)">
                                <label class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50/90 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-[#B8862E] hover:bg-[#FBF3E3] hover:text-[#8C6420]" onclick="this.previousElementSibling.click()">
                                    <svg class="h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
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
                                    <button type="button" onclick="cancelImageFile(this)" class="ml-2 shrink-0 rounded px-1.5 py-0.5 text-[10px] font-semibold text-rose-600 hover:bg-rose-100">
                                        Batal
                                    </button>
                                </div>
                            </div>

                            <!-- Headline Text -->
                            <div>
                                <div class="mb-1.5 flex items-center justify-between text-xs">
                                    <label class="font-semibold text-gray-700">Teks Headline Promo</label>
                                    <span class="text-[11px] text-gray-400"><span class="char-count">{{ mb_strlen($slideText) }}</span>/120 karakter</span>
                                </div>
                                <textarea name="slides[{{ $index }}][text]" rows="2" maxlength="120" placeholder="Tuliskan headline banner yang menarik..." oninput="handleTextareaInput(this)" class="headline-input w-full resize-none rounded-xl border border-gray-300 px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition focus:border-[#B8862E] focus:ring-2 focus:ring-[#B8862E]/20">{{ $slideText }}</textarea>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Sticky Save Bar -->
            <div class="sticky bottom-4 z-20 flex flex-col items-center justify-between gap-3 rounded-2xl border border-gray-200/90 bg-white/95 p-4 shadow-lg backdrop-blur-sm sm:flex-row sm:px-6">
                <div class="flex items-center gap-2.5 text-xs text-gray-600 sm:text-sm">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-50 text-[#B8862E]">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
                        </svg>
                    </div>
                    <span id="save-status-text">Perubahan banner aktif akan langsung tampil di carousel beranda website.</span>
                </div>

                <div class="flex w-full sm:w-auto items-center gap-3">
                    <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-[#B8862E] px-7 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#9E7124] focus:outline-none focus:ring-2 focus:ring-[#B8862E] focus:ring-offset-2">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/>
                        </svg>
                        <span>Simpan Perubahan Banner</span>
                    </button>
                </div>
            </div>
        </form>
    </div>


    <!-- ========================================== -->
    <!-- TAB 2: FOTO KEUNGGULAN (WHY CHOOSE US)      -->
    <!-- ========================================== -->
    <div id="tab-content-about" class="{{ $activeTab === 'about' ? '' : 'hidden' }} space-y-6">
        
        <!-- Specs Bar -->
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/>
                </svg>
                <span>Rasio Ideal: <strong class="text-gray-900">Portrait 4:5 atau 3:4</strong></span>
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200/70 bg-amber-50/80 px-2.5 py-1.5 text-xs font-medium text-[#7A5618] shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                <span>Ukuran Maksimal: <strong class="text-[#8C6420]">25 MB</strong></span>
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                </svg>
                <span>Format: <strong class="text-gray-900">JPG, PNG, WebP</strong></span>
            </span>
        </div>

        <!-- 2-Column Suite: Live Simulation (Left) & Controls (Right) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- Left: Live Simulation Card (Portrait 4:5 with Live Badges) -->
            <div class="lg:col-span-5">
                <div class="rounded-3xl border border-gray-200/90 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
                        <div class="flex items-center gap-2">
                            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-[#B8862E] text-white text-xs font-bold">
                                👁
                            </span>
                            <h3 class="text-sm font-bold text-gray-900">Pratinjau Langsung Website</h3>
                        </div>
                        <span class="text-[11px] text-gray-400">Seksi Keunggulan</span>
                    </div>

                    <!-- Visual Frame Mockup -->
                    <div class="relative w-full aspect-[4/5] rounded-2xl overflow-hidden border border-gray-900 bg-gray-950 shadow-xl group">
                        <img id="about-live-preview-img" 
                             src="{{ $currentAboutImage }}" 
                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=1200&auto=format&fit=crop';"
                             alt="Preview Keunggulan" 
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                             data-initial="{{ $currentAboutImage }}">

                        <!-- Gradient Overlay -->
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/85 via-black/25 to-transparent"></div>

                        <!-- Simulated Floating Badge 1 (Top Left) -->
                        <div class="pointer-events-none absolute top-4 left-4 rounded-xl border border-white/20 bg-black/65 backdrop-blur-md px-3 py-2 text-white shadow-lg">
                            <div class="flex items-center gap-1 text-[#E0BB6E] text-[10px]">
                                <span>★</span><span>★</span><span>★</span><span>★</span><span>★</span>
                                <span class="font-bold text-white text-[10px] ml-1">4.9/5</span>
                            </div>
                            <p class="text-[10px] text-white/90 font-medium">Kepuasan Pelanggan</p>
                        </div>

                        <!-- Simulated Floating Badge 2 (Bottom) -->
                        <div class="pointer-events-none absolute bottom-4 inset-x-4 rounded-xl border border-[#D4AF37]/40 bg-[#0e0e12]/90 backdrop-blur-md p-3 text-white shadow-xl">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-lg bg-[#B8862E]/20 text-[#E0BB6E] flex items-center justify-center shrink-0 border border-[#B8862E]/30 text-sm">
                                    🛡
                                </div>
                                <div class="truncate">
                                    <h4 class="text-[11px] font-bold text-white leading-tight">100% Barber Terverifikasi</h4>
                                    <p class="text-[9.5px] text-white/60 font-light truncate">Tersaring ketat &amp; beretika tinggi</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="mt-3 text-center text-xs text-gray-400">
                        Foto ini tampil di seksi <strong>"Standar Barbershop Eksekutif"</strong> pada landing page.
                    </p>
                </div>
            </div>

            <!-- Right: Upload Form & Controls (7 Cols) -->
            <div class="lg:col-span-7 space-y-6">
                
                <!-- Status Box -->
                <div class="rounded-2xl border {{ $isCustomAboutImage ? 'border-emerald-200 bg-emerald-50/70' : 'border-amber-200 bg-amber-50/70' }} p-5">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isCustomAboutImage ? 'bg-emerald-500 text-white' : 'bg-[#B8862E] text-white' }}">
                                @if($isCustomAboutImage)
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"/>
                                    </svg>
                                @else
                                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
                                    </svg>
                                @endif
                            </div>
                            <div>
                                <h3 class="text-sm font-bold {{ $isCustomAboutImage ? 'text-emerald-900' : 'text-amber-900' }}">
                                    {{ $isCustomAboutImage ? 'Menggunakan Foto Kustom' : 'Menggunakan Foto Bawaan Standar' }}
                                </h3>
                                <p class="text-xs {{ $isCustomAboutImage ? 'text-emerald-700' : 'text-amber-700' }} mt-0.5">
                                    {{ $isCustomAboutImage ? 'Foto kustom Anda sedang aktif tampil di landing page website CUKON.' : 'Saat ini website menampilkan foto model bawaan standar CUKON.' }}
                                </p>
                            </div>
                        </div>

                        @if($isCustomAboutImage)
                            <button type="button" onclick="openResetAboutModal()" 
                                    class="shrink-0 text-xs font-semibold text-rose-600 hover:text-rose-800 underline decoration-rose-300">
                                Reset ke Default
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Form Upload Foto Baru -->
                <form id="about-form" action="{{ route('admin.cms.update') }}" method="POST" enctype="multipart/form-data" class="rounded-3xl border border-gray-200/90 bg-white p-6 shadow-sm space-y-5">
                    @csrf
                    <input type="hidden" name="target" value="about_image">

                    <div>
                        <h3 class="text-base font-bold text-gray-900">Unggah Foto Keunggulan Baru</h3>
                        <p class="text-xs text-gray-500 mt-1">Pilih foto barber asli Anda atau dokumentasi pangkas rambut terbaik untuk mengganti tampilan saat ini.</p>
                    </div>

                    <!-- File Picker Area -->
                    <div>
                        <input type="file" id="about_image_file" name="about_image_file" accept="image/jpeg,image/png,image/webp" class="sr-only" onchange="handleAboutFileChange(this)">
                        
                        <label for="about_image_file" class="group flex flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-gray-300 p-8 text-center cursor-pointer transition hover:border-[#B8862E] hover:bg-[#FBF3E3]/40">
                            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#FBF3E3] text-[#8C6420] transition group-hover:scale-110">
                                <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                </svg>
                            </div>
                            <div>
                                <span class="text-sm font-semibold text-gray-800 group-hover:text-[#8C6420]">Klik untuk memilih foto dari galeri / komputer</span>
                                <p class="text-xs text-gray-400 mt-0.5">Mendukung format JPG, PNG, atau WebP (Maksimal 25 MB)</p>
                            </div>
                        </label>

                        <!-- Selected File Info Banner -->
                        <div id="about-file-info" class="mt-3 hidden items-center justify-between rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-[#7A5618]">
                            <div class="flex items-center gap-2 truncate">
                                <svg class="h-4 w-4 shrink-0 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                                <span class="truncate font-semibold" id="about-filename">foto.jpg</span>
                                <span class="shrink-0 text-gray-500" id="about-filesize">• 0 MB</span>
                            </div>
                            <button type="button" onclick="cancelAboutFile()" class="ml-3 shrink-0 rounded-lg px-2 py-1 text-xs font-bold text-rose-600 hover:bg-rose-100 transition">
                                Batalkan
                            </button>
                        </div>
                    </div>

                    <!-- Action Button -->
                    <div class="pt-2 flex items-center justify-end gap-3 border-t border-gray-100">
                        <button type="submit" id="btn-submit-about" 
                                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#B8862E] px-8 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#9E7124] focus:outline-none focus:ring-2 focus:ring-[#B8862E] focus:ring-offset-2">
                            <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/>
                            </svg>
                            <span>Simpan &amp; Terapkan Foto Keunggulan</span>
                        </button>
                    </div>
                </form>

                <!-- Panduan Foto Profesional -->
                <div class="rounded-2xl border border-gray-200 bg-gray-50/80 p-5 text-xs text-gray-600 space-y-2">
                    <h4 class="font-bold text-gray-900 flex items-center gap-1.5">
                        <span class="text-[#B8862E]">💡</span> Tips Memilih Foto Terbaik:
                    </h4>
                    <ul class="list-disc list-inside space-y-1 text-gray-500 leading-relaxed">
                        <li>Gunakan foto bernuansa rapi, bersih, dan profesional (misal: barber sedang melakukan pemotongan atau penataan rambut).</li>
                        <li>Pastikan pencahayaan cukup terang agar detail hasil cukur terlihat tajam dan meyakinkan calon pelanggan.</li>
                        <li>Format vertikal (Portrait) akan tampil paling pas dan simetris di layar desktop maupun ponsel.</li>
                    </ul>
                </div>

            </div>

        </div>

    </div>

    <!-- ========================================== -->
    <!-- TAB 3: GALERI PORTOFOLIO                   -->
    <!-- ========================================== -->
    <div id="tab-content-gallery" class="{{ $activeTab === 'gallery' ? '' : 'hidden' }} space-y-6">
        
        <!-- Specs Bar -->
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/>
                </svg>
                <span>Bentuk Foto: <strong class="text-gray-900">Berdiri (Tegak / Portrait 4:5)</strong></span>
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200/70 bg-amber-50/80 px-2.5 py-1.5 text-xs font-medium text-[#7A5618] shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                <span>Ukuran Maksimal: <strong class="text-[#8C6420]">25 MB</strong></span>
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                </svg>
                <span>Format: <strong class="text-gray-900">JPG, PNG, WebP</strong></span>
            </span>
        </div>

        <div class="rounded-2xl border border-amber-200/60 bg-amber-50/50 p-4 text-xs text-amber-900 flex items-start gap-3">
            <span class="text-xl">✂️</span>
            <div>
                <p class="font-bold text-sm text-[#7A5618]">Kelola 4 Foto Hasil Cukur di Website</p>
                <p class="text-amber-800/90 mt-1 leading-relaxed">Di sini Admin bisa mengganti 4 foto contoh hasil cukuran yang tampil di halaman depan website. Tinggal pilih foto dari galeri/komputer, ketik nama model rambut dan layanannya, lalu klik <strong>Simpan Galeri Hasil Cukur</strong>.</p>
            </div>
        </div>

        <form id="gallery-form" action="{{ route('admin.cms.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="target" value="gallery">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($galleryItems as $index => $item)
                    @php
                        $slotNum = $index + 1;
                        $imgSrc = $item['image'] ?? '';
                        $title = $item['title'] ?? '';
                        $tag = $item['tag'] ?? '';
                    @endphp
                    <div class="gallery-card flex flex-col justify-between rounded-2xl border border-gray-200/90 bg-white p-4 shadow-sm hover:shadow-md transition duration-200">
                        <input type="hidden" name="gallery[{{ $index }}][existing_image]" value="{{ $imgSrc }}" class="gallery-existing-image">

                        <div class="space-y-3.5">
                            <!-- Card Header -->
                            <div class="flex items-center justify-between border-b border-gray-100 pb-2.5">
                                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-gray-900 text-[11px] font-bold text-white">
                                    {{ sprintf('%02d', $slotNum) }}
                                </span>
                                <span class="text-xs font-semibold text-gray-700">Foto {{ $slotNum }}</span>
                            </div>

                            <!-- Image Preview Frame (Portrait 4:5) -->
                            <div class="group/img relative aspect-[4/5] w-full overflow-hidden rounded-xl border border-gray-200 bg-gray-900 shadow-inner">
                                <img src="{{ $imgSrc }}" 
                                     onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1599351431202-1e0f0137899a?q=80&w=800&auto=format&fit=crop';"
                                     alt="Preview Portofolio {{ $slotNum }}" 
                                     class="gallery-preview-img h-full w-full object-cover transition duration-300 group-hover/img:scale-105" 
                                     data-initial="{{ $imgSrc }}">

                                <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent flex flex-col justify-end p-3">
                                    <span class="gallery-preview-tag inline-block text-[9.5px] uppercase tracking-wider font-bold text-amber-300 drop-shadow">
                                        {{ $tag ?: 'Portofolio' }}
                                    </span>
                                    <p class="gallery-preview-title text-xs font-medium text-white drop-shadow truncate mt-0.5">
                                        {{ $title ?: 'Nama Gaya Rambut' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Upload Button & File Info -->
                            <div>
                                <input type="file" name="gallery[{{ $index }}][image_file]" accept="image/jpeg,image/png,image/webp" class="sr-only gallery-file-input" onchange="handleGalleryFileChange(this)">
                                <label class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50/90 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-[#B8862E] hover:bg-[#FBF3E3] hover:text-[#8C6420]" onclick="this.previousElementSibling.click()">
                                    <svg class="h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                    </svg>
                                    <span>Pilih / Ganti Foto</span>
                                </label>

                                <div class="gallery-file-info mt-2 hidden items-center justify-between rounded-lg border border-amber-200/70 bg-amber-50/60 px-2.5 py-1.5 text-[11px] text-[#7A5618]">
                                    <div class="flex items-center gap-1 truncate">
                                        <svg class="h-3.5 w-3.5 shrink-0 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"/>
                                        </svg>
                                        <span class="truncate font-medium filename">foto.jpg</span>
                                    </div>
                                    <button type="button" onclick="cancelGalleryFile(this)" class="ml-1 shrink-0 rounded px-1 text-[10px] font-semibold text-rose-600 hover:bg-rose-100">Batal</button>
                                </div>
                            </div>

                            <!-- Title Input -->
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-gray-700">Nama Model Rambut</label>
                                <input type="text" name="gallery[{{ $index }}][title]" value="{{ $title }}" maxlength="60" placeholder="Contoh: Classic Taper Fade" oninput="handleGalleryTitleInput(this)" class="gallery-title-input w-full rounded-xl border border-gray-300 px-3 py-2 text-xs text-gray-900 outline-none transition focus:border-[#B8862E] focus:ring-2 focus:ring-[#B8862E]/20">
                            </div>

                            <!-- Tag Input -->
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-gray-700">Jenis Layanan</label>
                                <input type="text" name="gallery[{{ $index }}][tag]" value="{{ $tag }}" maxlength="40" placeholder="Contoh: Potong Rambut / Cukur Jenggot" oninput="handleGalleryTagInput(this)" class="gallery-tag-input w-full rounded-xl border border-gray-300 px-3 py-2 text-xs text-gray-900 outline-none transition focus:border-[#B8862E] focus:ring-2 focus:ring-[#B8862E]/20">
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Sticky Save Bar -->
            <div class="sticky bottom-4 z-20 flex flex-col items-center justify-between gap-3 rounded-2xl border border-gray-200/90 bg-white/95 p-4 shadow-lg backdrop-blur-sm sm:flex-row sm:px-6">
                <div class="flex items-center gap-2.5 text-xs text-gray-600 sm:text-sm">
                    <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-amber-50 text-[#B8862E]">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
                        </svg>
                    </div>
                    <span>Foto dan nama model rambut yang disimpan akan langsung otomatis tampil di halaman depan website.</span>
                </div>

                <div class="flex w-full sm:w-auto items-center gap-3">
                    <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-[#B8862E] px-7 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#9E7124] focus:outline-none focus:ring-2 focus:ring-[#B8862E] focus:ring-offset-2">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/>
                        </svg>
                        <span>Simpan Galeri Hasil Cukur</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- ========================================== -->
    <!-- TAB 4: POSTER POP-UP PROMO (MODAL)         -->
    <!-- ========================================== -->
    <div id="tab-content-popup" class="{{ $activeTab === 'popup' ? '' : 'hidden' }} space-y-6">
        
        <!-- Specs Bar -->
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><path d="M3 9h18"/>
                </svg>
                <span>Bentuk: <strong class="text-gray-900">Poster Vertikal / Portrait</strong></span>
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200/70 bg-amber-50/80 px-2.5 py-1.5 text-xs font-medium text-[#7A5618] shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
                <span>Ukuran Maksimal: <strong class="text-[#8C6420]">25 MB</strong></span>
            </span>

            <span class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200/80 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm">
                <svg class="h-3.5 w-3.5 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>
                </svg>
                <span>Format: <strong class="text-gray-900">JPG, PNG, WebP</strong></span>
            </span>
        </div>

        <!-- Info Box -->
        <div class="rounded-2xl border border-amber-200/80 bg-gradient-to-r from-amber-50/90 via-amber-50/40 to-white p-4 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#B8862E] text-white shadow-sm mt-0.5">
                    <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-gray-900">Kelola Pop-up Promo &amp; Pengumuman Website</h3>
                    <p class="text-xs text-gray-600 mt-1 leading-relaxed">
                        Pop-up ini akan muncul saat pengunjung pertama kali membuka website CUKON. Anda dapat mengaktifkannya saat ada event/promo penting, atau menonaktifkannya agar website tampil bersih.
                    </p>
                </div>
            </div>
        </div>

        <form id="popup-form" action="{{ route('admin.cms.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="target" value="popup">

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm space-y-6">
                
                <!-- Toggle Status Saklar -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl bg-gray-50 border border-gray-200">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-gray-900">Status Pop-up di Website</span>
                            <span id="popup-status-badge" class="rounded-full {{ $popupActive ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-600' }} px-2 py-0.5 text-xs font-bold">
                                {{ $popupActive ? 'Aktif (Muncul di Website)' : 'Nonaktif (Mati)' }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500">
                            Aktifkan saklar di samping untuk memunculkan poster pop-up di website. Jika dimatikan, website akan langsung membuka beranda tanpa pop-up.
                        </p>
                    </div>

                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" name="popup_active" value="1" {{ $popupActive ? 'checked' : '' }} 
                               id="toggle-popup-active"
                               onchange="handlePopupToggle(this)"
                               class="sr-only peer">
                        <div class="w-14 h-7 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-6 after:w-6 after:transition-all peer-checked:bg-emerald-600"></div>
                    </label>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    
                    <!-- Pratinjau Foto Poster -->
                    <div class="lg:col-span-5 space-y-3">
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                            Pratinjau Poster Pop-up
                        </label>
                        
                        <div class="relative w-full max-w-sm mx-auto aspect-[3/4] sm:aspect-[4/5] rounded-2xl overflow-hidden border-2 border-dashed border-gray-300 bg-gray-900 flex items-center justify-center group shadow-md">
                            <img id="popup-live-preview-img" 
                                 src="{{ $popupImage }}" 
                                 onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=1200&auto=format&fit=crop';"
                                 alt="Poster Pop-up" 
                                 class="h-full w-full object-contain bg-black/40 transition-transform duration-300 group-hover:scale-105">
                            
                            <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center p-4">
                                <span class="rounded-lg bg-black/80 px-3 py-1.5 text-xs font-medium text-white backdrop-blur-sm">
                                    Simulasi Tampilan Pop-up
                                </span>
                            </div>
                        </div>

                        <!-- Pilih Foto Baru -->
                        <div class="space-y-2">
                            <input type="file" 
                                   id="popup-file-input" 
                                   name="popup_image_file" 
                                   accept="image/jpeg,image/png,image/webp" 
                                   class="hidden" 
                                   onchange="handlePopupFileSelect(this)">
                            
                            <button type="button" 
                                    onclick="document.getElementById('popup-file-input').click()" 
                                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#B8862E]/30">
                                <svg class="h-4 w-4 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                                </svg>
                                <span>Pilih Foto Poster Baru</span>
                            </button>

                            <!-- Indikator file terpilih -->
                            <div id="popup-file-indicator" class="hidden items-center justify-between rounded-lg bg-amber-50 px-3 py-2 border border-amber-200/80 text-xs text-amber-900">
                                <div class="flex items-center gap-2 truncate">
                                    <svg class="h-4 w-4 shrink-0 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    <span id="popup-file-name" class="font-medium truncate">nama_file.jpg</span>
                                </div>
                                <button type="button" onclick="cancelPopupFile()" class="text-rose-600 hover:text-rose-800 font-bold ml-2">Batal</button>
                            </div>
                        </div>
                    </div>

                    <!-- Pengaturan Teks & URL -->
                    <div class="lg:col-span-7 space-y-5">
                        <!-- Judul / Label Pop-up -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Teks Label Pop-up (Bawah Kiri)
                            </label>
                            <input type="text" 
                                   name="popup_title" 
                                   value="{{ $popupTitle }}" 
                                   placeholder="Contoh: Pengumuman & Promo / Layanan Panggilan CUKON" 
                                   class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition focus:border-[#B8862E] focus:ring-2 focus:ring-[#B8862E]/20">
                            <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                                Teks judul di sudut bawah kiri pop-up (sebelah titik emas). Anda bisa mengetik judul promo, misalnya: <b>Layanan Panggilan CUKON</b>, <b>Promo Spesial Pelanggan Baru</b>, atau lainnya.
                            </p>
                        </div>

                        <!-- Link Tujuan -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Link / URL Tujuan Ketika Poster Diklik (Opsional)
                            </label>
                            <input type="text" 
                                   name="popup_url" 
                                   value="{{ $popupUrl }}" 
                                   placeholder="Contoh: https://wa.me/628976385872 atau https://cukon.cgn.my.id/#layanan" 
                                   class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition focus:border-[#B8862E] focus:ring-2 focus:ring-[#B8862E]/20">
                            <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                                Jika pengunjung mengklik gambar poster di website, browser akan membuka link ini. Anda bisa mengarahkannya ke WhatsApp CS, halaman download aplikasi, atau promo tertentu. Kosongkan jika poster hanya sebagai informasi tanpa link.
                            </p>
                        </div>

                        <!-- Teks Tombol Aksi -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">
                                Teks Tombol Aksi (Opsional)
                            </label>
                            <input type="text" 
                                   name="popup_button_text" 
                                   value="{{ $popupButtonText }}" 
                                   placeholder="Contoh: Lihat Detail / Chat CS WhatsApp / Pesan Sekarang" 
                                   class="w-full rounded-xl border border-gray-300 px-4 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition focus:border-[#B8862E] focus:ring-2 focus:ring-[#B8862E]/20">
                            <p class="text-xs text-gray-500 mt-1.5 leading-relaxed">
                                Tulisan pada tombol emas di bawah pop-up jika link tujuan diisi (bawaan: <i>Lihat Detail</i>).
                            </p>
                        </div>

                        <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-4 space-y-2">
                            <h4 class="text-xs font-bold text-gray-800 flex items-center gap-2">
                                <svg class="h-4 w-4 text-[#B8862E]" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
                                </svg>
                                <span>Tips Poster Profesional:</span>
                            </h4>
                            <ul class="text-xs text-gray-600 space-y-1 list-disc list-inside">
                                <li>Gunakan gambar vertikal beresolusi tajam (misal 1080 × 1350 piksel).</li>
                                <li>Pastikan tulisan promo di dalam gambar terbaca jelas dan tidak tertutup tombol tutup di pojok kanan atas.</li>
                                <li>Matikan status pop-up jika sedang tidak ada promo aktif agar pengunjung langsung nyaman menjelajahi website.</li>
                            </ul>
                        </div>
                    </div>

                </div>

            </div>

            <!-- Bottom Floating Bar -->
            <div class="sticky bottom-4 z-20 flex flex-col sm:flex-row items-center justify-between gap-3 rounded-2xl border border-amber-200/80 bg-white/95 px-5 py-4 shadow-xl backdrop-blur-md">
                <div class="flex items-center gap-2 text-xs text-gray-600">
                    <span class="flex h-2 w-2 rounded-full bg-emerald-500"></span>
                    <span>Perubahan akan langsung aktif di halaman depan website setelah disimpan.</span>
                </div>

                <div class="flex items-center gap-3 w-full sm:w-auto">
                    <button type="submit" 
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-[#B8862E] to-[#9E7124] px-6 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-md transition hover:opacity-95 hover:shadow-lg focus:outline-none focus:ring-2 focus:ring-[#B8862E]">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                            <polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
                        </svg>
                        <span>Simpan Pengaturan Pop-up Promo</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

</div>

<!-- Hidden Form for Resetting About Image -->
<form id="reset-about-form" action="{{ route('admin.cms.update') }}" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="target" value="about_image">
    <input type="hidden" name="reset_about_image" value="1">
</form>

<!-- Reset About Image Confirmation Modal -->
<div id="resetAboutModal" class="cukon-modal-backdrop" onclick="if(event.target === this) closeResetAboutModal()">
    <div class="cukon-modal-card p-6 space-y-4">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900">Reset Foto Keunggulan?</h3>
                <p class="text-xs text-gray-500 mt-0.5">Tindakan ini akan mengembalikan foto ke foto bawaan standar CUKON.</p>
            </div>
        </div>

        <p class="text-xs text-gray-600 leading-relaxed">
            Foto yang sebelumnya diunggah akan digantikan kembali dengan foto default. Anda tetap dapat mengunggah foto baru kapan saja.
        </p>

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100">
            <button type="button" onclick="closeResetAboutModal()" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                Batal
            </button>
            <button type="button" onclick="document.getElementById('reset-about-form').submit()" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 transition">
                Ya, Reset Foto
            </button>
        </div>
    </div>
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
                        <p class="slide-label text-[11px] text-gray-400">Slide Promo Baru</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <label class="inline-flex items-center cursor-pointer select-none">
                        <input type="checkbox" name="slides[__INDEX__][is_active]" value="1" class="sr-only peer status-toggle" checked onchange="toggleSlideActive(this)">
                        <div class="relative w-9 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                        <span class="status-text ml-1.5 text-xs font-semibold text-emerald-700">Aktif</span>
                    </label>

                    <button type="button" onclick="openDeleteModal(this)" class="delete-btn rounded-lg p-1.5 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600" title="Hapus Banner">
                        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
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
                    <p class="overlay-text mt-0.5 line-clamp-2 text-xs font-medium leading-relaxed text-white drop-shadow">(Teks headline banner)</p>
                </div>
            </div>

            <div>
                <input type="file" name="slides[__INDEX__][image_file]" accept="image/jpeg,image/png,image/webp" class="sr-only file-input" onchange="handleImageFileChange(this)">
                <label class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border border-gray-200 bg-gray-50/90 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-[#B8862E] hover:bg-[#FBF3E3] hover:text-[#8C6420]" onclick="this.previousElementSibling.click()">
                    <svg class="h-4 w-4 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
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
                    <button type="button" onclick="cancelImageFile(this)" class="ml-2 shrink-0 rounded px-1.5 py-0.5 text-[10px] font-semibold text-rose-600 hover:bg-rose-100">Batal</button>
                </div>
            </div>

            <div>
                <div class="mb-1.5 flex items-center justify-between text-xs">
                    <label class="font-semibold text-gray-700">Teks Headline Promo</label>
                    <span class="text-[11px] text-gray-400"><span class="char-count">0</span>/120 karakter</span>
                </div>
                <textarea name="slides[__INDEX__][text]" rows="2" maxlength="120" placeholder="Tuliskan headline banner yang menarik..." oninput="handleTextareaInput(this)" class="headline-input w-full resize-none rounded-xl border border-gray-300 px-3.5 py-2.5 text-xs sm:text-sm text-gray-900 outline-none transition focus:border-[#B8862E] focus:ring-2 focus:ring-[#B8862E]/20"></textarea>
            </div>
        </div>
    </div>
</template>

<!-- Delete Slide Confirmation Modal -->
<div id="deleteModal" class="cukon-modal-backdrop" onclick="if(event.target === this) closeDeleteModal()">
    <div class="cukon-modal-card p-6 space-y-4">
        <div class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900">Hapus Slide Banner?</h3>
                <p class="text-xs text-gray-500 mt-0.5" id="delete-modal-subtitle">Slide ini akan dihapus permanen dari sistem.</p>
            </div>
        </div>

        <p class="text-xs text-gray-600 leading-relaxed">
            Banner ini akan langsung dihapus dari database server dan tidak akan ditampilkan lagi di carousel beranda website. Tindakan ini permanen.
        </p>

        <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-gray-100">
            <button type="button" onclick="closeDeleteModal()" class="rounded-xl border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 transition">
                Batal
            </button>
            <button type="button" id="btn-confirm-delete" onclick="confirmDeleteSlide()" class="inline-flex items-center gap-1.5 rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 transition">
                <span>Ya, Hapus Slide</span>
            </button>
        </div>
    </div>
</div>

<script>
    let cardToDelete = null;
    let isFormDirty = false;
    let isFormSubmitting = false;

    // Switch between tabs
    function switchTab(tabId) {
        const btnSlider = document.getElementById('btn-tab-slider');
        const btnAbout = document.getElementById('btn-tab-about');
        const btnGallery = document.getElementById('btn-tab-gallery');
        const btnPopup = document.getElementById('btn-tab-popup');
        const tabSlider = document.getElementById('tab-content-slider');
        const tabAbout = document.getElementById('tab-content-about');
        const tabGallery = document.getElementById('tab-content-gallery');
        const tabPopup = document.getElementById('tab-content-popup');

        [btnSlider, btnAbout, btnGallery, btnPopup].forEach(b => b?.classList.remove('active'));
        [tabSlider, tabAbout, tabGallery, tabPopup].forEach(t => t?.classList.add('hidden'));

        if (tabId === 'about') {
            btnAbout?.classList.add('active');
            tabAbout?.classList.remove('hidden');
            history.replaceState(null, '', '?tab=about');
        } else if (tabId === 'gallery') {
            btnGallery?.classList.add('active');
            tabGallery?.classList.remove('hidden');
            history.replaceState(null, '', '?tab=gallery');
        } else if (tabId === 'popup') {
            btnPopup?.classList.add('active');
            tabPopup?.classList.remove('hidden');
            history.replaceState(null, '', '?tab=popup');
        } else {
            btnSlider?.classList.add('active');
            tabSlider?.classList.remove('hidden');
            history.replaceState(null, '', '?tab=slider');
        }
    }

    let originalPopupImgSrc = '{{ $popupImage }}';

    function handlePopupToggle(checkbox) {
        const badge = document.getElementById('popup-status-badge');
        if (badge) {
            if (checkbox.checked) {
                badge.className = 'rounded-full bg-emerald-100 text-emerald-800 px-2 py-0.5 text-xs font-bold';
                badge.textContent = 'Aktif (Muncul di Website)';
            } else {
                badge.className = 'rounded-full bg-gray-200 text-gray-600 px-2 py-0.5 text-xs font-bold';
                badge.textContent = 'Nonaktif (Mati)';
            }
        }
    }

    function handlePopupFileSelect(input) {
        const file = input.files?.[0];
        if (!file) return;

        if (file.size > 25 * 1024 * 1024) {
            alert('Ukuran file foto maksimal adalah 25 MB.');
            input.value = '';
            return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
            const preview = document.getElementById('popup-live-preview-img');
            if (preview) preview.src = e.target.result;
        };
        reader.readAsDataURL(file);

        const indicator = document.getElementById('popup-file-indicator');
        const nameEl = document.getElementById('popup-file-name');
        if (indicator && nameEl) {
            nameEl.textContent = file.name;
            indicator.classList.remove('hidden');
            indicator.classList.add('flex');
        }
    }

    function cancelPopupFile() {
        const input = document.getElementById('popup-file-input');
        if (input) input.value = '';

        const preview = document.getElementById('popup-live-preview-img');
        if (preview) preview.src = originalPopupImgSrc;

        const indicator = document.getElementById('popup-file-indicator');
        if (indicator) {
            indicator.classList.add('hidden');
            indicator.classList.remove('flex');
        }
    }

    // Gallery Handlers
    function handleGalleryFileChange(input) {
        isFormDirty = true;
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        if (file.size > 25 * 1024 * 1024) {
            alert('Ukuran file terlalu besar! Maksimal 25 MB.');
            input.value = '';
            return;
        }

        const card = input.closest('.gallery-card');
        const previewImg = card.querySelector('.gallery-preview-img');
        const fileInfo = card.querySelector('.gallery-file-info');
        const filename = card.querySelector('.filename');

        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
        };
        reader.readAsDataURL(file);

        filename.textContent = file.name;
        fileInfo.classList.remove('hidden');
        fileInfo.classList.add('flex');
    }

    function cancelGalleryFile(button) {
        isFormDirty = true;
        const card = button.closest('.gallery-card');
        const fileInput = card.querySelector('.gallery-file-input');
        const previewImg = card.querySelector('.gallery-preview-img');
        const fileInfo = card.querySelector('.gallery-file-info');
        const initialSrc = previewImg.getAttribute('data-initial');

        fileInput.value = '';
        previewImg.src = initialSrc;
        fileInfo.classList.add('hidden');
        fileInfo.classList.remove('flex');
    }

    function handleGalleryTitleInput(input) {
        isFormDirty = true;
        const card = input.closest('.gallery-card');
        const previewTitle = card.querySelector('.gallery-preview-title');
        const val = input.value.trim();
        previewTitle.textContent = val.length > 0 ? val : 'Nama Model Rambut';
    }

    function handleGalleryTagInput(input) {
        isFormDirty = true;
        const card = input.closest('.gallery-card');
        const previewTag = card.querySelector('.gallery-preview-tag');
        const val = input.value.trim();
        previewTag.textContent = val.length > 0 ? val : 'Potong Rambut';
    }

    // Handle About Image File Selection
    function handleAboutFileChange(input) {
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        // Size check (25 MB)
        if (file.size > 25 * 1024 * 1024) {
            alert('Ukuran file terlalu besar! Maksimal ukuran adalah 25 MB.');
            input.value = '';
            return;
        }

        // Live Preview Update
        const reader = new FileReader();
        reader.onload = function(e) {
            const previewImg = document.getElementById('about-live-preview-img');
            if (previewImg) {
                previewImg.src = e.target.result;
            }
        };
        reader.readAsDataURL(file);

        // Update info badge
        const infoBox = document.getElementById('about-file-info');
        const filenameEl = document.getElementById('about-filename');
        const filesizeEl = document.getElementById('about-filesize');
        
        if (infoBox && filenameEl && filesizeEl) {
            filenameEl.textContent = file.name;
            filesizeEl.textContent = `• ${(file.size / (1024 * 1024)).toFixed(2)} MB`;
            infoBox.classList.remove('hidden');
            infoBox.classList.add('flex');
        }
    }

    // Cancel About Image File Selection
    function cancelAboutFile() {
        const input = document.getElementById('about_image_file');
        const previewImg = document.getElementById('about-live-preview-img');
        const infoBox = document.getElementById('about-file-info');

        if (input) input.value = '';
        if (previewImg) {
            previewImg.src = previewImg.getAttribute('data-initial') || '';
        }
        if (infoBox) {
            infoBox.classList.add('hidden');
            infoBox.classList.remove('flex');
        }
    }

    // Reset About Modal Handlers
    function openResetAboutModal() {
        const modal = document.getElementById('resetAboutModal');
        if (modal) modal.classList.add('show');
    }
    function closeResetAboutModal() {
        const modal = document.getElementById('resetAboutModal');
        if (modal) modal.classList.remove('show');
    }

    // Slider functions
    function toggleSlideActive(checkbox) {
        isFormDirty = true;
        const card = checkbox.closest('.slide-card');
        const disabledOverlay = card.querySelector('.disabled-overlay');
        const simulationOverlay = card.querySelector('.simulation-overlay');
        const statusText = card.querySelector('.status-text');

        if (checkbox.checked) {
            card.classList.remove('opacity-85');
            disabledOverlay.classList.add('hidden');
            simulationOverlay.classList.remove('opacity-40');
            statusText.textContent = 'Aktif';
            statusText.className = 'status-text ml-1.5 text-xs font-semibold text-emerald-700';
        } else {
            card.classList.add('opacity-85');
            disabledOverlay.classList.remove('hidden');
            simulationOverlay.classList.add('opacity-40');
            statusText.textContent = 'Nonaktif';
            statusText.className = 'status-text ml-1.5 text-xs font-semibold text-gray-400';
        }
        updateSaveStatus();
    }

    function handleImageFileChange(input) {
        isFormDirty = true;
        if (!input.files || !input.files[0]) return;
        const file = input.files[0];

        if (file.size > 25 * 1024 * 1024) {
            alert('Ukuran file terlalu besar! Maksimal 25 MB.');
            input.value = '';
            return;
        }

        const card = input.closest('.slide-card');
        const previewImg = card.querySelector('.preview-img');
        const fileInfo = card.querySelector('.file-info');
        const filename = card.querySelector('.filename');
        const filesize = card.querySelector('.filesize');

        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
        };
        reader.readAsDataURL(file);

        filename.textContent = file.name;
        filesize.textContent = `• ${(file.size / (1024 * 1024)).toFixed(2)} MB`;
        fileInfo.classList.remove('hidden');
        fileInfo.classList.add('flex');
    }

    function cancelImageFile(button) {
        isFormDirty = true;
        const card = button.closest('.slide-card');
        const fileInput = card.querySelector('.file-input');
        const previewImg = card.querySelector('.preview-img');
        const fileInfo = card.querySelector('.file-info');
        const initialSrc = previewImg.getAttribute('data-initial');

        fileInput.value = '';
        previewImg.src = initialSrc;
        fileInfo.classList.add('hidden');
        fileInfo.classList.remove('flex');
    }

    function handleTextareaInput(textarea) {
        isFormDirty = true;
        const card = textarea.closest('.slide-card');
        const overlayText = card.querySelector('.overlay-text');
        const charCount = card.querySelector('.char-count');
        const text = textarea.value.trim();

        charCount.textContent = textarea.value.length;
        overlayText.textContent = text.length > 0 ? text : '(Teks headline banner)';
    }

    function openDeleteModal(button) {
        cardToDelete = button.closest('.slide-card');
        const title = cardToDelete.querySelector('.slide-title').textContent;
        document.getElementById('delete-modal-subtitle').textContent = `Apakah Anda yakin ingin menghapus ${title}?`;
        document.getElementById('deleteModal').classList.add('show');
    }

    function closeDeleteModal() {
        cardToDelete = null;
        document.getElementById('deleteModal').classList.remove('show');
    }

    function showToastNotification(message, isError = false) {
        let existing = document.getElementById('toastNotification');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.id = 'toastNotification';
        toast.className = `toast-banner ${isError ? 'toast-error' : 'toast-success'} toast-visible`;
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');

        const iconSvg = isError
            ? `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>`
            : `<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><polyline points="20 6 9 17 4 12"></polyline></svg>`;

        toast.innerHTML = `${iconSvg}<span>${message}</span>`;
        document.body.appendChild(toast);

        setTimeout(() => {
            toast.classList.remove('toast-visible');
            toast.classList.add('toast-hidden');
            setTimeout(() => toast.remove(), 300);
        }, 3500);
    }

    async function confirmDeleteSlide() {
        if (!cardToDelete) return;

        const confirmBtn = document.getElementById('btn-confirm-delete');
        const originalText = confirmBtn ? confirmBtn.innerHTML : 'Ya, Hapus Slide';
        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.innerHTML = `
                <svg class="animate-spin -ml-1 mr-1.5 h-3.5 w-3.5 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                Menghapus...
            `;
        }

        const targetCard = cardToDelete;
        targetCard.style.transition = 'all 0.25s ease';
        targetCard.style.opacity = '0';
        targetCard.style.transform = 'scale(0.95)';

        setTimeout(async () => {
            targetCard.remove();
            cardToDelete = null;
            reindexSlides();

            // Kumpulkan data slide tersisa yang ada di DOM
            const remainingCards = document.querySelectorAll('#banners-container .slide-card');
            const slidesData = [];
            remainingCards.forEach((card, idx) => {
                const existingImg = card.querySelector('.existing-image-input')?.value || '';
                const text = card.querySelector('.headline-input')?.value || '';
                const isActive = card.querySelector('.status-toggle')?.checked ? 1 : 0;
                slidesData.push({
                    id: idx + 1,
                    existing_image: existingImg,
                    text: text,
                    is_active: isActive
                });
            });

            try {
                const response = await fetch("{{ route('admin.cms.delete_slide') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ slides: slidesData })
                });

                const resData = await response.json();
                closeDeleteModal();

                if (response.ok && resData.success) {
                    isFormDirty = false;
                    updateSaveStatus();
                    showToastNotification('Slide banner berhasil dihapus permanen dari sistem & website!');
                } else {
                    alert(resData.message || 'Gagal menghapus slide dari server.');
                    window.location.reload();
                }
            } catch (err) {
                console.error('Delete error:', err);
                closeDeleteModal();
                window.location.reload();
            } finally {
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = originalText;
                }
            }
        }, 200);
    }

    function addNewSlide() {
        isFormDirty = true;
        const container = document.getElementById('banners-container');
        const template = document.getElementById('slide-template').innerHTML;
        const nextIndex = container.querySelectorAll('.slide-card').length;
        const nextNumber = String(nextIndex + 1).padStart(2, '0');

        const html = template
            .replace(/__INDEX__/g, nextIndex)
            .replace(/__NUMBER__/g, nextNumber);

        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = html.trim();
        const newCard = tempDiv.firstChild;

        container.appendChild(newCard);
        reindexSlides();
        updateSaveStatus();

        newCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function reindexSlides() {
        const cards = document.querySelectorAll('#banners-container .slide-card');
        const isOnlyOne = cards.length <= 1;

        cards.forEach((card, index) => {
            card.setAttribute('data-index', index);
            const num = String(index + 1).padStart(2, '0');

            const badge = card.querySelector('.slide-badge');
            if (badge) badge.textContent = num;

            const title = card.querySelector('.slide-title');
            if (title) title.textContent = `Slide ${num}`;

            const label = card.querySelector('.slide-label');
            if (label) label.textContent = index === 0 ? 'Tampil Pertama (Hero)' : 'Slide Promo';

            const delBtn = card.querySelector('.delete-btn');
            if (delBtn) {
                if (isOnlyOne) delBtn.classList.add('hidden');
                else delBtn.classList.remove('hidden');
            }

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
        if (!container) return;
        const totalCards = container.querySelectorAll('.slide-card').length;
        const activeCards = container.querySelectorAll('.status-toggle:checked').length;
        const inactiveCards = totalCards - activeCards;

        // Update badge pada tab
        const tabCountEl = document.getElementById('slider-tab-count');
        if (tabCountEl) {
            tabCountEl.textContent = totalCards;
        }

        const statusEl = document.getElementById('save-status-text');
        if (statusEl) {
            if (isFormDirty) {
                statusEl.innerHTML = `<span class="inline-flex items-center gap-1.5 text-amber-800 font-semibold text-xs sm:text-sm"><span class="h-2.5 w-2.5 rounded-full bg-amber-500 animate-pulse"></span> Ada perubahan teks/banner yang belum disimpan.</span> <span class="text-gray-500 text-xs hidden sm:inline">Klik 'Simpan Perubahan Banner' untuk menerapkan.</span>`;
            } else {
                statusEl.innerHTML = `<span class="text-emerald-700 font-semibold text-xs sm:text-sm">✓ ${activeCards} Banner Aktif (${inactiveCards} disembunyikan).</span> <span class="text-gray-500 text-xs hidden sm:inline">Semua perubahan telah tersimpan ke database & beranda website.</span>`;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        reindexSlides();
        updateSaveStatus();

        // Check URL param for tab
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('tab') === 'about') {
            switchTab('about');
        } else if (urlParams.get('tab') === 'gallery') {
            switchTab('gallery');
        } else if (urlParams.get('tab') === 'popup') {
            switchTab('popup');
        }

        const toast = document.getElementById('toastNotification');
        if (toast) {
            setTimeout(() => {
                toast.classList.remove('toast-visible');
                toast.classList.add('toast-hidden');
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }

        const sliderForm = document.getElementById('slider-form');
        if (sliderForm) {
            sliderForm.addEventListener('submit', () => { isFormSubmitting = true; });
        }
        const aboutForm = document.getElementById('about-form');
        if (aboutForm) {
            aboutForm.addEventListener('submit', () => { isFormSubmitting = true; });
        }
        const galleryForm = document.getElementById('gallery-form');
        if (galleryForm) {
            galleryForm.addEventListener('submit', () => { isFormSubmitting = true; });
        }
        const popupForm = document.getElementById('popup-form');
        if (popupForm) {
            popupForm.addEventListener('submit', () => { isFormSubmitting = true; });
        }
    });

    window.addEventListener('beforeunload', (e) => {
        if (isFormDirty && !isFormSubmitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeDeleteModal();
            closeResetAboutModal();
        }
    });
</script>
@endsection
