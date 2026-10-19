<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Verset ou bénédiction en tête de la carte personnelle (Coran, Bible,
     * proverbe...) et date hégirienne affichée sous la date du mariage.
     */
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->text('blessing_text')->nullable()->after('welcome_message');
            $table->string('blessing_source', 120)->nullable()->after('blessing_text');
            $table->boolean('show_hijri_date')->default(false)->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->dropColumn(['blessing_text', 'blessing_source', 'show_hijri_date']);
        });
    }
};
