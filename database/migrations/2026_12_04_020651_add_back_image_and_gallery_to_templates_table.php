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
            // Ảnh mặt sau để trống tên và số: trang chi tiết in thử tên, số khách gõ lên ảnh này.
            $table->string('back_image_path')->nullable()->after('image_path');
            // Ảnh thực tế (đội đang mặc, cận vải...), lưu mảng đường dẫn theo thứ tự hiển thị.
            $table->json('gallery_paths')->nullable()->after('back_image_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn(['back_image_path', 'gallery_paths']);
        });
    }
};
