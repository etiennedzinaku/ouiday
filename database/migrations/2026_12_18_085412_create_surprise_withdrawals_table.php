<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Retraits demandés par les ambassadeurs, payés à la main par l'admin.
        Schema::create('surprise_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ambassador_id')->constrained('surprise_ambassadors')->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->string('network', 10);
            $table->string('phone', 20);
            $table->string('status', 20)->default('requested')->index();
            $table->string('transaction_id', 60)->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surprise_withdrawals');
    }
};
