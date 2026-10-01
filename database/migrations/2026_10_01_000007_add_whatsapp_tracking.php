<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Envoi des invitations sur WhatsApp :
     * - date du dernier envoi par invité (le couple voit qui reste à inviter) ;
     * - modèle de message personnalisable par le couple.
     */
    public function up(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->timestamp('invitation_sent_at')->nullable()->after('responded_at');
        });

        Schema::table('weddings', function (Blueprint $table) {
            $table->text('whatsapp_template')->nullable()->after('welcome_message');
        });
    }

    public function down(): void
    {
        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn('invitation_sent_at');
        });

        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn('whatsapp_template');
        });
    }
};
