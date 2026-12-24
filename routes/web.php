<?php

use App\Admin\SettingGroups;
use App\Http\Controllers\Admin;
use App\Http\Controllers\StartController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\TrackController;
use App\Http\Middleware\PublicPage;
use Illuminate\Support\Facades\Route;

Route::get('/brand.css', ThemeController::class)->name('theme');

// The pages customers see: one set of addresses per language.
Route::middleware(PublicPage::class)->group(function () {
    Route::get('/', StartController::class)->name('root');

    foreach (config('shop.locales') as $locale => $language) {
        Route::middleware("locale:{$locale}")->prefix("{$locale}/{$language['track']}")->name("{$locale}.track")->group(function () {
            Route::get('/', [TrackController::class, 'form']);
            Route::post('/', [TrackController::class, 'find'])->name('.find');
            Route::get('{code}', [TrackController::class, 'show'])->name('.show');
            // Two steps: the first only asks "are you sure", the second records the answer.
            Route::get('{code}/answer', [TrackController::class, 'confirm'])->name('.confirm');
            Route::post('{code}/answer', [TrackController::class, 'answer'])->name('.answer');
        });
    }
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\SessionController::class, 'create'])->name('login');
        Route::post('login', [Admin\SessionController::class, 'store'])->middleware('throttle:login');
    });

    // Every signed-in owner and technician.
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::post('logout', [Admin\SessionController::class, 'destroy'])->name('logout');
        Route::get('account', [Admin\AccountController::class, 'edit'])->name('account');
        Route::put('account', [Admin\AccountController::class, 'update'])->name('account.update');
        Route::view('menu', 'admin.menu')->name('menu');
        Route::get('search', Admin\SearchController::class)->name('search');

        Route::resource('repairs', Admin\RepairController::class)->except('destroy');
        Route::patch('repairs/{repair}/status', [Admin\RepairController::class, 'status'])->name('repairs.status');
        Route::post('repairs/{repair}/price', [Admin\RepairController::class, 'price'])->name('repairs.price');
        Route::put('repairs/{repair}/notes', [Admin\RepairController::class, 'notes'])->name('repairs.notes');
        Route::post('repairs/{repair}/history', [Admin\RepairController::class, 'history'])->name('repairs.history');
        Route::get('repairs/{repair}/receipt', Admin\ReceiptController::class)->name('repairs.receipt');
        // An item or photo is only found under its own job.
        Route::scopeBindings()->group(function () {
            Route::post('repairs/{repair}/items', [Admin\RepairItemController::class, 'store'])->name('repairs.items.store');
            Route::put('repairs/{repair}/items/{item}', [Admin\RepairItemController::class, 'update'])->name('repairs.items.update');
            Route::delete('repairs/{repair}/items/{item}', [Admin\RepairItemController::class, 'destroy'])->name('repairs.items.destroy');
            Route::post('repairs/{repair}/photos', [Admin\RepairPhotoController::class, 'store'])->name('repairs.photos.store');
            Route::get('repairs/{repair}/photos/{photo}', [Admin\RepairPhotoController::class, 'show'])->name('repairs.photos.show');
            Route::delete('repairs/{repair}/photos/{photo}', [Admin\RepairPhotoController::class, 'destroy'])->name('repairs.photos.destroy');
        });

        Route::resource('customers', Admin\CustomerController::class)->only(['index', 'show', 'edit', 'update']);
        Route::resource('devices', Admin\DeviceController::class)->only(['index', 'show', 'edit', 'update']);

        // Owners only.
        Route::middleware('owner')->group(function () {
            $groups = fn () => array_keys(SettingGroups::all());

            Route::get('settings/{group?}', [Admin\SettingController::class, 'edit'])->whereIn('group', $groups())->name('settings.edit');
            Route::put('settings/{group}', [Admin\SettingController::class, 'update'])->whereIn('group', $groups())->name('settings.update');

            Route::resource('statuses', Admin\StatusController::class)->except('show');
            Route::patch('statuses/{status}/toggle', [Admin\StatusController::class, 'toggle'])->name('statuses.toggle');
            Route::patch('statuses/{status}/move', [Admin\StatusController::class, 'move'])->name('statuses.move');

            Route::resource('users', Admin\UserController::class)->except(['create', 'show']);

            Route::delete('repairs/{repair}', [Admin\RepairController::class, 'destroy'])->name('repairs.destroy');
            Route::delete('customers/{customer}', [Admin\CustomerController::class, 'destroy'])->name('customers.destroy');
            Route::delete('devices/{device}', [Admin\DeviceController::class, 'destroy'])->name('devices.destroy');
        });
    });
});
