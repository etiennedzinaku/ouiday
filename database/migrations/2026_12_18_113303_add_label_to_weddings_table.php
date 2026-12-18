<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nom court quand un couple a plusieurs événements séparés (« Mariage », « Réception »).
        Schema::table('weddings', function (Blueprint $table) {
            $table->string('label', 40)->nullable()->after('groom_name');
        });
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn('label');
        });
    }
};
