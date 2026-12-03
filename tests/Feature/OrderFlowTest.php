<?php

use App\Enums\OrderStatus;
use App\Models\Fabric;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderMember;
use App\Models\PriceTier;
use App\Models\Sport;
use App\Models\Template;
use Database\Seeders\SportSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(SportSeeder::class);
    $this->football = Sport::query()->where('code', 'football')->firstOrFail();
    $this->template = Template::factory()->for($this->football)->create(['name' => 'Mẫu 01 · Sọc dọc']);
    $this->fabric = Fabric::factory()->create(['extra_price' => 10000]);

    foreach ([10 => 150000, 20 => 140000] as $minQty => $price) {
        PriceTier::factory()->for($this->football)->create(['bundle' => 'shirt_shorts', 'min_qty' => $minQty, 'unit_price' => $price]);
    }
});

/**
 * Tạo đơn nháp có dòng áo chính, giống sau bước "Tạo đơn".
 */
function draftOrder(Sport $sport, Template $template, Fabric $fabric): Order
{
    $order = Order::factory()->for($sport)->create();
    OrderItem::factory()->for($order)->create([
        'template_id' => $template->id,
        'fabric_id' => $fabric->id,
        'bundle' => 'shirt_shorts',
    ]);

    return $order;
}

it('lists active templates with their sport and lowest price', function () {
    Template::factory()->for($this->football)->create(['is_active' => false]);

    $this->get(route('templates.index', ['mon' => 'football']))
        ->assertInertia(fn ($page) => $page
            ->component('Templates/Index')
            ->has('templates', 1)
            ->where('templates.0.sport', 'football')
            ->where('templates.0.price', 140000)
            ->where('initialSport', 'football'));
});

it('shows price tiers per bundle with readable labels', function () {
    $this->get(route('templates.show', $this->template))
        ->assertInertia(fn ($page) => $page
            ->component('Templates/Show')
            ->where('tiersByBundle.shirt_shorts.0.label', '10 – 19 bộ')
            ->where('tiersByBundle.shirt_shorts.1.label', 'Từ 20 bộ')
            ->where('minQty', 10)
            ->has('bundles', 3));
});

it('prefills the order form from the chosen template, bundle, fabric and quantity', function () {
    $this->get(route('orders.create', ['mau' => $this->template->id, 'goi' => 'shirt_shorts', 'vai' => $this->fabric->id, 'sl' => 15]))
        ->assertInertia(fn ($page) => $page
            ->where('selection.id', $this->template->id)
            ->where('selection.bundle', 'shirt_shorts')
            ->where('selection.quantity', 15)
            ->where('selection.detail', 'Áo + quần · 15 bộ · tạm tính 2.400.000đ'));
});

it('creates customer, team, order and main item, then redirects to the roster step', function () {
    Storage::fake('public');

    $response = $this->post(route('orders.store'), [
        'template_id' => $this->template->id,
        'bundle' => 'shirt_shorts',
        'fabric_id' => $this->fabric->id,
        'quantity' => 15,
        'team' => 'FC Test',
        'captain' => 'Nguyễn Văn A',
        'phone' => '0901234567',
        'logo' => UploadedFile::fake()->image('logo.png'),
    ]);

    $order = Order::query()->with(['team.customer', 'items'])->sole();

    $response->assertRedirect(route('orders.roster', $order->manage_token));
    expect($order->status)->toBe(OrderStatus::Draft)
        ->and($order->code)->toBe('DH'.str_pad((string) $order->id, 4, '0', STR_PAD_LEFT))
        ->and($order->team->name)->toBe('FC Test')
        ->and($order->team->customer->phone)->toBe('0901234567')
        ->and($order->items)->toHaveCount(1)
        ->and($order->items->first()->template_id)->toBe($this->template->id);
    Storage::disk('public')->assertExists($order->logo_path);
});

it('rejects a bundle that the template sport does not offer', function () {
    $this->post(route('orders.store'), [
        'template_id' => $this->template->id,
        'bundle' => 'shirt_bottom',
        'quantity' => 15,
        'team' => 'FC Test',
        'captain' => 'A',
        'phone' => '0901234567',
    ])->assertSessionHasErrors('bundle');

    expect(Order::count())->toBe(0);
});

