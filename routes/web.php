<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('lang/change', [App\Http\Controllers\LangController::class, 'change'])->name('changeLang');
Route::post('setToken', [App\Http\Controllers\Auth\AjaxController::class, 'setToken'])->name('setToken');
Route::post('setTokenEmployee', [App\Http\Controllers\Auth\AjaxController::class, 'setTokenEmployee'])->name('setTokenEmployee');
Route::post('setSubcriptionFlag', [App\Http\Controllers\Auth\AjaxController::class, 'setSubcriptionFlag'])->name('setSubcriptionFlag');

Route::get('register', function () {
    return view('auth.register');
})->name('register');
Route::get('register/phone', function () {
    return view('auth.phone_register');
})->name('register.phone');

Route::get('subscription-plan', [App\Http\Controllers\SubscriptionController::class, 'show'])->name('subscription-plan.show');
Route::get('subscription-plan/checkout/{id}', [App\Http\Controllers\SubscriptionController::class, 'checkout'])->name('subscription-plans.checkout');
Route::post('payment-proccessing', [App\Http\Controllers\SubscriptionController::class, 'orderProccessing'])->name('payment-proccessing');
Route::get('pay-subscription', [App\Http\Controllers\SubscriptionController::class, 'proccesstopay'])->name('pay-subscription');
Route::post('order-complete', [App\Http\Controllers\SubscriptionController::class, 'orderComplete'])->name('order-complete');
Route::post('process-stripe', [App\Http\Controllers\SubscriptionController::class, 'processStripePayment'])->name('process-stripe');
Route::post('process-paypal', [App\Http\Controllers\SubscriptionController::class, 'processPaypalPayment'])->name('process-paypal');
Route::post('razorpaypayment', [App\Http\Controllers\SubscriptionController::class, 'razorpaypayment'])->name('razorpaypayment');
Route::post('process-mercadopago', [App\Http\Controllers\SubscriptionController::class, 'processMercadoPagoPayment'])->name('process-mercadopago');
Route::get('success', [App\Http\Controllers\SubscriptionController::class, 'success'])->name('success');
Route::get('failed', [App\Http\Controllers\SubscriptionController::class, 'failed'])->name('failed');
Route::get('notify', [App\Http\Controllers\SubscriptionController::class, 'notify'])->name('notify');
Route::get('cart/mtnmomo', [App\Http\Controllers\SubscriptionController::class, 'mtnmomo'])->name('payment.mtnmomo');
Route::post('cart/mtnmomo/request', [App\Http\Controllers\SubscriptionController::class, 'mtnmomoRequestPayment'])->name('payment.mtnmomo.request');
Route::post('cart/mtnmomo/check', [App\Http\Controllers\SubscriptionController::class, 'mtnmomoCheckStatus'])->name('payment.mtnmomo.check');

