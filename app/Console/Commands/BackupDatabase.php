<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Sao lưu database SQLite ra storage/app/backups (chạy mỗi đêm, xem routes/console.php).
 *
 * Dùng VACUUM INTO nên bản sao luôn trọn vẹn kể cả khi đang có người đặt hàng, không cần dừng web.
 * Chỉ giữ các bản trong --keep ngày gần nhất. Nên chép thư mục backups sang nơi khác (Google Drive, máy khác...)
 * để không mất cả hai khi server hỏng.
 */
#[Signature('app:backup-database {--keep=14 : Số ngày giữ bản sao lưu}')]
#[Description('Sao lưu database SQLite và xoá bản cũ')]
class BackupDatabase extends Command
{
    public function handle(): int
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->error('Lệnh này chỉ dành cho SQLite. Với MySQL/PostgreSQL hãy dùng công cụ sao lưu của nhà cung cấp.');

            return self::FAILURE;
        }

        $directory = storage_path('app/backups');
        File::ensureDirectoryExists($directory);

        $path = $directory.'/database-'.now()->format('Y-m-d-His').'.sqlite';
        DB::statement('VACUUM INTO ?', [$path]);

        $this->info('Đã sao lưu: '.$path.' ('.round(File::size($path) / 1024).' KB)');

        $cutoff = now()->subDays((int) $this->option('keep'))->getTimestamp();

        foreach (File::glob($directory.'/database-*.sqlite') as $old) {
            if (File::lastModified($old) < $cutoff) {
                File::delete($old);
                $this->line('Đã xoá bản cũ: '.basename($old));
            }
        }

        return self::SUCCESS;
    }
}
