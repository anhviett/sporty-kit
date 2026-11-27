<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            // Màu chính của mẫu, dùng tô hình áo minh họa khi chưa có ảnh (JerseyIcon).
            $table->string('color', 9)->default('#97FB57')->after('image_path');
            // Nhóm màu cho bộ lọc "Màu: Đỏ / Xanh / Vàng" ở trang Mẫu áo.
            $table->string('color_group', 10)->nullable()->after('color');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn(['color', 'color_group']);
        });
    }
};
