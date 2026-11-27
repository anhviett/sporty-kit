<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('roster_import_id')->nullable()->constrained()->nullOnDelete();

            $table->string('print_name', 60)->nullable();
            $table->string('number', 3)->nullable();   // chuỗi để giữ "00", "07"

            $table->string('size', 8)->nullable();     // null = thiếu
            $table->string('size_source', 12)->nullable(); // parsed | suggested | self | captain
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->unsignedSmallInteger('weight_kg')->nullable();

            // Dùng theo sports.config
            $table->string('role', 20)->nullable();        // outfield | goalkeeper
            $table->string('gender', 10)->nullable();
            $table->string('bottom_type', 10)->nullable(); // shorts | skirt

            $table->string('raw_text')->nullable();        // dòng gốc
            $table->decimal('confidence', 4, 3)->nullable();
            $table->string('flag', 30)->nullable()->index(); // missing_size | duplicate_number | name_cleaned | role_detected
            $table->string('flag_note')->nullable();

            // Link riêng cho MỘT người, chỉ để điền trường còn thiếu
            $table->string('fill_token', 40)->nullable()->unique();
            $table->timestamp('filled_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_members');
    }
};
