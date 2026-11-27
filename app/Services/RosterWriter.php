<?php

namespace App\Services;

use App\Models\Order;
use App\Models\RosterImport;
use Illuminate\Support\Facades\DB;

/**
 * Lưu một lần nhập danh sách (bản gốc + kết quả tách) và thay phần danh sách đội trưởng đã nhập trước đó.
 * Người tự điền qua link chung được giữ lại; trùng số giữa hai nguồn được đánh dấu lại bằng RosterChecker.
 *
 * @phpstan-import-type RosterRow from RosterParser
 */
class RosterWriter
{
    public function __construct(private RosterChecker $checker) {}

    /**
     * @param  list<RosterRow>  $rows
     * @param  array{source: string, parser: string, raw_text?: string|null, file_path?: string|null}  $import
     */
    public function replace(Order $order, array $rows, array $import): RosterImport
    {
        return DB::transaction(function () use ($order, $rows, $import): RosterImport {
            $rosterImport = $order->imports()->create([
                ...$import,
                'status' => 'applied',
                'parsed_json' => $rows,
            ]);

            $itemId = $order->items()->where('kind', 'main')->value('id')
                ?? $order->items()->orderBy('id')->value('id');

            // Người đã tự điền qua link chung được giữ lại, chỉ thay phần đội trưởng nhập.
            $order->members()->whereNull('filled_at')->delete();

            foreach ($rows as $row) {
                $order->members()->create([
                    ...$row,
                    'order_item_id' => $itemId,
                    'roster_import_id' => $rosterImport->id,
                    'size_source' => $row['size'] ? 'parsed' : null,
                ]);
            }

            $this->checker->refresh($order);

            return $rosterImport;
        });
    }
}
