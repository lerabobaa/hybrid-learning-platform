<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Livewire\Admin;
use App\Livewire\Auth;
use App\Livewire\Student;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/*
|--------------------------------------------------------------------------
| Students
|--------------------------------------------------------------------------
*/

Route::middleware('guest:web')->group(function () {
    Route::get('/login', Auth\Login::class)->name('login');
    Route::get('/register', Auth\Register::class)->name('register');
});

Route::middleware('auth:web')->group(function () {
    Route::get('/dashboard', Student\Dashboard::class)->name('dashboard');
    Route::get('/account', Student\Account::class)->name('account');
    Route::post('/logout', [LogoutController::class, 'student'])->name('logout');
});

/*
|--------------------------------------------------------------------------
| Administrators
|--------------------------------------------------------------------------
|
| Admins sign in on their own page and use the "admin" guard. There is no
| registration route: accounts are created with `php artisan admin:create`.
|
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', Admin\Auth\Login::class)->middleware('guest:admin')->name('login');

    Route::middleware('auth:admin')->group(function () {
        Route::get('/', Admin\Dashboard::class)->name('dashboard');
        Route::get('/students', Admin\Students::class)->name('students');
        Route::get('/settings', Admin\Settings::class)->name('settings');
        Route::post('/logout', [LogoutController::class, 'admin'])->name('logout');
    });
});
