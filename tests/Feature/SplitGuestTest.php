<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SplitGuestTest extends TestCase
{
    use RefreshDatabase;

    private Wedding $wedding;

    private Guest $family;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wedding = Wedding::factory()->create();
        $event = Event::factory()->for($this->wedding)->create();
        $host = $this->wedding->hosts()->create(['name' => 'Nancy']);
        $this->family = Guest::factory()->for($this->wedding)->create([
            'full_name' => 'Famille ATANDJI', 'display_name' => 'Famille ATANDJI',
            'max_companions' => 3, 'table_name' => 'Table 1 · Jourdain', 'phone' => '+22890000001',
        ]);
        $this->family->forceFill(['host_id' => $host->id])->save();
        $this->family->events()->sync([$event->id]);
    }

    public function test_une_famille_devient_plusieurs_invitations_a_la_meme_table(): void
    {
        $token = $this->family->token;

        $this->actingAsTeamOf($this->wedding)->get("/mon-mariage/invites/{$this->family->id}/scinder")
            ->assertOk()->assertSee('4 places');

        $this->actingAsTeamOf($this->wedding)->post("/mon-mariage/invites/{$this->family->id}/scinder", ['parts' => [
            ['name' => 'Yao ATANDJI', 'seats' => 2, 'phone' => ''],
            ['name' => 'Abla ATANDJI', 'seats' => 2, 'phone' => '90 00 00 02'],
        ]])->assertRedirect('/mon-mariage/invites');

        $yao = $this->family->fresh();
        $this->assertSame('Yao ATANDJI', $yao->display_name);
        $this->assertSame(2, $yao->seats());
        $this->assertSame($token, $yao->token);
        $this->assertSame('+22890000001', $yao->phone);

        $abla = $this->wedding->guests()->where('full_name', 'Abla ATANDJI')->sole();
        $this->assertSame(2, $abla->seats());
        $this->assertSame('+22890000002', $abla->phone);
        $this->assertSame('Table 1 · Jourdain', $abla->table_name);
        $this->assertSame('Nancy', $abla->host->name);
        $this->assertSame($yao->events()->pluck('events.id')->all(), $abla->events()->pluck('events.id')->all());
        $this->assertNotSame($yao->checkin_code, $abla->checkin_code);
    }

    public function test_le_total_des_places_doit_rester_le_meme(): void
    {
        $this->actingAsTeamOf($this->wedding)->post("/mon-mariage/invites/{$this->family->id}/scinder", ['parts' => [
            ['name' => 'Yao ATANDJI', 'seats' => 2],
            ['name' => 'Abla ATANDJI', 'seats' => 3],
        ]])->assertSessionHasErrors('parts');

        $this->assertSame(1, $this->wedding->guests()->count());
        $this->assertSame(4, $this->family->fresh()->seats());
    }

    public function test_un_numero_deja_utilise_est_refuse(): void
    {
        Guest::factory()->for($this->wedding)->create(['phone' => '+22890000009']);

        $this->actingAsTeamOf($this->wedding)->post("/mon-mariage/invites/{$this->family->id}/scinder", ['parts' => [
            ['name' => 'Yao ATANDJI', 'seats' => 2],
            ['name' => 'Abla ATANDJI', 'seats' => 2, 'phone' => '90 00 00 09'],
        ]])->assertSessionHasErrors('parts');

        $this->assertSame(4, $this->family->fresh()->seats());
    }

    public function test_impossible_pour_une_seule_place_ou_une_famille_deja_arrivee(): void
    {
        $alone = Guest::factory()->for($this->wedding)->create(['max_companions' => 0]);
        $this->actingAsTeamOf($this->wedding)->get("/mon-mariage/invites/{$alone->id}/scinder")->assertRedirect('/mon-mariage/invites');

        $this->family->checkIn(2);
        $this->actingAsTeamOf($this->wedding)->post("/mon-mariage/invites/{$this->family->id}/scinder", ['parts' => [
            ['name' => 'Yao ATANDJI', 'seats' => 2],
            ['name' => 'Abla ATANDJI', 'seats' => 2],
        ]])->assertRedirect('/mon-mariage/invites');
        $this->assertSame(1, $this->wedding->guests()->where('id', '!=', $alone->id)->count());
    }

    public function test_les_maries_completent_numeros_et_scindent_mais_ne_modifient_pas_le_reste(): void
    {
        $couple = $this->wedding->user;
        $this->family->forceFill(['phone' => null])->save();

        $this->actingAs($couple)->get('/mon-mariage/invites')
            ->assertOk()->assertSee('Ajouter le numéro')->assertSee('Scinder')->assertDontSee('Modifier</a>', false);

        $this->actingAs($couple)->putJson("/mon-mariage/invites/{$this->family->id}/telephone", ['phone' => '90 11 22 33'])->assertOk();
        $this->assertSame('+22890112233', $this->family->fresh()->phone);

        $this->actingAs($couple)->post("/mon-mariage/invites/{$this->family->id}/scinder", ['parts' => [
            ['name' => 'Yao ATANDJI', 'seats' => 3],
            ['name' => 'Abla ATANDJI', 'seats' => 1],
        ]])->assertRedirect('/mon-mariage/invites');
        $this->assertSame(2, $this->wedding->guests()->count());

        $this->actingAs($couple)->get("/mon-mariage/invites/{$this->family->id}/modifier")->assertForbidden();
        $this->actingAs($couple)->delete("/mon-mariage/invites/{$this->family->id}")->assertForbidden();
    }

    public function test_on_ne_peut_pas_scinder_l_invite_d_un_autre_mariage(): void
    {
        $other = Guest::factory()->create(['max_companions' => 3]);

        $this->actingAsTeamOf($this->wedding)->get("/mon-mariage/invites/{$other->id}/scinder")->assertNotFound();
    }
}
