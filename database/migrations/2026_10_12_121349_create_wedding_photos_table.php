<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Album partagé : photos déposées par les invités pendant et après le
     * mariage. Le couple peut masquer une photo.
     */
    public function up(): void
    {
        Schema::create('wedding_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();
            // Invité connu (dépôt depuis son invitation) ; null via le QR code des tables.
            $table->foreignId('guest_id')->nullable()->constrained()->nullOnDelete();
            $table->string('uploader_name', 100)->nullable();
            $table->string('path');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->timestamps();

            $table->index(['wedding_id', 'is_hidden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wedding_photos');
    }
};
