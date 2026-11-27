<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->nullable()->unique(); // DH0001, cũng là nội dung chuyển khoản
            $table->foreignId('sport_id')->constrained()->restrictOnDelete();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();

            $table->string('status', 20)->default('draft')->index();

            // Chụp lại thông tin người đặt tại thời điểm đặt (có thể khác customer).
            $table->string('captain_name');
            $table->string('phone', 20)->nullable();
            $table->string('logo_path')->nullable();

            // Link không cần đăng nhập
            $table->string('manage_token', 40)->unique();
            $table->string('track_token', 40)->unique();
            $table->string('fill_token', 40)->unique(); // link điền danh sách chung

            // Tính từ order_items khi chốt rồi chụp lại (VND, số nguyên)
            $table->unsignedSmallInteger('qty')->default(0);
            $table->unsignedInteger('unit_price')->nullable();
            $table->unsignedInteger('total')->nullable();
            $table->unsignedInteger('deposit')->nullable();

            $table->timestamp('roster_locked_at')->nullable();
            $table->date('due_date')->nullable();
            $table->text('factory_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
