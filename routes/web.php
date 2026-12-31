<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\SubCategoryController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\FrontendCartController;
use App\Http\Controllers\FrontendCheckoutController;
use App\Http\Controllers\FrontendProductController;
use App\Http\Controllers\SingleProductController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\UomMasterController;
use App\Http\Controllers\RateMasterController;
use App\Http\Controllers\IndexBannerController;
use App\Http\Controllers\OfferDetailController;
use App\Http\Controllers\OfferProductController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\StockInfoController;
use App\Http\Controllers\FrontendWishlistController;
use App\Http\Controllers\FrontendOrderController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\AdminPaymentController;
use App\Http\Controllers\AdminRefundController;
use App\Http\Controllers\AdminReturnController;
use App\Http\Controllers\OrderProcessController;
use App\Http\Controllers\AdminDeliveryController;
use App\Http\Controllers\AdminDeliveryChargeController;
use App\Http\Controllers\FrontendPageController;
use App\Http\Controllers\AdminPromoTileController;
use App\Http\Controllers\ProductBulkUploadController;
use App\Http\Controllers\ProductBulkUpdateController;
use App\Http\Controllers\AdminDashboardController;

Route::get('/', [FrontendController::class, 'index'])->name('frontend.home');
Route::get('/products', [FrontendProductController::class, 'index'])->name('frontend.products');
Route::get('/single-product', [SingleProductController::class, 'show'])->name('frontend.single_product');
Route::get('/cart', [FrontendCartController::class, 'index'])->name('frontend.cart');
Route::post('/cart/{cartId}/quantity', [FrontendCartController::class, 'updateQuantity'])->name('frontend.cart.update');
Route::post('/cart/{cartId}/remove', [FrontendCartController::class, 'remove'])->name('frontend.cart.remove');
Route::get('/checkout', [FrontendCheckoutController::class, 'index'])->name('frontend.checkout');
Route::get('/wishlist', [FrontendWishlistController::class, 'index'])->name('frontend.wishlist');
Route::get('/my-orders', [FrontendOrderController::class, 'index'])->name('frontend.orders.index');
Route::get('/my-orders/{orderId}', [FrontendOrderController::class, 'show'])->name('frontend.orders.show');
Route::post('/my-orders/{orderId}/cancel', [FrontendOrderController::class, 'cancel'])->name('frontend.orders.cancel');
Route::get('/my-orders/{orderId}/return', [FrontendOrderController::class, 'showReturnForm'])->name('frontend.orders.return');
Route::post('/my-orders/{orderId}/return', [FrontendOrderController::class, 'requestReturn'])->name('frontend.orders.return.store');
Route::post('/checkout/proceed', [FrontendCheckoutController::class, 'proceedToPayment'])->name('frontend.checkout.proceed');
Route::get('/payment', [FrontendCheckoutController::class, 'payment'])->name('frontend.payment');
Route::post('/payment/create-order', [FrontendCheckoutController::class, 'createRazorpayOrder'])->name('frontend.payment.create_order');
Route::post('/payment/verify', [FrontendCheckoutController::class, 'verifyRazorpayPayment'])->name('frontend.payment.verify');
Route::post('/payment/release', [FrontendCheckoutController::class, 'releasePendingPayment'])->name('frontend.payment.release');
Route::get('/register', [CustomerAuthController::class, 'register'])->name('frontend.register');
Route::post('/register', [CustomerAuthController::class, 'storeRegister'])->middleware('throttle:otp-send')->name('frontend.register.store');
Route::get('/login', [CustomerAuthController::class, 'login'])->name('frontend.login');
Route::post('/login', [CustomerAuthController::class, 'storeLogin'])->middleware('throttle:otp-send')->name('frontend.login.store');
Route::get('/login/otp', [CustomerAuthController::class, 'showLoginOtp'])->name('frontend.login.otp');
Route::post('/login/otp', [CustomerAuthController::class, 'verifyLoginOtp'])->middleware('throttle:otp-verify')->name('frontend.login.otp.verify');
Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('frontend.logout');
Route::get('/my-account', [CustomerAuthController::class, 'account'])->name('frontend.account');
Route::get('/register/otp', [CustomerAuthController::class, 'showRegisterOtp'])->name('frontend.register.otp');
Route::post('/register/otp', [CustomerAuthController::class, 'verifyRegisterOtp'])->middleware('throttle:otp-verify')->name('frontend.register.otp.verify');
Route::get('/add-address', [FrontendCheckoutController::class, 'showAddAddress'])->name('frontend.add_address');
Route::post('/add-address', [FrontendCheckoutController::class, 'storeAddress'])->name('frontend.add_address.store');

Route::get('/about-us', [FrontendPageController::class, 'aboutUs'])->name('frontend.about_us');
Route::get('/delivery-information', [FrontendPageController::class, 'deliveryInfo'])->name('frontend.delivery_info');
Route::get('/privacy-policy', [FrontendPageController::class, 'privacyPolicy'])->name('frontend.privacy_policy');
Route::get('/terms-conditions', [FrontendPageController::class, 'termsConditions'])->name('frontend.terms_conditions');
Route::get('/returns', [FrontendPageController::class, 'returns'])->name('frontend.returns');

