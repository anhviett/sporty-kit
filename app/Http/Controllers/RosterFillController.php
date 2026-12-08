<?php

namespace App\Http\Controllers;

use App\Http\Requests\FillMemberRequest;
use App\Models\Order;
use App\Models\OrderMember;
use App\Models\Template;
use App\Services\RosterChecker;
use App\Services\SizeSuggester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Link chung đội trưởng gửi vào nhóm (/d/{fill_token}): mỗi người tự điền tên, số, số đo và size.
 * Điền xong được link riêng /d/{fill_token}/{member fill_token} để tự sửa lại cho tới khi đội trưởng chốt.
 */
class RosterFillController extends Controller
{
    public function __construct(private SizeSuggester $sizes, private RosterChecker $checker) {}

    public function show(Order $order): Response
    {
        return $this->page($order, null);
    }

    public function store(FillMemberRequest $request, Order $order): RedirectResponse
    {
        $this->ensureOpen($order);

        $member = DB::transaction(function () use ($request, $order): OrderMember {
            $member = $order->members()->create([
                ...$this->attributes($request, $order),
                'order_item_id' => $order->items()->where('kind', 'main')->value('id') ?? $order->items()->value('id'),
            ]);

            $member->issueFillToken();
            $this->checker->refresh($order);

            return $member;
        });

        return to_route('fill.edit', [$order->fill_token, $member->fill_token])->with('saved', true);
    }

    public function edit(Order $order, OrderMember $member): Response
    {
        return $this->page($order, $member);
    }

    public function update(FillMemberRequest $request, Order $order, OrderMember $member): RedirectResponse
    {
        $this->ensureOpen($order);

        DB::transaction(function () use ($request, $order, $member): void {
            $member->update($this->attributes($request, $order));
            $this->checker->refresh($order);
        });

        return to_route('fill.edit', [$order->fill_token, $member->fill_token])->with('saved', true);
    }

    private function page(Order $order, ?OrderMember $member): Response
    {
        $order->load(['team', 'sport', 'items.template']);
        $sport = $order->sport;
        $template = ($order->items->firstWhere('kind', 'main') ?? $order->items->first())?->template;

        return Inertia::render('Orders/Fill', [
            'token' => $order->fill_token,
            'team' => $order->team->name,
            'expected' => $order->qty,
            'locked' => $order->roster_locked_at !== null,
            'saved' => (bool) session('saved'),
            'jersey' => [
                'color' => $template?->displayColor() ?? Template::FALLBACK_COLOR,
                'kind' => $sport->setting('sleeveless') ? 'basketball' : 'shirt',
                'template' => $template?->name,
            ],
            'sport' => [
                'name' => $sport->name,
                'sizes' => array_values($sport->setting('sizes', [])),
                'chart' => $this->sizes->chart($sport),
                'numberRequired' => (bool) $sport->setting('number.required', true),
                'roles' => $sport->setting('roles') ?? (object) [],
                'genders' => $sport->setting('gender') ?? (object) [],
            ],
            // Số đã có người lấy (không tính chính mình) để khoá ngay trên form; tự làm mới bằng polling.
            'taken' => $order->members()
                ->whereNotNull('number')
                ->when($member, fn ($query) => $query->whereKeyNot($member->id))
                ->get(['number', 'print_name'])
                ->sortBy(fn (OrderMember $other): int => (int) $other->number)
                ->values()
                ->map(fn (OrderMember $other): array => ['num' => (string) $other->number, 'name' => (string) $other->print_name])
                ->all(),
            'filledCount' => $order->members()->count(),
            'member' => $member ? [
                'token' => $member->fill_token,
                'print_name' => $member->print_name,
                'number' => $member->number,
                'height_cm' => $member->height_cm,
                'weight_kg' => $member->weight_kg,
                'size' => $member->size,
                'role' => $member->role,
                'gender' => $member->gender,
            ] : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(FillMemberRequest $request, Order $order): array
    {
        $data = $request->safe()->only(['print_name', 'number', 'height_cm', 'weight_kg', 'size', 'role', 'gender']);
        $suggested = $this->sizes->suggest($order->sport, $request->integer('height_cm') ?: null, $request->integer('weight_kg') ?: null);

        return [
            ...$data,
            'size_source' => $suggested !== null && $suggested === $data['size'] ? 'suggested' : 'self',
            'filled_at' => now(),
        ];
    }

    private function ensureOpen(Order $order): void
    {
        if ($order->roster_locked_at) {
            throw ValidationException::withMessages(['print_name' => 'Đội trưởng đã chốt danh sách. Muốn sửa thì nhắn đội trưởng.']);
        }
    }
}
