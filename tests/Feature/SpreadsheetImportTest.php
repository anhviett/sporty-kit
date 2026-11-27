<?php

use App\Enums\AdminRole;
use App\Filament\Imports\CustomerImporter;
use App\Filament\Imports\FabricImporter;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Templates\Pages\ListTemplates;
use App\Models\Customer;
use App\Models\Fabric;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Sport;
use App\Models\Template;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SportSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Collection;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed([SportSeeder::class, RolePermissionSeeder::class]);
    $this->football = Sport::query()->where('code', 'football')->firstOrFail();
});

/**
 * Tạo file .xlsx thật từ các dòng cho trước.
 *
 * @param  list<list<string|int|null>>  $rows
 */
function xlsxUpload(array $rows, string $name = 'danh-sach.xlsx'): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    $writer = new Writer;
    $writer->openToFile($path);

    foreach ($rows as $row) {
        $writer->addRow(Row::fromValues($row));
    }

    $writer->close();

    $file = UploadedFile::fake()->createWithContent($name, (string) file_get_contents($path));
    unlink($path);

    return $file;
}

function orderWithMainItem(Sport $sport): Order
{
    $order = Order::factory()->for($sport)->create();
    OrderItem::factory()->for($order)->create(['kind' => 'main']);

    return $order;
}

/**
 * Các thông báo Filament đã gửi trong request vừa chạy.
 *
 * @return Collection<string, Notification>
 */
function sentNotifications(): Collection
{
    app(NotificationMailbox::class)->flush();

    $component = new Notifications;
    $component->mount();
    $component->pullNotifications();

    return $component->notifications;
}

function adminWithRole(AdminRole $role): User
{
    return User::factory()->create()->assignRole($role->value);
}

it('đọc file Excel có tiêu đề thành danh sách in, giữ chiều cao cân nặng và gắn cờ', function () {
    Storage::fake('local');
    $order = orderWithMainItem($this->football);

    $this->post(route('orders.parse-roster', $order->manage_token), [
        'sheet' => xlsxUpload([
            ['Họ tên', 'Số áo', 'Size', 'Chiều cao', 'Cân nặng', 'Vị trí'],
            ['Minh', 10, 'l', 172, 68, null],
            ['Đạt', 1, 'M', null, null, 'Thủ môn'],
            ['Hùng', 7, 'XXXXL', null, null, null],
            ['Phúc', 10, 'XL', null, null, null],
        ]),
    ])->assertRedirect(route('orders.review', $order->manage_token));

    $members = $order->members()->get()->keyBy('print_name');

    expect($members)->toHaveCount(4)
        ->and($members['MINH']->only(['number', 'size', 'height_cm', 'weight_kg', 'flag']))
        ->toBe(['number' => '10', 'size' => 'L', 'height_cm' => 172, 'weight_kg' => 68, 'flag' => null])
        ->and($members['ĐẠT']->role)->toBe('goalkeeper')
        ->and($members['HÙNG']->only(['size', 'flag', 'flag_note']))
        ->toBe(['size' => null, 'flag' => 'missing_size', 'flag_note' => 'Size “XXXXL” không có trong bảng size. Chọn lại size.'])
        ->and($members['PHÚC']->flag)->toBe('duplicate_number');

    $import = $order->imports()->sole();
    expect($import->only(['source', 'parser', 'status']))->toBe(['source' => 'excel', 'parser' => 'sheet', 'status' => 'applied']);
    Storage::disk('local')->assertExists($import->file_path);
});

it('đọc CSV chấm phẩy không có tiêu đề theo thứ tự tên, số, size', function () {
    Storage::fake('local');
    $order = orderWithMainItem($this->football);

    $this->post(route('orders.parse-roster', $order->manage_token), [
        'sheet' => UploadedFile::fake()->createWithContent('ds.csv', "Long;3;xl\nKiên;14;S\n"),
    ])->assertRedirect(route('orders.review', $order->manage_token));

    expect($order->members()->orderBy('id')->get()->map->only(['print_name', 'number', 'size'])->all())->toBe([
        ['print_name' => 'LONG', 'number' => '3', 'size' => 'XL'],
        ['print_name' => 'KIÊN', 'number' => '14', 'size' => 'S'],
    ]);
});

it('báo lỗi và giữ danh sách cũ khi file không có dòng nào', function () {
    $order = orderWithMainItem($this->football);
    $order->members()->create(['order_item_id' => $order->items()->value('id'), 'print_name' => 'CŨ']);

    $this->post(route('orders.parse-roster', $order->manage_token), [
        'sheet' => xlsxUpload([['Tên in', 'Số áo', 'Size']]),
    ])->assertSessionHasErrors(['sheet' => 'Không đọc được dòng nào trong file. Kiểm tra lại sheet đầu tiên.']);

    expect($order->members()->pluck('print_name')->all())->toBe(['CŨ'])
        ->and($order->imports()->count())->toBe(0);
});

it('từ chối file không phải Excel hoặc CSV', function () {
    $order = orderWithMainItem($this->football);

    $this->post(route('orders.parse-roster', $order->manage_token), [
        'sheet' => UploadedFile::fake()->create('ds.pdf', 10, 'application/pdf'),
    ])->assertSessionHasErrors(['sheet' => 'Chỉ nhận file Excel (.xlsx) hoặc .csv.']);

    expect($order->members()->count())->toBe(0);
});

