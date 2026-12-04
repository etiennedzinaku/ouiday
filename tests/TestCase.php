<?php

namespace Tests;

use App\Models\User;
use App\Models\Wedding;
use App\Support\CurrentWedding;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Les fichiers générés pendant les tests (aperçus de liens, photos...)
        // ne doivent jamais atterrir dans le vrai dossier storage.
        Storage::fake('public');
    }

    /**
     * Connecté comme l'équipe qui prépare ce mariage (son organisateur, qui
     * travaille sur ce mariage dans l'espace de gestion). Le couple, lui,
     * ne fait qu'envoyer ses invitations.
     */
    protected function actingAsTeamOf(Wedding $wedding): static
    {
        if (! $wedding->organizer_id) {
            $wedding->forceFill(['organizer_id' => User::factory()->organizer()->create()->id])->save();
        }

        return $this->actingAs(User::findOrFail($wedding->organizer_id))
            ->withSession([CurrentWedding::SESSION_KEY => $wedding->id]);
    }
}
