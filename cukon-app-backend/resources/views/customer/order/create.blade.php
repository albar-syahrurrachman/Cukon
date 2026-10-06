<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <title>Pesan Layanan CUKON — Barbershop on Demand</title>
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
<body class="bg-[#FAFAF7] text-[#15171B] font-sans antialiased selection:bg-[#A9782F]/20 min-h-screen flex flex-col"
      x-data="orderForm({{ json_encode($services) }}, {{ json_encode($products) }}, {{ (float) ($wallet?->balance ?? 0) }})">

    <!-- Header / Navbar -->
    <header class="bg-white border-b border-[#E4E0D7] sticky top-0 z-30">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <img src="{{ asset('assets/logo_cukon.png') }}" alt="CUKON" class="h-10 w-auto object-contain">
            </a>
            <div class="flex items-center gap-4">
                <a href="{{ route('customer.wallet.topup') }}" class="flex items-center gap-2 bg-[#FAFAF7] hover:bg-[#F0ECE1] border border-[#E4E0D7] px-3.5 py-1.5 rounded-full text-xs font-medium text-[#5B5E66] transition-colors">
                    <span class="w-2 h-2 rounded-full {{ ($wallet?->balance ?? 0) > 0 ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <span>Saldo: <strong class="text-[#15171B] font-mono">Rp {{ number_format($wallet?->balance ?? 0, 0, ',', '.') }}</strong></span>
                </a>
                <div class="hidden sm:flex items-center gap-2 bg-[#FAFAF7] border border-[#E4E0D7] px-3.5 py-1.5 rounded-full text-xs font-semibold text-[#15171B]">
                    {{ $user->name ?? 'Pelanggan' }}
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 py-8 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto w-full">

        <!-- Page Header -->
        <div class="mb-8">
            <div class="inline-flex items-center gap-1.5 font-mono text-[11px] tracking-[0.08em] uppercase text-[#7C5A22] bg-[rgba(169,120,47,0.08)] border border-[#A9782F]/25 px-2.5 py-1 rounded-full mb-3">
                Executive On-Demand Barbershop
            </div>
            <h1 class="font-serif text-3xl sm:text-4xl font-medium text-[#15171B] tracking-tight">
                Pesan Layanan Potong Rambut
            </h1>
            <p class="text-[#5B5E66] text-sm sm:text-base mt-1">
                Pilih layanan, tentukan lokasi cukur, dan setujui SOP standar sebelum barber meluncur.
            </p>
        </div>

        <!-- Wallet Alert / Flash Error -->
        @if($errors->has('wallet') || $errors->has('error'))
        <div x-data="{ show: true }" x-show="show" class="mb-6 bg-red-50 border border-red-200 text-red-800 rounded-2xl p-5 shadow-xs">
            <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div class="flex-1 text-sm">
                    <div class="font-semibold mb-1">Gagal Membuat Pesanan:</div>
                    <p class="text-xs sm:text-sm text-red-700">
                        {{ $errors->first('wallet') ?: $errors->first('error') }}
                    </p>
                    <div class="mt-3">
                        <a href="{{ route('customer.wallet.topup') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-white bg-red-700 hover:bg-red-800 px-3.5 py-1.5 rounded-lg transition-colors shadow-xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                            Isi Saldo Wallet Sekarang
                        </a>
                    </div>
                </div>
                <button @click="show = false" class="text-red-500 hover:text-red-700">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 6L6 18M6 6l12 12" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </div>
        </div>
        @endif

        <!-- Wallet Balance Banner -->
        <div class="bg-gradient-to-r from-[#15171B] to-[#25282F] text-white rounded-2xl p-6 mb-8 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="text-[#9BA0A9] text-xs font-mono tracking-wider uppercase mb-1">Saldo Dompet Tersedia</div>
                <div class="font-serif text-3xl font-medium tracking-tight text-[#F3F1EC]">
                    Rp {{ number_format($wallet?->balance ?? 0, 0, ',', '.') }}
                </div>
                <div class="text-xs text-[#9BA0A9] mt-1">
                    Dana akan ditahan sementara di Escrow saat order dimulai dan diteruskan ke Barber setelah layanan selesai.
                </div>
            </div>
            <div class="shrink-0">
                <a href="{{ route('customer.wallet.topup') }}" class="inline-flex items-center gap-2 bg-[#A9782F] hover:bg-[#8C6420] text-white text-xs font-semibold px-4 py-2.5 rounded-xl transition-all shadow-sm">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Top-Up Saldo
                </a>
            </div>
        </div>

        <!-- Form Grid -->
        <form id="orderForm" method="POST" action="{{ route('customer.order.store') }}" @submit.prevent="openSopModal()">
            @csrf
            <input type="hidden" name="payment_method" value="wallet">
            <input type="hidden" name="sop_agreed" value="1">
            <input type="hidden" name="lat" :value="lat">
            <input type="hidden" name="lng" :value="lng">

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start mb-12">
                
                <!-- Left: Service & Product Selection + Address -->
                <div class="lg:col-span-7 space-y-6">

                    <!-- Services Section -->
                    <div class="bg-white border border-[#E4E0D7] rounded-2xl p-6 shadow-xs">
                        <div class="border-b border-[#E4E0D7] pb-4 mb-5 flex items-center justify-between">
                            <div>
                                <h2 class="font-serif text-xl font-semibold text-[#15171B]">1. Pilih Layanan Cukur</h2>
                                <p class="text-xs text-[#5B5E66] mt-0.5">Pilih minimal satu layanan potong rambut eksekutif.</p>
                            </div>
                            <span class="text-xs font-mono font-semibold px-2.5 py-1 rounded-full bg-[#FAFAF7] border border-[#E4E0D7] text-[#7C5A22]">
                                <span x-text="selectedServices.length"></span> Layanan Dipilih
                            </span>
                        </div>

                        <div class="space-y-3">
                            @foreach($services as $srv)
                            <label class="block relative border rounded-xl p-4 cursor-pointer transition-all"
                                   :class="selectedServices.includes({{ $srv->id }}) ? 'border-[#A9782F] bg-[rgba(169,120,47,0.04)] shadow-xs ring-1 ring-[#A9782F]' : 'border-[#E4E0D7] bg-[#FAFAF7] hover:border-[#D2CCBD]'">
                                <div class="flex items-start gap-3.5">
                                    <input type="checkbox"
                                           name="service_ids[]"
                                           value="{{ $srv->id }}"
                                           x-model.number="selectedServices"
                                           class="mt-1 w-4 h-4 rounded text-[#A9782F] focus:ring-[#A9782F] border-[#D2CCBD] cursor-pointer">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <h3 class="text-sm font-semibold text-[#15171B]">{{ $srv->name }}</h3>
                                            <span class="font-mono text-sm font-bold text-[#7C5A22] shrink-0">
                                                Rp {{ number_format($srv->price, 0, ',', '.') }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-[#5B5E66] mt-1 leading-relaxed">{{ $srv->description }}</p>
                                        <div class="flex items-center gap-3 mt-2 text-[11px] text-[#9096A0]">
                                            <span class="inline-flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                {{ $srv->estimated_duration_minutes }} Menit
                                            </span>
                                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-stone-100 text-[#5B5E66] font-medium">
                                                {{ $srv->category }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>

                    <!-- Products Section (Add-ons) -->
                    @if($products->isNotEmpty())
                    <div class="bg-white border border-[#E4E0D7] rounded-2xl p-6 shadow-xs">
                        <div class="border-b border-[#E4E0D7] pb-4 mb-5">
                            <h2 class="font-serif text-xl font-semibold text-[#15171B]">2. Produk Grooming (Opsional)</h2>
                            <p class="text-xs text-[#5B5E66] mt-0.5">Beli pomade, minyak rambut, atau tonic yang dibawakan langsung oleh barber.</p>
                        </div>

                        <div class="space-y-3">
                            @foreach($products as $prod)
                            <div class="flex items-center justify-between p-3.5 bg-[#FAFAF7] border border-[#E4E0D7] rounded-xl text-xs">
                                <div>
                                    <div class="font-semibold text-sm text-[#15171B]">{{ $prod->name }}</div>
                                    <div class="font-mono text-[#7C5A22] font-medium mt-0.5">Rp {{ number_format($prod->price, 0, ',', '.') }}</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <template x-if="productQuantities[{{ $prod->id }}] > 0">
                                        <div class="flex items-center gap-2 bg-white border border-[#D2CCBD] rounded-lg px-2 py-1">
                                            <button type="button" @click="decrementProduct({{ $prod->id }})" class="text-[#7C5A22] font-bold px-1 hover:text-black">-</button>
                                            <span class="font-mono font-semibold" x-text="productQuantities[{{ $prod->id }}]"></span>
                                            <button type="button" @click="incrementProduct({{ $prod->id }})" class="text-[#7C5A22] font-bold px-1 hover:text-black">+</button>
                                            <input type="hidden" name="product_ids[]" :value="{{ $prod->id }}">
                                            <input type="hidden" :name="'product_quantities[' + {{ $prod->id }} + ']'" :value="productQuantities[{{ $prod->id }}]">
                                        </div>
                                    </template>
                                    <template x-if="!productQuantities[{{ $prod->id }}]">
                                        <button type="button" @click="incrementProduct({{ $prod->id }})" class="px-3 py-1.5 bg-white hover:bg-[#F0ECE1] text-[#7C5A22] font-semibold border border-[#D2CCBD] rounded-lg transition-colors cursor-pointer">
                                            + Tambah
                                        </button>
                                    </template>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <!-- Location & Address Section -->
                    <div class="bg-white border border-[#E4E0D7] rounded-2xl p-6 shadow-xs">
                        <div class="border-b border-[#E4E0D7] pb-4 mb-5 flex items-center justify-between">
                            <div>
                                <h2 class="font-serif text-xl font-semibold text-[#15171B]">3. Alamat Lokasi Cukur</h2>
                                <p class="text-xs text-[#5B5E66] mt-0.5">Pastikan lokasi berada di Teras/Halaman atau Ruang Tamu.</p>
                            </div>
                            <button type="button" @click="detectLocation()" class="inline-flex items-center gap-1.5 text-xs font-medium text-[#7C5A22] bg-[rgba(169,120,47,0.08)] border border-[#A9782F]/30 px-3 py-1.5 rounded-lg hover:bg-[rgba(169,120,47,0.15)] transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span x-text="locationLoading ? 'Mendeteksi...' : 'Pakai GPS Saya'"></span>
                            </button>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label for="address_detail" class="block text-xs font-semibold uppercase tracking-wider text-[#5B5E66] mb-2">
                                    Detail Alamat Lengkap & Patokan <span class="text-red-500">*</span>
                                </label>
                                <textarea id="address_detail"
                                          name="address_detail"
                                          x-model="addressDetail"
                                          rows="3"
                                          required
                                          placeholder="Contoh: Jl. Sudirman No. 12, Pagar Hitam, Samping Alfamart. Cukur di area teras depan."
                                          class="w-full py-3 px-4 bg-[#FAFAF7] border border-[#D2CCBD] rounded-xl text-sm text-[#15171B] placeholder-[#9096A0] focus:bg-white focus:border-[#A9782F] focus:ring-2 focus:ring-[#A9782F]/15 outline-none transition-all"></textarea>
                            </div>

                            <div class="grid grid-cols-2 gap-3 text-xs">
                                <div>
                                    <label class="block text-[#9096A0] font-mono uppercase mb-1">Latitude</label>
                                    <input type="text" x-model="lat" readonly class="w-full py-2 px-3 bg-[#F0ECE1]/50 border border-[#E4E0D7] rounded-lg font-mono text-[#5B5E66]">
                                </div>
                                <div>
                                    <label class="block text-[#9096A0] font-mono uppercase mb-1">Longitude</label>
                                    <input type="text" x-model="lng" readonly class="w-full py-2 px-3 bg-[#F0ECE1]/50 border border-[#E4E0D7] rounded-lg font-mono text-[#5B5E66]">
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Right: Summary & SOP Trigger Button -->
                <div class="lg:col-span-5 space-y-6">
                    
                    <div class="bg-white border border-[#E4E0D7] rounded-2xl p-6 shadow-xs sticky top-24">
                        <h3 class="font-serif text-lg font-semibold text-[#15171B] mb-4 pb-3 border-b border-[#E4E0D7]">
                            Ringkasan Biaya Layanan
                        </h3>

                        <div class="space-y-3 text-xs sm:text-sm text-[#5B5E66] mb-6">
                            <div class="flex justify-between items-center">
                                <span>Subtotal Layanan (<span x-text="selectedServices.length"></span>)</span>
                                <span class="font-mono font-semibold text-[#15171B]" x-text="formatRupiah(serviceSubtotal)"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span>Subtotal Produk</span>
                                <span class="font-mono font-semibold text-[#15171B]" x-text="formatRupiah(productSubtotal)"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span>Ongkos Perjalanan (Travel Fee)</span>
                                <span class="font-mono font-semibold text-[#15171B]" x-text="formatRupiah(travelFee)"></span>
                            </div>
                            
                            <div class="pt-3 border-t border-[#E4E0D7] flex justify-between items-center text-base">
                                <span class="font-semibold text-[#15171B]">Total Pembayaran</span>
                                <span class="font-serif font-bold text-xl text-[#7C5A22]" x-text="formatRupiah(totalPrice)"></span>
                            </div>
                        </div>

                        <!-- Balance Check Status -->
                        <div class="p-3.5 rounded-xl text-xs mb-6"
                             :class="isBalanceSufficient ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-red-50 border border-red-200 text-red-800'">
                            <div class="flex items-center gap-2 font-semibold">
                                <template x-if="isBalanceSufficient">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                </template>
                                <template x-if="!isBalanceSufficient">
                                    <svg class="w-4 h-4 text-red-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                </template>
                                <span x-text="isBalanceSufficient ? 'Saldo Anda Mencukupi' : 'Saldo Wallet Kurang'"></span>
                            </div>
                            <p class="mt-1 text-[11px] opacity-90"
                               x-text="isBalanceSufficient ? 'Dana akan dikunci di escrow saat pesanan dibuat.' : 'Saldo saat ini Rp ' + formatRupiah(walletBalance).replace('Rp ', '') + ', kurang ' + formatRupiah(totalPrice - walletBalance) + '.'">
                            </p>
                        </div>

                        <!-- Open SOP Checklist Modal Button -->
                        <button type="button"
                                @click="openSopModal()"
                                :disabled="selectedServices.length === 0 || !addressDetail.trim()"
                                class="w-full py-3.5 px-6 bg-[#15171B] hover:bg-[#7C5A22] text-white font-semibold rounded-xl text-sm transition-all duration-150 flex items-center justify-center gap-2 cursor-pointer shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">
                            <span>Lanjutkan & Setujui SOP</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </button>
                    </div>

                </div>

            </div>
        </form>

    </main>

    <!-- ========================================== -->
    <!-- PRE-ORDER SOP CHECKLIST MODAL (Alpine.js)  -->
    <!-- ========================================== -->
    <div x-show="showSopModal"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div @click.away="showSopModal = false"
             class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-[#E4E0D7] relative overflow-hidden"
             x-transition:enter="transition ease-out duration-200 transform"
             x-transition:enter-start="scale-95 opacity-0"
             x-transition:enter-end="scale-100 opacity-100">

            <!-- Modal Header -->
            <div class="flex items-start justify-between border-b border-[#E4E0D7] pb-4 mb-5">
                <div>
                    <div class="inline-flex items-center gap-1.5 font-mono text-[10px] tracking-wider uppercase text-[#7C5A22] bg-[rgba(169,120,47,0.08)] border border-[#A9782F]/25 px-2.5 py-0.5 rounded-full mb-1.5">
                        Wajib Disetujui
                    </div>
                    <h3 class="font-serif text-2xl font-semibold text-[#15171B]">
                        Kesepakatan SOP CUKON
                    </h3>
                    <p class="text-xs text-[#5B5E66] mt-0.5">
                        Harap centang semua poin SOP untuk melanjutkan pesanan.
                    </p>
                </div>
                <button type="button" @click="showSopModal = false" class="text-[#9096A0] hover:text-[#15171B] p-1 rounded-lg">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 6L6 18M6 6l12 12" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </div>

            <!-- SOP Checklist Items -->
            <div class="space-y-3.5 mb-6">

                <!-- SOP 1: Lokasi Cukur -->
                <label class="flex items-start gap-3.5 p-3.5 rounded-xl border transition-colors cursor-pointer"
                       :class="sop.location ? 'bg-[rgba(169,120,47,0.04)] border-[#A9782F]' : 'bg-[#FAFAF7] border-[#E4E0D7] hover:border-[#D2CCBD]'">
                    <input type="checkbox"
                           x-model="sop.location"
                           class="mt-1 w-4 h-4 rounded text-[#A9782F] focus:ring-[#A9782F] border-[#D2CCBD] cursor-pointer">
                    <div class="text-xs">
                        <div class="font-semibold text-[#15171B] mb-0.5">1. Lokasi Cukur</div>
                        <p class="text-[#5B5E66] leading-relaxed">
                            Saya setuju bahwa proses potong rambut hanya dilakukan di <strong>Teras/Halaman</strong>, atau maksimal di <strong>Ruang Tamu</strong> (tidak di dalam kamar pribadi).
                        </p>
                    </div>
                </label>

                <!-- SOP 2: Fasilitas -->
                <label class="flex items-start gap-3.5 p-3.5 rounded-xl border transition-colors cursor-pointer"
                       :class="sop.facilities ? 'bg-[rgba(169,120,47,0.04)] border-[#A9782F]' : 'bg-[#FAFAF7] border-[#E4E0D7] hover:border-[#D2CCBD]'">
                    <input type="checkbox"
                           x-model="sop.facilities"
                           class="mt-1 w-4 h-4 rounded text-[#A9782F] focus:ring-[#A9782F] border-[#D2CCBD] cursor-pointer">
                    <div class="text-xs">
                        <div class="font-semibold text-[#15171B] mb-0.5">2. Kesiapan Fasilitas</div>
                        <p class="text-[#5B5E66] leading-relaxed">
                            Saya telah menyediakan <strong>kursi yang memadai</strong> dan <strong>colokan listrik</strong> di dekat area cukur.
                        </p>
                    </div>
                </label>

                <!-- SOP 3: Kebersihan -->
                <label class="flex items-start gap-3.5 p-3.5 rounded-xl border transition-colors cursor-pointer"
                       :class="sop.cleanliness ? 'bg-[rgba(169,120,47,0.04)] border-[#A9782F]' : 'bg-[#FAFAF7] border-[#E4E0D7] hover:border-[#D2CCBD]'">
                    <input type="checkbox"
                           x-model="sop.cleanliness"
                           class="mt-1 w-4 h-4 rounded text-[#A9782F] focus:ring-[#A9782F] border-[#D2CCBD] cursor-pointer">
                    <div class="text-xs">
                        <div class="font-semibold text-[#15171B] mb-0.5">3. Kebersihan Area</div>
                        <p class="text-[#5B5E66] leading-relaxed">
                            Saya memahami bahwa pembersihan sisa potongan rambut adalah tanggung jawab pelanggan (pemilik rumah).
                        </p>
                    </div>
                </label>

                <!-- SOP 4: Kebijakan Pembatalan -->
                <label class="flex items-start gap-3.5 p-3.5 rounded-xl border transition-colors cursor-pointer"
                       :class="sop.cancellation ? 'bg-[rgba(169,120,47,0.04)] border-[#A9782F]' : 'bg-[#FAFAF7] border-[#E4E0D7] hover:border-[#D2CCBD]'">
                    <input type="checkbox"
                           x-model="sop.cancellation"
                           class="mt-1 w-4 h-4 rounded text-[#A9782F] focus:ring-[#A9782F] border-[#D2CCBD] cursor-pointer">
                    <div class="text-xs">
                        <div class="font-semibold text-[#15171B] mb-0.5">4. Kebijakan Pembatalan</div>
                        <p class="text-[#5B5E66] leading-relaxed">
                            Saya setuju saldo akan dipotong sebagai biaya kompensasi jika membatalkan pesanan saat Barber sudah menuju ke lokasi.
                        </p>
                    </div>
                </label>

            </div>

            <!-- Quick Toggle All -->
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-[#E4E0D7] text-xs">
                <button type="button"
                        @click="toggleAllSop()"
                        class="text-[#7C5A22] font-semibold hover:underline cursor-pointer">
                    <span x-text="isAllSopChecked ? '✕ Batalkan Centang Semua' : '✓ Centang Semua SOP'"></span>
                </button>
                <span class="font-mono text-[#9096A0]" x-text="checkedSopCount + ' dari 4 Disetujui'"></span>
            </div>

            <!-- Modal Action Buttons -->
            <div class="space-y-3">
                <template x-if="isBalanceSufficient">
                    <button type="button"
                            @click="submitOrderForm()"
                            :disabled="!isAllSopChecked || submitting"
                            class="w-full py-3.5 px-6 bg-[#15171B] hover:bg-[#7C5A22] text-white font-semibold rounded-xl text-sm transition-all duration-150 flex items-center justify-center gap-2 cursor-pointer shadow-md disabled:opacity-40 disabled:cursor-not-allowed">
                        <template x-if="!submitting">
                            <span class="flex items-center gap-2">
                                <span>Konfirmasi & Kunci Saldo (<span x-text="formatRupiah(totalPrice)"></span>)</span>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                        </template>
                        <template x-if="submitting">
                            <span class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                <span>Mengunci Saldo Escrow...</span>
                            </span>
                        </template>
                    </button>
                </template>

                <template x-if="!isBalanceSufficient">
                    <div class="space-y-2">
                        <div class="text-xs text-red-600 font-medium text-center">
                            Saldo Anda tidak mencukupi untuk pesanan ini. Silakan isi saldo terlebih dahulu.
                        </div>
                        <a href="{{ route('customer.wallet.topup') }}"
                           class="w-full py-3.5 px-6 bg-red-700 hover:bg-red-800 text-white font-semibold rounded-xl text-sm transition-all flex items-center justify-center gap-2 shadow-sm">
                            <span>Top-Up Saldo Wallet Sekarang</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </template>
            </div>

        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-[#E4E0D7] py-6 text-center text-xs text-[#9096A0]">
        &copy; {{ date('Y') }} PT Cukon Barber Indonesia. Seluruh hak cipta dilindungi.
    </footer>

    <!-- Alpine.js Application Logic -->
    <script>
        function orderForm(servicesList, productsList, walletBal) {
            return {
                services: servicesList || [],
                products: productsList || [],
                walletBalance: walletBal || 0,
                selectedServices: servicesList.length > 0 ? [servicesList[0].id] : [],
                productQuantities: {},
                addressDetail: '',
                lat: -6.2088,
                lng: 106.8456,
                travelFee: 15000,
                locationLoading: false,
                showSopModal: false,
                submitting: false,
                sop: {
                    location: false,
                    facilities: false,
                    cleanliness: false,
                    cancellation: false,
                },
                get serviceSubtotal() {
                    let sum = 0;
                    this.selectedServices.forEach(id => {
                        const srv = this.services.find(s => s.id === id);
                        if (srv) sum += parseFloat(srv.price);
                    });
                    return sum;
                },
                get productSubtotal() {
                    let sum = 0;
                    for (const [pid, qty] of Object.entries(this.productQuantities)) {
                        const prod = this.products.find(p => p.id === parseInt(pid));
                        if (prod && qty > 0) {
                            sum += parseFloat(prod.price) * qty;
                        }
                    }
                    return sum;
                },
                get totalPrice() {
                    return this.serviceSubtotal + this.productSubtotal + this.travelFee;
                },
                get isBalanceSufficient() {
                    return this.walletBalance >= this.totalPrice;
                },
                get checkedSopCount() {
                    return Object.values(this.sop).filter(Boolean).length;
                },
                get isAllSopChecked() {
                    return this.sop.location && this.sop.facilities && this.sop.cleanliness && this.sop.cancellation;
                },
                incrementProduct(id) {
                    if (!this.productQuantities[id]) {
                        this.productQuantities[id] = 1;
                    } else {
                        this.productQuantities[id]++;
                    }
                },
                decrementProduct(id) {
                    if (this.productQuantities[id] > 1) {
                        this.productQuantities[id]--;
                    } else {
                        delete this.productQuantities[id];
                    }
                },
                toggleAllSop() {
                    const allChecked = this.isAllSopChecked;
                    this.sop.location = !allChecked;
                    this.sop.facilities = !allChecked;
                    this.sop.cleanliness = !allChecked;
                    this.sop.cancellation = !allChecked;
                },
                openSopModal() {
                    if (this.selectedServices.length === 0) {
                        alert('Pilih minimal satu layanan cukur terlebih dahulu.');
                        return;
                    }
                    if (!this.addressDetail.trim()) {
                        alert('Silakan lengkapi alamat lokasi cukur terlebih dahulu.');
                        return;
                    }
                    this.showSopModal = true;
                },
                detectLocation() {
                    if (!navigator.geolocation) {
                        alert('Perangkat Anda tidak mendukung geolokasi.');
                        return;
                    }
                    this.locationLoading = true;
                    navigator.geolocation.getCurrentPosition(
                        (pos) => {
                            this.lat = parseFloat(pos.coords.latitude.toFixed(6));
                            this.lng = parseFloat(pos.coords.longitude.toFixed(6));
                            this.locationLoading = false;
                        },
                        (err) => {
                            alert('Gagal mendeteksi lokasi: ' + err.message);
                            this.locationLoading = false;
                        }
                    );
                },
                submitOrderForm() {
                    if (!this.isAllSopChecked) return;
                    this.submitting = true;
                    document.getElementById('orderForm').submit();
                },
                formatRupiah(num) {
                    return 'Rp ' + Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                }
            };
        }
    </script>
</body>
</html>
