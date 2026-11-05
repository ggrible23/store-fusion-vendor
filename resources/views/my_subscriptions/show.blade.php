@extends('layouts.app')
@section('content')
    <div class="page-wrapper listings-page form-page">
        
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.subscription_details') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.subscription_history_table_text') }}</p>
                </div>
                <div class="d-flex align-items-center">
                    <a href="{{ url('/dashboard') }}" class="btn ec-btn-ghost"><i class="mdi mdi-arrow-left"></i> {{ trans('lang.dashboard') }}</a>
                </div>
            </div>
            <div>
                <div class="order_detail" id="order_detail">
                    <div class="order_detail-top">
                        <div class="row">
                            <div class="col-lg-7 col-md-12">
                                <div class="card ec-card ec-form-card mb-4">
<div class="card-header d-flex align-items-center"><span class="ec-filter-badge"><i class="mdi mdi-crown-outline"></i></span><h5 class="mb-0 ml-2">{{ trans('lang.plan_details') }}</h5></div>
<div class="card-body">
                                        <div class="ec-detail-list">
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.plan_name') }}</span><span class="ec-detail-value"><span id="plan_name"></span></span></div>
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.plan_price') }}</span><span class="ec-detail-value"><span id="plan_price"></span></span></div>
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.item_limit') }}</span><span class="ec-detail-value"><span id="item_limit"></span></span></div>
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.order_limit') }}</span><span class="ec-detail-value"><span id="order_limit"></span></span></div>
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.active_at') }}</span><span class="ec-detail-value"><span id="active_at"></span></span></div>
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.expire_at') }}</span><span class="ec-detail-value"><span id="expire_at"></span></span></div>
                                            <div class="ec-detail-row payment_method"><span class="ec-detail-label">{{ trans('lang.payment_methods') }}</span><span class="ec-detail-value"><span id="payment_method"></span></span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="order_addre-edit col-lg-5 col-md-12">
                                <div class="card ec-card ec-form-card mb-4">
<div class="card-header d-flex align-items-center"><span class="ec-filter-badge"><i class="mdi mdi-star-check-outline"></i></span><h5 class="mb-0 ml-2">{{ trans('lang.features') }}</h5></div>
                                    <div class="card-body">
                                        <ul class="ec-plan-features features"></ul>
                                    </div>
                                </div>
                                <div class="order_addre-edit">
                                    <div class="card ec-card ec-form-card mb-4">
<div class="card-header d-flex align-items-center"><span class="ec-filter-badge"><i class="mdi mdi-text-box-outline"></i></span><h5 class="mb-0 ml-2">{{ trans('lang.description') }}</h5></div>
                                        <div class="card-body">
                                            <div class="ec-detail-list">
                                                <p>
                                                    <span id="description"></span>
                                                </p>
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
    </div>
    
    
