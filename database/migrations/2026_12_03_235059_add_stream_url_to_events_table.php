<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Retransmission en ligne d'un moment du programme (Zoom, YouTube...) :
     * les invités qui ne peuvent pas venir suivent depuis leur invitation.
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('stream_url', 500)->nullable()->after('google_maps_url');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('stream_url');
        });
    }
};
