<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Kebijakan CUKON tentang hak dan prosedur penghapusan akun serta data pribadi.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ rtrim(url('/'), '/') }}/delete-account">
    <title>Penghapusan Akun — CUKON</title>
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
    <main class="mx-auto max-w-[1000px] px-5 pb-24 pt-36 sm:px-8 sm:pt-44">
        <!-- Hero Header -->
        <section class="mx-auto mb-14 max-w-3xl text-center sm:mb-20">
            <span class="inline-flex items-center gap-2 rounded-full border border-gold-500/30 bg-gold-500/10 px-4 py-1.5 text-xs font-semibold tracking-wider text-gold-500 uppercase">
                <span class="h-1.5 w-1.5 rounded-full bg-gold-500"></span>
                <span x-show="currentLang === 'id'" x-cloak>Kebijakan Privasi &amp; Penghapusan Akun</span>
                <span x-show="currentLang === 'en'" x-cloak>Privacy Policy &amp; Account Deletion</span>
            </span>
            <h1 class="mt-7 font-serif text-4xl leading-tight font-semibold tracking-tight text-white sm:text-5xl lg:text-6xl">
                <span x-show="currentLang === 'id'" x-cloak>Kelola Hak Akun Anda,</span>
                <span x-show="currentLang === 'en'" x-cloak>Manage Your Account Rights,</span>
                <span class="font-serif text-[#C8A65A] italic block mt-1">
                    <span x-show="currentLang === 'id'" x-cloak>Secara Transparan.</span>
                    <span x-show="currentLang === 'en'" x-cloak>With Complete Transparency.</span>
                </span>
            </h1>
            <p class="mx-auto mt-6 max-w-2xl text-sm leading-7 font-light text-white/60 sm:text-base">
                <span x-show="currentLang === 'id'" x-cloak>Kami menghormati hak Anda atas data pribadi. Halaman ini menjelaskan cara menghapus akun CUKON, data yang akan dihapus, serta pengecualian penyimpanan yang diwajibkan oleh hukum.</span>
                <span x-show="currentLang === 'en'" x-cloak>We respect your fundamental rights over personal data. This policy explains how to request CUKON account deletion, the scope of permanently deleted data, and mandatory legal retention exceptions.</span>
            </p>
        </section>

        <!-- Step-by-Step Sections -->
        <div class="space-y-6">
            <!-- 01: In-App Deletion -->
            <section class="rounded-3xl border border-border bg-panel p-6 transition-colors hover:border-gold-500/30 sm:p-9 shadow-lg">
                <div class="flex items-start gap-5 sm:gap-7">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">01</span>
                    <div class="min-w-0 flex-1">
                        <p class="mb-2 text-[11px] font-semibold tracking-[0.18em] text-gold-500 uppercase">
                            <span x-show="currentLang === 'id'" x-cloak>Penghapusan Instan</span>
                            <span x-show="currentLang === 'en'" x-cloak>Instant In-App Deletion</span>
                        </p>
                        <h2 class="font-serif text-xl leading-snug font-semibold text-white sm:text-2xl">
                            <span x-show="currentLang === 'id'" x-cloak>Hapus Mandiri Melalui Aplikasi Mobile</span>
                            <span x-show="currentLang === 'en'" x-cloak>Self-Service via Mobile App</span>
                        </h2>
                        <p class="mt-3 text-sm leading-7 text-white/55">
                            <span x-show="currentLang === 'id'" x-cloak>Hapus akun langsung dari perangkat Android atau iOS Anda melalui langkah berikut:</span>
                            <span x-show="currentLang === 'en'" x-cloak>Delete your account directly from your Android or iOS device with these simple steps:</span>
                        </p>
                        <ol class="mt-5 space-y-3 text-sm leading-6 text-white/75">
                            <li class="flex gap-3">
                                <span class="text-gold-500 font-semibold">01</span>
                                <span><span x-show="currentLang === 'id'" x-cloak>Buka aplikasi CUKON di perangkat Anda.</span><span x-show="currentLang === 'en'" x-cloak>Open the CUKON app on your device.</span></span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-gold-500 font-semibold">02</span>
                                <span><span x-show="currentLang === 'id'" x-cloak>Masuk ke tab menu <strong class="font-semibold text-white">Profil</strong>.</span><span x-show="currentLang === 'en'" x-cloak>Go to the <strong class="font-semibold text-white">Profile</strong> tab.</span></span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-gold-500 font-semibold">03</span>
                                <span><span x-show="currentLang === 'id'" x-cloak>Gulir ke bagian bawah, lalu tekan <strong class="font-semibold text-white">Hapus Akun</strong>.</span><span x-show="currentLang === 'en'" x-cloak>Scroll to the bottom, then tap <strong class="font-semibold text-white">Delete Account</strong>.</span></span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-gold-500 font-semibold">04</span>
                                <span><span x-show="currentLang === 'id'" x-cloak>Masukkan kata sandi untuk memverifikasi keamanan akun.</span><span x-show="currentLang === 'en'" x-cloak>Enter your password to verify account ownership.</span></span>
                            </li>
                            <li class="flex gap-3">
                                <span class="text-gold-500 font-semibold">05</span>
                                <span><span x-show="currentLang === 'id'" x-cloak>Konfirmasi penghapusan. Akun dan data pribadi akan dihapus permanen seketika.</span><span x-show="currentLang === 'en'" x-cloak>Confirm deletion. Your account and personal data will be wiped permanently.</span></span>
                            </li>
                        </ol>
                    </div>
                </div>
            </section>

            <!-- 02: Support Request Without App -->
            <section class="rounded-3xl border border-border bg-panel p-6 transition-colors hover:border-gold-500/30 sm:p-9 shadow-lg">
                <div class="flex items-start gap-5 sm:gap-7">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">02</span>
                    <div class="min-w-0 flex-1">
                        <p class="mb-2 text-[11px] font-semibold tracking-[0.18em] text-gold-500 uppercase">
                            <span x-show="currentLang === 'id'" x-cloak>Bantuan Pelanggan</span>
                            <span x-show="currentLang === 'en'" x-cloak>Customer Support</span>
                        </p>
                        <h2 class="font-serif text-xl leading-snug font-semibold text-white sm:text-2xl">
                            <span x-show="currentLang === 'id'" x-cloak>Permohonan Tanpa Aplikasi</span>
                            <span x-show="currentLang === 'en'" x-cloak>Manual Request via Email</span>
                        </h2>
                        <p class="mt-3 text-sm leading-7 text-white/55">
                            <span x-show="currentLang === 'id'" x-cloak>Jika Anda sudah mencopot pemasangan aplikasi atau kehilangan akses ke perangkat, kirim email ke</span>
                            <span x-show="currentLang === 'en'" x-cloak>If you uninstalled the app or lost device access, send an email to</span>
                            <a href="mailto:coglinetech@gmail.com?subject=%5BPermohonan%20Hapus%20Akun%20Cukon%5D" class="font-semibold text-gold-500 underline decoration-gold-500/40 underline-offset-4 transition hover:text-white">coglinetech@gmail.com</a>
                            <span x-show="currentLang === 'id'" x-cloak>atau hubungi kontak bantuan resmi kami.</span>
                            <span x-show="currentLang === 'en'" x-cloak>or contact our customer service.</span>
                        </p>
                        <div class="mt-5 rounded-2xl border border-border bg-dark p-4 sm:p-5">
                            <p class="text-xs font-semibold tracking-wider text-white/40 uppercase">Subjek email / Email Subject</p>
                            <p class="mt-1 break-words text-sm font-semibold text-white">[Permohonan Hapus Akun Cukon]</p>
                        </div>
                        <p class="mt-4 text-sm leading-7 text-white/65">
                            <span x-show="currentLang === 'id'" x-cloak>Cantumkan nama lengkap, email, dan nomor telepon yang terdaftar. Tim CUKON akan memverifikasi permohonan dan memproses penghapusan dalam waktu maksimal <strong class="font-semibold text-white">3x24 jam kerja</strong>.</span>
                            <span x-show="currentLang === 'en'" x-cloak>Please state your full name, registered email, and phone number. The CUKON team will verify and execute deletion within <strong class="font-semibold text-white">3 business days</strong>.</span>
                        </p>
                    </div>
                </div>
            </section>

            <!-- 03: Deleted Data Categories -->
            <section class="rounded-3xl border border-border bg-panel p-6 transition-colors hover:border-gold-500/30 sm:p-9 shadow-lg">
                <div class="flex items-start gap-5 sm:gap-7">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">03</span>
                    <div class="min-w-0 flex-1">
                        <p class="mb-2 text-[11px] font-semibold tracking-[0.18em] text-gold-500 uppercase">
                            <span x-show="currentLang === 'id'" x-cloak>Data Pengguna</span>
                            <span x-show="currentLang === 'en'" x-cloak>User Data Scope</span>
                        </p>
                        <h2 class="font-serif text-xl leading-snug font-semibold text-white sm:text-2xl">
                            <span x-show="currentLang === 'id'" x-cloak>Kategori Data yang Dihapus Permanen</span>
                            <span x-show="currentLang === 'en'" x-cloak>Categories of Permanently Deleted Data</span>
                        </h2>
                        <p class="mt-3 text-sm leading-7 text-white/55">
                            <span x-show="currentLang === 'id'" x-cloak>Setelah penghapusan akun berhasil diproses, data berikut akan dihapus secara permanen:</span>
                            <span x-show="currentLang === 'en'" x-cloak>Upon successful verification, the following data points will be irreversibly erased:</span>
                        </p>
                        <ul class="mt-5 space-y-3 text-sm leading-6 text-white/75">
                            <li class="flex gap-3">
                                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-gold-500"></span>
                                <span><strong class="font-semibold text-white"><span x-show="currentLang === 'id'" x-cloak>Profil &amp; identitas:</span><span x-show="currentLang === 'en'" x-cloak>Profile &amp; Identity:</span></strong> <span x-show="currentLang === 'id'" x-cloak>nama lengkap, alamat email, nomor telepon, preferensi, dan pengaturan pengguna.</span><span x-show="currentLang === 'en'" x-cloak>full name, email address, phone number, preferences, and account configuration.</span></span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-gold-500"></span>
                                <span><strong class="font-semibold text-white"><span x-show="currentLang === 'id'" x-cloak>Foto profil:</span><span x-show="currentLang === 'en'" x-cloak>Profile Photos:</span></strong> <span x-show="currentLang === 'id'" x-cloak>foto profil atau avatar yang tersimpan pada akun.</span><span x-show="currentLang === 'en'" x-cloak>avatar or uploaded profile pictures.</span></span>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-gold-500"></span>
                                <span><strong class="font-semibold text-white"><span x-show="currentLang === 'id'" x-cloak>Kredensial autentikasi:</span><span x-show="currentLang === 'en'" x-cloak>Authentication Credentials:</span></strong> <span x-show="currentLang === 'id'" x-cloak>password terenkripsi, token sesi aktif di semua perangkat, dan riwayat kode OTP.</span><span x-show="currentLang === 'en'" x-cloak>hashed passwords, active Sanctum bearer tokens, and OTP records.</span></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <!-- 04: Legal Retention Exceptions -->
            <section class="rounded-3xl border border-gold-500/25 bg-panel p-6 transition-colors sm:p-9 shadow-lg">
                <div class="flex items-start gap-5 sm:gap-7">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border border-gold-500/30 bg-gold-500/10 font-serif text-lg font-semibold text-gold-500">04</span>
                    <div class="min-w-0 flex-1">
                        <p class="mb-2 text-[11px] font-semibold tracking-[0.18em] text-gold-500 uppercase">
                            <span x-show="currentLang === 'id'" x-cloak>Pengecualian Hukum</span>
                            <span x-show="currentLang === 'en'" x-cloak>Statutory Exceptions</span>
                        </p>
                        <h2 class="font-serif text-xl leading-snug font-semibold text-white sm:text-2xl">
                            <span x-show="currentLang === 'id'" x-cloak>Kebijakan Retensi Data</span>
                            <span x-show="currentLang === 'en'" x-cloak>Mandatory Financial Retention</span>
                        </h2>
                        <p class="mt-3 text-sm leading-7 text-white/65">
                            <span x-show="currentLang === 'id'" x-cloak>Sesuai peraturan perundang-undangan serta ketentuan akuntansi dan perpajakan yang berlaku di Republik Indonesia, arsip invoice dan catatan transaksi keuangan dapat disimpan maksimal <strong class="font-semibold text-white">5 tahun</strong> untuk keperluan audit hukum dan pelaporan keuangan.</span>
                            <span x-show="currentLang === 'en'" x-cloak>Under applicable laws of the Republic of Indonesia regarding tax and accounting compliance, completed invoice and financial ledger archives must be preserved for up to <strong class="font-semibold text-white">5 years</strong> solely for regulatory audit purposes.</span>
                        </p>
                        <div class="mt-5 flex gap-3 rounded-2xl border border-gold-500/20 bg-gold-500/5 p-4 sm:p-5">
                            <span class="mt-0.5 text-gold-500" aria-hidden="true">◆</span>
                            <p class="text-sm leading-6 text-white/70">
                                <span x-show="currentLang === 'id'" x-cloak>Data transaksi yang wajib disimpan akan dianonimkan dan dilepaskan dari keterkaitan dengan identitas personal pengguna.</span>
                                <span x-show="currentLang === 'en'" x-cloak>All retained financial records are permanently pseudonymized and decoupled from direct user identities.</span>
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- ================= FOOTER (PERSIS 100% SEPERTI BERANDA & KEBIJAKAN PRIVASI) ================= -->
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
    <a href="https://wa.me/628976385872?text=Halo%20CS%20CUKON%2C%20saya%20ingin%20konsultasi%20mengenai%20penghapusan%20akun"
       target="_blank" rel="noopener noreferrer" aria-label="Bantuan CS CUKON"
       class="group fixed bottom-6 right-6 z-40 flex h-14 w-14 items-center justify-center rounded-full border border-emerald-300/40 bg-emerald-600 text-white shadow-[0_8px_30px_rgba(16,185,129,0.35)] transition-all duration-300 hover:scale-105 hover:bg-gold-500 hover:text-black">
        <span class="absolute inset-0 rounded-full bg-emerald-400/40 animate-ping"></span>
        <iconify-icon icon="bxl:whatsapp" class="relative z-10 text-3xl"></iconify-icon>
    </a>

</body>
</html>