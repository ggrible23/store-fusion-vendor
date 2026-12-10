@extends('layouts.app')
@section('content')
{{-- Every id here is read by the dashboard script and appears exactly once — duplicating one
     would leave the second copy unpopulated (jQuery writes only to the first match).
     .business-analytics / .business-analytics-graph stay: the script shows them once the
     employee permission check passes. Stat tiles are <div onclick>, deliberately not <a>. --}}
<div id="main-wrapper" class="page-wrapper dashboard-page">
    <div class="container-fluid">

        <div class="ec-hero-banner mb-4">
            <div class="ec-hero-text">
                <h3>{{ trans('lang.welcome_back') }}, <span class="username-copy">{{ Auth::check() ? Auth::user()->name : '' }}</span> 👋</h3>
                <p>{{ trans('lang.dashboard_business_analytics') }}</p>
            </div>
            <div class="ec-hero-actions">
                <a href="{{ route('orders') }}" class="ec-hero-btn redirectionCheck">
                    <i class="mdi mdi-cart-outline"></i> {{ trans('lang.dashboard_total_orders') }}
                </a>
                <a href="{{ route('foods') }}" class="ec-hero-btn ec-hero-btn-outline redirectionCheck">
                    <i class="mdi mdi-food"></i> {{ trans('lang.food_plural') }}
                </a>
            </div>
        </div>

        <div class="business-analytics" style="display:none">
            {{-- Business analytics — one KPI tile per metric --}}
            <div class="row ec-kpi-row">
                <div class="col-xl-4 col-md-6 mb-3">
                    <div class="ec-kpi kpi-brand redirectionCheck" onclick="location.href='{!! route('payments') !!}'">
                        <div class="ec-kpi-head">
                            <span class="ec-kpi-icon"><i class="mdi mdi-cash-multiple"></i></span>
                            <span class="ec-kpi-label">{{ trans('lang.dashboard_total_earnings') }}</span>
                        </div>
                        <div class="ec-kpi-value earnings_count" id="earnings_count">0</div>
                    </div>
                </div>
                <div class="col-xl-4 col-md-6 mb-3">
                    <div class="ec-kpi kpi-green redirectionCheck" onclick="location.href='{!! route('orders') !!}'">
                        <div class="ec-kpi-head">
                            <span class="ec-kpi-icon"><i class="mdi mdi-cart-outline"></i></span>
                            <span class="ec-kpi-label">{{ trans('lang.dashboard_total_orders') }}</span>
                        </div>
                        <div class="ec-kpi-value" id="order_count">0</div>
                    </div>
                </div>
                <div class="col-xl-4 col-md-6 mb-3">
                    <div class="ec-kpi kpi-amber redirectionCheck" onclick="location.href='{!! route('foods') !!}'">
                        <div class="ec-kpi-head">
                            <span class="ec-kpi-icon"><i class="mdi mdi-food"></i></span>
                            <span class="ec-kpi-label">{{ trans('lang.dashboard_total_products') }}</span>
                        </div>
                        <div class="ec-kpi-value" id="product_count">0</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Vendor stores on a Leaflet map --}}
        <div class="card ec-card mb-3 store-map-section" id="storeMapSection" style="display:none">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div>
                    <h5 class="mb-0"><i class="mdi mdi-map-marker-radius mr-1"></i>{{ trans('lang.stores_on_map') }}</h5>
                    <small class="text-muted">{{ trans('lang.my_stores') }}</small>
                </div>
                <a href="{{ route('stores') }}" class="ec-link-btn">
                    {{ trans('lang.manage_store') }} <i class="mdi mdi-arrow-right"></i>
                </a>
            </div>
            <div class="card-body">
                <div id="storeMapLoading" class="text-center py-4 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <p class="mb-0">{{ trans('lang.loading_stores') }}</p>
                </div>
                <div id="storeMapError" class="text-center py-4" style="display:none;">
                    <p class="mb-2"><i class="mdi mdi-alert-circle-outline text-danger" style="font-size:2rem;"></i></p>
                    <p class="mb-0 text-muted">{{ trans('lang.error_loading_stores') }}</p>
                </div>
                <div id="storeMapEmpty" class="text-center py-4" style="display:none;">
                    <p class="mb-2"><i class="mdi mdi-storefront-outline text-muted" style="font-size:3rem;"></i></p>
                    <p class="mb-1 font-weight-bold">{{ trans('lang.no_stores_yet') }}</p>
                    <p class="mb-3 text-muted">{{ trans('lang.create_your_first_store') }}</p>
                    <a href="{{ route('stores.create') }}" class="btn ec-btn-brand">
                        <i class="mdi mdi-plus"></i> {{ trans('lang.create_store') }}
                    </a>
                </div>
                <div id="storeMapNoCoords" class="alert alert-warning mb-2" style="display:none;">
                    {{ trans('lang.stores_map_empty') }}
                    <a href="{{ route('stores') }}" class="alert-link ml-1">{{ trans('lang.update_store_location') }}</a>
                </div>
                <div id="storeMap" style="height:380px;"></div>
            </div>
        </div>

        {{-- Sales trend + service / sales overview + order status breakdown --}}
        <div class="row ec-equal-row business-analytics-graph" style="display:none">
            <div class="col-lg-8 mb-3">
                <div class="card ec-card">
                    <div class="card-header">
                        <div>
                            <h5 class="mb-0">{{ trans('lang.total_sales') }}</h5>
                            <small class="text-muted">{{ trans('lang.sub_total_sales') }}</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="ec-chart-box ec-chart-box-lg">
                            <canvas id="sales-chart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 mb-3">
                <div class="card ec-card ec-status-card">
                    <div class="card-header">
                        <div>
                            <h5 class="mb-0">{{ trans('lang.dashboard_order_status') }}</h5>
                            <small class="text-muted">{{ trans('lang.sub_order_status') }}</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="ec-chart-box ec-chart-box-sm">
                            <canvas id="status-chart"></canvas>
                        </div>
                        {{-- These spans carry the ids the status queries write to; the doughnut reads the same values --}}
                        <ul class="ec-status-list" id="statusList">
                            <li><span class="dot" style="background: #6366f1"></span><a class="ec-status-name redirectionCheck" href="{!! route('placedOrders') !!}">{{ trans('lang.dashboard_order_placed') }}</a><span class="ec-status-count" id="placed_count">0</span><span class="ec-status-pct" data-pct-for="placed_count">0%</span></li>
                            <li><span class="dot" style="background: #22c55e"></span><a class="ec-status-name redirectionCheck" href="{!! route('acceptedOrders') !!}">{{ trans('lang.dashboard_order_confirmed') }}</a><span class="ec-status-count" id="confirmed_count">0</span><span class="ec-status-pct" data-pct-for="confirmed_count">0%</span></li>
                            <li><span class="dot" style="background: #0ea5e9"></span><a class="ec-status-name redirectionCheck" href="{!! route('orders') !!}">{{ trans('lang.dashboard_order_shipped') }}</a><span class="ec-status-count" id="shipped_count">0</span><span class="ec-status-pct" data-pct-for="shipped_count">0%</span></li>
                            <li><span class="dot" style="background: #16a34a"></span><a class="ec-status-name redirectionCheck" href="{!! route('orders') !!}">{{ trans('lang.dashboard_order_completed') }}</a><span class="ec-status-count" id="completed_count">0</span><span class="ec-status-pct" data-pct-for="completed_count">0%</span></li>
                            <li><span class="dot" style="background: #ef4444"></span><a class="ec-status-name redirectionCheck" href="{!! route('rejectedOrders') !!}">{{ trans('lang.dashboard_order_rejected') }}</a><span class="ec-status-count" id="canceled_count">0</span><span class="ec-status-pct" data-pct-for="canceled_count">0%</span></li>
                            <li><span class="dot" style="background: #f97316"></span><a class="ec-status-name redirectionCheck" href="{!! route('orders') !!}">{{ trans('lang.dashboard_order_failed') }}</a><span class="ec-status-count" id="failed_count">0</span><span class="ec-status-pct" data-pct-for="failed_count">0%</span></li>
                            <li><span class="dot" style="background: #f59e0b"></span><a class="ec-status-name redirectionCheck" href="{!! route('orders') !!}">{{ trans('lang.dashboard_order_pending') }}</a><span class="ec-status-count" id="pending_count">0</span><span class="ec-status-pct" data-pct-for="pending_count">0%</span></li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-3">
                <div class="card ec-card">
                    <div class="card-header">
                        <div>
                            <h5 class="mb-0">{{ trans('lang.service_overview') }}</h5>
                            <small class="text-muted">{{ trans('lang.sub_service_overview') }}</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="ec-chart-box ec-chart-box-sm">
                            <canvas id="visitors"></canvas>
                        </div>
                        <ul class="ec-status-list" id="service_legend"></ul>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 mb-3">
                <div class="card ec-card">
                    <div class="card-header">
                        <div>
                            <h5 class="mb-0">{{ trans('lang.sales_overview') }}</h5>
                            <small class="text-muted">{{ trans('lang.sub_sales_overview') }}</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="ec-chart-box ec-chart-box-sm">
                            <canvas id="commissions"></canvas>
                        </div>
                        <ul class="ec-status-list" id="sales_legend"></ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- Recent orders --}}
        <div class="row daes-sec-sec mb-3">
            <div class="col-lg-12">
                <div class="card ec-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <div>
                            <h5 class="mb-0">{{ trans('lang.recent_orders') }}</h5>
                        </div>
                        <a href="{{ route('orders') }}" class="ec-link-btn redirectionCheck">
                            {{ trans('lang.view_all') }} <i class="mdi mdi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table ec-recent-table ec-list-table mb-0" id="orderTable">
                                <thead>
                                <tr>
                                    <th>{{ trans('lang.order_id') }}</th>
                                    <th>{{ trans('lang.order_user_id') }}</th>
                                    <th>{{ trans('lang.order_type') }}</th>
                                    <th>{{ trans('lang.total_amount') }}</th>
                                    <th>{{ trans('lang.quantity') }}</th>
                                    <th>{{ trans('lang.order_date') }}</th>
                                    <th>{{ trans('lang.order_order_status_id') }}</th>
                                </tr>
                                </thead>
                                <tbody id="append_list_recent_order">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')

    {{-- Leaflet + OpenStreetMap tiles for the vendor stores map --}}
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    {{-- Chart.js 4 (the bundled public/js/chart.js is v2.7.1 and is not used by this page). --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <script>

        jQuery("#data-table_processing").show();
        
        var database = firebase.firestore();
        var currency = database.collection('settings');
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

        var vendorUserId = "{{ $vendorUserId }}";
        var vendorId = null;   // primary/active store (legacy single-value reads)
        var vendorIds = [];      // EVERY store this vendor owns (multi-store)
        // Declared here, NOT beside getVendorIds() below: that function is
        // invoked at the top of this script, and `var` only hoists the name —
        // the `= null` initialiser would not have run yet, so the cache guard
        // saw `undefined`, passed the `!== null` check and resolved with
        // `undefined` ("Cannot read properties of undefined (reading 'length')").
        var cachedVendorIds = null;
        var authRole = "{{ $authRole }}";
        var empVendorId = "{{ $empVendorId }}";
        if(authRole == 'vendor'){
            $('.business-analytics').show();
            $('.business-analytics-graph').show();
            ecRefreshCharts(); // charts built while the row was hidden re-measure at the real size / DPR (crisp centre text)
        }else{
            $('.business-analytics').hide();
            $('.business-analytics-graph').hide();
        }
        database.collection('users').doc(vendorUserId).get().then(async function(snapshots) {
            var userData=snapshots.data();
            if(userData.hasOwnProperty('vendorID')&&userData.vendorID!=''&&userData.vendorID!=null) {
                database.collection('settings').doc("document_verification_settings").get().then(async function(snapshots) {
                    var documentVerification=snapshots.data();
                    if(documentVerification.isRestaurantVerification) {
                        if((userData.hasOwnProperty('isDocumentVerify')&&userData.isDocumentVerify==true)) {

                        }else{
                            const divs = document.querySelectorAll('.redirectionCheck');

                            divs.forEach(div => {
                                div.removeAttribute('onclick'); // Remove the onclick attribute
                                div.style.cursor = "default";   // Optional: Change the cursor to indicate non-clickable
                            });

                            // Replace href for specific <a> elements by class
                            const links = document.querySelectorAll('.redirectionCheck');
                            links.forEach(link => {
                                link.setAttribute('href', '#');
                                link.style.pointerEvents = "none"; // Optional: Disable clicks
                                link.style.cursor = "default";    // Optional: Change cursor
                            });
                        }
                    }
                })
            }else{

                const divs = document.querySelectorAll('.redirectionCheck');

                divs.forEach(div => {
                    div.removeAttribute('onclick'); // Remove the onclick attribute
                    div.style.cursor = "default";   // Optional: Change the cursor to indicate non-clickable
                });

                // Replace href for specific <a> elements by class
                const links = document.querySelectorAll('.redirectionCheck');
                links.forEach(link => {
                    link.setAttribute('href', '#');
                    link.style.pointerEvents = "none"; // Optional: Disable clicks
                    link.style.cursor = "default";    // Optional: Change cursor
                });
            }
        });
        
        getVendorIds(vendorUserId).then(ids => {

            vendorIds = ids;
            vendorId = ids.length ? ids[0] : null;
            var ordersRef = database.collection('restaurant_orders');
            var productsRef = database.collection('vendor_products');
            
            jQuery("#data-table_processing").show();
            
            $(document).ready(function () {
                queryByVendorIds(ordersRef, 'vendorID', vendorIds).then(
                    (snapshot) => {
                        jQuery("#order_count").empty();
                        jQuery("#order_count").text(snapshot.docs.length);
                    });
                queryByVendorIds(productsRef, 'vendorID', vendorIds).then(
                    (snapshot) => {
                        jQuery("#product_count").empty();
                        jQuery("#product_count").text(snapshot.docs.length);
                        setVisitors();
                    });
                getTotalEarnings();
                queryByVendorIds(ordersRef, 'vendorID', vendorIds, q => q.where('status', 'in', ["Order Placed"])).then(
                    (snapshot) => {
                        jQuery("#placed_count").empty();
                        jQuery("#placed_count").text(snapshot.docs.length);
                        scheduleStatusChart();
                    });
                queryByVendorIds(ordersRef, 'vendorID', vendorIds, q => q.where('status', 'in', ["Order Accepted", "Driver Accepted"])).then(
                    (snapshot) => {
                        jQuery("#confirmed_count").empty();
                        jQuery("#confirmed_count").text(snapshot.docs.length);
                        scheduleStatusChart();
                    });
                queryByVendorIds(ordersRef, 'vendorID', vendorIds, q => q.where('status', 'in', ["Order Shipped", "In Transit"])).then(
                    (snapshot) => {
                        jQuery("#shipped_count").empty();
                        jQuery("#shipped_count").text(snapshot.docs.length);
                        scheduleStatusChart();
                    });
                queryByVendorIds(ordersRef, 'vendorID', vendorIds, q => q.where('status', 'in', ["Order Completed"])).then(
                    (snapshot) => {
                        jQuery("#completed_count").empty();
                        jQuery("#completed_count").text(snapshot.docs.length);
                        scheduleStatusChart();
                    });
                queryByVendorIds(ordersRef, 'vendorID', vendorIds, q => q.where('status', 'in', ["Order Rejected"])).then(
                    (snapshot) => {
                        jQuery("#canceled_count").empty();
                        jQuery("#canceled_count").text(snapshot.docs.length);
                        scheduleStatusChart();
                    });
                queryByVendorIds(ordersRef, 'vendorID', vendorIds, q => q.where('status', 'in', ["Driver Rejected"])).then(
                    (snapshot) => {
                        jQuery("#failed_count").empty();
                        jQuery("#failed_count").text(snapshot.docs.length);
                        scheduleStatusChart();
                    });
                queryByVendorIds(ordersRef, 'vendorID', vendorIds, q => q.where('status', 'in', ["Driver Pending"])).then(
                    (snapshot) => {
                        jQuery("#pending_count").empty();
                        jQuery("#pending_count").text(snapshot.docs.length);
                        scheduleStatusChart();
                    });
                var offest = 1;
                var pagesize = 10;
                var start = null;
                var end = null;
                var endarray = [];
                var inx = parseInt(offest) * parseInt(pagesize);
                var append_listrecent_order = document.getElementById('append_list_recent_order');
                append_listrecent_order.innerHTML = '';
                ref = database.collection('restaurant_orders');
                // Recent orders = the latest orders of any status across ALL of the
                // vendor's stores (the old list only showed in-progress ones, so a restaurant
                // whose orders are all completed saw an empty card). Same status+createdAt index,
                // 10 values fit the 'in' limit; every store is capped at `inx` and the union is
                // re-sorted so the card still shows the newest `inx` overall.
                queryByVendorIds(ordersRef, 'vendorID', vendorIds, q => q.orderBy('createdAt', 'desc').where('status', 'in', ["Order Placed", "Order Accepted", "Driver Pending", "Driver Accepted", "Order Shipped", "In Transit", "Order Completed", "Order Rejected", "Driver Rejected", "Order Cancelled"]).limit(inx)).then(async (snapshots) => {
                    snapshots.docs.sort(function (a, b) {
                        var av = a.data().createdAt, bv = b.data().createdAt;
                        var am = av && typeof av.toMillis === 'function' ? av.toMillis() : 0;
                        var bm = bv && typeof bv.toMillis === 'function' ? bv.toMillis() : 0;
                        return bm - am;
                    });
                    snapshots.docs = snapshots.docs.slice(0, inx);
                    var html = '';
                    html = await buildOrderHTML(snapshots);
                    if (html != '') {
                        append_listrecent_order.innerHTML = html;
                        start = snapshots.docs[snapshots.docs.length - 1];
                        endarray.push(snapshots.docs[0]);
                    }
                    $('#orderTable').DataTable({
                        order: [],
                        columnDefs: [
                            {
                                targets: 5,
                                type: 'date',
                                render: function (data) {
                                    return data;
                                }
                            },
                            {orderable: false, targets: [6]},
                        ],
                        order: [['5', 'desc']],
                        "language": datatableLang,
                        // recent-orders card: plain table look (no search / paging chrome, no responsive collapsing)
                        dom: 't', paging: false, searching: false, info: false, responsive: false
                    });
                });
            });
        });
       
        // ── multi-store helpers ─────────────────────────────────────────────
        // Every store this account owns (vendors.author == uid). The primary
        // pointer (users/vendorID) is listed first and the rest are sorted by
        // title then id, so a vendor with several stores sees ALL of their data
        // and still agrees with the rest of the panel on which store is "first".
        // (cachedVendorIds is declared with the other shared vars above so it
        // is already initialised by the time this function is called.)
        async function getVendorIds(vendorUser) {
            // `!=` also catches undefined, so a stale or missing cache can never
            // resolve the caller with a non-array.
            if (cachedVendorIds != null) {
                return cachedVendorIds;
            }
            var ids = [];
            const role = (typeof authRole !== 'undefined' && authRole) ? authRole : 'vendor';
            if (role === 'vendor') {
                var snap = await database.collection('vendors').where('author', '==', vendorUser).get();
                var stores = [];
                snap.docs.forEach(function (doc) {
                    var data = doc.data();
                    stores.push({id: data.id || doc.id, title: (data.title || '') + ''});
                });
                stores.sort(function (a, b) {
                    var byTitle = a.title.localeCompare(b.title);
                    return byTitle !== 0 ? byTitle : a.id.localeCompare(b.id);
                });
                var primary = null;
                try {
                    var userSnap = await database.collection('users').doc(vendorUser).get();
                    primary = userSnap.exists ? (userSnap.data().vendorID || null) : null;
                } catch (e) {
                    console.error('getVendorIds: could not read user doc', e);
                }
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
            } else if (typeof empVendorId !== 'undefined' && empVendorId) {
                // An employee is assigned to exactly one store.
                ids = [empVendorId];
            }
            cachedVendorIds = ids;
            return ids;
        }

        // Runs one query per store (a Firestore query allows only ONE `in`
        // clause and most of these already filter on status `in`, so per-store
        // queries are the form that always works) and merges the results into a
        // snapshot-shaped object — .docs / .empty / .size / .forEach — so every
        // existing caller keeps working unchanged. A single-store vendor runs
        // exactly one query, i.e. the same cost as before.
        async function queryByVendorIds(base, field, ids, chain) {
            var list = (ids || []).filter(Boolean);
            if (!list.length) {
                return {docs: [], empty: true, size: 0, forEach: function () {}};
            }
            var snaps = await Promise.all(list.map(function (id) {
                var q = base.where(field, '==', id);
                if (typeof chain === 'function') {
                    q = chain(q);
                }
                return q.get();
            }));
            var docs = [];
            snaps.forEach(function (snap) {
                snap.forEach(function (doc) { docs.push(doc); });
            });
            return {
                docs: docs,
                size: docs.length,
                empty: docs.length === 0,
                forEach: function (cb) { docs.forEach(cb); }
            };
        }
       
        async function getTotalEarnings() {

            const months = Array(12).fill(0);
            const currentYear = new Date().getFullYear();

            let totalEarning = 0;
            let adminCommissionTotal = 0;

            await queryByVendorIds(database.collection('restaurant_orders'), 'vendorID', vendorIds, q => q.where('status', 'in', ["Order Completed"])).then((orderSnapshots) => {
                orderSnapshots.docs.forEach((doc) => {

                    let order = doc.data();
                    
                    let order_subtotal = 0;
                    let total_discount = 0;
                    let total_tax_amount = 0;
                    let tip_amount = parseFloat(order.tip_amount || 0);
                    let deliveryCharge = parseFloat(order.deliveryCharge || 0);
                    let platformFee = parseFloat(order.platformFee || 0);
                    let packagingCharge = parseFloat(order.vendor.packagingCharge || 0);
                    let packagingChargeEnable = order.packagingChargeEnable;

                    //  Calculate subtotal and product extras
                    for (let i = 0; i < order.products.length; i++) {
                        let product = order.products[i];
                        let basePrice = (product.discountPrice && parseFloat(product.discountPrice) > 0) ? parseFloat(product.discountPrice) : parseFloat(product.price);
                        let itemGross = (basePrice + parseFloat(product.extras_price || 0)) * parseInt(product.quantity);
                        order_subtotal += itemGross;
                    }

                    // Total discounts
                    let order_discount = parseFloat(order.discount || 0);
                    let special_discount = parseFloat(order.specialDiscount?.special_discount || 0);
                        total_discount = order_discount + special_discount;

                    // Calculate item-level taxes (if product-level)
                    if (order.taxScope === "product") {
                        let itemSubtotal = order_subtotal;
                        order.products.forEach(product => {
                            let basePrice = (product.discountPrice && parseFloat(product.discountPrice) > 0) ? parseFloat(product.discountPrice) : parseFloat(product.price);
                            let itemGross = (basePrice + parseFloat(product.extras_price || 0)) * parseInt(product.quantity);
                            let itemDiscount = (itemSubtotal > 0) ? (itemGross / itemSubtotal) * total_discount : 0;
                            let itemTaxable = Math.max(0, itemGross - itemDiscount);
                            let itemTaxes = product.taxSetting || [];
                            itemTaxes.forEach(tax => {
                                if (tax.enable) {
                                    let taxAmount = 0;
                                    if (tax.type === "percentage") {
                                        taxAmount = (tax.tax / 100) * itemTaxable;
                                    } else {
                                        taxAmount = tax.tax * product.quantity;
                                    }
                                    total_tax_amount += parseFloat(taxAmount);
                                }
                            });
                        });
                    } 

                    // Order-level taxes (if order-level)
                    if (order.taxScope === "order") {
                        let orderTaxable = Math.max(0, order_subtotal - total_discount);
                        (order.taxSetting || []).forEach(tax => {
                            if (tax.enable) {
                                let taxAmount = 0;
                                if (tax.type === "percentage") {
                                    taxAmount = (tax.tax / 100) * orderTaxable;
                                } else {
                                    taxAmount = tax.tax;
                                }
                                total_tax_amount += parseFloat(taxAmount);
                            }
                        });
                    }

                    // Packaging taxes
                    let extraCharges = [
                        {key: 'packaging', amount: packagingCharge, taxes: order.packagingTax || []},
                    ];

                    extraCharges.forEach(scope => {
                        if (scope.key === "packaging" && !packagingChargeEnable) {
                            return;
                        }
                        scope.taxes?.forEach(tax => {
                            if (tax.enable) {
                                let taxAmount = 0;
                                if (tax.type === "percentage") {
                                    taxAmount = (tax.tax / 100) * scope.amount;
                                } else {
                                    taxAmount = tax.tax;
                                }
                                total_tax_amount += parseFloat(taxAmount);
                            }
                        });
                    });

                    //Final subtotal after discounts
                    order_subtotal = order_subtotal - total_discount;

                    // Final total
                    let order_total = order_subtotal + (packagingChargeEnable ? packagingCharge : 0) + total_tax_amount;
                    
                    // Total earning
                    totalEarning += order_total;

                    // Monthly graph
                    if (order.createdAt) {
                        let date = order.createdAt.toDate();
                        if (date.getFullYear() === currentYear) {
                            months[date.getMonth()] += order_total;
                        }
                    }
                });
            });

            let formattedTotal = currencyAtRight
                ? totalEarning.toFixed(decimal_degits) + currentCurrency
                : currentCurrency + totalEarning.toFixed(decimal_degits);
        
            $("#earnings_count, #earnings_count_graph, .earnings_over_time, #total_earnings_header").text(formattedTotal);

            let labels = ['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
            
            renderChart($('#sales-chart'), months, labels);

            setCommision();
            
            jQuery("#data-table_processing").hide();
        }

        async function buildOrderHTML(snapshots) {
            var html = '';
            await Promise.all(snapshots.docs.map(async (listval) => {
                var val = listval.data();
                var getData = await getListData(val);
                html += getData;
            }));
            return html;
        }
        async function getListData(val) {
            var html = '';
            var route = '';
            if(authRole == 'vendor'){
                route = '<?php echo route("orders.edit", ":id"); ?>';
                route = route.replace(':id', val.id);
            }else{
                const perm = await getEmployeePermissionForTitle(vendorUserId, "Manage Order");                 

                if (perm.isActive) {
                    route = '<?php echo route("orders.edit", ":id"); ?>';
                    route = route.replace(':id', val.id);
                } else{
                    route = 'javascript:void(0)';
                }
            }
           
            html = html + '<tr>';
            html = html + '<td data-url="' + route + '" class="redirecttopage">' + val.id + '</td>';
            html = html + '<td data-url="' + route + '" class="redirecttopage">' + val.author.firstName + ' ' + val.author.lastName + '</td>';
            if (val.takeAway == true) {
                html = html + '<td data-url="' + route + '" class="redirecttopage">Take away</td>';
            } else {
                html = html + '<td data-url="' + route + '" class="redirecttopage">Order Delivery</td>';
            }
            var price = 0;
            if (val.deliveryCharge != undefined) {
                price = parseInt(val.deliveryCharge) + price;
            }
            if (val.tip_amount != undefined) {
                price = parseInt(val.tip_amount) + price;
            }
            var date = '';
            var time = '';
            if (val.hasOwnProperty('createdAt')) {
                try {
                    date = val.createdAt.toDate().toDateString();
                    time = val.createdAt.toDate().toLocaleTimeString();
                } catch (e) {
                }
            }
            var price = await buildHTMLProductstotal(val);
            html = html + '<td data-url="' + route + '" class="redirecttopage">' + price + '</td>';
            html = html + '<td data-url="' + route + '" class="redirecttopage"><i class="fa fa-shopping-cart"></i> ' + val.products.length + '</td>';
            html = html + '<td data-url="' + route + '" class="redirecttopage">' + date + ' ' + time + '</td>';
            if (val.status == 'Order Placed') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="order_placed"><span>' + val.status + '</span></span></td>';
            } else if (val.status == 'Order Accepted') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="order_accepted"><span>' + val.status + '</span></span></td>';
            } else if (val.status == 'Order Rejected') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="order_rejected"><span>' + val.status + '</span></span></td>';
            } else if (val.status == 'Driver Pending') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="driver_pending"><span>' + val.status + '</span></span></td>';
            } else if (val.status == 'Driver Rejected') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="driver_rejected"><span>' + val.status + '</span></span></td>';
            } else if (val.status == 'Order Shipped') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="order_shipped"><span>' + val.status + '</span></span></td>';
            } else if (val.status == 'In Transit') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="in_transit"><span>' + val.status + '</span></span></td>';
            } else if (val.status == 'Order Completed') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="order_completed"><span>' + val.status + '</span></span></td>';
            } else if (val.status == 'Driver Accepted') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="driver_accepted"><span>' + val.status + '</span></span></td>';
            } else if (val.status == 'Order Cancelled') {
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="order_rejected"><span>' + val.status + '</span></span></td>';
            } else {
                // any other status still needs its cell — a missing one makes DataTables raise "Incorrect column count"
                html = html + '<td class="redirecttopage" data-url="' + route + '"><span class="order_placed"><span>' + (val.status || '-') + '</span></span></td>';
            }
            html = html + '</a></tr>';
            return html;
        }
        /* ──────────────────────────────────────────────────────────────────────
           Dashboard charts (Chart.js 4) — same system as foodie-admin's dashboard:
           one ink palette, one tooltip, one currency format; the accent follows
           --admin-panel-color so the charts take the panel colour.
           ────────────────────────────────────────────────────────────────────── */
        var EC_INK        = '#0C111C';
        var EC_INK_MUTED  = '#8a90a6';
        var EC_GRID       = 'rgba(148, 163, 184, .18)';

        function ecBrand() {
            return (getComputedStyle(document.documentElement)
                .getPropertyValue('--admin-panel-color') || '#844AEF').trim();
        }

        // Categorical palette — fixed, so side-by-side series stay distinguishable.
        var EC_SERIES = ['#6366f1', '#22c55e', '#0ea5e9', '#f59e0b', '#f43f5e', '#8b5cf6'];

        function ecMoney(value) {
            var v = parseFloat(value || 0).toFixed(decimal_degits);
            return currencyAtRight ? v + currentCurrency : currentCurrency + v;
        }

        // Compact axis ticks — "$12.5k" instead of "$12500.00".
        function ecMoneyShort(value) {
            var n = parseFloat(value || 0), abs = Math.abs(n), out;
            if (abs >= 1e9)      out = (n / 1e9).toFixed(1).replace(/\.0$/, '') + 'B';
            else if (abs >= 1e6) out = (n / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
            else if (abs >= 1e3) out = (n / 1e3).toFixed(1).replace(/\.0$/, '') + 'k';
            else                 out = String(Math.round(n));
            return currencyAtRight ? out + currentCurrency : currentCurrency + out;
        }

        var EC_TOOLTIP = {
            backgroundColor: 'rgba(12, 17, 28, .92)',
            titleColor: '#fff',
            bodyColor: '#e5e7eb',
            borderColor: 'rgba(255,255,255,.08)',
            borderWidth: 1,
            padding: 12,
            cornerRadius: 10,
            displayColors: true,
            boxWidth: 8,
            boxHeight: 8,
            boxPadding: 6,
            usePointStyle: true,
        };

        // Charts created while their card was display:none measure a 0×0 box and are later stretched
        // by CSS, which blurs the canvas-drawn centre labels. Re-measure + redraw once visible / on resize.
        function ecRefreshCharts() {
            ['sales-chart', 'status-chart', 'visitors', 'commissions'].forEach(function (id) {
                var el = document.getElementById(id); var c = el && Chart.getChart(el);
                if (c) { c.resize(); c.draw(); }
            });
        }
        $(window).on('resize', function () { clearTimeout(window.__ecRz); window.__ecRz = setTimeout(ecRefreshCharts, 150); });
        // Chart.js 4 throws if a canvas already hosts a chart; builders can re-run as data settles.
        function ecResetCanvas(el) {
            if (!el) return null;
            var existing = Chart.getChart(el);
            if (existing) existing.destroy();
            return el;
        }

        // Writes the total into the doughnut hole.
        var ecDoughnutCenter = {
            id: 'ecDoughnutCenter',
            afterDraw: function (chart) {
                var opts = chart.options.plugins.ecDoughnutCenter;
                if (!opts || !opts.display) return;
                var meta = chart.getDatasetMeta(0);
                if (!meta || !meta.data || !meta.data.length) return;
                var ctx = chart.ctx, x = meta.data[0].x, y = meta.data[0].y;
                ctx.save();
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.font = '800 22px Urbanist, Nunito, sans-serif';
                ctx.fillStyle = EC_INK;
                ctx.fillText(opts.value || '', x, y - 6);
                ctx.font = '600 12px Urbanist, Nunito, sans-serif';
                ctx.fillStyle = EC_INK_MUTED;
                ctx.fillText(opts.label || '', x, y + 15);
                ctx.restore();
            }
        };
        Chart.register(ecDoughnutCenter);

        // Shared doughnut config — thin ring, rounded segments, Chart.js legend off (rows are drawn by ecRenderLegend).
        function ecDoughnutOptions(centerValue, centerLabel, moneyTooltip) {
            return {
                maintainAspectRatio: false,
                responsive: true,
                cutout: '72%',
                layout: { padding: 4 },
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, EC_TOOLTIP, {
                        callbacks: {
                            label: function (ctx) {
                                var v = ctx.parsed;
                                return ' ' + ctx.label + ': ' + (moneyTooltip ? ecMoney(v) : v);
                            }
                        }
                    }),
                    ecDoughnutCenter: { display: true, value: centerValue, label: centerLabel },
                },
            };
        }

        // Legend rows under a doughnut: colour dot, label, value, share of total.
        function ecRenderLegend(targetId, labels, values, colors, isMoney) {
            var el = document.getElementById(targetId);
            if (!el) return;
            var total = values.reduce(function (a, b) { return a + b; }, 0);
            el.innerHTML = labels.map(function (label, i) {
                var value = values[i] || 0;
                var pct = total > 0 ? Math.round((value / total) * 100) : 0;
                return '<li>' +
                           '<span class="dot" style="background:' + colors[i] + '"></span>' +
                           '<span class="ec-status-name">' + label + '</span>' +
                           '<span class="ec-status-count">' + (isMoney ? ecMoney(value) : value.toLocaleString()) + '</span>' +
                           '<span class="ec-status-pct">' + pct + '%</span>' +
                       '</li>';
            }).join('');
        }

        function ecHexToRgba(hex, alpha) {
            var h = String(hex).replace('#', '').trim();
            if (h.length === 3) { h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2]; }
            if (!/^[0-9a-fA-F]{6}$/.test(h)) { h = '844AEF'; }
            var r = parseInt(h.substr(0, 2), 16), g = parseInt(h.substr(2, 2), 16), b = parseInt(h.substr(4, 2), 16);
            return 'rgba(' + r + ', ' + g + ', ' + b + ', ' + alpha + ')';
        }

        function renderChart(chartNode, data, labels) {
            // Called with a jQuery object; Chart.js 4 needs the raw canvas.
            var el = (chartNode && chartNode.jquery) ? chartNode[0] : chartNode;
            el = ecResetCanvas(el);
            if (!el) return null;
            var brand = ecBrand();
            // Vertical gradient under the line.
            var ctx = el.getContext('2d');
            var h = el.clientHeight || 260;
            var fill = ctx.createLinearGradient(0, 0, 0, h);
            fill.addColorStop(0, ecHexToRgba(brand, .28));
            fill.addColorStop(1, ecHexToRgba(brand, 0));
            return new Chart(el, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: "{{ trans('lang.total_sales') }}",
                        data: data,
                        borderColor: brand,
                        backgroundColor: fill,
                        borderWidth: 2.5,
                        fill: true,
                        tension: .4,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#fff',
                        pointHoverBackgroundColor: '#fff',
                        pointBorderColor: brand,
                        pointHoverBorderColor: brand,
                        pointBorderWidth: 2,
                        pointHoverBorderWidth: 3,
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    responsive: true,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: Object.assign({}, EC_TOOLTIP, {
                            callbacks: { label: function (c) { return ' ' + ecMoney(c.parsed.y); } }
                        }),
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: EC_GRID, drawTicks: false },
                            ticks: {
                                padding: 10, maxTicksLimit: 5, color: EC_INK_MUTED,
                                font: { size: 11.5, weight: '600', family: 'Urbanist, Nunito, sans-serif' },
                                callback: function (value) { return ecMoneyShort(value); },
                            },
                        },
                        x: {
                            border: { display: false },
                            grid: { display: false },
                            ticks: { padding: 6, color: EC_INK_MUTED, font: { size: 11.5, weight: '600', family: 'Urbanist, Nunito, sans-serif' } },
                        },
                    },
                }
            });
        }

        $(document).ready(function () {
            $(document.body).on('click', '.redirecttopage', function () {
                var url = $(this).attr('data-url');
                window.location.href = url;
            });
        });
        function buildHTMLProductstotal(snapshotsProducts) {
            let order_subtotal = 0;
            let total_discount = 0;
            let total_tax_amount = 0;
            let tip_amount = parseFloat(snapshotsProducts.tip_amount || 0);
            let deliveryCharge = parseFloat(snapshotsProducts.deliveryCharge || 0);
            let platformFee = parseFloat(snapshotsProducts.platformFee || 0);
            let packagingCharge = parseFloat(snapshotsProducts.vendor.packagingCharge || 0);
            let packagingChargeEnable = snapshotsProducts.packagingChargeEnable;

            //  Calculate subtotal and product extras
            for (let i = 0; i < snapshotsProducts.products.length; i++) {
                let product = snapshotsProducts.products[i];
                let basePrice = (product.discountPrice && parseFloat(product.discountPrice) > 0) ? parseFloat(product.discountPrice) : parseFloat(product.price);
                let itemGross = (basePrice + parseFloat(product.extras_price || 0)) * parseInt(product.quantity);
                order_subtotal += itemGross;
            }

            // Total discounts
            let order_discount = parseFloat(snapshotsProducts.discount || 0);
            let special_discount = parseFloat(snapshotsProducts.specialDiscount?.special_discount || 0);
                total_discount = order_discount + special_discount;

            // Calculate item-level taxes (if product-level)
            if (snapshotsProducts.taxScope === "product") {
                let itemSubtotal = order_subtotal;
                snapshotsProducts.products.forEach(product => {
                    let basePrice = (product.discountPrice && parseFloat(product.discountPrice) > 0) ? parseFloat(product.discountPrice) : parseFloat(product.price);
                    let itemGross = (basePrice + parseFloat(product.extras_price || 0)) * parseInt(product.quantity);
                    let itemDiscount = (itemSubtotal > 0) ? (itemGross / itemSubtotal) * total_discount : 0;
                    let itemTaxable = Math.max(0, itemGross - itemDiscount);
                    let itemTaxes = product.taxSetting || [];
                    itemTaxes.forEach(tax => {
                        if (tax.enable) {
                            let taxAmount = 0;
                            if (tax.type === "percentage") {
                                taxAmount = (tax.tax / 100) * itemTaxable;
                            } else {
                                taxAmount = tax.tax * product.quantity;
                            }
                            total_tax_amount += parseFloat(taxAmount);
                        }
                    });
                });
            } 

            // Order-level taxes (if order-level)
            if (snapshotsProducts.taxScope === "order") {
                let orderTaxable = Math.max(0, order_subtotal - total_discount);
                (snapshotsProducts.taxSetting || []).forEach(tax => {
                    if (tax.enable) {
                        let taxAmount = 0;
                        if (tax.type === "percentage") {
                            taxAmount = (tax.tax / 100) * orderTaxable;
                        } else {
                            taxAmount = tax.tax;
                        }
                        total_tax_amount += parseFloat(taxAmount);
                    }
                });
            }

            // Delivery, packaging, platform taxes
            let extraCharges = [
                {key: 'packaging', amount: packagingCharge, taxes: snapshotsProducts.packagingTax || []},
            ];

            extraCharges.forEach(scope => {
                if (scope.key === "packaging" && !packagingChargeEnable) {
                    return;
                }
                scope.taxes?.forEach(tax => {
                    if (tax.enable) {
                        let taxAmount = 0;
                        if (tax.type === "percentage") {
                            taxAmount = (tax.tax / 100) * scope.amount;
                        } else {
                            taxAmount = tax.tax;
                        }
                        total_tax_amount += parseFloat(taxAmount);
                    }
                });
            });

            //Final subtotal after discounts
            order_subtotal = order_subtotal - total_discount;

            // Final total
            let order_total = order_subtotal + (packagingChargeEnable ? packagingCharge : 0) + total_tax_amount;

            if (currencyAtRight) {
                order_total_val = parseFloat(order_total).toFixed(decimal_degits) + '' + currentCurrency;
            } else {
                order_total_val = currentCurrency + '' + parseFloat(order_total).toFixed(decimal_degits);
            }

            return order_total_val;
        }
        // ── Orders by Status doughnut (reads the same spans the status queries write to) ──
        var EC_STATUS_ROWS = [
            { id: 'placed_count',    color: '#6366f1', label: "{{ trans('lang.dashboard_order_placed') }}" },
            { id: 'confirmed_count', color: '#22c55e', label: "{{ trans('lang.dashboard_order_confirmed') }}" },
            { id: 'shipped_count',   color: '#0ea5e9', label: "{{ trans('lang.dashboard_order_shipped') }}" },
            { id: 'completed_count', color: '#16a34a', label: "{{ trans('lang.dashboard_order_completed') }}" },
            { id: 'canceled_count',  color: '#ef4444', label: "{{ trans('lang.dashboard_order_rejected') }}" },
            { id: 'failed_count',    color: '#f97316', label: "{{ trans('lang.dashboard_order_failed') }}" },
            { id: 'pending_count',   color: '#f59e0b', label: "{{ trans('lang.dashboard_order_pending') }}" },
        ];
        // Called after each status query resolves; debounced so the chart draws once the counts settle.
        var _ecStatusTimer = null;
        function scheduleStatusChart() {
            clearTimeout(_ecStatusTimer);
            _ecStatusTimer = setTimeout(setStatusChart, 120);
        }
        function setStatusChart() {
            var el = ecResetCanvas(document.getElementById('status-chart'));
            if (!el) return null;
            var values = EC_STATUS_ROWS.map(function (r) { return parseFloat(jQuery('#' + r.id).text()) || 0; });
            var labels = EC_STATUS_ROWS.map(function (r) { return r.label; });
            var colors = EC_STATUS_ROWS.map(function (r) { return r.color; });
            var total  = values.reduce(function (a, b) { return a + b; }, 0);
            EC_STATUS_ROWS.forEach(function (r, i) {
                var pct = total > 0 ? Math.round((values[i] / total) * 100) : 0;
                jQuery('[data-pct-for="' + r.id + '"]').text(pct + '%');
            });
            return new Chart(el, {
                type: 'doughnut',
                data: { labels: labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 0, borderRadius: 6, spacing: 2, hoverOffset: 8 }] },
                options: ecDoughnutOptions(total.toLocaleString(), "{{ trans('lang.dashboard_total_orders') }}", false),
            });
        }

        // ── Service overview: orders vs foods ──
        function setVisitors() {
            var el = ecResetCanvas(document.getElementById('visitors'));
            if (!el) return null;
            var orders = parseFloat(jQuery("#order_count").text()) || 0;
            var foods  = parseFloat(jQuery("#product_count").text()) || 0;
            var labels = ["{{trans('lang.dashboard_total_orders')}}", "{{trans('lang.dashboard_total_products')}}"];
            var values = [orders, foods];
            var colors = [ecBrand(), '#8b5cf6'];
            ecRenderLegend('service_legend', labels, values, colors, false);
            return new Chart(el, {
                type: 'doughnut',
                data: { labels: labels, datasets: [{ data: values, backgroundColor: colors, borderWidth: 0, borderRadius: 6, spacing: 2, hoverOffset: 8 }] },
                options: ecDoughnutOptions((orders + foods).toLocaleString(), "{{ trans('lang.total') }}", false),
            });
        }

        // ── Sales overview: total earnings ──
        function setCommision() {
            var el = ecResetCanvas(document.getElementById('commissions'));
            if (!el) return null;
            // The KPI tile holds formatted currency — strip the symbol and separators first.
            var raw = String(jQuery("#earnings_count").text()).replace(currentCurrency, '');
            var earnings = parseFloat(raw.replace(/[^0-9.\-]/g, '')) || 0;
            var labels = ["{{trans('lang.dashboard_total_earnings')}}"];
            var values = [earnings];
            var colors = [ecBrand()];
            ecRenderLegend('sales_legend', labels, values, colors, true);
            return new Chart(el, {
                type: 'doughnut',
                data: { labels: labels, datasets: [{ data: [earnings || 1], backgroundColor: earnings ? colors : ['#e5e7eb'], borderWidth: 0, borderRadius: 6, spacing: 2, hoverOffset: 8 }] },
                options: ecDoughnutOptions(ecMoneyShort(earnings), "{{ trans('lang.dashboard_total_earnings') }}", true),
            });
        }

        // ── Vendor stores map (Leaflet + OpenStreetMap) ──
        function ecMapEscape(str) {
            var div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        }

        var storeMap = null;
        var storeMapMarkers = [];
        var storeMapBounds = null;       // remembered for the size-correct fit
        var storeMapSingleLatLng = null;
        function ecInitStoreMap() {
            $('#storeMapSection').show();
            $('#storeMapError').hide();
            $('#storeMapNoCoords').hide();
            $('#storeMapEmpty').hide();
            $('#storeMapLoading').show();
            $('#storeMap').hide();

            var storeQuery;
            if (authRole === 'vendor') {
                storeQuery = database.collection('vendors').where('author', '==', vendorUserId).get();
            } else if (empVendorId) {
                storeQuery = database.collection('vendors').where('id', '==', empVendorId).get();
            } else {
                $('#storeMapLoading').hide();
                $('#storeMapEmpty').show();
                return;
            }

            storeQuery.then(function(snapshots) {
                $('#storeMapLoading').hide();

                var stores = [];
                snapshots.docs.forEach(function(doc) {
                    var d = doc.data();
                    if (!d) return;
                    var lat = parseFloat(d.latitude);
                    var lng = parseFloat(d.longitude);
                    var valid = !isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180;
                    stores.push({
                        id: d.id || doc.id,
                        title: d.title || '',
                        location: d.location || '',
                        reststatus: d.reststatus === true,
                        lat: valid ? lat : null,
                        lng: valid ? lng : null
                    });
                });

                if (!stores.length) {
                    $('#storeMapEmpty').show();
                    return;
                }

                if (!storeMap) {
                    L.Icon.Default.imagePath = 'https://unpkg.com/leaflet@1.9.4/dist/images/';
                    storeMap = L.map('storeMap').setView([20, 0], 2);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                    }).addTo(storeMap);
                } else if (storeMapMarkers.length) {
                    // Re-init: drop the previous run's markers so bounds stay truthful.
                    storeMapMarkers.forEach(function(m) { storeMap.removeLayer(m); });
                    storeMapMarkers = [];
                }
                storeMapBounds = null;
                storeMapSingleLatLng = null;

                $('#storeMap').show();
                setTimeout(function() { if (storeMap) storeMap.invalidateSize(); }, 60);

                var editBase = "{{ route('stores.edit') }}";
                var hasCoords = false;
                var latLngs = [];
                var onlineLabel = "{{ trans('lang.store_online') }}";
                var offlineLabel = "{{ trans('lang.store_offline') }}";
                var manageLabel = "{{ trans('lang.manage_store') }}";

                stores.forEach(function(store) {
                    if (store.lat == null) return;
                    hasCoords = true;
                    var ll = L.latLng(store.lat, store.lng);
                    latLngs.push(ll);
                    var statusText = store.reststatus ? onlineLabel : offlineLabel;
                    var statusClass = store.reststatus ? 'text-success' : 'text-secondary';
                    var popup = '<div class="store-map-popup" style="min-width:180px;">' +
                        '<b>' + ecMapEscape(store.title) + '</b><br>' +
                        '<span style="font-size:13px;">' + ecMapEscape(store.location) + '</span><br>' +
                        '<span class="' + statusClass + '" style="font-size:13px;">' + ecMapEscape(statusText) + '</span><br>' +
                        '<a href="' + editBase + '?store=' + encodeURIComponent(store.id) + '" class="btn btn-sm ec-btn-brand mt-1">' + ecMapEscape(manageLabel) + '</a>' +
                        '</div>';
                    var marker = L.marker(ll).addTo(storeMap);
                    marker.bindPopup(popup);
                    storeMapMarkers.push(marker);
                });

                if (hasCoords) {
                    if (latLngs.length === 1) {
                        storeMapSingleLatLng = latLngs[0];
                    } else {
                        storeMapBounds = L.latLngBounds(latLngs);
                    }
                    // Leaflet caches the container size from map creation — which
                    // happened while #storeMap was display:none (0×0). Fitting the
                    // bounds before invalidateSize() computed the zoom against that
                    // cached size and left the map in the wrong place. The view is
                    // applied only once the container has a real size.
                    ecApplyStoreMapView(0);
                } else {
                    $('#storeMapNoCoords').show();
                    $('#storeMap').hide();
                }
            }).catch(function(err) {
                console.error('ERR store map', err);
                $('#storeMapLoading').hide();
                $('#storeMapError').show();
            });
        }

        /**
         * Apply the remembered store view (single point or all-marker bounds)
         * once the container measures a real size. invalidateSize() clears
         * Leaflet's cached 0×0 size; if layout still hasn't settled, retry a
         * few times instead of fitting against a collapsed container.
         */
        function ecApplyStoreMapView(attempt) {
            if (!storeMap) { return; }
            storeMap.invalidateSize();
            var size = storeMap.getSize();
            if ((!size.x || !size.y) && attempt < 5) {
                setTimeout(function() { ecApplyStoreMapView(attempt + 1); }, 100);
                return;
            }
            if (storeMapSingleLatLng) {
                storeMap.setView(storeMapSingleLatLng, 15);
            } else if (storeMapBounds && storeMapBounds.isValid()) {
                // Slightly generous padding so edge markers aren't clipped.
                storeMap.fitBounds(storeMapBounds.pad(0.2), { maxZoom: 15 });
            }
        }

        if (authRole === 'vendor' || empVendorId) {
            ecInitStoreMap();
        }

        window.addEventListener('resize', function() {
            if (storeMap) storeMap.invalidateSize();
        });

    </script>
@endsection
