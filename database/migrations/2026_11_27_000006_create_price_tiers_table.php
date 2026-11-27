<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sport_id')->constrained()->cascadeOnDelete();
            $table->string('bundle', 30);               // khóa bundle trong sports.config
            $table->unsignedSmallInteger('min_qty');    // 10 / 20 / 40 ... tính theo TỔNG số bộ của cả đơn
            $table->unsignedInteger('unit_price')->nullable(); // VND; null = hiện "[giá]"
            $table->timestamps();

            $table->unique(['sport_id', 'bundle', 'min_qty']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_tiers');
    }
};
