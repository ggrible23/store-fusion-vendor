@extends('layouts.app')

@section('content')
<div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1 orderTitle">{{trans('lang.pos_orders')}}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.pos_orders_table_text') }}</p>
                </div>
            </div>

            <div id="data-table_processing" class="dataTables_processing panel panel-default" style="display: none;">
            {{trans('lang.processing')}}...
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
                    <h5 class="mb-0">{{trans('lang.pos_orders')}} {{ trans('lang.list') }}</h5>
                    <span id="ec-export-mount"></span>
                </div>
                <div class="card-body">

                    <div id="ec-bulk-bar" class="ec-bulk-bar mb-3" style="display:none">
                        <span class="ec-bulk-count">
                            <strong id="ec-sel-count">0</strong> {{ trans('lang.bulk_selected') }}
                        </span>
                        <div class="ec-bulk-actions">
                            <a id="deleteAll" class="btn ec-btn-ghost btn-sm ec-act-danger do_not_delete" href="javascript:void(0)"><i class="mdi mdi-delete-outline"></i> {{ trans('lang.delete') }}</a>
                            <button type="button" class="btn ec-btn-ghost btn-sm" id="ec-bulk-clear">{{ trans('lang.bulk_clear') }}</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="orderTable"
                        class="display nowrap table table-hover ec-list-table"
                        cellspacing="0" width="100%">
                        <thead>
                        <tr>
                        <th class="ec-check-col"><input type="checkbox" class="ec-check" id="is_active" title="{{ trans('lang.bulk_select_all') }}"></th>
                        <th>{{trans('lang.order_id')}}</th>
                        <th>{{trans('lang.order_user_id')}}</th>
                        <th>{{trans('lang.date')}}</th>
                        <th>{{trans('lang.restaurants_payout_amount')}}</th>
                        <th>{{trans('lang.order_order_status_id')}}</th>
                        <th>{{trans('lang.actions')}}</th>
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

@endsection

@section('scripts')

