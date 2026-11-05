@extends('layouts.app')
@section('content')
    <div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.subscription_list') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.subscription_history_table_text') }}</p>
                </div>
            </div>

            <div class="card ec-card ec-filter-card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
                    <div class="d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-filter-variant"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.filters_search') }}</h5>
                    </div>
                    <div class="ec-filter-actions">
                        <button type="button" class="btn ec-btn-ghost" id="f_reset">
                            <i class="mdi mdi-refresh"></i> {{ trans('lang.reset') }}
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row ec-filter-row">
                        <div class="col-lg-4 col-md-6 mb-2">
                            <label class="ec-filter-label" for="f_search">{{ trans('lang.search') }}...</label>
                            {{-- readonly until focus: stops Chrome's password manager autofilling a saved login into the list search box. --}}
                            <input type="search" id="f_search" name="ec_list_search" class="form-control" readonly
                                   onfocus="this.removeAttribute('readonly')" autocomplete="off" autocorrect="off"
                                   autocapitalize="off" spellcheck="false" data-form-type="other" data-lpignore="true"
                                   placeholder="{{ trans('lang.search_here') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card ec-card ec-list-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">{{ trans('lang.subscription_list') }} {{ trans('lang.list') }}</h5>
                    <span id="ec-export-mount"></span>
                </div>
                <div class="card-body">

                    <div class="table-responsive">
                        <table id="example24"
                        class="display nowrap table table-hover ec-list-table"
                        cellspacing="0" width="100%">
                        <thead>
                        <tr>
                        <th>{{ trans('lang.image') }}</th>
                        <th>{{ trans('lang.plan_name') }}</th>
                        <th>{{ trans('lang.price') }}</th>
                        <th>{{ trans('lang.payment_method') }}</th>
                        <th>{{ trans('lang.active_at') }}</th>
                        <th>{{ trans('lang.expire_at') }}</th>
                        <th>{{ trans('lang.actions') }}</th>
                        </tr>
                        </thead>
                        <tbody id="append_list1">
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
    <script type="text/javascript">
        var database = firebase.firestore();
        var vendorUserId = "{{ $vendorUserId }}";
        var count=0;
        var placeholderImage = '';
        var currentCurrency = '';
        var currencyAtRight = false;
        var decimal_degits = 0;
        var refCurrency = database.collection('currencies').where('isActive', '==', true);
        refCurrency.get().then(async function(snapshots) {
            var currencyData = snapshots.docs[0].data();
            currentCurrency = currencyData.symbol;
            currencyAtRight = currencyData.symbolAtRight;
            if (currencyData.decimal_degits) {
                decimal_degits = currencyData.decimal_degits;
            }
        });
        var placeholder = database.collection('settings').doc('placeHolderImage');
        placeholder.get().then(async function(snapshotsimage) {
            var placeholderImageData = snapshotsimage.data();
            placeholderImage = placeholderImageData.image;
        })
      
        ref = database.collection('subscription_history');
        $(document).ready(function() {
            $(document.body).on('click', '.redirecttopage', function() {
                var url = $(this).attr('data-url');
                window.location.href = url;
            });
            jQuery("#data-table_processing").show();
            const table = $('#example24').DataTable({
                initComplete: function () { $('#ec-export-mount').append($('.dt-buttons').detach()); },
                dom: "<'row align-items-center ec-dt-top'<'col-sm-6'l><'col-sm-6 ec-dt-info'i>>rtp",   // search lives in the filter card
                pageLength: 10, // Number of rows per page
                processing: false, // Show processing indicator
                serverSide: true, // Enable server-side processing
                responsive: true,
                ajax: async function(data, callback, settings) {
                    const start = data.start;
                    const length = data.length;
                    const searchValue = data.search.value.toLowerCase();
                    const orderColumnIndex = data.order[0].column;
                    const orderDirection = data.order[0].dir;
                    const orderableColumns = ['', 'name', 'price', 'payment_type', 'createdAt',
                        'expiry_date', ''
                    ]; // Ensure this matches the actual column names
                    const orderByField = orderableColumns[orderColumnIndex];
                    if (searchValue.length >= 3 || searchValue.length === 0) {
                        $('#data-table_processing').show();
                    }
                    try {
                        const querySnapshot = await ref.where('user_id', '==', vendorUserId).orderBy('createdAt','desc').get();
                        if (!querySnapshot || querySnapshot.empty) {
                            console.error("No data found in Firestore.");
                            $('#data-table_processing').hide(); // Hide loader
                            callback({
                                draw: data.draw,
                                recordsTotal: 0,
                                recordsFiltered: 0,
                                data: [] // No data
                            });
                            return;
                        }
                        let records = [];
                        let filteredRecords = [];
                        
                        await Promise.all(querySnapshot.docs.map(async (doc) => {
                            let childData = doc.data();
                            childData.id = doc
                                .id; // Ensure the document ID is included in the data
                            if (currencyAtRight) {
                                price = parseFloat(childData.subscription_plan.price)
                                    .toFixed(decimal_degits) + "" + currentCurrency;
                            } else {
                                price = currentCurrency + "" + parseFloat(childData
                                    .subscription_plan.price).toFixed(
                                    decimal_degits);
                            }
                            childData.price = price ? price : 0.00;
                            var date = '';
                            var time = '';
                            if (childData.hasOwnProperty("expiry_date") && childData
                                .expiry_date != '' && childData.expiry_date != null) {
                                try {
                                    date = childData.expiry_date.toDate()
                                        .toDateString();
                                    time = childData.expiry_date.toDate()
                                        .toLocaleTimeString('en-US');
                                } catch (err) {
                                }
                            }
                            var expiresAt = date + ' ' + time;
                            childData.expiresAt = expiresAt;
                            if (childData.hasOwnProperty("createdAt") && childData
                                .createdAt != '' && childData.createdAt != null) {
                                try {
                                    date = childData.createdAt.toDate().toDateString();
                                    time = childData.createdAt.toDate()
                                        .toLocaleTimeString('en-US');
                                } catch (err) {
                                }
                            }
                            var createdAt = date + ' ' + time;
                            childData.buyOn = createdAt;
                            if (searchValue) {
                                if (
                                    (childData.subscription_plan.name && childData
                                        .subscription_plan.name.toString().toLowerCase()
                                        .includes(searchValue)) ||
                                    (childData.subscription_plan.price && childData
                                        .subscription_plan.price.toString()
                                        .toLowerCase().includes(searchValue)) ||
                                    (childData.payment_type && childData.payment_type
                                        .toString().toLowerCase().includes(searchValue)
                                    ) ||
                                    (expiresAt && expiresAt.toString().toLowerCase()
                                        .indexOf(searchValue) > -1) ||
                                    (createdAt && createdAt.toString().toLowerCase()
                                        .indexOf(searchValue) > -1)) {
                                    filteredRecords.push(childData);
                                }
                            } else {
                                filteredRecords.push(childData);
                            }
                        }));
                        filteredRecords.sort((a, b) => {
                            let aValue = a[orderByField] ? a[orderByField].toString()
                                .toLowerCase()
                                .trim() : '';
                            let bValue = b[orderByField] ? b[orderByField].toString()
                                .toLowerCase()
                                .trim() : '';
                            if (orderByField === 'expiresAt' && a[orderByField] != '' && b[
                                    orderByField] != '') {
                                try {
                                    aValue = a[orderByField] ? new Date(a[orderByField]
                                        .toDate())
                                        .getTime() : 0;
                                    bValue = b[orderByField] ? new Date(b[orderByField]
                                        .toDate())
                                        .getTime() : 0;
                                } catch (err) {}
                            }
                            aValue = a[orderByField] ? a[orderByField].toString().toLowerCase()
                                .trim() : '';
                            bValue = b[orderByField] ? b[orderByField].toString().toLowerCase()
                                .trim() : '';
                            if (orderByField === 'price') {
                                aValue = a[orderByField] ? parseFloat(a[orderByField].replace(
                                    /[^0-9.]/g, '')) || 0 : 0;
                                bValue = b[orderByField] ? parseFloat(b[orderByField].replace(
                                    /[^0-9.]/g, '')) || 0 : 0;
                            }
                            if (orderDirection === 'asc') {
                                return (aValue > bValue) ? 1 : -1;
                            } else {
                                return (aValue < bValue) ? 1 : -1;
                            }
                        });
                        const totalRecords = filteredRecords.length;
                        const paginatedRecords = filteredRecords.slice(start, start + length);
                        const formattedRecords = await Promise.all(paginatedRecords.map(async (
                            childData) => {
                            return await buildHTML(childData);
                        }));
                        $('#data-table_processing').hide(); // Hide loader
                        callback({
                            draw: data.draw,
                            recordsTotal: totalRecords,
                            recordsFiltered: totalRecords,
                            data: formattedRecords
                        });
                    } catch (error) {
                        console.error("Error fetching data from Firestore:", error);
                        jQuery('#overlay').hide();
                        callback({
                            draw: data.draw,
                            recordsTotal: 0,
                            recordsFiltered: 0,
                            data: []
                        });
                    }
                },
                order: [
                    ['4', 'desc']
                ],
                columnDefs: [{
                        targets: 4,
                        type: 'date',
                        render: function(data) {
                            return data;
                        }
                    },
                    {
                        orderable: false,
                        targets: [0, 6]
                    },
                ],
                "language": datatableLang,
            });
            function debounce(func, wait) {
                let timeout;
                const context = this;
                return function(...args) {
                    clearTimeout(timeout);
                    timeout = setTimeout(() => func.apply(context, args), wait);
                };
            }
        });
        async function buildHTML(val) {
            var html = [];
            var id = val.id;
            var activeClass= (count==0) ? '<span class="badge badge-success">{{trans("lang.active")}}</span>' : '';
            var route1 = "{{ route('my-subscription.show', ['id' => ':id']) }}".replace(':id', id);
            html.push('<td><img  onerror="this.onerror=null;this.src=\'' + placeholderImage +
                '\'" class="rounded" style="width:50px" src="' + val.subscription_plan.image + '" alt="image"></td>'
                );
            html.push('<td>' + val.subscription_plan.name +' '+ activeClass+'</td>');
            html.push('<td>' + val.price + '</td>');
            // Gateway logos ship at inconsistent sizes and render blurred in a table
            // row — show the method NAME in a badge instead (same treatment as Free).
            var pmName = String(val.payment_type || '').trim();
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
            html.push('<td>' + payment_method + '</td>');
            html.push('<td>' + val.buyOn + '</td>');
            (val.expiry_date!=null) ? html.push('<td>' + val.expiresAt + '</td>') : html.push('<td>{{trans("lang.unlimited")}}</td>')            
            html.push('<span class="action-btn ec-actions"><a href="' + route1 + '" class="ec-act"><i class="mdi mdi-eye-outline"></i></a></span>');
            count++;
            return html;
        }
    </script>

<script>
    // ── ec listing wiring (design-system port) ────────────────────────────────
    // #f_search drives the table (DataTables' own box is off in the dom string);
    // the bulk bar shows once a row is ticked, and #deleteAll keeps its old id.
    $(function () {
        var $t = $('#example24');
        var _ecSearchTimer = null;
        $('#f_search').on('keyup search input', function () {
            var term = this.value;
            clearTimeout(_ecSearchTimer);
            _ecSearchTimer = setTimeout(function () {
                if (!$.fn.DataTable.isDataTable($t)) return;
                var dt = $t.DataTable();
                if (dt.search() !== term) dt.search(term).draw();
            }, 300);
        });
        $('#f_reset').on('click', function () {
            $('#f_search').val('');
            if ($.fn.DataTable.isDataTable($t)) $t.DataTable().search('').draw();
        });
        function ecRefreshBulkBar() {
            var n = $t.find('.is_open:checked').length;
            $('#ec-sel-count').text(n);
            $('#ec-bulk-bar').toggle(n > 0);
            var total = $t.find('.is_open').length;
            $('#is_active').prop('checked', total > 0 && n === total);
        }
        $t.on('change', '.is_open', ecRefreshBulkBar);
        $t.on('draw.dt', ecRefreshBulkBar);
        $('#is_active').on('change', ecRefreshBulkBar);
        $('#ec-bulk-clear').on('click', function () {
            $t.find('.is_open').prop('checked', false);
            $('#is_active').prop('checked', false);
            ecRefreshBulkBar();
        });
    });
</script>
@endsection
