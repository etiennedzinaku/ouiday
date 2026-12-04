<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Retransmission annoncée avant d'avoir le lien : les invités voient
     * déjà le bouton « Suivre en direct », qui les fait patienter jusqu'au jour J.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->boolean('stream_planned')->default(false)->after('stream_url');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('stream_planned');
        });
    }
};
