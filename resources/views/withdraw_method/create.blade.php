@extends('layouts.app')
@section('content')
<div class="withdrawal-method page-wrapper listings-page form-page">
    <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{trans('lang.add_withdrawal_method')}}</h3>
                    <p class="mb-0 text-muted">{{trans('lang.withdrawal_method_description')}}</p>
                </div>
                <a href="{!! route('withdraw-method') !!}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{trans('lang.withdrawal_method')}}
                </a>
            </div>
            <div class="card ec-card ec-form-card mb-3">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-credit-card-outline"></i></span>
                    <h5 class="mb-0 ml-2">{{trans('lang.available_method')}}</h5>
                </div>
                <div class="card-body">
                    {{-- one tile per enabled gateway, rendered by the page script (fire-and-forget, independent of the setup check) --}}
                    <div class="row ec-wm-grid" id="available_method"></div>
                </div>
            </div>
    </div>
</div>
<div class="modal fade" id="addMethodModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered location_modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title locationModalTitle"><span id="method_title"></span> - {{trans('lang.add_withdrawal_method')}}</h5>
                <button type="button" class="close close-model" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body ec-form-card">
                <div class="error_top" style="display:none"></div>
                <form class="">
                    <div class="form-row">
                        <div id="append_fields" class="w-100"></div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn ec-btn-brand" id="add-method-btn">{{trans('lang.save')}}</button>
                <button type="button" class="btn ec-btn-ghost close-model" data-dismiss="modal" aria-label="Close">{{trans('lang.close')}}</button>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script src="{{ asset('js/bootstrap-datepicker.min.js') . '?v=' . @filemtime(public_path('js/bootstrap-datepicker.min.js')) }}"></script>