@endsection
@section('style')
@section('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/printThis/1.15.0/printThis.js"></script>
    <script>
        var id = "{{ $id }}";
        var adminCommission_val = 0;
        var database = firebase.firestore();
        var ref = database.collection('subscription_history').where("id", "==", id);
        var currentCurrency = '';
        var currencyAtRight = false;
        var refCurrency = database.collection('currencies').where('isActive', '==', true);
        var decimal_degits = 0;
        refCurrency.get().then(async function(snapshots) {
            var currencyData = snapshots.docs[0].data();
            currentCurrency = currencyData.symbol;
            currencyAtRight = currencyData.symbolAtRight;
            if (currencyData.decimal_degits) {
                decimal_degits = currencyData.decimal_degits;
            }
        });
        $(document).ready(function() {
            $(document.body).on('click', '.redirecttopage', function() {
                var url = $(this).attr('data-url');
                window.location.href = url;
            });
            jQuery("#data-table_processing").show();
            ref.get().then(async function(snapshot) {
                var data = snapshot.docs[0].data();
                $('#plan_name').html(data.subscription_plan.name);
                if (currencyAtRight) {
                    price = parseFloat(data.subscription_plan.price)
                        .toFixed(decimal_degits) + "" + currentCurrency;
                } else {
                    price = currentCurrency + "" + parseFloat(data
                        .subscription_plan.price).toFixed(
                        decimal_degits);
                }
                $('#plan_price').html(price);
                $('#item_limit').html((data.subscription_plan.itemLimit!='-1') ? data.subscription_plan.itemLimit : "{{trans('lang.unlimited')}}");
                $('#order_limit').html((data.subscription_plan.orderLimit!='-1') ? data.subscription_plan.orderLimit : "{{trans('lang.unlimited')}}");
                var date = '';
                var time = '';
                if (data.hasOwnProperty("expiry_date") && data
                    .expiry_date != '' && data.expiry_date != null ) {
                    try {
                        date = data.expiry_date.toDate()
                            .toDateString();
                        time = data.expiry_date.toDate()
                            .toLocaleTimeString('en-US');
                    } catch (err) {
                    }
                    $('#expire_at').html(date + ' ' + time);
                }else{
                    $('#expire_at').html("{{trans("lang.unlimited")}}");
                }
                
                var date = '';
                var time = '';
                if (data.hasOwnProperty("createdAt") && data.createdAt != '' && data.createdAt !=
                    null) {
                    try {
                        date = data.createdAt.toDate()
                            .toDateString();
                        time = data.createdAt.toDate()
                            .toLocaleTimeString('en-US');
                    } catch (err) {
                    }
                }
                $('#active_at').html(date + ' ' + time);
                // Gateway logos ship at inconsistent sizes and render blurred in a table
                // row — show the method NAME in a badge instead (same treatment as Free).
                var pmName = String(data.payment_type || '').trim();
                var PM_LABELS = {
                    stripe: 'Stripe', razorpay: 'RazorPay', paypal: 'PayPal', payfast: 'PayFast',
                    paystack: 'Paystack', flutterwave: 'FlutterWave', mercadopago: 'MercadoPago',
                    wallet: "{{ trans('lang.my_wallet') }}", paytm: 'Paytm', xendit: 'Xendit',
                    orangepay: 'OrangePay', midtrans: 'Midtrans', phonepe: 'PhonePe',
                    cashfree: 'Cashfree', instamojo: 'Instamojo', mtnmomo: 'MTN MoMo',
                    paymongo: 'PayMongo', foloosi: 'Foloosi', free: "{{ trans('lang.free') }}"
                };
                if (pmName === '') {
                    payment_method = '';
                } else {
                    var pmKey = pmName.toLowerCase();
                    var pmLabel = PM_LABELS[pmKey] || pmName.charAt(0).toUpperCase() + pmName.slice(1);
                    payment_method = '<span class="ec-pay-badge">' + pmLabel + '</span>';
                }
                $('#payment_method').html(payment_method);
                var html = '';
                if (data.subscription_plan.hasOwnProperty('features') && data.subscription_plan.features!=null ) {
                    const translations = {
                        chatingOption: "{{ trans('lang.chating_option') }}",
                        generateQrCode: "{{ trans('lang.generate_qr_code') }}",
                        mobileAppAccess: "{{ trans('lang.mobile_app_access') }}"
                    };
                    var features = data.subscription_plan.features;
                    html += `
                                        ${features.chat? `<li>${translations.chatingOption}</li>`:''}
                                        ${features.qrCodeGenerate? `<li>${translations.generateQrCode}</li>`:''}
                                        ${features.restaurantMobileApp? `<li>${translations.mobileAppAccess}</li>`:''}       
                            `;
                } 
                if (data.subscription_plan.hasOwnProperty('plan_points') && data.subscription_plan.plan_points!=null ) {
                    
                    data.subscription_plan.plan_points.map(async (list) => {
                        html += `<li>${list}</li>`
                    });
                }
                $('.features').html(html || '<li class="ec-plan-feature-empty">{{ trans('lang.no_record_found') }}</li>');
                $('#description').html(data.subscription_plan.description);
            });
            jQuery("#data-table_processing").hide();
        });
    </script>
@endsection
