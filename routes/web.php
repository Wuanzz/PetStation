<?php

use App\Http\Controllers\ProfileController;
use App\Models\Product;
use App\Models\SpaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// LAYOUT KHÁCH HÀNG (Storefront)
Route::get('/', function () {
    $products = Product::with(['category', 'variants'])->where('is_active', true)->get();
    $spaServices = SpaService::with('prices')->where('is_active', true)->get();

    return view('client.home', compact('products', 'spaServices'));
})->name('home');

// Điều hướng thông minh sau khi đăng nhập (Breeze mặc định trỏ về /dashboard)
Route::get('/dashboard', function () {
    if (in_array(Auth::user()->role, ['admin', 'staff'])) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('home');
})->middleware(['auth'])->name('dashboard');

// LAYOUT QUẢN TRỊ & NHÂN VIÊN (Khóa chặt bằng RoleMiddleware)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin,staff'])->group(function () {
    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');
});

// QUẢN LÝ TÀI KHOẢN CÁ NHÂN (Mặc định của Laravel Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';