<script type="text/javascript">

    var database = firebase.firestore();

    var redData = ref;
    var currentCurrency = '';
    var currencyAtRight = false;
    var decimal_degits = 0;
    var vendorUserId = "{{ $vendorUserId }}";
    var refCurrency = database.collection('currencies').where('isActive', '==', true);
    refCurrency.get().then(async function (snapshots) {
        var currencyData = snapshots.docs[0].data();
        currentCurrency = currencyData.symbol;
        currencyAtRight = currencyData.symbolAtRight;
        if (currencyData.decimal_degits) {
            decimal_degits = currencyData.decimal_degits;
        }
    });

    var order_status = jQuery('#order_status').val();
    var search = jQuery("#search").val();

    var refData = database.collection('restaurant_orders').where('isPosOrder','==',true).where('vendor.author', "==", vendorUserId);

    var ref = '';
  

    $(document.body).on('change', '#order_status', function () {
        order_status = jQuery(this).val();
    });

    $(document.body).on('keyup', '#search', function () {
        search = jQuery(this).val();
    });

    var orderStatus = '<?php if (isset($_GET['status'])) {
        echo $_GET['status'];
    } else {
        echo '';
    } ?>';          


    if (orderStatus) {

        ref = refData.orderBy('createdAt', 'desc').where('status', '==', orderStatus);


    } else {

        if ((order_status == 'All' || order_status != '') && search != '') {

            ref = refData;
        } else {
            ref = refData.orderBy('createdAt', 'desc');
        }
    }

    document.addEventListener('DOMContentLoaded', async function() {   
        
        jQuery('#search').hide();  

        $(document.body).on('click', '.redirecttopage', function () {
            var url = $(this).attr('data-url');
            window.location.href = url;
        });

        $(document.body).on('change', '#selected_search', function () {

            if (jQuery(this).val() == 'status') {
                jQuery('#order_status').show();
                jQuery('#search').hide();
            } else {

                jQuery('#order_status').hide();
                jQuery('#search').show();

            }
        });

        jQuery("#data-table_processing").show();

        const table = $('#orderTable').DataTable({
                initComplete: function () { $('#ec-export-mount').append($('.dt-buttons').detach()); },
                dom: "<'row align-items-center ec-dt-top'<'col-sm-6'l><'col-sm-6 ec-dt-info'i>>rtp",   // search lives in the filter card
            pageLength: 10,
            processing: false,
            serverSide: true,
            responsive: true,
            ajax: async function (data, callback, settings) {
                const start = data.start;
                const length = data.length;
                const searchValue = data.search.value.toLowerCase();
                const orderColumnIndex = data.order[0].column;
                const orderDirection = data.order[0].dir;

                const orderableColumns =  
                 ['', 'id',  'user', 'createdAt', 'amount', 'status', ''];

                const orderByField = orderableColumns[orderColumnIndex];

                if (searchValue.length >= 3 || searchValue.length === 0) {
                    $('#data-table_processing').show();
                }

                try {
                    const querySnapshot = await ref.get();
                    if (querySnapshot.empty) {
                        $('#data-table_processing').hide();
                        callback({
                            draw: data.draw,
                            recordsTotal: 0,
                            recordsFiltered: 0,
                            data: []
                        });
                        return;
                    }

                    let records = [];
                    let filteredRecords = [];

                    await Promise.all(querySnapshot.docs.map(async (doc) => {
                        let childData = doc.data();
                        childData.id = doc.id;
                        /* var user = await getuserName(childData.userID);
                        var driver = await getuserName(childData.driverID);
                        childData['user'] = user || "";
                        childData['driver'] = driver || ""; */
                        if (childData.userID) {
                            var user = await getuserName(childData.authorID);
                            childData['user'] = user || "";
                        } else {
                            childData['user'] = "";
                        }

                        childData.amount = await buildHTMLProductstotal(childData);

                        if (searchValue) {
                            var date = '';
                            var time = '';
                            if (childData.hasOwnProperty("createdAt")) {
                                try {
                                    date = childData.createdAt.toDate().toDateString();
                                    time = childData.createdAt.toDate().toLocaleTimeString('en-US');
                                } catch (err) {
                                }
                            }
                            var createdAt = date + ' ' + time;
                            if (
                                (user && user.toLowerCase().includes(searchValue))  ||
                                (childData.id && childData.id.toLowerCase().includes(searchValue)) ||
                                (childData.status && childData.status.toLowerCase().includes(searchValue)) || (createdAt && createdAt.toString().toLowerCase().indexOf(searchValue) > -1)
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
                        if (orderByField === 'createdAt') {
                            try {
                                aValue = a[orderByField] ? new Date(a[orderByField].toDate()).getTime() : 0;
                                bValue = b[orderByField] ? new Date(b[orderByField].toDate()).getTime() : 0;
                            } catch (err) {
                            }
                        }
                        if (orderByField === 'amount') {
                            aValue = a[orderByField].slice(1) ? parseInt(a[orderByField].slice(1)) : 0;
                            bValue = b[orderByField].slice(1) ? parseInt(b[orderByField].slice(1)) : 0;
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

                    $('#data-table_processing').hide();
                    callback({
                        draw: data.draw,
                        recordsTotal: totalRecords,
                        recordsFiltered: totalRecords,
                        data: formattedRecords
                    });

                } catch (error) {
                    console.error("Error fetching data from Firestore:", error);
                    $('#data-table_processing').hide();
                    callback({
                        draw: data.draw,
                        recordsTotal: 0,
                        recordsFiltered: 0,
                        data: []
                    });
                }
            },
           
            order:  [3, 'desc'] ,
            columnDefs: [
                {
                   
                    targets:  [3],
                    type: 'date',
                    render: function (data) {
                        return data; // Adjust formatting if needed
                    }
                },
                {
                    orderable: false,                   
                    targets:  [0,6] 
                }
            ],
            "language": datatableLang,
        });

        function debounce(func, wait) {
            let timeout;
            const context = this;
            return function (...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(context, args), wait);
            };
        }
        $('#search-input').on('input', debounce(function () {
            const searchValue = $(this).val();
            if (searchValue.length >= 3) {
                $('#data-table_processing').show();
                table.search(searchValue).draw();
            } else if (searchValue.length === 0) {
                $('#data-table_processing').show();
                table.search('').draw();
            }
        }, 300));

    });

    async function buildHTML(val) {
        var html = [];
        newdate = '';
        var id = val.id;
        var vendorID = val.vendorID;

        var route1 = '{{route("orders.edit",":id")}}';
        route1 = route1.replace(':id', id);

        var printRoute = '{{route("vendors.orderprint",":id")}}';
        printRoute = printRoute.replace(':id', id);

       
       
        html.push('<td class="ec-check-col"><input type="checkbox" id="is_open_' + id + '" class="is_open ec-check" dataId="' + id + '"></td>');
       
        html.push('<a data-url="' + route1 + '" href="'+route1+'" class="redirecttopage">' + val.id + '</a>');

       
        if (val.hasOwnProperty("authorID") && val.authorID) {
            var user = await getuserName(val.authorID);

            if (user) {
                html.push('<a  data-url="javascript:void(0)" href="javascript:void(0)" class="redirecttopage">' + user + '</a>');
            } else {
                html.push('<td>{{trans("lang.unknown")}}</td>');
            }

        } else {
            html.push('<td></td>');
        }

        


        var date = '';
        var time = '';
        if (val.hasOwnProperty("createdAt")) {

            try {
                date = val.createdAt.toDate().toDateString();
                time = val.createdAt.toDate().toLocaleTimeString('en-US');
            } catch (err) {

            }
            html.push('<td class="dt-time">' + date + ' ' + time + '</td>');
        } else {
            html.push('<td></td>');
        }
        var price = 0;


        var price = await buildHTMLProductstotal(val);
        html.push('<span class="text-green">' + price + '</span>');


        if (val.status == 'InProcess') {
            html.push('<span class="order_placed"><span>' + val.status + '</span></span>');
        } else if (val.status == 'InTransit') {
            html.push('<span class="in_transit"><span>' + val.status + '</span></span>');
        } else if (val.status == 'Delivered') {
            html.push('<span class="order_completed"><span>' + val.status + '</span></span>');
        } else {
            html.push('<span class="order_completed"><span>' + val.status + '</span></span>');
        }
        var actionHtml = '';
        actionHtml = actionHtml + '<span class="action-btn ec-actions">';
        actionHtml = actionHtml + '<a href="' + route1 + '" class="ec-act"><i class="mdi mdi-eye-outline"></i></a>';
       
        actionHtml = actionHtml + '<a href="' + printRoute + '" class="ec-act"><i class="mdi mdi-printer"></i></a>';       

        
        actionHtml = actionHtml + '<a id="' + val.id + '" class="delete-btn ec-act ec-act-danger" name="order-delete" href="javascript:void(0)"><i class="mdi mdi-delete-outline"></i></a>';
        
        actionHtml = actionHtml + '</span>';
        html.push(actionHtml);
        return html;
    }

    $("#is_active").click(function () {
        $("#orderTable .is_open").prop('checked', $(this).prop('checked'));

    });

    async function getuserName(id) {
        var name = '';
        await database.collection('users').where("id", "==", id).get().then(async function (snapshotsorder) {

            if (snapshotsorder.docs.length) {
                var user = snapshotsorder.docs[0].data();
                name = user.firstName + ' ' + user.lastName;
            }
        });
        return name;
    }

    $("#deleteAll").click(function () {

        if ($('#orderTable .is_open:checked').length) {

            ecConfirm("{{trans('lang.are_you_sure_want_to_delete_selected_data')}}").then(async function (ecOk) {
 if (!ecOk) return;
                jQuery("#data-table_processing").show();
                $('#orderTable .is_open:checked').each(function () {
                    var dataId = $(this).attr('dataId');

                    database.collection('restaurant_orders').doc(dataId).delete().then(function () {

                        setTimeout(function () {
                            window.location.reload();
                        }, 7000);

                    });

                });

            });
        } else {
            alert("{{trans('lang.please_select_any_one_record')}}");
        }
    });

    $(document).on("click", "a[name='order-delete']", function (e) {


        ecConfirm("{{trans('lang.delete_alert')}}").then(async function (ecOk) {
 if (!ecOk) return;

            var id = this.id;
            database.collection('restaurant_orders').doc(id).delete().then(function (result) {
                window.location.href = '{{ url()->current() }}';
            });
        });
    });


    async function getStoreNameFunction(vendorId) {
        var vendorName = '';
        await database.collection('vendors').where('id', '==', vendorId).get().then(async function (snapshots) {
            if (!snapshots.empty) {
                var vendorData = snapshots.docs[0].data();

                vendorName = vendorData.title;
                $('.orderTitle').html('{{trans("lang.pos_orders")}} - ' + vendorName);

            }
        });

        return vendorName;

    }


    async function getUserNameFunction(userId) {
        var userName = '';
        await database.collection('users').where('id', '==', userId).get().then(async function (snapshots) {
            var user = snapshots.docs[0].data();

            userName = user.name;
            $('.orderTitle').html('{{trans("lang.pos_orders")}} - ' + userName + "(" + user.role + ")");
        });

        return userName;

    }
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

</script>


<script>
    // ── ec listing wiring (design-system port) ────────────────────────────────
    // #f_search drives the table (DataTables' own box is off in the dom string);
    // the bulk bar shows once a row is ticked, and #deleteAll keeps its old id.
    $(function () {
        var $t = $('#orderTable');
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
