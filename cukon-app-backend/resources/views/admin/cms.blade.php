@extends('admin.layout')

@section('title', 'CMS Website — CUKON Admin')
@section('page-title', 'CMS Website')

@section('content')
<script src="https://cdn.tailwindcss.com"></script>

<div class="mb-6">
    <p class="text-sm text-gray-500">Kelola konten landing page website Anda di sini.</p>
</div>

@if(session('success'))
<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
    <span class="block sm:inline">{{ session('success') }}</span>
</div>
@endif

<form action="{{ route('admin.cms.update') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
    @csrf

    @php
        $sliderDefaults = [
            1 => [
                'image' => 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?q=80&w=1920&auto=format&fit=crop',
                'text' => 'Layanan Grooming Panggilan Kelas Eksekutif — Langsung ke Lokasi Anda',
            ],
            2 => [
                'image' => 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?q=80&w=1920&auto=format&fit=crop',
                'text' => 'Barber Berpengalaman dengan Standar Sterilisasi Peralatan Medis',
            ],
            3 => [
                'image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop',
                'text' => 'Ritual Cukur dan Perawatan Lengkap untuk Pria Modern',
            ],
        ];
    @endphp

    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
        <div class="bg-gray-50 border-b border-gray-200 px-6 py-4">
            <h3 class="text-lg font-semibold text-gray-800">Slider Banner Promo</h3>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="mb-2 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm flex gap-3 items-start col-span-full">
                <span class="text-xl">📌</span>
                <div>
                    <strong class="font-bold text-[#8C6420]">Kotak Catatan Rekomendasi Gambar Slider:</strong>
                    <ul class="list-disc list-inside mt-1.5 space-y-1 text-xs sm:text-sm text-amber-800">
                        <li><strong>Ukuran Ideal:</strong> 1920 × 1080 piksel (Aspek Rasio 16:9 Landscape), minimal 1600 × 900 piksel.</li>
                        <li><strong>Format File:</strong> JPG, PNG, atau WebP (Maksimal 2 MB per file).</li>
                        <li><strong>Tips Komposisi:</strong> Letakkan fokus utama/orang di sisi tengah atau kanan, karena sisi kiri bawah akan dilapisi teks judul banner.</li>
                    </ul>
                </div>
            </div>
            @for($i = 1; $i <= 3; $i++)
                @php
                    $imageKey = 'slider_image_' . $i;
                    $textKey = 'slider_text_' . $i;
                    $imageSetting = $allSettings->get($imageKey);
                    $textSetting = $allSettings->get($textKey);
                @endphp
                <div class="rounded-xl border border-gray-200 p-4">
                    <h4 class="text-base font-semibold text-gray-800 mb-3">Slide {{ $i }}</h4>
                    <label class="block text-sm font-medium text-gray-700 mb-2" for="{{ $imageKey }}">Gambar slide {{ $i }}</label>
                    <div class="mb-3">
                        <img src="{{ $imageSetting?->value ?: $sliderDefaults[$i]['image'] }}" alt="Preview Slide {{ $i }}" class="h-32 w-full rounded border border-gray-200 object-cover">
                    </div>
                    <input id="{{ $imageKey }}" type="file" name="{{ $imageKey }}" accept="image/*" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-[#B8862E] focus:border-[#B8862E] text-sm">

                    <label class="block text-sm font-medium text-gray-700 mt-4 mb-2" for="{{ $textKey }}">Judul/teks banner</label>
                    <input id="{{ $textKey }}" type="text" name="{{ $textKey }}" value="{{ old($textKey, $textSetting?->value ?: $sliderDefaults[$i]['text']) }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-[#B8862E] focus:border-[#B8862E] text-sm">
                </div>
            @endfor
        </div>
    </div>

    @foreach($settings as $group => $items)
        @continue($group === 'slider')
        <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
            <div class="bg-gray-50 border-b border-gray-200 px-6 py-4">
                <h3 class="text-lg font-semibold text-gray-800 capitalize">{{ str_replace('_', ' ', $group) }}</h3>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($items as $item)
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2 capitalize">{{ str_replace('_', ' ', $item->key) }}</label>
                    @if($item->type === 'image')
                        @if($item->value)
                        <div class="mb-3">
                            <img src="{{ $item->value }}" alt="{{ $item->key }}" class="h-24 w-auto rounded border border-gray-200 object-cover">
                        </div>
                        @endif
                        <input type="file" name="{{ $item->key }}" accept="image/*" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-[#B8862E] focus:border-[#B8862E] text-sm">
                    @elseif($item->type === 'textarea')
                        <textarea name="{{ $item->key }}" rows="4" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-[#B8862E] focus:border-[#B8862E] text-sm">{{ old($item->key, $item->value) }}</textarea>
                    @else
                        <input type="text" name="{{ $item->key }}" value="{{ old($item->key, $item->value) }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-[#B8862E] focus:border-[#B8862E] text-sm">
                    @endif
                </div>
                @endforeach
            </div>
        </div>
    @endforeach

    <div class="flex justify-end">
        <button type="submit" class="px-6 py-3 bg-[#B8862E] text-white font-semibold rounded-lg hover:bg-[#8C6420] transition-colors shadow-sm">
            Simpan Perubahan
        </button>
    </div>
</form>
@endsection
