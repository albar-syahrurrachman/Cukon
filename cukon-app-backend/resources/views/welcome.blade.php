<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $seoTitle = $cms['meta_title'] ?? 'CUKON (Cukur Online) — Jasa Barber & Potong Rambut Panggilan Eksekutif';
        $seoDesc = $cms['meta_description'] ?? 'CUKON (Cukur Online) adalah layanan barber dan potong rambut panggilan kelas eksekutif langsung ke rumah, kantor, apartemen, atau hotel Anda. Melayani Panjalu, Ciamis, Tasikmalaya, dan sekitarnya.';
        $seoUrl = rtrim(url('/'), '/');
        $seoImage = asset('assets/cukon_mobile_mockup.jpg');
    @endphp
    <title>{{ $seoTitle }}</title>
    <meta name="description" content="{{ $seoDesc }}">
    <meta name="keywords" content="cukon, cukur online, cukon cgn, barber panggilan, potong rambut panggilan, pangkas rambut online, barbershop panggilan, cukur panggilan panjalu, cukur panggilan ciamis, cukur panggilan tasikmalaya">
    <meta name="author" content="CUKON - Cukur Online">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <link rel="canonical" href="{{ $seoUrl }}/">

    <!-- Open Graph / WhatsApp / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:site_name" content="CUKON (Cukur Online)">
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDesc }}">
    <meta property="og:url" content="{{ $seoUrl }}/">
    <meta property="og:image" content="{{ $seoImage }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seoTitle }}">
    <meta name="twitter:description" content="{{ $seoDesc }}">
    <meta name="twitter:image" content="{{ $seoImage }}">

    <!-- JSON-LD Structured Data (Schema.org) -->
    <script type="application/ld+json">
    {
      "@@context": "https://schema.org",
      "@@graph": [
        {
          "@@type": "WebSite",
          "@@id": "{{ $seoUrl }}/#website",
          "url": "{{ $seoUrl }}/",
          "name": "CUKON — Cukur Online",
          "alternateName": ["CUKON", "Cukur Online"],
          "inLanguage": "id-ID"
        },
        {
          "@@type": "HairSalon",
          "@@id": "{{ $seoUrl }}/#organization",
          "name": "CUKON (Cukur Online)",
          "alternateName": "Cukur Online",
          "url": "{{ $seoUrl }}/",
          "logo": "{{ asset('assets/logo_cukon.png') }}",
          "image": "{{ $seoImage }}",
          "description": "{{ $seoDesc }}",
          "telephone": "+628976385872",
          "priceRange": "Rp",
          "address": {
            "@@type": "PostalAddress",
            "streetAddress": "Dusun Simpar, RT.064/RW.028, Panjalu",
            "addressLocality": "Ciamis",
            "addressRegion": "Jawa Barat",
            "postalCode": "46264",
            "addressCountry": "ID"
          },
          "areaServed": [
            { "@@type": "City", "name": "Panjalu" },
            { "@@type": "City", "name": "Ciamis" },
            { "@@type": "City", "name": "Tasikmalaya" }
          ],
          "openingHoursSpecification": [
            {
              "@@type": "OpeningHoursSpecification",
              "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"],
              "opens": "08:00",
              "closes": "22:00"
            }
          ]
        }
      ]
    }
    </script>

    <link rel="icon" href="/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        serif: ['"Playfair Display"', 'serif'],
                    },
                    colors: {
                        gold: { 400: '#D4AF37', 500: '#C8A65A', 600: '#A68948' },
                        dark: '#0B0B0B',
                        darker: '#050505',
                        panel: '#111111',
                        border: '#2F2F2F',
                        light: '#F9FAFB',
                    }
                }
            }
        }
    </script>
    <style>
        html, body { overflow-x: hidden; max-width: 100%; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #0B0B0B; color: #ffffff; }
        [x-cloak] { display: none !important; }
        .wave-top, .wave-bottom {
            position: absolute; left: 0; width: 100%; overflow: hidden; line-height: 0; z-index: 10; pointer-events: none;
        }
        .wave-top { top: -1px; transform: rotate(180deg); }
        .wave-bottom { bottom: -1px; }
        .wave-top svg, .wave-bottom svg { display: block; width: calc(100% + 1.3px); height: 60px; }
        .wave-top .shape-fill, .wave-bottom .shape-fill { fill: #0B0B0B; }
        @keyframes floatMockup {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-14px); }
        }
        @keyframes shadowPulse {
            0%, 100% { transform: translateX(-50%) scale(1); opacity: 0.42; }
            50% { transform: translateX(-50%) scale(0.85); opacity: 0.2; }
        }
        .animate-float-mockup {
            animation: floatMockup 5s ease-in-out infinite;
            will-change: transform;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            transform: translate3d(0, 0, 0);
        }
        .animate-float-mockup img {
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            image-rendering: -webkit-optimize-contrast;
        }
        .animate-shadow-pulse { animation: shadowPulse 5s ease-in-out infinite; }
        .mockup-ambient-glow {
            position: absolute;
            z-index: 0;
            top: 50%;
            left: 50%;
            width: 130%;
            height: 115%;
            transform: translate(-50%, -50%);
            border-radius: 50%;
            background: radial-gradient(ellipse at center, rgba(200, 166, 90, 0.34) 0%, rgba(200, 166, 90, 0.16) 38%, transparent 72%);
            filter: blur(44px);
            pointer-events: none;
        }
        .mockup-floor-shadow {
            position: absolute;
            z-index: 0;
            bottom: 1%;
            left: 50%;
            width: 64%;
            height: 24px;
            border-radius: 50%;
            background: radial-gradient(ellipse at center, rgba(0, 0, 0, 0.78) 0%, rgba(0, 0, 0, 0.38) 48%, transparent 74%);
            filter: blur(10px);
            pointer-events: none;
        }
    </style>
