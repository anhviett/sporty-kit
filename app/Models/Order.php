<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PrintColor;
use App\Enums\PrintMode;
use App\Notifications\OrderStatusUpdated;
use App\Services\StaffNotifier;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'sport_id', 'team_id', 'status', 'print_mode', 'print_color', 'captain_name', 'phone', 'email', 'logo_path', 'design_path',
        'qty', 'unit_price', 'total', 'deposit',
        'roster_locked_at', 'due_date', 'factory_note',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'print_mode' => PrintMode::class,
        'print_color' => PrintColor::class,
        'roster_locked_at' => 'datetime',
        'due_date' => 'date',
    ];

    protected $attributes = [
        'print_mode' => 'name_number',
        'print_color' => 'white',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->manage_token ??= Str::random(40);
            $order->track_token ??= Str::random(40);
            $order->fill_token ??= Str::random(40);
        });

        // Mã đơn dựa trên id, dùng làm nội dung chuyển khoản. Hiển thị là "#0001".
        static::created(function (Order $order) {
            if (! $order->code) {
                $order->forceFill(['code' => 'DH'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT)])
                    ->saveQuietly();
            }
        });
    }

    /** Tổng tiền khách đã chuyển và shop đã xác nhận (VND). */
    public function paidAmount(): int
    {
        return (int) $this->payments()->where('status', PaymentStatus::Confirmed)->sum('amount');
    }

    /** Đội trưởng còn mở lại được danh sách: đã chốt nhưng shop chưa xác nhận khoản tiền nào. */
    public function canReopenRoster(): bool
    {
        return $this->status === OrderStatus::RosterLocked && $this->paidAmount() === 0;
    }

    /** Đơn đã qua bước cọc (đã cọc hoặc đang sản xuất trở đi). */
    public function isDeposited(): bool
    {
        return ! in_array($this->status, [OrderStatus::Draft, OrderStatus::RosterLocked, OrderStatus::Cancelled], true);
    }

    /**
     * Đơn đã chốt danh sách và tiền đã xác nhận đủ cọc thì chuyển sang "Đã cọc" và ghi mốc cho trang theo dõi.
     * Đơn chưa có giá (deposit null) thì chỉ cần một khoản đã xác nhận.
     */
    public function markDepositedIfPaid(): bool
    {
        if ($this->status !== OrderStatus::RosterLocked) {
            return false;
        }

        $paid = $this->paidAmount();

        if ($paid <= 0 || ($this->deposit !== null && $paid < $this->deposit)) {
            return false;
        }

        DB::transaction(function () use ($paid): void {
            $this->update(['status' => OrderStatus::Deposited]);
            $this->events()->create([
                'status' => OrderStatus::Deposited->value,
                'note' => 'Đã nhận cọc '.number_format($paid, 0, ',', '.').'đ.',
            ]);
        });

        app(StaffNotifier::class)->orderUpdate($this, 'Đơn '.$this->code.' đã đủ cọc', 'Đã nhận '.number_format($paid, 0, ',', '.').'đ. Có thể bắt đầu sản xuất.');
        $this->notifyCaptain('Shop đã nhận '.number_format($paid, 0, ',', '.').'đ.');

        return true;
    }

    /** Gửi email báo trạng thái hiện tại cho đội trưởng (bỏ qua khi đơn không có email). */
    public function notifyCaptain(?string $note = null): void
    {
        if (blank($this->email)) {
            return;
        }

        Notification::route('mail', $this->email)->notify(new OrderStatusUpdated($this, $note));
    }

    /**
     * Dòng áo chính, nơi gắn danh sách người. Đơn nhân viên tạo trong trang quản trị (mẫu chốt ngoài web)
     * chưa có thì tạo một dòng không gắn mẫu web.
     */
    public function ensureMainItem(): OrderItem
    {
        return $this->items()->where('kind', 'main')->first()
            ?? $this->items()->create([
                'kind' => 'main',
                'label' => 'Áo thi đấu',
                'bundle' => (string) (array_key_first($this->sport->bundles()) ?? 'custom'),
                'qty' => (int) $this->qty,
            ]);
    }

    public function getDisplayCodeAttribute(): string
    {
        return '#'.substr((string) $this->code, 2);
    }

    /** @return BelongsTo<Sport, $this> */
    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    /** @return BelongsTo<Team, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('sort_order');
    }

    /** @return HasMany<OrderMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(OrderMember::class);
    }

    /** @return HasMany<RosterImport, $this> */
    public function imports(): HasMany
    {
        return $this->hasMany(RosterImport::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }
}