it('nhân viên nhập Excel trong tab danh sách in thì thay toàn bộ danh sách', function () {
    Storage::fake('local');
    $order = orderWithMainItem($this->football);
    $order->members()->create(['order_item_id' => $order->items()->value('id'), 'print_name' => 'CŨ']);

    $this->actingAs(adminWithRole(AdminRole::Staff));

    Livewire::test(MembersRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditOrder::class])
        ->callAction(TestAction::make('importRoster')->table(), data: [
            'file' => xlsxUpload([['Tên in', 'Số áo', 'Size'], ['Tuấn', 9, 'M'], ['Nam', 11, null]]),
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Đã nhập 2 người');

    expect($order->members()->orderBy('id')->pluck('print_name')->all())->toBe(['TUẤN', 'NAM'])
        ->and($order->imports()->sole()->source)->toBe('excel');
});

it('ẩn nút nhập Excel với vai trò không được sửa đơn', function () {
    $order = orderWithMainItem($this->football);
    $role = Role::findOrCreate('chi_xem', 'web')->syncPermissions(['order.view_any', 'order.view']);

    $this->actingAs(User::factory()->create()->assignRole($role));

    Livewire::test(MembersRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditOrder::class])
        ->assertActionHidden(TestAction::make('importRoster')->table());
});

it('nhập mẫu áo: cập nhật mẫu trùng tên, thêm mẫu mới và bỏ qua dòng lỗi', function () {
    $existing = Template::factory()->for($this->football)->create(['name' => 'Mẫu 01', 'color' => '#000000', 'is_active' => true]);

    $this->actingAs(adminWithRole(AdminRole::SuperAdmin));

    Livewire::test(ListTemplates::class)
        ->callAction('importSpreadsheet', data: [
            'file' => xlsxUpload([
                ['Môn', 'Tên mẫu', 'Màu chính', 'Nhóm màu', 'Thứ tự', 'Đang bán'],
                ['Bóng đá', 'Mẫu 01', '#ff0000', 'Đỏ', 5, 'Không'],
                ['football', 'Mẫu 99', null, null, null, null],
                ['Bơi lội', 'Mẫu lỗi', null, null, null, null],
            ]),
        ])
        ->assertHasNoActionErrors();

    expect(sentNotifications()->sole())
        ->getTitle()->toBe('Đã nhập 2 mẫu áo, 1 dòng lỗi')
        ->getBody()->toContain('Thêm mới 1.', 'Cập nhật 1.', 'Dòng 4: không có môn');

    expect($existing->refresh()->only(['color', 'color_group', 'sort_order', 'is_active']))
        ->toBe(['color' => '#FF0000', 'color_group' => 'do', 'sort_order' => 5, 'is_active' => false])
        ->and(Template::query()->where('name', 'Mẫu 99')->sole()->is_active)->toBeTrue()
        ->and(Template::query()->where('name', 'Mẫu lỗi')->exists())->toBeFalse();
});

it('thông báo lỗi nhập không chạy HTML lấy từ file', function () {
    $this->actingAs(adminWithRole(AdminRole::SuperAdmin));

    Livewire::test(ListTemplates::class)
        ->callAction('importSpreadsheet', data: [
            'file' => xlsxUpload([['Môn', 'Tên mẫu'], ['<img src=x onerror=alert(1)>', 'Mẫu X']]),
        ]);

    expect((string) sentNotifications()->sole()->getBody())
        ->toContain('&lt;img src=x onerror=alert(1)&gt;')
        ->not->toContain('<img');
});

it('ẩn nút nhập mẫu áo với vai trò không được tạo mẫu', function () {
    $this->actingAs(adminWithRole(AdminRole::Staff));

    Livewire::test(ListTemplates::class)->assertActionHidden('importSpreadsheet');
});

it('tải được file mẫu nhập mẫu áo', function () {
    $this->actingAs(adminWithRole(AdminRole::SuperAdmin));

    Livewire::test(ListTemplates::class)
        ->mountAction('importSpreadsheet')
        ->callAction(TestAction::make('downloadSample'))
        ->assertFileDownloaded('mau-nhap-mau-ao.xlsx');
});

it('nhập vải: đọc giá kiểu "10.000đ" và cập nhật vải trùng tên', function () {
    $fabric = Fabric::factory()->create(['name' => 'Thun lạnh', 'extra_price' => 0]);

    $file = xlsxUpload([['Tên vải', 'Phụ thu'], ['Thun lạnh', '10.000đ'], ['Mè Thái', null]]);

    $result = app(FabricImporter::class)->import($file->getRealPath(), 'xlsx');

    expect($result)->toBe(['created' => 1, 'updated' => 1, 'failures' => []])
        ->and($fabric->refresh()->extra_price)->toBe(10000)
        ->and(Fabric::query()->where('name', 'Mè Thái')->sole()->extra_price)->toBeNull();
});

it('nhập khách hàng: thêm lại số 0 đầu bị Excel làm mất và báo dòng thiếu tên', function () {
    $file = xlsxUpload([['Tên khách', 'SĐT'], ['Anh Minh', 901234567], [null, '0909000000']]);

    $result = app(CustomerImporter::class)->import($file->getRealPath(), 'xlsx');

    expect($result)->toBe(['created' => 1, 'updated' => 0, 'failures' => ['Dòng 3: thiếu "Tên khách".']])
        ->and(Customer::query()->sole()->only(['name', 'phone']))->toBe(['name' => 'Anh Minh', 'phone' => '0901234567']);
});

it('báo lỗi khi file danh mục không có dòng tiêu đề', function () {
    $file = xlsxUpload([['Thun lạnh', 10000]]);

    $result = app(FabricImporter::class)->import($file->getRealPath(), 'xlsx');

    expect($result['failures'])->toBe(['Dòng đầu tiên phải là tiêu đề cột. Tải file mẫu để xem đúng tên cột.'])
        ->and(Fabric::query()->count())->toBe(0);
});
