<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
      dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $ec_app   = $_COOKIE['application_name'] ?? config('app.name');
        $ec_meta  = $_COOKIE['meta_title'] ?? '';
        $ec_title = $ec_meta ?: $ec_app;
    @endphp
    <title id="app_name">{{ $ec_title }}</title>
    <meta name="title" content="{{ $ec_title }}">
    <link rel="icon" id="favicon" type="image/x-icon"
          href="<?php echo str_replace('images/', 'images%2F', @$_COOKIE['favicon']); ?>">

    <!-- Fonts -->
    {{--
        The dashboard pulls styles and scripts from eight different CDN hosts.
        Without a hint each one pays a fresh DNS + TCP + TLS handshake when its
        asset is discovered (the scripts sit at the end of <body>, so discovery
        is late), so pre-connecting here lets those handshakes run while the
        HTML is still being parsed.
    --}}
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link rel="preconnect" href="https://cdn.datatables.net">
    <link rel="preconnect" href="https://cdn.materialdesignicons.com">
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="preconnect" href="https://www.gstatic.com">
    <link rel="dns-prefetch" href="//cdn.firebase.com">
    <link href="https://fonts.googleapis.com/css?family=Nunito" rel="stylesheet">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap">

    <!-- Styles -->
    @php
        // Cache buster for the stylesheets we actually edit. These are served without
        // far-future headers, so without a changing URL the browser keeps its old copy
        // and CSS changes appear not to apply until a manual hard-refresh.
        $ec_asset_version = function ($path) {
            $full = public_path($path);
            return file_exists($full) ? filemtime($full) : null;
        };
    @endphp
    <link href="{{ asset('assets/plugins/bootstrap/css/bootstrap.min.css') . '?v=' . @filemtime(public_path('assets/plugins/bootstrap/css/bootstrap.min.css')) }}" rel="stylesheet">
    
    
    <link href="{{ asset('css/icons/font-awesome/css/font-awesome.css') . '?v=' . @filemtime(public_path('css/icons/font-awesome/css/font-awesome.css')) }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/toast-master/css/jquery.toast.css') . '?v=' . @filemtime(public_path('assets/plugins/toast-master/css/jquery.toast.css'))}}" rel="stylesheet">
    <link href="{{ asset('css/chosen.css') . '?v=' . @filemtime(public_path('css/chosen.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/bootstrap-tagsinput.css') . '?v=' . @filemtime(public_path('css/bootstrap-tagsinput.css')) }}" rel="stylesheet">
    <link href="{{ asset('assets/plugins/select2/dist/css/select2.min.css') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/css/select2.min.css'))}}" rel="stylesheet">
    <link href="{{ asset('css/toastr.min.css') . '?v=' . @filemtime(public_path('css/toastr.min.css'))}}" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/css/bootstrap-timepicker.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.2.3/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.materialdesignicons.com/7.2.96/css/materialdesignicons.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css"/>

    @php
        // Panel accent, shared by AppServiceProvider from the store_panel_color cookie
        // (written by the login page from Firestore globalSettings.store_panel_color).
        // Everything downstream reads the variables below instead of hardcoding a hex,
        // so one setting recolours the whole panel.
        $ec_hex = ltrim($admin_panel_color ?? '#844AEF', '#');
        if (strlen($ec_hex) === 3) {
            $ec_hex = $ec_hex[0].$ec_hex[0].$ec_hex[1].$ec_hex[1].$ec_hex[2].$ec_hex[2];
        }
        if (!preg_match('/^[0-9a-fA-F]{6}$/', $ec_hex)) {
            $ec_hex = '844AEF';
        }
        $ec_r = hexdec(substr($ec_hex, 0, 2));
        $ec_g = hexdec(substr($ec_hex, 2, 2));
        $ec_b = hexdec(substr($ec_hex, 4, 2));
        $ec_rgb = "$ec_r, $ec_g, $ec_b";
        // Readable ink for elements filled with the accent: dark on light picks,
        // white on dark picks (YIQ luminance).
        $ec_contrast = (($ec_r * 299 + $ec_g * 587 + $ec_b * 114) / 1000) >= 150 ? '#1f2937' : '#ffffff';
    @endphp
    <style>
        :root {
            --admin-panel-color: {{ '#'.$ec_hex }};
            --admin-panel-rgb: {{ $ec_rgb }};
            --admin-panel-contrast: {{ $ec_contrast }};
        }

        /* ── Navigation progress ──────────────────────────────────────────────
           Dashboard pages answer in tens of milliseconds, so a spinner would
           flash on every click. This bar stays invisible unless a navigation
           is genuinely slow: it only appears after 250ms of the document still
           loading, and it never blocks input. */
        #ec-nav-progress {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            width: 0;
            z-index: 4000;
            background: var(--admin-panel-color, #844AEF);
            opacity: 0;
            pointer-events: none;
            transition: width .3s ease, opacity .2s ease;
        }
        #ec-nav-progress.is-loading { opacity: 1; width: 65%; }
        #ec-nav-progress.is-done    { opacity: 0; width: 100%; }
    </style>

    {{-- style.css is the single design-system sheet. It loads after every vendor sheet
         (bootstrap, select2, DataTables, icons) so its rules win on specificity ties. --}}
    <link href="{{ asset('css/style.css') }}?v={{ $ec_asset_version('css/style.css') }}" rel="stylesheet">
    
    

    @yield('style')

</head>
<body>

