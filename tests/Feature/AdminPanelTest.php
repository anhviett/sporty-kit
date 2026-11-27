<?php

use App\Enums\AdminRole;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\EventsRelationManager;
use App\Filament\Resources\Orders\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\Orders\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Orders\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Sports\Pages\EditSport;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Sport;
use App\Models\Team;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SportSeeder;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function userWithRole(AdminRole $role): User
{
    return User::factory()->create()->assignRole($role->value);
}

test('tài khoản không có vai trò không vào được trang quản trị', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertForbidden();
});

test('super admin mở được mọi trang danh sách', function (string $path) {
    Order::factory()->create();

    $this->actingAs(userWithRole(AdminRole::SuperAdmin))
        ->get('/admin'.$path)
        ->assertOk();
})->with([
    'dashboard' => '',
    'orders' => '/orders',
    'payments' => '/payments',
    'roster imports' => '/roster-imports',
    'customers' => '/customers',
    'teams' => '/teams',
    'sports' => '/sports',
    'templates' => '/templates',
    'fabrics' => '/fabrics',
    'users' => '/users',
    'roles' => '/roles',
]);

test('super admin mở được trang xem và sửa đơn', function () {
    $order = Order::factory()->create();

    $this->actingAs(userWithRole(AdminRole::SuperAdmin));

    $this->get("/admin/orders/{$order->id}")->assertOk()->assertSee($order->code);
    $this->get("/admin/orders/{$order->id}/edit")->assertOk();
});

test('nhân viên xem được đơn nhưng không vào được tài khoản và vai trò', function () {
    $this->actingAs(userWithRole(AdminRole::Staff));

    $this->get('/admin/orders')->assertOk();
    $this->get('/admin/users')->assertForbidden();
    $this->get('/admin/roles')->assertForbidden();
    $this->get('/admin/sports/create')->assertForbidden();
});

test('đổi trạng thái đơn ghi thêm mốc tiến độ cho khách', function () {
    $order = Order::factory()->locked()->create();

    $this->actingAs(userWithRole(AdminRole::Staff));

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->callAction('changeStatus', data: [
            'status' => OrderStatus::Producing->value,
            'note' => 'Đã in xong, đang may.',
            'is_public' => true,
        ])
        ->assertHasNoActionErrors();

    expect($order->refresh()->status)->toBe(OrderStatus::Producing)
        ->and($order->events()->sole())
        ->status->toBe(OrderStatus::Producing->value)
        ->note->toBe('Đã in xong, đang may.')
        ->is_public->toBeTrue();
});

test('vai trò không có quyền đổi trạng thái thì không thấy nút', function () {
    $order = Order::factory()->create();
    $role = Role::findOrCreate('chi_xem', 'web')->syncPermissions(['order.view_any', 'order.view']);

    $this->actingAs(User::factory()->create()->assignRole($role));

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionHidden('changeStatus');
});

test('xác nhận thanh toán chuyển sang đã nhận', function () {
    $payment = Payment::create(['order_id' => Order::factory()->create()->id, 'amount' => 500000]);

    $this->actingAs(userWithRole(AdminRole::Staff));

    Livewire::test(ListPayments::class)
        ->callAction(TestAction::make('confirm')->table($payment))
        ->assertHasNoActionErrors();

    expect($payment->refresh())
        ->status->toBe(PaymentStatus::Confirmed)
        ->paid_at->not->toBeNull();
});

test('quản lý không sửa được tài khoản super admin', function () {
    $role = Role::findByName(AdminRole::Manager->value)->givePermissionTo(['user.view_any', 'user.update']);
    $superAdmin = userWithRole(AdminRole::SuperAdmin);

    $this->actingAs(User::factory()->create()->assignRole($role))
        ->get("/admin/users/{$superAdmin->id}/edit")
        ->assertForbidden();
});

