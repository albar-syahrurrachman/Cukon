<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CmsController extends Controller
{
    public function index()
    {
        if (\App\Models\CmsSetting::count() === 0) {
            (new \Database\Seeders\CmsSeeder())->run();
        }

        $allSettings = \App\Models\CmsSetting::all()->keyBy('key');

        // 1. Slider Slides
        $sliderDefaults = [
            1 => [
                'id' => 1,
                'image' => 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?q=80&w=1920&auto=format&fit=crop',
                'text' => $allSettings->get('slider_text_1')?->value ?: 'Layanan Grooming Panggilan Kelas Eksekutif — Langsung ke Lokasi Anda',
                'is_active' => $allSettings->get('slider_active_1')?->value !== '0',
            ],
            2 => [
                'id' => 2,
                'image' => 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?q=80&w=1920&auto=format&fit=crop',
                'text' => $allSettings->get('slider_text_2')?->value ?: 'Barber Berpengalaman dengan Standar Sterilisasi Peralatan Medis',
                'is_active' => $allSettings->get('slider_active_2')?->value !== '0',
            ],
            3 => [
                'id' => 3,
                'image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop',
                'text' => $allSettings->get('slider_text_3')?->value ?: 'Ritual Cukur dan Perawatan Lengkap untuk Pria Modern',
                'is_active' => $allSettings->get('slider_active_3')?->value !== '0',
            ],
        ];

        $sliderSlidesSetting = $allSettings->get('slider_slides');
        if ($sliderSlidesSetting && !empty($sliderSlidesSetting->value)) {
            $slides = json_decode($sliderSlidesSetting->value, true);
        } else {
            $slides = array_values($sliderDefaults);
        }

        if (is_array($slides)) {
            foreach ($slides as $sIdx => &$slide) {
                $img = $slide['image'] ?? '';
                if (!empty($img) && str_starts_with($img, '/storage/')) {
                    $rel = str_replace('/storage/', '', $img);
                    $exists = file_exists(public_path('uploads/' . $rel))
                        || file_exists(public_path('uploads/cms/' . basename($rel)))
                        || file_exists(public_path('storage/' . $rel))
                        || file_exists(storage_path('app/public/' . $rel));
                    if (!$exists) {
                        $fallbackKey = ($sIdx % 3) + 1;
                        $slide['image'] = $sliderDefaults[$fallbackKey]['image'];
                    }
                }
            }
            unset($slide);
        }

        // 2. About Image
        $aboutImage = $allSettings->get('about_image')?->value ?: 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=1200&auto=format&fit=crop';
        if (!empty($aboutImage) && str_starts_with($aboutImage, '/storage/')) {
            $rel = str_replace('/storage/', '', $aboutImage);
            $exists = file_exists(public_path('uploads/' . $rel))
                || file_exists(public_path('uploads/cms/' . basename($rel)))
                || file_exists(public_path('storage/' . $rel))
                || file_exists(storage_path('app/public/' . $rel));
            if (!$exists) {
                $aboutImage = 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=1200&auto=format&fit=crop';
            }
        }

        // 3. Gallery Items
        $galleryDefaults = [
            1 => [
                'id' => 1,
                'image' => 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?q=80&w=800&auto=format&fit=crop',
                'title' => $allSettings->get('gallery_title_1')?->value ?: 'Classic Taper Fade',
                'tag' => $allSettings->get('gallery_tag_1')?->value ?: 'Potong Rambut',
            ],
            2 => [
                'id' => 2,
                'image' => 'https://images.unsplash.com/photo-1622286342621-4bd786c2447c?q=80&w=800&auto=format&fit=crop',
                'title' => $allSettings->get('gallery_title_2')?->value ?: 'Modern Textured Crop',
                'tag' => $allSettings->get('gallery_tag_2')?->value ?: 'Gaya Rambut Kasual',
            ],
            3 => [
                'id' => 3,
                'image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=800&auto=format&fit=crop',
                'title' => $allSettings->get('gallery_title_3')?->value ?: 'Side Part Pompadour',
                'tag' => $allSettings->get('gallery_tag_3')?->value ?: 'Penataan Rambut',
            ],
            4 => [
                'id' => 4,
                'image' => 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?q=80&w=800&auto=format&fit=crop',
                'title' => $allSettings->get('gallery_title_4')?->value ?: 'Cukur Jenggot & Kumis',
                'tag' => $allSettings->get('gallery_tag_4')?->value ?: 'Perapian Kumis & Jenggot',
            ],
        ];

        $gallerySetting = $allSettings->get('gallery_items');
        if ($gallerySetting && !empty($gallerySetting->value)) {
            $galleryItems = json_decode($gallerySetting->value, true);
        } else {
            $galleryItems = array_values($galleryDefaults);
        }

        if (is_array($galleryItems)) {
            foreach ($galleryItems as $gIdx => &$gItem) {
                $img = $gItem['image'] ?? '';
                if (!empty($img) && str_starts_with($img, '/storage/')) {
                    $rel = str_replace('/storage/', '', $img);
                    $exists = file_exists(public_path('uploads/' . $rel))
                        || file_exists(public_path('uploads/cms/' . basename($rel)))
                        || file_exists(public_path('storage/' . $rel))
                        || file_exists(storage_path('app/public/' . $rel));
                    if (!$exists) {
                        $slot = ($gIdx % 4) + 1;
                        $gItem['image'] = $galleryDefaults[$slot]['image'];
                    }
                }
            }
            unset($gItem);
        }

        // 4. Popup Promo Settings
        $popupImage = $allSettings->get('popup_image')?->value ?: 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=2070&auto=format&fit=crop';
        if (!empty($popupImage) && str_starts_with($popupImage, '/storage/')) {
            $rel = str_replace('/storage/', '', $popupImage);
            $exists = file_exists(public_path('uploads/' . $rel))
                || file_exists(public_path('uploads/cms/' . basename($rel)))
                || file_exists(public_path('storage/' . $rel))
                || file_exists(storage_path('app/public/' . $rel));
            if (!$exists) {
                $popupImage = 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=2070&auto=format&fit=crop';
            }
        }
        $popupActive = ($allSettings->get('popup_active')?->value ?? '0') === '1';
        $popupUrl = $allSettings->get('popup_url')?->value ?: '';
        $popupTitle = $allSettings->get('popup_title')?->value ?: 'Pengumuman & Promo';
        $popupButtonText = $allSettings->get('popup_button_text')?->value ?: 'Lihat Detail';

        return view('admin.cms', compact('allSettings', 'slides', 'aboutImage', 'galleryItems', 'popupImage', 'popupActive', 'popupUrl', 'popupTitle', 'popupButtonText'));
    }

    public function update(Request $request)
    {
        // 1. Handle Update Foto Keunggulan (Why Choose Us)
        if ($request->input('target') === 'about_image' || $request->has('reset_about_image') || $request->hasFile('about_image_file')) {
            if ($request->has('reset_about_image') && $request->input('reset_about_image') == '1') {
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => 'about_image'],
                    ['value' => null, 'type' => 'image', 'group' => 'about']
                );
                return redirect()->route('admin.cms', ['tab' => 'about'])->with('success', 'Foto Keunggulan berhasil direset ke foto bawaan standar.');
            }

            $request->validate([
                'about_image_file' => 'required|file|image|mimes:jpeg,png,jpg,webp|max:25600',
            ], [
                'about_image_file.required' => 'Silakan pilih file foto terlebih dahulu sebelum menyimpan.',
                'about_image_file.max' => 'Ukuran foto tidak boleh lebih dari 25 MB.',
                'about_image_file.image' => 'File harus berupa gambar dengan format valid (JPG, PNG, WebP).',
            ]);

            $uploaded = $this->saveCmsImage($request->file('about_image_file'));
            \App\Models\CmsSetting::updateOrCreate(
                ['key' => 'about_image'],
                ['value' => $uploaded, 'type' => 'image', 'group' => 'about']
            );

            return redirect()->route('admin.cms', ['tab' => 'about'])->with('success', 'Foto Keunggulan berhasil diperbarui dan langsung tayang di website.');
        }

        // 2. Handle Update Galeri Portofolio
        if ($request->input('target') === 'gallery') {
            $request->validate([
                'gallery' => 'required|array|min:1',
                'gallery.*.title' => 'nullable|string|max:100',
                'gallery.*.tag' => 'nullable|string|max:100',
                'gallery.*.image_file' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:25600',
            ], [
                'gallery.*.image_file.max' => 'Ukuran foto galeri tidak boleh lebih dari 25 MB.',
                'gallery.*.image_file.image' => 'File harus berupa gambar dengan format valid (JPG, PNG, WebP).',
            ]);

            $rawGallery = $request->input('gallery', []);
            $processedGallery = [];

            foreach ($rawGallery as $index => $itemData) {
                $imagePath = $itemData['existing_image'] ?? '';

                if ($request->hasFile("gallery.$index.image_file")) {
                    $imagePath = $this->saveCmsImage($request->file("gallery.$index.image_file"));
                }

                $title = trim($itemData['title'] ?? '') ?: 'Model Rambut';
                $tag = trim($itemData['tag'] ?? '') ?: 'Potong Rambut';

                $processedGallery[] = [
                    'id' => $index + 1,
                    'image' => $imagePath,
                    'title' => $title,
                    'tag' => $tag,
                ];

                // Backward compatibility
                $slot = $index + 1;
                if (!empty($imagePath)) {
                    \App\Models\CmsSetting::updateOrCreate(
                        ['key' => "gallery_image_$slot"],
                        ['value' => $imagePath, 'type' => 'image', 'group' => 'gallery']
                    );
                }
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => "gallery_title_$slot"],
                    ['value' => $title, 'type' => 'text', 'group' => 'gallery']
                );
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => "gallery_tag_$slot"],
                    ['value' => $tag, 'type' => 'text', 'group' => 'gallery']
                );
            }

            // Save unified JSON configuration
            \App\Models\CmsSetting::updateOrCreate(
                ['key' => 'gallery_items'],
                ['value' => json_encode($processedGallery), 'type' => 'json', 'group' => 'gallery']
            );

            return redirect()->route('admin.cms', ['tab' => 'gallery'])->with('success', 'Galeri portofolio berhasil diperbarui dan aktif di website.');
        }

        // 4. Handle Update Popup Promo (Modal)
        if ($request->input('target') === 'popup') {
            $request->validate([
                'popup_image_file' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:25600',
                'popup_url' => 'nullable|string|max:500',
            ], [
                'popup_image_file.max' => 'Ukuran foto poster pop-up tidak boleh lebih dari 25 MB.',
                'popup_image_file.image' => 'File harus berupa gambar dengan format valid (JPG, PNG, WebP).',
            ]);

            $isActive = $request->has('popup_active') && $request->input('popup_active') == '1';
            \App\Models\CmsSetting::updateOrCreate(
                ['key' => 'popup_active'],
                ['value' => $isActive ? '1' : '0', 'type' => 'text', 'group' => 'popup']
            );

            if ($request->has('popup_url')) {
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => 'popup_url'],
                    ['value' => trim($request->input('popup_url') ?? '') ?: '#', 'type' => 'text', 'group' => 'popup']
                );
            }

            if ($request->has('popup_title')) {
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => 'popup_title'],
                    ['value' => trim($request->input('popup_title') ?? '') ?: 'Pengumuman & Promo', 'type' => 'text', 'group' => 'popup']
                );
            }

            if ($request->has('popup_button_text')) {
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => 'popup_button_text'],
                    ['value' => trim($request->input('popup_button_text') ?? '') ?: 'Lihat Detail', 'type' => 'text', 'group' => 'popup']
                );
            }

            if ($request->hasFile('popup_image_file')) {
                $uploaded = $this->saveCmsImage($request->file('popup_image_file'));
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => 'popup_image'],
                    ['value' => $uploaded, 'type' => 'image', 'group' => 'popup']
                );
            }

            $statusText = $isActive ? 'diaktifkan dan tayang di website' : 'dinonaktifkan';
            return redirect()->route('admin.cms', ['tab' => 'popup'])->with('success', "Pengaturan Pop-up Promo berhasil diperbarui (Status: $statusText).");
        }

        // 3. Handle Update Banner Slider Promo
        $request->validate([
            'slides' => 'required|array|min:1',
            'slides.*.text' => 'nullable|string|max:255',
            'slides.*.image_file' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:25600',
        ], [
            'slides.*.image_file.max' => 'Ukuran gambar banner tidak boleh lebih dari 25 MB.',
            'slides.*.image_file.image' => 'File harus berupa gambar dengan format valid (JPG, PNG, WebP).',
        ]);

        $processedSlides = [];
        $rawSlides = $request->input('slides', []);

        foreach ($rawSlides as $index => $slideData) {
            $imagePath = $slideData['existing_image'] ?? '';

            if ($request->hasFile("slides.$index.image_file")) {
                $imagePath = $this->saveCmsImage($request->file("slides.$index.image_file"));
            }

            $isActive = !empty($slideData['is_active']);

            $processedSlides[] = [
                'id' => $index + 1,
                'image' => $imagePath,
                'text' => $slideData['text'] ?? '',
                'is_active' => $isActive,
            ];

            // Backward compatibility
            $i = $index + 1;
            if (!empty($imagePath)) {
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => "slider_image_$i"],
                    ['value' => $imagePath, 'type' => 'image', 'group' => 'slider']
                );
            }
            \App\Models\CmsSetting::updateOrCreate(
                ['key' => "slider_text_$i"],
                ['value' => $slideData['text'] ?? '', 'type' => 'text', 'group' => 'slider']
            );
            \App\Models\CmsSetting::updateOrCreate(
                ['key' => "slider_active_$i"],
                ['value' => $isActive ? '1' : '0', 'type' => 'text', 'group' => 'slider']
            );
        }

        // Save unified JSON configuration
        \App\Models\CmsSetting::updateOrCreate(
            ['key' => 'slider_slides'],
            ['value' => json_encode($processedSlides), 'type' => 'json', 'group' => 'slider']
        );

        // Clean up any obsolete slider keys if slide count decreased
        $maxIndex = count($processedSlides);
        \App\Models\CmsSetting::where('group', 'slider')
            ->where(function ($query) use ($maxIndex) {
                for ($k = $maxIndex + 1; $k <= 30; $k++) {
                    $query->orWhere('key', "slider_image_$k")
                          ->orWhere('key', "slider_text_$k")
                          ->orWhere('key', "slider_active_$k");
                }
            })->delete();

        return redirect()->route('admin.cms', ['tab' => 'slider'])->with('success', 'Banner promo website berhasil diperbarui.');
    }

    public function deleteSlide(Request $request)
    {
        $allSettings = \App\Models\CmsSetting::all()->keyBy('key');

        $sliderDefaults = [
            1 => [
                'id' => 1,
                'image' => 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?q=80&w=1920&auto=format&fit=crop',
                'text' => $allSettings->get('slider_text_1')?->value ?: 'Layanan Grooming Panggilan Kelas Eksekutif — Langsung ke Lokasi Anda',
                'is_active' => $allSettings->get('slider_active_1')?->value !== '0',
            ],
            2 => [
                'id' => 2,
                'image' => 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?q=80&w=1920&auto=format&fit=crop',
                'text' => $allSettings->get('slider_text_2')?->value ?: 'Barber Berpengalaman dengan Standar Sterilisasi Peralatan Medis',
                'is_active' => $allSettings->get('slider_active_2')?->value !== '0',
            ],
            3 => [
                'id' => 3,
                'image' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop',
                'text' => $allSettings->get('slider_text_3')?->value ?: 'Ritual Cukur dan Perawatan Lengkap untuk Pria Modern',
                'is_active' => $allSettings->get('slider_active_3')?->value !== '0',
            ],
        ];

        // Format 1: Payload sends remaining slides directly
        if ($request->has('slides') && is_array($request->input('slides'))) {
            $rawSlides = $request->input('slides');
            if (count($rawSlides) < 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Minimal harus menyisakan 1 banner slider untuk beranda website.',
                ], 422);
            }

            $processedSlides = [];
            foreach ($rawSlides as $index => $slideData) {
                $imagePath = $slideData['existing_image'] ?? ($slideData['image'] ?? '');
                $isActive = !empty($slideData['is_active']);

                $processedSlides[] = [
                    'id' => $index + 1,
                    'image' => $imagePath,
                    'text' => $slideData['text'] ?? '',
                    'is_active' => $isActive,
                ];

                $i = $index + 1;
                if (!empty($imagePath)) {
                    \App\Models\CmsSetting::updateOrCreate(
                        ['key' => "slider_image_$i"],
                        ['value' => $imagePath, 'type' => 'image', 'group' => 'slider']
                    );
                }
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => "slider_text_$i"],
                    ['value' => $slideData['text'] ?? '', 'type' => 'text', 'group' => 'slider']
                );
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => "slider_active_$i"],
                    ['value' => $isActive ? '1' : '0', 'type' => 'text', 'group' => 'slider']
                );
            }
        } else {
            // Format 2: Payload sends single index to delete
            $deleteIndex = (int) $request->input('index', 0);
            $sliderSlidesSetting = $allSettings->get('slider_slides');
            if ($sliderSlidesSetting && !empty($sliderSlidesSetting->value)) {
                $slides = json_decode($sliderSlidesSetting->value, true);
            } else {
                $slides = array_values($sliderDefaults);
            }

            if (!is_array($slides) || count($slides) <= 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Minimal harus menyisakan 1 banner slider untuk beranda website.',
                ], 422);
            }

            if (!isset($slides[$deleteIndex])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Slide tidak ditemukan atau sudah terhapus.',
                ], 404);
            }

            array_splice($slides, $deleteIndex, 1);

            $processedSlides = [];
            foreach ($slides as $idx => $s) {
                $processedSlides[] = [
                    'id' => $idx + 1,
                    'image' => $s['image'] ?? '',
                    'text' => $s['text'] ?? '',
                    'is_active' => !empty($s['is_active']),
                ];

                $k = $idx + 1;
                if (!empty($s['image'])) {
                    \App\Models\CmsSetting::updateOrCreate(
                        ['key' => "slider_image_$k"],
                        ['value' => $s['image'], 'type' => 'image', 'group' => 'slider']
                    );
                }
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => "slider_text_$k"],
                    ['value' => $s['text'] ?? '', 'type' => 'text', 'group' => 'slider']
                );
                \App\Models\CmsSetting::updateOrCreate(
                    ['key' => "slider_active_$k"],
                    ['value' => !empty($s['is_active']) ? '1' : '0', 'type' => 'text', 'group' => 'slider']
                );
            }
        }

        // Simpan konfigurasi JSON terpadu ke database
        \App\Models\CmsSetting::updateOrCreate(
            ['key' => 'slider_slides'],
            ['value' => json_encode($processedSlides), 'type' => 'json', 'group' => 'slider']
        );

        // Bersihkan seluruh legacy keys yang sudah tidak dipakai agar sinkron
        $newCount = count($processedSlides);
        \App\Models\CmsSetting::where('group', 'slider')
            ->where(function ($query) use ($newCount) {
                for ($k = $newCount + 1; $k <= 30; $k++) {
                    $query->orWhere('key', "slider_image_$k")
                          ->orWhere('key', "slider_text_$k")
                          ->orWhere('key', "slider_active_$k");
                }
            })->delete();

        return response()->json([
            'success' => true,
            'message' => 'Slide banner berhasil dihapus permanen dari database dan website.',
            'remaining_count' => $newCount,
        ]);
    }
    private function saveCmsImage(\Illuminate\Http\UploadedFile $file): string
    {
        $ext = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = 'cms_' . time() . '_' . \Illuminate\Support\Str::random(12) . '.' . $ext;

        // 1. Simpan fisik langsung ke public/uploads/cms (dijamin 100% aman dan langsung disajikan web server tanpa ketergantungan symlink)
        $publicDir = public_path('uploads/cms');
        if (! is_dir($publicDir)) {
            @mkdir($publicDir, 0755, true);
        }
        $file->move($publicDir, $filename);

        // 2. Duplikasi ke public/storage/cms dan storage/app/public/cms untuk kompatibilitas ganda
        try {
            $pubStorageDir = public_path('storage/cms');
            if (! is_dir($pubStorageDir)) {
                @mkdir($pubStorageDir, 0755, true);
            }
            @copy($publicDir . '/' . $filename, $pubStorageDir . '/' . $filename);

            $storageAppDir = storage_path('app/public/cms');
            if (! is_dir($storageAppDir)) {
                @mkdir($storageAppDir, 0755, true);
            }
            @copy($publicDir . '/' . $filename, $storageAppDir . '/' . $filename);
        } catch (\Throwable $e) {}

        return '/uploads/cms/' . $filename;
    }
}
