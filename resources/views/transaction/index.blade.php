@extends('layouts.app')
@section('content')
<div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{trans('lang.wallet_transaction_plural')}} <span class="userTitle"></span></h3>
                    <p class="mb-0 text-muted">{{ trans('lang.wallet_transactions_table_text') }}</p>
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
                        <div class="col-lg-4 col-md-6 mb-2">
                            <label class="ec-filter-label">{{ trans('lang.date') }}</label>
                            <div id="daterange" class="form-control"><i class="mdi mdi-calendar-month-outline"></i>&nbsp;
                                <span></span>&nbsp; <i class="mdi mdi-chevron-down"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card ec-card ec-list-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">{{trans('lang.wallet_transaction_plural')}} <span class="userTitle"></span> {{ trans('lang.list') }}</h5>
                    <span id="ec-export-mount"></span>
                </div>
                <div class="card-body">

                    <div class="table-responsive">
                        <table id="example24"
                        class="display nowrap table table-hover ec-list-table"
                        cellspacing="0" width="100%">
                        <thead>
                        <tr>
                        <th>{{trans('lang.order_id')}}</th>
                        <th>{{trans('lang.amount')}}</th>
                        <th>{{trans('lang.date')}}</th>
                        <th>{{trans('lang.payment_methods')}}</th>
                        <th>{{trans('lang.vendors_payout_note')}}</th>
                        <th>{{trans('lang.payment_status')}}</th>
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
<script>
    var database = firebase.firestore();
    var offest = 1;
    var pagesize = 10;
    var end = null;
    var endarray = [];
    var start = null;
    var user_number = [];
    var vendorUserId = "{{ $vendorUserId }}";
    var refData = database.collection('wallet').where('user_id','==',vendorUserId).orderBy('date','desc');
    var search = jQuery("#search").val();
    $(document.body).on('keyup', '#search', function () {
        search = jQuery(this).val();
    });
    var append_list = '';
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
    function setDate() {
        $('#daterange span').html('{{trans("lang.select_date_range")}}');
        $('#daterange').daterangepicker({
            autoUpdateInput: false, 
        }, function (start, end) {
            $('#daterange span').html(start.format('MMMM D, YYYY') + ' - ' + end.format('MMMM D, YYYY'));
            $('.filteredRecords').trigger('change'); 
        });
    }
    var inialRef = refData;
    async function filteredRecords() {
        var daterangepicker = $('#daterange').data('daterangepicker');
        refData = inialRef;
        if ($('#daterange span').html() != '{{trans("lang.select_date_range")}}' && daterangepicker) {
            var from = moment(daterangepicker.startDate).toDate();
            var to = moment(daterangepicker.endDate).toDate();
            if (from && to) { 
                var fromDate = firebase.firestore.Timestamp.fromDate(new Date(from));
                refData = refData.where('date', '>=', fromDate);
                var toDate = firebase.firestore.Timestamp.fromDate(new Date(to));
                refData = refData.where('date', '<=', toDate);
            }
        }
        $('#example24').DataTable().ajax.reload();
    };
    $(document).ready(function () {
        setDate();
        $('#daterange').on('apply.daterangepicker', function (ev, picker) {
            $('#daterange span').html(picker.startDate.format('MMMM D, YYYY') + ' - ' + picker.endDate.format('MMMM D, YYYY'));
            filteredRecords();
        });
        $('#daterange').on('cancel.daterangepicker', function (ev, picker) {
            $('#daterange span').html('{{trans("lang.select_date_range")}}');
            filteredRecords();
        }); 
        $(document.body).on('click', '.redirecttopage', function () {
            var url = $(this).attr('data-url');
            window.location.href = url;
        });
        jQuery("#data-table_processing").show();
        $(document).on('click', '.dt-button-collection .dt-button', function () {
            $('.dt-button-collection').hide();
            $('.dt-button-background').hide();
        });
        $(document).on('click', function (event) {
            if (!$(event.target).closest('.dt-button-collection, .dt-buttons').length) {
                $('.dt-button-collection').hide();
                $('.dt-button-background').hide();
            }
        });
        var fieldConfig = {
            columns: [
                { key: 'transactionamount', header: '{{trans("lang.amount")}}' },
                { key: 'payment_method', header: '{{trans("lang.payment_methods")}}' },
                { key: 'payment_status', header: '{{trans("lang.payment_status")}}' },
                { key: 'note', header: '{{trans("lang.vendors_payout_note")}}' },
                { key: 'date', header: '{{trans("lang.date")}}' },
            ],
            fileName: '{{trans("lang.wallet_transaction_table")}}',
        };
        const table = $('#example24').DataTable({
            pageLength: 10, // Number of rows per page
            processing: false, // Show processing indicator
            serverSide: true, // Enable server-side processing
            responsive: true,
            ajax: async function (data, callback, settings) {
                const start = data.start;
                const length = data.length;
                const searchValue = data.search.value.toLowerCase();
                const orderColumnIndex = data.order[0].column;
                const orderDirection = data.order[0].dir;
                const orderableColumns =  ['amount', 'date','payment_method', 'note','payment_status']; // Ensure this matches the actual column names
                const orderByField = orderableColumns[orderColumnIndex];
                if (searchValue.length >= 3 || searchValue.length === 0) {
                    $('#data-table_processing').show();
                }
                try{
                    const querySnapshot = await refData.get();
                    if (!querySnapshot || querySnapshot.empty) {
                        console.error("No data found in Firestore.");
                            $('#data-table_processing').hide(); // Hide loader
                            callback({
                                draw: data.draw,
                                recordsTotal: 0,
                                recordsFiltered: 0,
                                filteredData: [],
                                data: [] // No data
                            });
                            return;
                    }
                    let records = [];
                    let filteredRecords = [];
                    await Promise.all(querySnapshot.docs.map(async (doc) => {
                        let childData = doc.data();
                        childData.id = doc.id; // Ensure the document ID is included in the data
                        var date = '';
                        var time = '';
                        if (childData.hasOwnProperty("date") && childData.date != '') {
                            try {
                                date = childData.date.toDate().toDateString();
                                time = childData.date.toDate().toLocaleTimeString('en-US');
                            } catch (err) {
                            }
                        }
                        var Date = date + ' ' + time ;
                        childData.transactionamount = childData.amount;
                        if (!isNaN(childData.transactionamount)) {
                            childData.transactionamount = parseFloat(childData.transactionamount).toFixed(decimal_degits);
                        }
                        if ((childData.hasOwnProperty('isTopUp') && childData.isTopUp) || (childData.payment_method == "Cancelled Order Payment")) {
                            if (currencyAtRight) {
                                childData.transactionamount =  parseFloat(childData.transactionamount).toFixed(decimal_degits) + '' + currentCurrency;
                            } else {
                                childData.transactionamount =  currentCurrency + '' + parseFloat(childData.transactionamount).toFixed(decimal_degits);
                            }
                        } else if (childData.hasOwnProperty('isTopUp') && !childData.isTopUp) {
                            if (currencyAtRight) {
                                childData.transactionamount = '-' + parseFloat(childData.transactionamount).toFixed(decimal_degits) + '' + currentCurrency;
                            } else {
                                childData.transactionamount = '-' + currentCurrency + '' + parseFloat(childData.transactionamount).toFixed(decimal_degits);
                            }
                        } else {
                            if (currencyAtRight) {
                                childData.transactionamount =  parseFloat(childData.transactionamount).toFixed(decimal_degits) + '' + currentCurrency;
                            } else {
                                childData.transactionamount =  currentCurrency + '' + parseFloat(childData.transactionamount).toFixed(decimal_degits);
                            }
                        }
                        if (searchValue) {
                            if (
                                (childData.amount && childData.amount.toString().toLowerCase().includes(searchValue)) ||
                                (Date && Date.toString().toLowerCase().indexOf(searchValue) > -1) ||
                                (childData.payment_method && childData.payment_method.toString().toLowerCase().includes(searchValue)) ||
                                (childData.note && childData.note.toString().toLowerCase().includes(searchValue)) ||
                                (childData.payment_status && childData.payment_status.toString().toLowerCase().includes(searchValue)) 
                            ) {
                                filteredRecords.push(childData);
                            }
                            } else {
                                filteredRecords.push(childData);
                        }
                    }));
                    filteredRecords.sort((a, b) => {
                        let aValue = a[orderByField] ? a[orderByField].toString().toLowerCase().trim() : '';
                        let bValue = b[orderByField] ? b[orderByField].toString().toLowerCase().trim() : '';
                            if (orderByField === 'date' && a[orderByField] != '' && b[orderByField] != '') {
                                try {
                                    aValue = a[orderByField] ? new Date(a[orderByField].toDate()).getTime() : 0;
                                    bValue = b[orderByField] ? new Date(b[orderByField].toDate()).getTime() : 0;
                                } catch (err) {
                                }
                            }
                        if (orderByField === 'amount') {
                                aValue = a[orderByField] ? parseInt(a[orderByField]) : 0;
                                bValue = b[orderByField] ? parseInt(b[orderByField]) : 0;
                        }
                        if (orderDirection === 'asc') {
                            return (aValue > bValue) ? 1 : -1;
                        } else {
                            return (aValue < bValue) ? 1 : -1;
                        }
                    });
                    const totalRecords = filteredRecords.length;
                    const paginatedRecords = filteredRecords.slice(start, start + length);
                    const formattedRecords = await Promise.all(paginatedRecords.map(async (childData) => {
                        return await buildHTML(childData);
                    }));
                    console.log("Records fetched:", records.length);
                    $('#data-table_processing').hide(); // Hide loader
                    callback({
                        draw: data.draw,
                        recordsTotal: totalRecords,
                        recordsFiltered: totalRecords,
                        filteredData: filteredRecords,
                        data: formattedRecords
                    });
                } 
                catch (error) {
                    console.error("Error fetching data from Firestore:", error);
                    jQuery('#overlay').hide();
                    callback({
                        draw: data.draw,
                        recordsTotal: 0,
                        recordsFiltered: 0,
                        filteredData: [],
                        data: []
                    });
                }
            },
            columnDefs: [
                {
                    targets: 1,
                    type: 'date',
                    render: function (data) {
                        return data;
                    }
                },
                {orderable: false, targets: [3, 5]},
            ],
            order: [['1', 'desc']],
            "language": datatableLang,
            dom: "<'row align-items-center ec-dt-top'<'col-sm-6'l><'col-sm-6 ec-dt-info'i>>rtpB",
            buttons: [
                {
                    extend: 'collection',
                    text: '<i class="mdi mdi-cloud-download"></i>  {{trans("lang.export_as")}}',
                    className: 'btn btn-info',
                    buttons: [
                        {
                            extend: 'excelHtml5',
                            text: '{{trans("lang.export_excel")}}',
                            action: function (e, dt, button, config) {
                                exportData(dt, 'excel',fieldConfig);
                            }
                        },
                        {
                            extend: 'pdfHtml5',
                            text: '{{trans("lang.export_pdf")}}',
                            action: function (e, dt, button, config) {
                                exportData(dt, 'pdf',fieldConfig);
                            }
                        },   
                        {
                            extend: 'csvHtml5',
                            text: '{{trans("lang.export_csv")}}',
                            action: function (e, dt, button, config) {
                                exportData(dt, 'csv',fieldConfig);
                            }
                        }
                    ]
                }
            ],
            initComplete: function() {
                // export collection moves into the list-card header; search lives in the filter card
                $('#ec-export-mount').append($('.dt-buttons').detach());
            }

        });
            
    });
    function debounce(func, wait) {
        let timeout;
        const context = this;
        return function(...args) {
            clearTimeout(timeout);
            timeout = setTimeout(() => func.apply(context, args), wait);
        };
    }
    async function buildHTML(val) {
        var html = [];
        var amount = '';
            amount = val.amount;
            if (!isNaN(amount)) {
                amount = parseFloat(amount).toFixed(decimal_degits);
            }
            if(val.order_id){
                var route1 = '{{route("orders.edit",":id")}}';
                route1 = route1.replace(':id', val.order_id);
                html.push('<td><a href="'+route1+'">' + val.order_id + '</a></td>');
            }else{
                html.push('<td></td>');
            }
            if (val.hasOwnProperty('isTopUp') && val.isTopUp) {
                 note="{{trans('lang.order_amount_credited')}}";
                if (currencyAtRight) {
                    html.push('<td><span class="text-green">' + parseFloat(amount).toFixed(decimal_degits) + '' + currentCurrency + '</span></td>');
                } else {
                    html.push('<td><span class="text-green">' + currentCurrency + '' + parseFloat(amount).toFixed(decimal_degits) + '</span></td>');
                }
            } else if (val.hasOwnProperty('isTopUp') && !val.isTopUp) {
                    note="{{trans('lang.admin_commision_debited')}}"
                if (currencyAtRight) {
                    html.push('<td><span class="text-red">(' + parseFloat(amount).toFixed(decimal_degits) + '' + currentCurrency + ')</span></td>');
                } else {
                    html.push('<td><span class="text-red">(' + currentCurrency + '' + parseFloat(amount).toFixed(decimal_degits) + ')</span></td>');
                }
            } else {
                if (currencyAtRight) {
                    html.push('<td class="">' + parseFloat(amount).toFixed(decimal_degits) + '' + currentCurrency + '</td>');
                } else {
                    html.push('<td class="">' + currentCurrency + '' + parseFloat(amount).toFixed(decimal_degits) + '</td>');
                }
            }
            var date = "";
            var time = "";
            var dt= "";
            try {
                if (val.hasOwnProperty("date")) {
                    date = val.date.toDate().toDateString();
                    time = val.date.toDate().toLocaleTimeString('en-US');
                    dt = date + ' ' + time;
                }
            } catch (err) {
            }
            if(dt){
                html.push('<td>' + dt + '</td>');
            }
            else{
                html.push('<td></td>');
            }
            var payment_method = '';
            if (val.payment_method) {
                 if (val.payment_method == "Wallet" || val.payment_method=="wallet" || val.payment_method=="Token" || val.payment_method=="token") {
                    image = '{{asset("images/foodie_wallet.png")}}';
                    payment_method = '<img style="width:100px" alt="image" src="' + image + '" >';
                 }else {
                    payment_method = val.payment_method == 'tax' ? '' : val.payment_method;
                }
            }
            html.push('<td class="payment_images">' + payment_method + '</td>');
            if(val.note){
                html.push('<td>' + val.note + '</td>');
            }
            else
            {
                html.push('<td></td>');
            }
            if (val.payment_status == 'success') {
                html.push('<td><span class="order_completed"><span>' + val.payment_status + '</span></span></td>');
            } else if (val.payment_status == 'undefined') {
                html.push('<td><span class="order_rejected"><span>' + val.payment_status + '</span></span></td>');
            } else if (val.payment_status == 'Refund success') {
                html.push('<td><span class="order_completed"><span>' + val.payment_status + '</span></span></td>');
            } else {
            }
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