<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Photos et vocaux d'une carte, sur le disque privé.
        Schema::create('surprise_card_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained('surprise_cards')->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('path');
            $table->string('mime_type', 60)->nullable();
            $table->unsignedTinyInteger('position')->default(0);
            $table->unsignedSmallInteger('duration')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surprise_card_media');
    }
};
