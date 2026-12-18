<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un compte couple peut avoir plusieurs événements (le mariage, et une
     * réception envoyée à part) : on retire l'unicité de weddings.user_id.
     * Un index simple est créé d'abord, car la clé étrangère en a besoin.
     */
    public function up(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->index('user_id', 'weddings_user_id_index');
        });

        Schema::table('weddings', function (Blueprint $table) {
            $table->dropUnique('weddings_user_id_unique');
        });
    }

    public function down(): void
    {
        Schema::table('weddings', function (Blueprint $table) {
            $table->unique('user_id', 'weddings_user_id_unique');
        });

        Schema::table('weddings', function (Blueprint $table) {
            $table->dropIndex('weddings_user_id_index');
        });
    }
};
