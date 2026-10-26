<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Réponses des invités au jeu : une seule par question, avec les points
     * gagnés (plus on répond vite et juste, plus on en gagne).
     */
    public function up(): void
    {
        Schema::create('quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('choice');
            $table->boolean('is_correct');
            $table->unsignedSmallInteger('points')->default(0);
            $table->timestamps();

            $table->unique(['quiz_question_id', 'guest_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_answers');
    }
};
