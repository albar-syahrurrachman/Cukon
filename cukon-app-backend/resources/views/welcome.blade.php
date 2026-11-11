<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $cms['meta_title'] ?? 'CUKON - Executive Barbershop on Demand' }}</title>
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
                        gold: { 500: '#C8A65A', 600: '#A68948' },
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
              this.activeSection = 'hero';
              sectionIds.forEach((id) => {
                  const section = document.getElementById(id);
                  if (section && section.getBoundingClientRect().top <= threshold) {
                      this.activeSection = id;
                  }
              });
          }
      }"
      x-init="updateActiveSection()"
      @scroll.window="scrolled = (window.pageYOffset > 50); updateActiveSection()">

    <!-- Pop Up Poster (NO Shadow, NO Borders, NO Dark Filters on the image) -->
    @if(isset($cms['popup_active']) && $cms['popup_active'] == '1')
    <div x-show="popupOpen" 
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-300" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-90"
         class="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 backdrop-blur-md p-4">
        
        <!-- Clean Container: Only rounded corners, zero shadow, zero border -->
        <div class="relative w-full max-w-xl rounded-3xl overflow-hidden shadow-none border-none bg-transparent" @click.away="popupOpen = false">
            
            <button @click="popupOpen = false" 
                    class="absolute top-4 right-4 z-10 bg-black/50 hover:bg-black/80 text-white rounded-full p-2.5 transition-all duration-300 hover:scale-110 hover:rotate-90 group shadow-none border-none backdrop-blur-sm">
                <iconify-icon icon="solar:close-circle-linear" class="text-2xl group-hover:text-red-500 transition-colors"></iconify-icon>
            </button>
            
            <a href="{{ $cms['popup_url'] ?? '#' }}" class="block overflow-hidden">
                <img src="{{ $cms['popup_image'] ?? 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5' }}" class="w-full h-auto object-cover hover:scale-[1.03] transition-transform duration-700 ease-out" alt="Promo">
            </a>
            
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
            <a href="#" class="flex items-center shrink-0 z-10 py-1">
                @if(!empty($cms['logo']))
                <img src="{{ $cms['logo'] }}" alt="CUKON" class="w-auto object-contain brightness-0 invert transition-all duration-300" :class="scrolled ? 'h-[65px] sm:h-[72px] scale-110 origin-left' : 'h-[90px] sm:h-[100px] scale-110 origin-left'">
                @else
                <img src="/assets/logo_cukon.png" alt="CUKON" class="w-auto object-contain brightness-0 invert transition-all duration-300" :class="scrolled ? 'h-[65px] sm:h-[72px] scale-110 origin-left' : 'h-[90px] sm:h-[100px] scale-110 origin-left'">
                @endif
            </a>
            
            <!-- Center: Links -->
            <div class="hidden lg:flex absolute left-1/2 -translate-x-1/2 items-center gap-10 font-medium transition-colors duration-300 z-10"
                 :class="scrolled ? 'text-[14px] text-white/70' : 'text-[15px] text-white/90'">
                <a href="#layanan" class="hover:text-gold-500 transition-colors" :class="activeSection === 'layanan' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'" x-cloak>Layanan</span><span x-show="currentLang === 'en'" x-cloak>Services</span></a>
                <a href="#cara-kerja" class="hover:text-gold-500 transition-colors" :class="activeSection === 'cara-kerja' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'" x-cloak>Cara Kerja</span><span x-show="currentLang === 'en'" x-cloak>How It Works</span></a>
                <a href="#keunggulan" class="hover:text-gold-500 transition-colors" :class="activeSection === 'keunggulan' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'" x-cloak>Keunggulan</span><span x-show="currentLang === 'en'" x-cloak>Why Us</span></a>
                <a href="#galeri" class="hover:text-gold-500 transition-colors" :class="activeSection === 'galeri' ? 'text-gold-500 font-semibold' : ''"><span x-show="currentLang === 'id'" x-cloak>Galeri</span><span x-show="currentLang === 'en'" x-cloak>Gallery</span></a>
                <a href="#faq" class="hover:text-gold-500 transition-colors" :class="activeSection === 'faq' ? 'text-gold-500 font-semibold' : ''">FAQ</a>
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
                <a href="{{ route('download.apk') }}" download="Cukon.apk" class="bg-white text-black font-bold flex items-center justify-center transition-all hover:bg-gray-200 shadow-sm hover:shadow-md"
                   :class="scrolled ? 'px-6 py-2.5 text-[14px] rounded-full' : 'px-7 py-3 text-[15px] rounded-2xl'">
                    <span x-show="currentLang === 'id'" x-cloak>Unduh Aplikasi</span><span x-show="currentLang === 'en'" x-cloak>Download App</span>
                </a>
            </div>

            <!-- Mobile Actions -->
            <div class="flex lg:hidden items-center gap-2 shrink-0">
                <a href="{{ route('download.apk') }}" download="Cukon.apk" class="bg-white text-black font-bold text-xs sm:text-sm px-3 sm:px-4 py-2.5 rounded-full whitespace-nowrap hover:bg-gray-200 transition-all">
                    <span x-show="currentLang === 'id'" x-cloak>Unduh Aplikasi</span><span x-show="currentLang === 'en'" x-cloak>Download App</span>
                </a>
                <button @click="mobileMenu = !mobileMenu" class="text-white p-2" aria-label="Buka menu">
                    <iconify-icon icon="solar:hamburger-menu-linear" class="text-3xl"></iconify-icon>
                </button>
            </div>
        </nav>

        <!-- Mobile Menu Panel -->
        <div x-show="mobileMenu"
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
                    <a href="{{ route('download.apk') }}" download="Cukon.apk" @click="mobileMenu = false" class="flex items-center justify-center rounded-2xl bg-white px-7 py-3 text-center text-[15px] font-semibold text-black transition-colors hover:bg-gold-500">
                        <span x-show="currentLang === 'id'" x-cloak>Unduh Aplikasi</span><span x-show="currentLang === 'en'" x-cloak>Download App</span>
                    </a>
                    <a href="https://wa.me/6281990608817?text=Halo%20CS%20CUKON%2C%20saya%20ingin%20konsultasi%20mengenai%20pemesanan%20barber%20ke%20lokasi%20saya" @click="mobileMenu = false" class="flex items-center justify-center gap-2 border border-gold-500/40 text-gold-500 text-[15px] font-semibold px-7 py-3 rounded-2xl text-center hover:bg-gold-500 hover:text-black transition-all">
                        <iconify-icon icon="solar:chat-round-dots-linear" class="text-xl"></iconify-icon>
                        Bantuan CS WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Menu Backdrop -->
    <div x-show="mobileMenu" @click="mobileMenu = false"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="lg:hidden fixed inset-0 z-40 bg-black/60 backdrop-blur-sm"></div>

    <!-- Hero Section (Very tight padding to touch the navbar) -->
    <section class="relative pt-[100px] lg:pt-[100px] pb-16 bg-dark overflow-hidden border-b border-border">
        <div class="max-w-[1400px] mx-auto px-6 lg:px-10 w-full relative z-10">
            <div class="flex flex-col lg:flex-row items-center gap-8 lg:gap-16 w-full">
                
                <!-- KIRI: Teks -->
                <div class="w-full lg:w-1/2 text-center lg:text-left order-2 lg:order-1 pt-0">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-panel border border-border text-[12px] font-bold text-white/70 mb-6 uppercase tracking-[0.15em] mx-auto lg:mx-0 mt-4 lg:mt-0">
                        <span class="w-1.5 h-1.5 rounded-full bg-gold-500 shadow-[0_0_8px_rgba(200,166,90,0.8)]"></span> EXECUTIVE BARBER
                    </div>
                    <h1 class="font-serif text-5xl sm:text-6xl lg:text-[72px] font-bold tracking-tight text-white leading-[1.05] mb-6">
                        <span x-show="currentLang === 'id'" x-cloak>Potong Rambut<br>Kelas Eksekutif,<br><span class="text-gold-500 italic">Di Manapun.</span></span>
                        <span x-show="currentLang === 'en'" x-cloak>Executive Class Haircuts,<br><span class="text-gold-500 italic">Anywhere.</span></span>
                    </h1>
                    <p class="text-[16px] lg:text-[18px] text-white/60 font-light max-w-[500px] leading-[1.7] mb-10 mx-auto lg:mx-0">
                        <span x-show="currentLang === 'id'" x-cloak>{{ $cms['hero_description'] ?? 'CUKON membawa pengalaman barbershop premium langsung ke rumah, kantor, atau apartemen Anda. Pesan barber profesional kami hanya dengan beberapa ketukan.' }}</span>
                        <span x-show="currentLang === 'en'" x-cloak>CUKON brings a premium barbershop experience to your home, office, or apartment. Book a professional barber in just a few taps.</span>
                    </p>
                    <div class="flex flex-col sm:flex-row items-center gap-4 justify-center lg:justify-start">
                        <a href="#layanan" class="w-full sm:w-auto px-8 py-[18px] bg-[#C8A65A] text-black text-[15px] font-bold rounded-2xl hover:bg-white transition-all flex items-center justify-center gap-2 shadow-lg shadow-gold-500/10 hover:-translate-y-0.5">
                            <span x-show="currentLang === 'id'" x-cloak>Pesan Sekarang</span><span x-show="currentLang === 'en'" x-cloak>Book Now</span>
                            <iconify-icon icon="solar:arrow-right-linear" class="text-xl"></iconify-icon>
                        </a>
                        <a href="#cara-kerja" class="w-full sm:w-auto px-8 py-[18px] bg-transparent border border-border text-white text-[15px] font-medium rounded-2xl hover:border-gold-500 hover:text-gold-500 transition-all flex items-center justify-center gap-2 group">
                            <iconify-icon icon="solar:play-circle-linear" class="text-xl text-gold-500 group-hover:scale-110 transition-transform"></iconify-icon>
                            <span x-show="currentLang === 'id'" x-cloak>Lihat Cara Kerja</span><span x-show="currentLang === 'en'" x-cloak>How It Works</span>
                        </a>
                    </div>
                </div>

                <!-- KANAN: Mockup aplikasi CUKON Asli (Clean Mockup tanpa background card) -->
                <div class="w-full lg:w-1/2 order-1 lg:order-2 flex justify-center lg:justify-end mt-0 py-4 lg:py-8">
                    <div class="relative isolate w-full max-w-[360px] sm:max-w-[400px] flex justify-center items-center">
                        <div class="mockup-ambient-glow"></div>
                        <div class="mockup-floor-shadow animate-shadow-pulse"></div>
                        <div class="relative z-10 w-full animate-float-mockup">
                            <img src="{{ asset('assets/cukon_mobile_mockup.jpg') }}" alt="Aplikasi CUKON Mobile" class="w-full h-auto object-contain transition-transform duration-500 hover:scale-[1.02]">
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
                            <img src="{{ $slide['image'] }}" class="absolute inset-0 h-full w-full object-cover opacity-75" alt="Banner CUKON {{ $idx + 1 }}">
                            <div class="absolute inset-0 bg-gradient-to-r from-black/85 via-black/45 to-transparent"></div>
                            <div class="absolute inset-x-0 bottom-0 z-10 p-7 sm:p-10 lg:p-16">
                                <span class="mb-3 block text-[10px] font-bold uppercase tracking-[0.25em] text-gold-500 sm:text-xs">CUKON Executive Grooming</span>
                                <p class="max-w-2xl font-serif text-2xl font-medium leading-tight text-white sm:text-4xl lg:text-5xl">{{ $slide['text'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="swiper-pagination"></div>
                <div class="swiper-button-next hidden md:flex" style="color: #C8A65A; background: rgba(17,17,17,0.9); border: 1px solid #2F2F2F; width: 48px; height: 48px; border-radius: 50%; backdrop-filter: blur(8px);"></div>
                <div class="swiper-button-prev hidden md:flex" style="color: #C8A65A; background: rgba(17,17,17,0.9); border: 1px solid #2F2F2F; width: 48px; height: 48px; border-radius: 50%; backdrop-filter: blur(8px);"></div>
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
      var swiper = new Swiper(".mySwiper", {
        loop: true, autoplay: { delay: 5000, disableOnInteraction: false },
        pagination: { el: ".swiper-pagination", clickable: true },
        navigation: { nextEl: ".swiper-button-next", prevEl: ".swiper-button-prev" },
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
        </div>
    </section>

    <!-- Services Section -->
    <!-- Services & Products Section -->
    <section id="layanan" class="py-24 bg-dark relative border-t border-border">
        <div class="max-w-[1400px] mx-auto px-6 lg:px-10">
            <div class="text-center mb-12">
                <span class="text-gold-500 text-[12px] font-medium tracking-[0.2em] uppercase mb-4 block">
                    <span x-show="currentLang === 'id'" x-cloak>Pilihan Layanan &amp; Produk</span>
                    <span x-show="currentLang === 'en'" x-cloak>Services &amp; Grooming Products</span>
                </span>
                <h2 class="font-serif text-4xl md:text-5xl font-medium tracking-tight text-white mb-4">
                    <span x-show="currentLang === 'id'" x-cloak>Tarif Resmi &amp; Pengalaman Terbaik</span>
                    <span x-show="currentLang === 'en'" x-cloak>Official Rates &amp; Best Grooming Selection</span>
                </h2>
                <p class="text-white/60 text-base max-w-2xl mx-auto font-light">
                    <span x-show="currentLang === 'id'" x-cloak>Transparan, higienis, dan terjangkau langsung ke lokasi Anda. Tarif resmi yang sama persis dengan katalog aplikasi CUKON Mobile.</span>
                    <span x-show="currentLang === 'en'" x-cloak>Transparent, hygienic, and affordable delivered directly to your doorstep. Exactly as listed in the CUKON Mobile app.</span>
                </p>
            </div>

            <!-- Interactive Category Tabs -->
            <div x-data="{ catalogTab: 'services' }">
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

                <!-- 1. SERVICES GRID -->
                <div x-show="catalogTab === 'services'" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                    
                    <!-- Service 1: Cukur Reguler (Paling Populer) -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border-2 border-gold-500 bg-[#161410] p-8 shadow-[0_12px_36px_rgba(212,175,55,0.14)] transition-all duration-300 hover:-translate-y-1 group">
                        <div class="absolute top-0 right-0 bg-gold-500 text-dark text-[10px] font-bold px-4 py-1.5 rounded-bl-xl tracking-wider uppercase shadow-sm">
                            Paling Populer
                        </div>
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-gold-500/20 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-gold-500/40">
                                <iconify-icon icon="solar:scissors-square-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Cukur Reguler (Cukur Biasa)
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Potong rambut pria presisi sesuai gaya favorit Anda (Fade, Undercut, Classic, Two-Block, dll).
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Tarif Resmi</span>
                                    <span class="font-serif text-3xl font-bold text-gold-400">Rp 15.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-gold-400 bg-gold-500/10 border border-gold-500/30 px-3 py-1 rounded-full">
                                    <iconify-icon icon="solar:clock-circle-bold" class="text-xs"></iconify-icon> 30 Menit
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Konsultasi gaya rambut &amp; bentuk wajah</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Potong rambut presisi (gunting &amp; clipper)</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Peralatan steril &amp; higienis berstandar medis</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 bg-gold-500 text-dark text-center text-sm font-semibold hover:bg-white transition-all rounded-xl shadow-md">
                            <span x-show="currentLang === 'id'" x-cloak>Pesan Sekarang di Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Book in Mobile App</span>
                        </a>
                    </div>

                    <!-- Service 2: Cukur + Cuci (Hair Wash) -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div class="absolute top-0 right-0 bg-emerald-500/20 text-emerald-400 border-l border-b border-emerald-500/30 text-[10px] font-bold px-4 py-1.5 rounded-bl-xl tracking-wider uppercase">
                            Paket Komplit
                        </div>
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:bath-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Cukur + Cuci (Hair Wash)
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Potong rambut lengkap dengan keramas rambut bersih, pijat relaksasi kepala, dan hair tonic menyegarkan.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Tarif Resmi</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 20.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-white/70 bg-white/5 border border-white/10 px-3 py-1 rounded-full">
                                    <iconify-icon icon="solar:clock-circle-linear" class="text-xs"></iconify-icon> 40 Menit
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Semua fasilitas Cukur Reguler</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Cuci rambut bersih &amp; pijat relaksasi kepala</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Pemberian hair tonic penyegar kulit kepala</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 border border-white/20 text-white text-center text-sm font-medium hover:bg-gold-500 hover:text-dark hover:border-gold-500 transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Pesan Sekarang di Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Book in Mobile App</span>
                        </a>
                    </div>

                    <!-- Service 3: Cukur Anak-Anak -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:user-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Cukur Anak-Anak
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Potong rambut ramah anak dengan pendekatan sabar, clipper senyap, dan suasana nyaman di rumah.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Tarif Resmi</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 12.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-white/70 bg-white/5 border border-white/10 px-3 py-1 rounded-full">
                                    <iconify-icon icon="solar:clock-circle-linear" class="text-xs"></iconify-icon> 25 Menit
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Barber sabar &amp; ramah khusus anak</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Gunting presisi &amp; clipper suara rendah</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Anak tenang di rumah tanpa rewel antre</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 border border-white/20 text-white text-center text-sm font-medium hover:bg-gold-500 hover:text-dark hover:border-gold-500 transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Pesan Sekarang di Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Book in Mobile App</span>
                        </a>
                    </div>

                    <!-- Service 4: Cukur Jenggot & Kumis -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:eye-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Cukur Jenggot &amp; Kumis
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Merapikan garis jenggot, kumis, dan jambang agar kontur wajah tampak tegas, bersih, dan maskulin.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Tarif Resmi</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 8.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-white/70 bg-white/5 border border-white/10 px-3 py-1 rounded-full">
                                    <iconify-icon icon="solar:clock-circle-linear" class="text-xs"></iconify-icon> 15 Menit
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Shaving foam lembut &amp; pisau steril sekali pakai</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Perapian presisi bentuk kumis &amp; jenggot</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>After-shave soothing lotion anti iritasi</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 border border-white/20 text-white text-center text-sm font-medium hover:bg-gold-500 hover:text-dark hover:border-gold-500 transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Pesan Sekarang di Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Book in Mobile App</span>
                        </a>
                    </div>

                    <!-- Service 5: Hair Styling + Pomade -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:magic-stick-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Hair Styling + Pomade
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Penataan gaya rambut rapi dan berkilau alami menggunakan pomade premium pilihan para master barber.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Tarif Resmi</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 5.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-white/70 bg-white/5 border border-white/10 px-3 py-1 rounded-full">
                                    <iconify-icon icon="solar:clock-circle-linear" class="text-xs"></iconify-icon> 10 Menit
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Penataan blow dry &amp; sisir presisi</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Pomade waterbased premium tahan seharian</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Siap tampil rapi untuk acara penting</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 border border-white/20 text-white text-center text-sm font-medium hover:bg-gold-500 hover:text-dark hover:border-gold-500 transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Pesan Sekarang di Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Book in Mobile App</span>
                        </a>
                    </div>

                    <!-- Service 6: Full Executive Treatment (All-in-One) -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div class="absolute top-0 right-0 bg-gold-500/15 text-gold-400 border-l border-b border-gold-500/30 text-[10px] font-bold px-4 py-1.5 rounded-bl-xl tracking-wider uppercase">
                            All-in-One
                        </div>
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:crown-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Cukon Full Grooming
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Paket lengkap: Cukur Reguler + Cuci Rambut + Shaving Jenggot/Kumis + Pomade Styling dalam satu sesi.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Tarif Hemat</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 45.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-white/70 bg-white/5 border border-white/10 px-3 py-1 rounded-full">
                                    <iconify-icon icon="solar:clock-circle-linear" class="text-xs"></iconify-icon> 60 Menit
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Potong rambut + Cuci + Pijat relaksasi</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Shaving kumis &amp; jenggot rapi maksimal</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Free penataan styling pomade berkelas</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 border border-white/20 text-white text-center text-sm font-medium hover:bg-gold-500 hover:text-dark hover:border-gold-500 transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Pesan Sekarang di Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Book in Mobile App</span>
                        </a>
                    </div>

                </div>

                <!-- 2. PRODUCTS GRID -->
                <div x-show="catalogTab === 'products'" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8">
                    
                    <!-- Product 1: Pomade Matte -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div class="absolute top-0 right-0 bg-gold-500/20 text-gold-400 border-l border-b border-gold-500/30 text-[10px] font-bold px-4 py-1.5 rounded-bl-xl tracking-wider uppercase">
                            Best Seller
                        </div>
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-gold-500/10 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-gold-500/30">
                                <iconify-icon icon="solar:bottle-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Pomade Matte Styling (100gr)
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Hasil akhir matte alami tanpa kilap berlebih. Daya tahan rekat kuat seharian dan sangat mudah dibilas air.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Harga Produk</span>
                                    <span class="font-serif text-3xl font-bold text-gold-400">Rp 45.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-full">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Stok Tersedia
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Hold Kuat: 4/5 | Shine Alami: 1/5</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Aroma maskulin segar yang mewah</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Bisa langsung diantar oleh Barber ke rumah</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 bg-white/10 text-white text-center text-sm font-semibold hover:bg-gold-500 hover:text-dark transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Beli Lewat Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Buy in Mobile App</span>
                        </a>
                    </div>

                    <!-- Product 2: Hair Tonic -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:drop-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Hair Tonic Refreshing (50ml)
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Nutrisi kulit kepala dengan sensasi dingin menthol. Mengurangi kerontokan dan menjaga rambut tetap subur.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Harga Produk</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 35.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-full">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Stok Tersedia
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Sensasi dingin menyegarkan kulit kepala</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Ekstrak Ginseng &amp; Pro-Vitamin B5</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Aroma herbal maskulin yang tahan lama</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 bg-white/10 text-white text-center text-sm font-semibold hover:bg-gold-500 hover:text-dark transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Beli Lewat Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Buy in Mobile App</span>
                        </a>
                    </div>

                    <!-- Product 3: Shampo Khusus Pria -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:shield-star-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Shampo Khusus Pria (200ml)
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Diformulasikan khusus untuk membersihkan residu pomade, minyak berlebih, dan ketombe tuntas seketika.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Harga Produk</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 55.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-full">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Stok Tersedia
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Deep cleansing formula bebas minyak</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Anti-ketombe &amp; meredakan gatal</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Wangi fresh citrus maskulin</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 bg-white/10 text-white text-center text-sm font-semibold hover:bg-gold-500 hover:text-dark transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Beli Lewat Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Buy in Mobile App</span>
                        </a>
                    </div>

                    <!-- Product 4: Minyak Rambut Wangi -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:sparkler-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Minyak Rambut Wangi (30ml)
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Minyak rambut aroma klasik barbershop yang melembutkan helai rambut dan memberi kilau sehat tanpa rasa lepek.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Harga Produk</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 30.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-full">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Stok Tersedia
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Melembapkan rambut kering &amp; kusam</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Aroma harum khas barbershop klasik</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Praktis dan mudah dibawa bepergian</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 bg-white/10 text-white text-center text-sm font-semibold hover:bg-gold-500 hover:text-dark transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Beli Lewat Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Buy in Mobile App</span>
                        </a>
                    </div>

                    <!-- Product 5: Sisir Kayu Premium -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:ruler-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Sisir Saku Kayu Premium
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Sisir kayu handmade anti-statis yang merapikan rambut dan kumis dengan mulus tanpa memicu kerontokan.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Harga Produk</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 25.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-full">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Stok Tersedia
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Bahan kayu cendana halus &amp; anti-statis</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Gigi sisir presisi nyaman di kulit kepala</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Kokoh, elegan, dan pas di kantong celana</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 bg-white/10 text-white text-center text-sm font-semibold hover:bg-gold-500 hover:text-dark transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Beli Lewat Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Buy in Mobile App</span>
                        </a>
                    </div>

                    <!-- Product 6: Pomade Classic Shine -->
                    <div class="relative flex flex-col justify-between overflow-hidden rounded-2xl border border-white/10 bg-[#121215] p-8 transition-all duration-300 hover:border-gold-500/60 hover:-translate-y-1 hover:shadow-[0_12px_36px_rgba(0,0,0,0.6)] group">
                        <div>
                            <div class="w-12 h-12 rounded-xl bg-white/5 text-gold-400 flex items-center justify-center text-2xl mb-5 ring-1 ring-white/10">
                                <iconify-icon icon="solar:stars-bold"></iconify-icon>
                            </div>
                            <h3 class="font-serif text-2xl font-semibold text-white mb-2 group-hover:text-gold-400 transition-colors">
                                Pomade Classic Shine (100gr)
                            </h3>
                            <p class="text-[13px] text-white/60 font-light mb-6">
                                Kilau klimis berkelas untuk gaya rambut formal dan rapi seharian. Formula waterbased mudah dibilas tanpa residu.
                            </p>
                            <div class="mb-6 flex items-baseline justify-between border-b border-white/10 pb-4">
                                <div>
                                    <span class="text-xs text-white/50 block mb-0.5">Harga Produk</span>
                                    <span class="font-serif text-3xl font-bold text-white">Rp 45.000</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-400 bg-emerald-500/10 border border-emerald-500/20 px-3 py-1 rounded-full">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Stok Tersedia
                                </span>
                            </div>
                            <ul class="text-[13px] text-white/75 font-light space-y-3 mb-8">
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Hold: 3.5/5 | High Classic Shine: 4/5</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>Aroma maskulin mewah yang segar</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-400 text-base mt-0.5 shrink-0"></iconify-icon>
                                    <span>100% Waterbased ramah kesehatan rambut</span>
                                </li>
                            </ul>
                        </div>
                        <a href="{{ route('download.apk') }}" class="w-full py-3.5 bg-white/10 text-white text-center text-sm font-semibold hover:bg-gold-500 hover:text-dark transition-all rounded-xl">
                            <span x-show="currentLang === 'id'" x-cloak>Beli Lewat Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Buy in Mobile App</span>
                        </a>
                    </div>

                </div>
            </div>

            <div class="relative mt-16 overflow-hidden rounded-3xl border border-gold-500/40 bg-gradient-to-br from-[#17140e] via-[#111111] to-black p-7 shadow-[0_20px_60px_rgba(0,0,0,0.35)] sm:p-10 lg:p-14">
                <div class="pointer-events-none absolute -right-20 -top-24 h-72 w-72 rounded-full bg-gold-500/10 blur-3xl"></div>
                <div class="relative grid grid-cols-1 items-center gap-10 lg:grid-cols-[1fr_auto] lg:gap-14">
                    <div>
                        <span class="inline-flex items-center gap-2 rounded-full border border-gold-500/30 bg-gold-500/10 px-4 py-2 text-[11px] font-semibold tracking-[0.14em] text-gold-500">
                            <span x-show="currentLang === 'id'" x-cloak>👑 KEANGGOTAAN EKSKLUSIF</span><span x-show="currentLang === 'en'" x-cloak>👑 EXCLUSIVE MEMBERSHIP</span>
                        </span>
                        <h3 class="mt-6 font-serif text-3xl font-medium text-white sm:text-4xl">
                            <span x-show="currentLang === 'id'" x-cloak>Gabung CUKON Prioritas!</span><span x-show="currentLang === 'en'" x-cloak>Join CUKON Priority!</span>
                        </h3>
                        <p class="mt-3 max-w-2xl text-lg leading-relaxed text-gold-500">
                            <span x-show="currentLang === 'id'" x-cloak>Nikmati Bebas Biaya Transport Rp 0 &amp; Diskon 10% Semua Layanan.</span>
                            <span x-show="currentLang === 'en'" x-cloak>Enjoy Rp 0 Transport Fee &amp; 10% Off All Services.</span>
                        </p>

                        <ul class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-3">
                            <li class="flex items-start gap-3">
                                <iconify-icon icon="solar:check-circle-bold" class="mt-0.5 shrink-0 text-xl text-gold-500"></iconify-icon>
                                <span class="text-sm leading-6 text-white/70"><strong class="block font-semibold text-white">Bebas Biaya Antar</strong>Gratis ongkos transport barber ke lokasi Anda tanpa syarat jarak minimum.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <iconify-icon icon="solar:check-circle-bold" class="mt-0.5 shrink-0 text-xl text-gold-500"></iconify-icon>
                                <span class="text-sm leading-6 text-white/70"><strong class="block font-semibold text-white">Diskon 10% Selamanya</strong>Potongan harga otomatis di setiap booking potong rambut dan grooming.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <iconify-icon icon="solar:check-circle-bold" class="mt-0.5 shrink-0 text-xl text-gold-500"></iconify-icon>
                                <span class="text-sm leading-6 text-white/70"><strong class="block font-semibold text-white">Slot Prioritas Utama</strong>Akses jadwal terdepan saat jam sibuk dan akhir pekan.</span>
                            </li>
                        </ul>
                    </div>
                    <a href="{{ route('download.apk') }}" download="Cukon.apk" class="inline-flex min-h-14 items-center justify-center gap-2 rounded-xl bg-gold-500 px-7 py-4 text-center text-sm font-bold text-black transition-colors hover:bg-white lg:max-w-[260px]">
                        <span x-show="currentLang === 'id'" x-cloak>Aktifkan Cukon Prioritas di Aplikasi</span><span x-show="currentLang === 'en'" x-cloak>Activate Cukon Priority in App</span>
                        <iconify-icon icon="solar:arrow-right-linear" class="shrink-0 text-xl"></iconify-icon>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Service Area Section -->
    <section id="area-layanan" class="border-b border-border bg-panel py-20">
        <div class="mx-auto max-w-[1100px] px-6 text-center lg:px-10">
            <span class="mb-4 block text-[12px] font-medium uppercase tracking-[0.2em] text-gold-500">
                <span x-show="currentLang === 'id'" x-cloak>JANGKAUAN ON-DEMAND</span><span x-show="currentLang === 'en'" x-cloak>ON-DEMAND COVERAGE</span>
            </span>
            <h2 class="font-serif text-3xl font-medium leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
                <span x-show="currentLang === 'id'" x-cloak>Barber Profesional Siap Tiba di Depan Pintu Anda</span><span x-show="currentLang === 'en'" x-cloak>Professional Barbers Ready at Your Doorstep</span>
            </h2>
            <p class="mx-auto mt-6 max-w-3xl text-[15px] font-light leading-7 text-white/60 sm:text-base">
                Melayani panggilan langsung ke Rumah, Kantor, Apartemen, dan Hotel di wilayah Panjalu, Ciamis, Tasikmalaya, dan sekitarnya.
            </p>
            <div class="mt-8 inline-flex items-center gap-2 rounded-full border border-emerald-500/30 bg-emerald-500/10 px-5 py-3 text-sm font-medium text-emerald-300">
                <span class="h-2 w-2 rounded-full bg-emerald-400 shadow-[0_0_10px_rgba(52,211,153,0.7)]"></span>
                Barber Terdekat Tersedia &amp; Siap Meluncur
            </div>
        </div>
    </section>

    <!-- Keunggulan Section -->
    <section id="keunggulan" class="py-24 bg-panel relative border-y border-border">
        <div class="max-w-[1400px] mx-auto px-6 lg:px-10">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 lg:gap-20 items-center">
                <div class="order-2 lg:order-1 relative group">
                    <div class="absolute inset-0 bg-gold-500/20 translate-x-4 translate-y-4 rounded-sm transition-transform duration-500 group-hover:translate-x-2 group-hover:translate-y-2"></div>
                    <img src="{{ $cms['about_image'] ?? 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5' }}" alt="Pengalaman CUKON" class="relative z-10 w-full aspect-[4/3] lg:aspect-auto lg:h-[520px] object-cover rounded-sm shadow-2xl border border-border group-hover:border-gold-500/50 transition-colors">
                </div>
                <div class="order-1 lg:order-2">
                    <h2 class="font-serif text-4xl md:text-5xl font-medium tracking-tight mb-6 text-white leading-[1.15]">
                        {{ $cms['about_title'] ?? 'Penampilan Terbaik Membuka Banyak Peluang.' }}
                    </h2>
                    <div class="w-16 h-[1px] bg-gold-500 mb-8"></div>
                    <p class="text-[15px] text-white/60 font-light mb-6 leading-[1.8] whitespace-pre-line">
                        {{ $cms['about_text'] ?? 'Di CUKON kami mengerti bahwa waktu Anda sangat berharga. Kami menghadirkan standar barbershop eksekutif ke tempat Anda, memadukan keahlian klasik dengan kenyamanan modern.' }}
                    </p>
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

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8">
                <article class="flex h-full flex-col rounded-2xl border border-border bg-dark p-7 transition-colors duration-300 hover:border-gold-500/50 sm:p-8">
                    <div class="mb-5 flex gap-1 text-xl tracking-widest text-gold-500" aria-label="Rating 5 dari 5">★ ★ ★ ★ ★</div>
                    <blockquote class="flex-grow text-[14px] font-light leading-7 text-white/70">“Potongan rambut sangat rapi dan barber datang tepat waktu. Saya tidak perlu lagi buang waktu di jalan atau antre di barbershop saat akhir pekan.”</blockquote>
                    <div class="mt-7 border-t border-border pt-5">
                        <p class="font-semibold text-white">Hendrawan S.</p>
                        <p class="mt-1 text-sm text-gold-500">Pengusaha / Entrepreneur</p>
                        <span class="mt-3 inline-flex items-center gap-1.5 text-xs text-white/50"><iconify-icon icon="solar:verified-check-bold" class="text-gold-500"></iconify-icon> Pelanggan Terverifikasi</span>
                    </div>
                </article>

                <article class="flex h-full flex-col rounded-2xl border border-border bg-dark p-7 transition-colors duration-300 hover:border-gold-500/50 sm:p-8">
                    <div class="mb-5 flex gap-1 text-xl tracking-widest text-gold-500" aria-label="Rating 5 dari 5">★ ★ ★ ★ ★</div>
                    <blockquote class="flex-grow text-[14px] font-light leading-7 text-white/70">“Standar kebersihan peralatannya luar biasa, semua steril berstandar medis. Pengalaman potong rambut privat di rumah yang benar-benar sekelas salon bintang lima.”</blockquote>
                    <div class="mt-7 border-t border-border pt-5">
                        <p class="font-semibold text-white">dr. Arya Pratama</p>
                        <p class="mt-1 text-sm text-gold-500">Dokter Spesialis</p>
                        <span class="mt-3 inline-flex items-center gap-1.5 text-xs text-white/50"><iconify-icon icon="solar:verified-check-bold" class="text-gold-500"></iconify-icon> Pelanggan Terverifikasi</span>
                    </div>
                </article>

                <article class="flex h-full flex-col rounded-2xl border border-border bg-dark p-7 transition-colors duration-300 hover:border-gold-500/50 sm:p-8">
                    <div class="mb-5 flex gap-1 text-xl tracking-widest text-gold-500" aria-label="Rating 5 dari 5">★ ★ ★ ★ ★</div>
                    <blockquote class="flex-grow text-[14px] font-light leading-7 text-white/70">“Fitur CUKON Prioritas sangat hemat, bebas biaya transport dan dapat diskon 10%. Barbernya ramah, sopan, dan paham betul gaya rambut yang pas dengan bentuk wajah.”</blockquote>
                    <div class="mt-7 border-t border-border pt-5">
                        <p class="font-semibold text-white">Dimas Wicaksono</p>
                        <p class="mt-1 text-sm text-gold-500">Tech Professional</p>
                        <span class="mt-3 inline-flex items-center gap-1.5 text-xs text-white/50"><iconify-icon icon="solar:verified-check-bold" class="text-gold-500"></iconify-icon> Pelanggan Terverifikasi</span>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section id="galeri" class="py-24 bg-dark border-b border-border">
        <div class="max-w-[1400px] mx-auto px-6 lg:px-10">
            <div class="text-center mb-16">
                <h2 class="font-serif text-3xl md:text-4xl font-medium tracking-tight text-white mb-6">Galeri Kami</h2>
                <div class="w-12 h-[1px] bg-gold-500 mx-auto"></div>
            </div>
            @php
                $galleryDefaults = [
                    1 => ['image' => 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?q=80&w=800&auto=format&fit=crop', 'alt' => 'Modern Classic Fade Haircut'],
                    2 => ['image' => 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?q=80&w=800&auto=format&fit=crop', 'alt' => 'Beard Grooming & Styling'],
                    3 => ['image' => 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?q=80&w=800&auto=format&fit=crop', 'alt' => 'Classic Hot Towel Shave'],
                    4 => ['image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=800&auto=format&fit=crop', 'alt' => 'Professional Barbershop Tools'],
                ];
            @endphp
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 lg:gap-6">
                @for($i=1; $i<=4; $i++)
                    <div class="overflow-hidden rounded-xl aspect-square bg-panel group border border-white/10 transition-colors duration-500 hover:border-gold-500/50">
                        <img src="{{ !empty($cms["gallery_image_$i"]) ? $cms["gallery_image_$i"] : $galleryDefaults[$i]['image'] }}" class="h-full w-full object-cover opacity-80 transition-transform duration-700 ease-in-out group-hover:scale-105 group-hover:opacity-100" alt="{{ $galleryDefaults[$i]['alt'] }}">
                    </div>
                @endfor
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section id="faq" class="py-24 bg-panel border-b border-border">
        <div class="max-w-4xl mx-auto px-6 lg:px-10">
            <div class="text-center mb-16">
                <h2 class="font-serif text-3xl md:text-4xl font-medium tracking-tight text-white mb-6">
                    <span x-show="currentLang === 'id'" x-cloak>Pertanyaan yang Sering Diajukan</span><span x-show="currentLang === 'en'" x-cloak>Frequently Asked Questions</span>
                </h2>
                <div class="w-12 h-[1px] bg-gold-500 mx-auto"></div>
            </div>
            @php
                $faqDefaults = [
                    1 => ['q' => 'Bagaimana cara memesan barber CUKON ke rumah atau kantor?', 'a' => 'Unduh aplikasi CUKON di ponsel Anda, pilih layanan yang Anda butuhkan, tentukan alamat lokasi pemesanan, dan sistem cerdas kami akan langsung mencocokkan barber profesional terdekat yang siap meluncur ke tempat Anda.'],
                    2 => ['q' => 'Apakah barber membawa seluruh peralatan dan perlengkapan sendiri?', 'a' => 'Ya, seluruh mitra barber CUKON dibekali perlengkapan standar barbershop premium lengkap (clipper mesin, gunting presisi, handuk hangat, cape pelindung, dan alas potong). Seluruh alat disterilkan secara higienis sebelum dan sesudah layanan.'],
                    3 => ['q' => 'Berapa lama estimasi waktu tunggu hingga barber tiba di lokasi?', 'a' => 'Rata-rata barber tiba dalam waktu 15 hingga 30 menit setelah pesanan diterima, bergantung pada radius jarak lokasi Anda dari posisi barber terdekat.'],
                    4 => ['q' => 'Apa saja metode pembayaran yang tersedia di CUKON?', 'a' => 'Anda dapat melakukan pembayaran langsung secara tunai kepada barber setelah layanan selesai, maupun transfer/pembayaran digital sesuai nominal resmi pesanan yang tertera di aplikasi tanpa biaya tersembunyi.'],
                ];
            @endphp
            <div class="space-y-4">
                @for($i=1; $i<=4; $i++)
                    <div x-data="{ expanded: false }" class="overflow-hidden rounded-xl border border-border bg-dark transition-all duration-300 hover:border-gold-500/50">
                        <button type="button" @click="expanded = !expanded" :aria-expanded="expanded.toString()" class="flex w-full items-center justify-between px-6 py-6 text-left focus:outline-none lg:px-8">
                            <span class="pr-4 text-[15px] font-medium text-white lg:text-[16px]">{{ !empty($cms["faq_{$i}_q"]) ? $cms["faq_{$i}_q"] : $faqDefaults[$i]['q'] }}</span>
                            <iconify-icon :icon="expanded ? 'solar:alt-arrow-up-linear' : 'solar:alt-arrow-down-linear'" class="shrink-0 text-2xl text-gold-500 transition-transform duration-300" :class="expanded ? 'rotate-180' : ''"></iconify-icon>
                        </button>
                        <div x-show="expanded" x-transition>
                            <div class="px-6 pb-6 text-[14px] font-light leading-[1.7] text-white/60 lg:px-8">
                                {{ !empty($cms["faq_{$i}_a"]) ? $cms["faq_{$i}_a"] : $faqDefaults[$i]['a'] }}
                            </div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark pt-24 pb-10">
        <div class="max-w-[1400px] mx-auto px-6 lg:px-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-12 lg:gap-16 mb-20">
                <div class="md:col-span-12 lg:col-span-4">
                    <a href="#" class="mb-8 block">
                        @if(!empty($cms['logo']))
                            <img src="{{ $cms['logo'] }}" alt="CUKON" class="h-14 sm:h-16 w-auto object-contain brightness-0 invert origin-left">
                        @else
                            <img src="/assets/logo_cukon.png" alt="CUKON" class="h-14 sm:h-16 w-auto object-contain brightness-0 invert origin-left">
                        @endif
                    </a>
                    <p class="text-[14px] text-white/60 font-light leading-[1.8] mb-8 lg:pr-10">
                        {{ $cms['footer_about'] ?? 'Platform Executive Barbershop on-demand pertama untuk kenyamanan potong rambut eksklusif di lokasi Anda.' }}
                    </p>
                    <div class="flex gap-4">
                        <a href="{{ $cms['social_facebook'] ?? '#' }}" class="w-10 h-10 rounded-sm bg-panel border border-border flex items-center justify-center text-white/60 hover:text-white hover:border-gold-500 transition-all hover:-translate-y-1"><iconify-icon icon="bxl:facebook" class="text-xl"></iconify-icon></a>
                        <a href="{{ $cms['social_instagram'] ?? '#' }}" class="w-10 h-10 rounded-sm bg-panel border border-border flex items-center justify-center text-white/60 hover:text-white hover:border-gold-500 transition-all hover:-translate-y-1"><iconify-icon icon="bxl:instagram" class="text-xl"></iconify-icon></a>
                    </div>
                </div>
                
                <div class="md:col-span-5 lg:col-span-3">
                    <h4 class="text-[13px] font-medium text-white mb-6 uppercase tracking-[0.2em]">Kontak</h4>
                    <ul class="space-y-5 text-[14px] text-white/60 font-light">
                        <li class="flex items-start gap-4">
                            <iconify-icon icon="solar:map-point-linear" class="text-gold-500 text-[24px] mt-0.5 shrink-0"></iconify-icon> 
                            <span class="leading-[1.6]">{{ $cms['contact_address'] ?? 'DUSUN SIMPAR, RT.064/RW.028, Panjalu, Kec. Panjalu, Kabupaten Ciamis, Jawa Barat 46264' }}</span>
                        </li>
                        <li class="flex items-center gap-4">
                            <iconify-icon icon="solar:phone-linear" class="text-gold-500 text-[24px] shrink-0"></iconify-icon> 
                            <span>+62 819-9060-8817</span>
                        </li>
                    </ul>
                </div>

                <div class="md:col-span-7 lg:col-span-5 rounded-sm overflow-hidden border border-border relative group h-[260px]">
                    <a href="https://www.google.com/maps/place/GUSTI+BUSINESS+DISTRICT/@-7.1183948,108.2657503,759m/data=!3m2!1e3!4b1!4m6!3m5!1s0x2e6f47ebd90881f3:0xc1c94a4cfe7571a!8m2!3d-7.1183948!4d108.2657503!16s%2Fg%2F11y3rmfr6s?entry=ttu" target="_blank" class="block w-full h-full opacity-80 group-hover:opacity-100 transition-opacity">
                        <div class="absolute inset-0 bg-black/20 group-hover:bg-black/0 transition-colors z-10"></div>
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1136.9389279761376!2d108.2657503!3d-7.1183948!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e6f47ebd90881f3%3A0xc1c94a4cfe7571a!2sGUSTI%20BUSINESS%20DISTRICT!5e0!3m2!1sen!2sid!4v1714567890123!5m2!1sen!2sid" width="100%" height="100%" style="border:0; pointer-events:none; filter: grayscale(1) invert(1) contrast(1.2);" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                        <div class="absolute bottom-4 right-4 z-20 bg-panel border border-border text-white px-5 py-2.5 rounded-sm text-[13px] font-medium flex items-center gap-2 hover:border-gold-500 transition-colors">
                            <iconify-icon icon="solar:routing-2-bold" class="text-lg text-gold-500"></iconify-icon> Buka GMaps
                        </div>
                    </a>
                </div>
            </div>
            
            <div class="border-t border-border pt-8 flex flex-col md:flex-row justify-between items-center text-[13px] text-white/40 font-light">
                <p>© {{ date('Y') }} Cukon. All Rights Reserved.</p>
                <div class="flex items-center gap-6 mt-4 md:mt-0 font-medium">
                    <a href="{{ url('/delete-account') }}" class="text-white/60 hover:text-gold-500 transition-colors">Hapus Akun</a>
                    <span class="text-white/20">•</span>
                    <a href="{{ route('admin.login') }}" class="text-white/40 hover:text-white transition-colors">Masuk Admin</a>
                </div>
            </div>
        </div>
    </footer>

    <a href="https://wa.me/6281990608817?text=Halo%20CS%20CUKON%2C%20saya%20ingin%20konsultasi%20mengenai%20pemesanan%20barber%20ke%20lokasi%20saya"
       target="_blank" rel="noopener noreferrer" aria-label="Bantuan CS CUKON"
       class="group fixed bottom-6 right-6 z-40 flex h-14 w-14 items-center justify-center rounded-full border border-emerald-300/40 bg-emerald-600 text-white shadow-[0_8px_30px_rgba(16,185,129,0.35)] transition-all duration-300 hover:scale-105 hover:bg-gold-500 hover:text-black">
        <span class="absolute inset-0 rounded-full bg-emerald-400/40 animate-ping"></span>
        <iconify-icon icon="bxl:whatsapp" class="relative z-10 text-3xl"></iconify-icon>
        <span class="pointer-events-none absolute bottom-full right-0 mb-3 w-max rounded-lg border border-border bg-panel px-3 py-2 text-xs font-medium text-white opacity-0 shadow-xl transition-opacity group-hover:opacity-100">
            <span x-show="currentLang === 'id'" x-cloak>Bantuan CS CUKON</span><span x-show="currentLang === 'en'" x-cloak>CUKON CS Support</span>
        </span>
    </a>
</body>
</html>
