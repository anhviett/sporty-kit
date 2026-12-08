<?php

use App\Http\Controllers\DesignController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderLookupController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\RosterFillController;
use App\Http\Controllers\RosterMemberController;
use App\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

// shopName, zaloUrl, zaloPhone được chia sẻ cho mọi trang trong HandleInertiaRequests (config/shop.php).
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/mau', [TemplateController::class, 'index'])->name('templates.index');
Route::get('/mau/{template}', [TemplateController::class, 'show'])->name('templates.show');

// Không ưng mẫu nào thì tự đặt logo lên áo.
Route::get('/design', [DesignController::class, 'show'])->name('design');

Route::get('/dat-hang', [OrderController::class, 'create'])->name('orders.create');
Route::post('/dat-hang', [OrderController::class, 'store'])->middleware('throttle:orders.store')->name('orders.store');

// Các bước tạo đơn và trang quản lý dùng manage_token (link riêng của đội trưởng).
Route::get('/don/{order:manage_token}/danh-sach', [OrderController::class, 'roster'])->name('orders.roster');
Route::post('/don/{order:manage_token}/danh-sach', [OrderController::class, 'parseRoster'])->middleware('throttle:roster.parse')->name('orders.parse-roster');

Route::get('/don/{order:manage_token}/soat-lai', [OrderController::class, 'review'])->name('orders.review');
// Các thao tác sửa đơn: tối đa 60 lần/phút mỗi mạng (throttle:roster.edit, AppServiceProvider).
Route::middleware('throttle:roster.edit')->group(function () {
    Route::post('/don/{order:manage_token}/soat-lai', [OrderController::class, 'confirmRoster'])->name('orders.confirm-roster');
    Route::post('/don/{order:manage_token}/mo-lai', [OrderController::class, 'reopenRoster'])->name('orders.reopen-roster');
    Route::put('/don/{order:manage_token}/kieu-in', [OrderController::class, 'updatePrintMode'])->name('orders.print-mode');
    Route::put('/don/{order:manage_token}/mau-chu', [OrderController::class, 'updatePrintColor'])->name('orders.print-color');
});

// Đội trưởng sửa từng dòng ở trang soát lại.
Route::scopeBindings()->middleware('throttle:roster.edit')->group(function () {
    Route::post('/don/{order:manage_token}/nguoi', [RosterMemberController::class, 'store'])->name('orders.members.store');
    Route::put('/don/{order:manage_token}/nguoi/{member}', [RosterMemberController::class, 'update'])->name('orders.members.update');
    Route::delete('/don/{order:manage_token}/nguoi/{member}', [RosterMemberController::class, 'destroy'])->name('orders.members.destroy');
});

// Đội trưởng mất link /q: tìm lại bằng số điện thoại + mã đơn.
Route::get('/policies/{policy}', [PolicyController::class, 'show'])
    ->whereIn('policy', array_keys(PolicyController::PAGES))
    ->name('policies.show');

Route::get('/find-order', [OrderLookupController::class, 'show'])->name('orders.lookup');
Route::post('/find-order', [OrderLookupController::class, 'store'])->middleware('throttle:orders.lookup')->name('orders.lookup.store');

Route::get('/q/{order:manage_token}', [OrderController::class, 'manage'])->name('orders.manage');
Route::put('/q/{order:manage_token}/email', [OrderController::class, 'updateEmail'])->middleware('throttle:roster.edit')->name('orders.email');

// Link cả đội xem tiến độ.
Route::get('/t/{order:track_token}', [OrderController::class, 'track'])->name('orders.track');

// Link chung cả đội tự điền, điền xong được link riêng để tự sửa.
Route::get('/d/{order:fill_token}', [RosterFillController::class, 'show'])->name('fill.show');
Route::post('/d/{order:fill_token}', [RosterFillController::class, 'store'])->middleware('throttle:roster.fill')->name('fill.store');
Route::get('/d/{order:fill_token}/{member:fill_token}', [RosterFillController::class, 'edit'])->name('fill.edit');
Route::put('/d/{order:fill_token}/{member:fill_token}', [RosterFillController::class, 'update'])->middleware('throttle:roster.fill')->name('fill.update');
