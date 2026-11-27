{{--
    File in cho xưởng (PrintSheetBuilder): trang tổng hợp, bản in tên, bản in số.
    Cỡ chữ tên / số được tính sẵn ở PrintSheetBuilder để chữ cao đúng kích thước thật.
--}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>In {{ $order->code }}</title>
    <style>
        @page { margin: {{ $config['margin_cm'] }}cm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: '{{ $fontFamily }}', sans-serif; font-size: 11pt; color: #121212; }
        .page { page-break-after: always; }
        .page:last-child { page-break-after: auto; }

        .eyebrow { font-size: 9pt; letter-spacing: 1pt; color: #666; text-transform: uppercase; }
        h1 { margin: 2pt 0 10pt; font-size: 24pt; }
        h2 { margin: 16pt 0 6pt; font-size: 14pt; }

        table { width: 100%; border-collapse: collapse; }
        .info td { padding: 3pt 8pt 3pt 0; vertical-align: top; }
        .info td.label { width: 3.5cm; color: #666; }
        .grid th, .grid td { border: 1pt solid #bbb; padding: 4pt 6pt; text-align: left; }
        .grid th { background: #eee; font-size: 10pt; }
        .grid td.center, .grid th.center { text-align: center; }
        .counts td { font-size: 16pt; font-weight: bold; }
        .muted { color: #666; }
        .warn { color: #c00; }

        /* Trang in: khung cố định đúng vùng in, chữ đặt tuyệt đối để không bị dompdf ngắt trang. */
        .sheet { position: relative; height: {{ $usableHeightCm }}cm; overflow: hidden; }
        .caption { position: absolute; left: 0; right: 0; height: {{ $captionCm }}cm; padding-top: 0.2cm; border-top: 0.5pt dashed #999; font-size: 10pt; color: #555; }
        .caption .warn { font-weight: bold; }
        .print-text { position: absolute; left: 0; right: 0; font-weight: bold; line-height: 1; white-space: nowrap; text-align: center; color: #000; }
    </style>
</head>
<body>
    {{-- Trang tổng hợp cho xưởng may --}}
    <div class="page">
        <div class="eyebrow">{{ $shopName }} · Phiếu sản xuất</div>
        <h1>Đơn {{ $order->code }} · {{ $order->team?->name }}</h1>

        <table class="info">
            <tr>
                <td class="label">Môn</td><td>{{ $order->sport->name }}</td>
                <td class="label">Đội trưởng</td><td>{{ $order->captain_name }} · {{ $order->phone }}</td>
            </tr>
            <tr>
                <td class="label">Mẫu</td><td>{{ $item?->template?->name ?? '—' }}</td>
                <td class="label">Chốt danh sách</td><td>{{ $order->roster_locked_at?->format('d/m/Y H:i') ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Gói</td><td>{{ $item ? ($bundles[$item->bundle] ?? $item->bundle ?? '—') : '—' }}</td>
                <td class="label">Cần giao trước</td><td>{{ $order->due_date?->format('d/m/Y') ?? '—' }}</td>
            </tr>
            <tr>
                <td class="label">Vải</td><td>{{ $item?->fabric?->name ?? '—' }}</td>
                <td class="label">Ghi chú xưởng</td><td>{{ $order->factory_note ?: '—' }}</td>
            </tr>
        </table>

        <h2>Số lượng theo size · Tổng {{ $total }} bộ</h2>
        <table class="grid counts">
            <tr>
                @foreach ($sizeCounts as $size => $count)
                    <th class="center">{{ $size }}</th>
                @endforeach
                <th class="center">Tổng</th>
            </tr>
            <tr>
                @foreach ($sizeCounts as $count)
                    <td class="center">{{ $count }}</td>
                @endforeach
                <td class="center">{{ $total }}</td>
            </tr>
        </table>

        <h2>Danh sách in theo size</h2>
        <table class="grid">
            <tr>
                <th class="center" style="width: 1.5cm">STT</th>
                <th>Tên in</th>
                <th class="center" style="width: 2.5cm">Số</th>
                <th class="center" style="width: 3cm">Size</th>
                <th style="width: 4cm">Vị trí</th>
                <th style="width: 4.5cm">Cao / nặng</th>
            </tr>
            @foreach ($groups as $size => $rows)
                <tr>
                    <th colspan="6">{{ $size === 'Chưa có size' ? $size : 'Size '.$size }} · {{ count($rows) }} bộ</th>
                </tr>
                @foreach ($rows as $row)
                    <tr>
                        <td class="center">{{ $row['index'] }}</td>
                        <td>{{ $row['name'] ?? '' }}@if ($row['name'] === null)<span class="muted">(không in tên)</span>@endif</td>
                        <td class="center">{{ $row['number'] ?? '—' }}</td>
                        <td class="center @if ($size === 'Chưa có size') warn @endif">{{ $size }}</td>
                        <td>{{ $row['role'] && $row['role'] !== 'outfield' ? ($roles[$row['role']] ?? $row['role']) : '' }}</td>
                        <td class="muted">{{ $row['height_cm'] || $row['weight_kg'] ? ($row['height_cm'] ?? '?').'cm · '.($row['weight_kg'] ?? '?').'kg' : '' }}</td>
                    </tr>
                @endforeach
            @endforeach
        </table>
    </div>

    {{-- Bản in tên: nhiều tên một trang, theo thứ tự STT ở trang tổng hợp --}}
    @foreach (array_chunk($names, $namesPerPage) as $chunk)
        <div class="page sheet">
            @foreach ($chunk as $slot => $text)
                <div class="caption" style="top: {{ $slot * $nameSlotCm }}cm;">
                    Tên · #{{ $text['index'] }} · {{ $text['size'] === 'Chưa có size' ? $text['size'] : 'Size '.$text['size'] }}{{ $text['number'] !== null ? ' · Số '.$text['number'] : '' }}
                    @if ($text['shrunk'])
                        <span class="warn">· Tên dài, đã thu nhỏ còn cao {{ $text['height_cm'] }}cm</span>
                    @endif
                </div>
                <div class="print-text" style="top: {{ $slot * $nameSlotCm + $nameTopCm }}cm; margin-top: -{{ $text['lift_pt'] }}pt; font-size: {{ $text['font_pt'] }}pt;">{{ $text['text'] }}</div>
            @endforeach
        </div>
    @endforeach

    {{-- Bản in số: mỗi số một trang --}}
    @foreach ($numbers as $text)
        <div class="page sheet">
            <div class="caption" style="top: 0;">
                Số · #{{ $text['index'] }} · {{ $text['size'] === 'Chưa có size' ? $text['size'] : 'Size '.$text['size'] }}{{ $text['name'] !== null ? ' · '.$text['name'] : '' }}
                @if ($text['shrunk'])
                    <span class="warn">· Số rộng quá khổ, đã thu nhỏ còn cao {{ $text['height_cm'] }}cm</span>
                @endif
            </div>
            <div class="print-text" style="top: {{ $numberTopCm }}cm; margin-top: -{{ $text['lift_pt'] }}pt; font-size: {{ $text['font_pt'] }}pt;">{{ $text['text'] }}</div>
        </div>
    @endforeach
</body>
</html>
