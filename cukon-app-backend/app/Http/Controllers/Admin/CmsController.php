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

        $sliderSlidesSetting = $allSettings->get('slider_slides');
        if ($sliderSlidesSetting && !empty($sliderSlidesSetting->value)) {
            $slides = json_decode($sliderSlidesSetting->value, true);
        } else {
            $sliderDefaults = [
                1 => [
                    'id' => 1,
                    'image' => $allSettings->get('slider_image_1')?->value ?: 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?q=80&w=1920&auto=format&fit=crop',
                    'text' => $allSettings->get('slider_text_1')?->value ?: 'Layanan Grooming Panggilan Kelas Eksekutif — Langsung ke Lokasi Anda',
                    'is_active' => $allSettings->get('slider_active_1')?->value !== '0',
                ],
                2 => [
                    'id' => 2,
                    'image' => $allSettings->get('slider_image_2')?->value ?: 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?q=80&w=1920&auto=format&fit=crop',
                    'text' => $allSettings->get('slider_text_2')?->value ?: 'Barber Berpengalaman dengan Standar Sterilisasi Peralatan Medis',
                    'is_active' => $allSettings->get('slider_active_2')?->value !== '0',
                ],
                3 => [
                    'id' => 3,
                    'image' => $allSettings->get('slider_image_3')?->value ?: 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop',
                    'text' => $allSettings->get('slider_text_3')?->value ?: 'Ritual Cukur dan Perawatan Lengkap untuk Pria Modern',
                    'is_active' => $allSettings->get('slider_active_3')?->value !== '0',
                ],
            ];
            $slides = array_values($sliderDefaults);
        }

        return view('admin.cms', compact('allSettings', 'slides'));
    }

    public function update(Request $request)
    {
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
                $uploaded = $request->file("slides.$index.image_file")->store('cms', 'public');
                $imagePath = '/storage/' . $uploaded;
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

        return redirect()->back()->with('success', 'Banner promo website berhasil diperbarui.');
    }
}
