<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:make-admin {email : Email đăng nhập} {--name= : Tên hiển thị khi tạo mới}')]
#[Description('Tạo tài khoản (nếu chưa có) và gán vai trò super_admin để vào /admin')]
class MakeAdminCommand extends Command
{
    public function handle(): int
    {
        $email = (string) $this->argument('email');

        $user = User::firstWhere('email', $email);

        if (! $user) {
            $user = User::create([
                'email' => $email,
                'name' => $this->option('name') ?: text('Tên hiển thị', required: true),
                'password' => password('Mật khẩu', required: true),
            ]);
            $this->components->info("Đã tạo tài khoản {$email}.");
        }

        $user->assignRole(Role::findOrCreate(AdminRole::SuperAdmin->value, 'web'));

        $this->components->info("{$email} đã có vai trò ".AdminRole::SuperAdmin->value.'.');

        return self::SUCCESS;
    }
}