{{-- Shown only when a navigation is slow enough to be worth signalling; see the #ec-nav-progress rules in <head>. --}}
<div id="ec-nav-progress" aria-hidden="true"></div>

<div id="app" class="fix-header fix-sidebar card-no-border">
    <div id="main-wrapper">
        {{-- Kept as #data-table_processing: the views show/hide this overlay by that
             exact id while their Firestore reads are in flight. Only the inner markup
             was modernised (brand spinner instead of the old spinner.gif). --}}
        <div id="data-table_processing" class="page-overlay" style="display:none;">
            <div class="ec-loader-box">
                <span class="ec-spinner" role="status" aria-label="Loading"></span>
                <span class="ec-spinner-label" id="ec-loader-text">{{ $ec_app }}</span>
            </div>
        </div>
        @if (!View::hasSection('header'))
            <header class="topbar">
                <nav class="navbar top-navbar navbar-expand-md navbar-light">
                    @include('layouts.header')
                </nav>
            </header>
        @endif
        @if (!View::hasSection('sidebar'))
            <aside class="left-sidebar">
                <!-- Sidebar scroll-->
                <div class="scroll-sidebar">
                    @include('layouts.menu')
                </div>
                <!-- End Sidebar scroll-->
            </aside>
        @endif
    </div>
    <main class="py-4">
        @yield('content')
    </main>
    {{-- The footer sits in normal flow after the content: the theme's .footer is
         position:absolute against #main-wrapper, which does not grow with the page
         here, so content scrolled over it and the footer flickered. style.css makes it static. --}}
    @if (!View::hasSection('footer'))
        @include('layouts.footer')
    @endif

    <div class="modal fade" id="notification_add_order" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered notification-main" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title order_placed_subject" id="exampleModalLongTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <h6><span id="auth_accept_name" class="order_placed_msg"></span></h6>
            </div>
            <div class="modal-footer">
                <a href="{{ url('orders') }}" id="notification_add_order_a" class="btn btn-primary">{{trans('lang.go')}}</a>
            </div>
        </div>
    </div>
    </div>
    <div class="modal fade" id="notification_rejected_order" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered notification-main" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLongTitle">{{trans('lang.order_rejected')}}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <h6>{{trans('lang.there_have_new_order_rejected')}}</h6>
            </div>
            <div class="modal-footer">
                <a href="{{ url('orders') }}" class="btn btn-primary">{{trans('lang.go')}}</a>
            </div>
        </div>
    </div>
    </div>
    <div class="modal fade" id="notification_accepted_order" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered notification-main" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title driver_accepted_subject" id="exampleModalLongTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <h6><span id="np_accept_name" class="driver_accepted_msg"></span></h6>
            </div>
            <div class="modal-footer">
                <a href="{{ url('orders') }}" id="notification_accepted_a" class="btn btn-primary">{{trans('lang.go')}}</a>
            </div>
        </div>
    </div>
    </div>
    <div class="modal fade" id="notification_completed_order" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered notification-main" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLongTitle">{{trans('lang.order_completed')}}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <h6>>{{trans('lang.order_has_been_order_accepted')}}</h6>
            </div>
            <div class="modal-footer">
                <a href="{{ url('orders') }}" class="btn btn-primary">{{trans('lang.go')}}</a>
            </div>
        </div>
    </div>
    </div>
    <div class="modal fade" id="advertisement_accepted_notification" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered notification-main" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title advertisement_accepted_sub" id="exampleModalLongTitle"></h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <h6><span id="advertisement_accepted_msg" class="advertisement_accepted_msg"></span></h6>
            </div>
            <div class="modal-footer">
                <a href="{{ url('advertisement') }}" id="advertisement_accepted_route" class="btn btn-primary">{{trans('lang.go')}}</a>
            </div>
        </div>
    </div>
    </div>
    <div class="modal fade" id="advertisement_canceled_notification" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered notification-main" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title advertisement_cancelled_sub" id="exampleModalLongTitle"></h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            <h6><span id="advertisement_cancelled_msg" class="advertisement_cancelled_msg"></span></h6>
        </div>
        <div class="modal-footer">
            <a href="{{ url('advertisement') }}" id="advertisement_canceled_route" class="btn btn-primary">{{trans('lang.go')}}</a>
        </div>
    </div>
    </div>
    </div>
    <div class="modal fade" id="advertisement_paused_notification" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered notification-main" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title advertisement_paused_sub" id="exampleModalLongTitle"></h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            <h6><span id="advertisement_paused_msg" class="advertisement_paused_msg"></span></h6>
        </div>
        <div class="modal-footer">
            <a href="{{ url('advertisement') }}" id="advertisement_paused_route" class="btn btn-primary">{{trans('lang.go')}}</a>
        </div>
    </div>
    </div>
    </div>
    <div class="modal fade" id="advertisement_resumed_notification" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered notification-main" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title advertisement_resumed_sub" id="exampleModalLongTitle"></h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            <h6><span id="advertisement_resumed_msg" class="advertisement_resumed_msg"></span></h6>
        </div>
        <div class="modal-footer">
            <a href="{{ url('advertisement') }}" id="advertisement_resumed_route" class="btn btn-primary">{{trans('lang.go')}}</a>
        </div>
    </div>
    </div>
    </div>
</div>

<script src="{{ asset('assets/plugins/jquery/jquery.min.js') . '?v=' . @filemtime(public_path('assets/plugins/jquery/jquery.min.js')) }}"></script>
<script src="{{ asset('assets/plugins/bootstrap/js/popper.min.js') . '?v=' . @filemtime(public_path('assets/plugins/bootstrap/js/popper.min.js')) }}"></script>
<script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') . '?v=' . @filemtime(public_path('assets/plugins/bootstrap/js/bootstrap.min.js')) }}"></script>
<script src="{{ asset('js/jquery.slimscroll.js') . '?v=' . @filemtime(public_path('js/jquery.slimscroll.js')) }}"></script>
<script src="{{ asset('js/waves.js') . '?v=' . @filemtime(public_path('js/waves.js')) }}"></script>
<script src="{{ asset('js/sidebarmenu.js') . '?v=' . @filemtime(public_path('js/sidebarmenu.js')) }}"></script>
<script src="{{ asset('assets/plugins/sticky-kit-master/dist/sticky-kit.min.js') . '?v=' . @filemtime(public_path('assets/plugins/sticky-kit-master/dist/sticky-kit.min.js')) }}"></script>
<script src="{{ asset('js/custom.min.js') . '?v=' . @filemtime(public_path('js/custom.min.js')) }}"></script>
<script src="{{ asset('js/jquery.resizeImg.js') . '?v=' . @filemtime(public_path('js/jquery.resizeImg.js')) }}"></script>
<script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/js/select2.min.js')) }}"></script>
<script src="{{ asset('js/toastr.min.js') . '?v=' . @filemtime(public_path('js/toastr.min.js')) }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script type="text/javascript">
    jQuery(window).scroll(function() {
        var scroll = jQuery(window).scrollTop();
        if (scroll <= 60) {
            jQuery("body").removeClass("sticky");
        } else {
            jQuery("body").addClass("sticky");
        }
    });
</script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-database-compat.js"></script>
<script src="{{ asset('js/geofirestore.js') . '?v=' . @filemtime(public_path('js/geofirestore.js')) }}"></script>
<script src="https://cdn.firebase.com/libs/geofire/5.0.1/geofire.min.js"></script>
<script src="{{ asset('js/crypto-js.js') . '?v=' . @filemtime(public_path('js/crypto-js.js')) }}"></script>
<script src="{{ asset('js/jquery.cookie.js') . '?v=' . @filemtime(public_path('js/jquery.cookie.js')) }}"></script>
<script src="{{ asset('js/jquery.validate.js') . '?v=' . @filemtime(public_path('js/jquery.validate.js')) }}"></script>
<script src="{{ asset('js/chosen.jquery.js') . '?v=' . @filemtime(public_path('js/chosen.jquery.js')) }}"></script>
<script src="{{ asset('js/bootstrap-tagsinput.js') . '?v=' . @filemtime(public_path('js/bootstrap-tagsinput.js')) }}"></script>
{{-- Shared ec-* form behaviour (styled file inputs, phone picker, toasts). --}}
<script type="text/javascript" src="{{ asset('js/phone-picker.js') . '?v=' . @filemtime(public_path('js/phone-picker.js')) }}"></script>
{{-- Strings ec-form.js needs; it runs outside Blade so it cannot call trans() --}}
<script>window.ecLang = { error: @json(trans('lang.error')) };</script>
<script>window.ecStrings = window.ecStrings || {};</script>
<script src="{{ asset('js/ec-form.js') }}?v={{ filemtime(public_path('js/ec-form.js')) }}"></script>
<script type="text/javascript" src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script type="text/javascript" src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-timepicker/0.5.2/js/bootstrap-timepicker.min.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/dataTables.buttons.min.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/buttons/2.2.3/js/buttons.html5.min.js"></script>
<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.print.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>

<script type="text/javascript">
    // ── Sidebar collapse toggle ──────────────────────────────────────────────
    // The base theme (sidebarmenu.js) binds its own click handler; adding ours on
    // top would double-toggle `mini-sidebar` and cancel itself out. Rebind from
    // scratch and swap the arrow direction to match the collapsed state.
    $(function () {
        setTimeout(function () {
            $('.sidebartoggler').off('click').on('click', function (e) {
                e.preventDefault();
                $('body').toggleClass('mini-sidebar');
                var $icon = $('.sidebartoggler .mdi').first();
                if ($('body').hasClass('mini-sidebar')) {
                    $icon.removeClass('mdi-arrow-left').addClass('mdi-arrow-right');
                } else {
                    $icon.removeClass('mdi-arrow-right').addClass('mdi-arrow-left');
                }
            });
        }, 100);
    });

    // ── Highlight the current page in the sidebar ────────────────────────────
    // The menu is built asynchronously (from Firestore role / settings flags), so
    // this runs as setActiveMenu() after every append. Resolve the entry from the
    // URL: the longest matching href wins, so `/orders/edit/1` prefers the Orders
    // entry over a shorter prefix, and any parent group is expanded.
    function setActiveMenu() {
        var here = window.location.pathname.replace(/\/+$/, '').toLowerCase();
        if (!here) here = '/';

        var best = null, bestLen = -1;
        $('#sidebarnav a[href]').each(function () {
            var href = $(this).attr('href');
            if (!href || href === '#' || /^javascript:/i.test(href)) return;

            var path;
            try {
                path = new URL(href, window.location.origin).pathname;
            } catch (e) {
                return;
            }
            path = path.replace(/\/+$/, '').toLowerCase();
            if (!path) path = '/';

            // Exact match, or a real path-segment prefix — so `/order` never
            // swallows `/order-transactions`.
            var isMatch = (path === here) || (path !== '/' && here.indexOf(path + '/') === 0);
            if (isMatch && path.length > bestLen) {
                best = this;
                bestLen = path.length;
            }
        });

        if (!best) return;

        $('#sidebarnav li.active').removeClass('active');
        $('#sidebarnav a.active').removeClass('active');

        var $link = $(best);
        $link.addClass('active').parent('li').addClass('active');

        // Expand and mark the enclosing group, if this sits in a submenu.
        $link.parents('#sidebarnav ul.collapse').each(function () {
            $(this).addClass('in show').attr('aria-expanded', true);
            $(this).parent('li').addClass('active')
                   .children('a.has-arrow').addClass('active').attr('aria-expanded', true);
        });
    }
    $(function () { setActiveMenu(); });

    // ── Warm the next page while the user is still deciding ──────────────────
    // Hovering or keyboard-focusing a sidebar link passively prefetches that
    // document, so the click that follows usually finds the response already
    // cached instead of waiting on the network. <link rel=prefetch> never runs
    // scripts or changes state, and the guards below keep a mouse sweeping
    // across the menu from queueing one request per link.
    (function () {
        var warmed = Object.create(null);
        var lastAt = 0;
        var timer = null;
        var SELECTOR = '#sidebarnav a[href], .topbar a[href]';

        function warm(el) {
            var href = el.getAttribute('href');
            if (!href || href === '#' || /^(javascript|mailto|tel):/i.test(href)) return;
            if (el.target === '_blank' || warmed[href]) return;

            var url;
            try { url = new URL(href, window.location.origin); } catch (e) { return; }
            if (url.origin !== window.location.origin) return;

            // Never prefetch the page we are already on.
            var here = window.location.pathname.replace(/\/+$/, '').toLowerCase();
            var there = url.pathname.replace(/\/+$/, '').toLowerCase();
            if (here === there) return;

            warmed[href] = true;
            lastAt = Date.now();

            var link = document.createElement('link');
            link.rel = 'prefetch';
            link.as = 'document';
            link.href = url.pathname + url.search;
            document.head.appendChild(link);
        }

        function target(e) {
            return e.target && e.target.closest ? e.target.closest(SELECTOR) : null;
        }

        function schedule(el) {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (Date.now() - lastAt < 400) return; // at most ~2 prefetches/second
                warm(el);
            }, 120);
        }

        document.addEventListener('mouseover', function (e) {
            var el = target(e);
            if (el) schedule(el);
        });
        document.addEventListener('focusin', function (e) {
            var el = target(e);
            if (el) warm(el);
        });
    })();

    // ── Non-blocking navigation indicator ─────────────────────────────────────
    // Appears only when the current document is still loading 250ms in, and
    // is cleared as soon as the page finishes (or when bfcache restores it).
    (function () {
        var bar = document.getElementById('ec-nav-progress');
        if (!bar) return;
        var timer = null;

        function arm() {
            clearTimeout(timer);
            bar.className = '';
            if (document.readyState === 'complete') return;
            timer = setTimeout(function () { bar.className = 'is-loading'; }, 250);
        }

        function finish() {
            clearTimeout(timer);
            if (bar.className !== 'is-loading') { bar.className = ''; return; }
            bar.className = 'is-done';
            setTimeout(function () { bar.className = ''; }, 400);
        }

        arm();
        window.addEventListener('load', finish);
        // Back/forward navigation restores from cache without a load event.
        window.addEventListener('pageshow', function () { finish(); arm(); });
    })();

    // ── Language dropdown ────────────────────────────────────────────────────
    // Presentational shell over the hidden native <select> that this layout fills
    // from Firestore. Selecting an item writes back to the select and fires its
    // change event, so the existing .changeLang handler (is_rtl cookie + redirect)
    // stays the single source of truth for switching.
    (function () {
        var btn  = document.getElementById('ec-lang-btn');
        var menu = document.getElementById('ec-lang-menu');
        var cur  = document.getElementById('ec-lang-current');
        var sel  = document.getElementById('language_dropdown');
        var box  = document.getElementById('language_dropdown_box');
        if (!btn || !menu || !cur || !sel || !box) return;

        function rebuild() {
            var opts = Array.prototype.slice.call(sel.options);
            if (!opts.length) return; // keep the server-rendered code until options land

            var currentCode = String(sel.value || opts[0].value).toLowerCase();
            var active = opts.filter(function (o) {
                return String(o.value).toLowerCase() === currentCode;
            })[0] || opts[0];

            cur.textContent = active.textContent;

            // Active option first, the rest in their original order.
            var ordered = [active].concat(opts.filter(function (o) { return o !== active; }));
            menu.innerHTML = ordered.map(function (o) {
                var isActive = o === active;
                return '<li role="menuitem" data-code="' + o.value + '" class="' + (isActive ? 'active' : '') + '">' +
                           '<span>' + o.textContent + '</span>' +
                           (isActive ? '<i class="mdi mdi-check"></i>' : '') +
                       '</li>';
            }).join('');
        }

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = box.classList.toggle('open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        menu.addEventListener('click', function (e) {
            var li = e.target.closest('li[data-code]');
            if (!li) return;
            box.classList.remove('open');
            sel.value = li.dataset.code;
            $(sel).trigger('change');
        });

        document.addEventListener('click', function (e) {
            if (!box.contains(e.target)) box.classList.remove('open');
        });

        // Options arrive asynchronously from Firestore — rebuild when they do.
        new MutationObserver(rebuild).observe(sel, { childList: true });
        setTimeout(rebuild, 800);
    })();
