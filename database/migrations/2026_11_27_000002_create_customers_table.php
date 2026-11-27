<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Chỉ là thông tin liên hệ: KHÔNG unique, không dùng để nhận diện hay xác thực.
            $table->string('phone', 20)->nullable()->index();
            $table->string('zalo', 50)->nullable();
            // Nhận diện khách quay lại bằng token (lưu trong trình duyệt / link quản lý).
            $table->string('access_token', 40)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
