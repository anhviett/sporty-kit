<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\ParseRosterRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Fabric;
use App\Models\Order;
use App\Models\OrderMember;
use App\Models\Template;
use App\Services\PriceCalculator;
use App\Services\RosterChecker;
use App\Services\RosterParser;
use App\Services\RosterWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /** Các bước trên trang theo dõi, theo thứ tự OrderStatus::trackStep(). */
    private const TRACK_STEPS = [
        'Đã nhận đơn và cọc',
        'Duyệt mẫu và danh sách',
        'Xưởng đang in và may',
        'Kiểm hàng',
        'Giao cho đội trưởng',
    ];

    public function __construct(private PriceCalculator $prices) {}

    /**
     * Bước 1: thông tin đội. Mẫu, gói, vải, số lượng lấy từ trang chi tiết mẫu qua query.
     */
    public function create(Request $request): Response
    {
        $template = Template::query()->with('sport')->where('is_active', true)->find($request->integer('mau'));
        $selection = null;

        if ($template) {
            $bundles = $template->sport->bundles();
            $bundle = array_key_exists($request->string('goi')->toString(), $bundles)
                ? $request->string('goi')->toString()
                : array_key_first($bundles);
            $fabric = Fabric::query()->where('is_active', true)->find($request->integer('vai'))
                ?? Fabric::query()->where('is_active', true)->orderBy('sort_order')->first();
            $quantity = max($request->integer('sl', 10), 1);
            $unitPrice = $this->prices->unitPrice($template->sport, (string) $bundle, $quantity, $fabric);
            $estimate = $unitPrice === null ? '[tổng]' : number_format($unitPrice * $quantity, 0, ',', '.').'đ';

            $selection = [
                'id' => $template->id,
                'name' => $template->name,
                'color' => $template->color,
                'detail' => ($bundles[$bundle] ?? '').' · '.$quantity.' bộ · tạm tính '.$estimate,
                'bundle' => $bundle,
                'fabricId' => $fabric?->id,
                'quantity' => $quantity,
            ];
        }

        return Inertia::render('Orders/Create', ['selection' => $selection]);
    }

    /**
     * Tạo khách, đội, đơn nháp và dòng áo chính rồi chuyển sang bước dán danh sách.
     */
    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $template = Template::query()->with('sport')->findOrFail($request->integer('template_id'));

        $order = DB::transaction(function () use ($request, $template): Order {
            $logoPath = $request->file('logo')?->store('logos', 'public');

            $customer = Customer::create([
                'name' => $request->string('captain')->toString(),
                'phone' => $request->string('phone')->toString(),
                'zalo' => $request->string('phone')->toString(),
            ]);

            $team = $customer->teams()->create([
                'name' => $request->string('team')->toString(),
                'logo_path' => $logoPath,
            ]);

            $order = Order::create([
                'sport_id' => $template->sport_id,
                'team_id' => $team->id,
                'status' => OrderStatus::Draft,
                'captain_name' => $customer->name,
                'phone' => $customer->phone,
                'logo_path' => $logoPath,
                'due_date' => $request->date('due_date'),
                'qty' => $request->integer('quantity'),
            ]);

            $order->items()->create([
                'kind' => 'main',
                'label' => 'Áo thi đấu',
                'template_id' => $template->id,
                'fabric_id' => $request->integer('fabric_id') ?: null,
                'bundle' => $request->string('bundle')->toString(),
                'qty' => $request->integer('quantity'),
            ]);

            return $order;
        });

        return to_route('orders.roster', $order->manage_token);
    }

    /**
     * Bước 2: dán danh sách hoặc tải ảnh chụp.
     */
    public function roster(Order $order): Response|RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        return Inertia::render('Orders/Roster', [
            'token' => $order->manage_token,
            'fillToken' => $order->fill_token,
            'raw' => $order->imports()->where('source', 'paste')->latest('id')->value('raw_text'),
            'selfFilled' => $order->members()->whereNotNull('filled_at')->count(),
        ]);
    }

    /**
     * Lưu bản gốc, tách danh sách và ghi đè danh sách cũ (khi chưa chốt).
     */
    public function parseRoster(ParseRosterRequest $request, Order $order, RosterParser $parser, RosterWriter $writer): RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        if ($request->hasFile('sheet')) {
            $file = $request->file('sheet');
            $rows = $parser->parseSpreadsheet($file->getRealPath(), $file->getClientOriginalExtension(), $order->sport);

            if ($rows === []) {
                throw ValidationException::withMessages(['sheet' => 'Không đọc được dòng nào trong file. Kiểm tra lại sheet đầu tiên.']);
            }

            $writer->replace($order, $rows, [
                'source' => 'excel',
                'parser' => 'sheet',
                'file_path' => $file->store('roster-imports') ?: null,
            ]);

            return to_route('orders.review', $order->manage_token);
        }

        if ($request->hasFile('image') && ! $request->filled('raw')) {
            // TODO: đọc ảnh bằng AI rồi tạo order_members như nhánh dán chữ.
            $order->imports()->create([
                'source' => 'image',
                'file_path' => $request->file('image')->store('roster-imports'),
                'status' => 'pending',
            ]);

            return to_route('orders.review', $order->manage_token);
        }

        $raw = $request->string('raw')->toString();

        $writer->replace($order, $parser->parse($raw, $order->sport), [
            'source' => 'paste',
            'parser' => 'regex',
            'raw_text' => $raw,
        ]);

        return to_route('orders.review', $order->manage_token);
    }

    /**
     * Bước 3: soát lại danh sách đã tách.
     */
    public function review(Order $order): Response|RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        $roles = $order->sport->setting('roles') ?? [];

        return Inertia::render('Orders/Review', [
            'token' => $order->manage_token,
            'sizes' => array_values($order->sport->setting('sizes', [])),
            'roles' => $roles === [] ? (object) [] : $roles,
            'rows' => $order->members()->orderBy('id')->get()->map(fn (OrderMember $member): array => [
                'id' => $member->id,
                'num' => $member->number ?? '?',
                'name' => $member->print_name ?? '[chưa có tên]',
                'role' => $member->role && $member->role !== 'outfield' ? '· '.($roles[$member->role] ?? $member->role) : null,
                'size' => $member->size ?? 'Chọn',
                'raw' => $member->raw_text,
                'self' => $member->filled_at !== null,
                'measure' => $member->height_cm || $member->weight_kg
                    ? trim(($member->height_cm ? $member->height_cm.'cm ' : '').($member->weight_kg ? $member->weight_kg.'kg' : ''))
                    : null,
                // Giá trị gốc cho form sửa tại chỗ.
                'values' => [
                    'print_name' => $member->print_name,
                    'number' => $member->number,
                    'size' => $member->size,
                    'role' => $member->role,
                ],
                'level' => match (true) {
                    in_array($member->flag, RosterChecker::BLOCKING_FLAGS, true) => 'warn',
                    $member->flag !== null => 'info',
                    default => 'ok',
                },
                'flag' => $member->flag_note,
            ]),
        ]);
    }

    /**
     * Chốt danh sách: khóa, tính giá theo số người thật và tiền cọc.
     */
    public function confirmRoster(Order $order): RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        $members = $order->members()->get();

        if ($members->isEmpty()) {
            throw ValidationException::withMessages(['rows' => 'Danh sách chưa có ai. Quay lại bước trước để dán danh sách.']);
        }

        if ($members->contains(fn (OrderMember $member): bool => in_array($member->flag, RosterChecker::BLOCKING_FLAGS, true))) {
            throw ValidationException::withMessages(['rows' => 'Danh sách còn dòng cần sửa.']);
        }

        DB::transaction(function () use ($order, $members): void {
            $quantity = $members->count();
            $item = $order->items()->with('fabric')->where('kind', 'main')->firstOrFail();
            $unitPrice = $this->prices->unitPrice($order->sport, $item->bundle, $quantity, $item->fabric);
            $total = $unitPrice === null ? null : $unitPrice * $quantity;

            $item->update(['qty' => $quantity, 'unit_price' => $unitPrice]);

            $order->update([
                'status' => OrderStatus::RosterLocked,
                'roster_locked_at' => now(),
                'qty' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $total,
                'deposit' => $this->prices->deposit($total),
            ]);

            $order->events()->create(['status' => OrderStatus::RosterLocked->value, 'note' => 'Đội trưởng chốt danh sách '.$quantity.' người.']);
        });

        return to_route('orders.manage', $order->manage_token);
    }

    /**
     * Trang riêng của đội trưởng: cọc, link theo dõi, danh sách.
     */
    public function manage(Order $order): Response
    {
        $order->load('team');

        return Inertia::render('Orders/Manage', [
            'token' => $order->track_token,
            'order' => [
                'team' => $order->team->name,
                'code' => $order->display_code,
                'deposit' => $order->deposit,
                'paid' => $order->paidAmount(),
                'deposited' => $order->isDeposited(),
                'bank' => config('shop.bank.name') ?? '[Ngân hàng]',
                'account' => config('shop.bank.account') ?? '[Số tài khoản]',
                'content' => $order->code,
            ],
            'members' => $this->memberRows($order),
        ]);
    }

    /**
     * Trang cả đội xem tiến độ (link /t/{track_token}).
     */
    public function track(Order $order): Response
    {
        $order->load('team');
        $current = $order->status->trackStep();

        return Inertia::render('Orders/Track', [
            'team' => $order->team->name,
            'status' => $order->status->label(),
            'eta' => $order->due_date?->format('d/m/Y') ?? '[ngày dự kiến]',
            'steps' => collect(self::TRACK_STEPS)->map(fn (string $title, int $index): array => [
                'title' => $title,
                'state' => match (true) {
                    $index < $current => 'done',
                    $index === $current => 'now',
                    default => 'next',
                },
            ]),
            'members' => $this->memberRows($order),
        ]);
    }

    /**
     * @return array<int, array{num: string, name: string, size: string}>
     */
    private function memberRows(Order $order): array
    {
        return $order->members()->orderBy('id')->get()->map(fn (OrderMember $member): array => [
            'num' => $member->number ?? '',
            'name' => $member->print_name ?? '',
            'size' => $member->size ?? '',
        ])->all();
    }
}