// Secure payment broker (ported from foodie-web): gateway secrets stay
// server-side and every payment is verified server-side before the
// subscription is activated.
Route::get('payments/config', [App\Http\Controllers\SecurePaymentController::class, 'config'])->name('payments.config');
Route::post('payments/razorpay/order', [App\Http\Controllers\SecurePaymentController::class, 'razorpayOrder'])->name('payments.razorpay.order');
Route::post('payments/razorpay/verify', [App\Http\Controllers\SecurePaymentController::class, 'razorpayVerify'])->name('payments.razorpay.verify');
Route::post('payments/stripe/session', [App\Http\Controllers\SecurePaymentController::class, 'stripeSession'])->name('payments.stripe.session');
Route::get('payments/stripe/return', [App\Http\Controllers\SecurePaymentController::class, 'stripeReturn'])->name('payments.stripe.return');
Route::post('payments/paypal/order', [App\Http\Controllers\SecurePaymentController::class, 'paypalOrder'])->name('payments.paypal.order');
Route::get('payments/paypal/return', [App\Http\Controllers\SecurePaymentController::class, 'paypalReturn'])->name('payments.paypal.return');
Route::post('payments/paystack/init', [App\Http\Controllers\SecurePaymentController::class, 'paystackInit'])->name('payments.paystack.init');
Route::get('payments/paystack/return', [App\Http\Controllers\SecurePaymentController::class, 'paystackReturn'])->name('payments.paystack.return');
Route::post('payments/flutterwave/init', [App\Http\Controllers\SecurePaymentController::class, 'flutterwaveInit'])->name('payments.flutterwave.init');
Route::get('payments/flutterwave/return', [App\Http\Controllers\SecurePaymentController::class, 'flutterwaveReturn'])->name('payments.flutterwave.return');
Route::post('payments/mercadopago/init', [App\Http\Controllers\SecurePaymentController::class, 'mercadopagoInit'])->name('payments.mercadopago.init');
Route::get('payments/mercadopago/return', [App\Http\Controllers\SecurePaymentController::class, 'mercadopagoReturn'])->name('payments.mercadopago.return');
Route::post('payments/xendit/init', [App\Http\Controllers\SecurePaymentController::class, 'xenditInit'])->name('payments.xendit.init');
Route::get('payments/xendit/return', [App\Http\Controllers\SecurePaymentController::class, 'xenditReturn'])->name('payments.xendit.return');
Route::post('payments/paymongo/init', [App\Http\Controllers\SecurePaymentController::class, 'paymongoInit'])->name('payments.paymongo.init');
Route::get('payments/paymongo/return', [App\Http\Controllers\SecurePaymentController::class, 'paymongoReturn'])->name('payments.paymongo.return');
Route::post('payments/midtrans/init', [App\Http\Controllers\SecurePaymentController::class, 'midtransInit'])->name('payments.midtrans.init');
Route::get('payments/midtrans/return', [App\Http\Controllers\SecurePaymentController::class, 'midtransReturn'])->name('payments.midtrans.return');
Route::post('payments/cashfree/init', [App\Http\Controllers\SecurePaymentController::class, 'cashfreeInit'])->name('payments.cashfree.init');
Route::get('payments/cashfree/return', [App\Http\Controllers\SecurePaymentController::class, 'cashfreeReturn'])->name('payments.cashfree.return');
Route::post('payments/instamojo/init', [App\Http\Controllers\SecurePaymentController::class, 'instamojoInit'])->name('payments.instamojo.init');
Route::get('payments/instamojo/return', [App\Http\Controllers\SecurePaymentController::class, 'instamojoReturn'])->name('payments.instamojo.return');
Route::post('payments/foloosi/init', [App\Http\Controllers\SecurePaymentController::class, 'foloosiInit'])->name('payments.foloosi.init');
Route::get('payments/foloosi/return', [App\Http\Controllers\SecurePaymentController::class, 'foloosiReturn'])->name('payments.foloosi.return');
Route::post('payments/orangepay/init', [App\Http\Controllers\SecurePaymentController::class, 'orangepayInit'])->name('payments.orangepay.init');
Route::get('payments/orangepay/return', [App\Http\Controllers\SecurePaymentController::class, 'orangepayReturn'])->name('payments.orangepay.return');
Route::post('payments/phonepe/init', [App\Http\Controllers\SecurePaymentController::class, 'phonepeInit'])->name('payments.phonepe.init');
Route::get('payments/phonepe/return', [App\Http\Controllers\SecurePaymentController::class, 'phonepeReturn'])->name('payments.phonepe.return');
Route::post('payments/payfast/init', [App\Http\Controllers\SecurePaymentController::class, 'payfastInit'])->name('payments.payfast.init');
Route::any('payments/payfast/return', [App\Http\Controllers\SecurePaymentController::class, 'payfastReturn'])->name('payments.payfast.return');
Route::post('payments/mtnmomo/init', [App\Http\Controllers\SecurePaymentController::class, 'mtnmomoInit'])->name('payments.mtnmomo.init');
Route::post('payments/mtnmomo/status', [App\Http\Controllers\SecurePaymentController::class, 'mtnmomoStatus'])->name('payments.mtnmomo.status');

Auth::routes();
Route::get('forgot-password', [App\Http\Controllers\Auth\LoginController::class, 'forgotPassword'])->name('forgot-password');
Route::post('store-firebase-service', [App\Http\Controllers\HomeController::class, 'storeFirebaseService'])->name('store-firebase-service');

