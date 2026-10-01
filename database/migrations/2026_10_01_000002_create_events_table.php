<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Les moments d'un mariage : dot, mairie, cérémonie religieuse, réception...
     */
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();

            // Valeur de App\Enums\EventType.
            $table->string('type', 20)->default('autre');
            $table->string('title', 150);
            $table->dateTime('starts_at');

            $table->string('venue_name', 150);
            $table->string('address')->nullable();
            $table->string('google_maps_url', 500)->nullable();
            $table->string('dress_code', 150)->nullable();

            $table->timestamps();

            // Le programme est toujours affiché par ordre chronologique.
            $table->index(['wedding_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
