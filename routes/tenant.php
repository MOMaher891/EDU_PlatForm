<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'web',
    'tenant',
])->group(function () {
    Route::get('/', function () {
        return view('welcome');
    });

    // Impersonation Login and Logout routes
    Route::get('/impersonate/login', [\App\Http\Controllers\Tenant\ImpersonationController::class, 'login'])->name('impersonate.login');
    Route::get('/impersonate/leave', [\App\Http\Controllers\Tenant\ImpersonationController::class, 'leave'])->name('impersonate.leave');
});
