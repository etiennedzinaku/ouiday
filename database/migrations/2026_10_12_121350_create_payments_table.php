<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paiements des formules (Mobile Money via le prestataire configuré,
     * ou encaissement manuel enregistré par l'admin).
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan', 20);
            // Montant en francs CFA (XOF, sans centimes).
            $table->unsignedInteger('amount');
            $table->char('currency', 3)->default('XOF');
            // simulation, fedapay, manuel.
            $table->string('provider', 20);
            // Identifiant de la transaction chez le prestataire.
            $table->string('provider_reference', 100)->nullable()->index();
            // pending, paid, failed.
            $table->string('status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
