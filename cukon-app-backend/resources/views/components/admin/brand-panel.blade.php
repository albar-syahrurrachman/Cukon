@props(['cms' => []])

<div {{ $attributes->merge(['class' => 'relative text-[#F3F1EC] flex flex-col justify-between p-7 sm:p-10 lg:p-14 overflow-hidden min-h-[280px] lg:min-h-full bg-[#15171B]']) }}>
    
    {{-- Dynamic Background Image --}}
    @php
        $bgImage = $cms['admin_login_bg'] ?? 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=2070&auto=format&fit=crop';
    @endphp
    <div class="absolute inset-0 bg-cover bg-center bg-no-repeat opacity-40 mix-blend-luminosity" style="background-image: url('{{ $bgImage }}');"></div>
    
    {{-- Dark Overlay & Gradient for readability --}}
    <div class="absolute inset-0 bg-gradient-to-br from-[#111111]/90 via-[#111111]/70 to-[#111111]/90 z-0"></div>
    <div class="absolute inset-0 bg-[radial-gradient(ellipse_640px_420px_at_20%_0%,rgba(200,166,90,0.15),transparent_60%)] pointer-events-none z-0"></div>

    {{-- Top: Brand Logo / Mark --}}
    <div class="relative z-10 flex items-center">
        @if(!empty($cms['logo']))
            <img src="{{ $cms['logo'] }}" alt="CUKON" class="h-16 sm:h-20 w-auto object-contain brightness-0 invert origin-left" />
        @else
            <img src="{{ asset('assets/logo_cukon.png') }}" alt="CUKON" class="h-16 sm:h-20 w-auto object-contain brightness-0 invert origin-left" />
        @endif
    </div>

    {{-- Mid: Value Proposition & Operational Quote (desktop only) --}}
    <div class="hidden lg:block relative z-10 max-w-[420px] my-auto py-8">
        <div class="font-mono text-[11px] tracking-[0.14em] uppercase text-gold-500 mb-4.5 flex items-center gap-2.5">
            <span class="w-[18px] h-[1px] bg-gold-500 inline-block"></span>
            <span style="color: #C8A65A;">Panel Operasional</span>
        </div>
        <h1 class="font-serif font-medium text-[clamp(26px,2.6vw,34px)] leading-[1.28] tracking-[-0.01em] text-white">
            Kelola setiap pesanan, barber, dan komisi dari <em class="italic" style="color: #C8A65A;">satu ruang kendali.</em>
        </h1>
        <div class="mt-8.5 pl-4 border-l-2 text-[14.5px] leading-[1.7] text-white/70" style="border-color: #A68948;">
            &ldquo;Sistem penguncian pesanan CUKON memastikan tidak ada dua barber yang bentrok mengambil order yang sama &mdash; semua tercatat real-time.&rdquo;
            <span class="block mt-2.5 font-mono text-[11.5px] text-white/50 tracking-[0.03em]">&mdash; Prinsip Dispatch CUKON</span>
        </div>
    </div>

    <div class="hidden lg:block relative z-10">
        <!-- Kept empty to balance flex layout instead of stats -->
    </div>
</div>
