<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Nouveautés autour des invités et des mariages :
     * - corbeille des invités (suppression réversible) ;
     * - prénoms des accompagnants, langue de l'invité ;
     * - suivi des appareils qui ouvrent un lien (détection des transferts) ;
     * - relances et remerciements WhatsApp ;
     * - participation déclarée à la cagnotte ;
     * - réponse par événement (dot, église, réception...) ;
     * - formule payée, organisateur, notifications, album, langue.
     */
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->softDeletes();
            $table->json('companion_names')->nullable()->after('companions_count');
            // Langue de l'invitation pour cet invité (null = langue du mariage).
            $table->char('locale', 2)->nullable()->after('table_name');

            // Identifiants anonymes (hachés) des appareils qui ont ouvert le lien.
            $table->json('open_devices')->nullable()->after('invitation_opened_at');
            $table->timestamp('shared_alert_at')->nullable()->after('open_devices');

            $table->timestamp('reminder_sent_at')->nullable()->after('invitation_sent_at');
            $table->timestamp('thank_you_sent_at')->nullable()->after('reminder_sent_at');

            $table->timestamp('gift_declared_at')->nullable();
            $table->unsignedInteger('gift_amount')->nullable();
            $table->string('gift_note', 300)->nullable();
        });

        // Réponse à chaque événement (null = pas encore répondu).
        Schema::table('event_guest', function (Blueprint $table) {
            $table->string('rsvp_status', 20)->nullable();
        });

        Schema::table('weddings', function (Blueprint $table) {
            $table->foreignId('organizer_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();

            // Formule achetée (essentiel, premium, prestige) ; null = version d'essai.
            $table->string('plan', 20)->nullable()->after('is_active');
            $table->timestamp('paid_at')->nullable()->after('plan');

            $table->text('whatsapp_reminder_template')->nullable()->after('whatsapp_template');
            $table->text('whatsapp_thanks_template')->nullable()->after('whatsapp_reminder_template');
            $table->text('thank_you_message')->nullable();

            // instant : un e-mail à chaque réponse ; daily : un récapitulatif par jour ; none.
            $table->string('notify_mode', 10)->default('instant');

            $table->char('locale', 2)->default('fr');
            // Mot d'accueil en langue locale (éwé, mina...).
            $table->string('local_greeting', 80)->nullable();

            // Lien de l'album partagé (QR code sur les tables).
            $table->char('album_key', 24)->nullable()->unique();
            $table->boolean('album_enabled')->default(true);
        });

        // Mariages existants : déjà payés (créés à la main par l'admin) et clé d'album.
        foreach (DB::table('weddings')->pluck('id') as $id) {
            DB::table('weddings')->where('id', $id)->update([
                'plan' => 'prestige',
                'paid_at' => now(),
                'album_key' => Str::random(24),
            ]);
        }

        // Réponses existantes : reportées sur chaque événement de l'invité.
        DB::table('event_guest')
            ->join('guests', 'guests.id', '=', 'event_guest.guest_id')
            ->whereIn('guests.rsvp_status', ['confirme', 'decline'])
            ->select('event_guest.event_id', 'event_guest.guest_id', 'guests.rsvp_status')
            ->get()
            ->each(fn ($row) => DB::table('event_guest')
                ->where('event_id', $row->event_id)
                ->where('guest_id', $row->guest_id)
                ->update(['rsvp_status' => $row->rsvp_status]));
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organizer_id');
            $table->dropUnique(['album_key']);
            $table->dropColumn([
                'plan', 'paid_at', 'whatsapp_reminder_template', 'whatsapp_thanks_template',
                'thank_you_message', 'notify_mode', 'locale', 'local_greeting', 'album_key', 'album_enabled',
            ]);
        });

        Schema::table('event_guest', function (Blueprint $table) {
            $table->dropColumn('rsvp_status');
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'companion_names', 'locale', 'open_devices', 'shared_alert_at', 'reminder_sent_at',
                'thank_you_sent_at', 'gift_declared_at', 'gift_amount', 'gift_note',
            ]);
        });
    }
};
