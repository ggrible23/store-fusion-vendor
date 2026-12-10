<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title id="app_name"><?php echo @$_COOKIE['meta_title']; ?></title>
    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">
    <!-- Styles -->
    <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') . '?v=' . @filemtime(public_path('assets/plugins/bootstrap/css/bootstrap.min.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/style.css') . '?v=' . @filemtime(public_path('css/style.css')) }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.materialdesignicons.com/7.2.96/css/materialdesignicons.min.css">
    @include('layouts.brandvars')
    <link href="{{ asset('assets/plugins/select2/dist/css/select2.min.css') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/css/select2.min.css')) }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap"rel="stylesheet">
    <!-- @yield('style') -->
</head>

<body>

    <div class="page-wrapper pl-0 p-5 ec-checkout" style="margin-left:0">

        <div class="subscription-checkout">

            <div class="container position-relative">

                {{-- Standard panel loader (same markup as layouts/app.blade.php): brand spinner + app name --}}
<div id="data-table_processing" class="page-overlay" style="display:none;">
    <div class="ec-loader-box">
        <span class="ec-spinner" role="status" aria-label="Loading"></span>
        <span class="ec-spinner-label" id="ec-loader-text">{{ $_COOKIE['application_name'] ?? config('app.name') }}</span>
    </div>
