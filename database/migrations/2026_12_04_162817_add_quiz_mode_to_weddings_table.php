<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Le jeu des mariés se joue soit le jour J sur grand écran, soit avant le
     * mariage, en bas de l'invitation : les invités répondent sans connaître les
     * bonnes réponses, et seul le couple voit qui le connaît le mieux.
     */
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->string('quiz_mode', 20)->default('jour_j')->after('quiz_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn('quiz_mode');
        });
    }
};
