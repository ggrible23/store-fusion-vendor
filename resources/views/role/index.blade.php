@extends('layouts.app')
@section('content')
    <div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.role_plural') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.role_table_text') }}</p>
                </div>
                <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="javascript:void(0)" class="btn ec-head-btn create-btn"><i class="mdi mdi-plus"></i> {{ trans('lang.create_role') }}</a>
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
                    <h5 class="mb-0">{{ trans('lang.role_plural') }} {{ trans('lang.list') }}</h5>
                    <span id="ec-export-mount"></span>
                </div>
                <div class="card-body">

                    <div class="table-responsive">
                        <table id="roleTable" class="display nowrap table table-hover ec-list-table" cellspacing="0" width="100%">
                        <thead>
                        <tr>
                        <th>{{ trans('lang.title') }}</th>
                        <th>{{ trans('lang.actions') }}</th>
                        </tr>
                        </thead>
                        <tbody id="append_list">
                        <!-- Data will be appended here -->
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
    var vendorUserId = "{{ $vendorUserId }}";
    var vendorId = '';
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";
    let currentPermissions = {
        isActive: true   
    };
    document.addEventListener("DOMContentLoaded", async function() {      


        if (authRole === 'employee') {               
            const perm = await getEmployeePermissionForTitle(vendorUserId, "Employee Role");
            currentPermissions = {
                isActive: perm.isActive ?? false
            };

            if (!currentPermissions.isActive) {
                alert('{{ trans("lang.no_permission") }}');
                $('#roleTable').hide();
                $('.page-menu').html('<p class="text-center text-danger font-weight-bold">{{ trans("lang.no_permission") }}</p>');
                return;
            }
        }
        // Get vendor ID first
        getVendorId().then(function() {
            // Initialize DataTable after vendorId is available
            initializeDataTable();
        });

        // Redirect function
        $(document.body).on('click', '.redirecttopage', function() {
            var url = $(this).attr('data-url');
            window.location.href = url;
        });
    });

    async function getVendorId() {
        return new Promise((resolve, reject) => {
            if(authRole == 'vendor'){
                database.collection('vendors')
                    .where('author', "==", vendorUserId)
                    .get()
                    .then(function(vendorSnapshots) {
                        if (!vendorSnapshots.empty) {
                            var vendorData = vendorSnapshots.docs[0].data();
                            vendorId = vendorData.id;
                            resolve(vendorId);
                        } else {
                            console.error("Vendor not found");
                            resolve(null);
                        }
                    })
                    .catch(function(error) {
                        console.error("Error getting vendor:", error);
                        reject(error);
                    });
            }else{
                database.collection('vendors')
                    .where('id', "==", empVendorId)
                    .get()
                    .then(function(vendorSnapshots) {
                        if (!vendorSnapshots.empty) {
                            var vendorData = vendorSnapshots.docs[0].data();
                            vendorId = vendorData.id;
                            resolve(vendorId);
                        } else {
                            console.error("Vendor not found");
                            resolve(null);
                        }
                    })
                    .catch(function(error) {
                        console.error("Error getting vendor:", error);
                        reject(error);
                    });
            }
        });
    }

    function initializeDataTable() {
        const table = $('#roleTable').DataTable({
                initComplete: function () { $('#ec-export-mount').append($('.dt-buttons').detach()); },
                dom: "<'row align-items-center ec-dt-top'<'col-sm-6'l><'col-sm-6 ec-dt-info'i>>rtp",   // search lives in the filter card
            pageLength: 10,
            processing: true,
            serverSide: true,
            responsive: true,
            ajax: async function(data, callback, settings) {
                const start = data.start;
                const length = data.length;
                const searchValue = data.search.value.toLowerCase();
                const orderColumnIndex = data.order[0].column;
                const orderDirection = data.order[0].dir;
                const orderableColumns = ['title', ''];
                const orderByField = orderableColumns[orderColumnIndex];
                
                if (searchValue.length >= 3 || searchValue.length === 0) {
                    $('#data-table_processing').show();
                }
                
                try {
                    if (!vendorId) {
                        console.error("Vendor ID not found");
                        callback({
                            draw: data.draw,
                            recordsTotal: 0,
                            recordsFiltered: 0,
                            data: []
                        });
                        $('#data-table_processing').hide();
                        return;
                    }
                    
                    // Get roles for this vendor
                    let query = database.collection('vendor_employee_roles')
                        .where('vendorId', "==", vendorId);
                    
                    const querySnapshot = await query.get();
                    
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
                        let roleData = doc.data();
                        roleData.id = doc.id;
                        
                        // Search filter
                        if (searchValue) {
                            if (roleData.title && roleData.title.toString().toLowerCase().includes(searchValue)) {
                                filteredRecords.push(roleData);
                            }
                        } else {
                            filteredRecords.push(roleData);
                        }
                    }));
                    
                    // Sort records by title
                    filteredRecords.sort((a, b) => {
                        let aValue = a.title ? a.title.toString().toLowerCase() : '';
                        let bValue = b.title ? b.title.toString().toLowerCase() : '';
                        
                        if (orderDirection === 'asc') {
                            return (aValue > bValue) ? 1 : -1;
                        } else {
                            return (aValue < bValue) ? 1 : -1;
                        }
                    });
                    
                    const totalRecords = filteredRecords.length;
                    const paginatedRecords = filteredRecords.slice(start, start + length);
                    
                    const formattedRecords = await Promise.all(paginatedRecords.map(async (roleData) => {
                        return await buildHTML(roleData);
                    }));
                    
                    $('#data-table_processing').hide();
                    callback({
                        draw: data.draw,
                        recordsTotal: totalRecords,
                        recordsFiltered: totalRecords,
                        data: formattedRecords
                    });
                    
                } catch (error) {
                    console.error("Error fetching roles:", error);
                    $('#data-table_processing').hide();
                    callback({
                        draw: data.draw,
                        recordsTotal: 0,
                        recordsFiltered: 0,
                        data: []
                    });
                }
            },
            order: [[0, 'asc']], // Default sort by title ascending
            columnDefs: [{
                orderable: false,
                targets: [1] // Make actions column not orderable
            }],
            "language": datatableLang
        });
    }

    async function buildHTML(val) {
        var html = [];
        var id = val.id;
        
        // Edit route
        var editRoute = '{{ route('role.edit', ':id') }}';
        editRoute = editRoute.replace(':id', id);
        
        // Title column with link to edit
        html.push('<td><a href="' + editRoute + '">' + (val.title || 'Untitled Role') + '</a></td>');
        
        // Actions column
        var actions = '';
        actions += '<span class="action-btn ec-actions">';
        actions += '<a href="' + editRoute + '" title="{{ trans("lang.edit") }}" class="mr-2 ec-act"><i class="mdi mdi-lead-pencil"></i></a>';
       
        actions += '<a id="' + val.id + '" class="do_not_delete ec-act ec-act-danger" name="role-delete" href="javascript:void(0)" title="{{ trans("lang.delete") }}"><i class="mdi mdi-delete-outline"></i></a>';
        
        actions += '</span>';
        
        html.push(actions);
        
        return html;
    }

    // Delete single role
    $(document).on("click", "a[name='role-delete']", async function(e) {
        e.preventDefault();
        var id = this.id;
        ecConfirm('{{ trans("lang.are_you_sure_want_to_delete_this_record") }}').then(async function (ecOk) {
 if (!ecOk) return;
            try {
                await database.collection('vendor_employee_roles').doc(id).delete();
                alert('{{ trans("lang.role_deleted_successfully") }}');
                // Reload the DataTable
                $('#roleTable').DataTable().ajax.reload();
            } catch (error) {
                console.error("Error deleting role:", error);
                alert("{{ trans('lang.error_deleting_role') }}");
            }
        });
    });
    
    $(document).on("click", ".create-btn", function(e) {
        if (!vendorId) {
            alert("{{trans('lang.please_add_your_restaurant_details_before_creating_an_employee_role')}}");
            return;
        }

        window.location.href = "{{ route('role.create') }}";
    });

</script>

<script>
    // ── ec listing wiring (design-system port) ────────────────────────────────
    // #f_search drives the table (DataTables' own box is off in the dom string);
    // the bulk bar shows once a row is ticked, and #deleteAll keeps its old id.
    $(function () {
        var $t = $('#roleTable');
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