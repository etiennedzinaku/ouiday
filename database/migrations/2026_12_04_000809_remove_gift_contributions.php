<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fin de la cagnotte Mobile Money : l'invitation n'affiche plus de numéros
     * pour les cadeaux (les cadeaux se donnent, ils ne se demandent pas).
     */
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn(['mobile_money', 'gift_message']);
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->dropColumn(['gift_declared_at', 'gift_amount', 'gift_note']);
        });

        DB::table('notifications')->where('type', 'App\\Notifications\\GiftDeclared')->delete();
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->json('mobile_money')->nullable();
            $table->text('gift_message')->nullable();
        });

        Schema::table('guests', function (Blueprint $table) {
            $table->timestamp('gift_declared_at')->nullable();
            $table->unsignedInteger('gift_amount')->nullable();
            $table->string('gift_note', 300)->nullable();
        });
    }
};
