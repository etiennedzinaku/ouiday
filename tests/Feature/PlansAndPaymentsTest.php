<?php

namespace Tests\Feature;

use App\Enums\WeddingPlan;
use App\Models\Guest;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PlansAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    /* ---------------- Pas de limite d'invitations ---------------- */

    public function test_un_mariage_sans_formule_enregistree_n_a_pas_de_limite_d_invites(): void
    {
        $wedding = Wedding::factory()->unpaid()->create();
        Guest::factory()->for($wedding)->count(10)->create();

        $this->actingAs($wedding->user)->get('/mon-mariage/invites/ajouter')->assertOk();
        $this->actingAs($wedding->user)->post('/mon-mariage/invites', ['full_name' => 'Onzième', 'max_companions' => 0])
            ->assertRedirect(route('couple.guests.index'));

        $this->assertSame(11, $wedding->guests()->count());
    }

    public function test_l_import_ajoute_toute_la_liste(): void
    {
        $wedding = Wedding::factory()->unpaid()->create();
        Guest::factory()->for($wedding)->count(9)->create();
        $csv = UploadedFile::fake()->createWithContent('invites.csv', "nom,telephone\nAma Mensah,90000001\nKofi Lawson,90000002\nEsi Ayité,90000003\n");

        $this->actingAs($wedding->user)->post('/mon-mariage/invites/importer', ['file' => $csv])
            ->assertRedirect()
            ->assertSessionHas('import', fn ($import) => $import['created'] === 3);

        $this->assertSame(12, $wedding->guests()->count());
    }

    /* ---------------- Formules : réglées directement à l'équipe ---------------- */

    public function test_le_couple_n_a_plus_de_page_formule(): void
    {
        $wedding = Wedding::factory()->unpaid()->create();

        $this->actingAs($wedding->user)->get('/mon-mariage/formule')->assertNotFound();
        $this->actingAs($wedding->user)->post('/mon-mariage/formule', ['plan' => 'prestige'])->assertNotFound();

        $this->assertFalse($wedding->fresh()->isPaid());
        $this->assertSame(0, Payment::count());
    }

    public function test_les_prix_restent_affiches_et_les_formules_se_demandent_sur_whatsapp(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('45 000')
            ->assertSee(rawurlencode('Bonjour OuiDay ! Je souhaite la formule Premium pour mon invitation de mariage.'), false)
            ->assertDontSee('/inscription', false);
    }

    /* ---------------- Admin ---------------- */

    public function test_l_admin_active_une_formule_payee_en_especes(): void
    {
        $admin = User::factory()->admin()->create();
        $wedding = Wedding::factory()->unpaid()->create();

        $this->actingAs($admin)->put("/admin/mariages/{$wedding->id}/formule", ['plan' => 'prestige', 'amount' => 70000])->assertRedirect();

        $this->assertSame(WeddingPlan::Prestige, $wedding->fresh()->plan);
        $this->assertSame(70000, Payment::sole()->amount);
        $this->assertSame('manuel', Payment::sole()->provider);

        $this->actingAs($wedding->user)->put("/admin/mariages/{$wedding->id}/formule", ['plan' => 'prestige'])->assertForbidden();
    }
}
