<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plan de tables : les tables de la salle et leur position sur le plan.
     * Les invités y sont rattachés par leur « table_name » (le nom de la table),
     * ce qui garde l'import Excel et l'accueil inchangés.
     */
    public function up(): void
    {
        Schema::create('seating_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->unsignedSmallInteger('capacity')->default(10);
            // round (ronde) ou long (rectangulaire, table d'honneur).
            $table->string('shape', 10)->default('round');
            // Position sur le plan, en millièmes de la largeur et de la hauteur.
            $table->unsignedSmallInteger('pos_x')->default(500);
            $table->unsignedSmallInteger('pos_y')->default(500);
            // Repère pour l'invité (ex : « à gauche de l'estrade »).
            $table->string('location_hint', 120)->nullable();
            $table->timestamps();

            $table->unique(['wedding_id', 'name']);
        });

        // Tables déjà saisies sur les invités : créées sur le plan, en grille.
        $names = DB::table('guests')->whereNotNull('table_name')->where('table_name', '!=', '')
            ->select('wedding_id', 'table_name')->distinct()->orderBy('table_name')->get()
            ->groupBy('wedding_id');

        foreach ($names as $weddingId => $rows) {
            foreach ($rows->values() as $i => $row) {
                DB::table('seating_tables')->insert([
                    'wedding_id' => $weddingId,
                    'name' => $row->table_name,
                    'pos_x' => 150 + ($i % 4) * 233,
                    'pos_y' => 200 + intdiv($i, 4) * 200,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seating_tables');
    }
};
