<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un mariage = une invitation, rattachée à un compte couple.
     */
    public function up(): void
    {
        Schema::create('weddings', function (Blueprint $table) {
            $table->id();

            // Compte du couple. Nullable : l'admin peut créer le mariage avant le compte.
            // Unique : un compte couple gère un seul mariage.
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();

            $table->string('bride_name', 100);
            $table->string('groom_name', 100);

            // Identifiant lisible (ex : kossi-et-ella), utilisé dans l'admin et les URL publiques.
            $table->string('slug', 120)->unique();

            // Date du grand jour (les heures précises sont portées par les événements).
            $table->date('wedding_date');

            // Valeur de App\Enums\WeddingTheme. Stocké en chaîne pour ajouter
            // des thèmes sans migration.
            $table->string('theme', 30)->default('royal_kente');

            $table->text('welcome_message')->nullable();
            $table->text('love_story')->nullable();

            // Chemins relatifs sur le disque « public ».
            $table->string('cover_photo')->nullable();
            $table->string('music_file')->nullable();

            // Après cette date/heure, le formulaire de réponse est fermé.
            $table->dateTime('rsvp_deadline')->nullable();

            // Un mariage désactivé n'affiche plus les invitations.
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weddings');
    }
};
