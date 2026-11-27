<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Mỗi lần dán chữ / tải ảnh là một dòng. Ảnh gốc và kết quả tách thô luôn được giữ.
        Schema::create('roster_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('source', 20);              // paste | image | self_fill
            $table->longText('raw_text')->nullable();
            $table->string('file_path')->nullable();   // ảnh chụp màn hình gốc
            $table->string('parser', 10)->nullable();  // regex | ai
            $table->string('model', 60)->nullable();
            $table->unsignedInteger('tokens_used')->nullable();
            $table->string('status', 10)->default('pending')->index(); // pending|parsed|failed|applied
            $table->json('parsed_json')->nullable();
            $table->decimal('avg_confidence', 4, 3)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roster_imports');
    }
};
