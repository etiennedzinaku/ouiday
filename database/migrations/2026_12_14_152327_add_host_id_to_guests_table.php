<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            // Invité d'une autre personne que les mariés (vide : aucune). Personne retirée : l'invité reste.
            $table->foreignId('host_id')->nullable()->after('side')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('host_id');
        });
    }
};
