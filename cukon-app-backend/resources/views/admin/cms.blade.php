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
    
    @foreach($settings as $group => $items)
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
