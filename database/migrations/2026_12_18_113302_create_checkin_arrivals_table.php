<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Accueil : chaque passage à l'entrée (une famille peut arriver en plusieurs fois).
        Schema::create('checkin_arrivals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('people');
            // Prénoms des personnes arrivées à ce passage (facultatif).
            $table->string('names', 200)->nullable();
            $table->dateTime('arrived_at');
            $table->timestamps();
        });

        // Les entrées déjà enregistrées deviennent un premier passage.
        DB::table('guests')->whereNotNull('checked_in_at')->orderBy('id')->each(function (object $guest) {
            DB::table('checkin_arrivals')->insert([
                'guest_id' => $guest->id,
                'people' => max(1, (int) $guest->checked_in_people),
                'arrived_at' => $guest->checked_in_at,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkin_arrivals');
    }
};
