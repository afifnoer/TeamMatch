<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LandingPageFase0Test extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_all_required_sections_without_pii(): void
    {
        Cache::forget('landing:public_data');
        $this->seed();

        $response = $this->get(route('landing'));

        $response->assertOk();
        $response->assertSee('TeamMatch', false);
        $response->assertSee('Temukan Rekan Tim Lomba yang', false);
        $response->assertSee('Fitur Utama', false);
        $response->assertSee('Cara Kerja', false);
        $response->assertSee('GEMASTIK 2026', false);
        $response->assertSee('PKM-KC 2026', false);
        $response->assertSee('Tim Garuda AI', false);
        $response->assertSee('87% Match', false);
        $response->assertSee('Daftar Gratis', false);
        $response->assertSee('Lihat Detail Lomba', false);
        $response->assertSee('16 lomba sedang buka', false);
        $response->assertSee('Lihat Semua Lomba', false);
        $response->assertDontSee('Info Akses Detail Lomba', false);
        $this->assertCount(6, $response->viewData('competitions'));

        // Pastikan tidak ada field sensitif PII pada output publik (SR-03)
        $response->assertDontSee('"nim":', false);
        $response->assertDontSee('"email":', false);
        $response->assertDontSee('mahasiswa1@teammatch.ac.id', false);
        $response->assertDontSee('2300018001', false);
    }

    public function test_landing_page_primary_auth_and_competition_routes_work(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();

        $competitionUrl = route('competitions.show', ['competition' => 1]);
        $this->get($competitionUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', $competitionUrl)
            ->assertSessionHas('info');
    }
}
