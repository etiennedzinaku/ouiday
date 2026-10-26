<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Bénédictions vocales et jeu des mariés : deux options que le couple
     * active s'il le souhaite. Le jeu se pilote depuis un écran projeté
     * (lien secret /jeu/{clé}) : question en cours et étape de la partie.
     */
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->boolean('voice_blessings_enabled')->default(false)->after('album_enabled');
            $table->boolean('quiz_enabled')->default(false)->after('voice_blessings_enabled');
            $table->char('quiz_key', 24)->nullable()->unique()->after('album_key');
            $table->foreignId('quiz_question_id')->nullable()->after('quiz_enabled')->constrained()->nullOnDelete();
            $table->string('quiz_phase', 12)->default('accueil')->after('quiz_question_id');
            $table->timestamp('quiz_phase_at')->nullable()->after('quiz_phase');
        });

        foreach (DB::table('weddings')->pluck('id') as $id) {
            DB::table('weddings')->where('id', $id)->update(['quiz_key' => Str::random(24)]);
        }
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('quiz_question_id');
            $table->dropUnique(['quiz_key']);
            $table->dropColumn(['voice_blessings_enabled', 'quiz_enabled', 'quiz_key', 'quiz_phase', 'quiz_phase_at']);
        });
    }
};
