<?php

use App\Http\Controllers\Admin\PetManagementController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Client\PetController;
use App\Http\Controllers\Client\ShopController;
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

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{slug}', [ShopController::class, 'show'])->name('shop.show');

// Điều hướng thông minh sau khi đăng nhập (Breeze mặc định trỏ về /dashboard)
Route::get('/dashboard', function () {
    if (in_array(Auth::user()->role, ['admin', 'staff'])) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('home');
})->middleware(['auth', 'role:customer,staff,admin'])->name('dashboard');

// LAYOUT QUẢN TRỊ & NHÂN VIÊN (Khóa chặt bằng RoleMiddleware)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin,staff'])->group(function () {
    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    Route::get('/pets', [PetManagementController::class, 'index'])->name('pets.index');

    Route::middleware('role:admin')->group(function () {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('products', ProductController::class)->except('show');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::patch('/users/{user}/active', [UserController::class, 'toggleActive'])->name('users.active');
    });
});

// QUẢN LÝ TÀI KHOẢN CÁ NHÂN (Mặc định của Laravel Breeze)
Route::middleware(['auth', 'role:customer,staff,admin'])->group(function () {
    Route::get('/my-pets', [PetController::class, 'index'])->name('my-pets.index');
    Route::patch('/my-pets/profile', [PetController::class, 'updateProfile'])->name('my-pets.profile');
    Route::get('/my-pets/create', [PetController::class, 'create'])->name('my-pets.create');
    Route::post('/my-pets', [PetController::class, 'store'])->name('my-pets.store');
    Route::get('/my-pets/{pet}/edit', [PetController::class, 'edit'])->name('my-pets.edit');
    Route::put('/my-pets/{pet}', [PetController::class, 'update'])->name('my-pets.update');
    Route::delete('/my-pets/{pet}', [PetController::class, 'destroy'])->name('my-pets.destroy');
    Route::patch('/my-pets/{pet}/activate', [PetController::class, 'activate'])->name('my-pets.activate');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
