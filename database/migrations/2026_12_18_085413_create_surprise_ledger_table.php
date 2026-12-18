<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historique de tous les mouvements d'argent des cartes surprises.
        // Une ligne n'est jamais modifiée ni supprimée : on ajoute une correction.
        Schema::create('surprise_ledger', function (Blueprint $table) {
            $table->id();
            $table->dateTime('occurred_at')->index();
            $table->string('type', 30)->index();
            // Montant signé en francs CFA.
            $table->integer('amount');
            $table->string('phone', 20)->nullable();
            $table->string('network', 10)->nullable();
            $table->string('transaction_id', 60)->nullable();
            $table->string('status', 20)->nullable();
            // Pas de clé étrangère : l'historique doit survivre à toute suppression.
            $table->unsignedBigInteger('card_id')->nullable()->index();
            $table->unsignedBigInteger('payment_id')->nullable()->index();
            $table->unsignedBigInteger('ambassador_id')->nullable()->index();
            $table->unsignedBigInteger('withdrawal_id')->nullable();
            $table->unsignedBigInteger('corrects_id')->nullable();
            $table->string('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->dateTime('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surprise_ledger');
    }
};
