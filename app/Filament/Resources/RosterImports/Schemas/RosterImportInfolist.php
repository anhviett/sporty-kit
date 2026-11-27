<?php

namespace App\Filament\Resources\RosterImports\Schemas;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\RosterImports\Tables\RosterImportsTable;
use App\Models\RosterImport;
use Filament\Infolists\Components\CodeEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class RosterImportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Lượt nhập')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('order.code')
                            ->label('Đơn')
                            ->url(fn (RosterImport $record): string => OrderResource::getUrl('view', ['record' => $record->order_id])),
                        TextEntry::make('source')
                            ->label('Nguồn')
                            ->formatStateUsing(fn (string $state): string => RosterImportsTable::SOURCES[$state] ?? $state),
                        TextEntry::make('status')
                            ->label('Trạng thái')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => RosterImportsTable::STATUSES[$state] ?? $state)
                            ->color(fn (string $state): string => RosterImportsTable::STATUS_COLORS[$state] ?? 'gray'),
                        TextEntry::make('created_at')
                            ->label('Thời điểm')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('parser')
                            ->label('Cách tách')
                            ->formatStateUsing(fn (?string $state): string => $state === 'ai' ? 'AI' : 'Quy tắc')
                            ->placeholder('—'),
                        TextEntry::make('model')
                            ->label('Model AI')
                            ->placeholder('—'),
                        TextEntry::make('tokens_used')
                            ->label('Token')
                            ->numeric()
                            ->placeholder('—'),
                        TextEntry::make('avg_confidence')
                            ->label('Độ tin cậy TB')
                            ->formatStateUsing(fn (?float $state): string => $state === null ? '—' : round($state * 100).'%'),
                    ]),
                Section::make('Nội dung gốc')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('raw_text')
                            ->hiddenLabel()
                            ->fontFamily(FontFamily::Mono)
                            ->formatStateUsing(fn (string $state): string => nl2br(e($state)))
                            ->html()
                            ->placeholder('Không có văn bản'),
                        // File gốc nằm trên disk "local" (riêng tư), xem qua link tạm có chữ ký.
                        ImageEntry::make('file_path')
                            ->hiddenLabel()
                            ->disk('local')
                            ->visibility('private')
                            ->imageHeight('auto')
                            ->visible(fn (RosterImport $record): bool => filled($record->file_path) && $record->source !== 'excel'),
                        TextEntry::make('file_path')
                            ->label('File Excel gốc')
                            ->formatStateUsing(fn (string $state): string => basename($state))
                            ->url(fn (RosterImport $record): string => Storage::disk('local')->temporaryUrl((string) $record->file_path, now()->addMinutes(30)))
                            ->openUrlInNewTab()
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->visible(fn (RosterImport $record): bool => filled($record->file_path) && $record->source === 'excel'),
                    ]),
                Section::make('Kết quả tách')
                    ->collapsed()
                    ->columnSpanFull()
                    ->visible(fn (RosterImport $record): bool => filled($record->parsed_json))
                    ->schema([
                        CodeEntry::make('parsed_json')
                            ->hiddenLabel(),
                    ]),
            ]);
    }
}
