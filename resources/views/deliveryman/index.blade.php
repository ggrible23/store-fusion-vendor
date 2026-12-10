@extends('layouts.app')
@section('content')
    <div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.deliveryman') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.deliveryman_table_text') }}</p>
                </div>
                <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{!! route('deliveryman.create') !!}" class="btn ec-head-btn"><i class="mdi mdi-plus"></i> {{ trans('lang.create_deliveryman') }}</a>
                </div>
            </div>
            <div class="mb-2"><span class="font-weight-bold text-danger food-limit-note"></span></div>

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
                    <h5 class="mb-0">{{ trans('lang.deliveryman') }} {{ trans('lang.list') }}</h5>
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
                        <table id="deliverymanTable" class="display nowrap table table-hover ec-list-table" cellspacing="0" width="100%">
                        <thead>
                        <th class="ec-check-col"><input type="checkbox" class="ec-check" id="is_active" title="{{ trans('lang.bulk_select_all') }}"></th>
                        <th>{{ trans('lang.image') }}</th>
                        <th>{{ trans('lang.user_name') }}</th>
                        <th>{{ trans('lang.email') }}</th>
                        <th>{{ trans('lang.active') }}</th>
                        <th>{{ trans('lang.date') }}</th>
                        <th>{{ trans('lang.dashboard_total_orders') }}</th>
                        <th>{{ trans('lang.actions') }}</th>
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
        var offest = 1;
        var pagesize = 10;
        var end = null;
        var endarray = [];
        var start = null;
        var vendorUserId = "{{ $vendorUserId }}";
        var authRole = "{{ $authRole }}";
        var empVendorId = "{{ $empVendorId }}";
        var vendorId;
        var ref;
        var append_list = '';
        var placeholderImage = '';
        let currentPermissions = {
            isActive: true   
        };
        ref = database.collection('users').where("role", "==", "driver");

        document.addEventListener("DOMContentLoaded", async function() {   
            if (authRole === 'employee') {               
                const perm = await getEmployeePermissionForTitle(vendorUserId, "Manage Delivery Man");

                currentPermissions = {
                    isActive: perm.isActive ?? false
                };                

                if (!currentPermissions.isActive) {
                    alert('{{ trans("lang.no_permission") }}');
                    $('#deliverymanTable').hide();
                    $('.page-menu').html('<p class="text-center text-danger font-weight-bold">{{ trans("lang.no_permission") }}</p>');
                    return;
                }
            }           
            $(document.body).on('click', '.redirecttopage', function() {
                var url = $(this).attr('data-url');
                window.location.href = url;
            });
            var placeholder = database.collection('settings').doc('placeHolderImage');
            placeholder.get().then(async function(snapshotsimage) {
                var placeholderImageData = snapshotsimage.data();
                placeholderImage = placeholderImageData.image;
            })
            const table = $('#deliverymanTable').DataTable({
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
                    const orderableColumns = ['','', 'driverName', 'email', '', 'createdAt', '', ''];
                    const orderByField = orderableColumns[orderColumnIndex];
                    if (searchValue.length >= 3 || searchValue.length === 0) {
                        $('#data-table_processing').show();
                    }
                    try {

                        const VendorIds = await getVendorIds(vendorUserId);
                        const querySnapshot = await queryByVendorIds(ref, 'vendorID', VendorIds);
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
                            childData.id = doc.id;
                            childData.driverName = childData.firstName + ' ' + childData.lastName || " "

                            const options = {
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric'
                            };
                            var date = '';
                            var time = '';
                            if (childData.hasOwnProperty("createdAt")) {
                                try {
                                    date = childData.createdAt.toDate().toDateString();
                                    time = childData.createdAt.toDate().toLocaleTimeString('en-US');
                                } catch (err) {}
                            }
                            childData.createdDate = date + ' ' + time;


                            if (searchValue) {
                                if (
                                    (childData.driverName && childData.driverName.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.createdDate && childData.createdDate.toString().toLowerCase().indexOf(searchValue) > -1) ||
                                    (childData.email && childData.email.toString().includes(searchValue))
                                ) {
                                    filteredRecords.push(childData);
                                }
                            } else {
                                filteredRecords.push(childData);
                            }
                        }));
                        filteredRecords.sort((a, b) => {
                            let aValue = a[orderByField] ? a[orderByField].toString().toLowerCase() : '';
                            let bValue = b[orderByField] ? b[orderByField].toString().toLowerCase() : '';
                            if (orderByField === 'createdAt') {
                                aValue = a[orderByField] ? new Date(a[orderByField].toDate()).getTime() : 0;
                                bValue = b[orderByField] ? new Date(b[orderByField].toDate()).getTime() : 0;
                            }
                            if (orderDirection === 'asc') {
                                return (aValue > bValue) ? 1 : -1;
                            } else {
                                return (aValue < bValue) ? 1 : -1;
                            }
                        });
                        const totalRecords = filteredRecords.length;
                        const paginatedRecords = filteredRecords.slice(start, start + length);
                        await Promise.all(paginatedRecords.map(async (childData) => {
                            if (childData.id) {
                                const totalOrderSnapShot = await database.collection('restaurant_orders').where('driverID', '==', childData.id).get();
                                const orders = totalOrderSnapShot.size;
                                childData.orders = orders;
                            } else {
                                childData.orders = 0;
                            }
                        }));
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
                order: [5, 'desc'],
                columnDefs: [{
                        orderable: false,
                        targets: [0,1, 7]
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
            var route1 = '{{ route('deliveryman.edit', ':id') }}';
            route1 = route1.replace(':id', id);
            
            html.push('<td class="ec-check-col"><input type="checkbox" id="is_open_' + id + '" class="is_open ec-check" dataId="' + id + '"></td>');
           
                
            var driverImage = val.profilePictureURL == '' || val.profilePictureURL == null ? '<img alt="" width="100%" style="width:70px;height:70px;" src="' + placeholderImage + '" alt="image">' : '<img onerror="this.onerror=null;this.src=\'' + placeholderImage + '\'" alt="" width="100%" style="width:70px;height:70px;" src="' + val.profilePictureURL + '" alt="image">'
            html.push('<td>'+driverImage+'</td>')
            html.push('<td><a href="' + route1 + '">' + val.driverName + '</a></td>');
            html.push('<td>' + val.email + '</td>');
            if (val.active) {
                html.push('<td><label class="switch"><input type="checkbox" checked id="' + val.id + '" name="isActive"><span class="slider round"></span></label></td>')
            } else {
                html.push('<td><label class="switch"><input type="checkbox"  id="' + val.id + '" name="isActive"><span class="slider round"></span></label></td>')
            }
            html.push('<td>' + val.createdDate + '</td>');
            html.push('<td>' + val.orders + '</td>');

            var action = '';
            action = action + '<span class="action-btn ec-actions"><a href="' + route1 + '" class="ec-act"><i class="mdi mdi-lead-pencil"></i></a>';
           
            action = action + '<a id="' + val.id + '" class="do_not_delete ec-act ec-act-danger" name="deliveryman-delete" href="javascript:void(0)"><i class="mdi mdi-delete-outline"></i></a>';
           
            action = action + '</span>';
            html.push(action);
            return html;
        }

        $("#is_active").click(function() {
            $("#deliverymanTable .is_open").prop('checked', $(this).prop('checked'));
        });
        $("#deleteAll").click(function() {
            if ($('#deliverymanTable .is_open:checked').length) {
                ecConfirm('{{trans("lang.are_you_sure_want_to_delete_selected_data")}}').then(async function (ecOk) {
 if (!ecOk) return;
                    jQuery("#data-table_processing").show();
                    $('#deliverymanTable .is_open:checked').each(async function() {
                        var dataId = $(this).attr('dataId');
                        await deleteDocumentWithImage('users', dataId, ['profilePictureURL']);
                        await deleteDriverData(dataId).then(function() {
                            window.location.reload();
                        });
                    });
                });
            } else {
                alert('{{trans("lang.please_select_any_one_record")}}');
            }
        });

        $(document).on("click", "a[name='deliveryman-delete']", async function(e) {
            var id = this.id;
            await deleteDocumentWithImage('users', id, ['profilePictureURL']);
            await deleteDriverData(id).then(function() {
                window.location.reload();
            });
        });
        async function deleteDriverData(driverId) {
            //delete user from authentication  
            var dataObject = {
                "data": {
                    "uid": driverId
                }
            };
            var projectId = '<?php echo config('firebase.project_id'); ?>';
            jQuery.ajax({
                url: 'https://us-central1-' + projectId + '.cloudfunctions.net/deleteUser',
                method: 'POST',
                contentType: "application/json; charset=utf-8",
                data: JSON.stringify(dataObject),
                success: function(data) {
                    console.log('Delete user success:', data.result);
                },
                error: function(xhr, status, error) {
                    var responseText = JSON.parse(xhr.responseText);
                    console.log('Delete user error:', responseText.error);
                }
            });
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
        $(document).on("click", "input[name='isActive']", function(e) {
            var ischeck = $(this).is(':checked');
            var id = this.id;
            if (ischeck) {
                database.collection('users').doc(id).update({
                    'active': true
                }).then(function(result) {
                    jQuery("#data-table_processing").hide();
                });
            } else {
                database.collection('users').doc(id).update({
                    'active': false
                }).then(function(result) {
                    jQuery("#data-table_processing").hide();
                });
            }
        });
    </script>

<script>
    // ── ec listing wiring (design-system port) ────────────────────────────────
    // #f_search drives the table (DataTables' own box is off in the dom string);
    // the bulk bar shows once a row is ticked, and #deleteAll keeps its old id.
    $(function () {
        var $t = $('#deliverymanTable');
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
