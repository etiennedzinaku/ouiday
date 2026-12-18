<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cartes surprises : chaque acheteur devient ambassadeur (un numéro = un ambassadeur).
        Schema::create('surprise_ambassadors', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->unique();
            $table->string('name', 60);
            // Lien privé de l'espace ambassadeur.
            $table->char('token', 32)->unique();
            // Carte qui l'a fait ambassadeur (la table des cartes est créée ensuite).
            $table->unsignedBigInteger('first_card_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surprise_ambassadors');
    }
};
