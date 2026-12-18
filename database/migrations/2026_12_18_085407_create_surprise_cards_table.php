<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cartes surprises (anniversaire, nouvel an), créées sans compte.
        Schema::create('surprise_cards', function (Blueprint $table) {
            $table->id();
            $table->string('occasion', 20);
            $table->string('theme', 40);
            $table->string('status', 30)->default('draft')->index();
            // Lien privé de l'expéditeur (création, suivi) et lien cadeau du destinataire.
            $table->char('owner_token', 32)->unique();
            $table->char('gift_token', 32)->nullable()->unique();
            $table->string('recipient_name', 40)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            // Fuseau du destinataire : l'heure d'ouverture y est choisie.
            $table->string('timezone', 40)->default('Africa/Lome');
            $table->dateTime('opens_at')->nullable();
            // Données de chaque module (message, quiz, cadeau...), rangées par clé.
            $table->json('content')->nullable();
            $table->json('skipped_steps')->nullable();
            $table->string('seed', 64);
            $table->string('sender_name', 40)->nullable();
            $table->string('sender_phone', 20)->nullable()->index();
            $table->foreignId('promo_code_id')->nullable()->constrained('surprise_promo_codes')->nullOnDelete();
            $table->unsignedInteger('price')->nullable();
            // Suivi de l'ouverture par le destinataire.
            $table->dateTime('opened_at')->nullable()->index();
            $table->dateTime('candles_blown_at')->nullable();
            $table->string('candles_method', 10)->nullable();
            $table->unsignedTinyInteger('quiz_score')->nullable();
            $table->dateTime('gift_accepted_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('activated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surprise_cards');
    }
};
