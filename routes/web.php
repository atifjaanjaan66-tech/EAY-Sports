<?php

use App\Http\Controllers\Admin\AdminAreaController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDealerController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\DealerLocatorController;
use App\Http\Controllers\ProductController;
use App\Http\Middleware\RedirectAdminIfAuthenticated;
use App\Http\Middleware\RedirectAdminIfNotAuthenticated;
use App\Http\Controllers\BuilderController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;

// Storefront Store Pages served by Inertia
Route::get('/', [HomeController::class, 'getBannersForFrontend'])->name('home');

Route::get('/about', function () {
    return inertia('About');
})->name('about');

Route::get('/faq', function () {
    return inertia('FAQ');
})->name('faq');

Route::get('/privacy-policy', function () {
    return inertia('PrivacyPolicy');
})->name('privacy-policy');

Route::get('/terms-of-service', function () {
    return inertia('TermsOfService');
})->name('terms-of-service');

Route::get('/products', [ProductController::class, 'index'])->name('products');
Route::get('/banner',[HomeController::class,'GetBanner'])->name('banner');

Route::get('/api/products/search', [ProductController::class, 'search'])->name('api.products.search');

Route::get('/product-details/{id}', [ProductController::class, 'show'])->name('product-details');

Route::get('/builder/{id?}', [BuilderController::class, 'index'])->where('id', '.*')->name('builder');

Route::get('/dealer-locator', [DealerLocatorController::class, 'index'])->name('dealer-locator');

Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'index'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'submit'])->name('contact.submit');

Route::get('/auth', function () {
    return inertia('Auth');
})->name('auth');

// ── Storefront Customer MVC Authentication ──
Route::post('/api/auth/register', [App\Http\Controllers\StoreAuthController::class, 'register'])->name('api.auth.register');
Route::post('/api/auth/login', [App\Http\Controllers\StoreAuthController::class, 'login'])->name('api.auth.login');
Route::post('/api/auth/logout', [App\Http\Controllers\StoreAuthController::class, 'logout'])->name('api.auth.logout');
Route::get('/api/auth/me', [App\Http\Controllers\StoreAuthController::class, 'me'])->name('api.auth.me');
Route::post('/api/auth/profile', [App\Http\Controllers\StoreAuthController::class, 'updateProfile'])->name('api.auth.profile');
Route::post('/api/auth/profile-image', [App\Http\Controllers\StoreAuthController::class, 'updateProfileImage'])->name('api.auth.profile-image');
Route::post('/api/auth/settings', [App\Http\Controllers\StoreAuthController::class, 'updateSettings'])->name('api.auth.settings');

// ── Storefront Checkout & Orders History ──
Route::get('/checkout', function () {
    if (!Illuminate\Support\Facades\Auth::check()) {
        return redirect()->route('auth')->with('error', 'Please login to checkout.');
    }
    return inertia('Checkout');
})->name('checkout');

Route::get('/checkout/success/{type}/{id}', [App\Http\Controllers\OrderController::class, 'successPage'])->name('checkout.success');

Route::post('/api/orders/checkout', [App\Http\Controllers\OrderController::class, 'store'])->name('api.orders.checkout');
Route::get('/api/orders', [App\Http\Controllers\OrderController::class, 'index'])->name('api.orders.index');
Route::post('/api/apply-coupon', [App\Http\Controllers\CouponController::class, 'apply'])->name('api.apply-coupon');
Route::get('/api/auto-coupons', [App\Http\Controllers\CouponController::class, 'autoCoupons'])->name('api.auto-coupons');

// ── Storefront Custom Saved 3D Designs ──
Route::get('/api/saved-designs', [App\Http\Controllers\SavedDesignController::class, 'index'])->name('api.saved-designs.index');
Route::post('/api/saved-designs', [App\Http\Controllers\SavedDesignController::class, 'store'])->name('api.saved-designs.store');
Route::get('/api/saved-designs/{id}', [App\Http\Controllers\SavedDesignController::class, 'show'])->name('api.saved-designs.show');
Route::delete('/api/saved-designs/{id}', [App\Http\Controllers\SavedDesignController::class, 'destroy'])->name('api.saved-designs.destroy');

