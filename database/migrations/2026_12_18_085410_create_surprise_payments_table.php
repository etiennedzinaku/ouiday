<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Déclarations de paiement Flooz / T-Money : une ligne par tentative.
        Schema::create('surprise_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained('surprise_cards')->cascadeOnDelete();
            $table->string('network', 10);
            $table->string('transaction_id', 60);
            // ID normalisé, rempli tant que le paiement compte (attente, validé, à rembourser) :
            // un même ID ne peut servir qu'une fois.
            $table->string('transaction_ref', 60)->nullable()->unique();
            $table->string('payer_phone', 20)->index();
            $table->unsignedInteger('amount_expected');
            $table->unsignedInteger('amount_received')->nullable();
            $table->string('screenshot_path')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('rejection_reason', 20)->nullable();
            $table->string('rejection_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surprise_payments');
    }
};
