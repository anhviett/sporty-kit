<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Resources\Orders\Actions\ImportRosterAction;
use App\Models\Order;
use App\Models\OrderMember;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Danh sách in tên, số, size của đơn. */
class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    protected static ?string $title = 'Danh sách in';

    protected static ?string $modelLabel = 'thành viên';

    public const array FLAGS = [
        'missing_size' => 'Thiếu size',
        'missing_number' => 'Thiếu số',
        'duplicate_number' => 'Trùng số',
        'name_cleaned' => 'Đã làm sạch tên',
        'role_detected' => 'Tự nhận vị trí',
    ];

    private function order(): Order
    {
        /** @var Order */
        return $this->getOwnerRecord();
    }

    /** @return array<string, string> */
    private function sportOptions(string $key): array
    {
        $options = $this->order()->sport?->setting($key);

        if (! is_array($options)) {
            return [];
        }

        // sizes là danh sách, các tuỳ chọn khác là map mã => tên.
        return array_is_list($options) ? array_combine($options, $options) : $options;
    }

    public function form(Schema $schema): Schema
    {
        $roles = $this->sportOptions('roles');
        $genders = $this->sportOptions('gender');
        $bottoms = $this->sportOptions('bottom_types');

        return $schema
            ->columns(3)
            ->components([
                Select::make('order_item_id')
                    ->label('Dòng áo')
                    ->relationship('item', 'label', fn (Builder $query): Builder => $query->where('order_id', $this->order()->getKey()))
                    ->default(fn (): ?int => $this->order()->items()->where('kind', 'main')->value('id'))
                    ->required(),
                TextInput::make('print_name')
                    ->label('Tên in')
                    ->maxLength(60),
                TextInput::make('number')
                    ->label('Số')
                    ->maxLength(3),
                Select::make('size')
                    ->label('Size')
                    ->options($this->sportOptions('sizes')),
                TextInput::make('height_cm')
                    ->label('Cao (cm)')
                    ->numeric()
                    ->minValue(50)
                    ->maxValue(250),
                TextInput::make('weight_kg')
                    ->label('Nặng (kg)')
                    ->numeric()
                    ->minValue(10)
                    ->maxValue(250),
                Select::make('role')
                    ->label('Vị trí')
                    ->options($roles)
                    ->visible($roles !== []),
                Select::make('gender')
                    ->label('Giới tính')
                    ->options($genders)
                    ->visible($genders !== []),
                Select::make('bottom_type')
                    ->label('Kiểu quần')
                    ->options($bottoms)
                    ->visible($bottoms !== []),
                Section::make('Cảnh báo khi nhập')
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsed()
                    ->schema([
                        Select::make('flag')
                            ->label('Cờ')
                            ->options(self::FLAGS)
                            ->placeholder('Không có'),
                        TextInput::make('flag_note')
                            ->label('Ghi chú cờ')
                            ->maxLength(255),
                        TextInput::make('raw_text')
                            ->label('Dòng gốc')
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        $roles = $this->sportOptions('roles');

        return $table
            ->recordTitleAttribute('print_name')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('item'))
            ->defaultSort('number')
            ->paginated([25, 50, 100, 'all'])
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('number')
                    ->label('Số')
                    ->sortable()
                    ->weight(FontWeight::Bold)
                    ->placeholder('—'),
                TextColumn::make('print_name')
                    // Đơn chỉ in số: tên chỉ để biết áo của ai, xưởng không in.
                    ->label($this->order()->print_mode->requiresName() ? 'Tên in' : 'Tên (không in)')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('size')
                    ->label('Size')
                    ->badge()
                    ->color(fn (?string $state): string => blank($state) ? 'danger' : 'gray')
                    ->placeholder('Thiếu'),
                TextColumn::make('role')
                    ->label('Vị trí')
                    ->formatStateUsing(fn (?string $state): ?string => $roles[$state] ?? $state)
                    ->visible($roles !== []),
                TextColumn::make('item.label')
                    ->label('Dòng áo')
                    ->toggleable(),
                TextColumn::make('height_cm')
                    ->label('Cao/Nặng')
                    ->formatStateUsing(fn (OrderMember $record): string => ($record->height_cm ?? '?').'cm · '.($record->weight_kg ?? '?').'kg')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('flag')
                    ->label('Cờ')
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn (?string $state): ?string => self::FLAGS[$state] ?? $state)
                    ->tooltip(fn (OrderMember $record): ?string => $record->flag_note),
                TextColumn::make('raw_text')
                    ->label('Dòng gốc')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('filled_at')
                    ->label('Tự điền lúc')
                    ->dateTime('d/m H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('missing_size')
                    ->label('Thiếu size')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where(fn (Builder $q): Builder => $q->whereNull('size')->orWhere('size', ''))),
                SelectFilter::make('flag')
                    ->label('Cờ')
                    ->options(self::FLAGS),
            ])
            ->headerActions([
                ImportRosterAction::make(),
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
