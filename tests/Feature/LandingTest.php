<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_d_accueil_s_affiche_avec_son_apercu_de_lien(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('on s\'occupe de', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('Questions fréquentes');

        // L'image d'aperçu de la marque a bien été générée.
        $this->assertCount(1, Storage::disk('public')->files('og'));
    }

    public function test_l_apercu_whatsapp_du_mariage_de_demo_illustre_la_page(): void
    {
        $wedding = Wedding::factory()->create();
        $guest = Guest::factory()->for($wedding)->create();
        $guest->forceFill(['token' => config('ouiday.demo_tokens.royal_kente')])->save();

        $this->get('/')->assertOk()->assertSee("/storage/weddings/{$wedding->id}/og-", false);
    }
}
