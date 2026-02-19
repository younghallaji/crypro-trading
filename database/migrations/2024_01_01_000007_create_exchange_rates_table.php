<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->string('crypto_currency', 10);
            $table->decimal('usd_price', 20, 8);
            $table->decimal('ngn_price', 20, 4);
            $table->decimal('usd_ngn_rate', 20, 4);
            $table->string('source', 50)->default('coingecko');
            $table->timestamp('fetched_at');
            $table->timestamps();

            $table->index(['crypto_currency', 'fetched_at']);
            $table->index('fetched_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
