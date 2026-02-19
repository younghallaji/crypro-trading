<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 64)->unique();
            $table->string('type', 4);
            $table->string('crypto_currency', 10);
            $table->decimal('crypto_amount', 20, 8);
            $table->decimal('rate', 20, 4);
            $table->decimal('naira_amount', 20, 4);
            $table->decimal('fee_percentage', 5, 2);
            $table->decimal('fee_amount', 20, 4);
            $table->decimal('net_amount', 20, 4);
            $table->string('status', 20)->default('completed');
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('crypto_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->string('rate_source', 50)->default('coingecko');
            $table->decimal('usd_rate', 20, 8);
            $table->decimal('usd_ngn_rate', 20, 4);
            $table->timestamps();

            $table->index('user_id');
            $table->index('type');
            $table->index('crypto_currency');
            $table->index('status');
            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'type', 'crypto_currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trades');
    }
};
