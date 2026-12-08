<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Màu chữ in tên, số do khách chọn cho cả đơn (xem App\Enums\PrintColor).
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('print_color', 10)->default('white')->after('print_mode');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('print_color');
        });
    }
};