</head>
<body class="bg-dark text-white antialiased selection:bg-gold-500 selection:text-white" 
      x-data="{
          popupOpen: {{ isset($cms['popup_active']) && $cms['popup_active'] == '1' ? 'true' : 'false' }},
          currentLang: localStorage.getItem('cukon_lang') || 'id',
          mobileMenu: false,
          scrolled: false,
          activeSection: 'hero',
          setLanguage(lang) {
              this.currentLang = lang;
              localStorage.setItem('cukon_lang', lang);
          },
          updateActiveSection() {
              const sectionIds = ['cara-kerja', 'layanan', 'keunggulan', 'galeri', 'faq'];
              const threshold = window.innerHeight * 0.35;
              let found = 'hero';
              sectionIds.forEach((id) => {
                  const section = document.getElementById(id);
                  if (section && section.getBoundingClientRect().top <= threshold) {
                      found = id;
                  }
              });
              this.activeSection = found;
          }
      }"
      x-init="
          if (window.location.hash) {
              const hashId = window.location.hash.replace('#', '');
              if (['cara-kerja', 'layanan', 'keunggulan', 'galeri', 'faq'].includes(hashId)) {
                  activeSection = hashId;
              }
          } else {
              updateActiveSection();
          }
      "
      @hashchange.window="
          if (window.location.hash) {
              const hashId = window.location.hash.replace('#', '');
              if (['cara-kerja', 'layanan', 'keunggulan', 'galeri', 'faq'].includes(hashId)) {
                  activeSection = hashId;
              }
          }
      "
      @scroll.window="scrolled = (window.pageYOffset > 50); updateActiveSection()">

    <!-- Pop Up Promo (Modern Luxury Modal) -->
    @if(isset($cms['popup_active']) && $cms['popup_active'] == '1')
    <div x-show="popupOpen" 
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-250" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
         class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 backdrop-blur-md p-4 sm:p-6">
        
        <!-- Luxury Modal Card (Snug Fit: Auto Fits Photo Dimensions with Zero Black Bars) -->
        <div class="relative inline-flex flex-col w-fit max-w-[92vw] mx-auto rounded-2xl overflow-hidden border border-gold-500/40 bg-[#141414] shadow-[0_25px_60px_-15px_rgba(0,0,0,0.95),0_0_40px_rgba(212,175,55,0.2)] transition-all"
             @click.away="popupOpen = false">
            
            <!-- Sleek Close Button -->
            <button type="button" @click="popupOpen = false" 
                    class="absolute top-3 right-3 z-30 flex h-8 w-8 items-center justify-center rounded-full bg-black/75 hover:bg-black text-white/90 hover:text-white border border-white/20 transition-all duration-200 hover:scale-110 shadow-lg backdrop-blur-sm"
                    title="Tutup (Esc)">
                <iconify-icon icon="solar:close-circle-bold" class="text-xl"></iconify-icon>
            </button>
            
            <!-- Poster Image (Direct Fit, Edge-to-Edge) -->
            @php
                $popupTargetUrl = (!empty($cms['popup_url']) && $cms['popup_url'] !== '#') ? $cms['popup_url'] : null;
                $defaultPopupImg = 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=1200&auto=format&fit=crop';
                $popupImgSrc = !empty($cms['popup_image']) ? $cms['popup_image'] : $defaultPopupImg;
            @endphp
            @if($popupTargetUrl)
            <a href="{{ $popupTargetUrl }}" target="_blank" rel="noopener noreferrer" class="block cursor-pointer group">
                <img src="{{ $popupImgSrc }}" 
                     onerror="this.onerror=null; this.src='{{ $defaultPopupImg }}';"
                     fetchpriority="high"
                     class="block w-auto h-auto max-w-[92vw] sm:max-w-[460px] max-h-[72vh] object-contain transition-transform duration-500 group-hover:scale-[1.01]" 
                     alt="Promo CUKON">
            </a>
            @else
            <img src="{{ $popupImgSrc }}" 
                 onerror="this.onerror=null; this.src='{{ $defaultPopupImg }}';"
                 fetchpriority="high"
                 class="block w-auto h-auto max-w-[92vw] sm:max-w-[460px] max-h-[72vh] object-contain" 
                 alt="Promo CUKON">
            @endif

            <!-- Footer Bar with Action (Matches Image Width Exactly) -->
            <div class="w-full px-4 py-3 bg-[#181818] border-t border-white/10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2 h-2 rounded-full bg-gold-400 shrink-0 animate-pulse"></span>
                    <span class="text-xs font-medium text-white/80 tracking-wide truncate">{{ $cms['popup_title'] ?? 'Pengumuman & Promo' }}</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($popupTargetUrl)
                    <a href="{{ $popupTargetUrl }}" target="_blank" rel="noopener noreferrer" 
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gold-500 hover:bg-gold-400 text-black text-xs font-semibold transition-all hover:scale-105 shadow-md">
                        <span>{{ $cms['popup_button_text'] ?? 'Lihat Detail' }}</span>
                        <iconify-icon icon="solar:arrow-right-linear" class="text-sm"></iconify-icon>
                    </a>
                    @endif
                    <button type="button" @click="popupOpen = false" 
                            class="px-2.5 py-1.5 rounded-lg border border-white/10 text-xs font-medium text-white/60 hover:text-white hover:bg-white/5 transition-colors">
                        Tutup
                    </button>
                </div>
            </div>
            
        </div>
    </div>
    @endif

    <!-- Dynamic Navbar -->
    <div class="fixed top-0 left-0 w-full z-50 flex flex-col items-center justify-center transition-all duration-500 ease-in-out pointer-events-none"
         @click.away="mobileMenu = false"
         :class="scrolled ? 'pt-6' : 'pt-0'">
        <nav class="relative pointer-events-auto flex items-center justify-between transition-all duration-500 ease-in-out"
             :class="scrolled 
                ? 'w-[95%] max-w-[1180px] bg-[#111111]/80 backdrop-blur-xl border border-white/10 shadow-[0_8px_30px_rgba(0,0,0,0.5)] rounded-full px-6 h-[72px]' 
                : 'w-full max-w-[1400px] bg-transparent border-transparent shadow-none px-6 lg:px-10 h-[90px]'">
            
            <!-- Left: Logo -->
            <a href="javascript:void(0)" class="flex items-center shrink-0 z-10 py-1 cursor-default select-none">
                @if(!empty($cms['logo']))
                <img src="{{ $cms['logo'] }}" alt="CUKON" class="w-auto object-contain brightness-0 invert transition-all duration-300 origin-left" :class="scrolled ? 'h-[48px] sm:h-[64px] lg:h-[72px] scale-105 sm:scale-110' : 'h-[56px] sm:h-[78px] lg:h-[96px] scale-105 sm:scale-110'">
                @else
                <img src="/assets/logo_cukon.png" alt="CUKON" class="w-auto object-contain brightness-0 invert transition-all duration-300 origin-left" :class="scrolled ? 'h-[48px] sm:h-[64px] lg:h-[72px] scale-105 sm:scale-110' : 'h-[56px] sm:h-[78px] lg:h-[96px] scale-105 sm:scale-110'">
                @endif
            </a>
            
            <!-- Center: Links -->
            <div class="hidden lg:flex absolute left-1/2 -translate-x-1/2 items-center gap-10 font-medium transition-colors duration-300 z-10"
                 :class="scrolled ? 'text-[14px] text-white/70' : 'text-[15px] text-white/90'">
                <a href="#layanan" @click="activeSection = 'layanan'" class="hover:text-gold-500 transition-colors" :class="activeSection === 'layanan' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'">Layanan</span><span x-show="currentLang === 'en'" x-cloak>Services</span></a>
                <a href="#cara-kerja" @click="activeSection = 'cara-kerja'" class="hover:text-gold-500 transition-colors" :class="activeSection === 'cara-kerja' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'">Cara Kerja</span><span x-show="currentLang === 'en'" x-cloak>How It Works</span></a>
                <a href="#keunggulan" @click="activeSection = 'keunggulan'" class="hover:text-gold-500 transition-colors" :class="activeSection === 'keunggulan' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'">Keunggulan</span><span x-show="currentLang === 'en'" x-cloak>Why Us</span></a>
                <a href="#galeri" @click="activeSection = 'galeri'" class="hover:text-gold-500 transition-colors" :class="activeSection === 'galeri' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'">Galeri</span><span x-show="currentLang === 'en'" x-cloak>Gallery</span></a>
                <a href="#faq" @click="activeSection = 'faq'" class="hover:text-gold-500 transition-colors" :class="activeSection === 'faq' ? 'text-gold-500 font-semibold' : ''">FAQ</a>
            </div>
            
            <!-- Right: Actions -->
            <div class="hidden lg:flex items-center shrink-0 transition-all duration-500 z-10" :class="scrolled ? 'gap-5' : 'gap-6'">
                <div class="relative" x-data="{ languageOpen: false }">
                    <button @click="languageOpen = !languageOpen" @click.away="languageOpen = false"
                            class="flex items-center gap-1.5 font-semibold hover:text-gold-500 transition-colors py-1.5 px-2.5 rounded-lg border border-white/10 bg-white/5 text-[13px] text-white/90">
                        <iconify-icon icon="solar:global-bold" class="text-gold-500 text-base"></iconify-icon>
                        <span x-text="currentLang.toUpperCase()">ID</span>
                        <iconify-icon icon="solar:alt-arrow-down-linear" class="text-xs transition-transform" :class="languageOpen ? 'rotate-180' : ''"></iconify-icon>
                    </button>
                    <div x-show="languageOpen" x-cloak x-transition
                         class="absolute right-0 top-full z-50 mt-3 min-w-48 overflow-hidden rounded-xl border border-gold-500/30 bg-panel p-1 shadow-2xl">
                        <button @click="setLanguage('id'); languageOpen = false"
                                class="flex w-full items-center justify-between rounded-lg px-4 py-2.5 text-left text-sm transition-colors"
                                :class="currentLang === 'id' ? 'text-gold-500 font-bold bg-white/5' : 'text-white/80 hover:bg-white/5 hover:text-white'">
                            <span>Bahasa Indonesia</span>
                            <iconify-icon x-show="currentLang === 'id'" icon="solar:check-circle-bold" class="text-gold-500 text-base"></iconify-icon>
                        </button>
                        <button @click="setLanguage('en'); languageOpen = false"
                                class="flex w-full items-center justify-between rounded-lg px-4 py-2.5 text-left text-sm transition-colors"
                                :class="currentLang === 'en' ? 'text-gold-500 font-bold bg-white/5' : 'text-white/80 hover:bg-white/5 hover:text-white'">
                            <span>English</span>
                            <iconify-icon x-show="currentLang === 'en'" icon="solar:check-circle-bold" class="text-gold-500 text-base"></iconify-icon>
                        </button>
                    </div>
                </div>
                <div class="w-[1px] bg-white/20 transition-all duration-500" :class="scrolled ? 'h-4' : 'h-5'"></div>
                <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon" target="_blank" rel="noopener noreferrer" class="bg-white text-black font-bold flex items-center justify-center transition-all hover:bg-gray-200 shadow-sm hover:shadow-md"
                   :class="scrolled ? 'px-6 py-2.5 text-[14px] rounded-full' : 'px-7 py-3 text-[15px] rounded-2xl'">
                    <span x-show="currentLang === 'id'">Unduh Aplikasi</span><span x-show="currentLang === 'en'" x-cloak>Download App</span>
                </a>
            </div>

            <!-- Mobile Actions -->
            <div class="flex lg:hidden items-center gap-2 shrink-0">
                <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon" target="_blank" rel="noopener noreferrer" class="bg-white text-black font-bold text-xs sm:text-sm px-3 sm:px-4 py-2.5 rounded-full whitespace-nowrap hover:bg-gray-200 transition-all">
                    <span x-show="currentLang === 'id'">Unduh Aplikasi</span><span x-show="currentLang === 'en'" x-cloak>Download App</span>
                </a>
                <button @click="mobileMenu = !mobileMenu" class="text-white p-2" aria-label="Buka menu">
                    <iconify-icon icon="solar:hamburger-menu-linear" class="text-3xl"></iconify-icon>
                </button>
            </div>
        </nav>

        <!-- Mobile Menu Panel -->
        <div x-show="mobileMenu"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             class="lg:hidden pointer-events-auto w-full max-w-[1180px] mx-auto px-6 lg:px-10 mt-2">
            <div class="bg-panel/95 backdrop-blur-xl border border-border rounded-2xl shadow-2xl overflow-hidden">
                <div class="flex flex-col py-2 font-medium text-white/80">
                    <a href="#layanan" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors" :class="activeSection === 'layanan' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'" x-cloak>Layanan</span><span x-show="currentLang === 'en'" x-cloak>Services</span></a>
                    <a href="#cara-kerja" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors" :class="activeSection === 'cara-kerja' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'" x-cloak>Cara Kerja</span><span x-show="currentLang === 'en'" x-cloak>How It Works</span></a>
                    <a href="#keunggulan" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors" :class="activeSection === 'keunggulan' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'" x-cloak>Keunggulan</span><span x-show="currentLang === 'en'" x-cloak>Why Us</span></a>
                    <a href="#galeri" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors" :class="activeSection === 'galeri' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'" x-cloak>Galeri</span><span x-show="currentLang === 'en'" x-cloak>Gallery</span></a>
                    <a href="#faq" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors" :class="activeSection === 'faq' ? 'text-gold-500 font-semibold' : ''">FAQ</a>
                </div>
                <div class="flex flex-col gap-3 px-6 py-5 border-t border-border/60">
                    <div class="relative" x-data="{ languageOpen: false }">
                        <button @click="languageOpen = !languageOpen" @click.away="languageOpen = false"
                                class="flex items-center gap-1.5 font-semibold hover:text-gold-500 transition-colors py-1.5 px-2.5 rounded-lg border border-white/10 bg-white/5 text-[13px] text-white/90">
                            <iconify-icon icon="solar:global-bold" class="text-gold-500 text-base"></iconify-icon>
                            <span x-text="currentLang.toUpperCase()">ID</span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" class="text-xs transition-transform" :class="languageOpen ? 'rotate-180' : ''"></iconify-icon>
                        </button>
                        <div x-show="languageOpen" x-cloak x-transition
                             class="mt-2 overflow-hidden rounded-xl border border-gold-500/30 bg-panel p-1 shadow-2xl">
                            <button @click="setLanguage('id'); languageOpen = false"
                                    class="flex w-full items-center justify-between rounded-lg px-4 py-2.5 text-left text-sm transition-colors"
                                    :class="currentLang === 'id' ? 'text-gold-500 font-bold bg-white/5' : 'text-white/80 hover:bg-white/5 hover:text-white'">
                                <span>Bahasa Indonesia</span>
                                <iconify-icon x-show="currentLang === 'id'" icon="solar:check-circle-bold" class="text-gold-500 text-base"></iconify-icon>
                            </button>
                            <button @click="setLanguage('en'); languageOpen = false"
                                    class="flex w-full items-center justify-between rounded-lg px-4 py-2.5 text-left text-sm transition-colors"
                                    :class="currentLang === 'en' ? 'text-gold-500 font-bold bg-white/5' : 'text-white/80 hover:bg-white/5 hover:text-white'">
                                <span>English</span>
                                <iconify-icon x-show="currentLang === 'en'" icon="solar:check-circle-bold" class="text-gold-500 text-base"></iconify-icon>
                            </button>
                        </div>
                    </div>
                    <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon" target="_blank" rel="noopener noreferrer" @click="mobileMenu = false" class="flex items-center justify-center rounded-2xl bg-white px-7 py-3 text-center text-[15px] font-semibold text-black transition-colors hover:bg-gold-500">
                        <span x-show="currentLang === 'id'" x-cloak>Unduh Aplikasi</span><span x-show="currentLang === 'en'" x-cloak>Download App</span>
                    </a>
                    <a href="https://wa.me/628976385872?text=Halo%20CS%20CUKON%2C%20saya%20ingin%20konsultasi%20mengenai%20pemesanan%20barber%20ke%20lokasi%20saya" @click="mobileMenu = false" class="flex items-center justify-center gap-2 border border-gold-500/40 text-gold-500 text-[15px] font-semibold px-7 py-3 rounded-2xl text-center hover:bg-gold-500 hover:text-black transition-all">
                        <iconify-icon icon="solar:chat-round-dots-linear" class="text-xl"></iconify-icon>
                        Bantuan CS WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Backdrop -->
    <div x-show="mobileMenu" x-cloak @click="mobileMenu = false"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="lg:hidden fixed inset-0 z-40 bg-black/60 backdrop-blur-sm"></div>

    <!-- Hero Section (Fluid across Mobile, Laptop 13-15", and Desktop/Ultrawide) -->
    <section class="relative pt-[84px] sm:pt-[96px] lg:pt-[104px] pb-12 sm:pb-16 bg-dark overflow-hidden border-b border-border lg:min-h-[min(92vh,860px)] lg:flex lg:items-center">
        <div class="max-w-[1400px] 2xl:max-w-[1520px] mx-auto px-5 sm:px-6 lg:px-10 w-full relative z-10">
            <div class="flex flex-col lg:flex-row items-center gap-8 lg:gap-12 xl:gap-16 w-full">
                
                <!-- KIRI: Teks -->
                <div class="w-full lg:w-1/2 text-center lg:text-left order-2 lg:order-1 pt-0 min-w-0">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-panel border border-border text-[11px] sm:text-[12px] font-bold text-white/70 mb-4 sm:mb-6 uppercase tracking-[0.15em] mx-auto lg:mx-0 mt-2 lg:mt-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-gold-500 shadow-[0_0_8px_rgba(200,166,90,0.8)]"></span> EXECUTIVE BARBER
                    </div>
                    <h1 class="font-serif text-[clamp(2.15rem,5.2vw,4.5rem)] font-bold tracking-tight text-white leading-[1.06] mb-4 sm:mb-6">
                        <span x-show="currentLang === 'id'">Potong Rambut<br>Kelas Eksekutif,<br><span class="text-gold-500 italic">Di Manapun.</span></span>
                        <span x-show="currentLang === 'en'" x-cloak>Executive Class Haircuts,<br><span class="text-gold-500 italic">Anywhere.</span></span>
                    </h1>
                    <p class="text-[clamp(0.9375rem,1.25vw,1.125rem)] text-white/60 font-light max-w-[520px] leading-[1.7] mb-7 sm:mb-10 mx-auto lg:mx-0">
                        <span x-show="currentLang === 'id'">{{ $cms['hero_description'] ?? 'CUKON membawa pengalaman barbershop premium langsung ke rumah, kantor, atau apartemen Anda. Pesan barber profesional kami hanya dengan beberapa ketukan.' }}</span>
                        <span x-show="currentLang === 'en'" x-cloak>CUKON brings a premium barbershop experience to your home, office, or apartment. Book a professional barber in just a few taps.</span>
                    </p>
                    <div class="flex flex-col sm:flex-row items-center gap-3.5 sm:gap-4 justify-center lg:justify-start">
                        <a href="#layanan" class="w-full sm:w-auto px-7 sm:px-8 py-4 sm:py-[18px] bg-[#C8A65A] text-black text-[14px] sm:text-[15px] font-bold rounded-2xl hover:bg-white transition-all flex items-center justify-center gap-2 shadow-lg shadow-gold-500/10 hover:-translate-y-0.5">
                            <span x-show="currentLang === 'id'">Pesan Sekarang</span><span x-show="currentLang === 'en'" x-cloak>Book Now</span>
                            <iconify-icon icon="solar:arrow-right-linear" class="text-xl"></iconify-icon>
                        </a>
                        <a href="#cara-kerja" class="w-full sm:w-auto px-7 sm:px-8 py-4 sm:py-[18px] bg-transparent border border-border text-white text-[14px] sm:text-[15px] font-medium rounded-2xl hover:border-gold-500 hover:text-gold-500 transition-all flex items-center justify-center gap-2 group">
                            <iconify-icon icon="solar:play-circle-linear" class="text-xl text-gold-500 group-hover:scale-110 transition-transform"></iconify-icon>
                            <span x-show="currentLang === 'id'">Lihat Cara Kerja</span><span x-show="currentLang === 'en'" x-cloak>How It Works</span>
                        </a>
                    </div>
                </div>

                <!-- KANAN: Mockup aplikasi CUKON Asli (Auto-scaled per viewport) -->
                <div class="w-full lg:w-1/2 order-1 lg:order-2 flex justify-center lg:justify-end mt-0 py-2 sm:py-4 lg:py-6">
                    <div class="relative isolate w-full max-w-[260px] sm:max-w-[320px] md:max-w-[350px] lg:max-w-[340px] xl:max-w-[390px] 2xl:max-w-[420px] flex justify-center items-center">
                        <div class="mockup-ambient-glow"></div>
                        <div class="mockup-floor-shadow animate-shadow-pulse"></div>
                        <div class="relative z-10 w-full animate-float-mockup">
                            <img src="{{ asset('assets/cukon_mobile_mockup.jpg') }}" alt="Aplikasi CUKON Mobile" class="w-full h-auto max-h-[62vh] lg:max-h-[70vh] object-contain transition-transform duration-500 hover:scale-[1.02]">
                        </div>
                    </div>
                </div>
                
            </div>
        </div>
    </section>

    <!-- Slider Section with Actual Waves (Not Curves) -->
    <section class="w-full bg-panel relative py-20">
        
        <!-- Classic Wave Top -->
        <div class="wave-top">
            <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
                <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V120H0V95.8C59.71,118.08,130.83,119.92,200,111.4,242.47,106.18,283.47,82.88,321.39,56.44Z" class="shape-fill"></path>
            </svg>
        </div>

        @php
            $sliderSlides = [];
            if (!empty($cms['slider_slides'])) {
                $decoded = json_decode($cms['slider_slides'], true);
                if (is_array($decoded)) {
                    $sliderSlides = array_values(array_filter($decoded, fn($s) => !empty($s['is_active'])));
                }
            }

            if (empty($sliderSlides)) {
                $sliderDefaults = [
                    1 => ['image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=2070&auto=format&fit=crop', 'text' => 'Layanan Grooming Panggilan Kelas Eksekutif — Langsung ke Lokasi Anda'],
                    2 => ['image' => 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=2070&auto=format&fit=crop', 'text' => 'Barber Berpengalaman dengan Standar Sterilisasi Peralatan Medis'],
                    3 => ['image' => 'https://images.unsplash.com/photo-1622286342621-4bd786c2447c?q=80&w=2070&auto=format&fit=crop', 'text' => 'Ritual Cukur dan Perawatan Lengkap untuk Pria Modern'],
                ];
                for ($i = 1; $i <= 3; $i++) {
                    $isActive = ($cms["slider_active_$i"] ?? '1') !== '0';
                    if ($isActive) {
                        $sliderSlides[] = [
                            'image' => !empty($cms["slider_image_$i"]) ? $cms["slider_image_$i"] : $sliderDefaults[$i]['image'],
                            'text' => !empty($cms["slider_text_$i"]) ? $cms["slider_text_$i"] : $sliderDefaults[$i]['text'],
                        ];
                    }
                }
            }
        @endphp
        <div class="max-w-[1400px] mx-auto px-6 lg:px-10 relative z-10 py-4">
            <div class="swiper mySwiper w-full h-[50vh] min-h-[320px] md:h-[60vh] lg:h-[70vh] rounded-[2.5rem] overflow-hidden shadow-2xl border border-border">
                <div class="swiper-wrapper">
                    @foreach($sliderSlides as $idx => $slide)
                        <div class="swiper-slide relative bg-dark">
                            <img src="{{ $slide['image'] }}" 
                                 onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=2070&auto=format&fit=crop';"
                                 class="absolute inset-0 h-full w-full object-cover opacity-75" 
                                 alt="Banner CUKON {{ $idx + 1 }}">
                            <div class="absolute inset-0 bg-gradient-to-r from-black/85 via-black/45 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 z-10 p-7 sm:p-10 lg:p-16">
                                <span class="mb-3 block text-[10px] font-bold uppercase tracking-[0.25em] text-gold-500 sm:text-xs">CUKON Executive Grooming</span>
                                <p class="max-w-2xl font-serif text-2xl font-medium leading-tight text-white sm:text-4xl lg:text-5xl">{{ $slide['text'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                @if(count($sliderSlides) > 1)
                <div class="swiper-pagination"></div>
                <div class="swiper-button-next hidden md:flex" style="color: #C8A65A; background: rgba(17,17,17,0.9); border: 1px solid #2F2F2F; width: 48px; height: 48px; border-radius: 50%; backdrop-filter: blur(8px);"></div>
                <div class="swiper-button-prev hidden md:flex" style="color: #C8A65A; background: rgba(17,17,17,0.9); border: 1px solid #2F2F2F; width: 48px; height: 48px; border-radius: 50%; backdrop-filter: blur(8px);"></div>
                @endif
            </div>
        </div>
        
        <style>
            .swiper-button-next:after, .swiper-button-prev:after { font-size: 16px !important; font-weight: bold; }
        </style>

        <!-- Classic Wave Bottom -->
        <div class="wave-bottom">
            <svg data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
                <path d="M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V120H0V95.8C59.71,118.08,130.83,119.92,200,111.4,242.47,106.18,283.47,82.88,321.39,56.44Z" class="shape-fill"></path>
            </svg>
        </div>
    </section>

    <script>
      const sliderCount = {{ count($sliderSlides) }};
      var swiper = new Swiper(".mySwiper", {
        loop: sliderCount > 1,
        autoplay: sliderCount > 1 ? { delay: 5000, disableOnInteraction: false } : false,
        allowTouchMove: sliderCount > 1,
        pagination: sliderCount > 1 ? { el: ".swiper-pagination", clickable: true } : false,
        navigation: sliderCount > 1 ? { nextEl: ".swiper-button-next", prevEl: ".swiper-button-prev" } : false,
      });
    </script>

    <!-- How It Works Section -->
    <section id="cara-kerja" class="py-24 bg-dark relative border-t border-border overflow-hidden">
        <!-- Background subtle glow -->
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[350px] bg-gold-500/5 blur-[120px] rounded-full pointer-events-none"></div>

        <div class="max-w-[1400px] mx-auto px-6 lg:px-10 relative z-10">
            <div class="text-center max-w-4xl mx-auto mb-16">
                <span class="text-gold-500 text-[12px] font-medium tracking-[0.2em] uppercase mb-4 block">
                    <span x-show="currentLang === 'id'" x-cloak>BAGAIMANA CARA KERJANYA</span><span x-show="currentLang === 'en'" x-cloak>HOW IT WORKS</span>
                </span>
                <h2 class="font-serif text-4xl md:text-5xl font-medium tracking-tight text-white leading-tight mb-4">
                    <span x-show="currentLang === 'id'" x-cloak>3 Langkah Mudah Menikmati Barber Kelas Eksekutif di Lokasi Anda</span>
                    <span x-show="currentLang === 'en'" x-cloak>3 Simple Steps to Enjoy Executive Barber at Your Location</span>
                </h2>
                <p class="text-white/60 text-base max-w-2xl mx-auto font-light">
                    <span x-show="currentLang === 'id'" x-cloak>Pengalaman grooming bintang lima langsung dari kenyamanan rumah, kantor, atau apartemen Anda tanpa perlu antre.</span>
                    <span x-show="currentLang === 'en'" x-cloak>Five-star grooming experience delivered directly to your home, office, or apartment without queues.</span>
                </p>
            </div>

            <!-- Steps Grid with Flow Connector -->
            <div class="relative">
                <!-- Desktop Connector Line -->
                <div class="hidden lg:block absolute top-[28px] left-[16%] right-[16%] h-[2px] bg-gradient-to-r from-gold-500/20 via-gold-500/50 to-gold-500/20 pointer-events-none z-0"></div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 relative z-10">
                    
                    <!-- STEP 01 -->
                    <article class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215]/90 backdrop-blur-md p-6 lg:p-8 transition-all duration-300 hover:border-gold-500/70 hover:-translate-y-1.5 hover:shadow-[0_16px_40px_rgba(212,175,55,0.12)]">
                        <div>
                            <!-- Header step indicator -->
                            <div class="flex items-center justify-between mb-6">
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gold-500/10 border border-gold-500/30 text-gold-400 text-[11px] font-semibold tracking-widest uppercase">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gold-400 animate-pulse"></span>
                                    <span x-show="currentLang === 'id'" x-cloak>LANGKAH 01</span>
                                    <span x-show="currentLang === 'en'" x-cloak>STEP 01</span>
                                </div>
                                <span class="font-serif text-3xl font-medium text-white/20 group-hover:text-gold-500/40 transition-colors">01</span>
                            </div>

                            <!-- Smartphone Device Mockup 01 -->
                            <div class="relative mx-auto my-5 w-full max-w-[270px] flex items-center justify-center transition-all duration-500 group-hover:scale-[1.03] group-hover:-translate-y-1">
                                <img src="{{ asset('assets/cara-kerja-step1.png') }}" alt="Langkah 1 - Pilih Layanan CUKON" class="w-full h-auto drop-shadow-[0_20px_35px_rgba(0,0,0,0.8)] filter brightness-[1.02]">
                            </div>

                            <h3 class="font-serif text-2xl font-medium text-white mb-3 group-hover:text-gold-400 transition-colors">
                                <span x-show="currentLang === 'id'" x-cloak>1. Tentukan Layanan &amp; Waktu</span>
                                <span x-show="currentLang === 'en'" x-cloak>1. Choose Your Service &amp; Time</span>
                            </h3>
                            <p class="text-[14px] leading-relaxed text-white/65 font-light">
                                <span x-show="currentLang === 'id'" x-cloak>Buka aplikasi CUKON, pilih paket grooming eksklusif yang Anda butuhkan, dan tentukan waktu serta titik lokasi kedatangan sesuai kenyamanan Anda.</span>
                                <span x-show="currentLang === 'en'" x-cloak>Open the CUKON app, select your preferred grooming package, and schedule your desired time and location at your convenience.</span>
                            </p>
                        </div>
                    </article>

                    <!-- STEP 02 -->
                    <article class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215]/90 backdrop-blur-md p-6 lg:p-8 transition-all duration-300 hover:border-gold-500/70 hover:-translate-y-1.5 hover:shadow-[0_16px_40px_rgba(212,175,55,0.12)]">
                        <div>
                            <!-- Header step indicator -->
                            <div class="flex items-center justify-between mb-6">
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gold-500/10 border border-gold-500/30 text-gold-400 text-[11px] font-semibold tracking-widest uppercase">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gold-400 animate-pulse"></span>
                                    <span x-show="currentLang === 'id'" x-cloak>LANGKAH 02</span>
                                    <span x-show="currentLang === 'en'" x-cloak>STEP 02</span>
                                </div>
                                <span class="font-serif text-3xl font-medium text-white/20 group-hover:text-gold-500/40 transition-colors">02</span>
                            </div>

                            <!-- Smartphone Device Mockup 02 -->
                            <div class="relative mx-auto my-5 w-full max-w-[270px] flex items-center justify-center transition-all duration-500 group-hover:scale-[1.03] group-hover:-translate-y-1">
                                <img src="{{ asset('assets/cara-kerja-step2.png') }}" alt="Langkah 2 - Barber Dalam Perjalanan" class="w-full h-auto drop-shadow-[0_20px_35px_rgba(0,0,0,0.8)] filter brightness-[1.02]">
                            </div>

                            <h3 class="font-serif text-2xl font-medium text-white mb-3 group-hover:text-gold-400 transition-colors">
                                <span x-show="currentLang === 'id'" x-cloak>2. Barber Hadir ke Lokasi Anda</span>
                                <span x-show="currentLang === 'en'" x-cloak>2. Your Barber Comes to You</span>
                            </h3>
                            <p class="text-[14px] leading-relaxed text-white/65 font-light">
                                <span x-show="currentLang === 'id'" x-cloak>Pantau posisi barber secara real-time. Barber profesional tiba tepat waktu membawa perlengkapan steril bersertifikasi dan handuk higienis.</span>
                                <span x-show="currentLang === 'en'" x-cloak>Track your barber's arrival in real-time. A certified professional arrives punctually with medically sterilized equipment and hygienic amenities.</span>
                            </p>
                        </div>
                    </article>

                    <!-- STEP 03 -->
                    <article class="group relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215]/90 backdrop-blur-md p-6 lg:p-8 transition-all duration-300 hover:border-gold-500/70 hover:-translate-y-1.5 hover:shadow-[0_16px_40px_rgba(212,175,55,0.12)]">
                        <div>
                            <!-- Header step indicator -->
                            <div class="flex items-center justify-between mb-6">
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gold-500/10 border border-gold-500/30 text-gold-400 text-[11px] font-semibold tracking-widest uppercase">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gold-400 animate-pulse"></span>
                                    <span x-show="currentLang === 'id'" x-cloak>LANGKAH 03</span>
                                    <span x-show="currentLang === 'en'" x-cloak>STEP 03</span>
                                </div>
                                <span class="font-serif text-3xl font-medium text-white/20 group-hover:text-gold-500/40 transition-colors">03</span>
                            </div>

                            <!-- Smartphone Device Mockup 03 -->
                            <div class="relative mx-auto my-5 w-full max-w-[270px] flex items-center justify-center transition-all duration-500 group-hover:scale-[1.03] group-hover:-translate-y-1">
                                <img src="{{ asset('assets/cara-kerja-step3.png') }}" alt="Langkah 3 - Detail Pesanan dan Selesai" class="w-full h-auto drop-shadow-[0_20px_35px_rgba(0,0,0,0.8)] filter brightness-[1.02]">
                            </div>

                            <h3 class="font-serif text-2xl font-medium text-white mb-3 group-hover:text-gold-400 transition-colors">
                                <span x-show="currentLang === 'id'" x-cloak>3. Nikmati Treatment &amp; Selesai</span>
                                <span x-show="currentLang === 'en'" x-cloak>3. Enjoy Your Treatment</span>
                            </h3>
                            <p class="text-[14px] leading-relaxed text-white/65 font-light">
                                <span x-show="currentLang === 'id'" x-cloak>Rasakan ritual grooming privat dan higienis langsung di tempat Anda. Selesai treatment, rincian pembayaran transparan langsung tercatat rapi serta kemudahan memberi ulasan bintang 5.</span>
                                <span x-show="currentLang === 'en'" x-cloak>Enjoy a private grooming ritual in total comfort. After treatment, payment is handled seamlessly via cashless options with instant invoice records.</span>
                            </p>
                        </div>
                    </article>

                </div>
            </div>
        </div>
    </section>

    <!-- Services & Products Section (Strictly Dynamic from Database) -->
    @php
        $hasProducts = isset($products) && $products->count() > 0;
    @endphp
    <section id="layanan" class="py-24 bg-dark relative border-t border-border">
        <div class="max-w-[1400px] mx-auto px-6 lg:px-10">
            <div class="text-center mb-12">
                <span class="text-gold-500 text-[12px] font-medium tracking-[0.2em] uppercase mb-4 block">
                    <span x-show="currentLang === 'id'" x-cloak>Katalog Resmi CUKON</span>
                    <span x-show="currentLang === 'en'" x-cloak>Official CUKON Catalog</span>
                </span>
                <h2 class="font-serif text-4xl md:text-5xl font-medium tracking-tight text-white mb-4">
                    @if($hasProducts)
                        <span x-show="currentLang === 'id'" x-cloak>Pilihan Layanan &amp; Produk</span>
                        <span x-show="currentLang === 'en'" x-cloak>Services &amp; Grooming Products</span>
                    @else
                        <span x-show="currentLang === 'id'" x-cloak>Pilihan Layanan Cukur &amp; Grooming</span>
                        <span x-show="currentLang === 'en'" x-cloak>Haircut &amp; Grooming Services</span>
                    @endif
                </h2>
                <p class="text-white/60 text-base max-w-2xl mx-auto font-light">
                    <span x-show="currentLang === 'id'" x-cloak>Transparan, higienis, dan terjangkau langsung ke lokasi Anda. Seluruh tarif resmi sinkron langsung secara real-time dari database aplikasi CUKON.</span>
                    <span x-show="currentLang === 'en'" x-cloak>Transparent, hygienic, and affordable delivered directly to your doorstep. Real-time synced with the CUKON app database.</span>
                </p>
            </div>

            <div x-data="{ catalogTab: 'services' }">
                @if($hasProducts)
                    <!-- Category Tabs (Hanya muncul jika ada data produk di database) -->
                    <div class="flex items-center justify-center mb-12">
                        <div class="inline-flex p-1.5 rounded-full bg-[#121215] border border-white/10 backdrop-blur-md shadow-inner">
                            <button type="button" @click="catalogTab = 'services'"
                                    :class="catalogTab === 'services' ? 'bg-gold-500 text-dark font-semibold shadow-md' : 'text-white/70 hover:text-white font-normal'"
                                    class="flex items-center gap-2 px-6 py-2.5 rounded-full text-sm transition-all duration-300">
                                <iconify-icon icon="solar:scissors-square-bold" class="text-base"></iconify-icon>
                                <span x-show="currentLang === 'id'" x-cloak>Layanan Cukur &amp; Grooming</span>
                                <span x-show="currentLang === 'en'" x-cloak>Haircut &amp; Grooming Services</span>
                            </button>
                            <button type="button" @click="catalogTab = 'products'"
                                    :class="catalogTab === 'products' ? 'bg-gold-500 text-dark font-semibold shadow-md' : 'text-white/70 hover:text-white font-normal'"
                                    class="flex items-center gap-2 px-6 py-2.5 rounded-full text-sm transition-all duration-300">
                                <iconify-icon icon="solar:bottle-bold" class="text-base"></iconify-icon>
                                <span x-show="currentLang === 'id'" x-cloak>Produk Perawatan Pria</span>
                                <span x-show="currentLang === 'en'" x-cloak>Men's Grooming Products</span>
                            </button>
                        </div>
                    </div>
                @endif

                <!-- 1. DYNAMIC SERVICES GRID (REAL DATA FROM DATABASE) -->
                @php
                    $allServices = collect($services ?? []);

                    // Baris 1: Kategori Potong Rambut (Haircut)
                    // Urutan: Cukur Reguler (Paling Populer), Cukur + Cuci, Cukur Anak-Anak
                    $haircuts = $allServices->filter(function($s) {
                        $name = strtolower($s->name);
                        $cat = strtolower($s->category ?? '');
                        return str_contains($cat, 'haircut') || str_contains($cat, 'potong') || str_contains($name, 'cukur reguler') || str_contains($name, 'cukur anak') || str_contains($name, 'cukur + cuci') || str_contains($name, 'cuci rambut') || str_contains($name, 'hair wash');
                    })->sort(function($a, $b) {
                        $order = ['cukur reguler' => 1, 'cuci' => 2, 'wash' => 2, 'anak' => 3];
                        $posA = 99; $posB = 99;
                        foreach ($order as $k => $v) {
                            if (str_contains(strtolower($a->name), $k)) $posA = min($posA, $v);
                            if (str_contains(strtolower($b->name), $k)) $posB = min($posB, $v);
                        }
                        return $posA <=> $posB;
                    });

                    // Baris 2: Kategori Shaving & Styling (Cukur Kumis/Jenggot & Penataan Rambut)
                    // Urutan: Cukur Jenggot & Kumis, lalu Penataan Rambut + Pomade
                    $otherServices = $allServices->reject(function($s) use ($haircuts) {
                        return $haircuts->contains('id', $s->id);
                    })->sort(function($a, $b) {
                        $order = ['jenggot' => 1, 'kumis' => 1, 'shav' => 1, 'styling' => 2, 'pomade' => 2, 'penataan' => 2];
                        $posA = 99; $posB = 99;
                        foreach ($order as $k => $v) {
                            if (str_contains(strtolower($a->name), $k)) $posA = min($posA, $v);
                            if (str_contains(strtolower($b->name), $k)) $posB = min($posB, $v);
                        }
                        return $posA <=> $posB;
                    });
                @endphp

                <div x-show="catalogTab === 'services'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-6 lg:space-y-8">
                    @if($allServices->isEmpty())
                        <div class="text-center py-12 text-white/50 font-light">
                            <span x-show="currentLang === 'id'" x-cloak>Belum ada layanan aktif yang terdaftar di database saat ini.</span>
                            <span x-show="currentLang === 'en'" x-cloak>No active services available in the database at the moment.</span>
                        </div>
                    @else
                        <!-- BARIS 1: LAYANAN POTONG RAMBUT (HAIRCUT) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                            @foreach($haircuts as $service)
                                @php
                                    $sNameLower = strtolower($service->name);
                                    $isPopular = str_contains($sNameLower, 'reguler');
                                    $catLabelId = 'Potong Rambut';
                                    $catLabelEn = 'Haircut';

                                    if (str_contains($sNameLower, 'cuci') || str_contains($sNameLower, 'wash')) {
                                        $nameId = 'Cukur + Cuci Rambut';
                                        $nameEn = 'Haircut + Hair Wash';
                                        $icon = 'solar:bath-bold';
                                        $descId = 'Paket lengkap potong rambut dipadukan keramas bersih dan pijat relaksasi kepala yang menyegarkan.';
                                        $descEn = 'Complete haircut package paired with refreshing hair wash and soothing scalp massage.';
                                        $features = [
                                            ['id' => 'Semua fasilitas potong rambut presisi Cukur Reguler', 'en' => 'All precision haircut benefits of Regular Haircut'],
                                            ['id' => 'Keramas bersih (hair wash) dengan shampo khusus pria', 'en' => 'Deep cleansing hair wash with premium shampoo'],
                                            ['id' => 'Pijat relaksasi kepala ringan, bilas segar & pengeringan', 'en' => 'Gentle scalp massage, refreshing rinse and blow-dry'],
                                        ];
                                    } elseif (str_contains($sNameLower, 'anak') || str_contains($sNameLower, 'kids')) {
                                        $nameId = 'Cukur Anak-Anak';
                                        $nameEn = 'Kids Haircut';
                                        $icon = 'solar:user-bold';
                                        $descId = 'Layanan potong rambut khusus anak dengan pendekatan ramah, sabar, dan peralatan yang aman.';
                                        $descEn = 'Specialized haircut service for kids with a patient, child-friendly and gentle approach.';
                                        $features = [
                                            ['id' => 'Barber sabar & berpengalaman menangani anak-anak', 'en' => 'Patient barber experienced with handling children'],
                                            ['id' => 'Clipper halus & gunting berpelindung bebas cemas', 'en' => 'Low-noise clippers and gentle safety scissors'],
                                            ['id' => 'Model potongan rapi dan keren sesuai keinginan orang tua', 'en' => 'Clean haircut style tailored to parents’ preference'],
                                        ];
                                    } else {
                                        $nameId = 'Cukur Reguler (Cukur Biasa)';
                                        $nameEn = 'Regular Haircut (Classic Cut)';
                                        $icon = 'solar:scissors-square-bold';
                                        $descId = 'Potong rambut pria presisi sesuai gaya favorit Anda langsung dari kenyamanan rumah Anda.';
                                        $descEn = 'Precision men’s haircut tailored to your favorite style in the comfort of your place.';
                                        $features = [
                                            ['id' => 'Konsultasi gaya rambut sesuai proporsi bentuk wajah', 'en' => 'Haircut style consultation based on face shape'],
                                            ['id' => 'Potong rambut presisi (teknik gunting & clipper steril)', 'en' => 'Precision cutting (sterile shears & clipper technique)'],
                                            ['id' => 'Pembersihan sisa rambut rapi & bedak leher higienis', 'en' => 'Neat neck cleaning with fresh powder and tonic'],
                                        ];
                                    }
                                @endphp
                                <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border {{ $isPopular ? 'border-2 border-gold-500 bg-[#161410] shadow-[0_12px_36px_rgba(212,175,55,0.14)]' : 'border-white/10 bg-[#121215] hover:border-gold-500/60 shadow-[0_12px_36px_rgba(0,0,0,0.6)]' }} p-8 transition-all duration-300 hover:-translate-y-1 group">
                                    @if($isPopular)
                                        <div class="absolute top-0 right-0 bg-gold-500 text-dark text-[10px] font-bold px-4 py-1.5 rounded-bl-xl tracking-wider uppercase shadow-sm">
                                            <span x-show="currentLang === 'id'" x-cloak>Paling Populer</span>
                                            <span x-show="currentLang === 'en'" x-cloak>Most Popular</span>
                                        </div>
                                    @else
                                        <div class="absolute top-0 right-0 bg-white/5 text-gold-400 border-l border-b border-white/10 text-[10px] font-semibold px-4 py-1.5 rounded-bl-xl tracking-wider uppercase">
                                            <span x-show="currentLang === 'id'" x-cloak>{{ $catLabelId }}</span>
                                            <span x-show="currentLang === 'en'" x-cloak>{{ $catLabelEn }}</span>
                                        </div>
                                    @endif
                                    <div>
                                        <div class="w-12 h-12 rounded-xl {{ $isPopular ? 'bg-gold-500/20 text-gold-400 ring-1 ring-gold-500/40' : 'bg-white/5 text-gold-400 ring-1 ring-white/10' }} flex items-center justify-center text-2xl mb-5">
                                            <iconify-icon icon="{{ $icon }}"></iconify-icon>
                                        </div>
                                        <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                            <span x-show="currentLang === 'id'" x-cloak>{{ $nameId }}</span>
                                            <span x-show="currentLang === 'en'" x-cloak>{{ $nameEn }}</span>
                                        </h3>
                                        <p class="text-[13px] text-white/60 font-light mb-6 min-h-[40px]">
                                            <span x-show="currentLang === 'id'" x-cloak>{{ $descId }}</span>
                                            <span x-show="currentLang === 'en'" x-cloak>{{ $descEn }}</span>
                                        </p>
                                        <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                            <div>
                                                <span class="text-xs text-white/50 block mb-0.5">
                                                    <span x-show="currentLang === 'id'" x-cloak>Tarif Resmi</span>
                                                    <span x-show="currentLang === 'en'" x-cloak>Official Rate</span>
                                                </span>
                                                <span class="font-serif text-3xl font-bold {{ $isPopular ? 'text-gold-400' : 'text-white' }}">
                                                    Rp {{ number_format((float)$service->price, 0, ',', '.') }}
                                                </span>
                                            </div>
                                            <span class="inline-flex items-center gap-1.5 text-[11px] font-medium {{ $isPopular ? 'text-gold-400 bg-gold-500/10 border-gold-500/30' : 'text-white/70 bg-white/5 border-white/10' }} border px-3 py-1 rounded-full">
                                                <iconify-icon icon="solar:clock-circle-bold" class="text-xs"></iconify-icon>
                                                <span x-show="currentLang === 'id'" x-cloak>{{ $service->estimated_duration_minutes ?? 30 }} Menit</span>
                                                <span x-show="currentLang === 'en'" x-cloak>{{ $service->estimated_duration_minutes ?? 30 }} Mins</span>
                                            </span>
                                        </div>
                                        <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                            @foreach($features as $feat)
                                                <li class="flex items-start gap-2.5">
                                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                                    <span>
                                                        <span x-show="currentLang === 'id'" x-cloak>{{ $feat['id'] }}</span>
                                                        <span x-show="currentLang === 'en'" x-cloak>{{ $feat['en'] }}</span>
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon" target="_blank" rel="noopener noreferrer" class="w-full py-3.5 {{ $isPopular ? 'bg-gold-500 text-dark font-semibold hover:bg-white shadow-md' : 'border border-white/20 text-white font-medium hover:bg-gold-500 hover:text-dark hover:border-gold-500' }} text-center text-sm transition-all rounded-xl">
                                        <span x-show="currentLang === 'id'" x-cloak>Pesan Sekarang di Aplikasi</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Book in Mobile App</span>
                                    </a>
                                </div>
                            @endforeach
                        </div>

                        @if($otherServices->isNotEmpty())
                            <!-- BARIS 2: LAYANAN SHAVING & STYLING (CUKUR KUMIS/JENGGOT & PENATAAN RAMBUT) -->
                            <div class="grid grid-cols-1 md:grid-cols-2 max-w-[940px] mx-auto gap-6 lg:gap-8">
                                @foreach($otherServices as $service)
                                    @php
                                        $sNameLower = strtolower($service->name);
                                        $isPopular = false;

                                        if (str_contains($sNameLower, 'jenggot') || str_contains($sNameLower, 'kumis') || str_contains(strtolower($service->category ?? ''), 'shav')) {
                                            $nameId = 'Cukur Jenggot & Kumis';
                                            $nameEn = 'Beard & Mustache Grooming';
                                            $icon = 'solar:eye-bold';
                                            $catLabelId = 'Cukur Kumis & Jenggot';
                                            $catLabelEn = 'Beard & Mustache';
                                            $descId = 'Perapian dan pembentukan garis kontur jenggot serta kumis presisi dengan pisau cukur steril.';
                                            $descEn = 'Precision beard and mustache trim and contour shaping with sterile single-use blades.';
                                            $features = [
                                                ['id' => 'Pembentukan kontur & garis tepi kumis/jenggot rapi', 'en' => 'Precision mustache and beard contour lines'],
                                                ['id' => 'Pisau silet baru & steril sekali pakai (100% higienis)', 'en' => 'Brand new single-use sterile razor blades'],
                                                ['id' => 'Penyegaran kulit dengan handuk hangat & aftershave', 'en' => 'Warm towel compress and refreshing aftershave'],
                                            ];
                                        } else {
                                            $nameId = 'Penataan Rambut + Pomade';
                                            $nameEn = 'Hair Styling + Pomade';
                                            $icon = 'solar:magic-stick-bold';
                                            $catLabelId = 'Penataan Rambut';
                                            $catLabelEn = 'Hair Styling';
                                            $descId = 'Penataan rambut pria profesional menggunakan pomade/wax pilihan untuk hasil rapi dan tahan lama.';
                                            $descEn = 'Professional hair styling using quality pomade or wax for a sharp and long-lasting look.';
                                            $features = [
                                                ['id' => 'Aplikasi pomade / wax berkualitas premium', 'en' => 'Application of premium pomade or styling wax'],
                                                ['id' => 'Penataan model rambut (Classic, Pompadour, Slick, dll)', 'en' => 'Custom hair styling (Classic, Pompadour, Slick, etc.)'],
                                                ['id' => 'Finishing rapi, harum, dan tahan lama', 'en' => 'Neat, fragrant, and all-day lasting finish'],
                                            ];
                                        }
                                    @endphp
                                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] hover:border-gold-500/60 shadow-[0_12px_36px_rgba(0,0,0,0.6)] p-8 transition-all duration-300 hover:-translate-y-1 group">
                                        <div class="absolute top-0 right-0 bg-white/5 text-gold-400 border-l border-b border-white/10 text-[10px] font-semibold px-4 py-1.5 rounded-bl-xl tracking-wider uppercase">
                                            <span x-show="currentLang === 'id'" x-cloak>{{ $catLabelId }}</span>
                                            <span x-show="currentLang === 'en'" x-cloak>{{ $catLabelEn }}</span>
                                        </div>
                                        <div>
                                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 ring-1 ring-white/10 flex items-center justify-center text-2xl mb-5">
                                                <iconify-icon icon="{{ $icon }}"></iconify-icon>
                                            </div>
                                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                                <span x-show="currentLang === 'id'" x-cloak>{{ $nameId }}</span>
                                                <span x-show="currentLang === 'en'" x-cloak>{{ $nameEn }}</span>
                                            </h3>
                                            <p class="text-[13px] text-white/60 font-light mb-6 min-h-[40px]">
                                                <span x-show="currentLang === 'id'" x-cloak>{{ $descId }}</span>
                                                <span x-show="currentLang === 'en'" x-cloak>{{ $descEn }}</span>
                                            </p>
                                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                                <div>
                                                    <span class="text-xs text-white/50 block mb-0.5">
                                                        <span x-show="currentLang === 'id'" x-cloak>Tarif Resmi</span>
                                                        <span x-show="currentLang === 'en'" x-cloak>Official Rate</span>
                                                    </span>
                                                    <span class="font-serif text-3xl font-bold text-white">
                                                        Rp {{ number_format((float)$service->price, 0, ',', '.') }}
                                                    </span>
                                                </div>
                                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-white/70 bg-white/5 border-white/10 border px-3 py-1 rounded-full">
                                                    <iconify-icon icon="solar:clock-circle-bold" class="text-xs"></iconify-icon>
                                                    <span x-show="currentLang === 'id'" x-cloak>{{ $service->estimated_duration_minutes ?? 30 }} Menit</span>
                                                    <span x-show="currentLang === 'en'" x-cloak>{{ $service->estimated_duration_minutes ?? 30 }} Mins</span>
                                                </span>
                                            </div>
                                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                                @foreach($features as $feat)
                                                    <li class="flex items-start gap-2.5">
                                                        <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                                        <span>
                                                            <span x-show="currentLang === 'id'" x-cloak>{{ $feat['id'] }}</span>
                                                            <span x-show="currentLang === 'en'" x-cloak>{{ $feat['en'] }}</span>
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                        <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon" target="_blank" rel="noopener noreferrer" class="w-full py-3.5 border border-white/20 text-white font-medium hover:bg-gold-500 hover:text-dark hover:border-gold-500 text-center text-sm transition-all rounded-xl">
                                            <span x-show="currentLang === 'id'" x-cloak>Pesan Sekarang di Aplikasi</span>
                                            <span x-show="currentLang === 'en'" x-cloak>Book in Mobile App</span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>

                @if($hasProducts)
                    <!-- 2. REAL PRODUCTS GRID (ONLY REAL DATABASE DATA) -->
                    <div x-show="catalogTab === 'products'" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                        @foreach($products as $product)
                            @php
                                $pImg = $product->photo_url ? asset($product->photo_url) : 'https://images.unsplash.com/photo-1590439471364-192aa70c0b53?q=80&w=600&auto=format&fit=crop';
                                $inStock = ($product->stock ?? 0) > 0;
                            @endphp
                            <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-6 lg:p-7 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1.5 hover:shadow-[0_16px_40px_rgba(212,175,55,0.12)] group">
                                <div>
                                    <div class="relative w-full h-52 rounded-xl overflow-hidden mb-5 bg-[#0a0a0d] border border-white/10 group-hover:border-gold-500/30 transition-colors">
                                        <img src="{{ $pImg }}" alt="{{ $product->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 brightness-[0.95] contrast-[1.05]">
                                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-black/20 pointer-events-none"></div>
                                        
                                        <div class="absolute top-3 left-3">
                                            @if($inStock)
                                                <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold tracking-wider uppercase px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 backdrop-blur-md">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                                    Stok: {{ $product->stock }}
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[10px] font-semibold tracking-wider uppercase px-2.5 py-1 rounded-full bg-red-500/20 text-red-400 border border-red-500/30 backdrop-blur-md">
                                                    Habis
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <h3 class="font-serif text-xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                        {{ $product->name }}
                                    </h3>

                                    <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                        <div>
                                            <span class="text-[11px] text-white/45 block mb-0.5">Harga Resmi</span>
                                            <span class="font-serif text-2xl lg:text-3xl font-bold text-gold-400">
                                                Rp {{ number_format((float)$product->price, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon" target="_blank" rel="noopener noreferrer" class="w-full py-3 bg-white/10 hover:bg-gold-500 hover:text-dark text-white text-center text-sm font-semibold transition-all duration-300 rounded-xl shadow-md flex items-center justify-center gap-2">
                                    <iconify-icon icon="solar:bag-3-bold" class="text-base"></iconify-icon>
                                    <span>Pesan di Aplikasi CUKON</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- CUKON CLUB / VIP MEMBERSHIP SECTION (LUXURY EXECUTIVE DESIGN) -->
            <div class="relative mt-20 overflow-hidden rounded-3xl border border-gold-500/40 bg-gradient-to-br from-[#18140f] via-[#101013] to-[#0a0a0c] p-7 sm:p-10 lg:p-12 shadow-[0_24px_70px_rgba(0,0,0,0.55)]">
                <!-- Ambient luxury glow -->
                <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-gold-500/15 blur-[120px]"></div>
                <div class="pointer-events-none absolute -left-24 -bottom-24 h-72 w-72 rounded-full bg-gold-500/10 blur-[100px]"></div>

                <div class="relative grid grid-cols-1 lg:grid-cols-12 items-center gap-10 lg:gap-12">
                    
                    <!-- KIRI: KONTEN TEKS & BENEFIT -->
                    <div class="lg:col-span-7">
                        <div class="flex flex-wrap items-center gap-3 mb-5">
                            <span class="inline-flex items-center gap-2 rounded-full border border-gold-500/40 bg-gold-500/10 px-3.5 py-1.5 text-[11px] font-bold tracking-[0.16em] text-gold-400 backdrop-blur-md uppercase">
                                <span class="w-1.5 h-1.5 rounded-full bg-gold-400 animate-pulse"></span>
                                <span x-show="currentLang === 'id'" x-cloak>✦ SEGERA HADIR • PROGRAM EKSKLUSIF</span>
                                <span x-show="currentLang === 'en'" x-cloak>✦ COMING SOON • EXCLUSIVE PROGRAM</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-[11px] font-medium text-white/70">
                                <iconify-icon icon="solar:clock-circle-bold" class="text-gold-400 text-xs"></iconify-icon>
                                <span x-show="currentLang === 'id'" x-cloak>Tahap Finalisasi</span>
                                <span x-show="currentLang === 'en'" x-cloak>In Final Development</span>
                            </span>
                        </div>

                        <h3 class="font-serif text-3xl sm:text-4xl lg:text-5xl font-medium text-white leading-tight">
                            <span x-show="currentLang === 'id'" x-cloak>CUKON Prioritas</span>
                            <span x-show="currentLang === 'en'" x-cloak>CUKON Priority</span>
                        </h3>
                        
                        <p class="mt-3 text-[15px] sm:text-base leading-relaxed text-gold-400/90 font-light max-w-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Program loyalitas khusus bagi pelanggan setia. Nikmati Bebas Biaya Transport Rp 0 & Diskon 10% Semua Layanan.</span>
                            <span x-show="currentLang === 'en'" x-cloak>Exclusive loyalty program for valued clients. Enjoy Rp 0 Delivery Fee & 10% Discount on All Services.</span>
                        </p>

                        <!-- 3 Cards Benefit (Glassmorphism) -->
                        <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                            <div class="rounded-2xl border border-white/10 bg-white/[0.03] backdrop-blur-md p-4 transition-all duration-300 hover:border-gold-500/40 hover:bg-white/[0.05]">
                                <div class="w-9 h-9 rounded-xl bg-gold-500/15 text-gold-400 flex items-center justify-center text-lg mb-3">
                                    <iconify-icon icon="solar:scooter-bold"></iconify-icon>
                                </div>
                                <h4 class="font-semibold text-white text-[13px] mb-1">
                                    <span x-show="currentLang === 'id'" x-cloak>Bebas Ongkir Rp 0</span>
                                    <span x-show="currentLang === 'en'" x-cloak>Rp 0 Delivery Fee</span>
                                </h4>
                                <p class="text-[11.5px] text-white/60 leading-relaxed font-light">
                                    <span x-show="currentLang === 'id'" x-cloak>Gratis biaya transport barber tanpa syarat jarak minimum.</span>
                                    <span x-show="currentLang === 'en'" x-cloak>Free barber transport fee with no minimum distance.</span>
                                </p>
                            </div>

                            <div class="rounded-2xl border border-white/10 bg-white/[0.03] backdrop-blur-md p-4 transition-all duration-300 hover:border-gold-500/40 hover:bg-white/[0.05]">
                                <div class="w-9 h-9 rounded-xl bg-gold-500/15 text-gold-400 flex items-center justify-center text-lg mb-3">
                                    <iconify-icon icon="solar:tag-price-bold"></iconify-icon>
                                </div>
                                <h4 class="font-semibold text-white text-[13px] mb-1">
                                    <span x-show="currentLang === 'id'" x-cloak>Diskon 10% Otomatis</span>
                                    <span x-show="currentLang === 'en'" x-cloak>Auto 10% Discount</span>
                                </h4>
                                <p class="text-[11.5px] text-white/60 leading-relaxed font-light">
                                    <span x-show="currentLang === 'id'" x-cloak>Potongan harga langsung di seluruh layanan cukur &amp; grooming.</span>
                                    <span x-show="currentLang === 'en'" x-cloak>Instant discounts on all haircut &amp; grooming services.</span>
                                </p>
                            </div>

                            <div class="rounded-2xl border border-white/10 bg-white/[0.03] backdrop-blur-md p-4 transition-all duration-300 hover:border-gold-500/40 hover:bg-white/[0.05]">
                                <div class="w-9 h-9 rounded-xl bg-gold-500/15 text-gold-400 flex items-center justify-center text-lg mb-3">
                                    <iconify-icon icon="solar:crown-bold"></iconify-icon>
                                </div>
                                <h4 class="font-semibold text-white text-[13px] mb-1">
                                    <span x-show="currentLang === 'id'" x-cloak>Slot Prioritas Utama</span>
                                    <span x-show="currentLang === 'en'" x-cloak>Priority Booking Slot</span>
                                </h4>
                                <p class="text-[11.5px] text-white/60 leading-relaxed font-light">
                                    <span x-show="currentLang === 'id'" x-cloak>Alokasi barber tercepat saat jam sibuk dan akhir pekan.</span>
                                    <span x-show="currentLang === 'en'" x-cloak>Instant barber priority allocation during peak hours.</span>
                                </p>
                            </div>
                        </div>

                        <!-- Catatan Profesional Transparan & CTA -->
                        <div class="mt-7 flex flex-col sm:flex-row items-stretch sm:items-center gap-4 pt-6 border-t border-white/10">
                            <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2.5 rounded-xl bg-gold-500 px-6 py-3.5 text-center text-sm font-bold text-black transition-all hover:bg-white shadow-[0_10px_25px_rgba(200,166,90,0.25)] hover:shadow-[0_10px_30px_rgba(255,255,255,0.3)]">
                                <iconify-icon icon="solar:bell-bold" class="text-base"></iconify-icon>
                                <span x-show="currentLang === 'id'" x-cloak>Nantikan di Aplikasi CUKON</span>
                                <span x-show="currentLang === 'en'" x-cloak>Stay Tuned in CUKON App</span>
                            </a>
                            <p class="text-[12px] text-white/50 font-light flex items-center gap-1.5">
                                <iconify-icon icon="solar:shield-check-bold" class="text-gold-400 text-sm shrink-0"></iconify-icon>
                                <span x-show="currentLang === 'id'" x-cloak>Segera diluncurkan untuk seluruh pengguna terdaftar di aplikasi.</span>
                                <span x-show="currentLang === 'en'" x-cloak>Coming soon for all registered users on the mobile app.</span>
                            </p>
                        </div>
                    </div>

                    <!-- KANAN: PANEL RINGKASAN KEANGGOTAAN DIGITAL (FORMAL & PROFESIONAL) -->
                    <div class="lg:col-span-5 flex justify-center lg:justify-end">
                        <div class="relative w-full max-w-[420px] rounded-2xl border border-gold-500/35 bg-gradient-to-b from-[#17140f] via-[#111115] to-[#0b0b0e] p-6 sm:p-7 shadow-[0_24px_60px_rgba(0,0,0,0.8),0_0_35px_rgba(200,166,90,0.12)] overflow-hidden">
                            <!-- Ambient subtle glow -->
                            <div class="pointer-events-none absolute -right-14 -top-14 w-44 h-44 rounded-full bg-gold-500/10 blur-2xl"></div>

                            <!-- Panel Header -->
                            <div class="relative z-10 flex items-start justify-between gap-3 pb-5 border-b border-white/10">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-gold-500/15 border border-gold-500/30 text-gold-400 flex items-center justify-center shrink-0 text-xl">
                                        <iconify-icon icon="solar:shield-star-bold"></iconify-icon>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-white tracking-wide">
                                            <span x-show="currentLang === 'id'" x-cloak>Ringkasan Hak Istimewa</span>
                                            <span x-show="currentLang === 'en'" x-cloak>Priority Privileges Summary</span>
                                        </h4>
                                        <p class="text-[11px] text-white/55 mt-0.5">
                                            <span x-show="currentLang === 'id'" x-cloak>Terintegrasi otomatis di akun aplikasi</span>
                                            <span x-show="currentLang === 'en'" x-cloak>Automatically linked to your app account</span>
                                        </p>
                                    </div>
                                </div>
                                <span class="shrink-0 inline-flex items-center gap-1.5 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-2.5 py-1 text-[10px] font-semibold text-emerald-300">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                    <span x-show="currentLang === 'id'" x-cloak>Digital</span>
                                    <span x-show="currentLang === 'en'" x-cloak>In-App</span>
                                </span>
                            </div>

                            <!-- Structured Privilege Rows -->
                            <div class="relative z-10 py-4 space-y-3">
                                <div class="flex items-center justify-between gap-3 rounded-xl bg-white/[0.03] border border-white/5 px-3.5 py-2.5">
                                    <div class="flex items-center gap-2.5 text-xs text-white/75">
                                        <iconify-icon icon="solar:scooter-bold" class="text-gold-400 text-base shrink-0"></iconify-icon>
                                        <span x-show="currentLang === 'id'" x-cloak>Biaya Transport Barber</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Barber Transport Fee</span>
                                    </div>
                                    <span class="text-xs font-bold text-emerald-400 shrink-0">
                                        <span x-show="currentLang === 'id'" x-cloak>Rp 0 (Gratis)</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Rp 0 (Free)</span>
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-3 rounded-xl bg-white/[0.03] border border-white/5 px-3.5 py-2.5">
                                    <div class="flex items-center gap-2.5 text-xs text-white/75">
                                        <iconify-icon icon="solar:tag-price-bold" class="text-gold-400 text-base shrink-0"></iconify-icon>
                                        <span x-show="currentLang === 'id'" x-cloak>Potongan Harga Layanan</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Service Discount</span>
                                    </div>
                                    <span class="text-xs font-bold text-gold-400 shrink-0">
                                        <span x-show="currentLang === 'id'" x-cloak>10% Otomatis</span>
                                        <span x-show="currentLang === 'en'" x-cloak>10% Auto</span>
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-3 rounded-xl bg-white/[0.03] border border-white/5 px-3.5 py-2.5">
                                    <div class="flex items-center gap-2.5 text-xs text-white/75">
                                        <iconify-icon icon="solar:clock-circle-bold" class="text-gold-400 text-base shrink-0"></iconify-icon>
                                        <span x-show="currentLang === 'id'" x-cloak>Alokasi Penjadwalan</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Booking Allocation</span>
                                    </div>
                                    <span class="text-xs font-bold text-white shrink-0">
                                        <span x-show="currentLang === 'id'" x-cloak>Jalur Prioritas</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Priority Queue</span>
                                    </span>
                                </div>

                                <div class="flex items-center justify-between gap-3 rounded-xl bg-white/[0.03] border border-white/5 px-3.5 py-2.5">
                                    <div class="flex items-center gap-2.5 text-xs text-white/75">
                                        <iconify-icon icon="solar:smartphone-2-bold" class="text-gold-400 text-base shrink-0"></iconify-icon>
                                        <span x-show="currentLang === 'id'" x-cloak>Aktivasi Keanggotaan</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Membership Access</span>
                                    </div>
                                    <span class="text-xs font-semibold text-white/90 shrink-0">
                                        <span x-show="currentLang === 'id'" x-cloak>Langsung di Aplikasi</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Via CUKON App</span>
                                    </span>
                                </div>
                            </div>

                            <!-- Panel Footer -->
                            <div class="relative z-10 pt-4 border-t border-white/10 flex items-center justify-between gap-3 text-[11px] text-white/50">
                                <div class="flex items-center gap-2">
                                    <iconify-icon icon="solar:verified-check-bold" class="text-gold-400 text-sm shrink-0"></iconify-icon>
                                    <span x-show="currentLang === 'id'" x-cloak>Tanpa kartu fisik • Aktif otomatis saat memesan</span>
                                    <span x-show="currentLang === 'en'" x-cloak>No physical card • Auto-applied at checkout</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <!-- Service Area & Coverage Section (Upgraded Luxury On-Demand Hub) -->
    <section id="area-layanan" class="relative border-b border-border bg-[#0d0d10] py-24 sm:py-28 overflow-hidden">
        <!-- Ambient Background Glows -->
        <div class="pointer-events-none absolute -top-40 left-1/2 -translate-x-1/2 w-[700px] h-[350px] bg-gold-500/10 blur-[130px] rounded-full"></div>
        <div class="pointer-events-none absolute -bottom-40 right-10 w-96 h-96 bg-gold-500/5 blur-[120px] rounded-full"></div>

        <div class="relative mx-auto max-w-[1300px] px-6 lg:px-10">
            <!-- Header Section -->
            <div class="text-center max-w-3xl mx-auto">
                <div class="inline-flex items-center gap-2 rounded-full border border-gold-500/30 bg-gold-500/10 px-4 py-1.5 text-[11px] font-bold tracking-[0.18em] text-gold-400 uppercase backdrop-blur-md mb-4">
                    <iconify-icon icon="solar:map-point-wave-bold" class="text-sm"></iconify-icon>
                    <span x-show="currentLang === 'id'" x-cloak>Jangkauan Layanan On-Demand</span>
                    <span x-show="currentLang === 'en'" x-cloak>On-Demand Coverage &amp; Venues</span>
                </div>
                
                <h2 class="font-serif text-3xl font-medium leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
                    <span x-show="currentLang === 'id'" x-cloak>Barber Profesional Siap Tiba di Depan Pintu Anda</span>
                    <span x-show="currentLang === 'en'" x-cloak>Professional Barbers Ready at Your Doorstep</span>
                </h2>
                
                <p class="mt-4 text-[15px] sm:text-base leading-relaxed text-white/60 font-light">
                    <span x-show="currentLang === 'id'" x-cloak>Nikmati pengalaman pangkas rambut privat bintang lima tanpa perlu keluar rumah atau mengantre. Barber kami siap meluncur langsung ke berbagai lokasi pilihan Anda.</span>
                    <span x-show="currentLang === 'en'" x-cloak>Enjoy a private 5-star grooming experience without leaving your comfort. Our barbers dispatch directly to your preferred location.</span>
                </p>

                <!-- Live Radar Status Pill -->
                <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                    <div class="inline-flex items-center gap-2.5 rounded-full border border-emerald-500/40 bg-emerald-500/10 px-4 py-2 text-xs font-semibold text-emerald-300 shadow-[0_0_20px_rgba(52,211,153,0.15)]">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span x-show="currentLang === 'id'" x-cloak>Radar Barber Terdekat Aktif</span>
                        <span x-show="currentLang === 'en'" x-cloak>Nearby Barbers Available</span>
                    </div>

                    <div class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-xs font-light text-white/70">
                        <iconify-icon icon="solar:clock-circle-bold" class="text-gold-400 text-sm"></iconify-icon>
                        <span x-show="currentLang === 'id'" x-cloak>Estimasi Tiba: <strong>15 &ndash; 35 Menit</strong></span>
                        <span x-show="currentLang === 'en'" x-cloak>Estimated Arrival: <strong>15 &ndash; 35 Mins</strong></span>
                    </div>
                </div>
            </div>

            <!-- Wilayah Operasional (Coverage Hub Chips) -->
            <div class="mt-12 text-center">
                <span class="block text-[11px] font-semibold uppercase tracking-[0.2em] text-gold-500/80 mb-3.5">
                    <span x-show="currentLang === 'id'" x-cloak>Wilayah Operasional Aktif</span>
                    <span x-show="currentLang === 'en'" x-cloak>Active Operational Cities</span>
                </span>

                <div class="flex flex-wrap items-center justify-center gap-3">
                    <div class="inline-flex items-center gap-2 rounded-xl border border-gold-500/40 bg-gold-500/10 px-4 py-2.5 text-xs font-semibold text-gold-300">
                        <iconify-icon icon="solar:map-pin-bold" class="text-gold-400 text-base"></iconify-icon>
                        <span>Panjalu</span>
                        <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full bg-gold-500/20 text-gold-200">
                            <span x-show="currentLang === 'id'" x-cloak>Pusat Layanan</span>
                            <span x-show="currentLang === 'en'" x-cloak>Primary Hub</span>
                        </span>
                    </div>

                    <div class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-2.5 text-xs font-medium text-white/90">
                        <iconify-icon icon="solar:map-pin-bold" class="text-gold-400 text-base"></iconify-icon>
                        <span>Ciamis &amp; Sekitarnya</span>
                        <span class="text-[10px] uppercase font-light text-white/40">Jangkauan Luas</span>
                    </div>

                    <div class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-white/[0.03] px-4 py-2.5 text-xs font-medium text-white/90">
                        <iconify-icon icon="solar:map-pin-bold" class="text-gold-400 text-base"></iconify-icon>
                        <span>Tasikmalaya &amp; Sekitarnya</span>
                        <span class="text-[10px] uppercase font-light text-white/40">Area Sekitar</span>
                    </div>
                </div>
            </div>

            <!-- 4 Venue Cards Grid (Luxury Dark Cards) -->
            <div class="mt-14 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <!-- Venue 1: Rumah -->
                <div class="group relative rounded-2xl border border-white/10 bg-gradient-to-b from-[#141418] to-[#0c0c0f] p-6 transition-all duration-300 hover:-translate-y-1 hover:border-gold-500/50 hover:shadow-[0_15px_35px_rgba(200,166,90,0.12)]">
                    <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 text-gold-400 flex items-center justify-center text-2xl mb-5 group-hover:scale-110 group-hover:bg-gold-500 group-hover:text-black transition-all duration-300">
                        <iconify-icon icon="solar:home-smile-bold"></iconify-icon>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gold-400/90 mb-1.5 block">
                        <span x-show="currentLang === 'id'" x-cloak>Hunian Pribadi</span>
                        <span x-show="currentLang === 'en'" x-cloak>Private Residence</span>
                    </span>
                    <h3 class="font-serif text-lg font-medium text-white mb-2">
                        <span x-show="currentLang === 'id'" x-cloak>Rumah &amp; Kediaman</span>
                        <span x-show="currentLang === 'en'" x-cloak>Home &amp; Family</span>
                    </h3>
                    <p class="text-[13px] text-white/60 font-light leading-relaxed">
                        <span x-show="currentLang === 'id'" x-cloak>Pangkas santai di ruang keluarga tanpa repot antre, macet, atau keluar rumah.</span>
                        <span x-show="currentLang === 'en'" x-cloak>Relaxed haircuts in your living room without traffic or barbershop waiting lines.</span>
                    </p>
                </div>

                <!-- Venue 2: Kantor -->
                <div class="group relative rounded-2xl border border-white/10 bg-gradient-to-b from-[#141418] to-[#0c0c0f] p-6 transition-all duration-300 hover:-translate-y-1 hover:border-gold-500/50 hover:shadow-[0_15px_35px_rgba(200,166,90,0.12)]">
                    <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 text-gold-400 flex items-center justify-center text-2xl mb-5 group-hover:scale-110 group-hover:bg-gold-500 group-hover:text-black transition-all duration-300">
                        <iconify-icon icon="solar:buildings-bold"></iconify-icon>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gold-400/90 mb-1.5 block">
                        <span x-show="currentLang === 'id'" x-cloak>Ruang Kerja</span>
                        <span x-show="currentLang === 'en'" x-cloak>Workplace</span>
                    </span>
                    <h3 class="font-serif text-lg font-medium text-white mb-2">
                        <span x-show="currentLang === 'id'" x-cloak>Kantor &amp; Co-Working</span>
                        <span x-show="currentLang === 'en'" x-cloak>Office &amp; Co-Working</span>
                    </h3>
                    <p class="text-[13px] text-white/60 font-light leading-relaxed">
                        <span x-show="currentLang === 'id'" x-cloak>Tampil prima sebelum meeting penting atau presentasi tanpa meninggalkan meja kerja.</span>
                        <span x-show="currentLang === 'en'" x-cloak>Look sharp before important meetings or presentations without leaving your desk.</span>
                    </p>
                </div>

                <!-- Venue 3: Apartemen & Kost -->
                <div class="group relative rounded-2xl border border-white/10 bg-gradient-to-b from-[#141418] to-[#0c0c0f] p-6 transition-all duration-300 hover:-translate-y-1 hover:border-gold-500/50 hover:shadow-[0_15px_35px_rgba(200,166,90,0.12)]">
                    <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 text-gold-400 flex items-center justify-center text-2xl mb-5 group-hover:scale-110 group-hover:bg-gold-500 group-hover:text-black transition-all duration-300">
                        <iconify-icon icon="solar:city-bold"></iconify-icon>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gold-400/90 mb-1.5 block">
                        <span x-show="currentLang === 'id'" x-cloak>Praktis &amp; Privat</span>
                        <span x-show="currentLang === 'en'" x-cloak>Private Unit</span>
                    </span>
                    <h3 class="font-serif text-lg font-medium text-white mb-2">
                        <span x-show="currentLang === 'id'" x-cloak>Apartemen &amp; Kost</span>
                        <span x-show="currentLang === 'en'" x-cloak>Apartment &amp; Studio</span>
                    </h3>
                    <p class="text-[13px] text-white/60 font-light leading-relaxed">
                        <span x-show="currentLang === 'id'" x-cloak>Barber tiba langsung ke unit Anda dengan peralatan steril dan jaminan kebersihan total.</span>
                        <span x-show="currentLang === 'en'" x-cloak>Barber arrives directly at your unit with fully sterile tools and a clean-up guarantee.</span>
                    </p>
                </div>

                <!-- Venue 4: Hotel & Penginapan -->
                <div class="group relative rounded-2xl border border-white/10 bg-gradient-to-b from-[#141418] to-[#0c0c0f] p-6 transition-all duration-300 hover:-translate-y-1 hover:border-gold-500/50 hover:shadow-[0_15px_35px_rgba(200,166,90,0.12)]">
                    <div class="w-12 h-12 rounded-xl bg-gold-500/10 border border-gold-500/20 text-gold-400 flex items-center justify-center text-2xl mb-5 group-hover:scale-110 group-hover:bg-gold-500 group-hover:text-black transition-all duration-300">
                        <iconify-icon icon="solar:bed-bold"></iconify-icon>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gold-400/90 mb-1.5 block">
                        <span x-show="currentLang === 'id'" x-cloak>Staycation &amp; Wisata</span>
                        <span x-show="currentLang === 'en'" x-cloak>Travel &amp; Staycation</span>
                    </span>
                    <h3 class="font-serif text-lg font-medium text-white mb-2">
                        <span x-show="currentLang === 'id'" x-cloak>Hotel &amp; Penginapan</span>
                        <span x-show="currentLang === 'en'" x-cloak>Hotels &amp; Resorts</span>
                    </h3>
                    <p class="text-[13px] text-white/60 font-light leading-relaxed">
                        <span x-show="currentLang === 'id'" x-cloak>Layanan grooming personal saat sedang dinas luar kota atau staycation di kamar hotel.</span>
                        <span x-show="currentLang === 'en'" x-cloak>Personal grooming session right inside your hotel room during leisure or business trips.</span>
                    </p>
                </div>
            </div>

            <!-- Bottom Quality & Hygiene Assurance Strip -->
            <div class="mt-12 rounded-2xl border border-white/10 bg-white/[0.02] p-5 sm:p-6 backdrop-blur-md">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center sm:text-left">
                    <div class="flex items-center gap-3.5 justify-center sm:justify-start">
                        <div class="w-10 h-10 rounded-xl bg-gold-500/10 text-gold-400 flex items-center justify-center shrink-0">
                            <iconify-icon icon="solar:broom-bold" class="text-xl"></iconify-icon>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Pembersihan Tuntas</span>
                                <span x-show="currentLang === 'en'" x-cloak>Mess-Free Guarantee</span>
                            </h4>
                            <p class="text-xs text-white/50 font-light">
                                <span x-show="currentLang === 'id'" x-cloak>Sisa rambut dibersihkan hingga rapi</span>
                                <span x-show="currentLang === 'en'" x-cloak>Cleaned up spotlessly after grooming</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 justify-center sm:justify-start">
                        <div class="w-10 h-10 rounded-xl bg-gold-500/10 text-gold-400 flex items-center justify-center shrink-0">
                            <iconify-icon icon="solar:shield-check-bold" class="text-xl"></iconify-icon>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Peralatan Steril Medis</span>
                                <span x-show="currentLang === 'en'" x-cloak>Sanitized Equipment</span>
                            </h4>
                            <p class="text-xs text-white/50 font-light">
                                <span x-show="currentLang === 'id'" x-cloak>Silet baru sekali pakai &amp; disinfeksi</span>
                                <span x-show="currentLang === 'en'" x-cloak>Fresh blade for each client &amp; UV sterilized</span>
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3.5 justify-center sm:justify-start">
                        <div class="w-10 h-10 rounded-xl bg-gold-500/10 text-gold-400 flex items-center justify-center shrink-0">
                            <iconify-icon icon="solar:user-check-bold" class="text-xl"></iconify-icon>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Barber Terverifikasi</span>
                                <span x-show="currentLang === 'en'" x-cloak>Screened Professionals</span>
                            </h4>
                            <p class="text-xs text-white/50 font-light">
                                <span x-show="currentLang === 'id'" x-cloak>Tersertifikasi, sopan, dan beretika</span>
                                <span x-show="currentLang === 'en'" x-cloak>Skilled, polite, and background-checked</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>

    <!-- Keunggulan Section (Upgraded Executive Why Choose CUKON) -->
    <section id="keunggulan" class="relative py-24 sm:py-32 bg-[#0a0a0c] border-y border-border overflow-hidden">
        <!-- Ambient Background Glows -->
        <div class="pointer-events-none absolute -left-36 top-1/4 h-[500px] w-[500px] rounded-full bg-gold-500/10 blur-[140px]"></div>
        <div class="pointer-events-none absolute -right-36 bottom-1/4 h-[500px] w-[500px] rounded-full bg-gold-500/5 blur-[140px]"></div>

        <div class="relative max-w-[1350px] mx-auto px-6 lg:px-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-14 lg:gap-16 items-center">
                
                <!-- SISI KIRI: VISUAL BARBER & FLOATING BADGES (5 COLS) -->
                <div class="lg:col-span-5 relative">
                    <!-- Frame Accent Gold Glow -->
                    <div class="absolute -inset-2 rounded-3xl bg-gradient-to-tr from-gold-500/20 via-gold-500/5 to-transparent blur-xl"></div>
                    
                    <div class="relative rounded-3xl overflow-hidden border border-gold-500/30 bg-[#121216] shadow-[0_20px_50px_rgba(0,0,0,0.8)] group">
                        <img src="{{ $cms['about_image'] ?? 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=1200&auto=format&fit=crop' }}" 
                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=1200&auto=format&fit=crop';"
                             alt="Pengalaman CUKON" 
                             class="w-full h-[460px] sm:h-[540px] lg:h-[580px] object-cover transition-transform duration-700 ease-out group-hover:scale-105">
                        
                        <!-- Gradient Overlay -->
                        <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/20 to-transparent"></div>

                        <!-- Floating Badge 1 (Top Left): Rating & Trust (Real Database / Fallback) -->
                        <div class="absolute top-5 left-5 rounded-2xl border border-white/15 bg-black/60 backdrop-blur-md px-4 py-3 shadow-xl">
                            <div class="flex items-center gap-1 text-gold-400 text-xs mb-1">
                                @php
                                    $ratingVal = $averageRating ?? 4.9;
                                    $fullStars = floor($ratingVal);
                                    $hasHalf = ($ratingVal - $fullStars) >= 0.5;
                                @endphp
                                @for($i = 1; $i <= 5; $i++)
                                    @if($i <= $fullStars)
                                        <span>★</span>
                                    @elseif($i == $fullStars + 1 && $hasHalf)
                                        <span>★</span>
                                    @else
                                        <span class="text-white/20">★</span>
                                    @endif
                                @endfor
                                <span class="font-bold text-white text-[11px] ml-1">{{ number_format($ratingVal, 1) }}/5</span>
                            </div>
                            <p class="text-[11px] text-white/80 font-medium">
                                <span x-show="currentLang === 'id'" x-cloak>
                                    @if(!empty($totalReviewCount) && $totalReviewCount > 0)
                                        Kepuasan Pelanggan ({{ $totalReviewCount }} Ulasan)
                                    @else
                                        Kepuasan Pelanggan
                                    @endif
                                </span>
                                <span x-show="currentLang === 'en'" x-cloak>
                                    @if(!empty($totalReviewCount) && $totalReviewCount > 0)
                                        Client Satisfaction ({{ $totalReviewCount }} Reviews)
                                    @else
                                        Client Satisfaction
                                    @endif
                                </span>
                            </p>
                        </div>

                        <!-- Floating Badge 2 (Bottom): Verified Barber Assurance -->
                        <div class="absolute bottom-5 inset-x-5 rounded-2xl border border-gold-500/30 bg-[#0e0e12]/85 backdrop-blur-md p-4 shadow-2xl">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-gold-500/20 text-gold-400 flex items-center justify-center shrink-0 border border-gold-500/30">
                                    <iconify-icon icon="solar:shield-check-bold" class="text-xl"></iconify-icon>
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-white tracking-wide">
                                        <span x-show="currentLang === 'id'" x-cloak>100% Barber Terverifikasi</span>
                                        <span x-show="currentLang === 'en'" x-cloak>100% Certified Barbers</span>
                                    </h4>
                                    <p class="text-[11px] text-white/60 font-light mt-0.5">
                                        <span x-show="currentLang === 'id'" x-cloak>Tersaring ketat, terlatih, dan beretika tinggi.</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Thoroughly screened, skilled, and professional.</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SISI KANAN: KONTEN KEUNGGULAN UTAMA (7 COLS) -->
                <div class="lg:col-span-7">
                    <!-- Category Badge -->
                    <div class="inline-flex items-center gap-2 rounded-full border border-gold-500/30 bg-gold-500/10 px-4 py-1.5 text-[11px] font-bold tracking-[0.18em] text-gold-400 uppercase backdrop-blur-md mb-4">
                        <iconify-icon icon="solar:crown-star-bold" class="text-sm"></iconify-icon>
                        <span x-show="currentLang === 'id'" x-cloak>Keunggulan Utama CUKON</span>
                        <span x-show="currentLang === 'en'" x-cloak>Why Choose CUKON</span>
                    </div>

                    <!-- Main Heading -->
                    <h2 class="font-serif text-3xl sm:text-4xl lg:text-5xl font-medium tracking-tight text-white leading-[1.18] mb-5">
                        <span x-show="currentLang === 'id'" x-cloak>Standar Barbershop Eksekutif Langsung ke Tempat Anda</span>
                        <span x-show="currentLang === 'en'" x-cloak>Executive Barbershop Standard at Your Doorstep</span>
                    </h2>

                    <!-- Subtitle -->
                    <p class="text-[15px] sm:text-base text-white/65 font-light leading-relaxed mb-8 max-w-2xl">
                        <span x-show="currentLang === 'id'" x-cloak>Kami menggabungkan seni pangkas rambut klasik dengan teknologi on-demand modern, memberikan pengalaman grooming privat yang nyaman tanpa perlu mengorbankan waktu berharga Anda.</span>
                        <span x-show="currentLang === 'en'" x-cloak>We blend classic haircut craftsmanship with seamless on-demand technology, delivering an exclusive grooming experience without sacrificing your valuable time.</span>
                    </p>

                    <!-- 4 Pillars Grid (Luxury Glass Cards) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Pillar 1 -->
                        <div class="rounded-2xl border border-white/10 bg-white/[0.02] p-5 transition-all duration-300 hover:border-gold-500/40 hover:bg-white/[0.04]">
                            <div class="w-10 h-10 rounded-xl bg-gold-500/10 text-gold-400 flex items-center justify-center text-xl mb-3.5 border border-gold-500/20">
                                <iconify-icon icon="solar:clock-circle-bold"></iconify-icon>
                            </div>
                            <h3 class="text-sm font-semibold text-white mb-1.5">
                                <span x-show="currentLang === 'id'" x-cloak>Bebas Macet &amp; Tanpa Antre</span>
                                <span x-show="currentLang === 'en'" x-cloak>Zero Traffic &amp; Queuing</span>
                            </h3>
                            <p class="text-xs text-white/55 font-light leading-relaxed">
                                <span x-show="currentLang === 'id'" x-cloak>Waktu Anda sangat berharga. Tak perlu keluar rumah atau menunggu berjam-jam di barbershop.</span>
                                <span x-show="currentLang === 'en'" x-cloak>Your time is valuable. No need to commute or wait in crowded barbershop queues.</span>
                            </p>
                        </div>

                        <!-- Pillar 2 -->
                        <div class="rounded-2xl border border-white/10 bg-white/[0.02] p-5 transition-all duration-300 hover:border-gold-500/40 hover:bg-white/[0.04]">
                            <div class="w-10 h-10 rounded-xl bg-gold-500/10 text-gold-400 flex items-center justify-center text-xl mb-3.5 border border-gold-500/20">
                                <iconify-icon icon="solar:shield-check-bold"></iconify-icon>
                            </div>
                            <h3 class="text-sm font-semibold text-white mb-1.5">
                                <span x-show="currentLang === 'id'" x-cloak>100% Higienis &amp; Steril Medis</span>
                                <span x-show="currentLang === 'en'" x-cloak>100% Sanitized &amp; Sterile</span>
                            </h3>
                            <p class="text-xs text-white/55 font-light leading-relaxed">
                                <span x-show="currentLang === 'id'" x-cloak>Silet baru sekali pakai dibuka di depan Anda, serta clipper &amp; gunting selalu disterilkan.</span>
                                <span x-show="currentLang === 'en'" x-cloak>Fresh blade unpacked before your eyes, with clippers and shears strictly sterilized.</span>
                            </p>
                        </div>

                        <!-- Pillar 3 -->
                        <div class="rounded-2xl border border-white/10 bg-white/[0.02] p-5 transition-all duration-300 hover:border-gold-500/40 hover:bg-white/[0.04]">
                            <div class="w-10 h-10 rounded-xl bg-gold-500/10 text-gold-400 flex items-center justify-center text-xl mb-3.5 border border-gold-500/20">
                                <iconify-icon icon="solar:user-check-bold"></iconify-icon>
                            </div>
                            <h3 class="text-sm font-semibold text-white mb-1.5">
                                <span x-show="currentLang === 'id'" x-cloak>Konsultasi Bentuk Wajah</span>
                                <span x-show="currentLang === 'en'" x-cloak>Facial Structure Analysis</span>
                            </h3>
                            <p class="text-xs text-white/55 font-light leading-relaxed">
                                <span x-show="currentLang === 'id'" x-cloak>Barber memberikan rekomendasi gaya rambut yang serasi dengan proporsi dan karakter wajah Anda.</span>
                                <span x-show="currentLang === 'en'" x-cloak>Barbers analyze your facial features to suggest cuts that elevate your personal look.</span>
                            </p>
                        </div>

                        <!-- Pillar 4 -->
                        <div class="rounded-2xl border border-white/10 bg-white/[0.02] p-5 transition-all duration-300 hover:border-gold-500/40 hover:bg-white/[0.04]">
                            <div class="w-10 h-10 rounded-xl bg-gold-500/10 text-gold-400 flex items-center justify-center text-xl mb-3.5 border border-gold-500/20">
                                <iconify-icon icon="solar:wallet-money-bold"></iconify-icon>
                            </div>
                            <h3 class="text-sm font-semibold text-white mb-1.5">
                                <span x-show="currentLang === 'id'" x-cloak>Tarif Transparan &amp; Pasti</span>
                                <span x-show="currentLang === 'en'" x-cloak>Transparent Official Rates</span>
                            </h3>
                            <p class="text-xs text-white/55 font-light leading-relaxed">
                                <span x-show="currentLang === 'id'" x-cloak>Tanpa biaya siluman. Seluruh harga tertera resmi dan sinkron langsung dari sistem aplikasi.</span>
                                <span x-show="currentLang === 'en'" x-cloak>Zero hidden fees. All pricing is official, transparent, and synced directly from our app.</span>
                            </p>
                        </div>
                    </div>

                    <!-- Bottom Action Link -->
                    <div class="mt-8 pt-6 border-t border-white/10 flex flex-wrap items-center gap-4">
                        <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-xl bg-gold-500 px-6 py-3 text-xs font-bold text-black transition-all hover:bg-white shadow-[0_4px_20px_rgba(200,166,90,0.25)]">
                            <iconify-icon icon="solar:arrow-up-right-linear" class="text-sm"></iconify-icon>
                            <span x-show="currentLang === 'id'" x-cloak>Unduh Aplikasi CUKON</span>
                            <span x-show="currentLang === 'en'" x-cloak>Download CUKON App</span>
                        </a>
                        <span class="text-xs text-white/40 font-light">
                            <span x-show="currentLang === 'id'" x-cloak>Tersedia di Google Play</span>
                            <span x-show="currentLang === 'en'" x-cloak>Available on Google Play</span>
                        </span>
                    </div>

                </div>

            </div>
        </div>
    </section>

    <!-- Gallery Section -->
    <!-- Executive Testimonials Section -->
    <section id="testimoni" class="border-y border-border bg-panel py-24">
        <div class="mx-auto max-w-[1400px] px-6 lg:px-10">
            <div class="mb-14 text-center">
                <span class="mb-4 block text-[12px] font-medium uppercase tracking-[0.2em] text-gold-500">
                    <span x-show="currentLang === 'id'" x-cloak>PENGALAMAN PARA PELANGGAN</span><span x-show="currentLang === 'en'" x-cloak>CLIENT EXPERIENCES</span>
                </span>
                <h2 class="font-serif text-4xl font-medium tracking-tight text-white md:text-5xl">
                    <span x-show="currentLang === 'id'" x-cloak>Testimoni Pelanggan Eksekutif</span><span x-show="currentLang === 'en'" x-cloak>Executive Client Testimonials</span>
                </h2>
            </div>

            @if(!empty($realTestimonials) && $realTestimonials->count() > 0)
                <!-- Real Customer Reviews from Database -->
                <div class="grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8">
                    @foreach($realTestimonials as $review)
                        <article class="flex h-full flex-col rounded-2xl border border-border bg-dark p-7 transition-colors duration-300 hover:border-gold-500/50 sm:p-8">
                            <div class="mb-5 flex items-center gap-1.5 text-lg tracking-widest text-gold-500" aria-label="Rating {{ $review->rating }} dari 5">
                                @for($s = 1; $s <= 5; $s++)
                                    <span class="{{ $s <= $review->rating ? 'text-gold-500' : 'text-white/20' }}">★</span>
                                @endfor
                                <span class="text-xs text-white/60 ml-1 font-mono font-bold">{{ number_format($review->rating, 1) }}</span>
                            </div>
                            <blockquote class="flex-grow text-[14px] font-light leading-7 text-white/70">
                                “{{ $review->comment }}”
                            </blockquote>
                            <div class="mt-7 border-t border-border pt-5">
                                <p class="font-semibold text-white text-[15px]">{{ $review->customer_name }}</p>
                                <p class="mt-1 text-xs text-gold-400 font-medium">
                                    {{ $review->meta_line }}
                                </p>
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs text-white/50">
                                        <iconify-icon icon="solar:verified-check-bold" class="text-gold-500"></iconify-icon>
                                        <span x-show="currentLang === 'id'" x-cloak>Pelanggan Terverifikasi</span>
                                        <span x-show="currentLang === 'en'" x-cloak>Verified Customer</span>
                                    </span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <!-- Default Curated Testimonials (Format Layanan & Wilayah Sesuai Pola Transaksi Asli) -->
                <div class="grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8">
                    <article class="flex h-full flex-col rounded-2xl border border-border bg-dark p-7 transition-colors duration-300 hover:border-gold-500/50 sm:p-8">
                        <div class="mb-5 flex gap-1 text-xl tracking-widest text-gold-500" aria-label="Rating 5 dari 5">★ ★ ★ ★ ★</div>
                        <blockquote class="flex-grow text-[14px] font-light leading-7 text-white/70">“Potongan rambut sangat rapi dan barber datang tepat waktu. Saya tidak perlu lagi buang waktu di jalan atau antre di barbershop saat akhir pekan.”</blockquote>
                        <div class="mt-7 border-t border-border pt-5">
                            <p class="font-semibold text-white text-[15px]">Hendrawan S.</p>
                            <p class="mt-1 text-xs text-gold-400 font-medium">Cukur Reguler • Panjalu</p>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs text-white/50">
                                    <iconify-icon icon="solar:verified-check-bold" class="text-gold-500"></iconify-icon>
                                    <span x-show="currentLang === 'id'" x-cloak>Pelanggan Terverifikasi</span>
                                    <span x-show="currentLang === 'en'" x-cloak>Verified Customer</span>
                                </span>
                            </div>
                        </div>
                    </article>

                    <article class="flex h-full flex-col rounded-2xl border border-border bg-dark p-7 transition-colors duration-300 hover:border-gold-500/50 sm:p-8">
                        <div class="mb-5 flex gap-1 text-xl tracking-widest text-gold-500" aria-label="Rating 5 dari 5">★ ★ ★ ★ ★</div>
                        <blockquote class="flex-grow text-[14px] font-light leading-7 text-white/70">“Standar kebersihan peralatannya luar biasa, semua steril berstandar medis. Pengalaman potong rambut privat di rumah yang benar-benar sekelas salon bintang lima.”</blockquote>
                        <div class="mt-7 border-t border-border pt-5">
                            <p class="font-semibold text-white text-[15px]">dr. Arya Pratama</p>
                            <p class="mt-1 text-xs text-gold-400 font-medium">Cukur + Cuci Rambut • Ciamis</p>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs text-white/50">
                                    <iconify-icon icon="solar:verified-check-bold" class="text-gold-500"></iconify-icon>
                                    <span x-show="currentLang === 'id'" x-cloak>Pelanggan Terverifikasi</span>
                                    <span x-show="currentLang === 'en'" x-cloak>Verified Customer</span>
                                </span>
                            </div>
                        </div>
                    </article>

                    <article class="flex h-full flex-col rounded-2xl border border-border bg-dark p-7 transition-colors duration-300 hover:border-gold-500/50 sm:p-8">
                        <div class="mb-5 flex gap-1 text-xl tracking-widest text-gold-500" aria-label="Rating 5 dari 5">★ ★ ★ ★ ★</div>
                        <blockquote class="flex-grow text-[14px] font-light leading-7 text-white/70">“Pelayanan sangat memuaskan, barber datang tepat waktu dengan seragam rapi dan alat steril. Hasil potongan serta pomade-nya rapi, wangi, dan tahan seharian.”</blockquote>
                        <div class="mt-7 border-t border-border pt-5">
                            <p class="font-semibold text-white text-[15px]">Dimas Wicaksono</p>
                            <p class="mt-1 text-xs text-gold-400 font-medium">Penataan Rambut + Pomade • Tasikmalaya</p>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs text-white/50">
                                    <iconify-icon icon="solar:verified-check-bold" class="text-gold-500"></iconify-icon>
                                    <span x-show="currentLang === 'id'" x-cloak>Pelanggan Terverifikasi</span>
                                    <span x-show="currentLang === 'en'" x-cloak>Verified Customer</span>
                                </span>
                            </div>
                        </div>
                    </article>
                </div>
            @endif
        </div>
    </section>

    <!-- Upgraded Executive Gallery Section -->
    <section id="galeri" class="relative py-24 sm:py-32 bg-[#0c0c0f] border-b border-border overflow-hidden">
        <!-- Ambient Background Glow -->
        <div class="pointer-events-none absolute -right-32 top-1/3 h-96 w-96 rounded-full bg-gold-500/10 blur-[130px]"></div>

        <div class="relative max-w-[1400px] mx-auto px-6 lg:px-10">
            <!-- Header Section -->
            <div class="text-center max-w-3xl mx-auto mb-16">
                <div class="inline-flex items-center gap-2 rounded-full border border-gold-500/30 bg-gold-500/10 px-4 py-1.5 text-[11px] font-bold tracking-[0.18em] text-gold-400 uppercase backdrop-blur-md mb-4">
                    <iconify-icon icon="solar:camera-bold" class="text-sm"></iconify-icon>
                    <span x-show="currentLang === 'id'" x-cloak>Galeri Hasil Cukur Kami</span>
                    <span x-show="currentLang === 'en'" x-cloak>Our Haircut Showcase</span>
                </div>

                <h2 class="font-serif text-3xl font-medium tracking-tight text-white sm:text-4xl lg:text-5xl">
                    <span x-show="currentLang === 'id'" x-cloak>Inspirasi Model &amp; Hasil Cukur Rapi</span>
                    <span x-show="currentLang === 'en'" x-cloak>Haircut Styles &amp; Clean Results</span>
                </h2>

                <p class="mt-4 text-[15px] sm:text-base leading-relaxed text-white/60 font-light">
                    <span x-show="currentLang === 'id'" x-cloak>Lihat beberapa contoh hasil cukuran rapi dan keren dari barber profesional CUKON yang melayani langsung di rumah Anda.</span>
                    <span x-show="currentLang === 'en'" x-cloak>Explore clean and stylish haircuts crafted by professional CUKON barbers right at your home.</span>
                </p>
            </div>

            <!-- Gallery Cards Grid (4 Columns) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($galleryItems as $item)
                    <article class="group relative aspect-[4/5] overflow-hidden rounded-2xl border border-white/10 bg-[#141418] shadow-lg transition-all duration-500 hover:-translate-y-1.5 hover:border-gold-500/60 hover:shadow-[0_20px_45px_rgba(200,166,90,0.18)]">
                        <!-- Image with zoom on hover -->
                        <img src="{{ $item['image'] }}" 
                             onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1599351431202-1e0f0137899a?q=80&w=800&auto=format&fit=crop';"
                             alt="{{ $item['title'] }}" 
                             class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-110">

                        <!-- Gradients Overlay -->
                        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/90 via-black/30 to-black/20 transition-opacity duration-300"></div>

                        <!-- Top Tag Badge -->
                        <div class="absolute top-4 left-4 z-10">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-black/60 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-gold-300 backdrop-blur-md">
                                <span class="h-1.5 w-1.5 rounded-full bg-gold-400"></span>
                                {{ $item['tag'] ?? 'Portofolio' }}
                            </span>
                        </div>

                        <!-- Bottom Content -->
                        <div class="absolute bottom-0 inset-x-0 p-5 z-10 flex flex-col justify-end">
                            <h3 class="font-serif text-lg font-medium text-white group-hover:text-gold-200 transition-colors leading-snug">
                                {{ $item['title'] }}
                            </h3>
                            <div class="mt-1.5 flex items-center gap-2 text-xs text-white/50 font-light">
                                <span class="text-gold-400 text-[11px]">✦</span>
                                <span x-show="currentLang === 'id'" x-cloak>Cukur Rapi &amp; Sesuai Wajah</span>
                                <span x-show="currentLang === 'en'" x-cloak>Clean &amp; Tailored Cut</span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Upgraded Executive FAQ Section (Sesuai Sistem CUKON) -->
    <section id="faq" class="relative py-24 sm:py-32 bg-[#0c0c0f] border-b border-border overflow-hidden">
        <!-- Ambient Background Glow -->
        <div class="pointer-events-none absolute -left-28 top-1/2 -translate-y-1/2 h-96 w-96 rounded-full bg-gold-500/10 blur-[130px]"></div>

        <div class="relative max-w-4xl mx-auto px-6 lg:px-10">
            <!-- Header Section -->
            <div class="text-center max-w-3xl mx-auto mb-16">
                <div class="inline-flex items-center gap-2 rounded-full border border-gold-500/30 bg-gold-500/10 px-4 py-1.5 text-[11px] font-bold tracking-[0.18em] text-gold-400 uppercase backdrop-blur-md mb-4">
                    <iconify-icon icon="solar:question-circle-bold" class="text-sm"></iconify-icon>
                    <span x-show="currentLang === 'id'" x-cloak>Pertanyaan yang Sering Diajukan</span>
                    <span x-show="currentLang === 'en'" x-cloak>Frequently Asked Questions</span>
                </div>

                <h2 class="font-serif text-3xl font-medium tracking-tight text-white sm:text-4xl lg:text-5xl">
                    <span x-show="currentLang === 'id'" x-cloak>Informasi &amp; Panduan Layanan CUKON</span>
                    <span x-show="currentLang === 'en'" x-cloak>CUKON Service Guide &amp; Answers</span>
                </h2>

                <p class="mt-4 text-[15px] sm:text-base leading-relaxed text-white/60 font-light">
                    <span x-show="currentLang === 'id'" x-cloak>Segala hal yang perlu Anda ketahui tentang pemesanan barber panggilan, kebersihan peralatan, dan kenyamanan pangkas rambut langsung di tempat Anda.</span>
                    <span x-show="currentLang === 'en'" x-cloak>Everything you need to know about booking our mobile barbers, hygienic equipment standards, and on-demand grooming.</span>
                </p>
            </div>

            @php
                $systemFaqs = [
                    [
                        'id' => '01',
                        'q_id' => 'Bagaimana cara memesan barber CUKON ke rumah atau kantor?',
                        'a_id' => 'Sangat praktis! Cukup unduh aplikasi CUKON di ponsel Android Anda, pilih paket pangkas atau grooming yang diinginkan, lalu tentukan titik alamat lokasi Anda. Sistem aplikasi CUKON akan langsung mencocokkan mitra barber resmi dan terverifikasi terdekat yang siap meluncur ke lokasi Anda.',
                        'q_en' => 'How do I book a CUKON barber to my home or office?',
                        'a_en' => 'It is effortless! Simply download the CUKON app on your Android smartphone, choose your desired grooming package, and pin your location. Our app automatically pairs you with the closest verified certified barber ready to arrive at your door.'
                    ],
                    [
                        'id' => '02',
                        'q_id' => 'Apakah kebersihan alat dan silet terjamin higienis?',
                        'a_id' => '100% higienis dan terstandarisasi. Silet cukur yang digunakan selalu baru dan dibuka dari segel kemasannya langsung di depan Anda (hanya sekali pakai). Seluruh mesin clipper, gunting presisi, dan sisir selalu disterilkan secara menyeluruh sebelum dan sesudah melayani setiap pelanggan.',
                        'q_en' => 'Are the barber tools and razor blades strictly hygienic?',
                        'a_en' => '100% hygienic and standardized. Single-use razor blades are always unsealed in front of your eyes. All clippers, shears, and combs undergo thorough sterilization before and after each service.'
                    ],
                    [
                        'id' => '03',
                        'q_id' => 'Apakah saya perlu menyiapkan tempat atau membersihkan sisa rambut?',
                        'a_id' => 'Anda tidak perlu repot sama sekali. Mitra barber CUKON membawa perlengkapan lengkap dari rumah, termasuk alas lantai anti-kotor (grooming mat), kain penutup pelanggan (cape), dan handuk higienis. Setelah treatment selesai, barber akan membersihkan kembali area kerja hingga bersih dan rapi seperti semula.',
                        'q_en' => 'Do I need to prepare a dedicated area or clean up haircut debris?',
                        'a_en' => 'Not at all. Every CUKON barber brings a full kit including a floor protective grooming mat, cape, and clean towels. Once finished, the barber sweeps and tidies up the entire area back to pristine condition.'
                    ],
                    [
                        'id' => '04',
                        'q_id' => 'Wilayah mana saja yang saat ini sudah dilayani oleh CUKON?',
                        'a_id' => 'Saat ini CUKON aktif melayani pemesanan di wilayah Panjalu (sebagai pusat operasional utama), area Kabupaten Ciamis dan sekitarnya, serta Kota/Kabupaten Tasikmalaya dan sekitarnya. Kami terus memperluas jaringan mitra barber kami ke area-area lainnya.',
                        'q_en' => 'Which cities and areas are currently covered by CUKON?',
                        'a_en' => 'CUKON is actively available in Panjalu (our primary operations hub), Ciamis regency & surroundings, and Tasikmalaya city/regency. We are continuously expanding our barber network across more regions.'
                    ],
                    [
                        'id' => '05',
                        'q_id' => 'Bagaimana metode pembayaran di CUKON?',
                        'a_id' => 'Untuk saat ini, metode pembayaran dilakukan secara Tunai (Cash) langsung kepada mitra barber setelah seluruh layanan pangkas selesai. Tarif yang dibayarkan sesuai dengan nominal resmi yang tertera di aplikasi tanpa ada biaya tambahan atau biaya tersembunyi.',
                        'q_en' => 'What payment method is available in CUKON?',
                        'a_en' => 'Currently, payment is made in Cash directly to the barber partner once your haircut service is fully completed. The amount paid strictly matches the official price shown on the app with zero hidden fees.'
                    ],
                ];
            @endphp

            <!-- Interactive Accordion Cards -->
            <div class="space-y-4">
                @foreach($systemFaqs as $faq)
                    <div x-data="{ expanded: false }" 
                         class="overflow-hidden rounded-2xl border transition-all duration-300"
                         :class="expanded ? 'border-gold-500/60 bg-[#16161c] shadow-[0_12px_35px_rgba(200,166,90,0.12)]' : 'border-white/10 bg-[#121216]/85 hover:border-gold-500/40 hover:bg-[#141419]'">
                        
                        <button type="button" 
                                @click="expanded = !expanded" 
                                :aria-expanded="expanded.toString()" 
                                class="flex w-full items-center justify-between p-5 sm:p-6 text-left focus:outline-none gap-4">
                            
                            <div class="flex items-center gap-3.5 sm:gap-4 flex-1">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-bold transition-colors"
                                      :class="expanded ? 'bg-gold-500 text-black' : 'bg-white/5 border border-white/10 text-gold-400'">
                                    {{ $faq['id'] }}
                                </span>
                                <span class="text-[15px] sm:text-base font-medium text-white transition-colors"
                                      :class="expanded ? 'text-gold-200' : 'group-hover:text-white'">
                                    <span x-show="currentLang === 'id'" x-cloak>{{ $faq['q_id'] }}</span>
                                    <span x-show="currentLang === 'en'" x-cloak>{{ $faq['q_en'] }}</span>
                                </span>
                            </div>

                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border transition-all duration-300"
                                 :class="expanded ? 'border-gold-500/50 bg-gold-500/20 text-gold-400 rotate-180' : 'border-white/10 bg-white/5 text-white/50'">
                                <iconify-icon icon="solar:alt-arrow-down-linear" class="text-lg"></iconify-icon>
                            </div>
                        </button>

                        <div x-show="expanded" x-collapse x-cloak>
                            <div class="border-t border-white/5 px-6 pb-6 pt-4 text-[14px] sm:text-[14.5px] font-light leading-relaxed text-white/70">
                                <p x-show="currentLang === 'id'" x-cloak>{{ $faq['a_id'] }}</p>
                                <p x-show="currentLang === 'en'" x-cloak>{{ $faq['a_en'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- WhatsApp Help Callout Card -->
            <div class="mt-12 rounded-2xl border border-gold-500/30 bg-gradient-to-r from-gold-500/10 via-black/40 to-transparent p-6 sm:p-8 backdrop-blur-md">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-6">
                    <div class="flex items-center gap-4 text-center sm:text-left">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 border border-emerald-500/30 text-emerald-400 flex items-center justify-center shrink-0 text-2xl shadow-lg">
                            <iconify-icon icon="solar:chat-round-dots-bold"></iconify-icon>
                        </div>
                        <div>
                            <h4 class="text-base sm:text-lg font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Masih punya pertanyaan lain seputar layanan CUKON?</span>
                                <span x-show="currentLang === 'en'" x-cloak>Have more questions about CUKON service?</span>
                            </h4>
                            <p class="text-xs sm:text-sm text-white/60 font-light mt-1">
                                <span x-show="currentLang === 'id'" x-cloak>Tim Customer Service kami siap membantu menjawab dan memberikan konsultasi setiap hari.</span>
                                <span x-show="currentLang === 'en'" x-cloak>Our Customer Service team is ready to assist and answer your questions daily.</span>
                            </p>
                        </div>
                    </div>

                    <a href="https://wa.me/628976385872?text=Halo%20CS%20CUKON%2C%20saya%20ingin%20konsultasi%20mengenai%20layanan%20cukur%20ke%20rumah" 
                       target="_blank" 
                       rel="noopener noreferrer" 
                       class="shrink-0 inline-flex items-center gap-2.5 rounded-xl bg-emerald-500 px-5 py-3 text-xs sm:text-sm font-bold text-white shadow-lg transition-all hover:bg-emerald-600 hover:scale-[1.02]">
                        <iconify-icon icon="bxl:whatsapp" class="text-lg"></iconify-icon>
                        <span x-show="currentLang === 'id'" x-cloak>Tanya CS via WhatsApp</span>
                        <span x-show="currentLang === 'en'" x-cloak>Chat with CS on WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Upgraded Executive Footer (Modern App Standard) -->
    <footer class="relative bg-[#08080b] border-t border-white/10 pt-20 pb-12 overflow-hidden">
        <!-- Ambient Background Glow -->
        <div class="pointer-events-none absolute -right-32 bottom-0 h-96 w-96 rounded-full bg-gold-500/5 blur-[140px]"></div>

        <div class="relative max-w-[1400px] mx-auto px-6 lg:px-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10 lg:gap-12 mb-16">
                
                <!-- KOLOM 1: BRAND PROFILE & HIGHLIGHTS (4 COLS) -->
                <div class="md:col-span-12 lg:col-span-4 space-y-6">
                    <a href="javascript:void(0)" class="inline-block cursor-default select-none">
                        @if(!empty($cms['logo']))
                            <img src="{{ $cms['logo'] }}" alt="CUKON" class="h-14 sm:h-16 w-auto object-contain brightness-0 invert origin-left">
                        @else
                            <img src="/assets/logo_cukon.png" alt="CUKON" class="h-14 sm:h-16 w-auto object-contain brightness-0 invert origin-left">
                        @endif
                    </a>

                    <p class="text-[14px] text-white/60 font-light leading-[1.8] max-w-sm">
                        {{ $cms['footer_about'] ?? 'Platform Executive Barbershop on-demand pertama di Priangan Timur. Layanan pangkas rambut dan grooming eksklusif langsung hadir ke rumah, kantor, atau apartemen Anda.' }}
                    </p>

                    <!-- Trust Chips -->
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-gold-500/30 bg-gold-500/10 px-3 py-1 text-[11px] font-semibold text-gold-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold-400"></span>
                            Barber Terverifikasi
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-white/10 bg-white/5 px-3 py-1 text-[11px] font-medium text-white/70">
                            <iconify-icon icon="solar:shield-check-bold" class="text-xs text-gold-400"></iconify-icon>
                            100% Higienis &amp; Steril
                        </span>
                    </div>

                    <!-- Social Media Links -->
                    <div class="flex items-center gap-3 pt-2">
                        <a href="javascript:void(0)" 
                           class="w-10 h-10 rounded-xl bg-white/[0.04] border border-white/10 flex items-center justify-center text-white/40 hover:text-white/60 transition-colors cursor-default select-none" 
                           title="Facebook CUKON (Segera Hadir)">
                            <iconify-icon icon="bxl:facebook" class="text-lg"></iconify-icon>
                        </a>
                        <a href="javascript:void(0)" 
                           class="w-10 h-10 rounded-xl bg-white/[0.04] border border-white/10 flex items-center justify-center text-white/40 hover:text-white/60 transition-colors cursor-default select-none" 
                           title="Instagram CUKON (Segera Hadir)">
                            <iconify-icon icon="bxl:instagram" class="text-lg"></iconify-icon>
                        </a>
                        <a href="https://wa.me/628976385872" target="_blank" rel="noopener noreferrer" 
                           class="w-10 h-10 rounded-xl bg-white/[0.04] border border-white/10 flex items-center justify-center text-white/60 hover:text-emerald-400 hover:border-emerald-500/70 hover:bg-emerald-500/10 transition-all hover:-translate-y-0.5" 
                           title="WhatsApp Customer Service">
                            <iconify-icon icon="bxl:whatsapp" class="text-lg"></iconify-icon>
                        </a>
                    </div>
                </div>
                
                <!-- KOLOM 2: QUICK NAVIGATION (2 COLS) -->
                <div class="md:col-span-6 lg:col-span-2">
                    <h4 class="text-[12px] font-bold text-white uppercase tracking-[0.2em] mb-6 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37] inline-block shrink-0"></span>
                        <span x-show="currentLang === 'id'" x-cloak>Navigasi</span>
                        <span x-show="currentLang === 'en'" x-cloak>Navigation</span>
                    </h4>
                    <ul class="space-y-3.5 text-[14px] text-white/60 font-light">
                        <li>
                            <a href="#layanan" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Layanan Cukur</span>
                                <span x-show="currentLang === 'en'" x-cloak>Services</span>
                            </a>
                        </li>
                        <li>
                            <a href="#cara-kerja" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Cara Kerja</span>
                                <span x-show="currentLang === 'en'" x-cloak>How It Works</span>
                            </a>
                        </li>
                        <li>
                            <a href="#keunggulan" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Keunggulan</span>
                                <span x-show="currentLang === 'en'" x-cloak>Why Choose Us</span>
                            </a>
                        </li>
                        <li>
                            <a href="#galeri" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Galeri Hasil Cukur</span>
                                <span x-show="currentLang === 'en'" x-cloak>Haircut Showcase</span>
                            </a>
                        </li>
                        <li>
                            <a href="#faq" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Tanya Jawab (FAQ)</span>
                                <span x-show="currentLang === 'en'" x-cloak>FAQ</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ url('/privacy-policy') }}" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Kebijakan Privasi</span>
                                <span x-show="currentLang === 'en'" x-cloak>Privacy Policy</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ url('/delete-account') }}" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Hapus Akun</span>
                                <span x-show="currentLang === 'en'" x-cloak>Delete Account</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- KOLOM 3: KONTAK & JAM OPERASIONAL (3 COLS) -->
                <div class="md:col-span-6 lg:col-span-3">
                    <h4 class="text-[12px] font-bold text-white uppercase tracking-[0.2em] mb-6 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37] inline-block shrink-0"></span>
                        <span x-show="currentLang === 'id'" x-cloak>Kontak &amp; Operasional</span>
                        <span x-show="currentLang === 'en'" x-cloak>Contact &amp; Hours</span>
                    </h4>
                    <ul class="space-y-4 text-[13.5px] text-white/65 font-light">
                        <!-- Alamat -->
                        <li class="flex items-start gap-3">
                            <div class="w-7 h-7 rounded-lg bg-gold-500/10 text-gold-400 flex items-center justify-center shrink-0 border border-gold-500/20 mt-0.5">
                                <iconify-icon icon="solar:map-point-bold" class="text-sm"></iconify-icon>
                            </div>
                            <span class="leading-relaxed">{{ $cms['contact_address'] ?? 'DUSUN SIMPAR, RT.064/RW.028, Panjalu, Kec. Panjalu, Kabupaten Ciamis, Jawa Barat 46264' }}</span>
                        </li>

                        <!-- WhatsApp -->
                        <li class="flex items-center gap-3">
                            <div class="w-7 h-7 rounded-lg bg-gold-500/10 text-gold-400 flex items-center justify-center shrink-0 border border-gold-500/20">
                                <iconify-icon icon="solar:phone-calling-bold" class="text-sm"></iconify-icon>
                            </div>
                            <a href="https://wa.me/628976385872" target="_blank" rel="noopener noreferrer" class="hover:text-[#D4AF37] transition-colors font-medium">
                                +62 897–6385–872
                            </a>
                        </li>

                        <!-- Jam Operasional (Sesuai Konfirmasi: 08.00 - 22.00 WIB) -->
                        <li class="flex items-start gap-3 pt-1">
                            <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20 mt-0.5">
                                <iconify-icon icon="solar:clock-circle-bold" class="text-sm"></iconify-icon>
                            </div>
                            <div>
                                <p class="text-white font-medium text-[13px]">Buka Setiap Hari</p>
                                <p class="text-[#D4AF37] font-bold text-xs mt-0.5">08.00 – 22.00 WIB</p>
                            </div>
                        </li>
                    </ul>
                </div>

                <!-- KOLOM 4: DIDUKUNG OLEH (3 COLS) - CLEAN STYLE -->
                <div class="md:col-span-12 lg:col-span-3">
                    <h4 class="text-[12px] font-bold text-white uppercase tracking-[0.2em] mb-4 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37] inline-block shrink-0"></span>
                        <span x-show="currentLang === 'id'" x-cloak>DIDUKUNG OLEH</span>
                        <span x-show="currentLang === 'en'" x-cloak>SUPPORTED BY</span>
                    </h4>

                    <a href="javascript:void(0)" 
                       class="inline-block rounded-2xl bg-white px-5 py-3 shadow-md cursor-default select-none transition-all"
                       title="COGLINE - Line of Future">
                        <img src="/assets/logo-cogline.png" alt="COGLINE - Line of Future" class="h-7 sm:h-8 w-auto object-contain">
                    </a>
                </div>

            </div>
            
            <!-- Bottom Copyright & Discreet Admin Access -->
            <div class="border-t border-white/10 pt-8 flex items-center justify-between text-[12.5px] text-white/45 font-light">
                <div class="flex items-center gap-2">
                    <p>© 2026 Cukon. All Rights Reserved.</p>
                    <!-- Discreet Admin Portal Link (Akses Khusus Admin) -->
                    <a href="{{ route('admin.login') }}" class="text-white/10 hover:text-gold-400/70 transition-colors p-1" title="Portal Admin" aria-label="Portal Admin">
                        <iconify-icon icon="solar:lock-password-linear" class="text-xs"></iconify-icon>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <a href="https://wa.me/628976385872?text=Halo%20CS%20CUKON%2C%20saya%20ingin%20konsultasi%20mengenai%20pemesanan%20barber%20ke%20lokasi%20saya"
       target="_blank" rel="noopener noreferrer" aria-label="Bantuan CS CUKON"
       class="group fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-40 flex h-12 w-12 sm:h-14 sm:w-14 items-center justify-center rounded-full border border-emerald-300/40 bg-emerald-600 text-white shadow-[0_8px_30px_rgba(16,185,129,0.35)] transition-all duration-300 hover:scale-105 hover:bg-gold-500 hover:text-black">
        <span class="absolute inset-0 rounded-full bg-emerald-400/40 animate-ping"></span>
        <iconify-icon icon="bxl:whatsapp" class="relative z-10 text-2xl sm:text-3xl"></iconify-icon>
        <span class="pointer-events-none absolute bottom-full right-0 mb-3 w-max rounded-lg border border-border bg-panel px-3 py-2 text-xs font-medium text-white opacity-0 shadow-xl transition-opacity group-hover:opacity-100">
            <span x-show="currentLang === 'id'" x-cloak>Bantuan CS CUKON</span><span x-show="currentLang === 'en'" x-cloak>CUKON CS Support</span>
        </span>
    </a>
    <!-- Admin Shortcut (Ctrl + Alt + A) -->
    <script>
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey && e.altKey && (e.key === 'a' || e.key === 'A')) {
                window.location.href = "{{ route('admin.login') }}";
            }
        });
    </script>
</body>
</html>
