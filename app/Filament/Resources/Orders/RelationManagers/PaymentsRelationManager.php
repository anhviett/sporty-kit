<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Resources\Payments\Schemas\PaymentForm;
use App\Filament\Resources\Payments\Tables\PaymentsTable;
use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Thanh toán';

    protected static ?string $modelLabel = 'khoản thanh toán';

    /** Quyền thao tác do PaymentPolicy quyết định, nên vẫn cho thao tác ở trang xem đơn. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(PaymentForm::fields());
    }

    public function table(Table $table): Table
    {
        /** @var Order $order */
        $order = $this->getOwnerRecord();

        return PaymentsTable::configure($table, showOrder: false)
            ->recordTitleAttribute('transfer_content')
            ->headerActions([
                CreateAction::make()
                    ->fillForm(fn (): array => [
                        'amount' => $order->deposit,
                        'transfer_content' => $order->code,
                        'status' => 'pending',
                        'provider' => 'manual',
                    ]),
            ]);
    }
}
