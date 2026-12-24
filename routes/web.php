<?php

use App\Admin\SettingGroups;
use App\Http\Controllers\Admin;
use App\Http\Controllers\ThemeController;
use Illuminate\Support\Facades\Route;

// The public tracking pages will take this address.
Route::redirect('/', '/admin')->name('root');
Route::get('/brand.css', ThemeController::class)->name('theme');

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

        // Owners only.
        Route::middleware('owner')->group(function () {
            $groups = fn () => array_keys(SettingGroups::all());

            Route::get('settings/{group?}', [Admin\SettingController::class, 'edit'])->whereIn('group', $groups())->name('settings.edit');
            Route::put('settings/{group}', [Admin\SettingController::class, 'update'])->whereIn('group', $groups())->name('settings.update');

            Route::resource('statuses', Admin\StatusController::class)->except('show');
            Route::patch('statuses/{status}/toggle', [Admin\StatusController::class, 'toggle'])->name('statuses.toggle');
            Route::patch('statuses/{status}/move', [Admin\StatusController::class, 'move'])->name('statuses.move');

            Route::resource('users', Admin\UserController::class)->except(['create', 'show']);
        });
    });
});
