<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kiểu in: tên + số, hoặc chỉ số (xem App\Enums\PrintMode).
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('print_mode', 20)->default('name_number')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('print_mode');
        });
    }
};
