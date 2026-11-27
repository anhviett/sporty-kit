<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('amount');                 // VND
            $table->string('transfer_content')->nullable();
            $table->string('status', 12)->default('pending')->index(); // pending | confirmed | mismatch
            $table->string('provider', 10)->default('manual'); // sepay | casso | manual
            $table->string('provider_txn_id')->nullable()->unique(); // chống ghi nhận trùng từ webhook
            $table->timestamp('paid_at')->nullable();
            $table->json('raw_payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
