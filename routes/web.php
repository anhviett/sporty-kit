<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RosterFillController;
use App\Http\Controllers\RosterMemberController;
use App\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

// shopName, zaloUrl, zaloPhone được chia sẻ cho mọi trang trong HandleInertiaRequests (config/shop.php).
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/mau', [TemplateController::class, 'index'])->name('templates.index');
Route::get('/mau/{template}', [TemplateController::class, 'show'])->name('templates.show');

Route::get('/dat-hang', [OrderController::class, 'create'])->name('orders.create');
Route::post('/dat-hang', [OrderController::class, 'store'])->name('orders.store');

// Các bước tạo đơn và trang quản lý dùng manage_token (link riêng của đội trưởng).
Route::get('/don/{order:manage_token}/danh-sach', [OrderController::class, 'roster'])->name('orders.roster');
Route::post('/don/{order:manage_token}/danh-sach', [OrderController::class, 'parseRoster'])->name('orders.parse-roster');

Route::get('/don/{order:manage_token}/soat-lai', [OrderController::class, 'review'])->name('orders.review');
Route::post('/don/{order:manage_token}/soat-lai', [OrderController::class, 'confirmRoster'])->name('orders.confirm-roster');
Route::post('/don/{order:manage_token}/mo-lai', [OrderController::class, 'reopenRoster'])->name('orders.reopen-roster');
Route::put('/don/{order:manage_token}/kieu-in', [OrderController::class, 'updatePrintMode'])->name('orders.print-mode');

// Đội trưởng sửa từng dòng ở trang soát lại.
Route::scopeBindings()->group(function () {
    Route::post('/don/{order:manage_token}/nguoi', [RosterMemberController::class, 'store'])->name('orders.members.store');
    Route::put('/don/{order:manage_token}/nguoi/{member}', [RosterMemberController::class, 'update'])->name('orders.members.update');
    Route::delete('/don/{order:manage_token}/nguoi/{member}', [RosterMemberController::class, 'destroy'])->name('orders.members.destroy');
});

Route::get('/q/{order:manage_token}', [OrderController::class, 'manage'])->name('orders.manage');

// Link cả đội xem tiến độ.
Route::get('/t/{order:track_token}', [OrderController::class, 'track'])->name('orders.track');

// Link chung cả đội tự điền, điền xong được link riêng để tự sửa.
Route::get('/d/{order:fill_token}', [RosterFillController::class, 'show'])->name('fill.show');
Route::post('/d/{order:fill_token}', [RosterFillController::class, 'store'])->middleware('throttle:30,1')->name('fill.store');
Route::get('/d/{order:fill_token}/{member:fill_token}', [RosterFillController::class, 'edit'])->name('fill.edit');
Route::put('/d/{order:fill_token}/{member:fill_token}', [RosterFillController::class, 'update'])->middleware('throttle:30,1')->name('fill.update');
