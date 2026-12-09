<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PrintColor;
use App\Enums\PrintMode;
use App\Http\Requests\ParseRosterRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Fabric;
use App\Models\Order;
use App\Models\OrderMember;
use App\Models\Template;
use App\Services\GeminiRosterReader;
use App\Services\NotARosterException;
use App\Services\PriceCalculator;
use App\Services\RosterChecker;
use App\Services\RosterParser;
use App\Services\RosterWriter;
use App\Services\StaffNotifier;
use App\Services\VietQr;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use UnexpectedValueException;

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
                'color' => $template->displayColor(),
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
                'email' => $request->string('email')->trim()->toString() ?: null,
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
            'design' => $order->design_path ? Storage::disk('public')->url($order->design_path) : null,
            // Đơn đặt trên web (dòng áo chính gắn mẫu web) mới quay lại được bước chọn mẫu; đơn nhân viên tạo hộ thì không.
            'printMode' => $order->print_mode->value,
            'printColor' => $order->print_color->value,
            'canGoBack' => $order->items()->where('kind', 'main')->whereNotNull('template_id')->exists(),
            'fillToken' => $order->fill_token,
            'raw' => $order->imports()->where('source', 'paste')->latest('id')->value('raw_text'),
            'selfFilled' => $order->members()->whereNotNull('filled_at')->count(),
        ]);
    }

    /**
     * Lưu bản gốc, tách danh sách và ghi đè danh sách cũ (khi chưa chốt).
     */
    public function parseRoster(ParseRosterRequest $request, Order $order, RosterParser $parser, RosterWriter $writer, GeminiRosterReader $reader): RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        if ($request->filled('print_mode')) {
            $order->update(['print_mode' => $request->enum('print_mode', PrintMode::class)]);
        }

        if ($request->filled('print_color')) {
            $order->update(['print_color' => $request->enum('print_color', PrintColor::class)]);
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

        if ($request->hasFile('media')) {
            return $this->readRosterMedia($order, $request->file('media'), $parser, $writer, $reader);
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
     * Đọc ảnh chụp màn hình hoặc video quay màn hình bằng Gemini rồi ghi danh sách như khi dán.
     *
     * @param  list<UploadedFile>  $files
     */
    private function readRosterMedia(Order $order, array $files, RosterParser $parser, RosterWriter $writer, GeminiRosterReader $reader): RedirectResponse
    {
        if (! $reader->isConfigured()) {
            throw ValidationException::withMessages(['media' => 'Chưa bật đọc ảnh/video. Dán chữ hoặc chọn file Excel giúp shop nhé.']);
        }

        try {
            $rows = $parser->parseRows($reader->read($files, $order->sport), $order->sport);
        } catch (NotARosterException $exception) {
            throw ValidationException::withMessages([
                'media' => 'Ảnh/video này không giống danh sách đội'.($exception->reason !== '' ? ' ('.Str::lcfirst(rtrim($exception->reason, '.')).')' : '').'. Chọn ảnh chụp danh sách biệt danh, tin nhắn hoặc bảng có tên, số áo, size.',
            ]);
        } catch (ConnectionException|RequestException|UnexpectedValueException $exception) {
            report($exception);

            throw ValidationException::withMessages(['media' => 'Chưa đọc được ảnh/video (mạng yếu hoặc dịch vụ đang bận). Thử lại sau ít phút, hoặc dán chữ.']);
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['media' => 'Không thấy ai trong ảnh/video. Quay rõ phần danh sách hơn, hoặc dán chữ.']);
        }

        // Chữ đọc được mà không dòng nào có số áo hay size: gần như chắc là ảnh khác, không phải danh sách đội.
        if (collect($rows)->every(fn (array $row): bool => $row['number'] === null && $row['size'] === null)) {
            throw ValidationException::withMessages(['media' => 'Đọc được chữ nhưng không thấy số áo hay size nào. Kiểm tra lại đúng ảnh danh sách đội chưa, hoặc dán chữ.']);
        }

        $hasVideo = collect($files)->contains(fn (UploadedFile $file): bool => str_starts_with((string) $file->getMimeType(), 'video/'));

        $writer->replace($order, $rows, [
            'source' => $hasVideo ? 'video' : 'image',
            'parser' => 'gemini',
            // Nguyên văn Gemini đọc được, để đối chiếu khi cần.
            'raw_text' => implode("\n", array_column($rows, 'raw_text')),
        ]);

        return to_route('orders.review', $order->manage_token);
    }

    /**
     * Đổi kiểu in (tên + số hay chỉ số) ở bước soát lại, rồi tính lại dòng thiếu tên.
     */
    public function updatePrintMode(Request $request, Order $order, RosterChecker $checker): RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        $request->validate(['print_mode' => ['required', Rule::enum(PrintMode::class)]]);

        $order->update(['print_mode' => $request->enum('print_mode', PrintMode::class)]);
        $checker->refresh($order);

        return back();
    }

    /**
     * Đổi màu chữ in ở bước soát lại.
     */
    public function updatePrintColor(Request $request, Order $order): RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        $request->validate(['print_color' => ['required', Rule::enum(PrintColor::class)]]);

        $order->update(['print_color' => $request->enum('print_color', PrintColor::class)]);

        return back();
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
            'team' => $order->team->name,
            'code' => $order->display_code,
            'printMode' => $order->print_mode->value,
            'printColor' => $order->print_color->value,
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
    public function confirmRoster(Order $order, StaffNotifier $notifier): RedirectResponse
    {
        if ($order->roster_locked_at) {
            return to_route('orders.manage', $order->manage_token);
        }

        $members = $order->members()->get();

        if ($members->isEmpty()) {
            throw ValidationException::withMessages(['rows' => 'Danh sách chưa có ai. Quay lại bước trước để dán danh sách.']);
        }

        // Còn dòng thiếu thông tin vẫn cho chốt (đội trưởng đã được hỏi lại); shop liên hệ bổ sung trước khi in.
        $needsFixing = $members->filter(fn (OrderMember $member): bool => in_array($member->flag, RosterChecker::BLOCKING_FLAGS, true))->count();

        DB::transaction(function () use ($order, $members, $needsFixing): void {
            $quantity = $members->count();
            $item = $order->ensureMainItem()->load('fabric');
            // Đơn giá nhân viên đã nhập trước (giá thoả thuận ngoài web) được giữ nguyên; không có thì tính theo bảng giá.
            $agreedPrice = $order->unit_price;
            $unitPrice = $agreedPrice ?? $this->prices->unitPrice($order->sport, $item->bundle, $quantity, $item->fabric);
            $total = $unitPrice === null ? null : $unitPrice * $quantity;

            $item->update(['qty' => $quantity, 'unit_price' => $unitPrice]);

            $order->update([
                'status' => OrderStatus::RosterLocked,
                'roster_locked_at' => now(),
                'qty' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $total,
                'deposit' => $agreedPrice !== null && $order->deposit !== null ? $order->deposit : $this->prices->deposit($total),
            ]);

            $order->events()->create([
                'status' => OrderStatus::RosterLocked->value,
                'note' => 'Đội trưởng chốt danh sách '.$quantity.' người.'.($needsFixing > 0 ? ' Còn '.$needsFixing.' dòng thiếu thông tin, shop cần liên hệ bổ sung.' : ''),
            ]);
        });

        $notifier->orderUpdate(
            $order,
            'Đơn '.$order->code.' đã chốt danh sách',
            $order->captain_name.' · '.$order->qty.' người'
                .($order->deposit !== null ? ' · chờ cọc '.number_format($order->deposit, 0, ',', '.').'đ' : '')
                .($needsFixing > 0 ? ' · '.$needsFixing.' dòng cần bổ sung' : ''),
        );

        return to_route('orders.manage', $order->manage_token);
    }

    /**
     * Mở lại danh sách đã chốt để đội trưởng sửa tiếp, khi shop chưa nhận đồng nào.
     * Đơn giá tự tính lúc chốt được xoá để lần chốt sau tính lại theo số người mới; giá nhân viên thoả thuận thì giữ.
     */
    public function reopenRoster(Order $order): RedirectResponse
    {
        if (! $order->canReopenRoster()) {
            return to_route('orders.manage', $order->manage_token);
        }

        DB::transaction(function () use ($order): void {
            $item = $order->ensureMainItem()->load('fabric');
            $computedPrice = $this->prices->unitPrice($order->sport, $item->bundle, (int) $order->qty, $item->fabric);
            $priceWasComputed = $order->unit_price === null || $order->unit_price === $computedPrice;

            $order->update([
                'status' => OrderStatus::Draft,
                'roster_locked_at' => null,
                ...($priceWasComputed ? ['unit_price' => null, 'total' => null, 'deposit' => null] : []),
            ]);

            $order->events()->create(['status' => OrderStatus::Draft->value, 'note' => 'Đội trưởng mở lại danh sách để sửa.']);
        });

        return to_route('orders.review', $order->manage_token);
    }

    /**
     * Trang riêng của đội trưởng: cọc, link theo dõi, danh sách.
     */
    public function manage(Order $order, VietQr $vietQr): Response|RedirectResponse
    {
        // Đơn chưa chốt danh sách (vd: nhân viên tạo hộ rồi gửi link này) thì đưa đội trưởng vào bước nhập danh sách.
        if ($order->roster_locked_at === null && $order->status === OrderStatus::Draft) {
            return to_route('orders.roster', $order->manage_token);
        }

        $order->load(['team', 'sport']);
        $paid = $order->paidAmount();
        $cancelled = $order->status === OrderStatus::Cancelled;
        $deposited = $order->isDeposited();
        // Sau khi đã cọc: phần còn lại của tổng đơn. Trước đó: phần cọc còn thiếu.
        $balance = $order->total === null ? null : max($order->total - $paid, 0);
        $amountDue = $deposited
            ? $balance
            : ($order->deposit === null ? null : max($order->deposit - $paid, 0));

        return Inertia::render('Orders/Manage', [
            'token' => $order->track_token,
            'order' => [
                'team' => $order->team->name,
                'code' => $order->display_code,
                'deposit' => $order->deposit,
                'total' => $order->total,
                'paid' => $paid,
                'balance' => $balance,
                'deposited' => $deposited,
                'cancelled' => $cancelled,
                'bank' => config('shop.bank.name') ?? '[Ngân hàng]',
                'account' => config('shop.bank.account') ?? '[Số tài khoản]',
                'content' => $order->code,
                'qr' => $cancelled || $amountDue === 0 ? null : $vietQr->imageUrl($amountDue, (string) $order->code),
                'design' => $order->design_path ? Storage::disk('public')->url($order->design_path) : null,
                'printMode' => $order->print_mode->value,
                'printColor' => $order->print_color->value,
                'sizes' => array_values($order->sport->setting('sizes', [])),
                'email' => $order->email,
            ],
            'manageToken' => $order->manage_token,
            'members' => $this->memberRows($order),
            // Có giá trị khi còn được mở lại danh sách để sửa (chưa trả đồng nào).
            'editToken' => $order->canReopenRoster() ? $order->manage_token : null,
        ]);
    }

    /**
     * Đội trưởng thêm, đổi hoặc xoá email nhận thông báo trạng thái đơn.
     */
    public function updateEmail(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate(
            ['email' => ['nullable', 'email', 'max:255']],
            ['email.email' => 'Email chưa đúng, ví dụ ten@gmail.com.'],
        );

        $order->update(['email' => filled($validated['email'] ?? null) ? trim($validated['email']) : null]);

        return back();
    }

    /**
     * Trang cả đội xem tiến độ (link /t/{track_token}).
     */
    public function track(Order $order): Response
    {
        $order->load('team');
        $current = $order->status->trackStep();
        // Ảnh tiến độ mới nhất shop cho khách xem: mỗi lần cập nhật có ảnh thì ảnh mới thay ảnh cũ.
        $latestPhoto = $order->events()
            ->where('is_public', true)
            ->whereNotNull('photo_path')
            ->latest('id')
            ->first();

        return Inertia::render('Orders/Track', [
            'team' => $order->team->name,
            'status' => $order->status->label(),
            'cancelled' => $order->status === OrderStatus::Cancelled,
            'eta' => $order->due_date?->format('d/m/Y') ?? '[ngày dự kiến]',
            'photo' => $latestPhoto === null ? null : [
                'url' => Storage::disk('public')->url((string) $latestPhoto->photo_path),
                'note' => $latestPhoto->note,
                'at' => $latestPhoto->created_at->format('H:i d/m/Y'),
            ],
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
