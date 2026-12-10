@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.suppliers') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.suppliers_desc') }}</p>
            </div>
            <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{{ route('procurement.dashboard') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.procurement_overview') }}
                </a>
                <a href="{{ route('procurement.suppliers.create') }}" class="btn ec-head-btn">
                    <i class="mdi mdi-plus"></i> {{ trans('lang.add_supplier') }}
                </a>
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
                <h5 class="mb-0">{{ trans('lang.suppliers') }} {{ trans('lang.list') }}</h5>
                <span id="ec-export-mount"></span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="example24"
                           class="display nowrap table table-hover ec-list-table"
                           cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <th>{{ trans('lang.supplier_name') }}</th>
                                <th>{{ trans('lang.contact_person') }}</th>
                                <th>{{ trans('lang.phone') }} / {{ trans('lang.email') }}</th>
                                <th>City</th>
                                <th>{{ trans('lang.payment_terms') }}</th>
                                <th>{{ trans('lang.status') }}</th>
                                <th>{{ trans('lang.orders_count') }}</th>
                                <th>{{ trans('lang.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="append_list1">
                            @forelse ($suppliers as $supplier)
                                <tr>
                                    <td>
                                        <strong>{{ $supplier->name }}</strong>
                                        @if (! $supplier->is_active)
                                            <span class="badge badge-danger py-1 px-2 ml-1">{{ trans('lang.inactive') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $supplier->contact_person ?: '—' }}</td>
                                    <td>
                                        {{ $supplier->phone ?: '—' }}
                                        @if ($supplier->email)
                                            <small class="text-muted d-block">{{ $supplier->email }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $supplier->city ?: '—' }}</td>
                                    <td>{{ $supplier->payment_terms ?: '—' }}</td>
                                    <td>
                                        @if ($supplier->is_active)
                                            <span class="badge badge-success py-2 px-3">{{ trans('lang.active') }}</span>
                                        @else
                                            <span class="badge badge-danger py-2 px-3">{{ trans('lang.inactive') }}</span>
                                        @endif
                                    </td>
                                    <td>{{ (int) $supplier->purchase_orders_count }}</td>
                                    <td>
                                        <span class="action-btn ec-actions">
                                            <a href="{{ route('procurement.suppliers.edit', $supplier->id) }}"
                                               class="ec-act" title="{{ trans('lang.edit') }}">
                                                <i class="mdi mdi-lead-pencil"></i>
                                            </a>
                                            <button type="button"
                                                    class="ec-act ec-act-danger supplier-delete"
                                                    data-url="{{ route('procurement.suppliers.destroy', $supplier->id) }}"
                                                    title="{{ trans('lang.delete') }}">
                                                <i class="mdi mdi-delete-outline"></i>
                                            </button>
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <p class="mb-3 text-muted">{{ trans('lang.no_suppliers_yet') }}</p>
                                        <a href="{{ route('procurement.suppliers.create') }}" class="btn ec-btn-brand">
                                            <i class="mdi mdi-plus"></i> {{ trans('lang.add_supplier') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="ec-pagination">
                    {{ $suppliers->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/procurement.js') . '?v=' . @filemtime(public_path('js/procurement.js')) }}"></script>
<script type="text/javascript">
    var database = firebase.firestore();
    var vendorUserId = "{{ $vendorUserId }}";
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";

    document.addEventListener("DOMContentLoaded", async function () {
        if (authRole === 'employee') {
            const perm = await getEmployeePermissionForTitle(vendorUserId, "Manage Procurement");
            if (!(perm.isActive ?? false)) {
                alert('{{ trans("lang.no_permission") }}');
                window.location.href = '{{ url("/dashboard") }}';
            }
        }
    });

    $(function () {
        // Server-rendered rows: only initialise DataTables when there is data
        // (an empty state row spans the columns and stays a plain row).
        if ($('#example24 tbody tr').length) {
            $('#example24').DataTable({
                initComplete: function () { $('#ec-export-mount').append($('.dt-buttons').detach()); },
                dom: "<'row align-items-center ec-dt-top'<'col-sm-6'l><'col-sm-6 ec-dt-info'i>>rtp",
                pageLength: 10,
                processing: false,
                responsive: true,
                order: [[0, 'asc']],
                columnDefs: [{ orderable: false, targets: [7] }],
                "language": datatableLang
            });
        }
    });

    // Delete supplier (server blocks suppliers that already have procurement history)
    $(document).on('click', '.supplier-delete', function () {
        var $btn = $(this);
        var url = $btn.data('url');

        ecConfirm('Are you sure you want to delete this supplier?').then(function (ecOk) {
            if (!ecOk) return;

            // Icon-only action button: spinner state (no room for the label).
            ecProcurement.busy($btn, '');

            ecProcurement.ajax(url, { type: 'DELETE' })
                .done(function (resp) {
                    ecProcurement.idle($btn);
                    ecProcurement.success(resp, { reload: true });
                })
                .fail(function (xhr) {
                    ecProcurement.idle($btn);

                    if (xhr.status === 409 && xhr.responseJSON && xhr.responseJSON.message) {
                        Swal.fire({
                            icon: 'error',
                            title: xhr.responseJSON.message,
                            confirmButtonColor: '#FF6839',
                            customClass: { popup: 'ec-swal' }
                        });
                        return;
                    }

                    ecProcurement.handleErrors(xhr, $('.error_top'));
                });
        });
    });
</script>

<script>
    // ── ec listing wiring (design-system port) ────────────────────────────────
    // #f_search drives the table (DataTables' own box is off in the dom string).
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
    });
</script>
@endsection
