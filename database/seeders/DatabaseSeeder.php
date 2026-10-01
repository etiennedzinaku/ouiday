<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de démonstration.
     *
     * Comptes créés (mot de passe : « password », à changer en production) :
     * - admin@ouiday.tg      → administrateur
     * - kossi.ella@ouiday.tg → couple de démonstration
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Administrateur OuiDay',
            'email' => 'admin@ouiday.tg',
            'role' => UserRole::Admin,
        ]);

        $this->call([DemoWeddingSeeder::class, ThemeShowcaseSeeder::class]);
    }
}
