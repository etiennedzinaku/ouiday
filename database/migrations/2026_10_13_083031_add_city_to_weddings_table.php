<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lieu affiché sous la date de l'invitation (« Lomé · Togo », « Sokodé »...).
     * Les mariages existants gardent ce qu'ils affichaient jusqu'ici.
     */
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->string('city', 80)->nullable()->after('wedding_date');
        });

        DB::table('weddings')->update(['city' => 'Lomé · Togo']);
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn('city');
        });
    }
};
