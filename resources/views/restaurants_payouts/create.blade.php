@extends('layouts.app')
@section('content')

<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{trans('lang.vendors_payout_create')}}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.restaurant_payout_create_desc') }}</p>
                </div>
                <a href="{{url('/dashboard')}}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> <a
                        href="{!! route('payments') !!}">{{trans('lang.vendors_payout_table')}}
                </a>
            </div>
            <div class="error_top"></div>

            <div class="card ec-card ec-form-card mb-3">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-form-select"></i></span>
                    <h5 class="mb-0 ml-2">{{trans('lang.vendors_payout_create')}}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 mb-3">
                                                <label class="ec-form-label">{{trans('lang.vendors_payout_amount')}}</label>
                                                <div class="ec-fcol">
                                                    <input type="number" class="form-control payout_amount" min="0">
                                                </div>
                                            </div>
                                            <div class="col-12 mb-3">
                                                <label class="ec-form-label">{{ trans('lang.vendors_payout_note')}}</label>
                                                <div class="ec-fcol">
                                                    <textarea type="text" rows="8" class="form-control payout_note"></textarea>
                                                </div>
                                            </div>
                                            <div class="col-12 mb-3">
                                                <label class="ec-form-label">{{ trans('lang.withdrawal_method')}}</label>
                                                <div class="ec-fcol">
                                                    <select id="withdraw_method" class="form-control">
                                                         <option value="">{{trans('lang.select_withdrawal_method')}}</option>
                                                    </select>
                                                </div>
                                            </div>
                    </div>
                </div>

                <div class="ec-form-actions">
                <button type="button" class="btn ec-btn-brand save_vendor_payout_btn">{{ trans('lang.create_restaurant_payout_btn') }}</button>
                <a href="{!! route('payments') !!}" class="btn ec-btn-ghost">{{trans('lang.cancel')}}</a>
            </div>
            </div>
    </div>