it('parses a pasted roster into members with flags and keeps the raw text', function () {
    $order = draftOrder($this->football, $this->template, $this->fabric);

    $this->post(route('orders.parse-roster', $order->manage_token), [
        'raw' => "Minh - 10 - L\nHùng béo 7 XL\nNam 11\nPhúc 10 L\nĐạt gk 1 M",
    ])->assertRedirect(route('orders.review', $order->manage_token));

    $members = $order->members()->orderBy('id')->get()->keyBy('print_name');

    expect($members)->toHaveCount(5)
        ->and($members['MINH']->only(['number', 'size', 'flag']))->toBe(['number' => '10', 'size' => 'L', 'flag' => null])
        ->and($members['HÙNG']->flag)->toBe('name_cleaned')
        ->and($members['NAM']->flag)->toBe('missing_size')
        ->and($members['PHÚC']->flag)->toBe('duplicate_number')
        ->and($members['ĐẠT']->role)->toBe('goalkeeper')
        ->and($order->imports()->sole()->raw_text)->toContain('Hùng béo 7 XL');
});

it('marks blocking rows as warnings on the review page', function () {
    $order = draftOrder($this->football, $this->template, $this->fabric);
    OrderMember::factory()->for($order->items()->first(), 'item')->missingSize()->create(['order_id' => $order->id]);

    $this->get(route('orders.review', $order->manage_token))
        ->assertInertia(fn ($page) => $page
            ->where('rows.0.level', 'warn')
            ->where('rows.0.size', 'Chọn'));
});

it('confirms a roster that still needs fixing and tells the shop', function () {
    $order = draftOrder($this->football, $this->template, $this->fabric);
    OrderMember::factory()->for($order->items()->first(), 'item')->missingSize()->create(['order_id' => $order->id]);

    $this->post(route('orders.confirm-roster', $order->manage_token))
        ->assertRedirect(route('orders.manage', $order->manage_token));

    expect($order->fresh()->roster_locked_at)->not->toBeNull()
        ->and($order->events()->sole()->note)->toContain('Còn 1 dòng thiếu thông tin');
});

it('locks the roster and prices the order by the real head count', function () {
    $order = draftOrder($this->football, $this->template, $this->fabric);
    OrderMember::factory()->count(20)->for($order->items()->first(), 'item')->create(['order_id' => $order->id]);

    $this->post(route('orders.confirm-roster', $order->manage_token))
        ->assertRedirect(route('orders.manage', $order->manage_token));

    $order->refresh();

    // 20 người → bậc 20+: 140.000 + vải 10.000 = 150.000/bộ
    expect($order->status)->toBe(OrderStatus::RosterLocked)
        ->and($order->roster_locked_at)->not->toBeNull()
        ->and($order->qty)->toBe(20)
        ->and($order->unit_price)->toBe(150000)
        ->and($order->total)->toBe(3000000)
        ->and($order->deposit)->toBe(1500000)
        ->and($order->events()->count())->toBe(1);
});

it('sends a locked order straight to the manage page', function () {
    $order = Order::factory()->for($this->football)->locked()->create();

    $this->get(route('orders.roster', $order->manage_token))->assertRedirect(route('orders.manage', $order->manage_token));
    $this->get(route('orders.review', $order->manage_token))->assertRedirect(route('orders.manage', $order->manage_token));
});

it('shows deposit details and the track link on the manage page', function () {
    config(['shop.bank.name' => 'VCB', 'shop.bank.account' => '0123']);
    $order = Order::factory()->for($this->football)->locked()->create(['deposit' => 1500000]);

    $this->get(route('orders.manage', $order->manage_token))
        ->assertInertia(fn ($page) => $page
            ->component('Orders/Manage')
            ->where('token', $order->track_token)
            ->where('order.deposit', 1500000)
            ->where('order.bank', 'VCB')
            ->where('order.content', $order->code));
});

it('shows progress steps on the track page', function () {
    $order = Order::factory()->for($this->football)->create(['status' => OrderStatus::Producing]);

    $this->get(route('orders.track', $order->track_token))
        ->assertInertia(fn ($page) => $page
            ->component('Orders/Track')
            ->where('status', 'Đang sản xuất')
            ->where('steps.1.state', 'done')
            ->where('steps.2.state', 'now')
            ->where('steps.3.state', 'next'));
});

it('does not open the manage page with the track token', function () {
    $order = Order::factory()->for($this->football)->create();

    $this->get(route('orders.manage', $order->track_token))->assertNotFound();
});

it('shares shop name and Zalo link with every page', function () {
    config(['shop.name' => 'Shop Áo', 'shop.zalo_phone' => '0901 234 567']);

    $this->get(route('home'))
        ->assertInertia(fn ($page) => $page
            ->component('Home')
            ->where('shopName', 'Shop Áo')
            ->where('zaloPhone', '0901 234 567')
            ->where('zaloUrl', 'https://zalo.me/0901234567'));
});
