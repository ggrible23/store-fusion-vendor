{{-- ============================================================
     Shared SECURE payment broker (front-end), ported from foodie-web.
     Every gateway is started through the server-side broker: the secret
     never reaches the browser and the payment is verified server-side
     before the subscription is activated.
     ============================================================ --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Pull the real server message out of a failed jqXHR (422/502 land here).
    function paymentErrorMessage(xhr, fallback) {
        try {
            if (xhr && xhr.responseJSON && xhr.responseJSON.message) return xhr.responseJSON.message;
            if (xhr && xhr.responseText) {
                var j = JSON.parse(xhr.responseText);
                if (j && j.message) return j.message;
            }
        } catch (e) {}
        return fallback || "{{ trans('lang.payment_request_failed') }}";
    }

    // Always drop the processing overlay before surfacing a payment error.
    function paymentError(msg) {
        $("#data-table_processing").hide();
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'error', text: msg || "{{ trans('lang.payment_request_failed') }}" });
        } else {
            alert(msg || "{{ trans('lang.payment_request_failed') }}");
        }
    }

    // ── Razorpay (opens inline, no redirect) ───────────────────────────────
    function startRazorpayCheckout(amount, name) {
        $.ajax({
            type: 'POST',
            url: "<?php echo route('payments.razorpay.order'); ?>",
            data: { _token: '<?php echo csrf_token(); ?>' },
            dataType: 'json'
        }).done(function (res) {
            if (!res || !res.status || !res.order_id || !res.key) {
                paymentError((res && res.message) ? res.message : null);
                return;
            }
            var rzp = new Razorpay({
                key: res.key,
                order_id: res.order_id,
                amount: res.amount,
                currency: res.currency,
                name: "{{ $_COOKIE['application_name'] ?? config('app.name') }}",
                description: "{{ trans('lang.subscription_payment') }}",
                prefill: { name: name || '' },
                theme: { color: '<?php echo $_COOKIE['store_panel_color'] ?? '#FF6839'; ?>' },
                handler: function (response) {
                    $.ajax({
                        type: 'POST',
                        url: "<?php echo route('payments.razorpay.verify'); ?>",
                        data: {
                            _token: '<?php echo csrf_token(); ?>',
                            razorpay_payment_id: response.razorpay_payment_id,
                            razorpay_order_id: response.razorpay_order_id,
                            razorpay_signature: response.razorpay_signature
                        },
                        dataType: 'json'
                    }).done(function (v) {
                        if (v && v.status && v.verified) {
                            window.location.href = v.redirect || "<?php echo route('success'); ?>";
                        } else {
                            paymentError((v && v.message) ? v.message : "{{ trans('lang.payment_failed') }}");
                        }
                    }).fail(function (xhr) {
                        paymentError(paymentErrorMessage(xhr, "{{ trans('lang.payment_failed') }}"));
                    });
                }
            });
            rzp.on('payment.failed', function (resp) {
                paymentError((resp && resp.error) ? resp.error.description : "{{ trans('lang.payment_failed') }}");
            });
            $("#data-table_processing").hide();
            rzp.open();
        }).fail(function (xhr) {
            paymentError(paymentErrorMessage(xhr));
        });
    }

    // Generic hosted-gateway start: POST to the broker's init endpoint (secret +
    // amount stay server-side) and redirect to the returned gateway URL.
    function startHostedCheckout(url) {
        $.ajax({
            type: 'POST', url: url, data: { _token: '<?php echo csrf_token(); ?>' }, dataType: 'json'
        }).done(function (res) {
            if (res && res.status && res.url) {
                window.location.href = res.url;
            } else {
                paymentError((res && res.message) ? res.message : null);
            }
        }).fail(function (xhr) {
            paymentError(paymentErrorMessage(xhr));
        });
    }

    // MTN MoMo — ask for the mobile number, request-to-pay server-side, then poll.
    function startMtnmomoCheckout() {
        $("#data-table_processing").hide();
        Swal.fire({
            title: "{{ trans('lang.momo_number') }}",
            input: 'tel',
            inputLabel: "{{ trans('lang.phone_number_mtn') }}",
            inputPlaceholder: 'e.g. 46733123453',
            confirmButtonText: "{{ trans('lang.pay') }}",
            showCancelButton: true,
            inputValidator: function (v) { if (!v) return "{{ trans('lang.please_enter_phone_number') }}"; }
        }).then(function (result) {
            if (!result.value) return;
            Swal.fire({
                title: "{{ trans('lang.request_payment') }}",
                text: "{{ trans('lang.momo_number_subtitle') }}",
                allowOutsideClick: false,
                didOpen: function () { Swal.showLoading(); }
            });
            $.ajax({
                type: 'POST',
                url: "<?php echo route('payments.mtnmomo.init'); ?>",
                data: { _token: '<?php echo csrf_token(); ?>', phone: result.value },
                dataType: 'json'
            }).done(function (res) {
                if (!res || !res.status) { Swal.close(); paymentError((res && res.message) ? res.message : null); return; }
                var tries = 0;
                var poll = setInterval(function () {
                    tries++;
                    $.ajax({
                        type: 'POST', url: "<?php echo route('payments.mtnmomo.status'); ?>",
                        data: { _token: '<?php echo csrf_token(); ?>' }, dataType: 'json'
                    }).done(function (s) {
                        if (s && s.done) {
                            clearInterval(poll);
                            if (s.status === 'SUCCESSFUL' && s.redirect) { window.location.href = s.redirect; }
                            else { Swal.close(); paymentError(s.message || "{{ trans('lang.payment_failed') }}"); }
                        }
                    });
                    if (tries > 40) { clearInterval(poll); Swal.close(); paymentError("{{ trans('lang.payment_timed_out') }}"); }
                }, 3000);
            }).fail(function (xhr) { Swal.close(); paymentError(paymentErrorMessage(xhr)); });
        });
    }

    // Gateway → broker start. Everything except wallet (internal balance) and
    // razorpay/mtnmomo (which have their own UX) is a hosted redirect.
    var EC_PAY_INIT = {
        stripe:      "<?php echo route('payments.stripe.session'); ?>",
        paypal:      "<?php echo route('payments.paypal.order'); ?>",
        paystack:    "<?php echo route('payments.paystack.init'); ?>",
        flutterwave: "<?php echo route('payments.flutterwave.init'); ?>",
        mercadopago: "<?php echo route('payments.mercadopago.init'); ?>",
        xendit:      "<?php echo route('payments.xendit.init'); ?>",
        paymongo:    "<?php echo route('payments.paymongo.init'); ?>",
        midtrans:    "<?php echo route('payments.midtrans.init'); ?>",
        cashfree:    "<?php echo route('payments.cashfree.init'); ?>",
        instamojo:   "<?php echo route('payments.instamojo.init'); ?>",
        foloosi:     "<?php echo route('payments.foloosi.init'); ?>",
        orangepay:   "<?php echo route('payments.orangepay.init'); ?>",
        phonepe:     "<?php echo route('payments.phonepe.init'); ?>",
        payfast:     "<?php echo route('payments.payfast.init'); ?>"
    };

    function startSecurePayment(method, authorName) {
        if (method === 'razorpay') { startRazorpayCheckout(null, authorName); return true; }
        if (method === 'mtnmomo')  { startMtnmomoCheckout(); return true; }
        if (EC_PAY_INIT[method])   { startHostedCheckout(EC_PAY_INIT[method]); return true; }
        return false;
    }
</script>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
