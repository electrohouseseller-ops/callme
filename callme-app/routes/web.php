<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BlacklistController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StoreController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\StatsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
});
Route::get('/locale/{locale}', [HomeController::class, 'locale'])->name('locale');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/packing', [HomeController::class, 'packing'])->middleware('role:owner,admin,packer')->name('packing');

    // Confirmation center: agents + managers
    Route::middleware('role:owner,admin,agent')->group(function () {
        Route::get('/queue', [QueueController::class, 'index'])->name('queue');
        Route::get('/queue/feed', [QueueController::class, 'feed'])->name('queue.feed');
        Route::get('/queue/next', [QueueController::class, 'next'])->name('queue.next');
        Route::get('/orders/{order}', [QueueController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/action', [QueueController::class, 'action'])->name('orders.action');
        Route::put('/orders/{order}/details', [QueueController::class, 'updateDetails'])->name('orders.details');
        Route::post('/orders/{order}/notes', [QueueController::class, 'addNote'])->name('orders.notes');
        Route::get('/orders/{order}/whatsapp', [QueueController::class, 'whatsapp'])->name('orders.whatsapp');
        Route::post('/orders/{order}/release', [QueueController::class, 'release'])->name('orders.release');
        Route::get('/stats', [StatsController::class, 'index'])->name('stats');
    });

    // Admin panel: owner + admin/manager
    Route::middleware('role:owner,admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [OrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::post('/orders/{order}/restore', [OrderController::class, 'restore'])->name('orders.restore');
        Route::post('/orders/{order}/status', [OrderController::class, 'setStatus'])->name('orders.status');
        Route::post('/orders/{order}/assign', [OrderController::class, 'assign'])->name('orders.assign');

        Route::resource('products', ProductController::class)->except(['show']);
        Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
        Route::post('/stores', [StoreController::class, 'store'])->name('stores.store');
        Route::put('/stores/{store}', [StoreController::class, 'update'])->name('stores.update');
        Route::post('/stores/{store}/keys', [StoreController::class, 'newKey'])->name('stores.keys.store');
        Route::delete('/stores/{store}/keys/{key}', [StoreController::class, 'revokeKey'])->name('stores.keys.revoke');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->middleware('role:owner')->name('users.destroy');

        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::put('/settings/statuses', [SettingsController::class, 'updateStatuses'])->name('settings.statuses');

        Route::get('/blacklist', [BlacklistController::class, 'index'])->name('blacklist.index');
        Route::post('/blacklist', [BlacklistController::class, 'store'])->name('blacklist.store');
        Route::delete('/blacklist/{entry}', [BlacklistController::class, 'destroy'])->name('blacklist.destroy');

        Route::get('/activity', [ActivityLogController::class, 'index'])->name('activity.index');
    });
});
