<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Les invités d'un mariage. Pas de compte : chacun accède à son
     * invitation via un lien unique contenant son jeton.
     */
    public function up(): void
    {
        Schema::create('guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wedding_id')->constrained()->cascadeOnDelete();

            // Nom complet (pour le couple) et nom affiché sur l'enveloppe
            // (ex : « Afi » ou « Famille Mensah »).
            $table->string('full_name', 150);
            $table->string('display_name', 150);

            // Format international normalisé (+22890123456).
            $table->string('phone', 20)->nullable();

            // Jeton secret de 32 caractères du lien /i/{token}. Sur MySQL/MariaDB,
            // collation binaire pour une comparaison sensible à la casse
            // (« aB » ≠ « Ab ») ; SQLite (tests) compare déjà en binaire.
            $token = $table->char('token', 32)->unique();
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $token->charset('ascii')->collation('ascii_bin');
            }

            // Nombre maximum d'accompagnants autorisés (0 = invitation individuelle).
            $table->unsignedTinyInteger('max_companions')->default(0);

            // Valeur de App\Enums\RsvpStatus.
            $table->string('rsvp_status', 20)->default('en_attente');
            $table->unsignedTinyInteger('companions_count')->default(0);
            $table->text('message_to_couple')->nullable();

            $table->timestamp('responded_at')->nullable();
            $table->timestamp('invitation_opened_at')->nullable();

            $table->timestamps();

            // Filtres du tableau de bord par statut.
            $table->index(['wedding_id', 'rsvp_status']);
        });

        // Événements auxquels chaque invité est convié.
        Schema::create('event_guest', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guest_id')->constrained()->cascadeOnDelete();
            $table->primary(['event_id', 'guest_id']);
            $table->index('guest_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_guest');
        Schema::dropIfExists('guests');
    }
};