</script>

@yield('scripts')

<script>
    // Row action icons carry no label, so each has a Bootstrap tooltip saying what it
    // does. custom.min.js initialises tooltips once at load, but listing rows are built
    // by DataTables afterwards — binding on the body with a `selector` delegates instead,
    // so icons drawn later are covered without re-initialising on every redraw.
    jQuery(function () {
        jQuery('body').tooltip({
            selector: '[data-toggle="tooltip"], .ec-act[title]',
            container: 'body',
            trigger: 'hover',
            placement: 'top'
        });
        // A tooltip left open when its row is redrawn would otherwise stay on screen.
        jQuery(document).on('draw.dt page.dt', function () {
            jQuery('.tooltip').remove();
        });
    });
</script>


<script type="text/javascript">

    var vendorUserId = "{{ $vendorUserId }}";
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";
    var route1 = '{{ route('orders.edit', ':id') }}';
    var database = firebase.firestore();
    var pageloadded = 0;

    /*
     * ── Shared Firestore reads ──────────────────────────────────────────────
     * The layout used to fetch the same documents several times on every page
     * load: users/{id} three times (advertisement wiring, subscription flag,
     * sidebar menu) and settings/globalSettings and settings/restaurant twice
     * each. Every one of those is a round trip competing with the rest of the
     * page, so the first read is memoised and the later consumers await the
     * same promise. Reads are identical, so sharing them changes nothing
     * except the number of requests.
     */
    var ecSharedCache = {};

    function ecSharedRead(key, read) {
        if (!ecSharedCache[key]) {
            ecSharedCache[key] = Promise.resolve().then(read).catch(function (err) {
                delete ecSharedCache[key]; // transient failure — let the next caller retry
                throw err;
            });
        }
        return ecSharedCache[key];
    }

    /** The panel user's Firestore document (resolves to null if absent). */
    function ecUserDoc() {
        return ecSharedRead('user:' + vendorUserId, function () {
            return database.collection('users')
                .where('id', '==', vendorUserId)
                .limit(1)
                .get()
                .then(function (snap) {
                    return snap.docs.length ? snap.docs[0].data() : null;
                });
        });
    }

    /** A settings/{name} document snapshot. */
    function ecSettingsDoc(name) {
        return ecSharedRead('settings:' + name, function () {
            return database.collection('settings').doc(name).get();
        });
    }

    var placeholderImage = '';
    var documentVerificationEnable = false;
    var commisionModel = false;
    var subscriptionModel = false;
    var vendorId = null;
    var enableAdvertisement = false;
    var enableSelfDelivery = false;

    const datatableLang = {
        "decimal":        "",
        "emptyTable":     "{{ trans('lang.no_record_found') }}",
        "info":           "{{ trans('lang.datatable_info') }}", 
        "infoEmpty":      "{{ trans('lang.datatable_info_empty') }}", 
        "infoFiltered":   "{{ trans('lang.datatable_info_filtered') }}", 
        "lengthMenu":     "{{ trans('lang.datatable_length_menu') }}",
        "loadingRecords": "{{ trans('lang.loading') }}",
        "processing":     "{{ trans('lang.processing') }}",
        "search":         "{{ trans('lang.search') }}",
        "zeroRecords":    "{{ trans('lang.no_record_found') }}",
        "paginate": {
            "first":      "{{ trans('lang.first') }}",
            "last":       "{{ trans('lang.last') }}",
            "next":       "{{ trans('lang.next') }}",
            "previous":   "{{ trans('lang.previous') }}"
        },
        "aria": {
            "sortAscending":  ": {{ trans('lang.sort_asc') }}",
            "sortDescending": ": {{ trans('lang.sort_desc') }}"
        }
    };

    var placeholder = database.collection('settings').doc('placeHolderImage');
    placeholder.get().then(async function(snapshotsimage) {
        var placeholderImageData = snapshotsimage.data();
        placeholderImage = placeholderImageData.image;
    })
    
    var version = database.collection('settings').doc("Version");
    version.get().then(async function(snapshots) {
        var version_data = snapshots.data();
        if(version_data.web_version){
            $('.web_version').html("V:" + version_data.web_version);
        }
    });

    ecSettingsDoc("globalSettings").then(async function(snapshots) {
        var globalSettingsData = snapshots.data();
        if (getCookie('meta_title') == undefined || getCookie('meta_title') == null || getCookie('meta_title') == "") {
            document.title = globalSettingsData.meta_title;
            setCookie('meta_title', globalSettingsData.meta_title, 365);
        }
        if (getCookie('favicon') == undefined || getCookie('favicon') == null || getCookie('favicon') ==
            "") {
            setCookie('favicon', globalSettingsData.favicon, 365);
        }
    });

    var commissionBusinessModel = database.collection('settings').doc("AdminCommission");
    commissionBusinessModel.get().then(async function(snapshots) {
        var commissionSetting = snapshots.data();
        if (commissionSetting.isEnabled == true) {
            commisionModel = true;
        }
        document.dispatchEvent(new Event('commissionModelReady'));
    });

    ecSettingsDoc("restaurant").then(async function(snapshots) {
        var subscriptionSetting = snapshots.data();
        if (subscriptionSetting.subscription_model == true) {
            subscriptionModel = true;
        }
    });

    /*
     * Excel/PDF export libraries (jszip, pdfmake + its font bundle, xlsx,
     * jsPDF + autotable) come to roughly 1 MB over the wire. They are only
     * ever touched by exportData() when someone clicks Export on the wallet
     * table, yet they used to be downloaded and parsed on every dashboard
     * page. Fetch them on demand the first time an export runs instead; the
     * browser caches them afterwards, so later exports are instant.
     */
    var ecExportLibsPromise = null;
    function ecLoadExportLibs() {
        if (ecExportLibsPromise) return ecExportLibsPromise;

        var libs = [
            'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js',
            'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js',
            'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js',
            'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.1/xlsx.full.min.js',
            'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js',
            'https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.24/jspdf.plugin.autotable.min.js'
        ];

        // Sequential on purpose: jsPDF-autotable patches window.jspdf, and
        // pdfmake's font bundle must land after pdfmake itself.
        ecExportLibsPromise = libs.reduce(function (chain, src) {
            return chain.then(function () {
                return new Promise(function (resolve, reject) {
                    var s = document.createElement('script');
                    s.src = src;
                    s.async = true;
                    s.onload = resolve;
                    s.onerror = function () { reject(new Error('Could not load ' + src)); };
                    document.head.appendChild(s);
                });
            });
        }, Promise.resolve()).catch(function (err) {
            ecExportLibsPromise = null; // let the next click retry
            throw err;
        });

        return ecExportLibsPromise;
    }

    async function exportData(dt, format, config) {
        try {
            await ecLoadExportLibs();
        } catch (err) {
            console.error('Export libraries failed to load:', err);
            if (window.toastr) {
                window.toastr.error('Export could not be prepared. Check your connection and try again.');
            }
            return;
        }

        const {
            columns,
            fileName = 'Export',
        } = config;

        const filteredRecords = dt.ajax.json().filteredData;

        const fieldTypes = {};
        const dataMapper = (record) => {
            return columns.map((col) => {
                const value = record[col.key];
                if (!fieldTypes[col.key]) {
                    if (value === true || value === false) {
                        fieldTypes[col.key] = 'boolean';
                    } else if (value && typeof value === 'object' && value.seconds) {
                        fieldTypes[col.key] = 'date';
                    } else if (typeof value === 'number') {
                        fieldTypes[col.key] = 'number';
                    } else if (typeof value === 'string') {
                        fieldTypes[col.key] = 'string';
                    } else {
                        fieldTypes[col.key] = 'string';
                    }
                }

                switch (fieldTypes[col.key]) {
                    case 'boolean':
                        return value ? 'Yes' : 'No';
                    case 'date':
                        return value ? new Date(value.seconds * 1000).toLocaleString() : '-';
                    case 'number':
                        return typeof value === 'number' ? value : 0;
                    case 'string':
                    default:
                        return value || '-';
                }
            });
        };

        const tableData = filteredRecords.map(dataMapper);

        const data = [columns.map(col => col.header), ...tableData];

        const columnWidths = columns.map((_, colIndex) =>
            Math.max(...data.map(row => row[colIndex]?.toString().length || 0))
        );

        if (format === 'csv') {
            const csv = data.map(row => row.map(cell => {
                if (typeof cell === 'string' && (cell.includes(',') || cell.includes('\n') || cell.includes('"'))) {
                    return `"${cell.replace(/"/g,'""')}"`;
                }
                return cell;
            }).join(',')).join('\n');

            const blob = new Blob([csv], {
                type: 'text/csv;charset=utf-8;'
            });
            saveAs(blob, `${fileName}.csv`);
        } else if (format === 'excel') {
            const ws = XLSX.utils.aoa_to_sheet(data, {
                cellDates: true
            });

            ws['!cols'] = columnWidths.map(width => ({
                wch: Math.min(width + 5, 30)
            }));

            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Data');
            XLSX.writeFile(wb, `${fileName}.xlsx`);
        } else if (format === 'pdf') {
            const {
                jsPDF
            } = window.jspdf;
            const doc = new jsPDF();

            const totalLength = columnWidths.reduce((sum, length) => sum + length, 0);
            const columnStyles = {};
            columnWidths.forEach((length, index) => {
                columnStyles[index] = {
                    cellWidth: (length / totalLength) * 180,
                };
            });

            doc.setFontSize(16);
            doc.text(fileName, 14, 16);

            doc.autoTable({
                head: [columns.map(col => col.header)],
                body: tableData,
                startY: 20,
                theme: 'striped',
                styles: {
                    cellPadding: 2,
                    fontSize: 10,
                },
                columnStyles,
                margin: {
                    top: 30,
                    bottom: 30
                },
                didDrawPage: function(data) {
                    doc.setFontSize(10);
                    doc.text(fileName, data.settings.margin.left, 10);
                }
            });
            doc.save(`${fileName}.pdf`);
        } else {
            console.error('Unsupported format');
        }
    }

    database.collection('users').doc(vendorUserId).get().then(async function(usersnapshots) {
        var userData = usersnapshots.data();

        setTimeout(function(){
            if (!userData.hasOwnProperty('profilePictureURL') || userData.profilePictureURL === '' || userData.profilePictureURL === null || userData.profilePictureURL === "null") {
                $('.profile-pic').attr('src', placeholderImage);
            } else {
                $('.profile-pic').attr('src', userData.profilePictureURL);
            }
        },500);
        
        var username = userData.firstName + ' ' + userData.lastName;
        $('#username, .username-copy').text(username);
       
        if(authRole == "employee"){
            database.collection('vendors').where('author', '==', empVendorId).get().then(function(snapshots) {
                if (snapshots.docs.length > 0) {
                    snapshots.forEach(function(doc) {
                        var data = doc.data();
                        // Assuming you have retrieved a Firestore value and stored it in a variable called 'value'
                        if (data.createdAt instanceof firebase.firestore.Timestamp) {
                            // 'value' is a Firestore timestamp
                        } else if (typeof data.createdAt === 'object' && !Array.isArray(data
                                .createdAt)) {
                            const combinedValue = (data.createdAt._seconds) * 1000 + (data
                                .createdAt._nanoseconds / 1000000);
                            const regularTimestamp = new Date(combinedValue);
                            doc.ref.update({
                                "createdAt": regularTimestamp
                            });
                        }
                    });
                }
            });
        }else{
            database.collection('vendors').where('author', '==', vendorUserId).get().then(function(snapshots) {
                if (snapshots.docs.length > 0) {
                    snapshots.forEach(function(doc) {
                        var data = doc.data();
                        // Assuming you have retrieved a Firestore value and stored it in a variable called 'value'
                        if (data.createdAt instanceof firebase.firestore.Timestamp) {
                            // 'value' is a Firestore timestamp
                        } else if (typeof data.createdAt === 'object' && !Array.isArray(data
                                .createdAt)) {
                            const combinedValue = (data.createdAt._seconds) * 1000 + (data
                                .createdAt._nanoseconds / 1000000);
                            const regularTimestamp = new Date(combinedValue);
                            doc.ref.update({
                                "createdAt": regularTimestamp
                            });
                        }
                    });
                }
            });
        }

        if(userData.vendorID){
            let vendorRef = await database.collection('vendors').doc(userData.vendorID).get();
            // data() is undefined when the store document does not exist (a
            // vendorID pointing at a deleted store, or a skeleton store that
            // has not been filled in yet), which used to throw on .latitude.
            let vendorData = vendorRef.data();
            if(vendorData && vendorData.latitude && vendorData.longitude){
                let countryName = getCookie('vendorCountryName');
                if (!countryName) {
                    countryName = await getCountryFromLatLng(vendorData.latitude, vendorData.longitude);
                    setCookie('vendorCountryName', countryName, 365);
                }
            }
        }
    });

    var orderPlacedSubject = '';
    var orderPlacedMsg = '';
    var driverAcceptedMsg = '';
    var driverAcceptedSubject = '';
    var scheduleOrderPlacedSubject = '';
    var scheduleOrderPlacedMsg = '';
    var advApprovedSub = '';
    var advApprovedMsg = '';
    var advCancelledSub = '';
    var advCancelledMsg = '';
    var advPausedSub = '';
    var advPausedMsg = '';
    var advResumedSub = '';
    var advResumedMsg = '';
    database.collection('dynamic_notification').get().then(async function(snapshot) {
        if (snapshot.docs.length > 0) {
            snapshot.docs.map(async (listval) => {
                val = listval.data();
                if (val.type == "order_placed") {
                    orderPlacedSubject = val.subject;
                    orderPlacedMsg = val.message;
                } else if (val.type == "driver_accepted") {
                    driverAcceptedSubject = val.subject;
                    driverAcceptedMsg = val.message;
                } else if (val.type == "schedule_order") {
                    scheduleOrderPlacedSubject = val.subject;
                    scheduleOrderPlacedMsg = val.message;
                } else if (val.type == "advertisement_approved") {
                    advApprovedSub = val.subject;
                    advApprovedMsg = val.message;
                } else if (val.type == "advertisement_cancelled") {
                    advCancelledSub = val.subject;
                    advCancelledMsg = val.message;
                } else if (val.type == "advertisement_paused") {
                    advPausedSub = val.subject;
                    advPausedMsg = val.message;
                } else if (val.type == "advertisement_resumed") {
                    advResumedSub = val.subject;
                    advResumedMsg = val.message;
                }
            });
        }
    });
    // Resolve the owner's author id used to match orders.
    // Owner: the logged-in uuid IS the vendor author. Employee: empVendorId is the
    // vendor's id (not the author), so look up the vendor and use its author.
    async function getNotificationAuthorId() {
        if (authRole != "employee") {
            return vendorUserId;
        }
        try {
            var vendorDoc = await database.collection('vendors').doc(empVendorId).get();
            if (vendorDoc.exists && vendorDoc.data().author) {
                return vendorDoc.data().author;
            }
        } catch (e) {
            console.error('Error resolving vendor author for notifications:', e);
        }
        return empVendorId;
    }

    if(authRole == "employee"){
        getNotificationAuthorId().then(function(notifyAuthorId) {
        database.collection('restaurant_orders').where('vendor.author', "==", notifyAuthorId).onSnapshot(function(doc) {
            if (pageloadded) {
                doc.docChanges().forEach(function(change) {
                    val = change.doc.data();
                    if (change.type == "added") {
                        if (val.status == "Order Placed") {
                            if (val.author.firstName) {}
                            if (val.scheduleTime != undefined && val.scheduleTime != null && val
                                .scheduleTime != '') {
                                $('.order_placed_subject').text(scheduleOrderPlacedSubject);
                                $('.order_placed_msg').text(scheduleOrderPlacedMsg);
                            } else {
                                $('.order_placed_subject').text(orderPlacedSubject);
                                $('.order_placed_msg').text(orderPlacedMsg);
                            }
                            if (route1) {
                                jQuery("#notification_add_order_a").attr("href", route1.replace(':id', val.id));
                            }
                            jQuery("#notification_add_order").modal('show');
                        }
                    } else if (change.type == "modified") {
                        //change.status
                        if (val.status == "Order Placed") {
                            if (val.author.firstName) {}
                            if (route1) {
                                jQuery("#notification_add_order_a").attr("href", route1.replace(':id', val
                                    .id));
                            }
                            if (val.scheduleTime != undefined && val.scheduleTime != null && val
                                .scheduleTime != '') {
                                $('.order_placed_subject').text(scheduleOrderPlacedSubject);
                                $('.order_placed_msg').text(scheduleOrderPlacedMsg);
                            } else {
                                $('.order_placed_subject').text(orderPlacedSubject);
                                $('.order_placed_msg').text(orderPlacedMsg);
                            }
                            jQuery("#notification_add_order").modal('show');
                        } else if (val.status == "Driver Accepted") {
                            if (val.driver && val.driver.firstName) {}
                            if (route1) {
                                jQuery("#notification_accepted_a").attr("href", route1.replace(':id', val
                                    .id));
                            }
                            $('.driver_accepted_subject').text(driverAcceptedSubject);
                            $('.driver_accepted_msg').text(driverAcceptedMsg);
                            jQuery("#notification_accepted_order").modal('show');
                        }
                    }
                });
            } else {
                pageloadded = 1;
            }
        });
        });
    }else{
        database.collection('restaurant_orders').where('vendor.author', "==", vendorUserId).onSnapshot(function(doc) {
            if (pageloadded) {
                doc.docChanges().forEach(function(change) {
                    val = change.doc.data();
                    if (change.type == "added") {
                        if (val.status == "Order Placed") {
                            if (val.author.firstName) {}
                            if (val.scheduleTime != undefined && val.scheduleTime != null && val
                                .scheduleTime != '') {
                                $('.order_placed_subject').text(scheduleOrderPlacedSubject);
                                $('.order_placed_msg').text(scheduleOrderPlacedMsg);
                            } else {
                                $('.order_placed_subject').text(orderPlacedSubject);
                                $('.order_placed_msg').text(orderPlacedMsg);
                            }
                            if (route1) {
                                jQuery("#notification_add_order_a").attr("href", route1.replace(':id', val
                                    .id));
                            }
                            jQuery("#notification_add_order").modal('show');
                        }
                    } else if (change.type == "modified") {
                        //change.status
                        if (val.status == "Order Placed") {
                            if (val.author.firstName) {}
                            if (route1) {
                                jQuery("#notification_add_order_a").attr("href", route1.replace(':id', val
                                    .id));
                            }
                            if (val.scheduleTime != undefined && val.scheduleTime != null && val
                                .scheduleTime != '') {
                                $('.order_placed_subject').text(scheduleOrderPlacedSubject);
                                $('.order_placed_msg').text(scheduleOrderPlacedMsg);
                            } else {
                                $('.order_placed_subject').text(orderPlacedSubject);
                                $('.order_placed_msg').text(orderPlacedMsg);
                            }
                            jQuery("#notification_add_order").modal('show');
                        } else if (val.status == "Driver Accepted") {
                            if (val.driver && val.driver.firstName) {}
                            if (route1) {
                                jQuery("#notification_accepted_a").attr("href", route1.replace(':id', val
                                    .id));
                            }
                            $('.driver_accepted_subject').text(driverAcceptedSubject);
                            $('.driver_accepted_msg').text(driverAcceptedMsg);
                            jQuery("#notification_accepted_order").modal('show');
                        }
                    }
                });
            } else {
                pageloadded = 1;
            }
        }); 
    }
    // ── multi-store helpers ─────────────────────────────────────────────────
    // Every store this account owns (vendors.author == uid): the primary
    // pointer (users/vendorID) first, then the rest sorted by title/id so the
    // order is stable. An employee is assigned to exactly one store. Returns []
    // for an account that owns no store yet.
    var ecOwnedStoreIdsCache = null;
    async function ecOwnedStoreIds(userData) {
        if (ecOwnedStoreIdsCache !== null) {
            return ecOwnedStoreIdsCache;
        }
        var ids = [];
        try {
            if (authRole === 'employee') {
                if (empVendorId) {
                    ids = [empVendorId];
                }
            } else {
                var snap = await database.collection('vendors').where('author', '==', vendorUserId).get();
                var stores = [];
                snap.docs.forEach(function (doc) {
                    var data = doc.data();
                    stores.push({id: data.id || doc.id, title: (data.title || '') + ''});
                });
                stores.sort(function (a, b) {
                    var byTitle = a.title.localeCompare(b.title);
                    return byTitle !== 0 ? byTitle : a.id.localeCompare(b.id);
                });
                var primary = (userData && userData.vendorID) || null;
                if (primary) {
                    var idx = -1;
                    for (var n = 0; n < stores.length; n++) {
                        if (stores[n].id === primary) { idx = n; break; }
                    }
                    if (idx > 0) {
                        stores.unshift(stores.splice(idx, 1)[0]);
                    } else if (idx < 0) {
                        stores.unshift({id: primary, title: ''});
                    }
                }
                ids = stores.map(function (s) { return s.id; });
            }
        } catch (e) {
            console.error('ecOwnedStoreIds error:', e);
        }
        ecOwnedStoreIdsCache = ids;
        return ids;
    }

    var pageLoadedAdvertisement = {}; // first snapshot per STORE listener is skipped
    ecUserDoc().then(async function(userData) {
        if (!userData) return;
        // Adverts are stored per store — listen to EVERY store this account
        // owns, not just the primary pointer, so a notice for any store still
        // reaches the panel.
        var advStoreIds = await ecOwnedStoreIds(userData);
        if (advStoreIds.length) {
            vendorId = advStoreIds[0];
        }
        advStoreIds.forEach(function (advStoreId) {
        database.collection('advertisements').where('vendorId', "==", advStoreId).onSnapshot(function(doc) {

                if (pageLoadedAdvertisement[advStoreId]) {

                    doc.docChanges().forEach(function(change) {
                        val = change.doc.data();
                        var recentlyModifiedAd = localStorage.getItem('storeModifiedAd');

                        if (recentlyModifiedAd === val.id) {
                            localStorage.removeItem('storeModifiedAd');
                            return;
                        }
                        if (change.type == "modified") {
                            var routeAdview = "{{ route('advertisements.view', ':id') }}";
                            routeAdview = routeAdview.replace(':id', val.id);
                            if (val.status == 'approved') {

                                if (val.status == 'approved' && val.isPaused) {
                                    $('.advertisement_paused_sub').html(advPausedSub);
                                    $('.advertisement_paused_msg').html(advPausedMsg);
                                    $('#advertisement_paused_notification').modal('show');
                                    $('#advertisement_paused_route').attr('href', routeAdview);
                                } else if (val.status == 'approved' && val.isPaused == null) {

                                    $('.advertisement_accepted_msg').html(advApprovedMsg);
                                    $('.advertisement_accepted_sub').html(advApprovedSub);
                                    $('#advertisement_accepted_notification').modal('show');
                                    $('#advertisement_accepted_route').attr('href', routeAdview);
                                } else {
                                    $('.advertisement_resumed_sub').html(advResumedSub);
                                    $('.advertisement_resumed_msg').html(advResumedMsg);
                                    $('#advertisement_resumed_notification').modal('show');
                                    $('#advertisement_resumed_route').attr('href', routeAdview);
                                }
                            } else if (val.status == 'canceled') {
                                $('.advertisement_cancelled_sub').html(advCancelledSub);
                                $('.advertisement_cancelled_msg').html(advCancelledMsg);
                                $('#advertisement_canceled_notification').modal('show');
                                $('#advertisement_canceled_route').attr('href', routeAdview);
                            }

                        }
                    })
                } else {
                    pageLoadedAdvertisement[advStoreId] = 1;
                }
            })

        });
    });

    var langcount = 0;
    var languages_list = database.collection('settings').doc('languages');
    languages_list.get().then(async function(snapshotslang) {
        snapshotslang = snapshotslang.data();
        if (snapshotslang != undefined) {
            snapshotslang = snapshotslang.list;
            languages_list_main = snapshotslang;
            snapshotslang.forEach((data) => {
                if (data.isActive == true) {
                    langcount++;
                    $('#language_dropdown').append($("<option></option>").attr("value", data.slug)
                        .text(data.title));
                }
            });
            if (langcount > 1) {
                $("#language_dropdown_box").css('visibility', 'visible');
            }
            <?php if (session()->get('locale')) { ?>
            $("#language_dropdown").val("<?php echo session()->get('locale'); ?>");
            <?php } ?>
        }
    });
    var url = "{{ route('changeLang') }}";
    $(".changeLang").change(function() {
        var slug = $(this).val();
        languages_list_main.forEach((data) => {
            if (slug == data.slug) {
                if (data.is_rtl == undefined) {
                    setCookie('is_rtl', 'false', 365);
                } else {
                    setCookie('is_rtl', data.is_rtl.toString(), 365);
                }
                window.location.href = url + "?lang=" + slug;
            }
        });
    });

    function setCookie(name, value, days) {
        var expires = "";
        if (days) {
            var date = new Date();
            date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
            expires = "; expires=" + date.toUTCString();
        }
        document.cookie = name + "=" + (value || "") + expires + "; path=/";
    }

    function getCookie(name) {
        var nameEQ = name + "=";
        var ca = document.cookie.split(';');
        for (var i = 0; i < ca.length; i++) {
            var c = ca[i];
            while (c.charAt(0) == ' ') c = c.substring(1, c.length);
            if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
        }
        return null;
    }

    function formatCurrency(amount, currency = {}) {
        const symbol = currency.symbol || '';
        const decimals = currency.decimal_degits ?? 2;
        const symbolAtRight = Boolean(currency.symbolAtRight);
        const formatted = parseFloat(amount).toFixed(decimals);
        return symbolAtRight
            ? formatted + ' ' + symbol
            : symbol + formatted;
    }
    
    database.collection('settings').doc("notification_setting").get().then(async function(snapshots) {
        var data = snapshots.data();
        if (data != undefined) {
            serviceJson = data.serviceJson;
            if (serviceJson != '' && serviceJson != null) {
                $.ajax({
                    type: 'POST',
                    data: {
                        serviceJson: btoa(serviceJson),
                    },
                    url: "{{ route('store-firebase-service') }}",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(data) {}
                });
            }
        }
    });
    var refDistance = database.collection('settings').doc("RestaurantNearBy");
    refDistance.get().then(async function(snapshots) {
        try {
            var data = snapshots.data();
            var distanceType = data.distanceType.charAt(0).toUpperCase() + data.distanceType.slice(1);
            $('#distanceType').val(distanceType);
            $('.global_distance_type').html(distanceType);

        } catch (error) {

        }
    });
    //On delete item delete image also from bucket general code
    const deleteDocumentWithImage = async (collection, id, singleImageField, arrayImageField) => {
        // Reference to the Firestore document
        const docRef = database.collection(collection).doc(id);
        try {
            const doc = await docRef.get();
            if (!doc.exists) {
                console.log("No document found for deletion");
                return;
            }
            const data = doc.data();
            // Deleting single image field
            if (singleImageField) {
                if (Array.isArray(singleImageField)) {
                    for (const field of singleImageField) {
                        const imageUrl = data[field];
                        if (imageUrl) await deleteImageFromBucket(imageUrl);
                    }
                } else {
                    const imageUrl = data[singleImageField];
                    if (imageUrl) await deleteImageFromBucket(imageUrl);
                }
            }
            // Deleting array image field
            if (arrayImageField) {
                if (Array.isArray(arrayImageField)) {
                    for (const field of arrayImageField) {
                        const arrayImages = data[field];
                        if (arrayImages && Array.isArray(arrayImages)) {
                            for (const imageUrl of arrayImages) {
                                if (imageUrl) await deleteImageFromBucket(imageUrl);
                            }
                        }
                    }
                } else {
                    const arrayImages = data[arrayImageField];
                    if (arrayImages && Array.isArray(arrayImages)) {
                        for (const imageUrl of arrayImages) {
                            if (imageUrl) await deleteImageFromBucket(imageUrl);
                        }
                    }
                }
            }
            // Deleting images in variants array within item_attribute
            const item_attribute = data.item_attribute || {}; // Access item_attribute
            const variants = item_attribute.variants || []; // Access variants array inside item_attribute
            if (variants.length > 0) {
                for (const variant of variants) {
                    const variantImageUrl = variant.variant_image;
                    if (variantImageUrl) {
                        await deleteImageFromBucket(variantImageUrl);
                    }
                }
            }
            // Optionally delete the Firestore document after image deletion
            await docRef.delete();
            console.log("Document and images deleted successfully.");
        } catch (error) {
            console.error("Error deleting document and images:", error);
        }
    };

    const deleteImageFromBucket = async (imageUrl) => {
        try {
            const storageRef = firebase.storage().ref();

            // Check if the imageUrl is a full URL or just a child path
            let oldImageUrlRef;
            if (imageUrl.includes('https://')) {
                // Full URL
                oldImageUrlRef = storageRef.storage.refFromURL(imageUrl);
            } else {
                // Child path, use ref instead of refFromURL
                oldImageUrlRef = storageRef.storage.ref(imageUrl);
            }
            var envBucket = "<?php echo config('firebase.storage_bucket'); ?>";
            var imageBucket = oldImageUrlRef.bucket;
            // Check if the bucket name matches
            if (imageBucket === envBucket) {
                // Delete the image
                await oldImageUrlRef.delete();
                console.log("Image deleted successfully.");
            }
        } catch (error) {

        }
    };


    ecUserDoc().then(async function(data) {
        if (!data) return;
        if(data.role == "vendor"){
            if (commisionModel || subscriptionModel) {
                if (data.hasOwnProperty('subscriptionPlanId') && data.subscriptionPlanId != null) {
                    var isSubscribed = true;
                } else {
                    var isSubscribed = false;
                }
            } else {
                var isSubscribed = '';
            }
            var url = "{{ route('setSubcriptionFlag') }}";
            $.ajax({

                type: 'POST',

                url: url,

                data: {

                    email: "{{ Auth::check() ? Auth::user()->email : '' }}",
                    isSubscribed: isSubscribed
                },
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },

                success: function(data) {
                    if (data.access) {

                    }
                }

            })
        }

    })

    initNavMenus();

    function initNavMenus(){
        var enableEmployeeManagement = false;

        if (vendorUserId) {
            ecSettingsDoc("globalSettings").then(async function(
                settingSnapshots) {
                if (settingSnapshots.data()) {
                    var settingData = settingSnapshots.data();
                    if (settingData.isEnableAdsFeature) {
                        enableAdvertisement = true;
                    }
                    if (settingData.isSelfDelivery) {
                        enableSelfDelivery = true;
                    }
                }
            })    
            ecSettingsDoc("restaurant").then(function (snap) {
                if (snap.exists && snap.data().isEmployeeManagement === true) {
                    enableEmployeeManagement = true;
                }
            });               
        }
        
        database.collection('settings').doc("document_verification_settings").get().then(async function(snapshots) {
            var documentVerification = snapshots.data();
            if (documentVerification.isRestaurantVerification) {
                documentVerificationEnable = true;
                var newLi = `
                    <li>
                    <a class="waves-effect waves-dark" href="{!! url('document-list') !!}" aria-expanded="false">
                        <i class="mdi mdi-file-document"></i>
                        <span class="hide-menu">{{ trans('lang.document_plural') }}</span>
                    </a>
                </li>`;
                $('#sidebarnav').append(newLi);

            }
        })

        ecUserDoc().then(async function(userData) {
            if (!userData) return;
            var checkVendor = null;
            if (userData.hasOwnProperty('vendorID') && userData.vendorID != '' && userData.vendorID != null) {
                vendorId = userData.vendorID;
                checkVendor = userData.vendorID;
            }
            // Multi-store: the store-scoped menu must appear for ANY vendor that
            // owns a store, even when the primary pointer is empty (legacy
            // account or a repaired pointer).
            if (!checkVendor && userData.role == "vendor") {
                var ownedStoreIds = await ecOwnedStoreIds(userData);
                if (ownedStoreIds.length) {
                    vendorId = ownedStoreIds[0];
                    checkVendor = ownedStoreIds[0];
                }
            }
            var newLi = '';
            if(userData.role == "vendor"){
                // POS menus temporarily hidden
                // newLi += `<li>
                //     <a class="waves-effect waves-dark" href="{!! route('point.of.sale') !!}" aria-expanded="false">
                //         <i class="mdi mdi-calculator"></i>
                //         <span class="hide-menu">{{ trans('lang.point_of_sale') }}</span>
                //     </a>
                // </li>`;
                // newLi += `<li>
                //     <a class="waves-effect waves-dark" href="{!! route('pos.order') !!}" aria-expanded="false">
                //         <i class="mdi mdi-receipt"></i>
                //         <span class="hide-menu">{{ trans('lang.pos_orders') }}</span>
                //     </a>
                // </li>`;                       
                // if (subscriptionModel == true || commisionModel == true) {
                //     newLi += `<li>
                //                     <a class="waves-effect waves-dark" href="{!! route('subscription-plan.show') !!}" aria-expanded="false">
                //                         <i class="mdi mdi-crown"></i>
                //                         <span class="hide-menu">{{ trans('lang.change_subscription') }}</span>
                //                     </a>
                //                 </li>`;

                // }
                // newLi += `<li>
                //         <a class="waves-effect waves-dark" href="{!! url('my-subscriptions') !!}" aria-expanded="false">
                //             <i class="mdi mdi-wallet-membership"></i>
                //             <span class="hide-menu">{{ trans('lang.my_subscriptions') }}</span>
                //         </a>
                //     </li>`;
            
                if (
                    userData?.isDocumentVerify === true ||
                    userData?.isAutoVerify === true  ||
                    documentVerificationEnable === false
                ) {
                    newLi += `
                    <li>
                        <a class="waves-effect waves-dark" href="{!! url('stores') !!}" aria-expanded="false">
                            <i class="mdi mdi-store"></i>
                            <span class="hide-menu">{{ trans('lang.myrestaurant_plural') }}</span>
                        </a>
                    </li>`;
                    if (enableEmployeeManagement) {
                        newLi += `<li>
                            <a class="waves-effect waves-dark" href="{!! route('role.index') !!}" aria-expanded="false">
                                <i class="mdi mdi-lock"></i>
                                <span class="hide-menu">{{ trans('lang.employee_role') }}</span>
                            </a>
                        </li>`;
                        newLi += `<li>
                            <a class="waves-effect waves-dark" href="{!! route('employee.index') !!}" aria-expanded="false">
                                <i class="mdi mdi-account"></i>
                                <span class="hide-menu">{{ trans('lang.employee_plural') }}</span>
                            </a>
                        </li>`;
                    }

                    if (checkVendor != null) {
                        newLi += `
                        <li>
                            <a class="waves-effect waves-dark" href="{!! url('foods') !!}" aria-expanded="false">
                                <i class="mdi mdi-food"></i>
                                <span class="hide-menu">{{ trans('lang.food_plural') }}</span>
                            </a>
                        </li>
                        <li><a class="has-arrow waves-effect waves-dark" href="#"
                                data-toggle="collapse" data-target="#orderDropdown">
                                <i class="mdi mdi-reorder-horizontal"></i>
                                <span class="hide-menu">{{ trans('lang.order_plural') }}</span>
                            </a>
                            <ul id="orderDropdown" aria-expanded="false" class="collapse">
                                <li><a href="{!! url('orders') !!}">{{ trans('lang.order_plural') }}</a></li>
                                <li><a href="{!! url('placedOrders') !!}">{{ trans('lang.placed_orders') }}</a></li>
                                <li><a href="{!! url('acceptedOrders') !!}">{{ trans('lang.accepted_orders') }}</a></li>
                                <li><a href="{!! url('rejectedOrders') !!}">{{ trans('lang.rejected_orders') }}</a></li>

                            </ul>
                        </li> `;
                        newLi += `<li><a class="waves-effect waves-dark"
                                href="{!! url('coupons') !!}" aria-expanded="false">
                                <i class="mdi mdi-sale"></i>
                                <span class="hide-menu">{{ trans('lang.coupon_plural') }}</span>
                            </a>
                        </li>`;
                        
                        // newLi += `<li><a class="has-arrow waves-effect waves-dark" href="#"
                        //         data-toggle="collapse" data-target="#procurementDropdown">
                        //         <i class="mdi mdi-truck-delivery"></i>
                        //         <span class="hide-menu">{{ trans('lang.procurement') }}</span>
                        //     </a>
                        //     <ul id="procurementDropdown" aria-expanded="false" class="collapse">
                        //         <li><a href="{!! url('procurement') !!}">{{ trans('lang.procurement_overview') }}</a></li>
                        //         <li><a href="{!! url('procurement/suppliers') !!}">{{ trans('lang.suppliers') }}</a></li>
                        //         <li><a href="{!! url('procurement/orders') !!}">{{ trans('lang.purchase_orders') }}</a></li>
                        //         <li><a href="{!! url('procurement/requests') !!}">{{ trans('lang.procurement_requests') }}</a></li>
                        //         <li><a href="{!! url('procurement/quotations') !!}">{{ trans('lang.quotations') }}</a></li>
                        //         <li><a href="{!! url('procurement/receipts') !!}">{{ trans('lang.stock_receipts') }}</a></li>
                        //         <li><a href="{!! url('procurement/reports') !!}">{{ trans('lang.procurement_reports') }}</a></li>
                        //     </ul>
                        // </li>`;
                        newLi += `<li>
                            <a class="waves-effect waves-dark" href="{!! url('messages') !!}" aria-expanded="false">
                                <i class="mdi mdi-message-text"></i>
                                <span class="hide-menu">{{ trans('lang.chat_inbox') }}</span>
                            </a>
                        </li>`;
                        if (enableAdvertisement) {
                            newLi += `<li><a class="has-arrow waves-effect waves-dark" href="#"
                        data-toggle="collapse" data-target="#adsDropdown">
                        <i class="mdi mdi-newspaper"></i>
                        <span class="hide-menu">{{ trans('lang.advertisement_plural') }}</span>
                            </a>
                            <ul id="adsDropdown" aria-expanded="false" class="collapse">
                                <li><a href="{!! url('advertisements/pending') !!}">{{ trans('lang.pending') }}</a></li>
                                <li><a href="{!! url('advertisements') !!}">{{ trans('lang.ads_list') }}</a></li>
                            </ul>
                        </li>`;
                        }
                        if (enableSelfDelivery) {
                            newLi += `<li><a class="waves-effect waves-dark"
                                href="{!! url('deliveryman') !!}" aria-expanded="false">
                                <i class="mdi mdi-run"></i>
                                <span class="hide-menu">{{ trans('lang.delivery_man') }}</span>
                            </a>
                            </li>`;
                        }


                        if(enableAdvertisement){
                            newLi+=`<li class="sidebar-promo">
                                <div class="promo-card">
                                    <div class="position-relative">
                                        <img src="{{asset('images/advertisement_promo.png')}}" class="mw-100" alt="">
                                        <h4 class="mb-2 mt-3">{{trans('lang.want_to_get_highlighted')}}</h4>
                                        <p class="mb-4">
                                            {{trans('lang.create_ads_to_get_highlighted_on_the_app_and_web_browser')}}
                                        </p>
                                        <a href="{{route('advertisements.create')}}" class="btn btn-primary">{{trans('lang.create_ads')}}</a>
                                    </div>
                                </div>
                            </li>`
                        }
                    }
                }
            }

            if(userData.role == "employee"){
                if (!userData.hasOwnProperty('employeePermissionId') || !userData.employeePermissionId) {
                    // No role assigned → maybe show message or empty menu
                    newLi += `<li><a href="#"><i class="mdi mdi-alert"></i> <span>No permissions assigned</span></a></li>`;
                } else {
                    database.collection('vendor_employee_roles')
                        .doc(userData.employeePermissionId)
                        .get()
                        .then(function(roleSnap) {
                            if (!roleSnap.exists) {
                                console.warn("Employee role document not found");
                                return;
                            }

                            var roleData = roleSnap.data();
                            $('#roleName').removeClass('d-none');
                            $('#roleName').text("{{trans('lang.assinged_role')}}" + ' : '+roleData.title);
                            var advPerm = false;

                            if (roleData.isEnable !== true) {                                       
                                return;
                            }

                            // Build menu based on permissions
                            var perms = roleData.permissions || [];

                            perms.forEach(function(perm) {
                                // Only add if isActive is true
                                if (perm.isActive !== true) return;

                                var title = perm.title;
                                var menuHtml = '';
                                switch (title) {
                                    case "Employee Role":
                                        if (!enableEmployeeManagement) break;
                                        menuHtml = `
                                        <li>
                                            <a class="waves-effect waves-dark" href="{!! route('role.index') !!}" aria-expanded="false">
                                                <i class="mdi mdi-lock"></i>
                                                <span class="hide-menu">{{ trans('lang.employee_role') }}</span>
                                            </a>
                                        </li>`;
                                        break;

                                    case "All Employee":
                                        if (!enableEmployeeManagement) break;
                                        menuHtml = `
                                        <li>
                                            <a class="waves-effect waves-dark" href="{!! route('employee.index') !!}" aria-expanded="false">
                                                <i class="mdi mdi-account"></i>
                                                <span class="hide-menu">{{ trans('lang.employee_plural') }}</span>
                                            </a>
                                        </li>`;
                                        break;

                                    case "Restaurant Information's":
                                        menuHtml = `
                                        <li>
                                            <a class="waves-effect waves-dark" href="{!! url('stores') !!}" aria-expanded="false">
                                                <i class="mdi mdi-store"></i>
                                                <span class="hide-menu">{{ trans('lang.myrestaurant_plural') }}</span>
                                            </a>
                                        </li>`;
                                        break;
                                    
                                    case "Manage Products":
                                        menuHtml = `
                                        <li>
                                            <a class="waves-effect waves-dark" href="{!! url('foods') !!}" aria-expanded="false">
                                                <i class="mdi mdi-food"></i>
                                                <span class="hide-menu">{{ trans('lang.food_plural') }}</span>
                                            </a>
                                        </li>`;
                                        break;

                                    case "Manage Order":
                                        menuHtml = `
                                        <li>
                                            <a class="has-arrow waves-effect waves-dark" href="#"
                                            data-toggle="collapse" data-target="#orderDropdown">
                                                <i class="mdi mdi-reorder-horizontal"></i>
                                                <span class="hide-menu">{{ trans('lang.order_plural') }}</span>
                                            </a>
                                            <ul id="orderDropdown" aria-expanded="false" class="collapse">
                                                <li><a href="{!! url('orders') !!}">{{ trans('lang.order_plural') }}</a></li>
                                                <li><a href="{!! url('placedOrders') !!}">{{ trans('lang.placed_orders') }}</a></li>
                                                <li><a href="{!! url('acceptedOrders') !!}">{{ trans('lang.accepted_orders') }}</a></li>
                                                <li><a href="{!! url('rejectedOrders') !!}">{{ trans('lang.rejected_orders') }}</a></li>
                                            </ul>
                                        </li>`;
                                        break;   
                                    case "Offers":
                                        menuHtml = `
                                        <li>
                                            <a class="waves-effect waves-dark" href="{!! url('coupons') !!}" aria-expanded="false">
                                                <i class="mdi mdi-sale"></i>
                                                <span class="hide-menu">{{ trans('lang.coupon_plural') }}</span>
                                            </a>
                                        </li>`;
                                        break;

                                    case "Manage Procurement":
                                        menuHtml = `
                                        <li><a class="has-arrow waves-effect waves-dark" href="#"
                                            data-toggle="collapse" data-target="#procurementDropdown">
                                            <i class="mdi mdi-truck-delivery"></i>
                                            <span class="hide-menu">{{ trans('lang.procurement') }}</span>
                                        </a>
                                            <ul id="procurementDropdown" aria-expanded="false" class="collapse">
                                                <li><a href="{!! url('procurement') !!}">{{ trans('lang.procurement_overview') }}</a></li>
                                                <li><a href="{!! url('procurement/suppliers') !!}">{{ trans('lang.suppliers') }}</a></li>
                                                <li><a href="{!! url('procurement/orders') !!}">{{ trans('lang.purchase_orders') }}</a></li>
                                                <li><a href="{!! url('procurement/requests') !!}">{{ trans('lang.procurement_requests') }}</a></li>
                                                <li><a href="{!! url('procurement/quotations') !!}">{{ trans('lang.quotations') }}</a></li>
                                                <li><a href="{!! url('procurement/receipts') !!}">{{ trans('lang.stock_receipts') }}</a></li>
                                                <li><a href="{!! url('procurement/reports') !!}">{{ trans('lang.procurement_reports') }}</a></li>
                                            </ul>
                                        </li>`;
                                        break;
                                    case "Special Discounts":                                               
                                        break;

                                    case "Advertisement":
                                        if (enableAdvertisement) {
                                            menuHtml = `
                                            <li><a class="has-arrow waves-effect waves-dark" href="#"
                                                data-toggle="collapse" data-target="#adsDropdown">
                                                <i class="mdi mdi-newspaper"></i>
                                                <span class="hide-menu">{{ trans('lang.advertisement_plural') }}</span>
                                                    </a>
                                                    <ul id="adsDropdown" aria-expanded="false" class="collapse">
                                                        <li><a href="{!! url('advertisements/pending') !!}">{{ trans('lang.pending') }}</a></li>
                                                        <li><a href="{!! url('advertisements') !!}">{{ trans('lang.ads_list') }}</a></li>
                                                    </ul>
                                                </li>`;
                                        }
                                        advPerm = true;
                                        break;
                                  
                                    case "Manage Delivery Man":
                                        if (enableSelfDelivery) {
                                            menuHtml = `
                                            <li>
                                                <a class="waves-effect waves-dark" href="{!! url('deliveryman') !!}" aria-expanded="false">
                                                    <i class="mdi mdi-run"></i>
                                                    <span class="hide-menu">{{ trans('lang.delivery_man') }}</span>
                                                </a>
                                            </li>`;
                                        }
                                        break;

                                    case "Woking Hours":   
                                        // Usually part of restaurant info
                                        break;

                                    case "Withdraw Method":
                                        menuHtml = `
                                        <li>
                                            <a class="waves-effect waves-dark" href="{!! url('withdraw-method') !!}" aria-expanded="false">
                                                <i class="fa fa-credit-card"></i>
                                                <span class="hide-menu">{{ trans('lang.withdrawal_method') }}</span>
                                            </a>
                                        </li>`;
                                        break;
                                   
                                    default:
                                        // unknown permission 
                                        break;
                                }
                                
                                if (menuHtml) {
                                    newLi += menuHtml;
                                }
                            });
                            if(enableAdvertisement && advPerm){
                                newLi+=`<li class="sidebar-promo">
                                    <div class="promo-card">
                                        <div class="position-relative">
                                            <img src="{{asset('images/advertisement_promo.png')}}" class="mw-100" alt="">
                                            <h4 class="mb-2 mt-3">{{trans('lang.want_to_get_highlighted')}}</h4>
                                            <p class="mb-4">
                                                {{trans('lang.create_ads_to_get_highlighted_on_the_app_and_web_browser')}}
                                            </p>
                                            <a href="{{route('advertisements.create')}}" class="btn btn-primary">{{trans('lang.create_ads')}}</a>
                                        </div>
                                    </div>
                                </li>`
                            }

                            // Customer chats: any store staff may reply — not permission-gated.
                            newLi += `<li>
                                <a class="waves-effect waves-dark" href="{!! url('messages') !!}" aria-expanded="false">
                                    <i class="mdi mdi-message-text"></i>
                                    <span class="hide-menu">{{ trans('lang.chat_inbox') }}</span>
                                </a>
                            </li>`;
                            $('#sidebarnav').append(newLi);
                            setActiveMenu();
                        })
                        .catch(function(err) {
                            console.error("Error fetching employee role:", err);
                        });

                    return;
                }
            }
            $('#sidebarnav').append(newLi);
            setActiveMenu();
        });

    }



