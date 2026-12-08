<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bỏ mã hex màu chính; nhóm màu tiếng Việt (do, xanh, vang) đổi thành mảng tên màu CSS để một mẫu thuộc được nhiều nhóm.
     * Mã hex chỉ còn dùng để tách nhóm "xanh" thành xanh lá hay xanh dương.
     */
    public function up(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            // Nhóm màu cho bộ lọc, mảng tên màu CSS: ["red", "black"].
            $table->json('color_groups')->nullable()->after('image_path');
        });

        DB::table('templates')->orderBy('id')->each(function (object $template): void {
            [, $green, $blue] = $this->rgb((string) $template->color);

            $group = match ($template->color_group) {
                'do' => 'red',
                'vang' => 'yellow',
                'xanh' => $green >= $blue ? 'green' : 'blue',
                default => null,
            };

            DB::table('templates')->where('id', $template->id)->update([
                'color_groups' => $group === null ? null : json_encode([$group]),
            ]);
        });

        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn(['color', 'color_group']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('templates', function (Blueprint $table) {
            $table->string('color', 9)->default('#97FB57')->after('image_path');
            $table->string('color_group', 10)->nullable()->after('color');
        });

        DB::table('templates')->orderBy('id')->each(function (object $template): void {
            $group = json_decode((string) $template->color_groups, true)[0] ?? null;

            DB::table('templates')->where('id', $template->id)->update([
                'color_group' => match ($group) {
                    'red' => 'do',
                    'yellow' => 'vang',
                    'green', 'blue' => 'xanh',
                    default => null,
                },
            ]);
        });

        Schema::table('templates', function (Blueprint $table) {
            $table->dropColumn('color_groups');
        });
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return [0, 0, 0];
        }

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }
};