Route::middleware(['check.subscription'])->group(function () {
    Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
    Route::get('my-subscription/show/{id}', [App\Http\Controllers\MySubscriptionsController::class, 'show'])->name('my-subscription.show');
    Route::get('/dashboard', [App\Http\Controllers\HomeController::class, 'index'])->name('dashboard');
    Route::get('my-subscriptions', [App\Http\Controllers\MySubscriptionsController::class, 'index'])->name('my-subscriptions');
    Route::get('/users/profile', [App\Http\Controllers\UserController::class, 'profile'])->name('user.profile');
    Route::redirect('/restaurant', '/stores')->name('restaurant');
    Route::get('/stores', [App\Http\Controllers\UserController::class, 'stores'])->name('stores');
    Route::get('/stores/create', [App\Http\Controllers\UserController::class, 'storeCreate'])->name('stores.create');
    Route::get('/stores/edit', [App\Http\Controllers\UserController::class, 'storeEdit'])->name('stores.edit');
    // Multi-store: the server reserves the slot (Admin store limit, per-author
    // lock) and creates the skeleton document the create form then fills in.
    Route::post('/stores', [App\Http\Controllers\StoreController::class, 'store'])->name('stores.store');
    Route::get('/foods', [App\Http\Controllers\FoodController::class, 'index'])->name('foods');
    Route::get('/foods/edit/{id}', [App\Http\Controllers\FoodController::class, 'edit'])->name('foods.edit');
    Route::get('/foods/create', [App\Http\Controllers\FoodController::class, 'create'])->name('foods.create');
    Route::any('/foods-global', [App\Http\Controllers\FoodController::class, 'global'])->name('foods.global');
    Route::get('/orders', [App\Http\Controllers\OrderController::class, 'index'])->name('orders');
    Route::get('/orders/edit/{id}', [App\Http\Controllers\OrderController::class, 'edit'])->name('orders.edit');
    Route::get('/placedOrders', [App\Http\Controllers\OrderController::class, 'placedOrders'])->name('placedOrders');
    Route::get('/acceptedOrders', [App\Http\Controllers\OrderController::class, 'acceptedOrders'])->name('acceptedOrders');
    Route::get('/rejectedOrders', [App\Http\Controllers\OrderController::class, 'rejectedOrders'])->name('rejectedOrders');
    Route::get('/payments', [App\Http\Controllers\PayoutsController::class, 'index'])->name('payments');
    Route::get('/payments/create', [App\Http\Controllers\PayoutsController::class, 'create'])->name('payments.create');
    Route::get('/payments/edit/{id}', [App\Http\Controllers\PaymentController::class, 'edit'])->name('payments.edit');
    Route::get('/earnings', [App\Http\Controllers\EarningController::class, 'index'])->name('earnings');
    Route::get('/earnings/edit/{id}', [App\Http\Controllers\EarningController::class, 'edit'])->name('earnings.edit');
    Route::get('/coupons', [App\Http\Controllers\CouponController::class, 'index'])->name('coupons');
    Route::get('/coupons/edit/{id}', [App\Http\Controllers\CouponController::class, 'edit'])->name('coupons.edit');
    Route::get('/coupons/create', [App\Http\Controllers\CouponController::class, 'create'])->name('coupons.create');
    Route::post('order-status-notification', [App\Http\Controllers\OrderController::class, 'sendNotification'])->name('order-status-notification');
    Route::get('/orders/print/{id}', [App\Http\Controllers\OrderController::class, 'orderprint'])->name('vendors.orderprint');
    Route::get('/wallettransaction', [App\Http\Controllers\TransactionController::class, 'index'])->name('wallettransaction.index');
    Route::post('send-email', [App\Http\Controllers\SendEmailController::class, 'sendMail'])->name('sendMail');
    Route::get('document-list', [App\Http\Controllers\DocumentController::class, 'DocumentList'])->name('vendors.document');
    Route::get('document/upload/{id}', [App\Http\Controllers\DocumentController::class, 'DocumentUpload'])->name('document.upload');
    Route::get('withdraw-method', [App\Http\Controllers\WithdrawMethodController::class, 'index'])->name('withdraw-method');
    Route::get('withdraw-method/add', [App\Http\Controllers\WithdrawMethodController::class, 'create'])->name('withdraw-method.create');
    Route::get('advertisements', [App\Http\Controllers\AdvertisementsController::class, 'index'])->name('advertisements');
    Route::get('/advertisements/pending', [App\Http\Controllers\AdvertisementsController::class, 'index'])->name('advertisements.pending');
    Route::get('/advertisements/create', [App\Http\Controllers\AdvertisementsController::class, 'create'])->name('advertisements.create');
    Route::get('/advertisements/edit/{id}', [App\Http\Controllers\AdvertisementsController::class, 'edit'])->name('advertisements.edit');
    Route::get('/advertisements/view/{id}', [App\Http\Controllers\AdvertisementsController::class, 'view'])->name('advertisements.view');
    Route::get('/advertisement/chat/{id}', [App\Http\Controllers\AdvertisementsController::class, 'chat'])->name('advertisement.chat');
    Route::get('deliveryman', [App\Http\Controllers\DeliverymanController::class, 'index'])->name('deliveryman');
    Route::get('deliveryman/create', [App\Http\Controllers\DeliverymanController::class, 'create'])->name('deliveryman.create');
    Route::get('deliveryman/edit/{id}', [App\Http\Controllers\DeliverymanController::class, 'edit'])->name('deliveryman.edit');
    Route::get('point-of-sale', [App\Http\Controllers\POSController::class, 'pointOfSale'])->name('point.of.sale');
    Route::get('pos-orders', [App\Http\Controllers\POSController::class, 'posOrder'])->name('pos.order');
    Route::any('add-to-cart', [App\Http\Controllers\ProductController::class, 'addToCart'])->name('add-to-cart');
    Route::any('cart-remove/{index}', [App\Http\Controllers\ProductController::class, 'remove'])->name('cart.remove');
    Route::any('cart-update', [App\Http\Controllers\ProductController::class, 'update'])->name('cart.update');
    Route::post('/clear-cart', function () {
        session()->forget('cart');
        return response()->json(['success' => true]);
    })->name('clear.cart');
    Route::get('/get-session-cart', function () {
        return response()->json(session('cart', []));
    });
   
    Route::get('role', [App\Http\Controllers\RoleController::class, 'index'])->name('role.index');
    Route::get('role/save', [App\Http\Controllers\RoleController::class, 'create'])->name('role.create');
    Route::get('role/delete/{id}', [App\Http\Controllers\RoleController::class, 'delete'])->name('role.delete');
    Route::get('role/edit/{id}', [App\Http\Controllers\RoleController::class, 'edit'])->name('role.edit');

    Route::get('employees', [App\Http\Controllers\EmployeeController::class, 'index'])->name('employee.index');
    Route::get('employee/create', [App\Http\Controllers\EmployeeController::class, 'create'])->name('employees.create');
    Route::get('employee/edit/{id}', [App\Http\Controllers\EmployeeController::class, 'edit'])->name('employees.edit');

    /*
    |--------------------------------------------------------------------------
    | ERP Supply Chain & Procurement
    |--------------------------------------------------------------------------
    | Controllers add the `auth` + `procurement.access` middleware themselves
    | (same convention as the other feature controllers), which resolves the
    | current vendor store and enforces the "Manage Procurement" permission.
    */
    Route::name('procurement.')->prefix('procurement')->group(function () {
        Route::get('/', [App\Http\Controllers\Procurement\DashboardController::class, 'index'])->name('dashboard');
        Route::get('reports', [App\Http\Controllers\Procurement\DashboardController::class, 'reports'])->name('reports');

        // Suppliers
        Route::get('suppliers', [App\Http\Controllers\Procurement\SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('suppliers/create', [App\Http\Controllers\Procurement\SupplierController::class, 'create'])->name('suppliers.create');
        Route::post('suppliers', [App\Http\Controllers\Procurement\SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('suppliers/{id}/edit', [App\Http\Controllers\Procurement\SupplierController::class, 'edit'])->name('suppliers.edit');
        Route::put('suppliers/{id}', [App\Http\Controllers\Procurement\SupplierController::class, 'update'])->name('suppliers.update');
        Route::delete('suppliers/{id}', [App\Http\Controllers\Procurement\SupplierController::class, 'destroy'])->name('suppliers.destroy');

        // Purchase orders
        Route::get('orders', [App\Http\Controllers\Procurement\PurchaseOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/create', [App\Http\Controllers\Procurement\PurchaseOrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [App\Http\Controllers\Procurement\PurchaseOrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{id}', [App\Http\Controllers\Procurement\PurchaseOrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{id}/edit', [App\Http\Controllers\Procurement\PurchaseOrderController::class, 'edit'])->name('orders.edit');
        Route::put('orders/{id}', [App\Http\Controllers\Procurement\PurchaseOrderController::class, 'update'])->name('orders.update');
        Route::patch('orders/{id}/status', [App\Http\Controllers\Procurement\PurchaseOrderController::class, 'status'])->name('orders.status');
        Route::delete('orders/{id}', [App\Http\Controllers\Procurement\PurchaseOrderController::class, 'destroy'])->name('orders.destroy');

        // Procurement requests
        Route::get('requests', [App\Http\Controllers\Procurement\ProcurementRequestController::class, 'index'])->name('requests.index');
        Route::get('requests/create', [App\Http\Controllers\Procurement\ProcurementRequestController::class, 'create'])->name('requests.create');
        Route::post('requests', [App\Http\Controllers\Procurement\ProcurementRequestController::class, 'store'])->name('requests.store');
        Route::patch('requests/{id}/status', [App\Http\Controllers\Procurement\ProcurementRequestController::class, 'status'])->name('requests.status');
        Route::delete('requests/{id}', [App\Http\Controllers\Procurement\ProcurementRequestController::class, 'destroy'])->name('requests.destroy');

        // Supplier quotations
        Route::get('quotations', [App\Http\Controllers\Procurement\QuotationController::class, 'index'])->name('quotations.index');
        Route::get('quotations/create', [App\Http\Controllers\Procurement\QuotationController::class, 'create'])->name('quotations.create');
        Route::post('quotations', [App\Http\Controllers\Procurement\QuotationController::class, 'store'])->name('quotations.store');
        Route::get('quotations/{id}', [App\Http\Controllers\Procurement\QuotationController::class, 'show'])->name('quotations.show');
        Route::patch('quotations/{id}/status', [App\Http\Controllers\Procurement\QuotationController::class, 'status'])->name('quotations.status');
        Route::get('quotations/{id}/convert', [App\Http\Controllers\Procurement\QuotationController::class, 'convert'])->name('quotations.convert');
        Route::delete('quotations/{id}', [App\Http\Controllers\Procurement\QuotationController::class, 'destroy'])->name('quotations.destroy');

        // Inventory receiving
        Route::get('receipts', [App\Http\Controllers\Procurement\ReceivingController::class, 'index'])->name('receipts.index');
        Route::post('receipts', [App\Http\Controllers\Procurement\ReceivingController::class, 'store'])->name('receipts.store');
        Route::get('receipts/{id}', [App\Http\Controllers\Procurement\ReceivingController::class, 'show'])->name('receipts.show');
        Route::post('receipts/{id}/sync-stock', [App\Http\Controllers\Procurement\ReceivingController::class, 'syncStock'])->name('receipts.sync');
    });

    /*
    |--------------------------------------------------------------------------
    | Customer ↔ vendor chat (shared chat tables live in the Website Panel DB)
    |--------------------------------------------------------------------------
    | The controller adds `auth` itself (project convention); every conversation
    | lookup is additionally scoped to the current vendor store. Note the
    | `data/conversations` route is declared before `{id}` so it never gets
    | swallowed by the parameterised GET.
    */
    Route::name('messages.')->prefix('messages')->group(function () {
        Route::get('/', [App\Http\Controllers\MessagesController::class, 'index'])->name('index');
        Route::get('data/conversations', [App\Http\Controllers\MessagesController::class, 'conversations'])->name('conversations');
        Route::get('{id}', [App\Http\Controllers\MessagesController::class, 'show'])->name('show');
        Route::get('{id}/messages', [App\Http\Controllers\MessagesController::class, 'messages'])->name('messages');
        Route::post('{id}/messages', [App\Http\Controllers\MessagesController::class, 'send'])->middleware('throttle:30,1')->name('send');
        Route::post('{id}/read', [App\Http\Controllers\MessagesController::class, 'markRead'])->name('read');
    });

});

Route::middleware(['auth'])->group(function () {
    Route::get('/geocoding/search', [App\Http\Controllers\GeocodingController::class, 'search'])->name('geocoding.search');
    Route::get('/geocoding/reverse', [App\Http\Controllers\GeocodingController::class, 'reverse'])->name('geocoding.reverse');
});

Route::middleware(['auth'])->group(function () {
    Route::post('/product-store/attach', [App\Http\Controllers\ProductStoreController::class, 'attach']);
    Route::post('/product-store/detach', [App\Http\Controllers\ProductStoreController::class, 'detach']);
    Route::get('/product-store/by-product/{productId}', [App\Http\Controllers\ProductStoreController::class, 'byProduct']);
});
