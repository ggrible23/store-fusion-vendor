@extends('layouts.app')
@section('content')
    <div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.employee_plural') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.employee_table_text') }}</p>
                </div>
                <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="javascript:void(0)" class="btn ec-head-btn create-btn"><i class="mdi mdi-plus"></i> {{ trans('lang.create_employee') }}</a>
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
                    <h5 class="mb-0">{{ trans('lang.employee_plural') }} {{ trans('lang.list') }}</h5>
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
                        <table id="employeeTable" class="display nowrap table table-hover ec-list-table" cellspacing="0" width="100%">
                        <thead>
                        <th class="ec-check-col"><input type="checkbox" class="ec-check" id="is_active" title="{{ trans('lang.bulk_select_all') }}"></th>
                        <th>{{ trans('lang.image') }}</th>
                        <th>{{ trans('lang.user_name') }}</th>
                        <th>{{ trans('lang.email') }}</th>
                        <th>{{ trans('lang.role') }}</th>
                        <th>{{ trans('lang.active') }}</th>
                        <th>{{ trans('lang.date') }}</th>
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
<!-- Permissions Modal -->
<div class="modal fade" id="permissionsModal" tabindex="-1" role="dialog" aria-labelledby="permissionsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="permissionsModalLabel">{{ trans('lang.permissions') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="permissionsLoading" class="text-center py-4">
                    <i class="fa fa-spinner fa-spin fa-2x"></i><br>{{ trans('lang.loading') }}
                </div>
                <ul id="permissionsList" class="list-group list-group-flush d-none"></ul>
                <div id="noPermissions" class="text-center text-muted py-4 d-none">
                    {{ trans('lang.no_active_permissions') }}
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn ec-btn-ghost" data-dismiss="modal">{{ trans('lang.close') }}</button>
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
        let currentPermissions = {
            isActive: true   
        };
        
        var vendorId;
        var ref;
        var append_list = '';
        var placeholderImage = '';
        const roleCache = {};
        ref = database.collection('users').where("role", "==", "employee").where("id", "!=", vendorUserId);

        async function loadAllRoles() {
            try {
                // Employee roles are stored per store — collect them for EVERY
                // store this account owns so role titles resolve in the table.
                const vendorIds = await getVendorIds(vendorUserId);
                const roleSnaps = await Promise.all(vendorIds.map(vendorId =>
                    database.collection('vendor_employee_roles')
                        .where('vendorId', '==', vendorId)
                        .get()));
                roleSnaps.forEach(roleSnap => roleSnap.forEach(doc => {
                    const data = doc.data();
                    const title = data.title?.trim() || '—';
                    roleCache[doc.id] = title;
                }));
            } catch (e) {
                console.error("Failed to load roles:", e);
            }
        }

        document.addEventListener("DOMContentLoaded", async function() {      

            await loadAllRoles();

            if (authRole === 'employee') {               
                const perm = await getEmployeePermissionForTitle(vendorUserId, "All Employee");
                currentPermissions = {
                    isActive: perm.isActive ?? false
                };

                if (!currentPermissions.isActive) {
                    alert('{{ trans("lang.no_permission") }}');
                    $('#employeeTable').hide();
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
            const table = $('#employeeTable').DataTable({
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
                    const orderableColumns = ['','', 'driverName', 'email','roleTitle', '', 'createdAt',  ''];
                    const orderByField = orderableColumns[orderColumnIndex];
                    if (searchValue.length >= 3 || searchValue.length === 0) {
                        $('#data-table_processing').show();
                    }
                    try {

                        const VendorIds = await getVendorIds(vendorUserId);
                        const querySnapshot = await queryByVendorIds(ref, 'vendorID', VendorIds);
                        if (!querySnapshot || querySnapshot.empty) {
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
                            childData.roleTitle = roleCache[childData.employeePermissionId] || '—';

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
                                    (childData.email && childData.email.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.roleTitle && childData.roleTitle.toString().toLowerCase().includes(searchValue))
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
                order: [6, 'desc'],
                columnDefs: [{
                        orderable: false,
                        targets: [0,1, 4,6]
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
            var route1 = '{{ route('employees.edit', ':id') }}';
            route1 = route1.replace(':id', id);

            html.push('<td class="ec-check-col"><input type="checkbox" id="is_open_' + id + '" class="is_open ec-check" dataId="' + id + '"></td>');
            
            var driverImage = val.profilePictureURL == '' || val.profilePictureURL == null ? '<img alt="" width="100%" style="width:70px;height:70px;" src="' + placeholderImage + '" alt="image">' : '<img onerror="this.onerror=null;this.src=\'' + placeholderImage + '\'" alt="" width="100%" style="width:70px;height:70px;" src="' + val.profilePictureURL + '" alt="image">'
            html.push('<td>'+driverImage+'</td>')
            html.push('<td><a href="' + route1 + '">' + val.driverName + '</a></td>');
            html.push('<td>' + val.email + '</td>');
            var roleTitle = roleCache[val.employeePermissionId] || '—';
            html.push('<td>' + roleTitle + '</td>');
            if (val.active) {
                html.push('<td><label class="switch"><input type="checkbox" checked id="' + val.id + '" name="isActive"><span class="slider round"></span></label></td>')
            } else {
                html.push('<td><label class="switch"><input type="checkbox"  id="' + val.id + '" name="isActive"><span class="slider round"></span></label></td>')
            }
            html.push('<td>' + val.createdDate + '</td>');            

            var action = '';
            action +=  '<span class="action-btn ec-actions"><a href="' + route1 + '" class="ec-act"><i class="mdi mdi-lead-pencil"></i></a>';
            var permId = val.employeePermissionId || '';  
            var permId = val.employeePermissionId || '';
            action += '<a href="javascript:void(0)" ' +
                    'class="view-permissions text-info" ' +
                    'data-permission-id="' + permId + '" ' +
                    'data-employee-name="' + (val.driverName || "{{trans('lang.employee')}}") + '" ' +
                    'title="{{trans('lang.view_permissions')}}">' +
                    '<i class="mdi mdi-account-check"></i></a>';
           
            action += '<a id="' + val.id + '" class="do_not_delete ec-act ec-act-danger" name="employee-delete" href="javascript:void(0)"><i class="mdi mdi-delete-outline"></i></a>';
            
            action +=  '</span>';
            html.push(action);
            return html;
        }

        $("#is_active").click(function() {
            $("#employeeTable .is_open").prop('checked', $(this).prop('checked'));
        });
        $("#deleteAll").click(function() {
            if ($('#employeeTable .is_open:checked').length) {
                ecConfirm('{{trans("lang.are_you_sure_want_to_delete_selected_data")}}').then(async function (ecOk) {
 if (!ecOk) return;
                    jQuery("#data-table_processing").show();
                    $('#employeeTable .is_open:checked').each(async function() {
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

        $(document).on("click", "a[name='employee-delete']", async function(e) {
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

            //delete user from mysql
            database.collection('settings').doc("Version").get().then(function(snapshot) {
                var settingData = snapshot.data();
                if (settingData && settingData.storeUrl) {
                    var siteurl = settingData.storeUrl + "/api/delete-user";
                    var dataObject = {
                        "uuid": driverId
                    };
                    jQuery.ajax({
                        url: siteurl,
                        method: 'POST',
                        contentType: "application/json; charset=utf-8",
                        data: JSON.stringify(dataObject),
                        success: function(data) {
                            console.log('Delete user from sql success:', data);
                        },
                        error: function(error) {
                            console.log('Delete user from sql error:', error.responseJSON.message);
                        }
                    });
                }
            });
        }
        
       // ── multi-store helpers ───────────────────────────────────────────────
       // Every store this account owns (vendors.author == uid), primary pointer
       // first then title/id — employees of every store show up in one table.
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
        $(document).on("click", ".create-btn", function(e) {
            if (!vendorId) {
                alert("{{trans('lang.please_add_your_restaurant_details_before_creating_an_employee')}}");
                return;
            }

            window.location.href = "{!! route('employees.create') !!}";
        });
        $(document).on('click', '.view-permissions', async function() {
            const permissionId   = $(this).data('permission-id');
            const employeeName   = $(this).data('employee-name') || "{{trans('lang.employee')}}";

            $('#permissionsModalLabel').text(employeeName + " - {{trans('lang.permissions')}}");

            const list      = $('#permissionsList');
            const loading   = $('#permissionsLoading');
            const noPerms   = $('#noPermissions');

            list.empty().addClass('d-none');
            noPerms.addClass('d-none');
            loading.removeClass('d-none');
            $('#permissionsModal').modal('show');

            if (!permissionId || permissionId.trim() === '') {
                loading.addClass('d-none');
                noPerms.text("{{trans('lang.no_role_permissions_assigned')}}").removeClass('d-none');
                return;
            }

            try {
                const roleDoc = await database.collection('vendor_employee_roles').doc(permissionId).get();

                loading.addClass('d-none');

                if (!roleDoc.exists) {
                    noPerms.text("{{trans('lang.role_not_found')}}").removeClass('d-none');
                    return;
                }

                const roleData     = roleDoc.data();
                const permissions  = roleData.permissions || [];

                const activeTitles = permissions
                    .filter(perm => perm?.isActive === true && perm?.title)
                    .map(perm => perm.title.trim());

                if (activeTitles.length === 0) {
                    noPerms.removeClass('d-none');
                    return;
                }

                list.html('<p class="mb-0">' + activeTitles.join(', ') + '</p>');
                list.removeClass('d-none');

            } catch (err) {
                console.error("Error loading permissions:", err);
                loading.addClass('d-none');
                noPerms.text("{{trans('lang.failed_to_load_permissions')}}").removeClass('d-none');
            }
        });

    </script>

<script>
    // ── ec listing wiring (design-system port) ────────────────────────────────
    // #f_search drives the table (DataTables' own box is off in the dom string);
    // the bulk bar shows once a row is ticked, and #deleteAll keeps its old id.
    $(function () {
        var $t = $('#employeeTable');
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
