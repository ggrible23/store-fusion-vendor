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
    @include('layouts.brandvars')
    <link href="{{ asset('assets/plugins/select2/dist/css/select2.min.css') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/css/select2.min.css')) }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <!-- @yield('style') -->
</head>

<body>
    <?php if (isset($_COOKIE['store_panel_color'])) { ?>
    <style type="text/css">
        a, a:hover, a:focus {
            color: <?php echo $_COOKIE['store_panel_color']; ?>;
        }
        .btn-primary, .btn-primary.disabled, .btn-primary:hover, .btn-primary.disabled:hover {
            background: <?php echo $_COOKIE['store_panel_color']; ?>;
            border: 1px solid <?php echo $_COOKIE['store_panel_color']; ?>;
        }
        [type="checkbox"]:checked+label::before {
            border-right: 2px solid <?php echo $_COOKIE['store_panel_color']; ?>;
            border-bottom: 2px solid <?php echo $_COOKIE['store_panel_color']; ?>;
        }
        .form-material .form-control, .form-material .form-control.focus, .form-material .form-control:focus {
            background-image: linear-gradient(<?php echo $_COOKIE['store_panel_color']; ?>, <?php echo $_COOKIE['store_panel_color']; ?>), linear-gradient(rgba(120, 130, 140, 0.13), rgba(120, 130, 140, 0.13));
        }
        .btn-primary.active, .btn-primary:active, .btn-primary:focus, .btn-primary.disabled.active, .btn-primary.disabled:active, .btn-primary.disabled:focus,
        .btn-primary.active.focus, .btn-primary.active:focus, .btn-primary.active:hover, .btn-primary.focus:active, .btn-primary:active:focus,
        .btn-primary:active:hover, .open>.dropdown-toggle.btn-primary.focus, .open>.dropdown-toggle.btn-primary:focus, .open>.dropdown-toggle.btn-primary:hover,
        .btn-primary.focus, .btn-primary:focus, .btn-primary:not(:disabled):not(.disabled).active:focus, .btn-primary:not(:disabled):not(.disabled):active:focus,
        .show>.btn-primary.dropdown-toggle:focus {
            background: <?php echo $_COOKIE['store_panel_color']; ?>;
            border-color: <?php echo $_COOKIE['store_panel_color']; ?>;
            box-shadow: 0 0 0 0.2rem <?php echo $_COOKIE['store_panel_color']; ?>;
        }
        .error { color: red; }
    </style>
    <?php } ?>

    <div class="siddhi-checkout siddhi-checkout-payment">
        <div class="container position-relative">
            <div class="container position-relative">
                <div class="py-5 row">
                    <div class="col-md-12 mb-3">
                        <div>
                            <div class="siddhi-cart-item mb-3 rounded shadow-sm bg-white overflow-hidden">
                                <div id="step1" class="step">
                                    <h5>{{trans('lang.momo_number')}}</h5>
                                    <p class="text-muted">{{trans('lang.momo_number_subtitle')}}</p>

                                    <form id="mtnForm" method="POST" action="{{ route('payment.mtnmomo.request') }}">
                                        @csrf
                                        <div class="mb-3">
                                            <label class="form-label">{{trans('lang.phone_number_mtn')}}</label>
                                            <input type="tel" name="phone" id="phone" class="form-control" placeholder="e.g. 25677xxxxxx" required>
                                        </div>

                                        <div class="d-flex justify-content-between">
                                            <a href="{{ route('subscription-plans.checkout', ['id' => $planId ?? '']) }}" class="btn ec-btn-ghost">{{ trans('lang.back') }}</a>
                                            <button type="submit" class="btn ec-btn-brand" id="submitPhone">
                                                {{trans('lang.request_payment')}}
                                            </button>
                                        </div>
                                    </form>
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
    <script src="{{ asset('js/jquery.validate.js') . '?v=' . @filemtime(public_path('js/jquery.validate.js')) }}"></script>

    <script type="text/javascript">
        $(document).ready(function() {
            const csrfToken = $('meta[name="csrf-token"]').attr('content');
            
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                }
            });
            
            $('#submitPhone').click(function(e) {
                e.preventDefault();

                let phone = $('#phone').val();
                if (!phone) {
                    $('#errorMessage').text("{{ trans('lang.please_enter_phone_number') }}").removeClass('d-none');
                    return;
                }

                $('#errorMessage, #successMessage').addClass('d-none');
                $('#submitPhone')
                    .prop('disabled', true)
                    .html('<span class="spinner-border spinner-border-sm me-2"></span>{{ trans("lang.processing") }}...');
                
                $.ajax({
                    url: '{{ route("payment.mtnmomo.request") }}',
                    method: 'POST',
                    data: JSON.stringify({
                        phone: phone,
                        _token: csrfToken
                    }),
                    dataType: 'json',
                    contentType: 'application/json',
                    success: function(response) {
                        if (response.success === true) {
                            $('#step1').addClass('d-none');
                            $('#step2').removeClass('d-none');
                            startPolling(response.reference || 'unknown');
                        } else {
                            $('#errorMessage')
                                .text(response.message || "{{ trans('lang.payment_request_failed') }}")
                                .removeClass('d-none');
                            
                            if (response.redirect_url) {
                                setTimeout(function() {
                                    window.location.href = response.redirect_url;
                                }, 3000);
                            }
                        }
                    },
                    error: function(xhr) {
                        let msg = "{{ trans('lang.something_went_wrong') }}";
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                            if (xhr.responseJSON.redirect_url) {
                                setTimeout(function() {
                                    window.location.href = xhr.responseJSON.redirect_url;
                                }, 3000);
                            }
                        } else if (xhr.status === 419) {
                            msg = "{{ trans('lang.csrf_token_mismatch') }}";
                        } else if (xhr.status === 422) {
                            msg = "{{ trans('lang.validation_error') }}: " + (xhr.responseJSON?.errors?.phone?.[0] || "{{ trans('lang.invalid_phone') }}");
                        }
                        $('#errorMessage').text(msg).removeClass('d-none');
                    },
                    complete: function() {
                        $('#submitPhone')
                            .prop('disabled', false)
                            .html("{{ trans('lang.request_payment') }}");
                    }
                });
            });

            let pollTimer = null;

            function startPolling(reference) {
                let attempts = 0;
                const max = 120;

                pollTimer = setInterval(function() {
                    attempts++;
                    
                    if (attempts > max) {
                        clearInterval(pollTimer);
                        $('#errorMessage').text("{{ trans('lang.payment_timed_out') }}").removeClass('d-none');
                        $('#step2').addClass('d-none');
                        $('#step1').removeClass('d-none');
                        return;
                    }

                    $.ajax({
                        url: '{{ route("payment.mtnmomo.check") }}',
                        method: 'POST',
                        data: JSON.stringify({
                            reference: reference,
                            _token: csrfToken
                        }),
                        dataType: 'json',
                        contentType: 'application/json',
                        success: function(resp) {
                            if (resp.success && resp.status === 'SUCCESS') {
                                clearInterval(pollTimer);
                                $('#step2').addClass('d-none');
                                $('#successMessage').text("{{ trans('lang.payment_successful_redirecting') }}").removeClass('d-none');
                                setTimeout(() => {
                                    window.location.href = resp.redirect || '{{ route("success") }}';
                                }, 2000);
                            } else if (!resp.success) {
                                clearInterval(pollTimer);
                                $('#errorMessage').text(resp.message || "{{ trans('lang.payment_failed') }}").removeClass('d-none');
                                $('#step2').addClass('d-none');
                                $('#step1').removeClass('d-none');
                                
                                if (resp.redirect_url) {
                                    setTimeout(() => {
                                        window.location.href = resp.redirect_url;
                                    }, 3000);
                                }
                            }
                        },
                        error: function(err) {
                            console.warn("Poll error (continuing):", err);
                            if (err.status === 419) {
                                clearInterval(pollTimer);
                                $('#errorMessage').text("{{ trans('lang.session_expired_refresh') }}").removeClass('d-none');
                            }
                        }
                    });
                }, 5000);
            }

            window.cancelPolling = function() {
                if (pollTimer) clearInterval(pollTimer);
                $('#step2').addClass('d-none');
                $('#step1').removeClass('d-none');
            };
        });
    </script>
</body>