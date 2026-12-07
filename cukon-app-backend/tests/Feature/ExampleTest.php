<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_landing_page_is_translated_to_indonesian(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Check Indonesian navigation and section anchors
        $response->assertSee('#layanan');
        $response->assertSee('#keunggulan');
        $response->assertSee('#galeri');
        $response->assertSee('id="layanan"', false);
        $response->assertSee('id="keunggulan"', false);
        $response->assertSee('id="galeri"', false);
        $response->assertSee('href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon"', false);

        // Check translated headings & content
        $response->assertSee('Pilihan Layanan');
        $response->assertSee('Signature Haircut');
        $response->assertSee('Haircut + Beard Grooming');
        $response->assertSee('Executive Luxury Experience');
        $response->assertSee('Galeri Kami');
        $response->assertSee('Pertanyaan yang Sering Diajukan');
        $response->assertSee('Kontak');

        // Check Spanish placeholders are absent
        $response->assertDontSee('#servicios');
        $response->assertDontSee('#experiencia');
        $response->assertDontSee('#galeria');
        $response->assertDontSee('Menú de Servicios');
        $response->assertDontSee('Elige tu experiencia');
        $response->assertDontSee('Corte Signature');
        $response->assertDontSee('Reservar Cita');
        $response->assertDontSee('Nuestra Galería');
        $response->assertDontSee('Preguntas Frecuentes');
        $response->assertDontSee('Contacto');
        $response->assertDontSee('abre muchas puertas');
    }

    public function test_legacy_apk_download_route_redirects_to_google_play(): void
    {
        $this->get('/download-apk')
            ->assertRedirect('https://play.google.com/store/apps/details?id=com.coglinetech.cukon');
    }
}
