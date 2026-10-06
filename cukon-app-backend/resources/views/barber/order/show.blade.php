<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="only light">
    <title>Detail & Pelacakan Pesanan #ORD-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }} — CUKON Barber</title>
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
      x-data="barberOrderManager()">

    <!-- Header / Navbar -->
    <header class="bg-white border-b border-[#E4E0D7] sticky top-0 z-30 shadow-xs">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <img src="{{ asset('assets/logo_cukon.png') }}" alt="CUKON" class="h-10 w-auto object-contain">
                <span class="hidden sm:inline-block font-mono text-xs uppercase tracking-wider text-[#A9782F] bg-[#A9782F]/10 px-2 py-0.5 rounded-full font-semibold">Barber Partner</span>
            </a>
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2 bg-[#FAFAF7] border border-[#E4E0D7] px-3.5 py-1.5 rounded-full text-xs font-semibold text-[#15171B]">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>{{ $user->name ?? 'Mitra Barber' }}</span>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content Container -->
    <main class="flex-1 py-8 px-4 sm:px-6 lg:px-8 max-w-4xl mx-auto w-full">

        <!-- Flash Messages -->
        @if(session('success'))
            <div x-data="{ show: true }" x-show="show" class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl p-4 flex items-start justify-between gap-3 shadow-xs">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="text-sm font-medium">{{ session('success') }}</span>
                </div>
                <button @click="show = false" class="text-emerald-500 hover:text-emerald-700">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 6L6 18M6 6l12 12" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </div>
        @endif

        @if($errors->any() || session('error'))
            <div x-data="{ show: true }" x-show="show" class="mb-6 bg-red-50 border border-red-200 text-red-800 rounded-2xl p-4 flex items-start justify-between gap-3 shadow-xs">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div class="text-sm">
                        <div class="font-semibold mb-1">Perhatian:</div>
                        @if(session('error'))
                            <p>{{ session('error') }}</p>
                        @endif
                        <ul class="list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button @click="show = false" class="text-red-500 hover:text-red-700">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M18 6L6 18M6 6l12 12" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </div>
        @endif

        <!-- Order Header Card -->
        <div class="bg-white border border-[#E4E0D7] rounded-3xl p-6 sm:p-8 mb-6 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-[#E4E0D7]">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="font-mono text-xs uppercase tracking-wider text-[#A9782F] bg-[#A9782F]/10 px-2.5 py-0.5 rounded-full font-bold">
                            #ORD-{{ str_pad($order->id, 5, '0', STR_PAD_LEFT) }}
                        </span>
                        <span class="text-xs text-[#7A7E87]">
                            {{ $order->created_at ? $order->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '-' }}
                        </span>
                    </div>
                    <h1 class="font-serif text-2xl sm:text-3xl font-medium text-[#15171B] tracking-tight">
                        Pesanan Panggilan Barber
                    </h1>
                </div>

                <!-- Status Badge -->
                <div class="shrink-0">
                    @if($order->status === 'accepted')
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            Diterima (Siap Berangkat)
                        </span>
                    @elseif($order->status === 'on_the_way')
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200">
                            <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
                            Dalam Perjalanan (On The Way)
                        </span>
                    @elseif($order->status === 'in_progress')
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-purple-50 text-purple-800 border border-purple-200">
                            <span class="w-2 h-2 rounded-full bg-purple-500 animate-pulse"></span>
                            Sedang Dikerjakan (In Progress)
                        </span>
                    @elseif($order->status === 'completed')
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            Selesai (Completed)
                        </span>
                    @elseif($order->status === 'canceled')
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-red-50 text-red-800 border border-red-200">
                            <span class="w-2 h-2 rounded-full bg-red-500"></span>
                            Dibatalkan (Canceled)
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-800 border border-gray-200">
                            {{ ucfirst($order->status) }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- Status Timeline Tracker -->
            <div class="pt-6">
                <div class="grid grid-cols-4 gap-2 text-center text-xs">
                    <!-- Step 1: Diterima -->
                    <div class="flex flex-col items-center">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs mb-1.5
                            {{ in_array($order->status, ['accepted', 'on_the_way', 'in_progress', 'completed']) ? 'bg-[#A9782F] text-white shadow-xs' : 'bg-gray-100 text-gray-400' }}">
                            1
                        </div>
                        <span class="font-medium {{ in_array($order->status, ['accepted', 'on_the_way', 'in_progress', 'completed']) ? 'text-[#15171B]' : 'text-[#7A7E87]' }}">Diterima</span>
                    </div>

                    <!-- Step 2: Perjalanan -->
                    <div class="flex flex-col items-center">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs mb-1.5
                            {{ in_array($order->status, ['on_the_way', 'in_progress', 'completed']) ? 'bg-[#A9782F] text-white shadow-xs' : 'bg-gray-100 text-gray-400' }}">
                            2
                        </div>
                        <span class="font-medium {{ in_array($order->status, ['on_the_way', 'in_progress', 'completed']) ? 'text-[#15171B]' : 'text-[#7A7E87]' }}">Perjalanan</span>
                    </div>

                    <!-- Step 3: Pengerjaan -->
                    <div class="flex flex-col items-center">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs mb-1.5
                            {{ in_array($order->status, ['in_progress', 'completed']) ? 'bg-[#A9782F] text-white shadow-xs' : 'bg-gray-100 text-gray-400' }}">
                            3
                        </div>
                        <span class="font-medium {{ in_array($order->status, ['in_progress', 'completed']) ? 'text-[#15171B]' : 'text-[#7A7E87]' }}">Pengerjaan</span>
                    </div>

                    <!-- Step 4: Selesai -->
                    <div class="flex flex-col items-center">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs mb-1.5
                            {{ $order->status === 'completed' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-gray-100 text-gray-400' }}">
                            4
                        </div>
                        <span class="font-medium {{ $order->status === 'completed' ? 'text-emerald-700' : 'text-[#7A7E87]' }}">Selesai</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Command Panel -->
        <div class="bg-gradient-to-br from-[#15171B] to-[#242831] text-white rounded-3xl p-6 sm:p-8 mb-6 shadow-md">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                <div>
                    <div class="text-[#A9782F] text-xs font-mono tracking-wider uppercase mb-1 font-semibold">Tindakan Operasional</div>
                    @if($order->status === 'accepted')
                        <h2 class="text-xl sm:text-2xl font-serif font-medium">Siap Meluncur ke Lokasi?</h2>
                        <p class="text-xs sm:text-sm text-[#9BA0A9] mt-1 max-w-md">
                            Sebelum memulai perjalanan, verifikasi seluruh kelengkapan alat steril dan komitmen penolakan cukur di kamar tidur pribadi.
                        </p>
                    @elseif($order->status === 'on_the_way')
                        <h2 class="text-xl sm:text-2xl font-serif font-medium">Sedang Menuju Lokasi</h2>
                        <p class="text-xs sm:text-sm text-[#9BA0A9] mt-1 max-w-md">
                            Perjalanan dimulai {{ $order->started_at ? $order->started_at->format('H:i') . ' WIB' : 'tadi' }}. Klik tombol di samping setelah tiba di tempat pelanggan untuk memulai layanan.
                        </p>
                    @elseif($order->status === 'in_progress')
                        <h2 class="text-xl sm:text-2xl font-serif font-medium">Layanan Sedang Dikerjakan</h2>
                        <p class="text-xs sm:text-sm text-[#9BA0A9] mt-1 max-w-md">
                            Berikan potongan terbaik dan perhatikan kebersihan. Selesaikan pesanan setelah styling rampung.
                        </p>
                    @elseif($order->status === 'completed')
                        <h2 class="text-xl sm:text-2xl font-serif font-medium text-emerald-400">Layanan Telah Selesai</h2>
                        <p class="text-xs sm:text-sm text-[#9BA0A9] mt-1 max-w-md">
                            Pesanan ini telah sukses dikerjakan. Saldo dan biaya perjalanan otomatis dicatatkan ke akun Anda.
                        </p>
                    @else
                        <h2 class="text-xl sm:text-2xl font-serif font-medium text-red-400">Pesanan Selesai / Batal</h2>
                        <p class="text-xs sm:text-sm text-[#9BA0A9] mt-1 max-w-md">
                            Status pesanan saat ini: {{ $order->status }}.
                        </p>
                    @endif
                </div>

                <!-- Primary Action Buttons -->
                <div class="shrink-0 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                    @if($order->status === 'accepted')
                        <!-- Button triggers Alpine.js Pre-Trip Checklist Modal -->
                        <button type="button" 
                                @click="openPreTripModal()" 
                                class="inline-flex items-center justify-center gap-2 bg-[#A9782F] hover:bg-[#8C6420] text-white text-sm font-semibold px-6 py-3.5 rounded-2xl shadow-lg transition-all transform active:scale-95 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span>Mulai Perjalanan</span>
                        </button>
                    @elseif($order->status === 'on_the_way')
                        <!-- Transition to in_progress -->
                        <form method="POST" action="{{ route('barber.order.status', $order->id) }}">
                            @csrf
                            <input type="hidden" name="status" value="in_progress">
                            <button type="submit" 
                                    class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-6 py-3.5 rounded-2xl shadow-lg transition-all transform active:scale-95 cursor-pointer">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>Tiba di Lokasi & Mulai Layanan</span>
                            </button>
                        </form>
                    @elseif($order->status === 'in_progress')
                        <!-- Transition to completed -->
                        <form method="POST" action="{{ route('barber.order.status', $order->id) }}" onsubmit="return confirm('Apakah seluruh layanan potong rambut telah selesai dan Anda siap menyelesaikan pesanan?')">
                            @csrf
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" 
                                    class="inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-6 py-3.5 rounded-2xl shadow-lg transition-all transform active:scale-95 cursor-pointer">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>Selesaikan Pesanan & Tagih Saldo</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- 2-Column Info Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <!-- Customer & Destination Card -->
            <div class="bg-white border border-[#E4E0D7] rounded-3xl p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <div class="font-mono text-xs uppercase tracking-wider text-[#A9782F] font-bold">Pelanggan & Lokasi Cukur</div>
                        @if($order->customer?->phone)
                            <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $order->customer->phone)) }}" 
                               target="_blank"
                               class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2.5 py-1 rounded-full hover:bg-emerald-100 transition-colors">
                                <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.316 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.818-.981z"/></svg>
                                WhatsApp
                            </a>
                        @endif
                    </div>

                    <div class="mb-4">
                        <div class="font-bold text-base text-[#15171B]">{{ $order->customer?->name ?? 'Pelanggan CUKON' }}</div>
                        <div class="text-xs text-[#7A7E87] mt-0.5">{{ $order->customer?->phone ?? 'Nomor telepon tidak tersedia' }}</div>
                    </div>

                    <div class="bg-[#FAFAF7] border border-[#E4E0D7] rounded-2xl p-4 mb-4">
                        <div class="text-xs font-semibold text-[#5B5E66] uppercase mb-1">Alamat Tujuan:</div>
                        <p class="text-xs sm:text-sm text-[#15171B] leading-relaxed">
                            {{ $order->address_detail ?: 'Titik peta koordinat (' . $order->address_lat . ', ' . $order->address_lng . ')' }}
                        </p>
                    </div>
                </div>

                <div>
                    @if($order->address_lat && $order->address_lng)
                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $order->address_lat }},{{ $order->address_lng }}" 
                           target="_blank" 
                           class="w-full inline-flex items-center justify-center gap-2 bg-[#FAFAF7] hover:bg-[#F0ECE1] border border-[#E4E0D7] text-[#15171B] font-semibold text-xs py-2.5 px-4 rounded-xl transition-colors">
                            <svg class="w-4 h-4 text-[#A9782F]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                            </svg>
                            <span>Buka Navigasi Google Maps</span>
                        </a>
                    @endif
                </div>
            </div>

            <!-- Order Items & Billing Card -->
            <div class="bg-white border border-[#E4E0D7] rounded-3xl p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="font-mono text-xs uppercase tracking-wider text-[#A9782F] font-bold mb-4">Rincian Layanan & Tarif</div>

                    <!-- Services List -->
                    <div class="space-y-3 mb-4">
                        @forelse($order->items as $item)
                            <div class="flex items-start justify-between gap-2 text-xs sm:text-sm">
                                <div>
                                    <div class="font-semibold text-[#15171B]">{{ $item->service?->name ?? 'Layanan Potong Rambut' }}</div>
                                    <div class="text-[11px] text-[#7A7E87]">Estimasi: {{ $item->service?->estimated_duration_minutes ?? 45 }} Menit</div>
                                </div>
                                <div class="font-mono font-medium text-[#15171B]">
                                    Rp {{ number_format($item->price_at_order, 0, ',', '.') }}
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-[#7A7E87]">Tidak ada rincian item.</div>
                        @endforelse

                        <!-- Products List -->
                        @foreach($order->products as $op)
                            <div class="flex items-start justify-between gap-2 text-xs sm:text-sm">
                                <div>
                                    <div class="font-medium text-[#15171B]">{{ $op->product?->name ?? 'Produk Grooming' }} <span class="text-xs text-[#7A7E87]">x{{ $op->quantity }}</span></div>
                                </div>
                                <div class="font-mono font-medium text-[#15171B]">
                                    Rp {{ number_format($op->price_at_order * $op->quantity, 0, ',', '.') }}
                                </div>
                            </div>
                        @endforeach

                        <!-- Travel Fee -->
                        <div class="flex items-center justify-between text-xs text-[#7A7E87] pt-2 border-t border-[#E4E0D7]">
                            <span>Biaya Perjalanan (Travel Fee)</span>
                            <span class="font-mono">Rp {{ number_format($order->travel_fee, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Total & Payment Method -->
                <div class="pt-4 border-t border-[#E4E0D7]">
                    <div class="flex items-baseline justify-between mb-3">
                        <span class="text-xs font-semibold text-[#5B5E66] uppercase">Total Tagihan:</span>
                        <span class="font-serif text-2xl font-bold text-[#15171B]">
                            Rp {{ number_format($order->total_price, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between bg-[#FAFAF7] border border-[#E4E0D7] rounded-xl px-3 py-2 text-xs">
                        <span class="text-[#7A7E87]">Metode Pembayaran:</span>
                        @if($order->payment_method === 'wallet')
                            <span class="font-semibold text-emerald-700 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                CUKON Wallet (Escrow Terkunci)
                            </span>
                        @else
                            <span class="font-semibold text-[#15171B] uppercase">{{ $order->payment_method ?? 'Cash' }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

    </main>

    <!-- Pre-Trip SOP Checklist Modal -->
    <div x-show="showPreTripModal" 
         x-cloak
         style="position:fixed;inset:0;background:rgba(0,0,0,0.65);z-index:999;display:flex;align-items:center;justify-content:center;padding:16px;"
         @keydown.escape.window="closePreTripModal()"
         @click.self="closePreTripModal()">

        <div class="bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-[#E4E0D7] flex flex-col max-h-[90vh]"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">

            <!-- Modal Header -->
            <div class="p-6 bg-gradient-to-r from-[#15171B] to-[#25282F] text-white">
                <div class="flex items-center justify-between mb-2">
                    <div class="inline-flex items-center gap-1.5 font-mono text-[11px] uppercase tracking-wider text-[#A9782F] bg-[#A9782F]/15 border border-[#A9782F]/30 px-2.5 py-0.5 rounded-full font-semibold">
                        SOP Kesiapan Barber
                    </div>
                    <button type="button" @click="closePreTripModal()" class="text-[#9BA0A9] hover:text-white transition-colors cursor-pointer">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <h3 class="font-serif text-2xl font-medium text-[#F3F1EC]">Checklist Pra-Perjalanan</h3>
                <p class="text-xs text-[#9BA0A9] mt-1">
                    Verifikasi kelayakan alat dan kepatuhan SOP CUKON sebelum Anda mulai berkendara.
                </p>
            </div>

            <!-- Modal Body / Form -->
            <form method="POST" action="{{ route('barber.order.start-trip', $order->id) }}" class="flex flex-col flex-1 overflow-hidden" @submit="handleSubmit($event)">
                @csrf
                <input type="hidden" name="status" value="on_the_way">
                <input type="hidden" name="sop_agreed" :value="isChecklistComplete ? '1' : ''">

                <div class="p-6 overflow-y-auto space-y-4 flex-1">
                    
                    <!-- Helper Toggle: Centang Semua -->
                    <div class="flex items-center justify-between pb-3 border-b border-[#E4E0D7]">
                        <span class="text-xs text-[#5B5E66] font-medium">Pemeriksaan Wajib (2 Poin):</span>
                        <button type="button" 
                                @click="toggleAll()" 
                                class="text-xs font-semibold text-[#A9782F] hover:text-[#8C6420] underline transition-colors cursor-pointer"
                                x-text="isChecklistComplete ? 'Batal Centang Semua' : 'Centang Semua SOP'">
                        </button>
                    </div>

                    <!-- Checklist Item 1: Alat steril dan lengkap -->
                    <label class="flex items-start gap-3.5 p-4 rounded-2xl border transition-all cursor-pointer select-none"
                           :class="checklist.alatSteril ? 'bg-[#A9782F]/5 border-[#A9782F]/40 shadow-xs' : 'bg-[#FAFAF7] border-[#E4E0D7] hover:border-[#D5D0C5]'">
                        <input type="checkbox" 
                               x-model="checklist.alatSteril" 
                               class="mt-1 w-4 h-4 text-[#A9782F] rounded border-[#C8C4B8] focus:ring-[#A9782F]">
                        <div class="flex-1">
                            <div class="font-semibold text-sm text-[#15171B] flex items-center gap-1.5">
                                <span>Alat steril dan lengkap</span>
                                <span class="text-red-500 text-xs">*</span>
                            </div>
                            <p class="text-xs text-[#5B5E66] mt-0.5 leading-relaxed">
                                Mesin clipper, guard, gunting, sisir, cape/kain penutup, dan handuk bersih sudah disterilkan/disemprot disinfektan dan tersimpan rapi dalam tas kerja.
                            </p>
                        </div>
                    </label>

                    <!-- Checklist Item 2: Setuju menolak cukur di kamar -->
                    <label class="flex items-start gap-3.5 p-4 rounded-2xl border transition-all cursor-pointer select-none"
                           :class="checklist.tolakKamar ? 'bg-[#A9782F]/5 border-[#A9782F]/40 shadow-xs' : 'bg-[#FAFAF7] border-[#E4E0D7] hover:border-[#D5D0C5]'">
                        <input type="checkbox" 
                               x-model="checklist.tolakKamar" 
                               class="mt-1 w-4 h-4 text-[#A9782F] rounded border-[#C8C4B8] focus:ring-[#A9782F]">
                        <div class="flex-1">
                            <div class="font-semibold text-sm text-[#15171B] flex items-center gap-1.5">
                                <span>Setuju menolak cukur di kamar</span>
                                <span class="text-red-500 text-xs">*</span>
                            </div>
                            <p class="text-xs text-[#5B5E66] mt-0.5 leading-relaxed">
                                Bersedia meminta pelanggan mencukur di ruang tamu, teras/halaman, atau area terbuka yang disepakati. Menolak pencukuran di kamar tidur pribadi demi keamanan & profesionalisme.
                            </p>
                        </div>
                    </label>

                    <!-- Notice Alert -->
                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 flex items-start gap-2.5 text-xs text-amber-800">
                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Dengan menekan tombol konfirmasi, Anda mengikat diri pada SOP Layanan Standar CUKON dan bertanggung jawab penuh atas keselamatan kerja.</span>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="p-6 bg-[#FAFAF7] border-t border-[#E4E0D7] flex items-center justify-end gap-3">
                    <button type="button" 
                            @click="closePreTripModal()" 
                            class="px-4 py-2.5 rounded-xl border border-[#E4E0D7] text-xs font-semibold text-[#5B5E66] hover:bg-[#F0ECE1] transition-colors cursor-pointer">
                        Batal
                    </button>

                    <button type="submit" 
                            :disabled="!isChecklistComplete" 
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-xs font-semibold text-white transition-all shadow-sm"
                            :class="isChecklistComplete ? 'bg-[#A9782F] hover:bg-[#8C6420] cursor-pointer shadow-md' : 'bg-gray-400 opacity-50 cursor-not-allowed'">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Konfirmasi & Mulai Perjalanan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Alpine.js Component Script -->
    <script>
        function barberOrderManager() {
            return {
                showPreTripModal: false,
                checklist: {
                    alatSteril: false,
                    tolakKamar: false,
                },

                get isChecklistComplete() {
                    return this.checklist.alatSteril && this.checklist.tolakKamar;
                },

                openPreTripModal() {
                    this.showPreTripModal = true;
                },

                closePreTripModal() {
                    this.showPreTripModal = false;
                },

                toggleAll() {
                    const nextVal = !this.isChecklistComplete;
                    this.checklist.alatSteril = nextVal;
                    this.checklist.tolakKamar = nextVal;
                },

                handleSubmit(event) {
                    if (!this.isChecklistComplete) {
                        event.preventDefault();
                        alert('Silakan centang seluruh poin SOP persiapan sebelum memulai perjalanan.');
                        return false;
                    }
                }
            };
        }
    </script>
</body>
</html>
