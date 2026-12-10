@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.purchase_orders') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.purchase_orders_desc') }}</p>
            </div>
            <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{{ route('procurement.dashboard') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.procurement_overview') }}
                </a>
                <a href="{{ route('procurement.orders.create') }}" class="btn ec-head-btn">
                    <i class="mdi mdi-plus"></i> {{ trans('lang.create_purchase_order') }}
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
                    <button type="button" class="btn ec-btn-ghost" id="f_reset" data-reset-url="{{ route('procurement.orders.index') }}">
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
                        <label class="ec-filter-label" for="f_status">{{ trans('lang.status') }}</label>
                        <select id="f_status" class="form-control">
                            <option value="">{{ trans('lang.all') }}</option>
                            @foreach (array_keys($statusCounts) as $statusOption)
                                <option value="{{ $statusOption }}" @selected(request('status') === $statusOption)>
                                    {{ trans('lang.procurement_status_' . $statusOption) }} ({{ (int) ($statusCounts[$statusOption] ?? 0) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4 col-md-6 mb-2">
                        <label class="ec-filter-label" for="f_supplier">{{ trans('lang.supplier') }}</label>
                        <select id="f_supplier" class="form-control">
                            <option value="">{{ trans('lang.all_suppliers') }}</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card ec-card ec-list-card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0">{{ trans('lang.purchase_orders') }} {{ trans('lang.list') }}</h5>
                <span id="ec-export-mount"></span>
            </div>
            <div class="card-body">
                <div class="ec-status-chips">
                    <a class="ec-chip {{ request('status') ? '' : 'is-active' }}" href="{{ route('procurement.orders.index') }}">
                        <i class="mdi mdi-format-list-bulleted"></i> {{ trans('lang.all') }}
                        <span class="ec-chip-count">{{ number_format((int) array_sum($statusCounts)) }}</span>
                    </a>
                    @foreach ($statusCounts as $statusOption => $statusCount)
                        @if ($statusCount > 0 || request('status') === $statusOption)
                            <a class="ec-chip {{ request('status') === $statusOption ? 'is-active' : '' }}"
                               href="{{ route('procurement.orders.index', ['status' => $statusOption]) }}">
                                {{ trans('lang.procurement_status_' . $statusOption) }}
                                <span class="ec-chip-count">{{ (int) $statusCount }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>

                <div class="table-responsive">
                    <table id="example24"
                           class="display nowrap table table-hover ec-list-table"
                           cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <th>{{ trans('lang.po_number') }}</th>
                                <th>{{ trans('lang.supplier') }}</th>
                                <th>{{ trans('lang.status') }}</th>
                                <th>{{ trans('lang.expected_delivery') }}</th>
                                <th class="text-right">{{ trans('lang.amount') }}</th>
                                <th>{{ trans('lang.date') }}</th>
                                <th>{{ trans('lang.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="append_list1">
                            @forelse ($orders as $order)
                                <tr>
                                    <td>
                                        <a href="{{ route('procurement.orders.show', $order->id) }}">{{ $order->po_number }}</a>
                                    </td>
                                    <td>{{ $order->supplier_name }}</td>
                                    <td>@include('procurement.partials.status-badge', ['status' => $order->status])</td>
                                    <td class="text-nowrap">{{ $order->expected_date?->format('d M Y') ?: '—' }}</td>
                                    <td class="text-right">{{ number_format((float) $order->total_amount, 2) }}</td>
                                    <td class="text-nowrap">{{ $order->created_at?->format('d M Y') }}</td>
                                    <td>
                                        <span class="action-btn ec-actions">
                                            <a href="{{ route('procurement.orders.show', $order->id) }}"
                                               class="ec-act" title="{{ trans('lang.view') }}">
                                                <i class="mdi mdi-eye-outline"></i>
                                            </a>
                                            @if (in_array($order->status, ['pending', 'approved'], true))
                                                <a href="{{ route('procurement.orders.edit', $order->id) }}"
                                                   class="ec-act" title="{{ trans('lang.edit') }}">
                                                    <i class="mdi mdi-lead-pencil"></i>
                                                </a>
                                            @endif
                                            @if (in_array($order->status, ['pending', 'cancelled'], true))
                                                <button type="button"
                                                        class="ec-act ec-act-danger order-delete"
                                                        data-url="{{ route('procurement.orders.destroy', $order->id) }}"
                                                        title="{{ trans('lang.delete') }}">
                                                    <i class="mdi mdi-delete-outline"></i>
                                                </button>
                                            @endif
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <p class="mb-3 text-muted">{{ trans('lang.no_orders_yet') }}</p>
                                        <a href="{{ route('procurement.orders.create') }}" class="btn ec-btn-brand">
                                            <i class="mdi mdi-plus"></i> {{ trans('lang.create_purchase_order') }}
                                        </a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="ec-pagination">
                    {{ $orders->links() }}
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
    var ecListUrl = @json(route('procurement.orders.index'));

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
        // (the empty state row spans every column and stays a plain row).
        if ($('#example24 tbody tr').length) {
            $('#example24').DataTable({
                initComplete: function () { $('#ec-export-mount').append($('.dt-buttons').detach()); },
                dom: "<'row align-items-center ec-dt-top'<'col-sm-6'l><'col-sm-6 ec-dt-info'i>>rtp",
                pageLength: 10,
                processing: false,
                responsive: true,
                order: [[5, 'desc']],
                columnDefs: [{ orderable: false, targets: [6] }],
                "language": datatableLang
            });
        }

        // Status / supplier filters are server-side (query string on this route).
        function ecApplyFilters() {
            var params = [];
            var status = $('#f_status').val();
            var supplier = $('#f_supplier').val();

            if (status) params.push('status=' + encodeURIComponent(status));
            if (supplier) params.push('supplier_id=' + encodeURIComponent(supplier));

            window.location.href = ecListUrl + (params.length ? '?' + params.join('&') : '');
        }

        $('#f_status, #f_supplier').on('change', ecApplyFilters);
    });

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
            if ($('#f_status').val() || $('#f_supplier').val()) {
                window.location.href = $(this).data('reset-url');
            }
        });
    });

    // Delete purchase order (only pending / cancelled orders reach this button)
    $(document).on('click', '.order-delete', function () {
        var $btn = $(this);
        var url = $btn.data('url');

        ecConfirm(@json(trans('lang.po_delete_confirm'))).then(function (ecOk) {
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
@endsection
