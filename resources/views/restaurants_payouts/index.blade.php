@extends('layouts.app')
@section('content')
        <div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{trans('lang.restaurants_payout_plural')}}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.restaurant_payouts_table_text') }}</p>
                </div>
                <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{!! route('payments.create') !!}" class="btn ec-head-btn"><i class="mdi mdi-plus"></i> {{trans('lang.vendors_payout_create')}}</a>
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
                    <h5 class="mb-0">{{trans('lang.restaurants_payout_plural')}} {{ trans('lang.list') }}</h5>
                    <span id="ec-export-mount"></span>
                </div>
                <div class="card-body">

                    <div class="table-responsive">
                        <table id="example24" class="display nowrap table table-hover ec-list-table" cellspacing="0" width="100%">
                        <thead>
                        <tr>
                        <th>{{trans('lang.paid_amount')}}</th>
                        <th>{{trans('lang.date')}}</th>
                        <th>{{trans('lang.restaurants_payout_note')}}</th>
                        <th>{{trans('lang.status')}}</th>
                        <th>{{trans('lang.withdraw_method')}}</th>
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
    var offest=1;
    var pagesize=10; 
    var end = null;
    var endarray=[];
    var start = null;
    var user_number = [];
    var vendorUserId = "{{ $vendorUserId }}";
    var currentCurrency ='';
    var currencyAtRight = false;
    var decimal_degits = 0;
    var refCurrency = database.collection('currencies').where('isActive', '==' , true);
    refCurrency.get().then( async function(snapshots){
        var currencyData = snapshots.docs[0].data();
        currentCurrency = currencyData.symbol;
        currencyAtRight = currencyData.symbolAtRight;
        if (currencyData.decimal_degits) {
            decimal_degits = currencyData.decimal_degits;
        }
    });
        $(document).ready(function() {
            $(document.body).on('click', '.redirecttopage' ,function(){    
                var url=$(this).attr('data-url');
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
                ajax: async function (data, callback, settings) {
                    const start = data.start;
                    const length = data.length;
                    const searchValue = data.search.value.toLowerCase();
                    const orderColumnIndex = data.order[0].column;
                    const orderDirection = data.order[0].dir;
                    const orderableColumns =  ['amount', 'paidDate','note', 'paymentStatus','withdrawMethod']; // Ensure this matches the actual column names
                    const orderByField = orderableColumns[orderColumnIndex];
                    if (searchValue.length >= 3 || searchValue.length === 0) {
                        $('#data-table_processing').show();
                    }
                    try{
                        const VendorIds = await getVendorIds(vendorUserId);
                        const querySnapshot = await queryByVendorIds(database.collection('payouts'), 'vendorID', VendorIds, q => q.orderBy('paidDate', 'desc'));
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
                            childData.id = doc.id; // Ensure the document ID is included in the data
                            var date = '';
                            var time = '';
                            if (childData.hasOwnProperty("paidDate") && childData.paidDate != '') {
                                try {
                                    date = childData.paidDate.toDate().toDateString();
                                    time = childData.paidDate.toDate().toLocaleTimeString('en-US');
                                } catch (err) {
                                }
                            }
                            var paidDate = date + ' ' + time ;
                            if (searchValue) {
                                if (
                                    (childData.amount && childData.amount.toString().toLowerCase().includes(searchValue)) ||
                                    (paidDate && paidDate.toString().toLowerCase().indexOf(searchValue) > -1) ||
                                    (childData.note && childData.note.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.paymentStatus && childData.paymentStatus.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.withdrawMethod && childData.withdrawMethod.toString().toLowerCase().includes(searchValue))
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
                            if (orderByField === 'paidDate' && a[orderByField] != '' && b[orderByField] != '') {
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
                    {orderable: false, targets: [3]},
                ],
                order: [['1', 'desc']],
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
    async function buildHTML(val){
        var html=[];
        if (currencyAtRight) {
            price_val = parseFloat(val.amount).toFixed(decimal_degits) + "" + currentCurrency;
        } else {
            price_val = currentCurrency + "" + parseFloat(val.amount).toFixed(decimal_degits);
        }
        html.push('<td class="text-danger">('+price_val+')</td>');
        var date =  val.paidDate.toDate().toDateString();
        var time = val.paidDate.toDate().toLocaleTimeString('en-US');
        html.push('<td>'+date+' '+time+'</td>');
        if(val.note){
        html.push('<td>'+val.note+'</td>');
        }else{
            html.push('<td></td>');
        }
        if(val.paymentStatus == "Reject" || val.paymentStatus == "Failed"){
            html.push('<td><span class="badge badge-danger py-2 px-3">'+val.paymentStatus+'</sapn></td>');
        }else if(val.paymentStatus == "Pending" || val.paymentStatus == "In Process"){
            html.push('<td><span class="badge badge-warning py-2 px-3">'+val.paymentStatus+'</sapn></td>');
        }else if(val.paymentStatus == "Success"){
            html.push('<td><span class="badge badge-success py-2 px-3">'+val.paymentStatus+'</sapn></td>');
        } else {
            html.push('<td></td>');
        }
        if (val.withdrawMethod) {
            var selectedwithdrawMethod =  val.withdrawMethod == "bank" ? "Bank Transfer" : val.withdrawMethod;
            html.push('<span style="text-transform:capitalize">' + selectedwithdrawMethod + '</span>');
        } else {
            html.push('<td></td>');
        }
        return html;      
    }                
        // ── multi-store helpers ─────────────────────────────────────────────
        // Every store this account owns (vendors.author == uid), primary pointer
        // first then title/id so the order is stable. A vendor with several
        // stores sees the data of ALL of them here.
        async function getVendorIds(vendorUser) {
            let stores = [];
            const role = (typeof authRole !== 'undefined' && authRole) ? authRole : 'vendor';
            if (role === 'vendor') {
                const snap = await database.collection('vendors').where('author', '==', vendorUser).get();
                snap.docs.forEach(function (doc) {
                    const data = doc.data();
                    stores.push({id: data.id || doc.id, title: (data.title || '') + ''});
                });
                stores.sort(function (a, b) {
                    const byTitle = a.title.localeCompare(b.title);
                    return byTitle !== 0 ? byTitle : a.id.localeCompare(b.id);
                });
                let primary = null;
                try {
                    const userSnap = await database.collection('users').doc(vendorUser).get();
                    primary = userSnap.exists ? (userSnap.data().vendorID || null) : null;
                } catch (e) {
                    console.error('getVendorIds: could not read user doc', e);
                }
                if (primary) {
                    const idx = stores.findIndex(function (s) { return s.id === primary; });
                    if (idx > 0) {
                        stores.unshift(stores.splice(idx, 1)[0]);
                    } else if (idx < 0) {
                        stores.unshift({id: primary, title: ''});
                    }
                }
            } else if (typeof empVendorId !== 'undefined' && empVendorId) {
                stores = [{id: empVendorId, title: ''}];
            }
            return stores.map(function (s) { return s.id; });
        }

        // One query per store merged into a snapshot-shaped object (.docs/.empty/
        // .size/.forEach) so every existing caller keeps working unchanged. A
        // single-store account runs exactly one query, i.e. the previous cost.
        async function queryByVendorIds(base, field, ids, chain) {
            const list = (ids || []).filter(Boolean);
            if (!list.length) {
                return {docs: [], empty: true, size: 0, forEach: function () {}};
            }
            const snaps = await Promise.all(list.map(function (id) {
                let q = base.where(field, '==', id);
                if (typeof chain === 'function') {
                    q = chain(q);
                }
                return q.get();
            }));
            const docs = [];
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