// Optional compatibility for old template URLs
Route::redirect('/index.html', '/');
Route::redirect('/category.html', '/category');
Route::redirect('/product.html', '/product');
Route::redirect('/cart.html', '/cart');
Route::redirect('/checkout.html', '/checkout');
Route::redirect('/register.html', '/register');
Route::redirect('/login.html', '/login');

Route::prefix('admin')->name('admin.')->group(function () {

    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
    Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware('admin.auth')->group(function () {
        Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('categories/bulk-destroy', [CategoryController::class, 'bulkDestroy'])->name('categories.bulk-destroy');
        Route::resource('categories', CategoryController::class);
        Route::post('sub-categories/bulk-destroy', [SubCategoryController::class, 'bulkDestroy'])->name('sub-categories.bulk-destroy');
        Route::resource('sub-categories', SubCategoryController::class);
        Route::post('brands/bulk-destroy', [BrandController::class, 'bulkDestroy'])->name('brands.bulk-destroy');
        Route::resource('brands', BrandController::class);
        Route::post('customers/bulk-destroy', [CustomerController::class, 'bulkDestroy'])->name('customers.bulk-destroy');
        Route::resource('customers', CustomerController::class);
        Route::get('products/bulk-update', [ProductBulkUpdateController::class, 'index'])->name('products.bulk-update.index');
        Route::post('products/bulk-update/export', [ProductBulkUpdateController::class, 'export'])->name('products.bulk-update.export');
        Route::post('products/bulk-update/preview', [ProductBulkUpdateController::class, 'preview'])->name('products.bulk-update.preview');
        Route::post('products/bulk-update/commit', [ProductBulkUpdateController::class, 'commit'])->name('products.bulk-update.commit');
        Route::get('products/bulk-upload', [ProductBulkUploadController::class, 'index'])->name('products.bulk-upload.index');
        Route::get('products/bulk-upload/template', [ProductBulkUploadController::class, 'template'])->name('products.bulk-upload.template');
        Route::get('products/bulk-upload/preview-image', [ProductBulkUploadController::class, 'imagePreview'])->name('products.bulk-upload.preview-image');
        Route::post('products/bulk-upload/preview', [ProductBulkUploadController::class, 'preview'])->name('products.bulk-upload.preview');
        Route::post('products/bulk-upload/commit', [ProductBulkUploadController::class, 'commit'])->name('products.bulk-upload.commit');
        Route::post('products/bulk-destroy', [ProductController::class, 'bulkDestroy'])->name('products.bulk-destroy');
        Route::resource('products', ProductController::class);
        Route::get('product-images', [ProductImageController::class, 'index'])->name('product-images.index');
        Route::get('product-images/create', [ProductImageController::class, 'create'])->name('product-images.create');
        Route::post('product-images', [ProductImageController::class, 'store'])->name('product-images.store');
        Route::get('product-images/{productId}/edit', [ProductImageController::class, 'edit'])->name('product-images.edit');
        Route::put('product-images/{productId}', [ProductImageController::class, 'update'])->name('product-images.update');
        Route::delete('product-images/{productId}', [ProductImageController::class, 'destroy'])->name('product-images.destroy');
        Route::delete('product-images/{productId}/remove-image/{field}', [ProductImageController::class, 'removeImage'])->name('product-images.removeImage');
        Route::post('product-images/bulk-destroy', [ProductImageController::class, 'bulkDestroy'])->name('product-images.bulk-destroy');
        Route::post('index-banners/bulk-destroy', [IndexBannerController::class, 'bulkDestroy'])->name('index-banners.bulk-destroy');
        Route::resource('index-banners', IndexBannerController::class);
        Route::post('offer-details/bulk-destroy', [OfferDetailController::class, 'bulkDestroy'])->name('offer-details.bulk-destroy');
        Route::resource('offer-details', OfferDetailController::class);
        Route::post('offer-products/bulk-destroy', [OfferProductController::class, 'bulkDestroy'])->name('offer-products.bulk-destroy');
        Route::resource('offer-products', OfferProductController::class);
        Route::post('uom-masters/bulk-destroy', [UomMasterController::class, 'bulkDestroy'])->name('uom-masters.bulk-destroy');
        Route::resource('uom-masters', UomMasterController::class);
        Route::post('rate-masters/bulk-destroy', [RateMasterController::class, 'bulkDestroy'])->name('rate-masters.bulk-destroy');
        Route::resource('rate-masters', RateMasterController::class);
        Route::get('stock-infos', [StockInfoController::class, 'index'])->name('stock-infos.index');
        Route::get('stock-infos/create', [StockInfoController::class, 'create'])->name('stock-infos.create');
        Route::post('stock-infos', [StockInfoController::class, 'store'])->name('stock-infos.store');
        Route::get('selected-display', [RateMasterController::class, 'selectedDisplayIndex'])->name('selected-display.index');
        Route::get('selected-display/{productId}', [RateMasterController::class, 'selectedDisplayEdit'])->name('selected-display.edit');
        Route::post('selected-display/{productId}', [RateMasterController::class, 'selectedDisplayUpdate'])->name('selected-display.update');

        Route::resource('users', AdminUserController::class)->except(['destroy']);
        Route::patch('users/{id}/status', [AdminUserController::class, 'toggleStatus'])->name('users.status');
        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/pending-reservations', [AdminOrderController::class, 'pendingReservations'])->name('orders.pending-reservations');
        Route::get('orders/pending-reservations/table', [AdminOrderController::class, 'pendingReservationsTable'])->name('orders.pending-reservations.table');
        Route::post('orders/{orderId}/release-reservation', [AdminOrderController::class, 'releasePendingReservation'])->name('orders.release-reservation');
        Route::post('orders/{orderId}/approve-cancellation', [AdminOrderController::class, 'approveCancellation'])->name('orders.approve-cancellation');
        Route::get('returns', [AdminReturnController::class, 'index'])->name('returns.index');
        Route::get('returns/{returnId}', [AdminReturnController::class, 'show'])->name('returns.show');
        Route::get('returns/{returnId}/process', [AdminReturnController::class, 'process'])->name('returns.process');
        Route::post('returns/{returnId}/process', [AdminReturnController::class, 'update'])->name('returns.update');
        Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{paymentId}', [AdminPaymentController::class, 'show'])->name('payments.show');
        Route::get('refunds', [AdminRefundController::class, 'index'])->name('refunds.index');
        Route::get('refunds/{refundId}', [AdminRefundController::class, 'show'])->name('refunds.show');
        Route::get('orders/{id}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{orderId}/process', [OrderProcessController::class, 'adminShow'])->name('orders.process.show');
        Route::post('orders/{orderId}/process', [OrderProcessController::class, 'adminUpdate'])->name('orders.process.update');

        // Delivery Management
        Route::get('deliveries', [AdminDeliveryController::class, 'dashboard'])->name('deliveries.dashboard');
        Route::get('deliveries/unassigned', [AdminDeliveryController::class, 'unassigned'])->name('deliveries.unassigned');
        Route::get('deliveries/{orderId}/assign', [AdminDeliveryController::class, 'assign'])->name('deliveries.assign');
        Route::post('deliveries/{orderId}/assign', [AdminDeliveryController::class, 'assignStore'])->name('deliveries.assign.store');
        Route::get('deliveries/active', [AdminDeliveryController::class, 'active'])->name('deliveries.active');
        Route::get('deliveries/history', [AdminDeliveryController::class, 'history'])->name('deliveries.history');
        Route::get('deliveries/{deliveryId}', [AdminDeliveryController::class, 'show'])->name('deliveries.show');
        Route::post('deliveries/{deliveryId}/status', [AdminDeliveryController::class, 'updateStatus'])->name('deliveries.update-status');

        // Delivery Persons
        Route::get('delivery-persons', [AdminDeliveryController::class, 'personsIndex'])->name('deliveries.persons.index');
        Route::get('delivery-persons/create', [AdminDeliveryController::class, 'personsCreate'])->name('deliveries.persons.create');
        Route::post('delivery-persons', [AdminDeliveryController::class, 'personsStore'])->name('deliveries.persons.store');
        Route::get('delivery-persons/{id}', [AdminDeliveryController::class, 'personsShow'])->name('deliveries.persons.show');
        Route::get('delivery-persons/{id}/edit', [AdminDeliveryController::class, 'personsEdit'])->name('deliveries.persons.edit');
        Route::put('delivery-persons/{id}', [AdminDeliveryController::class, 'personsUpdate'])->name('deliveries.persons.update');

        Route::get('delivery-charges', [AdminDeliveryChargeController::class, 'index'])->name('delivery-charges.index');
        Route::post('delivery-charges', [AdminDeliveryChargeController::class, 'store'])->name('delivery-charges.store');

        // Promo Tiles
        Route::get('promo-tiles', [AdminPromoTileController::class, 'index'])->name('promo-tiles.index');
        Route::get('promo-tiles/create', [AdminPromoTileController::class, 'create'])->name('promo-tiles.create');
        Route::post('promo-tiles', [AdminPromoTileController::class, 'store'])->name('promo-tiles.store');
        Route::get('promo-tiles/{promoTile}/edit', [AdminPromoTileController::class, 'edit'])->name('promo-tiles.edit');
        Route::put('promo-tiles/{promoTile}', [AdminPromoTileController::class, 'update'])->name('promo-tiles.update');
        Route::delete('promo-tiles/{promoTile}', [AdminPromoTileController::class, 'destroy'])->name('promo-tiles.destroy');
        Route::post('promo-tiles/bulk-destroy', [AdminPromoTileController::class, 'bulkDestroy'])->name('promo-tiles.bulk-destroy');
        Route::get('promo-tiles/{promoTile}/products', [AdminPromoTileController::class, 'products'])->name('promo-tiles.products');
        Route::post('promo-tiles/{promoTile}/products', [AdminPromoTileController::class, 'storeProduct'])->name('promo-tiles.products.store');
        Route::delete('promo-tiles/{promoTile}/products/{productId}', [AdminPromoTileController::class, 'destroyProduct'])->name('promo-tiles.products.destroy');
    });
});





