<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mỗi dòng là một kiểu áo trong đơn (thi đấu, thủ môn, dự bị...) với màu riêng.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('main'); // main | goalkeeper | reserve | custom
            $table->string('label');                      // "Áo thi đấu", "Áo thủ môn"
            $table->foreignId('template_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('fabric_id')->nullable()->constrained()->nullOnDelete();
            $table->string('bundle', 30);
            $table->string('primary_color', 9)->nullable();   // gợi ý tự động từ logo, đổi được
            $table->string('secondary_color', 9)->nullable();
            $table->unsignedSmallInteger('qty')->default(0);  // đếm từ order_members
            $table->unsignedInteger('unit_price')->nullable(); // chụp lại lúc chốt
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