</div>
                @if(session('payment_error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="feather-alert-circle mr-2"></i>
                        <strong>{{ trans('lang.payment_error') }}</strong> 
                        {{ session('payment_error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    @php session()->forget('payment_error'); @endphp
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>{{ trans('lang.error') }}!</strong> {{ session('error') }}
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    @php session()->forget('error'); @endphp
                @endif

                <div class="subscription-section">
                    <div class="subscription-section-inner">
                        <div class="card border ec-checkout-card">
                            <div class="ec-checkout-head">
                                <a href="{{ route('subscription-plan.show') }}" title="{{ trans('lang.back') }}"><span class="mdi mdi-arrow-left"></span></a>
                                <h6 class="text-dark-2 mb-0">{{ trans('lang.shift_to_plan') }}</h6>
                            </div>
                            <div class="card-body ec-checkout-body">
                                <div class="row" id="plan-details"></div>
                                <div class="pay-method-section pt-4">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pay-head-row">
                                        <h6 class="text-dark-2 h6 mb-0 pln-pay-title">{{ trans('lang.pay_via_online') }}</h6>
                                        <span class="pay-secure-badge"><i class="mdi mdi-shield-check-outline"></i> {{ trans('lang.secure') }}</span>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-4 d-none" id="wallet_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/wallet_icon_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <h6 class="text-dark-2 h6 mb-0">{{ trans('lang.my_wallet') }} <b class="ml-2">(<span id="wallet_amount"></span>)</b></h6>
                                                    <input type="radio" id="wallet" name="payment_method" value="wallet" checked=""> 
                                                    <label class="control-label mb-0" for="wallet"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="user_wallet_amount">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="paypal_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/paypal_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="paypal" name="payment_method"
                                                        value="paypal">
                                                    {{ trans('lang.pay_pal') }} <label class="control-label mb-0" for="paypal"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="ispaypalSandboxEnabled">
                                                    <input type="hidden" id="paypalKey">
                                                    <input type="hidden" id="paypalSecret">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="stripe_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/stripe_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="stripe" name="payment_method"
                                                        value="stripe">
                                                    {{ trans('lang.stripe') }} <label class="control-label mb-0" for="stripe"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="isStripeSandboxEnabled">
                                                    <input type="hidden" id="stripeKey">
                                                    <input type="hidden" id="stripeSecret">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="paystack_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/paystack_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="paystack" name="payment_method"
                                                        value="paystack">
                                                    {{ trans('lang.pay_stack') }} <label class="control-label mb-0" for="paystack"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="paystack_isEnabled">
                                                    <input type="hidden" id="paystack_isSandbox">
                                                    <input type="hidden" id="paystack_public_key">
                                                    <input type="hidden" id="paystack_secret_key">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="razorpay_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/razorpay_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="razorpay" name="payment_method"
                                                        value="razorpay">
                                                    {{ trans('lang.razorpay') }} <label class="control-label mb-0" for="razorpay"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="isEnabled">
                                                    <input type="hidden" id="isSandboxEnabled">
                                                    <input type="hidden" id="razorpayKey">
                                                    <input type="hidden" id="razorpaySecret">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="payfast_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/payfast_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="payfast" name="payment_method"
                                                        value="payfast">
                                                    {{ trans('lang.pay_fast') }} <label class="control-label mb-0" for="payfast"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="payfast_isEnabled">
                                                    <input type="hidden" id="payfast_isSandbox">
                                                    <input type="hidden" id="payfast_merchant_key">
                                                    <input type="hidden" id="payfast_merchant_id">
                                                    <input type="hidden" id="payfast_notify_url">
                                                    <input type="hidden" id="payfast_return_url">
                                                    <input type="hidden" id="payfast_cancel_url">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="mercadopago_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/mercado_pago_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="mercadopago" name="payment_method"
                                                        value="mercadopago">
                                                    {{ trans('lang.mercadopago') }} <label class="control-label mb-0"
                                                        for="mercadopago"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="mercadopago_isEnabled">
                                                    <input type="hidden" id="mercadopago_isSandbox">
                                                    <input type="hidden" id="mercadopago_public_key">
                                                    <input type="hidden" id="mercadopago_access_token">
                                                    <input type="hidden" id="title">
                                                    <input type="hidden" id="quantity">
                                                    <input type="hidden" id="unit_price">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="flutterWave_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/flutterwave_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="flutterwave" name="payment_method"
                                                        value="flutterwave">
                                                    {{ trans('lang.flutter_wave') }} <label class="control-label mb-0"
                                                        for="flutterwave"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="flutterWave_isEnabled">
                                                    <input type="hidden" id="flutterWave_isSandbox">
                                                    <input type="hidden" id="flutterWave_encryption_key">
                                                    <input type="hidden" id="flutterWave_public_key">
                                                    <input type="hidden" id="flutterWave_secret_key">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="paytm_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/paytm_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="paytm" name="payment_method"
                                                        value="paytm">
                                                    {{ trans('lang.paytm') }} <label class="control-label mb-0" for="paytm"></label>
                                                </div>
                                                <div class="input-box">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="midtrans_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/mindtrans_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="midtrans" name="payment_method"
                                                        value="midtrans">
                                                    {{ trans('lang.midtrans') }} <label class="control-label mb-0" for="midtrans"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="midtrans_enable">
                                                    <input type="hidden" id="midtrans_serverKey">
                                                    <input type="hidden" id="midtrans_image">
                                                    <input type="hidden" id="midtrans_isSandbox">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="orangepay_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/orangemoney_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="orangepay" name="payment_method"
                                                        value="orangepay">
                                                    {{ trans('lang.orangepay') }} <label class="control-label mb-0"
                                                        for="orangepay"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="orangepay_auth">
                                                    <input type="hidden" id="orangepay_clientId">
                                                    <input type="hidden" id="orangepay_clientSecret">
                                                    <input type="hidden" id="orangepay_image">
                                                    <input type="hidden" id="orangepay_isSandbox">
                                                    <input type="hidden" id="orangepay_merchantKey">
                                                    <input type="hidden" id="orangepay_cancelUrl">
                                                    <input type="hidden" id="orangepay_notifyUrl">
                                                    <input type="hidden" id="orangepay_returnUrl">
                                                    <input type="hidden" id="orangepay_enable">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="xendit_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/xendit_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="xendit" name="payment_method"
                                                        value="xendit">
                                                    {{ trans('lang.xendit') }} <label class="control-label mb-0" for="xendit"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="xendit_enable">
                                                    <input type="hidden" id="xendit_apiKey">
                                                    <input type="hidden" id="xendit_image">
                                                    <input type="hidden" id="xendit_isSandbox">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="phonepe_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/phonepe_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="phonepe" name="payment_method"
                                                        value="phonepe">
                                                    {{ trans('lang.phonepe') }} <label class="control-label mb-0" for="phonepe"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="phonepe_enable">
                                                    <input type="hidden" id="phonepe_isSandbox">
                                                    <input type="hidden" id="phonepe_clientId">
                                                    <input type="hidden" id="phonepe_clientSecret">
                                                    <input type="hidden" id="phonepe_merchantId">
                                                    <input type="hidden" id="phonepe_flowId">
                                                    <input type="hidden" id="phonepe_saltKey">
                                                    <input type="hidden" id="phonepe_saltIndex" value="1">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="cashfree_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/cashfree_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="cashfree" name="payment_method"
                                                        value="cashfree">
                                                    {{ trans('lang.Cashfree') }} <label class="control-label mb-0" for="cashfree"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="cashfree_isSandbox">
                                                    <input type="hidden" id="cashfree_clientId">
                                                    <input type="hidden" id="cashfree_clientSecret">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="instamojo_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/instamojo_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="instamojo" name="payment_method"
                                                        value="instamojo">
                                                    {{ trans('lang.Instamojo') }} <label class="control-label mb-0" for="instamojo"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="instamojo_isEnabled">
                                                    <input type="hidden" id="instamojo_isSandbox">
                                                    <input type="hidden" id="instamojo_clientId">
                                                    <input type="hidden" id="instamojo_clientSecret">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="paymongo_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/paymongo_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="paymongo" name="payment_method"
                                                        value="paymongo">
                                                    {{ trans('lang.PayMongo') }} <label class="control-label mb-0" for="paymongo"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="paymongo_enable">
                                                    <input type="hidden" id="paymongo_isSandbox">
                                                    <input type="hidden" id="paymongo_secret_key">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="foloosi_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/foloosi_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="foloosi" name="payment_method"
                                                        value="foloosi">
                                                    {{ trans('lang.Foloosi') }} <label class="control-label mb-0" for="foloosi"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="foloosi_enable">
                                                    <input type="hidden" id="foloosi_isSandbox">
                                                    <input type="hidden" id="foloosi_merchantKey">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-4 d-none" id="mtnmomo_box">
                                            <div class="pay-method-box d-flex align-items-center">
                                                <div class="pay-method-icon">
                                                    <img src="{{ asset('images/mtnmomo_ic.png') }}">
                                                </div>
                                                <div class="form-check">
                                                    <input type="radio" id="mtnmomo" name="payment_method"
                                                        value="mtnmomo">
                                                    {{ trans('lang.MTN_MoMo') }} <label class="control-label mb-0" for="mtnmomo"></label>
                                                </div>
                                                <div class="input-box">
                                                    <input type="hidden" id="mtnmomo_enable">
                                                    <input type="hidden" id="mtnmomo_isSandbox">
                                                    <input type="hidden" id="mtnmomo_primaryKey">
                                                    <input type="hidden" id="mtnmomo_callback">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <div class="pay-trust">
                                <span><i class="mdi mdi-shield-check-outline"></i> {{ trans('lang.pci_compliant') }}</span>
                                <span><i class="mdi mdi-lock-outline"></i> {{ trans('lang.ssl_secured') }}</span>
                                <span><i class="mdi mdi-check-decagram-outline"></i> {{ trans('lang.encrypted_payment') }}</span>
                            </div>

                            <div class="card-footer border-top ec-checkout-foot">
                                <div class="d-flex align-items-center justify-content-between w-100">
                                    <h6 class="text-dark-2 h6 mb-0 font-weight-semibold pay-total">{{ trans('lang.pay') }} <span id="subtotal"></span></h6>
                                    <div class="edit-form-group btm-btn text-right">
                                        <div class="card-block-active-plan d-none">
                                            <a href="{{ route('home') }}" class="btn ec-btn-ghost mr-2">{{ trans('lang.cancel_plan') }}</a>
                                            <button type="button" class="btn ec-btn-brand" onclick="finalCheckout()">{{ trans('lang.proceed_to_pay') }}</button>
                                        </div>
                                        <div class="card-block-new-plan d-none">
                                            <a href="{{ route('subscription-plan.show') }}" class="btn ec-btn-ghost mr-2">{{ trans('lang.cancel') }}</a>
                                            <button type="button" class="btn ec-btn-brand" onclick="finalCheckout()">{{ trans('lang.choose_plan') }}</button>
                                        </div>
                                        <div class="input-box">
                                            <input type="hidden" id="sub_total">
                                        </div>
                                    </div>
                                </div>

                            </div>

                        </div>
                    </div>

                </div>

            </div>

        </div>
    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/js/select2.min.js')) }}"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-database-compat.js"></script>
    <script src="{{ asset('js/crypto-js.js') . '?v=' . @filemtime(public_path('js/crypto-js.js')) }}"></script>
    <script src="{{ asset('js/jquery.cookie.js') . '?v=' . @filemtime(public_path('js/jquery.cookie.js')) }}"></script>
    <script src="{{ asset('js/jquery.validate.js') . '?v=' . @filemtime(public_path('js/jquery.validate.js')) }}"></script>

    <script type="text/javascript">
    
        jQuery('#data-table_processing').show();

        /* Loader gate — the page loads the plan card, the payment-method config,
           the wallet setting and the wallet balance independently. Hiding the
           loader after the first one finished made the method tiles pop in
           afterwards, so every block registers here and the loader lifts only
           once they have ALL settled (or 12s have passed, as a safety net). */
        var ecLoadGate = { pending: 0, done: false, lifted: false };
        function ecGateStart() { ecLoadGate.pending++; }
        function ecGateEnd() {
            ecLoadGate.pending = Math.max(0, ecLoadGate.pending - 1);
            if (ecLoadGate.done && ecLoadGate.pending === 0) ecGateLift();
        }
        function ecGateLift() {
            if (ecLoadGate.lifted) return;
            ecLoadGate.lifted = true;
            jQuery('#data-table_processing').hide();
        }
        // Nothing may register after the page's own load pass, so mark the gate
        // "armed" on the next tick and lift as soon as the queue drains.
        $(function () {
            setTimeout(function () {
                ecLoadGate.done = true;
                if (ecLoadGate.pending === 0) ecGateLift();
            }, 0);
            setTimeout(ecGateLift, 12000);   // never trap the buyer behind a stalled read
        });

        var database = firebase.firestore();
        var currentCurrency = '';
        var currencyAtRight = false;
        var decimal_degits = 0;
        var currencyData = '';
        var refCurrency = database.collection('currencies').where('isActive', '==', true);
        refCurrency.get().then(async function(snapshots) {
            currencyData = snapshots.docs[0].data();
            currentCurrency = currencyData.symbol;
            currencyAtRight = currencyData.symbolAtRight;
            if (currencyData.decimal_degits) {
                decimal_degits = currencyData.decimal_degits;
            }
        });

        var wallet_amount = 0;
        var fcmToken = '';
        var id_order = database.collection('tmp').doc().id;
        var userId = "<?php echo $userId; ?>";
        var planId = "<?php echo $planId; ?>";
        var planData = '';
        var expiryDay = '';
        var vendorId=null;
        var commisionModel = false;
        var AdminCommission = '';
      
        var businessModel = database.collection('settings').doc("AdminCommission");
        businessModel.get().then(async function(snapshots) {
            var commissionSetting = snapshots.data();
            if (commissionSetting.isEnabled == true) {
                commisionModel = true;
            }
            if (commissionSetting.commissionType == "Percent") {
                AdminCommission = commissionSetting.fix_commission + '' + '%';
            } else {
                if (currencyAtRight) {
                    AdminCommission = commissionSetting.fix_commission.toFixed(decimal_degits) + currentCurrency;
                } else {
                    AdminCommission = currentCurrency + commissionSetting.fix_commission.toFixed(decimal_degits);
                }
            }
        });
        database.collection('users').where('id','==',userId).get().then(async function(snapshot) {
                var userData=snapshot.docs[0].data();
                if(userData.hasOwnProperty('vendorID')&&userData.vendorID!=''&&userData.vendorID!=null) {
                    vendorId=userData.vendorID;
                }
            });
        var activeSubscriptionData = '';
        var activeSubscriptionId = '';
        var subscriptionHistory = database.collection('subscription_history').where('user_id', '==', userId).orderBy('createdAt', 'desc');
        subscriptionHistory.get().then(async function(snapshot) {
            if (snapshot.docs.length > 0) {
                var data = snapshot.docs[0].data();
                activeSubscriptionId = data.subscription_plan.id;
                activeSubscriptionData = data.subscription_plan;                
            }
        });

        var planRef = database.collection('subscription_plans').where('id', '==', planId);
        ecGateStart();
        planRef.get().then(async function(snapshot) {
            planData = snapshot.docs[0].data();
            if(planData.expiryDay!='-1') {
            var currentDate = new Date();
            currentDate.setDate(currentDate.getDate() + parseInt(planData.expiryDay));
            expiryDay = firebase.firestore.Timestamp.fromDate(currentDate);
            }else{
                expiryDay=null
            }
            if (currencyAtRight) {
                var html = parseFloat(planData.price).toFixed(decimal_degits) + currentCurrency;
            } else {
                var html = currentCurrency + parseFloat(planData.price).toFixed(decimal_degits);
            }
            $('#subtotal').html(html);
            $('#sub_total').val(planData.price);
            showPlanDetail(activeSubscriptionData, planData);
        });

        async function showPlanDetail(activePlan='', choosedPlan) {
            
            let html = '';
            
            let choosedPlan_price = currencyAtRight ? parseFloat(choosedPlan.price).toFixed(decimal_degits) + currentCurrency
            : currentCurrency + parseFloat(choosedPlan.price).toFixed(decimal_degits);

            if(activePlan){

                $(".card-block-active-plan").removeClass('d-none');

                let activePlan_price = currencyAtRight ? parseFloat(activePlan.price).toFixed(decimal_degits) + currentCurrency
                : currentCurrency + parseFloat(activePlan.price).toFixed(decimal_degits);

                html += ` 
                <div class="col-md-8">
                    <div class="subscription-card-left"> 
                        <div class="row align-items-center">
                            <div class="col-md-5">
                                <div class="subscription-card text-center">
                                    <div class="d-flex align-items-center pb-3 justify-content-center">
                                        <span class="pricing-card-icon mr-4"><img src="${activePlan.image}"></span>
                                        <h2 class="text-dark-2 mb-0 font-weight-semibold">${activePlan.id == "J0RwvxCWhZzQQD7Kc2Ll" ? "{{trans('lang.commission')}}" : activePlan.name}</h2>
                                    </div>
                                    <h3 class="text-dark-2">${activePlan.id == "J0RwvxCWhZzQQD7Kc2Ll" ? AdminCommission + " {{trans('lang.plan')}}" : activePlan_price}</h3>
                                    <p>${activePlan.id == "J0RwvxCWhZzQQD7Kc2Ll" ? "{{ trans('lang.free') }}" : activePlan.expiryDay==-1? "{{ trans('lang.unlimited') }}": activePlan.expiryDay + "{{trans('lang.days')}}" }   </p>
                                </div>
                            </div>
                            <div class="col-md-2 text-center">
                                <span class="pln-arrow"><i class="mdi mdi-arrow-right"></i></span>
                            </div>
                            <div class="col-md-5">
                                <div class="subscription-card text-center">
                                    <div class="d-flex align-items-center pb-3 justify-content-center">
                                        <span class="pricing-card-icon mr-4"><img src="${choosedPlan.image}"></span>
                                        <h2 class="text-dark-2 mb-0 font-weight-semibold">${choosedPlan.name}
                                        </h2>
                                    </div>
                                    <h3 class="text-dark-2">${choosedPlan_price}</h3>
                                    <p>${choosedPlan.expiryDay==-1 ? "{{ trans('lang.unlimited') }}" : choosedPlan.expiryDay} {{trans('lang.days')}}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="subscription-card-right">
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">Validity</span>
                            <span class="font-weight-semibold">${choosedPlan.expiryDay==-1 ? "{{ trans('lang.unlimited') }}" : choosedPlan.expiryDay} {{trans('lang.days')}}</span>
                        </div>
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">Price</span>
                            <span class="font-weight-semibold">${choosedPlan_price}</span>
                        </div>
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">{{trans("lang.bill_status")}}</span>
                            <span class="font-weight-semibold">{{trans("lang.migrate_to_new_plan")}}</span>
                        </div>
                    </div>
                </div>`;

            }else{

                $(".card-block-new-plan").removeClass('d-none');

                html += ` 
                <div class="col-md-8">
                    <div class="subscription-card-left"> 
                        <div class="row align-items-center">
                            <div class="col-md-12">
                                <div class="subscription-card text-center">
                                    <div class="d-flex align-items-center pb-3 justify-content-center">
                                        <span class="pricing-card-icon mr-4"><img src="${choosedPlan.image}"></span>
                                        <h2 class="text-dark-2 mb-0 font-weight-semibold">${choosedPlan.name}
                                        </h2>
                                    </div>
                                    <h3 class="text-dark-2">${choosedPlan_price}</h3>
                                    <p>${choosedPlan.expiryDay==-1 ? "{{ trans('lang.unlimited') }}" : choosedPlan.expiryDay} {{trans('lang.days')}}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="subscription-card-right">
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">Validity</span>
                            <span class="font-weight-semibold">${choosedPlan.expiryDay==-1 ? "{{ trans('lang.unlimited') }}" : choosedPlan.expiryDay} {{trans('lang.days')}}</span>
                        </div>
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">{{trans('lang.price')}}</span>
                            <span class="font-weight-semibold">${choosedPlan_price}</span>
                        </div>
                        <div
                            class="d-flex justify-content-between align-items-center py-3 px-3 text-dark-2">
                            <span class="font-weight-medium">{{trans("lang.bill_status")}}</span>
                            <span class="font-weight-semibold">{{trans("lang.migrate_to_new_plan")}}</span>
                        </div>
                    </div>
                </div>`;
            }
            $("#plan-details").html(html);
            ecGateEnd();
        }

        var userDetailsRef = database.collection('users').where('id', "==", userId);
        var uservendorDetailsRef = database.collection('users');
        var razorpaySettings = database.collection('settings').doc('razorpaySettings');
        var stripeSettings = database.collection('settings').doc('stripeSettings');
        var paypalSettings = database.collection('settings').doc('paypalSettings');
        var walletSettings = database.collection('settings').doc('walletSettings');
        var payFastSettings = database.collection('settings').doc('payFastSettings');
        var payStackSettings = database.collection('settings').doc('payStack');
        var flutterWaveSettings = database.collection('settings').doc('flutterWave');
        var MercadoPagoSettings = database.collection('settings').doc('MercadoPago');
        var XenditSettings = database.collection('settings').doc('xendit_settings');
        var Midtrans_settings = database.collection('settings').doc('midtrans_settings');
        var OrangePaySettings = database.collection('settings').doc('orange_money_settings');
        var mtnmomoSettings = database.collection('settings').doc('mtnMomo_settings');
        var phonepeSettings = database.collection('settings').doc('phonepay_settings');
        var foloosiSettings = database.collection('settings').doc('foloosi_settings');
        var cashfreeSettings = database.collection('settings').doc('cashfree_settings');
        var paymongoSettings = database.collection('settings').doc('paymongo_settings');
        var instamojoSettings = database.collection('settings').doc('instamojo_settings');
        var authorName = '';
        var authorEmail = '';
        var documentVerificationEnable = false; 

        $(document).ready(function() {
            var today = new Date().toISOString().slice(0, 16);
            getUserDetails();
            database.collection('settings').doc("document_verification_settings").get().then(function(snapshot) {
                if (snapshot.exists) {
                    var settings = snapshot.data();
                    documentVerificationEnable = !!settings.isRestaurantVerification;   
                    
                } else {
                    console.log("document_verification_settings document does not exist");
                }
            }).catch(err => {
                console.error("❌ Error loading document verification settings:", err);
            });
        });

        async function getUserDetails() {

            // SECURE: gateway settings are NEVER read from the browser — that used to
            // download live SECRET keys into hidden inputs. The server-side broker
            // reports which gateways are enabled, their PUBLIC keys and the currency
            // each one actually charges.
            // A transient Firestore error must not leave the buyer with no payment
            // methods — retry once before settling for what came back.
            // Upload the Firebase service account so the server can read gateway
            // settings itself (identical to layouts/app.blade.php). Harmless when
            // the server already has it — storeFirebaseService only writes once.
            function ecProvisionServiceAccount(done) {
                try {
                    database.collection('settings').doc('notification_setting').get().then(function (snap) {
                        var d = snap.data();
                        if (d && d.serviceJson) {
                            $.ajax({
                                type: 'POST',
                                url: "{{ route('store-firebase-service') }}",
                                data: { serviceJson: btoa(d.serviceJson) },
                                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                complete: function () { setTimeout(done, 600); }
                            });
                        } else { done(); }
                    }).catch(function () { done(); });
                } catch (e) { done(); }
            }

            function ecLoadPayMethods(attempt) {
                if (!attempt) ecGateStart();
                $.getJSON("<?php echo route('payments.config'); ?>", function (cfg) {
                    var gwCount = (cfg && cfg.gateways) ? Object.keys(cfg.gateways).length : 0;
                    if (!gwCount && attempt < 2) { setTimeout(function () { ecLoadPayMethods(attempt + 1); }, 1200); return; }
                    var gw = (cfg && cfg.status && cfg.gateways) ? cfg.gateways : {};
                    var active = (cfg && cfg.currency) ? cfg.currency : '';
                    var currencies = (cfg && cfg.currencies) ? cfg.currencies : {};
                    var boxes = {
                        razorpay: '#razorpay_box', stripe: '#stripe_box', paypal: '#paypal_box',
                        paystack: '#paystack_box', flutterwave: '#flutterWave_box',
                        mercadopago: '#mercadopago_box', xendit: '#xendit_box', paymongo: '#paymongo_box',
                        midtrans: '#midtrans_box', cashfree: '#cashfree_box', instamojo: '#instamojo_box',
                        foloosi: '#foloosi_box', orangepay: '#orangepay_box',
                        phonepe: '#phonepe_box', payfast: '#payfast_box', mtnmomo: '#mtnmomo_box'
                    };
                    Object.keys(boxes).forEach(function (name) {
                        var g = gw[name];
                        if (g && g.enabled) $(boxes[name]).removeClass('d-none').show();
                    });
                    // "charged in XXX" badge on every method that cannot charge the
                    // store currency — the amount itself is never converted.
                    Object.keys(boxes).forEach(function (name) {
                        var cur = currencies[name];
                        var $lbl = $(boxes[name]).find('.form-check').first();
                        if (cur && active && cur !== active && $(boxes[name]).find('.pay-cur-badge').length === 0) {
                            $lbl.append('<span class="pay-cur-wrap"><span class="pay-cur-badge">{{ trans('lang.charged_in') }} ' + cur + '</span></span>');
                        }
                    });
                    // Nothing came back: a fresh deployment may not have the
                    // server-side service account yet (this standalone page never
                    // runs the main layout's upload). Hand it over from the browser
                    // — the same call the layout makes — then retry once.
                    if (!gwCount && attempt < 3) {
                        ecProvisionServiceAccount(function () { ecLoadPayMethods(attempt + 1); });
                        return;
                    }
                    ecGateEnd();
                }).fail(function () {
                    // config unreachable — let the buyer at least see the page
                    ecGateEnd();
                });
            }
            ecLoadPayMethods(0);

            ecGateStart();
            walletSettings.get().then(async function(walletSettingsSnapshots) {
                walletSetting = walletSettingsSnapshots.data();
                if (walletSetting.isEnabled) {
                    var isEnabled = walletSetting.isEnabled;
                    if (isEnabled) {
                        $("#walletenabled").val(true);
                        $("#wallet_box").removeClass('d-none');
                    } else {
                        $("#walletenabled").val(false);
                        $("#wallet_box").addClass('d-none');
                    }
                }
                ecGateEnd();
            });

            ecGateStart();
            userDetailsRef.get().then(async function(userSnapshots) {

                var userDetails = userSnapshots.docs[0].data();
                if (userDetails.wallet_amount != undefined && userDetails.wallet_amount != '' && !isNaN(
                        userDetails.wallet_amount)) {
                    wallet_amount = parseFloat(userDetails.wallet_amount);
                    $("#wallet").attr('disabled', false);
                    $("#user_wallet_amount").val(wallet_amount);
                }
                var wallet_balance = 0;
                if (currencyAtRight) {
                    wallet_balance = parseFloat(wallet_amount).toFixed(decimal_degits) + "" +
                        currentCurrency;
                } else {
                    wallet_balance = currentCurrency + "" + parseFloat(wallet_amount).toFixed(
                        decimal_degits);
                }
                $("#wallet_amount").html(wallet_balance);
                authorName = userDetails.firstName + ' ' + userDetails.lastName;
                authorEmail = userDetails.email;
                ecGateEnd();
            });
        }

        async function finalCheckout() {

            var payment_method = $('input[name="payment_method"]:checked').val();
            if (payment_method == false || payment_method == undefined || payment_method == '') {
                alert("{{ trans('lang.select_payment_option') }}");
                return false;
            }

            var total_pay = $('#sub_total').val();
            if (total_pay == 0 || total_pay == '' || total_pay == "0") {
                return false;
            }

            var createdAt = firebase.firestore.FieldValue.serverTimestamp();
            var now = new Date();
            var order_json = {
                id: id_order,
                userId: userId,
                planId: planId,
                authorName: authorName,
                authorEmail: authorEmail
            };

            // ── Secure broker dispatch ─────────────────────────────────────────
            // Seed the cart server-side (amount + plan), then hand off to the
            // broker: it holds the gateway secret, creates/authorises the payment
            // and verifies it server-side before the subscription is activated.
            if (payment_method != "wallet") {
                $("#data-table_processing").show();
                $.ajax({
                    type: 'POST',
                    url: "<?php echo route('payment-proccessing'); ?>",
                    data: {
                        _token: '<?php echo csrf_token(); ?>',
                        order_json: order_json,
                        payment_method: payment_method,
                        total_pay: total_pay,
                        authorName: authorName,
                        currencyData: currencyData
                    },
                    success: function () {
                        if (!startSecurePayment(payment_method, authorName)) {
                            paymentError("{{ trans('lang.select_payment_option') }}");
                        }
                    },
                    error: function (xhr) {
                        paymentError(paymentErrorMessage(xhr));
                    }
                });
                return false;
            }

            if (payment_method == "wallet") {

                if (wallet_amount < total_pay) {
                    alert("{{ trans('lang.do_not_have_sufficient_amount') }}");
                    return false;
                }
                
                database.collection('users').doc(userId).update({
                    'subscription_plan': planData,
                    'subscriptionPlanId': planId,
                    'subscriptionExpiryDate': expiryDay
                }).then(async function(result) {
                    if(vendorId!=null){
                        await database.collection('vendors').doc(vendorId).update({
                           'subscription_plan': planData,
                            'subscriptionPlanId': planId,
                            'subscriptionExpiryDate': expiryDay,
                            'subscriptionTotalOrders':planData.orderLimit

                        })
                    }
                    await database.collection('subscription_history').doc(id_order).set({
                        'id': id_order,
                        'user_id': userId,
                        'expire_date': expiryDay,
                        'createdAt': createdAt,
                        'subscription_plan': planData,
                        'payment_type': payment_method
                    }).then(async function(snapshot) {
                        wallet_amount = wallet_amount - total_pay;
                        database.collection('users').doc(userId).update({
                            'wallet_amount': wallet_amount
                        }).then(async function(result) {
                            walletId = database.collection("tmp").doc().id;
                            database.collection('wallet').doc(walletId).set({
                                'amount': parseFloat(total_pay),
                                'date': createdAt,
                                'id': walletId,
                                'isTopUp': false,
                                'subscriptionId': id_order,
                                'payment_method': "Wallet",
                                'payment_status': 'success',
                                'user_id': userId,
                                'note': 'subscription amount debited'
                            }).then(async function(result) {
                                var url="{{ route('setSubcriptionFlag') }}";

                                $.ajax({

                                    type: 'POST',
                                    url: url,
                                    data: {
                                        email: "<?php echo Auth::user()->email?>",
                                        isSubscribed: 'true'
                                    },

                                    headers: {
                                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                                    },

                                    success: function(data) {
                                        if(data.access) {
                                            database.collection("users").doc(userId).get().then(async function(snapshots_login) {
                                                var userData=snapshots_login.data();
                                                var isDocumentVerified = userData.hasOwnProperty('isDocumentVerify') 
                                                    ? userData.isDocumentVerify 
                                                    : false;
                                                var isAutoVerified = userData.hasOwnProperty('isAutoVerify') 
                                                    ? userData.isAutoVerify 
                                                    : false;                                                

                                                if (documentVerificationEnable && (!isDocumentVerified || userData.isDocumentVerify)) {                                                        
                                                    window.location = "{{ route('vendors.document') }}";
                                                } else if(documentVerificationEnable && isAutoVerified){
                                                    window.location = "{{ route('dashboard') }}";
                                                }else if(!documentVerificationEnable && isAutoVerified){
                                                    window.location = "{{ route('dashboard') }}";
                                                }else{
                                                    window.location = "{{ route('dashboard') }}";
                                                }
                                            })
                                        }
                                    }
                                });
                            });
                        });
                    })
                });

            }
        }
    </script>

<script>
    // Payment tiles: clicking anywhere on the box selects its radio (the page only reads input[name=payment_method]:checked on pay).
    $(document).on('click', '.ec-checkout .pay-method-box', function (e) {
        if ($(e.target).is('input[type="radio"]')) return;
        var $r = $(this).find('input[type="radio"][name="payment_method"]');
        if (!$r.length || $r.prop('checked')) return;
        $r.prop('checked', true).trigger('change');
    });
    $(document).on('click', '.ec-checkout .pay-method-box label', function (e) { e.preventDefault(); });
</script>
@include('subscription_plans.partials.payment_broker')
</body>