<link href="{{ asset('css/bootstrap-datepicker.min.css') . '?v=' . @filemtime(public_path('css/bootstrap-datepicker.min.css')) }}" rel="stylesheet">
<script>
    var database = firebase.firestore();
    var vendorUserId = "{{ $vendorUserId }}";
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";
    var checkAlreadyExist = false;
    var existId = '';
    var razorpaySetupDone = false;
    var paypalSetupDone = false;
    var stripeSetupDone = false;
    var flutterwaveSetupDone = false;
    // Load which gateways are already configured for this restaurant so the rendering below
    // can show the "Setup done" badge instead of the Setup button. Returns a promise so the
    // render can wait for it (otherwise the cards render before the flags are known).
    async function loadSetupFlags() {
        try {
            var ownerId = vendorUserId;
            if (authRole !== 'vendor') {
                var vendorSnap = await database.collection('vendors').where('id', '==', empVendorId).limit(1).get();
                if (vendorSnap.empty) {
                    return;
                }
                ownerId = vendorSnap.docs[0].data().author;
            }
            var Snapshot = await database.collection('withdraw_method').where('userId', '==', ownerId).get();
            if (Snapshot.docs.length > 0) {
                checkAlreadyExist = true;
                var data = Snapshot.docs[0].data();
                existId = data.id;
                if (data.stripe) {
                    markSetupDone('Stripe');
                }
                if (data.razorpay) {
                    markSetupDone('RazorPay');
                }
                if (data.paypal) {
                    markSetupDone('PayPal');
                }
                if (data.flutterwave) {
                    markSetupDone('FlutterWave');
                }
            }
        } catch (error) {
            console.error('Error loading existing withdraw methods:', error);
        }
    }

    // Marks a gateway as already configured: sets the flag (so a not-yet-rendered card
    // draws the badge) and swaps any already-rendered Setup button for the badge (so a
    // card that drew before this check finished also updates). Either way the method
    // list itself is never blocked or removed.
    function markSetupDone(method) {
        if (method === 'Stripe') { stripeSetupDone = true; }
        if (method === 'RazorPay') { razorpaySetupDone = true; }
        if (method === 'PayPal') { paypalSetupDone = true; }
        if (method === 'FlutterWave') { flutterwaveSetupDone = true; }
        $("a[name='setup_btn'][data-method='" + method + "']").closest('.ec-wm-tile').addClass('is-done');
        $("a[name='setup_btn'][data-method='" + method + "']").replaceWith(EC_WM_DONE);
    }
    // One tile per gateway: logo, name, and either the Setup button or the "Setup done" badge.
    var EC_WM_DONE = '<span class="ec-wm-done"><i class="mdi mdi-check-circle"></i> {{ trans('lang.setup_done') }}</span>';
    function ecMethodTile(method, label, logo, done) {
        return '<div class="col-xl-3 col-lg-4 col-md-6 mb-3">'
            + '<div class="ec-wm-tile' + (done ? ' is-done' : '') + '" data-method="' + method + '">'
            + '<div class="ec-wm-logo"><img src="' + logo + '" alt="' + label + '"></div>'
            + '<div class="ec-wm-name">' + label + '</div>'
            + '<div class="ec-wm-action">'
            + (done ? EC_WM_DONE : '<a href="javascript:void(0)" data-method="' + method + '" class="btn ec-btn-brand btn-sm setup_btn" name="setup_btn">{{ trans('lang.setup') }}</a>')
            + '</div></div></div>';
    }
    var ref = database.collection('settings').doc('stripeSettings');
    var razorpayData = database.collection('settings').doc('razorpaySettings');
    var paypalData = database.collection('settings').doc('paypalSettings');
    var flutterWaveSettings = database.collection('settings').doc('flutterWave');
    var stripeSettings = database.collection('settings').doc('stripeSettings');
    $(document).ready(function () {
        jQuery("#data-table_processing").show();
        // Fire-and-forget: never block the method rendering below on this check.
        // When it resolves it both sets the flags and swaps any already-rendered
        // Setup button for the "Setup done" badge.
        loadSetupFlags();
        stripeSettings.get().then(async function (Snapshots) {
            var stripe = Snapshots.data();
            var html = '';
            if (stripe.isWithdrawEnabled) {
                $('#available_method').append(ecMethodTile('Stripe', '{{trans('lang.stripe')}}', '{!! asset("images/stripe.png") !!}', stripeSetupDone));
            }
        });
        razorpayData.get().then(async function (razorpaySnapshots) {
            var razorPay = razorpaySnapshots.data();
            var html = '';
            if (razorPay.isWithdrawEnabled) {
                $('#available_method').append(ecMethodTile('RazorPay', '{{trans('lang.razorpay')}}', '{!! asset("images/razorpay.png") !!}', razorpaySetupDone));
            }
        });
        paypalData.get().then(async function (paypalSnapshots) {
            var paypal = paypalSnapshots.data();
            var html = '';
            if (paypal.isWithdrawEnabled) {
                $('#available_method').append(ecMethodTile('PayPal', '{{trans('lang.paypal')}}', '{!! asset("images/paypal.png") !!}', paypalSetupDone));
            }
        });
        flutterWaveSettings.get().then(async function (Snapshot) {
            var flutterwave = Snapshot.data();
            var html = '';
            if (flutterwave.isWithdrawEnabled) {
                $('#available_method').append(ecMethodTile('FlutterWave', '{{trans('lang.flutterwave')}}', '{!! asset("images/flutterwave.png") !!}', flutterwaveSetupDone));
            }
            jQuery("#data-table_processing").hide();
        });
    });
    $(document).on("click", "a[name='setup_btn']", async function (e) {
        var paymentMethod = $(this).attr('data-method');
        if (paymentMethod == 'Stripe') {
            
            jQuery("#data-table_processing").show();

            try {
                
                let userRef = await database.collection('users').doc(vendorUserId).get();
                let userData = userRef.data();
                
                let response = await $.ajax({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    url: "{{ route('setup.stripe.account') }}",
                    method: 'POST',
                    data: { user_email: userData.email },
                });

                if(response.status == 'success') {
                    var stripeObject = { name: 'Stripe', enable: true, accountId: response.account_id }
                    var id = checkAlreadyExist ? existId : database.collection('tmp').doc().id;
                    if(checkAlreadyExist) {
                        await database.collection('withdraw_method').doc(id).update({ stripe: stripeObject });
                    } else {
                        await database.collection('withdraw_method').doc(id).set({ stripe: stripeObject, id: id, userId: vendorUserId });
                    }
                    window.location.href = response.onboarding_url;
                }
                
            } catch(err) {
                
                if (err.responseJSON) {
                    console.error('Laravel Error:', err.responseJSON);
                    alert('{{ trans('lang.failed') }}: ' + JSON.stringify(err.responseJSON.message || err.responseJSON));
                } else if (err.responseText) {
                    console.error('Laravel Error Text:', err.responseText);
                    alert('{{ trans('lang.failed') }}: ' + err.responseText);
                } else {
                    console.error('Stripe Setup Error:', err);
                    alert('{{ trans('lang.stripe_setup_failed') }}');
                }
                jQuery("#data-table_processing").hide();
                return false;
            }

        } else if (paymentMethod == 'RazorPay') {
            var html = '';
            html = html + '<input type="hidden" value="'+paymentMethod+'" id="method_name">';
            html = html + '<div class="mb-3 w-100">';
                html = html + '<label class="ec-form-label">{{trans('lang.app_setting_accountId')}}</label>';
                html = html + '<div class="ec-fcol">';
            html         = html + '<input type="text" class="form-control razorpay_accountId" value="">';
                    html = html + '<div class="ec-form-help">';
                        html = html + '{!! trans('lang.app_setting_razorpay_accountId_help') !!}';
                    html = html + '</div>';
                html = html + '</div>';
            html = html + '</div>';
        } else if (paymentMethod == 'PayPal') {
            var html = '';
            html = html + '<input type="hidden" value="'+paymentMethod+'" id="method_name">';
            html = html + '<div class="mb-3 w-100">';
                html = html + '<label class="ec-form-label">{{trans('lang.app_setting_paypal_email')}}</label>';
                html = html + '<div class="ec-fcol">';
                    html = html + '<input type="text" class="form-control paypalEmail" value="">';
                    html = html + '<div class="ec-form-help">';
                            html = html + ' {!! trans('lang.app_setting_paypal_email_help') !!}';
                    html = html + '</div>';
                html = html + '</div>';
            html = html + '</div>';
        } else if (paymentMethod == 'FlutterWave') {
            var html = '';
            html = html + '<input type="hidden" value="'+paymentMethod+'" id="method_name">';
            html = html + '<div class="mb-3 w-100">';
                html = html + '<label class="ec-form-label">{{trans('lang.app_setting_flutterwave_accountnumber')}}</label>';
                html = html + '<div class="ec-fcol">';
                    html = html + '<input type="text" class=" form-control flutterwave_accountNumber" value="">';
                    html = html + '<div class="ec-form-help">';
                        html = html + '{!! trans('lang.app_setting_flutterwave_accountnumber_help') !!}';
                    html = html + '</div>';
                html = html + '</div>';
            html = html + '</div>';
            html = html + '<div class="mb-3 w-100">';
                html = html + '<label class="ec-form-label">{{trans('lang.app_setting_flutterwave_bankcode')}}</label>';
                html = html + '<div class="ec-fcol">';
                    html = html + '<input type="text" class=" form-control flutterwave_bankCode" value="">';
                    html = html + '<div class="ec-form-help">';
                        html = html + '{!! trans('lang.app_setting_flutterwave_bankcode_help') !!}';
                    html = html + '</div>';
                html = html + '</div>';
            html = html + '</div>';
        }
        $('#addMethodModal').find("#method_title").text(paymentMethod);
        $('#append_fields').html(html);
        $('#addMethodModal').modal('show');
    });
    $(".close-model").click(function () {
        $(".error_top").html("");
    });
    $("#add-method-btn").click(function () {
        var methodName = $("#method_name").val();
        var id = (checkAlreadyExist == true) ? existId : database.collection('tmp').doc().id;
        if (methodName == 'Stripe') {
            var accountId = $('.stripe_accountId').val();
            if (accountId == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.app_setting_stripe_accountId_error')}}</p>");
                window.scrollTo(0, 0);
            } else {
                var stripeObject = { 'name': methodName, 'enable' : true, 'accountId': accountId }
                checkAlreadyExist == true ?
                (database.collection('withdraw_method').doc(id).update({
                    'stripe': stripeObject,
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
                )
                :
                (database.collection('withdraw_method').doc(id).set({
                    'stripe': stripeObject,
                    'id': id,
                    'userId': (authRole == 'vendor') ? vendorUserId : empVendorId
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
                )
            }
        } else if (methodName == 'RazorPay') {
            var accountId = $('.razorpay_accountId').val();
            if (accountId == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.app_setting_razorpay_accountId_error')}}</p>");
                window.scrollTo(0, 0);
            } else {
                var razorpayObject = { 'name': methodName, 'enable' : true, 'accountId': accountId}
                checkAlreadyExist == true ?
                (database.collection('withdraw_method').doc(id).update({
                    'razorpay': razorpayObject,
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
                )
                :
                (database.collection('withdraw_method').doc(id).set({
                    'razorpay': razorpayObject,
                    'id': id,
                    'userId': (authRole == 'vendor') ? vendorUserId : empVendorId
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
                )
            }
        } else if (methodName == 'PayPal') {
            var email = $('.paypalEmail').val();
            if (email == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.app_setting_paypal_email_help')}}</p>");
                window.scrollTo(0, 0);
            } else {
                var paypalObject = { 'name': methodName, 'enable' : true, 'email': email}
                checkAlreadyExist == true ?
                (database.collection('withdraw_method').doc(id).update({
                    'paypal': paypalObject,
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
                )
                :
                (database.collection('withdraw_method').doc(id).set({
                    'paypal': paypalObject,
                    'id': id,
                    'userId': (authRole == 'vendor') ? vendorUserId : empVendorId

                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
                )
            }
        } else if (methodName == 'FlutterWave') {
            var accountNumber = $('.flutterwave_accountNumber').val();
            var bankCode = $('.flutterwave_bankCode').val();
            if (accountNumber == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.app_setting_flutterwave_accountnumber_help')}}</p>");
                window.scrollTo(0, 0);
            } else if (bankCode == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.app_setting_flutterwave_bankcode_help')}}</p>");
                window.scrollTo(0, 0);
            } else {
                var flutterwaveObj = {
                    'name': methodName,
                    'enable' : true,
                    'accountNumber': accountNumber,
                    'bankCode': bankCode,
                }
                checkAlreadyExist == true ?
                    (database.collection('withdraw_method').doc(id).update({
                        'flutterwave': flutterwaveObj,
                    }).then(function (result) {
                        window.location.href = '{{ route("withdraw-method")}}';
                    })
                    )
                    :
                    (database.collection('withdraw_method').doc(id).set({
                        'flutterwave': flutterwaveObj,
                        'id': id,
                        'userId': (authRole == 'vendor') ? vendorUserId : empVendorId

                    }).then(function (result) {
                        window.location.href = '{{ route("withdraw-method")}}';
                    })
                )
            }
        }
     })
</script>
@endsection