// ── Newsletter Subscription ──
Route::post('/api/subscribe', [App\Http\Controllers\SubscriberController::class, 'store'])->name('api.subscribe');

Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware(RedirectAdminIfAuthenticated::class)->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware(RedirectAdminIfNotAuthenticated::class)->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('/banners', HomeController::class);
        Route::resource('/showcase-videos', \App\Http\Controllers\Admin\AdminShowcaseVideoController::class);
        Route::resource('/home-categories', \App\Http\Controllers\Admin\AdminHomeCategoryController::class);
    
        Route::resource('/areas', AdminAreaController::class);
        Route::resource('/dealers', AdminDealerController::class);

        Route::get('/categories/check-slug', [AdminCategoryController::class, 'checkSlug'])->name('categories.check-slug');
        Route::resource('/categories', AdminCategoryController::class);

        Route::get('/products/check-slug', [App\Http\Controllers\Admin\AdminProductController::class, 'checkSlug'])->name('products.check-slug');
        Route::delete('/products/gallery-image/{id}', [App\Http\Controllers\Admin\AdminProductController::class, 'deleteGalleryImage'])
            ->name('products.delete-gallery-image');
        Route::resource('/products', App\Http\Controllers\Admin\AdminProductController::class);

        Route::resource('/builder-models', \App\Http\Controllers\Admin\AdminBuilderModelController::class);
        Route::resource('/contact-queries', \App\Http\Controllers\Admin\AdminContactController::class)->only(['index', 'show', 'destroy']);

        // Coupons CRUD
        Route::get('/coupons/{coupon}/toggle', [\App\Http\Controllers\Admin\AdminCouponController::class, 'toggleStatus'])->name('coupons.toggle');
        Route::resource('/coupons', \App\Http\Controllers\Admin\AdminCouponController::class);

        // Order Statuses CRUD
        Route::resource('/order-statuses', \App\Http\Controllers\Admin\AdminOrderStatusController::class);

        // Admin Profile & Password routes
        Route::get('/profile', [AdminAuthController::class, 'showProfileForm'])->name('profile');
        Route::put('/profile', [AdminAuthController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [AdminAuthController::class, 'updatePassword'])->name('profile.password');

        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    });

});

// ── PUBLIC & B2B DEALER PORTAL ROUTES ───────────────────────
Route::prefix('dealer')->name('dealer.')->group(function () {
    // Application
    Route::get('/apply', [\App\Http\Controllers\Dealer\DealerApplicationController::class, 'showForm'])->name('apply');
    Route::post('/apply', [\App\Http\Controllers\Dealer\DealerApplicationController::class, 'submit'])->name('apply.submit');

    // Auth
    Route::get('/login', [\App\Http\Controllers\Dealer\DealerAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Dealer\DealerAuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [\App\Http\Controllers\Dealer\DealerAuthController::class, 'logout'])->name('logout');

    // Forgot / Reset Password
    Route::get('/forgot-password', [\App\Http\Controllers\Dealer\DealerAuthController::class, 'showForgotPassword'])->name('forgot-password');
    Route::post('/forgot-password', [\App\Http\Controllers\Dealer\DealerAuthController::class, 'sendResetLink'])->name('forgot-password.submit');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\Dealer\DealerAuthController::class, 'showResetForm'])->name('reset-password');
    Route::post('/reset-password', [\App\Http\Controllers\Dealer\DealerAuthController::class, 'resetPassword'])->name('reset-password.submit');

    // Protected B2B Dealer Routes
    Route::middleware('dealer.auth')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Dealer\DealerDashboardController::class, 'index'])->name('dashboard');

        Route::get('/orders', [\App\Http\Controllers\Dealer\DealerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/create', [\App\Http\Controllers\Dealer\DealerOrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [\App\Http\Controllers\Dealer\DealerOrderController::class, 'store'])->name('orders.store');
        Route::get('/orders/{id}', [\App\Http\Controllers\Dealer\DealerOrderController::class, 'show'])->name('orders.show');

        Route::get('/profile', [\App\Http\Controllers\Dealer\DealerProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [\App\Http\Controllers\Dealer\DealerProfileController::class, 'update'])->name('profile.update');

        Route::get('/designs', [\App\Http\Controllers\Dealer\DealerDesignController::class, 'index'])->name('designs.index');
        Route::delete('/designs/{id}', [\App\Http\Controllers\Dealer\DealerDesignController::class, 'destroy'])->name('designs.destroy');
    });
});

// ── ADMIN SIDEBAR DEALER MANAGEMENT ROUTES ──────────────────
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware(\App\Http\Middleware\RedirectAdminIfNotAuthenticated::class)->group(function () {
        Route::get('/dealer-applications', [\App\Http\Controllers\Admin\DealerApplicationAdminController::class, 'index'])->name('dealer-applications.index');
        Route::get('/dealer-applications/{id}', [\App\Http\Controllers\Admin\DealerApplicationAdminController::class, 'show'])->name('dealer-applications.show');
        Route::post('/dealer-applications/{id}/approve', [\App\Http\Controllers\Admin\DealerApplicationAdminController::class, 'approve'])->name('dealer-applications.approve');
        Route::post('/dealer-applications/{id}/reject', [\App\Http\Controllers\Admin\DealerApplicationAdminController::class, 'reject'])->name('dealer-applications.reject');

        Route::get('/dealer-orders', [\App\Http\Controllers\Admin\DealerOrderAdminController::class, 'index'])->name('dealer-orders.index');
        Route::get('/dealer-orders/{id}', [\App\Http\Controllers\Admin\DealerOrderAdminController::class, 'show'])->name('dealer-orders.show');
        Route::post('/dealer-orders/{id}/status', [\App\Http\Controllers\Admin\DealerOrderAdminController::class, 'updateStatus'])->name('dealer-orders.updateStatus');

        Route::get('/orders', [\App\Http\Controllers\Admin\AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{id}', [\App\Http\Controllers\Admin\AdminOrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{id}/status', [\App\Http\Controllers\Admin\AdminOrderController::class, 'updateStatus'])->name('orders.updateStatus');
    });
});
