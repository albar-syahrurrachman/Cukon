<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Kebijakan Privasi CUKON — transparansi pengumpulan, penggunaan, dan perlindungan data pengguna layanan on-demand executive barber.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ rtrim(url('/'), '/') }}/privacy-policy">
    <title>Kebijakan Privasi — CUKON</title>
    <link rel="icon" href="/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        serif: ['"Playfair Display"', 'serif'],
                        sora: ['"Sora"', 'sans-serif'],
                    },
                    colors: {
                        gold: {
                            400: '#D4AF37',
                            500: '#C8A65A',
                            600: '#A68948',
                        },
                        dark: '#0B0B0B',
                        darker: '#050505',
                        panel: '#111111',
                        border: '#2F2F2F',
                    },
                },
            },
        };
    </script>
    <style>
        html, body {
            overflow-x: hidden;
            max-width: 100%;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #0B0B0B;
            color: #ffffff;
        }
        [x-cloak] { display: none !important; }
        .policy-card {
            scroll-margin-top: 130px;
        }
    </style>
</head>
<body class="min-h-screen bg-dark text-white antialiased selection:bg-gold-500 selection:text-black"
      x-data="{
          currentLang: localStorage.getItem('cukon_lang') || 'id',
          mobileMenu: false,
          languageOpen: false,
          scrolled: false,
          setLanguage(lang) {
              this.currentLang = lang;
              localStorage.setItem('cukon_lang', lang);
          }
      }"
      @scroll.window="scrolled = (window.pageYOffset > 50)">

    <!-- ================= DYNAMIC NAVBAR (PERSIS 100% SEPERTI FOTO 1 & FOTO 2) ================= -->
    <div class="fixed top-0 left-0 w-full z-50 flex flex-col items-center justify-center transition-all duration-500 ease-in-out pointer-events-none"
         @click.away="mobileMenu = false"
         :class="scrolled ? 'pt-6' : 'pt-0'">
        <nav class="relative pointer-events-auto flex items-center justify-between transition-all duration-500 ease-in-out"
             :class="scrolled 
                ? 'w-[95%] max-w-[1180px] bg-[#111111]/80 backdrop-blur-xl border border-white/10 shadow-[0_8px_30px_rgba(0,0,0,0.5)] rounded-full px-6 h-[72px]' 
                : 'w-full max-w-[1400px] bg-transparent border-transparent shadow-none px-6 lg:px-10 h-[90px]'">
            
            <!-- Left: Logo (Ukuran Identik dengan Foto 1 & Foto 2) -->
            <a href="/" class="flex items-center shrink-0 z-10 py-1" aria-label="CUKON">
                <img src="/assets/logo_cukon.png" alt="CUKON" 
                     class="w-auto object-contain brightness-0 invert transition-all duration-300 origin-left"
                     :class="scrolled ? 'h-[65px] sm:h-[72px] scale-110' : 'h-[90px] sm:h-[100px] scale-110'">
            </a>
            
            <!-- Center: Links (Sesuai Foto 1 & Foto 2) -->
            <div class="hidden lg:flex absolute left-1/2 -translate-x-1/2 items-center gap-10 font-medium transition-colors duration-300 z-10"
                 :class="scrolled ? 'text-[14px] text-white/70' : 'text-[15px] text-white/90'">
                <a href="/#layanan" class="hover:text-gold-500 transition-colors">
                    <span x-show="currentLang === 'id'" x-cloak>Layanan</span><span x-show="currentLang === 'en'" x-cloak>Services</span>
                </a>
                <a href="/#cara-kerja" class="hover:text-gold-500 transition-colors">
                    <span x-show="currentLang === 'id'" x-cloak>Cara Kerja</span><span x-show="currentLang === 'en'" x-cloak>How It Works</span>
                </a>
                <a href="/#keunggulan" class="hover:text-gold-500 transition-colors">
                    <span x-show="currentLang === 'id'" x-cloak>Keunggulan</span><span x-show="currentLang === 'en'" x-cloak>Why Us</span>
                </a>
                <a href="/#galeri" class="hover:text-gold-500 transition-colors">
                    <span x-show="currentLang === 'id'" x-cloak>Galeri</span><span x-show="currentLang === 'en'" x-cloak>Gallery</span>
                </a>
                <a href="/#faq" class="hover:text-gold-500 transition-colors">FAQ</a>
            </div>
            
            <!-- Right: Actions (Language & Button Unduh Aplikasi) -->
            <div class="hidden lg:flex items-center shrink-0 transition-all duration-500 z-10" :class="scrolled ? 'gap-5' : 'gap-6'">
                <div class="relative">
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
                    <span x-show="currentLang === 'id'" x-cloak>Unduh Aplikasi</span><span x-show="currentLang === 'en'" x-cloak>Download App</span>
                </a>
            </div>

            <!-- Mobile Actions -->
            <div class="flex lg:hidden items-center gap-2 shrink-0">
                <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon" target="_blank" rel="noopener noreferrer" class="bg-white text-black font-bold text-xs sm:text-sm px-3 sm:px-4 py-2.5 rounded-full whitespace-nowrap hover:bg-gray-200 transition-all">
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
                    <a href="/#layanan" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors">
                        <span x-show="currentLang === 'id'" x-cloak>Layanan</span><span x-show="currentLang === 'en'" x-cloak>Services</span>
                    </a>
                    <a href="/#cara-kerja" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors">
                        <span x-show="currentLang === 'id'" x-cloak>Cara Kerja</span><span x-show="currentLang === 'en'" x-cloak>How It Works</span>
                    </a>
                    <a href="/#keunggulan" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors">
                        <span x-show="currentLang === 'id'" x-cloak>Keunggulan</span><span x-show="currentLang === 'en'" x-cloak>Why Us</span>
                    </a>
                    <a href="/#galeri" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors">
                        <span x-show="currentLang === 'id'" x-cloak>Galeri</span><span x-show="currentLang === 'en'" x-cloak>Gallery</span>
                    </a>
                    <a href="/#faq" @click="mobileMenu = false" class="px-6 py-3 hover:text-gold-500 hover:bg-white/5 transition-colors">FAQ</a>
                </div>
                <div class="flex flex-col gap-3 px-6 py-5 border-t border-border/60">
                    <div class="relative">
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
                </div>
            </div>
        </div>
    </div>

    <!-- ================= MAIN CONTENT ================= -->
    <main class="mx-auto max-w-[1280px] px-5 pb-24 pt-36 sm:px-8 sm:pt-44">

        <!-- HERO SECTION -->
        <section class="mx-auto mb-16 max-w-4xl text-center sm:mb-20">
            <span class="inline-flex items-center gap-2 rounded-full border border-gold-500/30 bg-gold-500/10 px-4 py-1.5 text-xs font-semibold tracking-widest text-gold-500 uppercase">
                <span class="h-1.5 w-1.5 rounded-full bg-gold-500 animate-pulse"></span>
                <span x-show="currentLang === 'id'" x-cloak>Privasi &amp; Keamanan Data</span>
                <span x-show="currentLang === 'en'" x-cloak>Privacy &amp; Data Security</span>
            </span>
            
            <h1 class="mt-6 font-serif text-4xl leading-tight font-semibold tracking-tight text-white sm:text-5xl lg:text-6xl">
                <span x-show="currentLang === 'id'" x-cloak>Kebijakan Privasi <span class="font-serif text-gold-500 italic">Cukon</span></span>
                <span x-show="currentLang === 'en'" x-cloak>Privacy Policy <span class="font-serif text-gold-500 italic">Cukon</span></span>
            </h1>

            <p class="mx-auto mt-6 max-w-2xl text-sm leading-relaxed font-light text-white/65 sm:text-base">
                <span x-show="currentLang === 'id'" x-cloak>Kami menghargai kepercayaan Anda. Halaman ini menjelaskan data apa saja yang kami kumpulkan, bagaimana kami menggunakannya untuk menghadirkan layanan potong rambut panggilan profesional, dan bagaimana Anda mengontrolnya.</span>
                <span x-show="currentLang === 'en'" x-cloak>We value your trust. This page explains what data we collect, how we use it to deliver professional on-demand executive barber services, and how you retain control over your data.</span>
            </p>

            <div class="mt-6 inline-flex items-center gap-2 rounded-full border border-border bg-panel px-4 py-1.5 text-xs text-white/50">
                <iconify-icon icon="solar:calendar-linear" class="text-gold-500 text-sm"></iconify-icon>
                <span x-show="currentLang === 'id'" x-cloak>Terakhir diperbarui: <strong class="text-white/80">19 November 2026</strong></span>
                <span x-show="currentLang === 'en'" x-cloak>Last updated: <strong class="text-white/80">November 19, 2026</strong></span>
            </div>
        </section>

        <!-- 2-COLUMN LAYOUT: STICKY TOC SIDEBAR + ARTICLE CARDS -->
        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 items-start">

            <!-- SIDEBAR TOC (NAVIGASI CEPAT) -->
            <aside class="lg:col-span-4">
                <div class="sticky top-28 rounded-3xl border border-border bg-panel p-6 shadow-xl backdrop-blur-md">
                    <p class="mb-5 flex items-center gap-2.5 font-serif text-base font-semibold text-white">
                        <iconify-icon icon="solar:document-text-bold" class="text-gold-500 text-lg"></iconify-icon>
                        <span x-show="currentLang === 'id'" x-cloak>Daftar Isi Halaman</span>
                        <span x-show="currentLang === 'en'" x-cloak>On This Page</span>
                    </p>
                    <nav class="flex flex-col space-y-2 text-xs sm:text-[13px] text-white/60">
                        <a href="#overview" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">01</span>
                            <span x-show="currentLang === 'id'" x-cloak>Ikhtisar</span><span x-show="currentLang === 'en'" x-cloak>Overview</span>
                        </a>
                        <a href="#data-collection" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">02</span>
                            <span x-show="currentLang === 'id'" x-cloak>Pengumpulan Data</span><span x-show="currentLang === 'en'" x-cloak>Data Collection</span>
                        </a>
                        <a href="#location-access" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">03</span>
                            <span x-show="currentLang === 'id'" x-cloak>Akses Lokasi &amp; GPS</span><span x-show="currentLang === 'en'" x-cloak>Location &amp; GPS Access</span>
                        </a>
                        <a href="#camera-access" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">04</span>
                            <span x-show="currentLang === 'id'" x-cloak>Akses Kamera &amp; Foto</span><span x-show="currentLang === 'en'" x-cloak>Camera &amp; Photo Access</span>
                        </a>
                        <a href="#notifications" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">05</span>
                            <span x-show="currentLang === 'id'" x-cloak>Notifikasi Pengguna</span><span x-show="currentLang === 'en'" x-cloak>User Notifications</span>
                        </a>
                        <a href="#data-usage" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">06</span>
                            <span x-show="currentLang === 'id'" x-cloak>Penggunaan Data</span><span x-show="currentLang === 'en'" x-cloak>How We Use Data</span>
                        </a>
                        <a href="#legal-basis" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">07</span>
                            <span x-show="currentLang === 'id'" x-cloak>Dasar Hukum Pemrosesan</span><span x-show="currentLang === 'en'" x-cloak>Legal Basis</span>
                        </a>
                        <a href="#data-retention" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">08</span>
                            <span x-show="currentLang === 'id'" x-cloak>Penyimpanan Data</span><span x-show="currentLang === 'en'" x-cloak>Data Retention</span>
                        </a>
                        <a href="#security" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">09</span>
                            <span x-show="currentLang === 'id'" x-cloak>Langkah Keamanan</span><span x-show="currentLang === 'en'" x-cloak>Security Measures</span>
                        </a>
                        <a href="#third-parties" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">10</span>
                            <span x-show="currentLang === 'id'" x-cloak>Pihak Ketiga</span><span x-show="currentLang === 'en'" x-cloak>Third-Party Sharing</span>
                        </a>
                        <a href="#your-rights" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">11</span>
                            <span x-show="currentLang === 'id'" x-cloak>Hak Data Anda</span><span x-show="currentLang === 'en'" x-cloak>Your Data Rights</span>
                        </a>
                        <a href="#cookies" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">12</span>
                            <span x-show="currentLang === 'id'" x-cloak>Cookie &amp; Pelacakan</span><span x-show="currentLang === 'en'" x-cloak>Cookies &amp; Tracking</span>
                        </a>
                        <a href="#account-deletion" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">13</span>
                            <span x-show="currentLang === 'id'" x-cloak>Penghapusan Akun &amp; Data</span><span x-show="currentLang === 'en'" x-cloak>Account Deletion</span>
                        </a>
                        <a href="#contact" class="flex items-center gap-2 rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-gold-400">
                            <span class="text-gold-500/80 font-mono text-[11px]">14</span>
                            <span x-show="currentLang === 'id'" x-cloak>Kontak &amp; Bantuan</span><span x-show="currentLang === 'en'" x-cloak>Contact &amp; Support</span>
                        </a>
                    </nav>

                    <div class="mt-6 border-t border-border/80 pt-5">
                        <a href="/delete-account" class="flex items-center justify-between rounded-xl border border-red-500/30 bg-red-500/5 px-3.5 py-2.5 text-xs text-red-400 hover:bg-red-500/10 transition">
                            <span class="font-medium">Portal Hapus Akun</span>
                            <iconify-icon icon="solar:arrow-right-linear" class="text-sm"></iconify-icon>
                        </a>
                    </div>
                </div>
            </aside>

            <!-- ARTICLE CARDS -->
            <div class="lg:col-span-8 space-y-6">

                <!-- 01: Ikhtisar -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="overview">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">01</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Pengantar Kebijakan</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Ikhtisar Layanan</span>
                                <span x-show="currentLang === 'en'" x-cloak>Service Overview</span>
                            </h2>
                            <div class="mt-4 space-y-3 text-sm leading-relaxed text-white/70">
                                <p x-show="currentLang === 'id'" x-cloak>Di Cukon (Cukur Online), kami menghormati privasi Anda dan berkomitmen transparan tentang cara kami mengumpulkan, menggunakan, dan melindungi data pribadi Anda. Kebijakan Privasi ini menjelaskan informasi apa yang kami kumpulkan, mengapa kami mengumpulkannya, dan kendali apa yang Anda miliki atas data tersebut.</p>
                                <p x-show="currentLang === 'en'" x-cloak>At Cukon (Cukur Online), we respect your privacy and are committed to transparency regarding how we collect, use, and protect your personal information. This Privacy Policy details what data we collect, our purpose, and the choices you hold.</p>

                                <p x-show="currentLang === 'id'" x-cloak>Kebijakan ini berlaku untuk seluruh pengguna ekosistem Cukon — baik sebagai <strong class="text-white">Pelanggan (Customer)</strong> yang memesan layanan pangkas rambut ke rumah, maupun <strong class="text-white">Mitra Barber</strong> lapangan yang menerima dan menjalankan penugasan pesanan.</p>
                                <p x-show="currentLang === 'en'" x-cloak>This policy applies to all users in the Cukon ecosystem — both <strong class="text-white">Customers</strong> booking on-demand haircut visits and <strong class="text-white">Barber Partners</strong> fulfilling dispatch orders.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 02: Pengumpulan Data -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="data-collection">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">02</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Ruang Lingkup</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Pengumpulan Data Pribadi</span>
                                <span x-show="currentLang === 'en'" x-cloak>Data Collection</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/60">
                                <span x-show="currentLang === 'id'" x-cloak>Saat Anda mendaftar dan menggunakan aplikasi Cukon, kami mengumpulkan data yang diperlukan untuk menjalankan operasional layanan:</span>
                                <span x-show="currentLang === 'en'" x-cloak>When registering and using the Cukon application, we collect data necessary for operational fulfillment:</span>
                            </p>

                            <div class="mt-5 space-y-4">
                                <div class="flex items-start gap-4 rounded-2xl border border-border bg-darker p-4">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gold-500/10 text-gold-400 border border-gold-500/20">
                                        <iconify-icon icon="solar:user-bold" class="text-base"></iconify-icon>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-semibold text-white">Data Akun &amp; Identitas</h3>
                                        <p class="mt-1 text-xs sm:text-sm text-white/65">Nama lengkap, email, nomor WhatsApp/telepon aktif, kata sandi terenkripsi (hashing kuat), serta foto profil.</p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-4 rounded-2xl border border-border bg-darker p-4">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gold-500/10 text-gold-400 border border-gold-500/20">
                                        <iconify-icon icon="solar:shield-check-bold" class="text-base"></iconify-icon>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-semibold text-white">Verifikasi Mitra Barber</h3>
                                        <p class="mt-1 text-xs sm:text-sm text-white/65">Foto KTP/identitas, sertifikasi/keahlian pangkas rambut, foto kerja, dan riwayat setoran kas kantor.</p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-4 rounded-2xl border border-border bg-darker p-4">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gold-500/10 text-gold-400 border border-gold-500/20">
                                        <iconify-icon icon="solar:map-point-wave-bold" class="text-base"></iconify-icon>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-semibold text-white">Data Alamat &amp; Titik Lokasi</h3>
                                        <p class="mt-1 text-xs sm:text-sm text-white/65">Alamat rumah pemesan, catatan patokan, serta koordinat GPS (latitude/longitude) untuk penugasan barber terdekat dan perhitungan rute perjalanan.</p>
                                    </div>
                                </div>

                                <div class="flex items-start gap-4 rounded-2xl border border-border bg-darker p-4">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gold-500/10 text-gold-400 border border-gold-500/20">
                                        <iconify-icon icon="solar:bill-list-bold" class="text-base"></iconify-icon>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-semibold text-white">Data Transaksi &amp; Reservasi</h3>
                                        <p class="mt-1 text-xs sm:text-sm text-white/65">Riwayat pesanan potong rambut, paket grooming yang dipilih, preferensi model, rincian biaya ongkir per KM, dan metode pembayaran.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 03: Akses Lokasi & GPS -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="location-access">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">03</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Fitur Kunci</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Akses Lokasi &amp; GPS (Geolokasi)</span>
                                <span x-show="currentLang === 'en'" x-cloak>Location &amp; GPS Permissions</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/70">
                                Karena Cukon adalah layanan panggilan fisik ke rumah atau lokasi pelanggan, izin lokasi presisi (<code class="rounded bg-white/10 px-1.5 py-0.5 text-xs text-gold-400">ACCESS_FINE_LOCATION</code>) digunakan secara spesifik untuk:
                            </p>

                            <ul class="mt-4 space-y-3 text-sm text-white/75">
                                <li class="flex items-start gap-3">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-500 text-lg mt-0.5 shrink-0"></iconify-icon>
                                    <span><strong class="text-white">Smart Dispatch Engine:</strong> Menemukan mitra barber terdekat dalam radius layanan secara instan dan efisien.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-500 text-lg mt-0.5 shrink-0"></iconify-icon>
                                    <span><strong class="text-white">Live Tracking Barber:</strong> Memungkinkan pelanggan memantau perjalanan barber menuju rumah secara real-time di peta interaktif.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-gold-500 text-lg mt-0.5 shrink-0"></iconify-icon>
                                    <span><strong class="text-white">Kalkulasi Tarif Transparan:</strong> Menghitung biaya transportasi secara presisi berdasarkan jarak kilometer riil.</span>
                                </li>
                            </ul>

                            <div class="mt-5 flex items-start gap-3 rounded-2xl border border-gold-500/20 bg-gold-500/5 p-4 text-xs sm:text-sm text-white/80">
                                <iconify-icon icon="solar:shield-warning-bold" class="text-gold-400 text-lg shrink-0 mt-0.5"></iconify-icon>
                                <span>Izin lokasi hanya diakses saat aplikasi sedang aktif atau saat ada order pesanan yang sedang berjalan. Anda berhak mematikan izin ini kapan pun lewat menu Pengaturan Android/iOS Anda.</span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 04: Akses Kamera & Foto -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="camera-access">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">04</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Izin Perangkat</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Akses Kamera &amp; Galeri</span>
                                <span x-show="currentLang === 'en'" x-cloak>Camera &amp; Photo Access</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/70">Aplikasi Cukon meminta akses ke kamera dan media penyimpanan semata-mata untuk keperluan operasional berikut:</p>
                            
                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="rounded-2xl border border-border bg-darker p-4 text-center">
                                    <iconify-icon icon="solar:camera-bold" class="text-gold-400 text-2xl mb-2"></iconify-icon>
                                    <h4 class="text-xs font-semibold text-white">Foto Profil</h4>
                                    <p class="mt-1 text-[11px] text-white/55">Foto akun pelanggan &amp; barber agar mudah saling mengenali.</p>
                                </div>
                                <div class="rounded-2xl border border-border bg-darker p-4 text-center">
                                    <iconify-icon icon="solar:card-2-bold" class="text-gold-400 text-2xl mb-2"></iconify-icon>
                                    <h4 class="text-xs font-semibold text-white">Verifikasi Mitra</h4>
                                    <p class="mt-1 text-[11px] text-white/55">Unggah foto KTP saat seleksi dan pendaftaran mitra barber.</p>
                                </div>
                                <div class="rounded-2xl border border-border bg-darker p-4 text-center">
                                    <iconify-icon icon="solar:receipt-bold" class="text-gold-400 text-2xl mb-2"></iconify-icon>
                                    <h4 class="text-xs font-semibold text-white">Bukti Setoran</h4>
                                    <p class="mt-1 text-[11px] text-white/55">Unggah bukti transfer atau rekapitulasi setoran tunai kas kantor.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 05: Notifikasi Pengguna -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="notifications">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">05</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Komunikasi</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Notifikasi Pengguna</span>
                                <span x-show="currentLang === 'en'" x-cloak>User Notifications</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/70">Kami menggunakan notifikasi push (<code class="rounded bg-white/10 px-1 py-0.5 text-xs text-gold-400">POST_NOTIFICATIONS</code>) dan siaran WebSocket real-time untuk memberitahukan siklus order:</p>
                            
                            <ul class="mt-4 space-y-2.5 text-sm text-white/75">
                                <li class="flex items-center gap-2.5"><span class="h-1.5 w-1.5 rounded-full bg-gold-500"></span><span>Status tahapan: mencari barber, pesanan diterima, barber menuju lokasi, pengerjaan, dan selesai.</span></li>
                                <li class="flex items-center gap-2.5"><span class="h-1.5 w-1.5 rounded-full bg-gold-500"></span><span>Notifikasi kas: top-up saldo, penyesuaian kas tunai operasional, dan limit batas kas barber.</span></li>
                                <li class="flex items-center gap-2.5"><span class="h-1.5 w-1.5 rounded-full bg-gold-500"></span><span>Pembaruan versi aplikasi resmi dan pengumuman keamanan darurat.</span></li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- 06: Penggunaan Data -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="data-usage">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">06</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Tujuan Pengolahan</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Cara Kami Menggunakan Data</span>
                                <span x-show="currentLang === 'en'" x-cloak>How We Use Your Data</span>
                            </h2>
                            <ul class="mt-4 space-y-3 text-sm text-white/75">
                                <li class="flex items-start gap-3">
                                    <span class="text-gold-500 font-bold">✓</span>
                                    <span>Memproses reservasi cukur dan menugaskan barber profesional secara terarah.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span class="text-gold-500 font-bold">✓</span>
                                    <span>Menjaga keadilan sistem melalui Redis distributed locking guna menghindari perebutan pesanan antar-barber secara bersamaan.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span class="text-gold-500 font-bold">✓</span>
                                    <span>Menghitung komisi platform fee secara otomatis (20%) dan pembukuan resmi operasional kantor.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span class="text-gold-500 font-bold">✓</span>
                                    <span>Menghubungi pengguna jika ada kendala navigasi alamat atau perubahan jadwal darurat.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- 07: Dasar Hukum Pemrosesan -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="legal-basis">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">07</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Kepatuhan Regulasi</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Dasar Hukum Pemrosesan</span>
                                <span x-show="currentLang === 'en'" x-cloak>Legal Basis</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/70">
                                Seluruh pemrosesan data dilakukan berdasarkan peraturan perundang-undangan Republik Indonesia, khususnya <strong class="text-white">UU Perlindungan Data Pribadi (UU PDP No. 27/2022)</strong>:
                            </p>
                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs sm:text-sm">
                                <div class="rounded-2xl border border-border bg-darker p-4">
                                    <h4 class="font-bold text-gold-400">Kontrak Layanan</h4>
                                    <p class="mt-1 text-xs text-white/60">Data diperlukan untuk memenuhi pemesanan jasa pangkas rambut.</p>
                                </div>
                                <div class="rounded-2xl border border-border bg-darker p-4">
                                    <h4 class="font-bold text-gold-400">Kewajiban Hukum</h4>
                                    <p class="mt-1 text-xs text-white/60">Kepatuhan regulasi perpajakan, audit transaksi, dan hukum ITE.</p>
                                </div>
                                <div class="rounded-2xl border border-border bg-darker p-4">
                                    <h4 class="font-bold text-gold-400">Kepentingan Sah</h4>
                                    <p class="mt-1 text-xs text-white/60">Menjaga keamanan operasional dan mencegah tindak kecurangan.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 08: Penyimpanan Data -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="data-retention">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">08</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Retensi</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Penyimpanan Data (Retensi)</span>
                                <span x-show="currentLang === 'en'" x-cloak>Data Retention</span>
                            </h2>
                            <div class="mt-3 space-y-3 text-sm text-white/70">
                                <p>Data profil dan identitas akun disimpan selama akun Anda berstatus aktif pada platform CUKON.</p>
                                <p>Apabila Anda mengajukan permohonan penghapusan akun, seluruh data pribadi profil akan langsung dihapus permanen, kecuali arsip bukti invoice transaksi finansial yang wajib disimpan hingga <strong class="text-white">5 tahun</strong> untuk kebutuhan audit pembukuan dan perpajakan hukum di Indonesia.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 09: Langkah Keamanan -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="security">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">09</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Proteksi</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Langkah Keamanan Sistem</span>
                                <span x-show="currentLang === 'en'" x-cloak>Security Measures</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/70">Kami menerapkan standar keamanan enterprise untuk menjaga keutuhan data Anda:</p>
                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm">
                                <div class="flex items-start gap-3 rounded-2xl border border-border bg-darker p-3.5">
                                    <iconify-icon icon="solar:lock-keyhole-bold" class="text-gold-400 text-lg shrink-0 mt-0.5"></iconify-icon>
                                    <div>
                                        <p class="font-semibold text-white">Enkripsi Data In-Transit</p>
                                        <p class="text-white/60 text-xs">Seluruh komunikasi berjalan melalui enkripsi SSL/TLS HTTPS.</p>
                                    </div>
                                </div>
                                <div class="flex items-start gap-3 rounded-2xl border border-border bg-darker p-3.5">
                                    <iconify-icon icon="solar:key-minimalistic-square-bold" class="text-gold-400 text-lg shrink-0 mt-0.5"></iconify-icon>
                                    <div>
                                        <p class="font-semibold text-white">Sanctum Token Auth</p>
                                        <p class="text-white/60 text-xs">Autentikasi sesi token terproteksi dan terisolasi per perangkat.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 10: Berbagi Data Pihak Ketiga -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="third-parties">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">10</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Kerahasiaan</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Berbagi Data Pihak Ketiga</span>
                                <span x-show="currentLang === 'en'" x-cloak>Third-Party Sharing</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/70">
                                <strong class="text-gold-400">Kami tidak pernah menjual data pribadi Anda.</strong> Data hanya dibagikan secara terbatas kepada:
                            </p>
                            <ul class="mt-4 space-y-2.5 text-sm text-white/75">
                                <li class="flex items-start gap-2.5">
                                    <span class="text-gold-500">◆</span>
                                    <span><strong class="text-white">Mitra Barber Bertugas:</strong> Nama depan, nomor telepon, dan titik alamat pemesanan dibagikan kepada barber yang menerima pesanan agar barber dapat tiba di rumah pemesan.</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="text-gold-500">◆</span>
                                    <span><strong class="text-white">Infrastruktur Layanan:</strong> Penyedia pemetaan geolokasi (Leaflet Maps) dan engine real-time WebSocket untuk sinkronisasi pesanan.</span>
                                </li>
                                <li class="flex items-start gap-2.5">
                                    <span class="text-gold-500">◆</span>
                                    <span><strong class="text-white">Aparatur Penegak Hukum:</strong> Hanya jika secara sah diwajibkan oleh putusan pengadilan Republik Indonesia.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <!-- 11: Hak Data Anda -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="your-rights">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">11</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Hak Konsumen</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Hak Data Anda</span>
                                <span x-show="currentLang === 'en'" x-cloak>Your Data Rights</span>
                            </h2>
                            <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs sm:text-sm">
                                <div class="rounded-2xl border border-border bg-darker p-4">
                                    <h4 class="font-bold text-white">1. Akses &amp; Edit</h4>
                                    <p class="mt-1 text-xs text-white/60">Ubah nama, nomor HP, dan profil kapan pun lewat aplikasi Cukon.</p>
                                </div>
                                <div class="rounded-2xl border border-border bg-darker p-4">
                                    <h4 class="font-bold text-white">2. Hapus Akun</h4>
                                    <p class="mt-1 text-xs text-white/60">Ajukan permohonan hapus akun mandiri secara permanen.</p>
                                </div>
                                <div class="rounded-2xl border border-border bg-darker p-4">
                                    <h4 class="font-bold text-white">3. Bantuan CS</h4>
                                    <p class="mt-1 text-xs text-white/60">Hubungi petugas resmi kami seputar transparansi pemakaian data.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 12: Cookie & Pelacakan -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="cookies">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">12</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Transparansi Web</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Cookie &amp; Pelacakan</span>
                                <span x-show="currentLang === 'en'" x-cloak>Cookies &amp; Tracking</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/70">
                                Aplikasi mobile Cukon <strong class="text-white">tidak menggunakan cookie pelacak ataupun iklan pihak ketiga</strong>. Komunikasi berjalan murni melalui REST API resmi langsung ke server Cukon. Halaman web Cukon juga bebas dari script periklanan pihak ketiga yang melacak pengguna di luar platform.
                            </p>
                        </div>
                    </div>
                </section>

                <!-- 13: Penghapusan Akun & Data -->
                <section class="policy-card rounded-3xl border border-gold-500/30 bg-panel p-6 sm:p-9 transition-colors" id="account-deletion">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">13</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Kontrol Penuh</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Penghapusan Akun &amp; Data</span>
                                <span x-show="currentLang === 'en'" x-cloak>Account Deletion</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/70">
                                Cukon menyediakan fitur penghapusan akun mandiri secara instan:
                            </p>
                            <div class="mt-4 rounded-2xl border border-border bg-darker p-4 sm:p-5">
                                <p class="text-sm font-semibold text-white">Prosedur Penghapusan:</p>
                                <ol class="mt-2 space-y-1.5 text-xs sm:text-sm text-white/70 list-decimal list-inside">
                                    <li>Melalui aplikasi CUKON: Masuk tab <strong class="text-white">Profil &gt; Hapus Akun</strong>, masukkan kata sandi, dan konfirmasi.</li>
                                    <li>Melalui browser web resmi: Kunjungi tautan <a href="/delete-account" class="text-gold-400 font-semibold underline underline-offset-2 hover:text-white">Portal Hapus Akun CUKON</a>.</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 14: Kontak & Dukungan -->
                <section class="policy-card rounded-3xl border border-border bg-panel p-6 sm:p-9 transition-colors hover:border-gold-500/30" id="contact">
                    <div class="flex items-start gap-5">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">14</span>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-[11px] font-semibold tracking-widest text-gold-500 uppercase">Bantuan</p>
                            <h2 class="font-serif text-2xl font-semibold text-white">
                                <span x-show="currentLang === 'id'" x-cloak>Kontak &amp; Dukungan</span>
                                <span x-show="currentLang === 'en'" x-cloak>Contact &amp; Support</span>
                            </h2>
                            <p class="mt-3 text-sm text-white/70">
                                Apabila Anda memiliki pertanyaan, klarifikasi, atau permintaan khusus terkait data pribadi Anda, tim CUKON siap membantu Anda melalui saluran resmi:
                            </p>
                            
                            <div class="mt-5 flex flex-wrap gap-4">
                                <a href="https://wa.me/628976385872?text=Halo%20Admin%20CUKON%2C%20saya%20ingin%20bertanya%20seputar%20kebijakan%20privasi%20aplikasi."
                                   target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-2 rounded-2xl border border-emerald-500/40 bg-emerald-600/15 px-5 py-3 text-sm font-semibold text-emerald-400 hover:bg-emerald-600/30 transition">
                                    <iconify-icon icon="bxl:whatsapp" class="text-xl"></iconify-icon>
                                    <span>WhatsApp CS: +62 897-6385-872</span>
                                </a>
                                
                                <a href="mailto:coglinetech@gmail.com?subject=%5BPrivasi%20Cukon%5D"
                                   class="inline-flex items-center gap-2 rounded-2xl border border-white/10 bg-white/5 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10 transition">
                                    <iconify-icon icon="solar:letter-bold" class="text-gold-400 text-xl"></iconify-icon>
                                    <span>Email: coglinetech@gmail.com</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </main>

    <!-- Upgraded Executive Footer (Sama Percis 100% Seperti Beranda Foto 2) -->
    <footer class="relative bg-[#08080b] border-t border-white/10 pt-20 pb-12 overflow-hidden text-white">
        <!-- Ambient Background Glow -->
        <div class="pointer-events-none absolute -right-32 bottom-0 h-96 w-96 rounded-full bg-gold-500/5 blur-[140px]"></div>

        <div class="relative max-w-[1400px] mx-auto px-6 lg:px-10">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-10 lg:gap-12 mb-16">
                
                <!-- KOLOM 1: BRAND PROFILE & HIGHLIGHTS (4 COLS) -->
                <div class="md:col-span-12 lg:col-span-4 space-y-6">
                    <a href="/" class="inline-block cursor-default select-none">
                        <img src="/assets/logo_cukon.png" alt="CUKON" class="h-14 sm:h-16 w-auto object-contain brightness-0 invert origin-left">
                    </a>

                    <p class="text-[14px] text-white/60 font-light leading-[1.8] max-w-sm">
                        Platform Executive Barbershop on-demand pertama di Priangan Timur. Layanan pangkas rambut dan grooming eksklusif langsung hadir ke rumah, kantor, atau apartemen Anda.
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
                            <a href="/#layanan" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Layanan Cukur</span>
                                <span x-show="currentLang === 'en'" x-cloak>Services</span>
                            </a>
                        </li>
                        <li>
                            <a href="/#cara-kerja" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Cara Kerja</span>
                                <span x-show="currentLang === 'en'" x-cloak>How It Works</span>
                            </a>
                        </li>
                        <li>
                            <a href="/#keunggulan" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Keunggulan</span>
                                <span x-show="currentLang === 'en'" x-cloak>Why Choose Us</span>
                            </a>
                        </li>
                        <li>
                            <a href="/#galeri" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
                                <span x-show="currentLang === 'id'" x-cloak>Galeri Hasil Cukur</span>
                                <span x-show="currentLang === 'en'" x-cloak>Haircut Showcase</span>
                            </a>
                        </li>
                        <li>
                            <a href="/#faq" class="transition-colors hover:text-[#D4AF37] hover:underline decoration-gold-500/40">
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
                            <span class="leading-relaxed">DUSUN SIMPAR, RT.064/RW.028, Panjalu, Kec. Panjalu, Kabupaten Ciamis, Jawa Barat 46264</span>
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

                        <!-- Jam Operasional -->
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
                    <a href="{{ route('admin.login') }}" class="text-white/10 hover:text-gold-400/70 transition-colors p-1" title="Portal Admin" aria-label="Portal Admin">
                        <iconify-icon icon="solar:lock-password-linear" class="text-xs"></iconify-icon>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp CS Button -->
    <a href="https://wa.me/628976385872?text=Halo%20CS%20CUKON%2C%20saya%20ingin%20konsultasi%20mengenai%20kebijakan%20privasi"
       target="_blank" rel="noopener noreferrer" aria-label="Bantuan CS CUKON"
       class="group fixed bottom-6 right-6 z-40 flex h-14 w-14 items-center justify-center rounded-full border border-emerald-300/40 bg-emerald-600 text-white shadow-[0_8px_30px_rgba(16,185,129,0.35)] transition-all duration-300 hover:scale-105 hover:bg-gold-500 hover:text-black">
        <span class="absolute inset-0 rounded-full bg-emerald-400/40 animate-ping"></span>
        <iconify-icon icon="bxl:whatsapp" class="relative z-10 text-3xl"></iconify-icon>
    </a>

</body>
</html>
