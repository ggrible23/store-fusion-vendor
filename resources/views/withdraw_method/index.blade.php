@extends('layouts.app')
@section('content')
<div class="page-wrapper listings-page withdraw-method-list">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{trans('lang.withdrawal_method')}}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.withdraw_method_table_text') }}</p>
                </div>
                <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{!! route('withdraw-method.create') !!}" class="btn ec-head-btn"><i class="mdi mdi-plus"></i> {{trans('lang.add_withdrawal_method')}}</a>
                </div>
            </div>


            <div class="card ec-card ec-list-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">{{trans('lang.withdrawal_method')}} {{ trans('lang.list') }}</h5>
                    <span id="ec-export-mount"></span>
                </div>
                <div class="card-body">
                    <div class="list-data" id="list-data">
                    </div>

                </div>
            </div>
        </div>
    </div>
<div class="modal fade" id="addMethodModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered location_modal">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><span id="method_title"></span> - {{trans('lang.update_withdrawal_method')}}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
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
                <button type="button" class="btn ec-btn-ghost" data-dismiss="modal" aria-label="Close">{{trans('lang.close')}}</button>
            </div>
        </div>
    </div>
</div>
@endsection
@section('scripts')
<script type="text/javascript">
    var database = firebase.firestore();
    var vendorUserId = "{{ $vendorUserId }}";
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";
    var pagesize = 10;
    var docId = '';
    var append_list = '';
    var stripeObj = '';
    var razorpayObj = '';
    var paypalObj = '';
    var flutterwaveObj = '';
    var razorpayWithdrawEnabled = false;
    let currentPermissions = {
        isActive: true   
    };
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
    var ref;   
    // $(document).ready(async function () {
    document.addEventListener("DOMContentLoaded", async function() {
         if (authRole === 'employee') {               
            const perm = await getEmployeePermissionForTitle(vendorUserId, "Withdraw Method");

            currentPermissions = {
                isActive: perm.isActive ?? false
            };

            if (!currentPermissions.isActive) {             
                alert('{{ trans("lang.no_permission") }}');
                $('#list-data').html('<p class="text-center text-danger font-weight-bold">{{ trans("lang.no_permission") }}</p>');
                $('.title-head .btn').remove(); // optional: remove add button too
                return;
            }
        }
        $(document.body).on('click', '.redirecttopage', function () {
            var url = $(this).attr('data-url');
            window.location.href = url;
        });
        jQuery("#data-table_processing").show();
        append_list = document.getElementById('list-data');
        append_list.innerHTML = '';
        if(authRole == 'vendor'){
                // Payout methods are keyed by userId = the owning author, i.e.
                // per OWNER, not per store — one vendor with several stores has
                // exactly one set of methods, so no per-store fan-out is needed.
                ref = database.collection('withdraw_method').where('userId', '==', vendorUserId);
        }else{
            // Employee: same owner key, resolved from the store they work at.
            // Read that one store by its id directly (never a docs[0] query)
            // and ALWAYS define `ref` — the poll interval below would spin
            // forever if it stayed undefined.
            var authorId = vendorUserId;
            if (empVendorId) {
                try {
                    var storeSnap = await database.collection('vendors').doc(empVendorId).get();
                    if (storeSnap.exists && storeSnap.data().author) {
                        authorId = storeSnap.data().author;
                    }
                } catch (error) {
                    console.error('Error fetching vendor:', error);
                }
            }
            ref = database.collection('withdraw_method').where('userId', '==', authorId);
        }
        var refInterval = setInterval(function () {
            if (ref) {
                clearInterval(refInterval);
                ref.get().then(async function (snapshots) {
                    var html = '';
                    if(snapshots.docs.length > 0){
                        html = await getListData(snapshots);
                        if(html != ''){
                            append_list.innerHTML = html;
                            append_list.innerHTML = html;
                        }else{
                            html = html + '<p class="text-center font-weight-bold">{{trans("lang.no_record_found")}}</p>'
                            append_list.innerHTML = html;
                        }
                    }else{
                        html = html + '<p class="text-center font-weight-bold">{{trans("lang.no_record_found")}}</p>'
                        append_list.innerHTML = html;
                    }
                    jQuery("#data-table_processing").hide();
                });
            }
        }, 100);
    });
    async function getListData(snapshots) {
        var data = snapshots.docs[0].data();
        docId = data.id;
        if (!data.hasOwnProperty('stripe') && !data.hasOwnProperty('razorpay') && !data.hasOwnProperty('paypal') && !data.hasOwnProperty('flutterwave')) {
            return '<p class="text-center font-weight-bold">{{trans("lang.no_record_found")}}</p>';
        }
        var paymentMethodArr = {};
        if (data.hasOwnProperty('stripe') && stripeWithdrawEnabled) {
            paymentMethodArr['stripe'] = data.stripe;
            stripeObj = data.stripe;
        }
        if (data.hasOwnProperty('razorpay') && razorpayWithdrawEnabled) {
            paymentMethodArr['razorpay'] = data.razorpay;
            razorpayObj = data.razorpay;
        }
        if (data.hasOwnProperty('paypal') && paypalWithdrawEnabled) {
            paymentMethodArr['paypal'] = data.paypal;
            paypalObj = data.paypal;
        }
        if (data.hasOwnProperty('flutterwave') && flutterWaveWithdrawEnabled) {
            paymentMethodArr['flutterwave'] = data.flutterwave;
            flutterwaveObj = data.flutterwave;
        }
        html = '';
        $.each(paymentMethodArr, function(key, data) {
            // detail line under the name: whichever identifier this gateway stores
            var detail = data.accountId || data.email || data.accountNumber || '';
            html = html + '<div class="ec-wm-row method ' + data.name + '">';
                html = html + '<span class="ec-wm-row-logo"><img src="{!! asset("images/'+key+'.png") !!}" alt="' + data.name + '"></span>';
                html = html + '<span class="ec-wm-row-text"><span class="ec-wm-row-name">' + data.name + '</span>' + (detail ? '<span class="ec-wm-row-detail">' + detail + '</span>' : '') + '</span>';
                html = html + '<span class="action-btn ec-actions">';
                    html = html + '<a href="javascript:void(0)" data-method="' + data.name + '" name="action_edit" class="action-edit ec-act" title="{{trans("lang.edit")}}"><i class="mdi mdi-lead-pencil"></i></a>';
                    html = html + '<a id="' + data.name + '" name="action_delete" class="action-delete ec-act ec-act-danger" href="javascript:void(0)" title="{{trans("lang.remove")}}"><i class="mdi mdi-delete-outline"></i></a>';
                html = html + '</span>';
            html = html + '</div>';
        });
        return html;
    }
    $(document).on("click", "a[name='action_delete']", function (e) {
        ecConfirm("{{trans('lang.app_payment_method_delete_alert')}}").then(async function (ecOk) {
 if (!ecOk) return;
            var name = this.id;
            if (name == 'Stripe') {
                database.collection('withdraw_method').doc(docId).update({
                    'stripe': firebase.firestore.FieldValue.delete(),
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
            }
            if (name == 'FlutterWave') {
                database.collection('withdraw_method').doc(docId).update({
                    'flutterwave': firebase.firestore.FieldValue.delete(),
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
            }
            if (name == 'RazorPay') {
                database.collection('withdraw_method').doc(docId).update({
                    'razorpay': firebase.firestore.FieldValue.delete(),
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
            }
            if (name == 'PayPal') {
                database.collection('withdraw_method').doc(docId).update({
                    'paypal': firebase.firestore.FieldValue.delete(),
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
            }
        });
    });
    $(document).on("click", "a[name='action_edit']", function (e) {
        var paymentMethod = $(this).attr('data-method');
        if (paymentMethod == 'Stripe') {
            var html = '';
            html = html + '<input type="hidden" value="'+paymentMethod+'" id="method_name">';
            html = html + '<div class="mb-3 w-100">';
                html = html + '<label class="ec-form-label">{{trans('lang.app_setting_accountId')}}</label>';
            html = html + '<div class="ec-fcol">';
                    html = html + '<input type="text" class="form-control stripe_accountId" value="' + stripeObj.accountId + '">';
                    html = html + '<div class="ec-form-help">';
                        html = html + '{!! trans('lang.app_setting_stripe_accountId_help') !!}';
                    html = html + '</div>';
                html = html + '</div>';
            html = html + '</div>';
        } else if (paymentMethod == 'RazorPay') {
            var html = '';
            html = html + '<input type="hidden" value="'+paymentMethod+'" id="method_name">';
            html = html + '<div class="mb-3 w-100">';
                html = html + '<label class="ec-form-label">{{trans('lang.app_setting_accountId')}}</label>';
                html = html + '<div class="ec-fcol">';
            html         = html + '<input type="text" class="form-control razorpay_accountId" value="' + razorpayObj.accountId + '">';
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
                    html = html + '<input type="text" class="form-control paypalEmail" value="' + paypalObj.email + '">';
                    html = html + '<div class="ec-form-help">';
                            html = html + ' {!! trans('lang.app_setting_paypal_email_help') !!}';
                    html = html + '</div>';
                html = html + '</div>';
            html = html + '</div>';
        }else if (paymentMethod == 'FlutterWave') {
            var html = '';
            html = html + '<input type="hidden" value="'+paymentMethod+'" id="method_name">';
            html = html + '<div class="mb-3 w-100">';
                html = html + '<label class="ec-form-label">{{trans('lang.app_setting_flutterwave_accountnumber')}}</label>';
                html = html + '<div class="ec-fcol">';
                    html = html + '<input type="text" class=" form-control flutterwave_accountNumber" value="' + flutterwaveObj.accountNumber + '">';
                    html = html + '<div class="ec-form-help">';
                        html = html + '{!! trans('lang.app_setting_flutterwave_accountnumber_help') !!}';
                    html = html + '</div>';
                html = html + '</div>';
            html = html + '</div>';
            html = html + '<div class="mb-3 w-100">';
                html = html + '<label class="ec-form-label">{{trans('lang.app_setting_flutterwave_bankcode')}}</label>';
                html = html + '<div class="ec-fcol">';
                    html = html + '<input type="text" class=" form-control flutterwave_bankCode" value="' + flutterwaveObj.bankCode + '">';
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
    $("#add-method-btn").click(function () {
        var methodName = $("#method_name").val();
        var id = docId;
        if (methodName == 'Stripe') {
            var accountId = $('.stripe_accountId').val();
            if (accountId == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.app_setting_stripe_accountId_error')}}</p>");
                window.scrollTo(0, 0);
            } else {
                var stripeObject = { 'name': methodName, 'accountId': accountId}
                database.collection('withdraw_method').doc(id).update({
                    'stripe': stripeObject,
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
            }
        } else if (methodName == 'RazorPay') {
            var accountId = $('.razorpay_accountId').val();
            if (accountId == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.app_setting_razorpay_accountId_error')}}</p>");
                window.scrollTo(0, 0);
            } else {
                var razorpayObject = { 'name': methodName, 'accountId': accountId}
                database.collection('withdraw_method').doc(id).update({
                    'razorpay': razorpayObject,
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
            }
        } else if (methodName == 'PayPal') {
            var email = $('.paypalEmail').val();
            if (email == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{trans('lang.app_setting_paypal_email_help')}}</p>");
                window.scrollTo(0, 0);
            } else {
                var paypalObject = { 'name': methodName, 'email': email}
                database.collection('withdraw_method').doc(id).update({
                    'paypal': paypalObject,
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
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
                    'accountNumber': accountNumber,
                    'bankCode': bankCode,
                }
                database.collection('withdraw_method').doc(id).update({
                    'flutterwave': flutterwaveObj,
                }).then(function (result) {
                    window.location.href = '{{ route("withdraw-method")}}';
                })
            }
        }
    })
</script>
@endsection