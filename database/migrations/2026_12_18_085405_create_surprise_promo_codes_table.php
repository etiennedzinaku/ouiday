<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Codes promo : celui d'un ambassadeur (avec commission) ou un code maison (sans).
        Schema::create('surprise_promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->foreignId('ambassador_id')->nullable()->constrained('surprise_ambassadors')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Code maison de l'offre de lancement.
        DB::table('surprise_promo_codes')->insert([
            'code' => 'LANCEMENT',
            'ambassador_id' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('surprise_promo_codes');
    }
};
