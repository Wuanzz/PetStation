<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\PetManagementController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\OrderManagementController;
use App\Http\Controllers\Admin\ReviewManagementController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Admin\AppointmentManagementController;
use App\Http\Controllers\Admin\SpaServiceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Client\PetController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\LoyaltyPointController;
use App\Http\Controllers\Client\NotificationController;
use App\Http\Controllers\Client\ShopController;
use App\Http\Controllers\Client\SitemapController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Client\ChatController;
use App\Http\Controllers\Client\CheckoutController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\SpaBookingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Webhook\VietQrWebhookController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// LAYOUT KHÁCH HÀNG (Storefront)
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/shop', [ShopController::class, 'index'])->name('shop.index');
Route::get('/shop/{slug}', [ShopController::class, 'show'])->name('shop.show');
Route::get('/spa', [SpaBookingController::class, 'index'])->name('spa.index');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::middleware('throttle:chat')->group(function () {
    Route::post('/chat/messages', [ChatController::class, 'store'])->name('chat.messages.store');
    Route::delete('/chat/history', [ChatController::class, 'destroy'])->name('chat.history.destroy');
});
Route::get('/payments/vnpay/ipn', [CheckoutController::class, 'vnpayIpn'])
    ->middleware('throttle:120,1')
    ->name('payments.vnpay.ipn');
Route::post('/webhooks/vietqr', [VietQrWebhookController::class, 'handle'])
    ->middleware('throttle:120,1')
    ->name('webhooks.vietqr');

Route::prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/add', [CartController::class, 'add'])->name('add');
    Route::patch('/update', [CartController::class, 'update'])->name('update');
    Route::delete('/remove', [CartController::class, 'remove'])->name('remove');
    Route::post('/voucher', [CartController::class, 'applyVoucher'])->name('voucher.apply');
    Route::delete('/voucher', [CartController::class, 'removeVoucher'])->name('voucher.remove');
});

// Điều hướng thông minh sau khi đăng nhập (Breeze mặc định trỏ về /dashboard)
Route::get('/dashboard', function () {
    if (in_array(Auth::user()->role, ['admin', 'staff'])) {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('home');
})->middleware(['auth', 'role:customer,staff,admin'])->name('dashboard');

// LAYOUT QUẢN TRỊ & NHÂN VIÊN (Khóa chặt bằng RoleMiddleware & StaffDepartmentMiddleware)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'is_active', 'role:admin,staff'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('department:warehouse')->group(function () {
        Route::get('/orders', [OrderManagementController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderManagementController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [OrderManagementController::class, 'updateStatus'])->name('orders.status');
        Route::patch('/orders/{order}/reconcile-vietqr', [OrderManagementController::class, 'reconcileVietQr'])->name('orders.reconcile-vietqr');
    });

    Route::middleware('department:spa')->group(function () {
        Route::get('/pets', [PetManagementController::class, 'index'])->name('pets.index');
        Route::get('/appointments', [AppointmentManagementController::class, 'index'])->name('appointments.index');
        Route::post('/appointments/send-reminders', [AppointmentManagementController::class, 'sendReminders'])->name('appointments.send-reminders');
        Route::patch('/appointments/{appointment}/assign', [AppointmentManagementController::class, 'assign'])->name('appointments.assign');
        Route::patch('/appointments/{appointment}/status', [AppointmentManagementController::class, 'updateStatus'])->name('appointments.status');
        Route::patch('/appointments/{appointment}/reconcile-deposit', [AppointmentManagementController::class, 'reconcileDeposit'])->name('appointments.reconcile-deposit');
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('products', ProductController::class)->except('show');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::patch('/users/{user}/active', [UserController::class, 'toggleActive'])->name('users.active');
        Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');
        Route::resource('vouchers', VoucherController::class)->except('show');
        Route::get('/reviews', [ReviewManagementController::class, 'index'])->name('reviews.index');
        Route::patch('/reviews/{review}/toggle', [ReviewManagementController::class, 'toggle'])->name('reviews.toggle');
        Route::delete('/reviews/{review}', [ReviewManagementController::class, 'destroy'])->name('reviews.destroy');
        Route::resource('spa-services', SpaServiceController::class)->except('show');
    });
});

// QUẢN LÝ TÀI KHOẢN CÁ NHÂN (Mặc định của Laravel Breeze)
Route::middleware(['auth', 'role:customer,staff,admin'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/vnpay-return', [CheckoutController::class, 'vnpayReturn'])->name('checkout.vnpay-return');
    Route::get('/checkout/complete/{orderCode}', [CheckoutController::class, 'complete'])->name('checkout.complete');
    Route::post('/checkout/complete/{orderCode}/confirm-vietqr', [CheckoutController::class, 'confirmVietQr'])->name('checkout.vietqr.confirm');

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

Route::middleware(['auth', 'is_active'])->group(function () {
    Route::get('/spa/check-availability', [SpaBookingController::class, 'availability'])->name('spa.availability');
    Route::post('/spa/book', [SpaBookingController::class, 'store'])->name('spa.store');
    Route::get('/spa/confirmation/{bookingCode}', [SpaBookingController::class, 'confirmation'])->name('spa.confirmation');
    Route::post('/spa/confirmation/{bookingCode}/confirm-vietqr', [SpaBookingController::class, 'confirmVietQr'])->name('spa.vietqr.confirm');
    Route::get('/spa/appointments/{appointment:booking_code}/payment-status', [SpaBookingController::class, 'paymentStatus'])->name('spa.appointments.payment-status');
    Route::get('/my-appointments', [SpaBookingController::class, 'appointments'])->name('my-appointments.index');
    Route::patch('/my-appointments/{bookingCode}/cancel', [SpaBookingController::class, 'cancel'])->name('my-appointments.cancel');
    Route::get('/my-points', [LoyaltyPointController::class, 'index'])->name('my-points.index');
    Route::post('/my-points/redeem', [LoyaltyPointController::class, 'redeem'])->name('my-points.redeem');
    Route::patch('/my-notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('my-notifications.read-all');
    Route::patch('/my-notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('my-notifications.read');
    Route::get('/my-orders', [OrderController::class, 'index'])->name('my-orders.index');
    Route::get('/my-orders/{orderCode}', [OrderController::class, 'show'])->name('my-orders.show');
    Route::get('/orders/{order:order_code}/payment-status', [OrderController::class, 'paymentStatus'])->name('orders.payment-status');
    Route::patch('/my-orders/{orderCode}/cancel', [OrderController::class, 'cancel'])->name('my-orders.cancel');
    Route::post('/my-orders/{orderCode}/reviews', [OrderController::class, 'review'])->name('my-orders.reviews.store');
});

require __DIR__.'/auth.php';
