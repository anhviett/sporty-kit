<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ảnh mẫu shop đã chốt với khách ngoài web (Zalo, điện thoại) cho đơn không chọn mẫu trên web.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('design_path')->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('design_path');
        });
    }
};
