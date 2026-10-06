<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // Hero Section
            ['key' => 'hero_title', 'type' => 'text', 'value' => 'Welcome to Cukon', 'group' => 'hero'],
            ['key' => 'hero_subtitle', 'type' => 'text', 'value' => 'Your trusted partner for amazing experiences.', 'group' => 'hero'],
            ['key' => 'hero_image', 'type' => 'image', 'value' => null, 'group' => 'hero'],
            
            // Slider
            ['key' => 'slider_image_1', 'type' => 'image', 'value' => 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?q=80&w=1920&auto=format&fit=crop', 'group' => 'slider'],
            ['key' => 'slider_image_2', 'type' => 'image', 'value' => 'https://images.unsplash.com/photo-1585747860715-2ba37e788b70?q=80&w=1920&auto=format&fit=crop', 'group' => 'slider'],
            ['key' => 'slider_image_3', 'type' => 'image', 'value' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=1920&auto=format&fit=crop', 'group' => 'slider'],

            // About Section
            ['key' => 'about_title', 'type' => 'text', 'value' => 'About Us', 'group' => 'about'],
            ['key' => 'about_text', 'type' => 'textarea', 'value' => 'We provide the best services for our customers. We are committed to excellence.', 'group' => 'about'],
            ['key' => 'about_image', 'type' => 'image', 'value' => null, 'group' => 'about'],

            // FAQ
            ['key' => 'faq_1_q', 'type' => 'text', 'value' => 'Apakah harus reservasi dulu?', 'group' => 'faq'],
            ['key' => 'faq_1_a', 'type' => 'textarea', 'value' => 'Sangat disarankan untuk reservasi agar Anda tidak perlu menunggu.', 'group' => 'faq'],
            ['key' => 'faq_2_q', 'type' => 'text', 'value' => 'Metode pembayaran apa saja yang diterima?', 'group' => 'faq'],
            ['key' => 'faq_2_a', 'type' => 'textarea', 'value' => 'Kami menerima Cash, QRIS, dan Transfer Bank.', 'group' => 'faq'],
            ['key' => 'faq_3_q', 'type' => 'text', 'value' => 'Apakah menyediakan layanan home service?', 'group' => 'faq'],
            ['key' => 'faq_3_a', 'type' => 'textarea', 'value' => 'Ya, Anda bisa memesan layanan home service melalui aplikasi mobile kami.', 'group' => 'faq'],

            // Gallery
            ['key' => 'gallery_image_1', 'type' => 'image', 'value' => 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?q=80&w=800&auto=format&fit=crop', 'group' => 'gallery'],
            ['key' => 'gallery_image_2', 'type' => 'image', 'value' => 'https://images.unsplash.com/photo-1502672023488-70e25813eb80?q=80&w=800&auto=format&fit=crop', 'group' => 'gallery'],
            ['key' => 'gallery_image_3', 'type' => 'image', 'value' => 'https://images.unsplash.com/photo-1520338661084-35d1f872d5c6?q=80&w=800&auto=format&fit=crop', 'group' => 'gallery'],
            ['key' => 'gallery_image_4', 'type' => 'image', 'value' => 'https://images.unsplash.com/photo-1622286342621-4bd786c2447c?q=80&w=800&auto=format&fit=crop', 'group' => 'gallery'],

            // Popup
            ['key' => 'popup_active', 'type' => 'text', 'value' => '1', 'group' => 'popup'],
            ['key' => 'popup_image', 'type' => 'image', 'value' => 'https://images.unsplash.com/photo-1593702275687-f8b402bf1fb5?q=80&w=2070&auto=format&fit=crop', 'group' => 'popup'],
            ['key' => 'popup_url', 'type' => 'text', 'value' => '#', 'group' => 'popup'],

            // Contact & Footer
            ['key' => 'contact_email', 'type' => 'text', 'value' => 'hello@cukon.test', 'group' => 'contact'],
            ['key' => 'contact_phone', 'type' => 'text', 'value' => '+62 812 3456 7890', 'group' => 'contact'],
            ['key' => 'contact_address', 'type' => 'text', 'value' => 'DUSUN SIMPAR, RT.064/RW.028, Panjalu, Kec. Panjalu, Kabupaten Ciamis, Jawa Barat 46264', 'group' => 'contact'],
            
            // Social Media
            ['key' => 'social_facebook', 'type' => 'text', 'value' => 'https://facebook.com/cukon', 'group' => 'social'],
            ['key' => 'social_instagram', 'type' => 'text', 'value' => 'https://instagram.com/cukon', 'group' => 'social'],
            ['key' => 'social_twitter', 'type' => 'text', 'value' => 'https://twitter.com/cukon', 'group' => 'social'],

            // Admin Panel
            ['key' => 'admin_login_bg', 'type' => 'image', 'value' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?q=80&w=2070&auto=format&fit=crop', 'group' => 'admin'],
        ];

        foreach ($settings as $setting) {
            \App\Models\CmsSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
