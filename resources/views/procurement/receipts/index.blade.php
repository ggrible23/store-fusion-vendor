@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.stock_receipts') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.stock_receipts_desc') }}</p>
            </div>
            <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{{ route('procurement.dashboard') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.procurement_overview') }}
                </a>
                <a href="{{ route('procurement.orders.index') }}" class="btn ec-head-btn">
                    <i class="mdi mdi-cart-outline"></i> {{ trans('lang.purchase_orders') }}
                </a>
            </div>
        </div>

        @if ((int) $pendingSync > 0)
            <div class="alert alert-warning d-flex align-items-start mb-3">
                <i class="mdi mdi-alert-outline mr-2" style="font-size:18px"></i>
                <span>
                    {{ trans('lang.stock_sync_warning') }}
                    <strong>({{ (int) $pendingSync }})</strong>
                </span>
            </div>
        @endif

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
                <h5 class="mb-0">{{ trans('lang.stock_receipts') }} {{ trans('lang.list') }}</h5>
                <span id="ec-export-mount"></span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="example24"
                           class="display nowrap table table-hover ec-list-table"
                           cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <th>{{ trans('lang.receipt_number') }}</th>
                                <th>{{ trans('lang.for_purchase_order') }}</th>
                                <th>{{ trans('lang.supplier') }}</th>
                                <th>{{ trans('lang.received_at') }}</th>
                                <th class="text-right">{{ trans('lang.amount') }}</th>
                                <th>{{ trans('lang.status') }}</th>
                                <th>{{ trans('lang.received_by') }}</th>
                            </tr>
                        </thead>
                        <tbody id="append_list1">
                            @forelse ($receipts as $receipt)
                                <tr>
                                    <td>
                                        <a href="{{ route('procurement.receipts.show', $receipt->id) }}">{{ $receipt->receipt_number }}</a>
                                    </td>
                                    <td>
                                        @if ($receipt->purchaseOrder)
                                            <a href="{{ route('procurement.orders.show', $receipt->purchaseOrder->id) }}">
                                                {{ $receipt->purchaseOrder->po_number }}
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $receipt->supplier_name }}</td>
                                    <td class="text-nowrap">{{ $receipt->received_at?->format('d M Y, h:i A') }}</td>
                                    <td class="text-right">{{ number_format((float) $receipt->total_amount, 2) }}</td>
                                    <td>
                                        @if ($receipt->stock_synced)
                                            <span class="badge badge-success py-1 px-2">{{ trans('lang.stock_synced') }}</span>
                                        @else
                                            <span class="badge badge-warning py-1 px-2">{{ trans('lang.stock_sync_pending') }}</span>
                                            <button type="button"
                                                    class="ec-act retry-sync"
                                                    data-url="{{ route('procurement.receipts.sync', $receipt->id) }}"
                                                    title="{{ trans('lang.retry_stock_sync') }}">
                                                <i class="mdi mdi-sync"></i>
                                            </button>
                                        @endif
                                    </td>
                                    <td>{{ $receipt->received_by_name }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <p class="mb-0 text-muted">{{ trans('lang.no_receipts_yet') }}</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="ec-pagination">
                    {{ $receipts->links() }}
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
        if ($('#example24 tbody tr').length) {
            $('#example24').DataTable({
                initComplete: function () { $('#ec-export-mount').append($('.dt-buttons').detach()); },
                dom: "<'row align-items-center ec-dt-top'<'col-sm-6'l><'col-sm-6 ec-dt-info'i>>rtp",
                pageLength: 10,
                processing: false,
                responsive: true,
                order: [[3, 'desc']],
                columnDefs: [{ orderable: false, targets: [5] }],
                "language": datatableLang
            });
        }
    });

    // ── ec listing wiring (design-system port) ────────────────────────────────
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

    // ── Retry the Firestore stock write ──────────────────────────────────────
    $(document).on('click', '.retry-sync', function () {
        var $btn = $(this);
        var url = $btn.data('url');

        ecProcurement.busy($btn, '');

        ecProcurement.ajax(url, { type: 'POST' })
            .done(function (resp) { ecProcurement.success(resp, { reload: true }); })
            .fail(function (xhr) {
                ecProcurement.idle($btn);
                ecProcurement.handleErrors(xhr);
            });
    });
</script>
@endsection
