@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">

        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">
                    {{ $receipt->receipt_number }}
                    @if ($receipt->stock_synced)
                        <span class="badge badge-success py-1 px-2">{{ trans('lang.stock_synced') }}</span>
                    @else
                        <span class="badge badge-warning py-1 px-2">{{ trans('lang.stock_sync_pending') }}</span>
                    @endif
                </h3>
                <p class="mb-0 text-muted">{{ trans('lang.stock_receipts') }} · {{ $receipt->supplier_name }}</p>
            </div>
            <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{{ route('procurement.receipts.index') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.stock_receipts') }}
                </a>
                @if (! $receipt->stock_synced)
                    <button type="button" class="btn ec-head-btn retry-sync"
                            data-url="{{ route('procurement.receipts.sync', $receipt->id) }}">
                        <i class="mdi mdi-sync"></i> {{ trans('lang.retry_stock_sync') }}
                    </button>
                @endif
            </div>
        </div>

        @if (! $receipt->stock_synced)
            <div class="alert alert-warning d-flex align-items-start mb-3">
                <i class="mdi mdi-alert-outline mr-2" style="font-size:18px"></i>
                <span>{{ trans('lang.stock_sync_warning') }}</span>
            </div>
        @endif

        <div class="row">
            <div class="col-lg-5 mb-3">
                <div class="card ec-card ec-form-card">
                    <div class="card-header d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-package-variant-closed"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.stock_receipts') }}</h5>
                    </div>
                    <div class="card-body">
                        <ul class="ec-meta-list">
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.for_purchase_order') }}</span>
                                <span class="ec-meta-value">
                                    @if ($receipt->purchaseOrder)
                                        <a href="{{ route('procurement.orders.show', $receipt->purchaseOrder->id) }}">
                                            {{ $receipt->purchaseOrder->po_number }}
                                        </a>
                                    @else
                                        —
                                    @endif
                                </span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.supplier') }}</span>
                                <span class="ec-meta-value">{{ $receipt->supplier_name }}</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.received_at') }}</span>
                                <span class="ec-meta-value">{{ $receipt->received_at?->format('d M Y, h:i A') }}</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.received_by') }}</span>
                                <span class="ec-meta-value">{{ $receipt->received_by_name ?: '—' }}</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.total') }}</span>
                                <span class="ec-meta-value">{{ number_format((float) $receipt->total_amount, 2) }}</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.status') }}</span>
                                <span class="ec-meta-value">
                                    @if ($receipt->stock_synced)
                                        <span class="badge badge-success py-1 px-2">{{ trans('lang.stock_synced') }}</span>
                                    @else
                                        <span class="badge badge-warning py-1 px-2">{{ trans('lang.stock_sync_pending') }}</span>
                                    @endif
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="card ec-card ec-form-card mt-3">
                    <div class="card-header d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-note-text-outline"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.notes') }}</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-0" style="white-space:pre-wrap">{{ $receipt->notes ?: '—' }}</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-7 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ trans('lang.items_received') }}</h5>
                        <span class="text-muted" style="font-size:13px">{{ $receipt->items->count() }} ×</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table mb-0 ec-items-table">
                                <thead>
                                    <tr>
                                        <th>{{ trans('lang.product_name') }}</th>
                                        <th class="text-right">{{ trans('lang.quantity') }}</th>
                                        <th class="text-right">{{ trans('lang.unit_cost') }}</th>
                                        <th class="text-right">{{ trans('lang.line_total') }}</th>
                                        <th>{{ trans('lang.status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($receipt->items as $item)
                                        <tr>
                                            <td>{{ $item->product_name }}</td>
                                            <td class="text-right">{{ (int) $item->quantity_received }}</td>
                                            <td class="text-right">{{ number_format((float) $item->unit_cost, 2) }}</td>
                                            <td class="text-right">
                                                <strong>{{ number_format((float) $item->quantity_received * (float) $item->unit_cost, 2) }}</strong>
                                            </td>
                                            <td>
                                                @if ($item->stock_synced)
                                                    <span class="badge badge-success py-1 px-2">{{ trans('lang.stock_synced') }}</span>
                                                @else
                                                    <span class="badge badge-warning py-1 px-2">{{ trans('lang.stock_sync_pending') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">{{ trans('lang.no_receipts_yet') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="ec-totals-bar">
                            <div class="ec-totals-row ec-totals-grand">
                                <span>{{ trans('lang.total') }}</span>
                                <strong>{{ number_format((float) $receipt->total_amount, 2) }}</strong>
                            </div>
                        </div>
                    </div>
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

    // ── Retry the Firestore stock write for this receipt ────────────────────
    $(document).on('click', '.retry-sync', function () {
        var $btn = $(this);
        var url = $btn.data('url');

        ecProcurement.busy($btn, '{{ trans("lang.loading") }}');

        ecProcurement.ajax(url, { type: 'POST' })
            .done(function (resp) { ecProcurement.success(resp, { reload: true }); })
            .fail(function (xhr) {
                ecProcurement.idle($btn);
                ecProcurement.handleErrors(xhr);
            });
    });
</script>
@endsection