// Global function to check if employee has permission for a specific title/section
async function getEmployeePermissionForTitle(userId, permissionTitle) {
    if (!userId || !permissionTitle) {
        return { isActive: false };
    }

    try {
        // 1. Get user
        const userSnap = await database.collection('users')
            .where('id', '==', userId)
            .limit(1)
            .get();

        if (userSnap.empty) {
            return { isActive: false };
        }

        const userData = userSnap.docs[0].data();

        if (!userData.employeePermissionId) {
            return { isActive: false };
        }

        // 2. Get role
        const roleSnap = await database.collection('vendor_employee_roles')
            .doc(userData.employeePermissionId)
            .get();

        if (!roleSnap.exists) {
            return { isActive: false };
        }

        const roleData = roleSnap.data();

        if (roleData.isEnable !== true) {
            return { isActive: false };
        }

        // 3. Find permission
        const perm = (roleData.permissions || []).find(p => p.title === permissionTitle);

        if (!perm) {
            return { isActive: false };
        }

        // Return the same field name you're already using
        return {
            isActive: !!perm.isActive
        };

    } catch (err) {
        console.error("Error fetching employee permission:", err);
        return { isActive: false };
    }
}

async function getCountryFromLatLng(lat, lng) {
    const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`;
    const response = await fetch(url, {
        headers: {
            'Accept': 'application/json'
        }
    });
    const data = await response.json();
    return data?.address?.country || '';
}

function handleFirebaseAuthError(error) {
    switch (error.code) {
        // Register
        case 'auth/email-already-in-use':
            return 'This email address is already registered.';

        case 'auth/weak-password':
            return 'Password should be at least 6 characters.';
            
        // Login
        case 'auth/user-not-found':
            return 'No account found with this email address.';

        case 'auth/wrong-password':
            return 'Incorrect password.';

        case 'auth/invalid-login-credentials':
            return 'Invalid email or password.';

        // Common
        case 'auth/invalid-email':
            return 'Please enter a valid email address.';

        case 'auth/user-disabled':
            return 'This account has been disabled.';

        case 'auth/too-many-requests':
            return 'Too many attempts. Please try again later.';

        case 'auth/network-request-failed':
            return 'Please check your internet connection.';

        case 'auth/requires-recent-login':
            return 'Please login again to continue.';

        case 'auth/invalid-credential':
            return 'Invalid login credentials.';

        default:
            return error.message || 'Something went wrong. Please try again.';
    }
}
</script>

</body>
</html>
