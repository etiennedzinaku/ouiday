<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bénédictions vocales : un message enregistré par l'invité depuis son
     * invitation, écouté uniquement par les mariés (livre d'or sonore).
     */
    public function up(): void
    {
        Schema::create('voice_blessings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->string('path');
            $table->string('mime_type', 60);
            $table->unsignedSmallInteger('duration')->nullable();
            // Coup de cœur des mariés : à faire écouter pendant la soirée.
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();

            $table->index(['wedding_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_blessings');
    }
};
