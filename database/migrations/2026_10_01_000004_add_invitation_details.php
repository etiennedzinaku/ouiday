<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sections facultatives de l'invitation : chacune n'apparaît que si
     * elle est renseignée.
     */
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            // « Les familles AMOUZOU et LAWSON ont l'honneur de vous convier… »
            $table->string('groom_family', 100)->nullable()->after('groom_name');
            $table->string('bride_family', 100)->nullable()->after('bride_name');

            // Contributions : [{"operator": "Flooz", "number": "+228...", "name": "..."}]
            $table->json('mobile_money')->nullable();
            $table->text('gift_message')->nullable();

            // Infos pratiques (parking, enfants...) et contact du protocole.
            $table->text('practical_info')->nullable();
            $table->string('protocol_name', 100)->nullable();
            $table->string('protocol_phone', 20)->nullable();

            // Galerie : chemins de photos sur le disque public.
            $table->json('gallery')->nullable();

            // Livre d'or : afficher les mots publics des invités confirmés.
            $table->boolean('guestbook_enabled')->default(false);
        });

        Schema::table('guests', function (Blueprint $table) {
            // Table attribuée (ex : « Table 5 · Baobab »).
            $table->string('table_name', 60)->nullable()->after('max_companions');
            // L'invité accepte que son mot apparaisse dans le livre d'or.
            $table->boolean('message_is_public')->default(false)->after('message_to_couple');
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn(['table_name', 'message_is_public']);
        });

        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn([
                'groom_family', 'bride_family',
                'mobile_money', 'gift_message', 'practical_info', 'protocol_name', 'protocol_phone',
                'gallery', 'guestbook_enabled',
            ]);
        });
    }
};