test('sửa quyền của vai trò được lưu theo từng nhóm', function () {
    $role = Role::findOrCreate('ke_toan', 'web');

    $this->actingAs(userWithRole(AdminRole::SuperAdmin));

    Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
        ->fillForm([
            'permission_groups.payment' => ['payment.view_any', 'payment.confirm'],
            'permission_groups.order' => ['order.view_any'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->refresh()->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['order.view_any', 'payment.confirm', 'payment.view_any']);
});

test('tạo tài khoản mới với vai trò từ trang sửa', function () {
    $user = User::factory()->create();

    $this->actingAs(userWithRole(AdminRole::SuperAdmin));

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['roles' => [Role::findByName(AdminRole::Staff->value)->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh()->hasRole(AdminRole::Staff->value))->toBeTrue()
        ->and($user->canAccessPanel(filament()->getPanel('admin')))->toBeTrue();
});

test('các tab trong trang đơn hiển thị được dữ liệu', function (string $manager) {
    $this->seed(SportSeeder::class);
    $order = Order::factory()->locked()->create(['sport_id' => Sport::query()->where('code', 'football')->value('id')]);
    $item = $order->items()->create(['kind' => 'main', 'label' => 'Áo thi đấu', 'bundle' => 'shirt_shorts', 'qty' => 1]);
    $order->members()->create(['order_item_id' => $item->id, 'print_name' => 'MESSI', 'number' => '10', 'size' => 'M', 'flag' => 'name_cleaned']);
    $order->payments()->create(['amount' => 300000, 'transfer_content' => $order->code]);
    $order->events()->create(['status' => OrderStatus::RosterLocked->value, 'note' => 'Chốt']);

    $this->actingAs(userWithRole(AdminRole::SuperAdmin));

    Livewire::test($manager, ['ownerRecord' => $order, 'pageClass' => EditOrder::class])
        ->assertOk()
        ->assertCanSeeTableRecords(match ($manager) {
            MembersRelationManager::class => $order->members,
            ItemsRelationManager::class => $order->items,
            PaymentsRelationManager::class => $order->payments,
            EventsRelationManager::class => $order->events,
        });
})->with([
    MembersRelationManager::class,
    ItemsRelationManager::class,
    PaymentsRelationManager::class,
    EventsRelationManager::class,
]);

test('các trang sửa danh mục mở được', function () {
    $this->seed([SportSeeder::class, CatalogSeeder::class]);
    $team = Team::factory()->create(['logo_colors' => ['#97FB57', '#121212']]);

    $this->actingAs(userWithRole(AdminRole::SuperAdmin));

    $this->get('/admin/sports/'.Sport::query()->value('id').'/edit')->assertOk()->assertSee('Bảng giá');
    $this->get('/admin/templates/'.Template::query()->value('id').'/edit')->assertOk();
    $this->get("/admin/teams/{$team->id}/edit")->assertOk();
    $this->get("/admin/customers/{$team->customer_id}/edit")->assertOk();
    $this->get('/admin/roles/'.Role::findByName(AdminRole::Staff->value)->id.'/edit')->assertOk()->assertSee('Đơn hàng');
});

test('sửa cấu hình môn giữ đúng cấu trúc config', function () {
    $this->seed(SportSeeder::class);
    $sport = Sport::query()->where('code', 'badminton')->firstOrFail();

    $this->actingAs(userWithRole(AdminRole::SuperAdmin));

    Livewire::test(EditSport::class, ['record' => $sport->getRouteKey()])
        ->fillForm(['name' => 'Cầu lông đôi', 'config.number.max' => 50])
        ->call('save')
        ->assertHasNoFormErrors();

    $sport->refresh();

    expect($sport->name)->toBe('Cầu lông đôi')
        ->and($sport->setting('number.max'))->toEqual(50)
        ->and($sport->setting('roles'))->toBeNull()
        ->and($sport->setting('gender'))->toBe(['male' => 'Nam', 'female' => 'Nữ'])
        ->and($sport->bundles())->toHaveKey('shirt_bottom');
});
