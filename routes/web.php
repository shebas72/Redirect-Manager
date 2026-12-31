<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PublicRedirectController;
use App\Http\Controllers\UsersController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::middleware('admin.active')->group(function (): void {
    Route::get('/', function () {
        if (Auth::check()) {
            return app(DashboardController::class)->index(request());
        }

        $redirects = DB::table('redirects')
            ->where('is_active', 1)
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->get(['slug', 'url', 'application_name', 'description', 'image_path']);
        $featuredRedirect = $redirects->first();

        return view('landing', [
            'redirects' => $redirects,
            'featuredRedirect' => $featuredRedirect,
            'featuredHost' => $featuredRedirect === null ? null : parse_url($featuredRedirect->url, PHP_URL_HOST),
        ]);
    })->name('home');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware('auth')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/redirects', fn () => redirect()->route('dashboard'))->name('redirects.index');
        Route::get('/redirects/create', [DashboardController::class, 'createForm'])->name('redirects.create');
        Route::post('/redirects/create', [DashboardController::class, 'create'])->name('redirects.store');
        Route::get('/redirects/{id}/edit', [DashboardController::class, 'editForm'])->whereNumber('id')->name('redirects.edit');
        Route::post('/redirects/{id}/edit', [DashboardController::class, 'update'])->whereNumber('id')->name('redirects.update');
        Route::post('/', [DashboardController::class, 'manage'])->name('redirects.manage');

        Route::get('/users', [UsersController::class, 'index'])->name('users.index');
        Route::post('/users', [UsersController::class, 'manage'])->name('users.manage');

        Route::get('/account', [AccountController::class, 'show'])->name('account.show');
        Route::post('/account', [AccountController::class, 'update'])->name('account.update');
    });
});

Route::get('/{slug}', [PublicRedirectController::class, 'follow'])
    ->where('slug', '[^/]+')
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->name('shortlink');
