<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trade_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 20, 4);
            $table->string('currency', 10)->default('NGN');
            $table->string('description', 500)->nullable();
            $table->string('reference', 64)->unique();
            $table->timestamps();

            $table->index('trade_id');
            $table->index('type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_ledger_entries');
    }
};
