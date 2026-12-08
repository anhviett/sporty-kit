<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * Đổi trạng thái đơn và ghi một mốc vào order_events.
 * Mốc công khai hiện trên trang theo dõi của khách (/t/{track_token}).
 */
class ChangeOrderStatusAction
{
    public static function make(): Action
    {
        return Action::make('changeStatus')
            ->label('Đổi trạng thái')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('primary')
            ->authorize('changeStatus')
            ->modalHeading(fn (Order $record): string => 'Cập nhật đơn '.$record->code)
            ->fillForm(fn (Order $record): array => ['status' => $record->status, 'is_public' => true, 'notify_captain' => true])
            ->schema([
                Select::make('status')
                    ->label('Trạng thái mới')
                    ->options(OrderStatus::class)
                    ->required(),
                Textarea::make('note')
                    ->label('Ghi chú')
                    ->placeholder('Vd: Đã in xong 20 áo, đang may.')
                    ->rows(3),
                FileUpload::make('photo_path')
                    ->label('Ảnh tiến độ')
                    ->image()
                    ->disk('public')
                    ->directory('order-events')
                    ->maxSize(8192),
                Toggle::make('is_public')
                    ->label('Hiện cho khách trên trang theo dõi')
                    ->live(),
                Toggle::make('notify_captain')
                    ->label(fn (Order $record): string => 'Gửi email cho đội trưởng ('.$record->email.')')
                    ->helperText('Email kèm ghi chú ở trên và link xem tiến độ.')
                    ->visible(fn (Order $record, Get $get): bool => filled($record->email) && (bool) $get('is_public')),
            ])
            ->action(function (Order $record, array $data): void {
                $status = $data['status'] instanceof OrderStatus ? $data['status'] : OrderStatus::from($data['status']);

                DB::transaction(function () use ($record, $data, $status): void {
                    $record->status = $status;

                    if ($status === OrderStatus::RosterLocked && ! $record->roster_locked_at) {
                        $record->roster_locked_at = now();
                    }

                    $record->save();

                    $record->events()->create([
                        'status' => $status->value,
                        'note' => $data['note'] ?? null,
                        'photo_path' => $data['photo_path'] ?? null,
                        'is_public' => (bool) ($data['is_public'] ?? true),
                    ]);
                });

                $emailed = filled($record->email) && ($data['is_public'] ?? true) && ($data['notify_captain'] ?? false);

                if ($emailed) {
                    $record->notifyCaptain($data['note'] ?? null);
                }

                Notification::make()
                    ->title('Đã chuyển sang "'.$status->label().'"')
                    ->body($emailed ? 'Đã gửi email cho đội trưởng.' : null)
                    ->success()
                    ->send();
            });
    }
}
