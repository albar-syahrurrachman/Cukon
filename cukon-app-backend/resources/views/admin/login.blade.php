<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <title>Masuk — CUKON Admin</title>
    <link rel="icon" href="/favicon.ico">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,500;0,6..96,600;1,6..96,500;1,6..96,600&family=Instrument+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">


    @vite(['resources/css/app.css'])
    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        @keyframes rise {
            to {
                opacity: 1;
                transform: none;
            }
        }
        .animate-rise {
            opacity: 0;
            transform: translateY(14px);
            animation: rise 0.6s cubic-bezier(0.16, 1, 0.3, 1) 0.1s forwards;
        }
        @media (prefers-reduced-motion: reduce) {
            * { animation-duration: .001ms !important; transition-duration: .001ms !important; }
            .animate-rise { opacity: 1 !important; transform: none !important; }
        }
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        input:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
            -webkit-text-fill-color: #15171B !important;
            caret-color: #15171B !important;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>
</head>
<body class="bg-[#FAFAF7] text-[#15171B] font-sans antialiased selection:bg-[#A9782F]/20">

    <div class="min-h-screen lg:min-h-svh grid grid-cols-1 lg:grid-cols-[1.05fr_1fr]">

        <!-- BRAND PANEL -->
        <x-admin.brand-panel :cms="$cms ?? []" />

        <!-- FORM PANEL -->
        <div class="flex items-center justify-center p-6 sm:p-10 lg:p-14 relative bg-[#FAFAF7]">
            <div class="w-full max-w-[380px] animate-rise">

                <div class="inline-flex items-center gap-1.5 font-mono text-[10.5px] tracking-[0.1em] uppercase text-[#7C5A22] bg-[rgba(169,120,47,0.08)] border border-[#A9782F]/25 px-2.5 py-1 rounded-full mb-5.5">
                    Panel Admin
                </div>

                <h2 class="font-serif font-medium text-[29px] tracking-[-0.01em] text-[#15171B] mb-2 leading-tight">
                    Selamat Datang Kembali
                </h2>
                <p class="text-[#5B5E66] text-[14.5px] mb-8.5">
                    Masuk untuk mengelola operasional CUKON hari ini.
                </p>

                {{-- Error Notification with Alpine.js Dismissal --}}
                @if($errors->any())
                <div class="error-note flex items-start gap-2.5 bg-[rgba(210,80,79,0.07)] border border-[rgba(210,80,79,0.25)] text-[#D2504F] text-[13px] p-3 rounded-[9px] mb-5.5 leading-[1.5]"
                     x-data="{ show: true }"
                     x-show="show"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 transform scale-100"
                     x-transition:leave-end="opacity-0 transform scale-95">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 8v5M12 16h.01"/>
                    </svg>
                    <div class="flex-1">
                        <span>{{ $errors->first() }}</span>
                    </div>
                    <button type="button" @click="show = false" class="shrink-0 text-[#D2504F]/60 hover:text-[#D2504F] p-0.5 rounded cursor-pointer transition-colors" aria-label="Tutup pesan error">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M18 6 6 18M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                @endif

                {{-- Login Form --}}
                <form method="POST" action="{{ Route::has('admin.login.submit') ? route('admin.login.submit') : route('admin.login') }}" novalidate id="loginForm">
                    @csrf

                    {{-- Email Field --}}
                    <div class="mb-5">
                        <label for="email" class="block text-[13px] font-semibold mb-2 text-[#15171B]">Email</label>
                        <div class="relative flex items-center">
                            <svg class="absolute left-3.5 w-[17px] h-[17px] text-[#9096A0] pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>
                            </svg>
                            <input type="email"
                                   id="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   placeholder="admin@cukon.com"
                                   autocomplete="username"
                                   required
                                   class="w-full py-[13px] pr-3.5 pl-[42px] border border-[#D2CCBD] rounded-[9px] font-sans text-[14.5px] bg-white text-[#15171B] placeholder-[#9096A0] transition-all duration-200 ease-in-out focus:border-[#A9782F] focus:ring-[3px] focus:ring-[#A9782F]/[0.08] focus:outline-none">
                        </div>
                    </div>

                    {{-- Password Field with Alpine toggle --}}
                    <div class="mb-5" x-data="{ showPassword: false }">
                        <label for="password" class="block text-[13px] font-semibold mb-2 text-[#15171B]">Kata Sandi</label>
                        <div class="relative flex items-center">
                            <svg class="absolute left-3.5 w-[17px] h-[17px] text-[#9096A0] pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            </svg>
                            <input :type="showPassword ? 'text' : 'password'"
                                   id="password"
                                   name="password"
                                   placeholder="••••••••"
                                   autocomplete="current-password"
                                   required
                                   class="w-full py-[13px] pl-[42px] pr-[42px] border border-[#D2CCBD] rounded-[9px] font-sans text-[14.5px] bg-white text-[#15171B] placeholder-[#9096A0] transition-all duration-200 ease-in-out focus:border-[#A9782F] focus:ring-[3px] focus:ring-[#A9782F]/[0.08] focus:outline-none">
                            <button type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-3 p-1 text-[#9096A0] hover:text-[#5B5E66] focus:outline-none cursor-pointer flex items-center justify-center transition-colors"
                                    :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
                                <svg x-show="!showPassword" class="w-[17px] h-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="showPassword" x-cloak class="w-[17px] h-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24m-3.53-7.05A10.97 10.97 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61M2 2l20 20"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Remember Me --}}
                    <div class="flex items-center mb-7 text-[13.5px]">
                        <label class="flex items-center gap-2 text-[#5B5E66] cursor-pointer select-none">
                            <input type="checkbox" name="remember" class="w-[15px] h-[15px] accent-[#7C5A22] rounded cursor-pointer">
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    {{-- Submit Button --}}
                    <button type="submit" class="w-full p-[14.5px] bg-[#15171B] text-[#FAFAF7] border-error/25 rounded-[9px] font-sans font-semibold text-[15px] cursor-pointer flex items-center justify-center gap-2 transition duration-200 ease-in-out hover:bg-[#7C5A22] hover:-translate-y-px hover:shadow-[0_10px_24px_-10px_rgba(124,90,34,0.5)] active:translate-y-0">
                        <span>Masuk</span>
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M5 12h14M13 6l6 6-6 6"/>
                        </svg>
                    </button>
                </form>

                {{-- Back to Home --}}
                <a class="inline-flex items-center gap-1.5 text-[13.5px] text-[#5B5E66] hover:text-[#7C5A22] mt-8.5 transition-colors" href="{{ url('/') }}">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M19 12H5M11 18l-6-6 6-6"/>
                    </svg>
                    <span>Kembali ke Beranda</span>
                </a>

                {{-- Footer --}}
                <p class="mt-10 text-[12px] text-[#9096A0]">&copy; {{ date('Y') }} Cukon. All Rights Reserved.</p>
            </div>
        </div>

    </div>

</body>
</html>
