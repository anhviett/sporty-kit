<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\RolePolicy;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureFilament();
    }

    /**
     * Ô chọn ngày trong trang quản trị dùng lịch của Filament (thay lịch mặc định của trình duyệt),
     * hiện ngày kiểu Việt Nam, tuần bắt đầu từ thứ Hai.
     */
    protected function configureFilament(): void
    {
        DatePicker::configureUsing(fn (DatePicker $picker): DatePicker => $picker
            ->native(false)
            ->displayFormat('d/m/Y')
            ->locale('vi')
            ->weekStartsOnMonday()
            ->closeOnDateSelection());

        DateTimePicker::configureUsing(fn (DateTimePicker $picker): DateTimePicker => $picker
            ->native(false)
            ->displayFormat('d/m/Y H:i')
            ->seconds(false)
            ->locale('vi')
            ->weekStartsOnMonday());
    }

    /**
     * Super admin bỏ qua mọi kiểm tra quyền; Role của spatie nằm ngoài
     * App\Models nên phải đăng ký policy thủ công.
     */
    protected function configureAuthorization(): void
    {
        Gate::policy(Role::class, RolePolicy::class);

        Gate::before(fn (User $user): ?bool => $user->isSuperAdmin() ? true : null);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
