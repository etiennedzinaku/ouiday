<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Couleurs personnalisées d'un mariage, appliquées par-dessus son thème :
     * {"accent": "#7A1F3D", "background": "#1B0F14"} (chaque clé est facultative).
     */
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->json('custom_colors')->nullable()->after('theme');
        });
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn('custom_colors');
        });
    }
};
