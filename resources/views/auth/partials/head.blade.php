{{-- Shared <head> for the guest pages (login / register / phone register / forgot password).
     Split layout ported from goride-owner: dark branding panel on the left, white form panel
     on the right. The accent is the restaurant panel colour: first paint uses the
     store_panel_color cookie (written by the login page from Firestore
     globalSettings.store_panel_color), then applyAdminTheme() repaints live from Firestore. --}}
@php
    $ec_app   = $_COOKIE['application_name'] ?? config('app.name');
    $ec_meta  = $_COOKIE['meta_title'] ?? '';
    $ec_title = $ec_meta ?: $ec_app;
    $ec_hex = ltrim($_COOKIE['store_panel_color'] ?? '#844AEF', '#');
    if (strlen($ec_hex) === 3) {
        $ec_hex = $ec_hex[0].$ec_hex[0].$ec_hex[1].$ec_hex[1].$ec_hex[2].$ec_hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $ec_hex)) {
        $ec_hex = '844AEF';
    }
    $ec_r = hexdec(substr($ec_hex, 0, 2));
    $ec_g = hexdec(substr($ec_hex, 2, 2));
    $ec_b = hexdec(substr($ec_hex, 4, 2));
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title id="app_name">{{ $ec_title }}</title>
    <link rel="icon" id="favicon" type="image/x-icon" href="{{ !empty($_COOKIE['favicon']) ? str_replace('images/', 'images%2F', $_COOKIE['favicon']) : asset('images/logo-light-icon.png') }}">
    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Styles -->
    <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') . '?v=' . @filemtime(public_path('assets/plugins/bootstrap/css/bootstrap.min.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/icons/font-awesome/css/font-awesome.css') . '?v=' . @filemtime(public_path('css/icons/font-awesome/css/font-awesome.css')) }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/select2/dist/css/select2.min.css') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/css/select2.min.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/toastr.min.css') . '?v=' . @filemtime(public_path('css/toastr.min.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}?v={{ file_exists(public_path('css/style.css')) ? filemtime(public_path('css/style.css')) : '' }}" rel="stylesheet">
    <style>
        :root {
            --admin-panel-color: {{ '#'.$ec_hex }};
            --admin-panel-rgb: {{ "$ec_r, $ec_g, $ec_b" }};
            --brand: var(--admin-panel-color);
            --brand-rgb: var(--admin-panel-rgb);
        }
    </style>
    <style type="text/css">
        * { box-sizing: border-box; }
        body.foodie-auth { margin: 0; font-family: 'Urbanist', 'Nunito', sans-serif; background: #fff; }

        .auth-split { display: flex; min-height: 100vh; }

        /* ---- Left branding panel ---- */
        .auth-brand {
            flex: 1 1 52%;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px;
            background:
                radial-gradient(circle at 22% 18%, rgba(var(--brand-rgb), .22), transparent 42%),
                radial-gradient(circle at 82% 85%, rgba(var(--brand-rgb), .14), transparent 40%),
                linear-gradient(160deg, #0b0f18 0%, #10151f 60%, #0b0f18 100%);
        }
        .auth-brand::before {
            content: ''; position: absolute; width: 540px; height: 540px; border-radius: 50%;
            background: rgba(var(--brand-rgb), .10); top: -160px; right: -160px;
        }
        .auth-brand::after {
            content: ''; position: absolute; width: 380px; height: 380px; border-radius: 50%;
            border: 1px solid rgba(var(--brand-rgb), .18); bottom: -120px; left: -110px;
        }
        .auth-brand-inner { position: relative; z-index: 2; text-align: center; max-width: 620px; }
        .auth-brand-logo { max-width: 210px; margin-bottom: 34px; }
        .auth-brand-inner h1 { color: #fff; font-size: 34px; line-height: 1.2; font-weight: 800; margin: 0 0 16px; white-space: nowrap; }
        .auth-brand-inner h1 span { color: var(--brand); }
        .auth-brand-inner p { color: rgba(255, 255, 255, .62); font-size: 16px; line-height: 1.7; margin: 0; }

        /* ---- Right form panel ---- */
        .auth-form-wrap {
            flex: 1 1 48%;
            display: flex; align-items: center; justify-content: center;
            padding: 40px 24px; background: #fff;
        }
        .auth-card { width: 100%; max-width: 400px; }
        .auth-logo { max-width: 150px; margin-bottom: 30px; }
        .auth-card h2 { font-size: 28px; font-weight: 800; color: #0C111C; margin: 0 0 8px; }
        .auth-sub { color: #8a90a6; font-size: 15px; margin: 0 0 30px; }

        .auth-field { margin-bottom: 18px; }
        .auth-field > label { display: block; font-size: 14px; font-weight: 600; color: #3b4060; margin-bottom: 8px; }
        .auth-field input,
        .auth-field .select2-container--default .select2-selection--single {
            width: 100%; border: 1px solid #e2e6ef; border-radius: 12px; padding: 14px 16px;
            font-size: 15px; color: #0C111C; outline: none; background: #fff;
            transition: border-color .15s, box-shadow .15s; font-family: inherit; height: auto;
            box-shadow: none;
        }
        .auth-field input::placeholder { color: #b3b9c9; }
        .auth-field input:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(var(--brand-rgb), .18); }
        .auth-field input[readonly] { background: #f7f8fb; color: #6b7280; }
        .auth-field .select2-container { width: 100% !important; margin-bottom: 12px; }
        .auth-field .select2-selection__rendered { padding: 0 !important; line-height: 1.4 !important; }
        .auth-field .select2-selection__arrow { top: 12px !important; right: 8px !important; }

        /* Country code + phone number as one joined control (PhonePicker from phone-picker.js) */
        .auth-field .phone-box { display: flex; align-items: stretch; width: 100%; gap: 0; }
        .auth-field .phone-box .ql-cc { flex: 0 0 auto; }
        .auth-field .phone-box .ql-cc-btn {
            height: 100%; min-height: 52px; padding: 0 14px; border: 1px solid #e2e6ef; border-right: 0;
            border-radius: 12px 0 0 12px; background: #fff; font-size: 15px; font-weight: 600; color: #0C111C; font-family: inherit;
        }
        .auth-field .phone-box .ql-cc-btn .mdi { font-size: 16px; }
        .auth-field .phone-box .ql-cc-menu { width: 320px; z-index: 1060; }
        .auth-field .phone-box .ql-cc-search { width: 100%; border: 1px solid #e2e6ef; border-radius: 10px; padding: 10px 12px; font-size: 14px; outline: none; }
        .auth-field .phone-box .ql-cc-search:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(var(--brand-rgb), .18); }
        .auth-field .phone-box .ql-cc-item:hover { background: var(--brand); color: #fff; }
        .auth-field .phone-box .ql-cc-item.is-active { background: rgba(var(--brand-rgb), .08); }
        .auth-field .phone-box .form-control.user_phone {
            flex: 1 1 auto; min-width: 0; width: auto; height: auto; margin: 0;
            border: 1px solid #e2e6ef; border-radius: 0 12px 12px 0 !important; padding: 14px 16px 14px 12px !important;
            font-size: 15px; color: #0C111C; background: #fff; box-shadow: none; font-family: inherit; line-height: 1.5;
        }
        .auth-field .phone-box .form-control.user_phone:focus { border-color: var(--brand); box-shadow: 0 0 0 3px rgba(var(--brand-rgb), .18); position: relative; z-index: 2; }
        .auth-field .phone-box:focus-within .ql-cc-btn { border-color: var(--brand); }
        /* until the picker mounts, the native select is a visible fallback instead of a blank gap */
        .auth-field .phone-box select.country_code { max-width: 110px; border: 1px solid #e2e6ef; border-right: 0; border-radius: 12px 0 0 12px; background: #fff; font-family: inherit; }
        .auth-field .phone-box .err { flex-basis: 100%; }

        /* Country dropdown (select2 list) — restore readable, wide list */
        .select2-container--open .select2-dropdown {
            min-width: 300px !important; border: 1px solid #e2e6ef; border-radius: 12px;
            overflow: hidden; box-shadow: 0 12px 30px rgba(12, 17, 28, .12); margin-top: 4px;
        }
        .select2-dropdown .select2-search--dropdown { padding: 10px; }
        .select2-dropdown .select2-search__field { border: 1px solid #e2e6ef !important; border-radius: 8px; padding: 8px 10px; outline: none; }
        .select2-results__option { padding: 9px 14px; font-size: 14px; color: #3b4060; white-space: nowrap; }
        .select2-results__option .img-flag { max-width: 22px; margin-right: 8px; vertical-align: middle; }
        .select2-container--default .select2-results__option--highlighted[aria-selected] { background: var(--brand); color: #fff; }
        .select2-container--default .select2-results__option[aria-selected=true] { background: rgba(var(--brand-rgb), .12); color: #0C111C; }

        /* Role radios (Owner / Employee) as pill choices */
        .auth-roles { display: flex; gap: 10px; }
        .auth-role { position: relative; flex: 1 1 0; }
        /* style.css hides real radios off-screen and draws a fake control on `label` via
           [type=radio] + label::before/::after (0,2,x) — these selectors out-rank it. */
        .auth-roles .auth-role input[type="radio"] { position: absolute; opacity: 0; width: 0; height: 0; margin: 0; left: 0; }
        .auth-roles .auth-role input[type="radio"] + label,
        .auth-roles .auth-role input[type="radio"]:checked + label,
        .auth-roles .auth-role input[type="radio"]:not(:checked) + label {
            position: static; display: flex; align-items: center; justify-content: center; gap: 8px; margin: 0; cursor: pointer;
            height: auto; line-height: 1.3; border: 1px solid #e2e6ef; border-radius: 12px; padding: 12px 14px; font-size: 14px; font-weight: 600;
            color: #3b4060; background: #fff; transition: border-color .15s, background .15s, color .15s;
        }
        /* no radio circle: the highlighted pill alone shows the selection */
        .auth-roles .auth-role input[type="radio"] + label::before,
        .auth-roles .auth-role input[type="radio"]:checked + label::before,
        .auth-roles .auth-role input[type="radio"]:not(:checked) + label::before,
        .auth-roles .auth-role input[type="radio"] + label::after,
        .auth-roles .auth-role input[type="radio"]:checked + label::after,
        .auth-roles .auth-role input[type="radio"]:not(:checked) + label::after { content: none !important; display: none !important; }
        .auth-roles .auth-role input[type="radio"]:checked + label { border-color: var(--brand); background: rgba(var(--brand-rgb), .08); color: var(--brand); }
        .auth-roles .auth-role input[type="radio"]:focus-visible + label { box-shadow: 0 0 0 3px rgba(var(--brand-rgb), .18); }

        .auth-links { display: flex; justify-content: flex-end; margin: -6px 0 18px; }
        .auth-links a { color: var(--brand); font-size: 14px; font-weight: 600; text-decoration: none; }
        .auth-links a:hover { text-decoration: underline; color: var(--brand); }

        .auth-btn {
            width: 100%; border: none; border-radius: 12px; padding: 15px; font-size: 16px; font-weight: 700;
            background: var(--brand); color: #fff; cursor: pointer; font-family: inherit; display: block;
            box-shadow: 0 8px 20px rgba(var(--brand-rgb), .34); transition: box-shadow .15s, transform .06s; text-align: center;
        }
        /* style.css paints a:hover/a:focus in the brand colour — keep button text readable on the brand fill */
        .auth-btn, a.auth-btn, a.auth-btn:hover, a.auth-btn:focus, .auth-btn:hover, .auth-btn:focus { color: #fff !important; text-decoration: none; }
        .auth-btn:hover { box-shadow: 0 10px 26px rgba(var(--brand-rgb), .46); }
        .auth-btn:active { transform: translateY(1px); }
        .auth-btn + .auth-btn, .auth-btn-outline + .auth-btn { margin-top: 12px; }
        /* Secondary actions (Login with Phone / Email, Sign up with phone, Already an account? Sign In)
           are centred underlined text links, not outline buttons. Same class keeps ids / handlers intact. */
        .auth-btn-outline, a.auth-btn-outline, button.auth-btn-outline {
            display: block; width: 100%; text-align: center; margin: 14px 0 0;
            background: none !important; border: 0 !important; box-shadow: none !important; padding: 4px 0;
            font-size: 14px; font-weight: 600; font-family: inherit; cursor: pointer; line-height: 1.4;
            color: var(--brand) !important; text-decoration: underline; text-underline-offset: 3px; filter: none !important; outline: none;
        }
        .auth-btn-outline:hover, a.auth-btn-outline:hover, button.auth-btn-outline:hover,
        .auth-btn-outline:focus, a.auth-btn-outline:focus, button.auth-btn-outline:focus,
        .auth-btn-outline:active, a.auth-btn-outline:active, button.auth-btn-outline:active { color: var(--brand) !important; text-decoration: underline; background: none !important; filter: none !important; }
        .auth-btn-outline .fa, .auth-btn-outline .mdi { margin-right: 4px; text-decoration: none; }
        .auth-btn:focus, .auth-btn:active, a.auth-btn:focus, a.auth-btn:active, .auth-btn:hover, a.auth-btn:hover { outline: none; filter: none !important; background: var(--brand) !important; color: #fff !important; }

        .auth-or { display: flex; align-items: center; gap: 14px; margin: 22px 0; color: #b3b9c9; font-size: 13px; }
        .auth-or::before, .auth-or::after { content: ''; flex: 1; height: 1px; background: #e9ecf3; }

        .auth-alert {
            border-radius: 10px; padding: 12px 16px; margin-bottom: 18px; font-size: 14px;
            background: #fdecec; color: #c0392b; border: 1px solid #f6c9c9;
        }
        .auth-alert-success { background: #e8f8ef; color: #1e7f4c; border-color: #bfe8d0; }
        .auth-card .error, .auth-card .err, .auth-card .otp_error { color: #c0392b; font-size: 13px; }
        .auth-card .error:empty, .auth-card .err:empty { display: none; }
        .auth-card .error p { margin: 6px 0 0; }
        .auth-card .error_top { display: none; }
        .auth-card .error_top:not(:empty) { display: block; border-radius: 10px; padding: 12px 16px; margin-bottom: 18px; font-size: 14px; background: #fdecec; color: #c0392b; border: 1px solid #f6c9c9; }
        .auth-card .alert-success { border-radius: 10px; }
        #googleBtn { display: flex; justify-content: center; margin-top: 12px; }
        #googleBtn #container-div { width: 100%; }
        .auth-note { color: #8a90a6; font-size: 14px; text-align: center; margin: 0; }
        .auth-note a { color: var(--brand); font-weight: 600; }
        /* plain text links (e.g. Back to Login): brand colour, underlined, no button chrome, no dimming filter */
        .auth-link, a.auth-link, a.auth-link:hover, a.auth-link:focus { color: var(--brand) !important; font-weight: 600; text-decoration: underline; text-underline-offset: 3px; filter: none !important; }
        .auth-link .mdi { text-decoration: none; display: inline-block; margin-right: 2px; }
        /* busy overlay = the standard panel loader (.page-overlay / .ec-loader-box / .ec-spinner from style.css) */
        .foodie-auth .page-overlay { position: fixed; inset: 0; z-index: 3000; }

        @media (max-width: 900px) {
            .auth-brand { display: none; }
            .auth-form-wrap { flex: 1 1 100%; }
        }
    </style>
    <!-- Dynamic theme colour (same accent as the panel; repainted live from Firestore) -->
    <script>
        (function () {
            function hexToRgb(hex) {
                hex = (hex || '').toString().replace('#', '').trim();
                if (hex.length === 3) hex = hex.split('').map(function (c) { return c + c; }).join('');
                if (!/^[0-9a-fA-F]{6}$/.test(hex)) return null;
                var n = parseInt(hex, 16);
                return { r: (n >> 16) & 255, g: (n >> 8) & 255, b: n & 255 };
            }
            window.applyAdminTheme = function (primary) {
                var c = hexToRgb(primary);
                if (!c) return;
                var s = document.documentElement.style;
                s.setProperty('--admin-panel-color', primary);
                s.setProperty('--admin-panel-rgb', c.r + ', ' + c.g + ', ' + c.b);
                s.setProperty('--brand', primary);
                s.setProperty('--brand-rgb', c.r + ', ' + c.g + ', ' + c.b);
                s.setProperty('--admin-panel-contrast', (0.299 * c.r + 0.587 * c.g + 0.114 * c.b) > 160 ? '#1f2937' : '#ffffff');
            };
        })();
    </script>
    @yield('auth_head')
</head>
