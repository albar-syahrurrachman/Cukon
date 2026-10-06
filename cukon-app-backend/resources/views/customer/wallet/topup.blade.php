<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <title>Top-Up Saldo Wallet — CUKON</title>
    <link rel="icon" href="/favicon.ico">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:ital,opsz,wght@0,6..96,500;0,6..96,600;1,6..96,500;1,6..96,600&family=Instrument+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&family=Manrope:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
    <!-- Alpine.js CDN -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#FAFAF7] text-[#15171B] font-sans antialiased selection:bg-[#A9782F]/20 min-h-screen flex flex-col">

    <!-- Header / Navbar -->
    <header class="bg-white border-b border-[#E4E0D7] sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <img src="{{ asset('assets/logo_cukon.png') }}" alt="CUKON" class="h-10 w-auto object-contain">
            </a>
            <div class="flex items-center gap-4">
                <div class="flex items-center gap-2 bg-[#FAFAF7] border border-[#E4E0D7] px-3.5 py-1.5 rounded-full text-xs font-medium text-[#5B5E66]">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="font-semibold text-[#15171B]">{{ $user->name ?? 'Pelanggan' }}</span>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-1 py-8 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto w-full">

        <!-- Page Header -->
        <div class="mb-8">
            <div class="inline-flex items-center gap-1.5 font-mono text-[11px] tracking-[0.08em] uppercase text-[#7C5A22] bg-[rgba(169,120,47,0.08)] border border-[#A9782F]/25 px-2.5 py-1 rounded-full mb-3">
                Cashless Payment System
            </div>
            <h1 class="font-serif text-3xl sm:text-4xl font-medium text-[#15171B] tracking-tight">
                Top-Up Saldo CUKON Wallet
            </h1>
            <p class="text-[#5B5E66] text-sm sm:text-base mt-1">
                Isi saldo dompet Anda dengan transfer bank manual untuk transaksi potong rambut yang mudah dan aman.
            </p>
        </div>

        <!-- Success Notification -->
        @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-transition class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl p-4 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="flex-1 text-sm font-medium">
                {{ session('success') }}
            </div>
            <button @click="show = false" class="text-emerald-500 hover:text-emerald-700">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 6L6 18M6 6l12 12" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
        @endif

        <!-- Error Notification -->
        @if($errors->any())
        <div x-data="{ show: true }" x-show="show" x-transition class="mb-6 bg-red-50 border border-red-200 text-red-800 rounded-xl p-4 flex items-start gap-3 shadow-xs">
            <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <div class="flex-1 text-sm">
                <p class="font-semibold mb-1">Pengajuan top-up gagal diproses:</p>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button @click="show = false" class="text-red-500 hover:text-red-700">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 6L6 18M6 6l12 12" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
        @endif

        <!-- Top Overview: Balance & Account Info Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
            <!-- Balance Card -->
            <div class="bg-[#15171B] text-white rounded-2xl p-6 relative overflow-hidden shadow-md flex flex-col justify-between">
                <div class="absolute -right-8 -bottom-8 opacity-10 text-white pointer-events-none">
                    <svg class="w-44 h-44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
                    </svg>
                </div>
                <div>
                    <div class="text-[#9BA0A9] text-xs font-mono tracking-wider uppercase mb-1">Saldo Tersedia</div>
                    <div class="font-serif text-3xl sm:text-4xl font-medium tracking-tight text-[#F3F1EC]">
                        Rp {{ number_format($wallet?->balance ?? 0, 0, ',', '.') }}
                    </div>
                </div>
                <div class="mt-6 pt-4 border-t border-white/10 flex items-center justify-between text-xs text-[#9BA0A9]">
                    <span>Saldo Tertahan (Escrow):</span>
                    <span class="font-mono text-amber-400 font-semibold">Rp {{ number_format($wallet?->held_balance ?? 0, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Bank Transfer Information Card 1 -->
            <div class="bg-white border border-[#E4E0D7] rounded-2xl p-5 shadow-xs flex flex-col justify-between"
                 x-data="{ copied: false, text: '8820192384' }">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-100">
                            Bank BCA
                        </span>
                        <span class="text-xs text-[#9096A0]">Otomatis Dicek</span>
                    </div>
                    <div class="font-mono text-lg font-bold text-[#15171B] tracking-wider mb-1">
                        8820 192 384
                    </div>
                    <div class="text-xs text-[#5B5E66]">a.n. PT Cukon Barber Indonesia</div>
                </div>
                <div class="mt-4 pt-3 border-t border-[#F0ECE1]">
                    <button type="button"
                            @click="navigator.clipboard.writeText(text); copied = true; setTimeout(() => copied = false, 2000)"
                            class="w-full text-xs font-semibold text-[#7C5A22] bg-[#FAFAF7] hover:bg-[#F0ECE1] border border-[#D2CCBD] py-2 px-3 rounded-lg transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                        </svg>
                        <span x-text="copied ? '✓ Nomor Rekening Tersalin!' : 'Salin Nomor Rekening'"></span>
                    </button>
                </div>
            </div>

            <!-- Bank Transfer Information Card 2 -->
            <div class="bg-white border border-[#E4E0D7] rounded-2xl p-5 shadow-xs flex flex-col justify-between"
                 x-data="{ copied: false, text: '1370019283847' }">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-100">
                            Bank Mandiri
                        </span>
                        <span class="text-xs text-[#9096A0]">Otomatis Dicek</span>
                    </div>
                    <div class="font-mono text-lg font-bold text-[#15171B] tracking-wider mb-1">
                        137 001 928 3847
                    </div>
                    <div class="text-xs text-[#5B5E66]">a.n. PT Cukon Barber Indonesia</div>
                </div>
                <div class="mt-4 pt-3 border-t border-[#F0ECE1]">
                    <button type="button"
                            @click="navigator.clipboard.writeText(text); copied = true; setTimeout(() => copied = false, 2000)"
                            class="w-full text-xs font-semibold text-[#7C5A22] bg-[#FAFAF7] hover:bg-[#F0ECE1] border border-[#D2CCBD] py-2 px-3 rounded-lg transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                        </svg>
                        <span x-text="copied ? '✓ Nomor Rekening Tersalin!' : 'Salin Nomor Rekening'"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Form & Instructions Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start mb-12">
            
            <!-- Left: Top-Up Form with Alpine.js -->
            <div class="lg:col-span-7 bg-white border border-[#E4E0D7] rounded-2xl p-6 sm:p-8 shadow-xs"
                 x-data="topUpForm()">
                
                <div class="border-b border-[#E4E0D7] pb-4 mb-6">
                    <h2 class="font-serif text-xl font-semibold text-[#15171B]">Form Pengajuan Top-Up</h2>
                    <p class="text-xs text-[#5B5E66] mt-1">Isi nominal transfer dan unggah foto/screenshot bukti transfer.</p>
                </div>

                <form method="POST" action="{{ route('customer.wallet.topup.store') }}" enctype="multipart/form-data" @submit="handleSubmit($event)">
                    @csrf

                    <!-- Nominal Input -->
                    <div class="mb-6">
                        <label for="amount" class="block text-xs font-semibold uppercase tracking-wider text-[#5B5E66] mb-2">
                            Nominal Top-Up (Rp) <span class="text-red-500">*</span>
                        </label>
                        <div class="relative flex items-center">
                            <div class="absolute left-4 pointer-events-none font-semibold text-sm text-[#7C5A22]">
                                Rp
                            </div>
                            <input type="number"
                                   id="amount"
                                   name="amount"
                                   x-model="amount"
                                   min="1"
                                   step="1"
                                   placeholder="Contoh: 100000"
                                   required
                                   class="w-full py-3 pl-12 pr-4 bg-[#FAFAF7] border border-[#D2CCBD] rounded-xl text-base font-semibold text-[#15171B] placeholder-[#9096A0] focus:bg-white focus:border-[#A9782F] focus:ring-2 focus:ring-[#A9782F]/15 outline-none transition-all">
                        </div>

                        <!-- Preset Amount Buttons -->
                        <div class="mt-3 flex flex-wrap gap-2">
                            <template x-for="preset in presets" :key="preset.val">
                                <button type="button"
                                        @click="setAmount(preset.val)"
                                        :class="amount == preset.val ? 'bg-[#7C5A22] text-white border-[#7C5A22]' : 'bg-[#FAFAF7] text-[#5B5E66] border-[#E4E0D7] hover:border-[#7C5A22] hover:text-[#7C5A22]'"
                                        class="text-xs font-medium px-3 py-1.5 rounded-lg border transition-all cursor-pointer">
                                    <span x-text="preset.label"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Proof Upload with Alpine.js Preview -->
                    <div class="mb-6">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-[#5B5E66] mb-2">
                            Bukti Transfer (Maks. 2MB) <span class="text-red-500">*</span>
                        </label>

                        <!-- Upload Dropzone Area (When no file selected) -->
                        <div x-show="!previewUrl"
                             @dragover.prevent="isDragging = true"
                             @dragleave.prevent="isDragging = false"
                             @drop.prevent="handleDrop($event)"
                             :class="isDragging ? 'border-[#A9782F] bg-[#A9782F]/5' : 'border-[#D2CCBD] bg-[#FAFAF7] hover:border-[#A9782F]'"
                             class="border-2 border-dashed rounded-xl p-6 text-center cursor-pointer transition-colors relative">
                            
                            <input type="file"
                                   id="proof"
                                   name="proof"
                                   accept="image/jpeg,image/png,image/jpg,image/webp"
                                   required
                                   @change="handleFileSelect($event)"
                                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">

                            <div class="flex flex-col items-center justify-center pointer-events-none">
                                <div class="w-12 h-12 rounded-full bg-[rgba(169,120,47,0.1)] text-[#7C5A22] flex items-center justify-center mb-3">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <p class="text-sm font-semibold text-[#15171B] mb-1">
                                    Klik atau seret file bukti transfer ke sini
                                </p>
                                <p class="text-xs text-[#9096A0]">
                                    Format: JPG, PNG, WEBP (Maksimal ukuran 2MB)
                                </p>
                            </div>
                        </div>

                        <!-- Alpine.js Image Preview State -->
                        <div x-show="previewUrl" x-cloak class="border border-[#E4E0D7] bg-[#FAFAF7] rounded-xl p-4">
                            <div class="flex items-start gap-4">
                                <div class="w-24 h-24 rounded-lg overflow-hidden border border-[#D2CCBD] bg-white shrink-0 relative group">
                                    <img :src="previewUrl" alt="Preview Bukti" class="w-full h-full object-cover">
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-100 text-emerald-800">
                                            File Terpilih
                                        </span>
                                        <span class="text-xs font-mono text-[#5B5E66]" x-text="fileSizeText"></span>
                                    </div>
                                    <p class="text-xs font-medium text-[#15171B] truncate mt-1.5" x-text="fileName"></p>
                                    <p class="text-[11px] text-[#9096A0] mt-0.5">Bukti transfer siap diunggah.</p>
                                    
                                    <button type="button"
                                            @click="removeFile()"
                                            class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-red-600 hover:text-red-700 cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                        Ganti File
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Client-side File Error Alert -->
                        <div x-show="errorMessage" x-cloak class="mt-2 text-xs text-red-600 flex items-center gap-1.5 font-medium">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            <span x-text="errorMessage"></span>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit"
                            :disabled="submitting || (errorMessage !== '')"
                            class="w-full py-3.5 px-6 bg-[#15171B] hover:bg-[#7C5A22] text-white font-semibold rounded-xl text-sm transition-all duration-150 flex items-center justify-center gap-2 cursor-pointer shadow-sm hover:shadow disabled:opacity-50 disabled:cursor-not-allowed">
                        <template x-if="!submitting">
                            <span class="flex items-center gap-2">
                                <span>Ajukan Top-Up Saldo</span>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                </svg>
                            </span>
                        </template>
                        <template x-if="submitting">
                            <span class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Mengunggah Bukti Transfer...</span>
                            </span>
                        </template>
                    </button>
                </form>
            </div>

            <!-- Right: Instructions & Steps -->
            <div class="lg:col-span-5 space-y-6">
                
                <div class="bg-white border border-[#E4E0D7] rounded-2xl p-6 shadow-xs">
                    <h3 class="font-serif text-lg font-semibold text-[#15171B] mb-4">Panduan Pengisian Saldo</h3>
                    
                    <ol class="space-y-4 text-xs sm:text-sm text-[#5B5E66]">
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#7C5A22] text-white flex items-center justify-center font-mono font-bold text-xs shrink-0">1</span>
                            <div>
                                <span class="font-semibold text-[#15171B]">Pilih Rekening Tujuan</span>
                                <p class="text-xs text-[#5B5E66] mt-0.5">Transfer sesuai nominal yang ingin diisikan ke salah satu rekening BCA atau Mandiri resmi CUKON.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#7C5A22] text-white flex items-center justify-center font-mono font-bold text-xs shrink-0">2</span>
                            <div>
                                <span class="font-semibold text-[#15171B]">Simpan Bukti Pembayaran</span>
                                <p class="text-xs text-[#5B5E66] mt-0.5">Ambil tangkapan layar (screenshot) atau foto resi transfer ATM/m-banking Anda.</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#7C5A22] text-white flex items-center justify-center font-mono font-bold text-xs shrink-0">3</span>
                            <div>
                                <span class="font-semibold text-[#15171B]">Isi Form & Upload</span>
                                <p class="text-xs text-[#5B5E66] mt-0.5">Ketik nominal persis dan lampirkan bukti foto (maksimal 2MB).</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-6 h-6 rounded-full bg-[#7C5A22] text-white flex items-center justify-center font-mono font-bold text-xs shrink-0">4</span>
                            <div>
                                <span class="font-semibold text-[#15171B]">Verifikasi Tim Admin</span>
                                <p class="text-xs text-[#5B5E66] mt-0.5">Admin akan memverifikasi mutasi rekening dan saldo akan otomatis bertambah ke akun Anda.</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <div class="bg-[rgba(169,120,47,0.06)] border border-[#A9782F]/20 rounded-2xl p-5 text-xs text-[#7C5A22]">
                    <div class="flex items-center gap-2 font-semibold mb-1.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Keamanan Saldo Terjamin</span>
                    </div>
                    <p class="leading-relaxed text-[#5B5E66]">
                        Saldo Anda dilindungi dengan sistem escrow. Saat Anda memesan layanan potong rambut, saldo hanya akan dikunci sementara dan baru diteruskan ke barber setelah layanan selesai secara tuntas.
                    </p>
                </div>

            </div>
        </div>

        <!-- Recent Transactions Section -->
        <div class="bg-white border border-[#E4E0D7] rounded-2xl p-6 sm:p-8 shadow-xs">
            <div class="flex items-center justify-between border-b border-[#E4E0D7] pb-4 mb-6">
                <div>
                    <h2 class="font-serif text-xl font-semibold text-[#15171B]">Riwayat Permintaan Top-Up</h2>
                    <p class="text-xs text-[#5B5E66] mt-0.5">Daftar transaksi pengajuan isi saldo Anda sebelumnya.</p>
                </div>
            </div>

            @if($recentTransactions->isEmpty())
            <div class="text-center py-10">
                <div class="w-12 h-12 rounded-full bg-[#FAFAF7] border border-[#E4E0D7] text-[#9096A0] flex items-center justify-center mx-auto mb-3">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
                <h4 class="text-sm font-semibold text-[#15171B] mb-1">Belum Ada Pengajuan Top-Up</h4>
                <p class="text-xs text-[#9096A0]">Pengajuan top-up yang Anda buat akan muncul di sini.</p>
            </div>
            @else
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#E4E0D7] text-[11px] font-semibold uppercase tracking-wider text-[#9096A0]">
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Nominal</th>
                            <th class="py-3 px-4">Bukti Transfer</th>
                            <th class="py-3 px-4 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4E0D7] text-xs">
                        @foreach($recentTransactions as $tx)
                        <tr class="hover:bg-[#FAFAF7] transition-colors">
                            <td class="py-3.5 px-4 font-mono text-[#5B5E66]">
                                {{ $tx->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-[#15171B]">
                                Rp {{ number_format($tx->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($tx->proof)
                                <a href="{{ Storage::url($tx->proof) }}" target="_blank" class="inline-flex items-center gap-1 text-[#7C5A22] hover:underline font-medium">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    Lihat Bukti
                                </a>
                                @else
                                <span class="text-[#9096A0]">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @if($tx->status === 'pending')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                    Menunggu Verifikasi
                                </span>
                                @elseif($tx->status === 'approved')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    Disetujui
                                </span>
                                @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-50 text-red-800 border border-red-200">
                                    {{ ucfirst($tx->status) }}
                                </span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </div>

    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-[#E4E0D7] py-6 text-center text-xs text-[#9096A0]">
        &copy; {{ date('Y') }} PT Cukon Barber Indonesia. Seluruh hak cipta dilindungi.
    </footer>

    <!-- Alpine.js Form Logic -->
    <script>
        function topUpForm() {
            return {
                amount: '',
                isDragging: false,
                previewUrl: null,
                fileName: '',
                fileSizeText: '',
                errorMessage: '',
                submitting: false,
                presets: [
                    { val: 50000, label: 'Rp 50.000' },
                    { val: 100000, label: 'Rp 100.000' },
                    { val: 200000, label: 'Rp 200.000' },
                    { val: 500000, label: 'Rp 500.000' },
                    { val: 1000000, label: 'Rp 1.000.000' }
                ],
                setAmount(val) {
                    this.amount = val;
                },
                handleFileSelect(e) {
                    const files = e.target.files;
                    if (files && files[0]) {
                        this.processFile(files[0]);
                    }
                },
                handleDrop(e) {
                    this.isDragging = false;
                    const files = e.dataTransfer.files;
                    if (files && files[0]) {
                        const fileInput = document.getElementById('proof');
                        fileInput.files = files;
                        this.processFile(files[0]);
                    }
                },
                processFile(file) {
                    this.errorMessage = '';
                    const maxSize = 2 * 1024 * 1024; // 2MB in bytes

                    if (!file.type.startsWith('image/')) {
                        this.errorMessage = 'File harus berupa gambar (JPG, PNG, WEBP).';
                        this.removeFile();
                        return;
                    }

                    if (file.size > maxSize) {
                        this.errorMessage = 'Ukuran file melebihi batas 2MB (' + (file.size / (1024*1024)).toFixed(2) + 'MB).';
                        this.removeFile();
                        return;
                    }

                    this.fileName = file.name;
                    this.fileSizeText = (file.size / 1024).toFixed(1) + ' KB';
                    this.previewUrl = URL.createObjectURL(file);
                },
                removeFile() {
                    this.previewUrl = null;
                    this.fileName = '';
                    this.fileSizeText = '';
                    const fileInput = document.getElementById('proof');
                    if (fileInput) {
                        fileInput.value = '';
                    }
                },
                handleSubmit(e) {
                    if (this.errorMessage) {
                        e.preventDefault();
                        return;
                    }
                    this.submitting = true;
                }
            };
        }
    </script>
</body>
</html>