</div>
@endsection
@section('scripts')
<script>
    var database = firebase.firestore();
    var vendorUserId = "{{ $vendorUserId }}";
    var email_templates = database.collection('email_templates').where('type', '==', 'payout_request');
    var emailTemplatesData = null;
    var adminEmail = '';
    var withdrawMethodRef = database.collection('withdraw_method').where('userId', '==', vendorUserId);
    var emailSetting = database.collection('settings').doc('emailSetting');
    var currentCurrency = '';
    var currencyAtRight = false;
    var decimal_degits = 0;
    var refCurrency = database.collection('currencies').where('isActive', '==', true);
    refCurrency.get().then(async function (snapshots) {
        var currencyData = snapshots.docs[0].data();
        currentCurrency = currencyData.symbol;
        currencyAtRight = currencyData.symbolAtRight;
        if (currencyData.decimal_degits) {
            decimal_degits = currencyData.decimal_degits;
        }
    });
    var razorpayWithdrawEnabled = false;
    var razorpaySettings = database.collection('settings').doc('razorpaySettings');
    razorpaySettings.get().then(async function (snapshots) {
        var razorpayData = snapshots.data();
        if (razorpayData.isWithdrawEnabled) {
            razorpayWithdrawEnabled = true;
        }
    });
    var paypalWithdrawEnabled = false;
    var paypalSettings = database.collection('settings').doc('paypalSettings');
    paypalSettings.get().then(async function (snapshots) {
        var paypalData = snapshots.data();
        if (paypalData.isWithdrawEnabled) {
            paypalWithdrawEnabled = true;
        }
    });
    var flutterWaveWithdrawEnabled = false;
    var flutterWaveSettings = database.collection('settings').doc('flutterWave');
    flutterWaveSettings.get().then(async function (snapshots) {
        var flutterWaveData = snapshots.data();
        if (flutterWaveData.isWithdrawEnabled) {
            flutterWaveWithdrawEnabled = true;
        }
    });
    var stripeWithdrawEnabled = false;
    var stripeSettings = database.collection('settings').doc('stripeSettings');
    stripeSettings.get().then(async function (snapshots) {
        var stripeWaveData = snapshots.data();
        if (stripeWaveData.isWithdrawEnabled) {
            stripeWithdrawEnabled = true;
        }
    });
    async function remainingPrice(vendorID) {
        var remaining = 0;
        await database.collection('users').where("vendorID", "==", vendorID).get().then(async function (snapshotss) {
            if (snapshotss.docs.length) {
                userdata = snapshotss.docs[0].data();
                if (isNaN(userdata.wallet_amount) || userdata.wallet_amount == undefined) {
                    remaining = 0;
                } else {
                    remaining = userdata.wallet_amount;
                }
            }
        });
        return remaining;
    }
    $(document).ready(function () {
        $("#data-table_processing").show();
        email_templates.get().then(async function (snapshots) {
            emailTemplatesData = snapshots.docs[0].data();
        });
        withdrawMethodRef.get().then(async function (snapshots) {
            if (snapshots.docs.length > 0) {
                paymentMethodArr = [];
                var data = snapshots.docs[0].data();
                if (data.stripe && data.stripe.enable && stripeWithdrawEnabled) {
                    paymentMethodArr.push({ 'text': data.stripe.name, 'value': 'stripe' });
                }
                if (data.razorpay && data.razorpay.enable && razorpayWithdrawEnabled) {
                    paymentMethodArr.push({ 'text': data.razorpay.name, 'value': 'razorpay' });
                }
                if (data.paypal && data.paypal.enable && paypalWithdrawEnabled) {
                    paymentMethodArr.push({ 'text': data.paypal.name, 'value': 'paypal' });
                }
                if (data.flutterwave && data.flutterwave.enable && flutterWaveWithdrawEnabled) {
                    paymentMethodArr.push({ 'text': data.flutterwave.name, 'value': 'flutterwave' });
                }
                $('#withdraw_method').append($("<option></option>")
                        .attr("value", 'bank')
                        .text('Bank Transfer'));
                paymentMethodArr.forEach((listval) => {
                    $('#withdraw_method').append($("<option></option>")
                        .attr("value", listval.value)
                        .text(listval.text));
                })
            }
        })
        emailSetting.get().then(async function (snapshots) {
            var emailSettingData = snapshots.data();
            adminEmail = emailSettingData.userName;
        });
        $("#data-table_processing").hide();
    });
    var userName = '';
    var userContact = '';
    var payoutId = database.collection('tmp').doc().id;
    $(".save_vendor_payout_btn").click(async function () {
        var vendorId = '';
        var vendorEmail = await getVendorEmail(vendorUserId);
        getVendorId(vendorUserId).then(data => {
            vendorId = data;
            var remaining = 0;
            remainingPrice(vendorId).then(data => {
                var remaining = data;
                var withdrawMethod=$('#withdraw_method').val();
                var amount = parseFloat($(".payout_amount").val());
                var note = $(".payout_note").val();
                var date = new Date(Date.now());
                if (isNaN(amount) || amount == " " || amount == null) {
                    $(".error_top").show();
                    $(window).scrollTop(0);
                    $(".error_top").html("");
                    $(".error_top").append("<p>{{trans('lang.vendor_insufficient_payment_error')}}</p>");
                }else if (amount > remaining) {
                    $(".error_top").show();
                    $(window).scrollTop(0);
                    $(".error_top").html("");
                    $(".error_top").append("<p>{{trans('lang.insufficient_payment_error')}}</p>");
                } else if(withdrawMethod==''){
                    $(".error_top").show();
                    $(window).scrollTop(0);
                    $(".error_top").html("");
                    $(".error_top").append("<p>{{trans('lang.select_withdrawal_method')}}</p>");
                }else {
                    database.collection('payouts').doc(payoutId).set({
                        'vendorID': vendorId,
                        'amount': amount,
                        'note': note,
                        'id': payoutId,
                        'paymentStatus': 'Pending',
                        'paidDate': date,
                        'withdrawMethod':withdrawMethod
                    }).then(async function () {
                        if (vendorId != '' && (amount != '' || amount != NaN)) {
                            if (remaining > 0) {
                                price = remaining - amount;
                            }else {
                                price = amount;
                            }
                            database.collection('users').doc(vendorUserId).update({ 'wallet_amount': price });
                        }
                        if (currencyAtRight) {
                            amount = parseInt(amount).toFixed(decimal_degits) + "" + currentCurrency;
                        } else {
                            amount = currentCurrency + "" + parseInt(amount).toFixed(decimal_degits);
                        }
                        var formattedDate = new Date();
                        var month = formattedDate.getMonth() + 1;
                        var day = formattedDate.getDate();
                        var year = formattedDate.getFullYear();
                        month = month < 10 ? '0' + month : month;
                        day = day < 10 ? '0' + day : day;
                        formattedDate = day + '-' + month + '-' + year;
                        var subject = emailTemplatesData.subject;
                        subject = subject.replace(/{userid}/g, vendorUserId);
                        emailTemplatesData.subject = subject;
                        var message = emailTemplatesData.message;
                        message = message.replace(/{userid}/g, vendorUserId);
                        message = message.replace(/{date}/g, formattedDate);
                        message = message.replace(/{amount}/g, amount);
                        message = message.replace(/{payoutrequestid}/g, payoutId);
                        message = message.replace(/{username}/g, userName);
                        message = message.replace(/{usercontactinfo}/g, userContact);
                        emailTemplatesData.message = message;
                        var url = "{{url('send-email')}}";
                        var sendEmailStatus = await sendEmail(url, emailTemplatesData.subject, emailTemplatesData.message, [adminEmail, vendorEmail]);
                        if (sendEmailStatus) {
                            window.location.href = "{{route('payments')}}";
                        }
                    })
                }
            });
        });
    });
    async function getVendorId(vendorUser) {
        var vendorId = '';
        await database.collection('vendors').where('author', "==", vendorUser).get().then(async function (vendorSnapshots) {
            var vendorData = vendorSnapshots.docs[0].data();
            vendorId = vendorData.id;
        });
        return vendorId;
    }
    async function getVendorEmail(vendorUser) {
        var userEmail = '';
        await database.collection('users').where('id', "==", vendorUser).get().then(async function (vendorSnapshots) {
            if (vendorSnapshots.docs[0]) {
                var vendorData = vendorSnapshots.docs[0].data();
                userEmail = vendorData.email;
                userName = vendorData.firstName + " " + vendorData.lastName;
                userContact = vendorData.phoneNumber;
            }
        });
        return userEmail;
    }
    async function sendEmail(url, subject, message, recipients) {
        var checkFlag = false;
        await $.ajax({
            type: 'POST',
            data: {
                subject: subject,
                message: message,
                recipients: recipients
            },
            url: url,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (data) {
                checkFlag = true;
            },
            error: function (xhr, status, error) {
                checkFlag = true;
            }
        });
        return checkFlag;
    }
</script>
@endsection