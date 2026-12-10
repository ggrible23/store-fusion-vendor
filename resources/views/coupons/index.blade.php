@extends('layouts.app')
@section('content')
<div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{trans('lang.coupon_plural')}}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.coupons_table_text') }}</p>
                </div>
                <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{!! route('coupons.create') !!}" class="btn ec-head-btn"><i class="mdi mdi-plus"></i> {{trans('lang.coupon_create')}}</a>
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
                    <h5 class="mb-0">{{trans('lang.coupon_plural')}} {{ trans('lang.list') }}</h5>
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
                        <table id="example24"
                        class="display nowrap table table-hover ec-list-table"
                        cellspacing="0" width="100%">
                        <thead>
                        <tr>
                        <th class="ec-check-col"><input type="checkbox" class="ec-check" id="is_active" title="{{ trans('lang.bulk_select_all') }}"></th>
                        <th>{{trans('lang.coupon_code')}}</th>
                        <th>{{trans('lang.coupon_discount')}}</th>
                        <th>{{trans('lang.coupon_description')}}</th>
                        <th>{{trans('lang.coupon_expires_at')}}</th>
                        <th>{{trans('lang.coupon_enabled')}}</th>
                        <th>{{trans('lang.coupon_privacy')}}</th>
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
</div>
</div>
@endsection
@section('scripts')
<script type="text/javascript">
    var database = firebase.firestore();
    var vendorUserId = "{{ $vendorUserId }}";
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";
    let currentPermissions = {
        isActive: true   
    };
    var vendorId = '';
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
    var ref = '';
    ref = database.collection('coupons');
         document.addEventListener("DOMContentLoaded", async function() {      
            if (authRole === 'employee') {               
                const perm = await getEmployeePermissionForTitle(vendorUserId, "Offers");
                currentPermissions = {
                    isActive: perm.isActive ?? false
                };

                if (!currentPermissions.isActive) {
                    alert('{{ trans("lang.no_permission") }}');
                    $('#example24').hide();
                    $('.page-menu').html('<p class="text-center text-danger font-weight-bold">{{ trans("lang.no_permission") }}</p>');
                    return;
                }
            }            
            $(document.body).on('click', '.redirecttopage', function () {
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
                ajax: async function (data, callback, settings) {
                    const start = data.start;
                    const length = data.length;
                    const searchValue = data.search.value.toLowerCase();
                    const orderColumnIndex = data.order[0].column;
                    const orderDirection = data.order[0].dir;
                    const orderableColumns =  ['', 'code','discount_price', 'description','expiresAt','isEnabled','privacy','']; // Ensure this matches the actual column names
                    const orderByField = orderableColumns[orderColumnIndex];
                    if (searchValue.length >= 3 || searchValue.length === 0) {
                        $('#data-table_processing').show();
                    }
                    try{
                        const VendorIds = await getVendorIds(vendorUserId);
                        const querySnapshot = await queryByVendorIds(ref, 'resturant_id', VendorIds);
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
                            if (currencyAtRight) {
                                if (childData.discountType == 'Percentage' || childData.discountType == 'Percent') {
                                    discount_price = childData.discount + "%";
                                } else {
                                    discount_price = parseFloat(childData.discount).toFixed(decimal_degits) + "" + currentCurrency;
                                }
                            } else {
                                if (childData.discountType == 'Percentage' || childData.discountType == 'Percent') {
                                    discount_price = childData.discount + "%";
                                } else {
                                    discount_price = currentCurrency + "" + parseFloat(childData.discount).toFixed(decimal_degits);
                                }
                            }
                            childData.discount_price = discount_price ? discount_price : 0.00;
                            var privacy = '';
                            if (childData.hasOwnProperty('isPublic') && childData.isPublic) {
                                privacy = "{{trans("lang.public")}}";
                            } else {
                                privacy = "{{trans("lang.private")}}";
                            }
                            childData.privacy = privacy ? privacy : 0.00;
                            var date = '';
                            var time = '';
                            if (childData.hasOwnProperty("expiresAt") && childData.expiresAt != '') {
                                try {
                                    date = childData.expiresAt.toDate().toDateString();
                                    time = childData.expiresAt.toDate().toLocaleTimeString('en-US');
                                } catch (err) {
                                }
                            }
                            var expiresAt = date + ' ' + time ;
                            if (searchValue) {
                                if (
                                    (childData.code && childData.code.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.discount_price && childData.discount_price.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.description && childData.description.toString().toLowerCase().includes(searchValue)) ||
                                    (expiresAt && expiresAt.toString().toLowerCase().indexOf(searchValue) > -1) ||
                                    (childData.privacy && childData.privacy.toString().toLowerCase().includes(searchValue)) 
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
                            if (orderByField === 'expiresAt' && a[orderByField] != '' && b[orderByField] != '') {
                                try {
                                    aValue = a[orderByField] ? new Date(a[orderByField].toDate()).getTime() : 0;
                                    bValue = b[orderByField] ? new Date(b[orderByField].toDate()).getTime() : 0;
                                } catch (err) {
                                }
                            }
                            if (orderByField === 'discount') {
                                aValue = a[orderByField] ? parseInt(a[orderByField]) : 0;
                                bValue = b[orderByField] ? parseInt(b[orderByField]) : 0;
                            }
                            else {
                                aValue = a[orderByField] ? a[orderByField].toString().toLowerCase().trim() : '';
                                bValue = b[orderByField] ? b[orderByField].toString().toLowerCase().trim() : '';
                            }
                            if (orderByField === 'discount_price') {
                                aValue = a[orderByField] ? parseFloat(a[orderByField].replace(/[^0-9.]/g, '')) || 0 : 0;
                                bValue = b[orderByField] ? parseFloat(b[orderByField].replace(/[^0-9.]/g, '')) || 0 : 0;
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
                order: [['4', 'desc']],
                columnDefs: [
                    {
                        targets: 4,
                        type: 'date',
                        render: function (data) {
                            return data;
                        }
                    },
                    { orderable: false, targets: [0, 5, 6, 7] },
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
        var route1 = '{{route("coupons.edit",":id")}}';
        const expireDate = new Date(val.expiresAt.toDate()); 
        const currentDate = new Date();
        const isExpired = expireDate < currentDate;
        route1 = route1.replace(':id', id);
        // Owner, and any employee whose Offers permission is active, can delete — the
        // restaurant panel's permissions carry no separate isDelete flag (same as foods).
        if (currentPermissions.isActive) {
            html.push('<td class="ec-check-col"><input type="checkbox" id="is_open_' + id + '" class="is_open ec-check" dataId="' + id + '"></td>');
        }else{
            html.push('<td></td>');
        }
        html.push('<td  data-url="' + route1 + '" class="redirecttopage">' + val.code + '</td>');
        html.push('<td>' + val.discount_price + '</td>');
        html.push('<td>' + val.description + '</td>');
        var date = '';
        var time = '';
        if (val.hasOwnProperty("expiresAt")) {
            try {
                date = val.expiresAt.toDate().toDateString();
                time = val.expiresAt.toDate().toLocaleTimeString('en-US');
            } catch (err) {
            }
            html.push('<td>' + date + ' ' + time + '</td>');
        } else {
            html.push('<td></td>');
        } 
        if (val.isEnabled) {  
            html.push('<td><label class="switch"><input type="checkbox"' + (isExpired ? 'disabled' : 'checked') + ' id="' + val.id + '" name="isEnabled"><span class="slider round"></span></label></td>');
        } else { 
            html.push('<td><label class="switch"><input type="checkbox"' + (isExpired ? 'disabled' : 'checked') + ' id="' + val.id + '" name="isEnabled"><span class="slider round"></span></label></td>');
        }
        if (val.hasOwnProperty('isPublic') && val.isPublic) {
            html.push('<td class="success"><span class="badge badge-success py-2 px-3">{{trans("lang.public")}}</sapn></td>');
        } else {
            html.push('<td class="danger"><span class="badge badge-danger py-2 px-3">{{trans("lang.private")}}</sapn></td>');
        }
        html.push(
            '<span class="action-btn ec-actions">'
            + '<a href="' + route1 + '" class="ec-act"><i class="mdi mdi-lead-pencil"></i></a>'
            + (currentPermissions.isActive
                ? '<a id="' + val.id + '" name="coupon_delete_btn" class="do_not_delete ec-act ec-act-danger" href="javascript:void(0)"><i class="mdi mdi-delete-outline"></i></a>'
                : '')
            + '</span>'
        );

        return html;
    }
    $(document).on("click", "input[name='isEnabled']", function (e) {
        var ischeck = $(this).is(':checked');
        var id = this.id;
        if (ischeck) {
            database.collection('coupons').doc(id).update({ 'isEnabled': true }).then(function (result) {
            });
        } else {
            database.collection('coupons').doc(id).update({ 'isEnabled': false }).then(function (result) {
            });
        }
    });
    $("#is_active").click(function () {
        $("#example24 .is_open").prop('checked', $(this).prop('checked'));
    });
    $("#deleteAll").click(function () {
        if ($('#example24 .is_open:checked').length) {
            ecConfirm('{{trans("lang.are_you_sure_want_to_delete_selected_data")}}').then(async function (ecOk) {
 if (!ecOk) return;
                jQuery("#data-table_processing").show();
                $('#example24 .is_open:checked').each(async function () {
                    var dataId = $(this).attr('dataId');
                    await deleteDocumentWithImage('coupons',dataId,'image');
                    window.location.reload();
                });
            });
        } else {
            alert('{{trans("lang.please_select_any_one_record")}}');
        }
    });
    $(document).on("click", "a[name='coupon_delete_btn']", async function (e) {
        var id = this.id;
        await deleteDocumentWithImage('coupons',id,'image');
        window.location.reload();
    });
    // ── multi-store helpers ─────────────────────────────────────────────────
    // Every store this account owns (vendors.author == uid), primary pointer
    // first then title/id — a vendor with several stores sees every coupon of
    // every store. An employee only ever has the one store they work at.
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
    // .size/.forEach) so every existing caller keeps working. One store = one
    // query, i.e. exactly the previous cost.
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