<?php

namespace App\Providers;

use App\Http\Controllers\OrderLookupController;
use App\Models\Order;
use App\Models\User;
use App\Policies\RolePolicy;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->configureRateLimiting();
    }

    /**
     * Giới hạn số lần gửi ở các form công khai (không cần đăng nhập) để chặn bot tạo đơn rác
     * và giữ chi phí đọc ảnh bằng Gemini trong tầm kiểm soát.
     * Vượt giới hạn thì quay lại trang cũ kèm lỗi tiếng Việt ở ô chính của form, thay vì trang 429.
     */
    protected function configureRateLimiting(): void
    {
        $tooMany = fn (string $field, string $message): \Closure => fn (Request $request): RedirectResponse => back()->withErrors([$field => $message]);

        RateLimiter::for('orders.store', fn (Request $request): array => [
            Limit::perMinute(5)->by($request->ip())
                ->response($tooMany('team', 'Bạn gửi quá nhanh. Đợi 1 phút rồi thử lại.')),
            Limit::perDay(30)->by($request->ip())
                ->response($tooMany('team', 'Hôm nay đã tạo quá nhiều đơn từ mạng này. Nhắn shop qua Zalo nếu cần đặt thêm.')),
        ]);

        // Chống dò mã đơn/số điện thoại: mỗi mạng 10 lần/giờ, mỗi mã đơn (hoặc số điện thoại khi bỏ trống mã) 5 lần/giờ.
        RateLimiter::for('orders.lookup', fn (Request $request): array => [
            Limit::perHour(10)->by($request->ip())
                ->response($tooMany('code', 'Bạn đã thử quá nhiều lần. Đợi 1 giờ, hoặc nhắn shop qua Zalo để lấy lại link.')),
            Limit::perHour(5)->by(self::lookupKey($request))
                ->response($tooMany(filled($request->input('code')) ? 'code' : 'phone', 'Đơn này đã bị thử quá nhiều lần. Đợi 1 giờ, hoặc nhắn shop qua Zalo để lấy lại link.')),
        ]);

        RateLimiter::for('roster.parse', function (Request $request) use ($tooMany): array {
            if (! $request->hasFile('media')) {
                return [Limit::perMinute(20)->by($request->ip())
                    ->response($tooMany('raw', 'Bạn gửi quá nhanh. Đợi 1 phút rồi thử lại.'))];
            }

            // Mỗi lần đọc ảnh/video đều tốn phí AI.
            return [
                Limit::perHour(10)->by('order:'.self::orderToken($request))
                    ->response($tooMany('raw', 'Đơn này đã đọc ảnh/video nhiều lần trong 1 giờ. Thử lại sau, hoặc dán danh sách dạng chữ.')),
                Limit::perDay(30)->by($request->ip())
                    ->response($tooMany('raw', 'Hôm nay đã đọc ảnh/video quá nhiều lần từ mạng này. Thử lại ngày mai, hoặc dán danh sách dạng chữ.')),
            ];
        });

        RateLimiter::for('roster.edit', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip())
            ->response($tooMany('rows', 'Bạn thao tác quá nhanh. Đợi 1 phút rồi thử lại.')));

        RateLimiter::for('roster.fill', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip())
            ->response($tooMany('print_name', 'Gửi quá nhiều lần. Đợi 1 phút rồi thử lại.')));
    }

    /**
     * Middleware giới hạn chạy trước bước tìm đơn theo token, nên tham số route lúc này thường vẫn là chuỗi.
     */
    private static function orderToken(Request $request): string
    {
        $order = $request->route('order');

        return $order instanceof Order ? $order->manage_token : (string) $order;
    }

    /**
     * Trang Tìm lại đơn: giới hạn theo mã đơn, hoặc theo số điện thoại khi chỉ nhập số điện thoại.
     */
    private static function lookupKey(Request $request): string
    {
        $code = (string) preg_replace('/\D/', '', (string) $request->input('code'));

        return $code !== ''
            ? 'lookup:code:'.ltrim($code, '0')
            : 'lookup:phone:'.OrderLookupController::normalizePhone((string) $request->input('phone'));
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
