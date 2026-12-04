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

    /* ---------------- Limite d'invitations ---------------- */

    public function test_la_version_d_essai_limite_le_nombre_d_invitations(): void
    {
        $wedding = Wedding::factory()->trial()->create();
        Guest::factory()->for($wedding)->count(10)->create();

        $this->actingAs($wedding->user)->post('/mon-mariage/invites', ['full_name' => 'Onzième', 'max_companions' => 0])
            ->assertRedirect(route('couple.plan'));
        $this->actingAs($wedding->user)->get('/mon-mariage/invites/ajouter')->assertRedirect(route('couple.plan'));

        $this->assertSame(10, $wedding->guests()->count());
    }

    public function test_l_import_s_arrete_a_la_limite_de_la_formule(): void
    {
        $wedding = Wedding::factory()->trial()->create();
        Guest::factory()->for($wedding)->count(9)->create();
        $csv = UploadedFile::fake()->createWithContent('invites.csv', "nom,telephone\nAma Mensah,90000001\nKofi Lawson,90000002\nEsi Ayité,90000003\n");

        $this->actingAs($wedding->user)->post('/mon-mariage/invites/importer', ['file' => $csv])
            ->assertRedirect()
            ->assertSessionHas('import', fn ($import) => $import['created'] === 1 && $import['over_limit'] === 2);

        $this->assertSame(10, $wedding->guests()->count());
    }

    /* ---------------- Formules (pas de paiement en ligne) ---------------- */

    public function test_les_formules_s_activent_par_whatsapp_sans_paiement_en_ligne(): void
    {
        $wedding = Wedding::factory()->trial()->create(['groom_name' => 'Kossi', 'bride_name' => 'Ella']);

        $this->actingAs($wedding->user)->get('/mon-mariage/formule')
            ->assertOk()
            ->assertSee('45 000')
            ->assertSee('wa.me/'.config('ouiday.contact_whatsapp'), false)
            ->assertSee(rawurlencode('Bonjour, nous souhaitons la formule Premium pour le mariage de Kossi & Ella.'), false)
            ->assertDontSee('<form method="POST" action="'.url('/mon-mariage/formule').'"', false);
    }

    public function test_un_couple_ne_peut_pas_activer_une_formule_lui_meme(): void
    {
        $wedding = Wedding::factory()->trial()->create();

        $this->actingAs($wedding->user)->post('/mon-mariage/formule', ['plan' => 'prestige'])->assertMethodNotAllowed();

        $this->assertFalse($wedding->fresh()->isPaid());
        $this->assertSame(0, Payment::count());
    }

    /* ---------------- Admin ---------------- */

    public function test_l_admin_active_une_formule_payee_en_especes(): void
    {
        $admin = User::factory()->admin()->create();
        $wedding = Wedding::factory()->trial()->create();

        $this->actingAs($admin)->put("/admin/mariages/{$wedding->id}/formule", ['plan' => 'prestige', 'amount' => 70000])->assertRedirect();

        $this->assertSame(WeddingPlan::Prestige, $wedding->fresh()->plan);
        $this->assertSame(70000, Payment::sole()->amount);
        $this->assertSame('manuel', Payment::sole()->provider);

        $this->actingAs($wedding->user)->put("/admin/mariages/{$wedding->id}/formule", ['plan' => 'prestige'])->assertForbidden();
    }
}
