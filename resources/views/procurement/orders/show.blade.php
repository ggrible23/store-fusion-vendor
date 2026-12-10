@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">

        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ $order->po_number }} @include('procurement.partials.status-badge', ['status' => $order->status])</h3>
                <p class="mb-0 text-muted">{{ trans('lang.purchase_order') }} · {{ $order->supplier_name }}</p>
            </div>
            <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{{ route('procurement.orders.index') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.purchase_orders') }}
                </a>
                <a href="{{ route('procurement.reports') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-chart-box-outline"></i> {{ trans('lang.procurement_reports') }}
                </a>
            </div>
        </div>

        @if (! $order->isEditable() && ! in_array($order->status, ['completed', 'cancelled'], true))
            <div class="alert alert-info d-flex align-items-start">
                <i class="mdi mdi-information-outline mr-2" style="font-size:18px"></i>
                <span>{{ trans('lang.edit_locked_hint') }}</span>
            </div>
        @endif

        {{-- Status actions --}}
        <div class="ec-actions-bar mb-3" id="po_actions">
            @if ($order->status === 'pending')
                <button type="button" class="btn ec-btn-brand po-status-btn"
                        data-url="{{ route('procurement.orders.status', $order->id) }}" data-status="approved">
                    <i class="mdi mdi-check"></i> {{ trans('lang.approve_po') }}
                </button>
            @endif

            @if ($order->status === 'approved')
                <button type="button" class="btn ec-btn-brand po-status-btn"
                        data-url="{{ route('procurement.orders.status', $order->id) }}" data-status="ordered">
                    <i class="mdi mdi-truck-fast-outline"></i> {{ trans('lang.mark_ordered') }}
                </button>
            @endif

            @if (in_array($order->status, ['ordered', 'partially_received'], true))
                <button type="button" class="btn ec-btn-brand" data-toggle="modal" data-target="#receiveModal">
                    <i class="mdi mdi-package-down"></i> {{ trans('lang.receive_stock') }}
                </button>
            @endif

            @if ($order->isEditable())
                <a href="{{ route('procurement.orders.edit', $order->id) }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-lead-pencil"></i> {{ trans('lang.edit') }}
                </a>
            @endif

            @if (in_array($order->status, ['pending', 'approved', 'ordered'], true))
                <button type="button" class="btn ec-btn-ghost po-status-btn"
                        data-url="{{ route('procurement.orders.status', $order->id) }}" data-status="cancelled"
                        data-confirm="{{ trans('lang.cancel_po_confirm') }}">
                    <i class="mdi mdi-close-circle-outline"></i> {{ trans('lang.cancel_purchase_order') }}
                </button>
            @endif

            @if (in_array($order->status, ['pending', 'cancelled'], true))
                <button type="button" class="btn ec-btn-ghost po-delete"
                        data-url="{{ route('procurement.orders.destroy', $order->id) }}">
                    <i class="mdi mdi-delete-outline"></i> {{ trans('lang.delete') }}
                </button>
            @endif
        </div>

        {{-- Supplier + timeline --}}
        <div class="row">
            <div class="col-lg-5 mb-3">
                <div class="card ec-card ec-form-card">
                    <div class="card-header d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-domain"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.supplier_details') }}</h5>
                    </div>
                    <div class="card-body">
                        <ul class="ec-meta-list">
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.supplier') }}</span>
                                <span class="ec-meta-value">
                                    @if ($order->supplier)
                                        <a href="{{ route('procurement.suppliers.edit', $order->supplier->id) }}">{{ $order->supplier_name }}</a>
                                    @else
                                        {{ $order->supplier_name }}
                                    @endif
                                </span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.contact_person') }}</span>
                                <span class="ec-meta-value">{{ $order->supplier?->contact_person ?: '—' }}</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.phone') }}</span>
                                <span class="ec-meta-value">{{ $order->supplier?->phone ?: '—' }}</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.email') }}</span>
                                <span class="ec-meta-value">{{ $order->supplier?->email ?: '—' }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-7 mb-3">
                <div class="card ec-card ec-form-card">
                    <div class="card-header d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-history"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.status_history') }}</h5>
                    </div>
                    <div class="card-body">
                        <ul class="ec-meta-list">
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.expected_delivery') }}</span>
                                <span class="ec-meta-value">{{ $order->expected_date?->format('d M Y') ?: '—' }}</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.created') }}</span>
                                <span class="ec-meta-value">{{ $order->created_at?->format('d M Y, h:i A') }}</span>
                            </li>
                            @if ($order->approved_at)
                                <li>
                                    <span class="ec-meta-label">{{ trans('lang.approved_at') }}</span>
                                    <span class="ec-meta-value">{{ $order->approved_at->format('d M Y, h:i A') }}</span>
                                </li>
                            @endif
                            @if ($order->ordered_at)
                                <li>
                                    <span class="ec-meta-label">{{ trans('lang.ordered_at') }}</span>
                                    <span class="ec-meta-value">{{ $order->ordered_at->format('d M Y, h:i A') }}</span>
                                </li>
                            @endif
                            @if ($order->completed_at)
                                <li>
                                    <span class="ec-meta-label">{{ trans('lang.completed_at') }}</span>
                                    <span class="ec-meta-value">{{ $order->completed_at->format('d M Y, h:i A') }}</span>
                                </li>
                            @endif
                            @if ($order->cancelled_at)
                                <li>
                                    <span class="ec-meta-label">{{ trans('lang.cancelled_at') }}</span>
                                    <span class="ec-meta-value">{{ $order->cancelled_at->format('d M Y, h:i A') }}</span>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- Line items + totals --}}
        <div class="row">
            <div class="col-lg-8 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ trans('lang.order_items') }}</h5>
                        <span class="text-muted" style="font-size:13px">{{ $order->items->count() }} ×</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table mb-0 ec-items-table">
                                <thead>
                                    <tr>
                                        <th>{{ trans('lang.product_name') }}</th>
                                        <th class="text-right">{{ trans('lang.ordered_quantity') }}</th>
                                        <th class="text-right">{{ trans('lang.received_quantity') }}</th>
                                        <th class="text-right">{{ trans('lang.remaining_quantity') }}</th>
                                        <th class="text-right">{{ trans('lang.unit_cost') }}</th>
                                        <th class="text-right">{{ trans('lang.line_total') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($order->items as $item)
                                        <tr>
                                            <td>
                                                {{ $item->product_name }}
                                                @if (! $item->product_id)
                                                    <small class="text-muted d-block">{{ trans('lang.manual_item_hint') }}</small>
                                                @endif
                                            </td>
                                            <td class="text-right">{{ (int) $item->quantity }}</td>
                                            <td class="text-right">{{ (int) $item->received_quantity }}</td>
                                            <td class="text-right">{{ max(0, (int) $item->quantity - (int) $item->received_quantity) }}</td>
                                            <td class="text-right">{{ number_format((float) $item->unit_cost, 2) }}</td>
                                            <td class="text-right"><strong>{{ number_format((float) $item->line_total, 2) }}</strong></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">{{ trans('lang.items_required') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="ec-totals-bar">
                            <div class="ec-totals-row">
                                <span>{{ trans('lang.subtotal') }}</span>
                                <strong id="sum_subtotal">{{ number_format((float) $order->subtotal, 2) }}</strong>
                            </div>
                            <div class="ec-totals-row">
                                <span>{{ trans('lang.tax_amount') }}</span>
                                <strong>{{ number_format((float) $order->tax_amount, 2) }}</strong>
                            </div>
                            <div class="ec-totals-row">
                                <span>{{ trans('lang.discount_amount') }}</span>
                                <strong>{{ number_format((float) $order->discount_amount, 2) }}</strong>
                            </div>
                            <div class="ec-totals-row ec-totals-grand">
                                <span>{{ trans('lang.total') }}</span>
                                <strong>{{ number_format((float) $order->total_amount, 2) }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 mb-3">
                <div class="card ec-card ec-form-card">
                    <div class="card-header d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-note-text-outline"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.po_notes') }}</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-0" style="white-space:pre-wrap">{{ $order->notes ?: '—' }}</p>
                    </div>
                </div>

                <div class="card ec-card ec-form-card mt-3">
                    <div class="card-header d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-information-outline"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.procurement_overview') }}</h5>
                    </div>
                    <div class="card-body">
                        <ul class="ec-meta-list">
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.status') }}</span>
                                <span class="ec-meta-value">@include('procurement.partials.status-badge', ['status' => $order->status])</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">Created By</span>
                                <span class="ec-meta-value">{{ $order->created_by_name ?: '—' }}</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.total') }}</span>
                                <span class="ec-meta-value">{{ number_format((float) $order->total_amount, 2) }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        {{-- Stock receipts against this PO --}}
        <div class="row">
            <div class="col-12 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ trans('lang.receipts_for_po') }}</h5>
                        @if (in_array($order->status, ['ordered', 'partially_received'], true))
                            <button type="button" class="btn ec-btn-ghost" data-toggle="modal" data-target="#receiveModal">
                                <i class="mdi mdi-plus"></i> {{ trans('lang.receive_stock') }}
                            </button>
                        @endif
                    </div>
                    <div class="card-body">
                        @if ($order->receipts->isEmpty())
                            <p class="text-center text-muted py-4 mb-0">{{ trans('lang.no_receipts_for_po') }}</p>
                        @else
                            <div class="table-responsive">
                                <table class="table mb-0 table-hover ec-recent-table">
                                    <thead>
                                        <tr>
                                            <th>{{ trans('lang.receipt_number') }}</th>
                                            <th>{{ trans('lang.received_at') }}</th>
                                            <th class="text-right">{{ trans('lang.amount') }}</th>
                                            <th>{{ trans('lang.status') }}</th>
                                            <th>{{ trans('lang.received_by') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($order->receipts as $receipt)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('procurement.receipts.show', $receipt->id) }}">
                                                        {{ $receipt->receipt_number }}
                                                    </a>
                                                </td>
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
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Receive stock modal --}}
        <div class="modal fade" id="receiveModal" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ trans('lang.receive_items_title') }}</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted">{{ trans('lang.receive_items_desc') }}</p>

                        <div class="error_top" id="receive_errors" style="display:none"></div>

                        <div class="table-responsive">
                            <table class="table ec-receive-table">
                                <thead>
                                    <tr>
                                        <th>{{ trans('lang.product_name') }}</th>
                                        <th class="text-right">{{ trans('lang.ordered_quantity') }}</th>
                                        <th class="text-right">{{ trans('lang.received_quantity') }}</th>
                                        <th class="text-right">{{ trans('lang.remaining_quantity') }}</th>
                                        <th class="text-right">{{ trans('lang.quantity') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="receive_rows">
                                    @foreach ($order->items as $item)
                                        @php $remaining = max(0, (int) $item->quantity - (int) $item->received_quantity); @endphp
                                        @if ($remaining > 0)
                                            <tr data-item-id="{{ $item->id }}">
                                                <td>{{ $item->product_name }}</td>
                                                <td class="text-right">{{ (int) $item->quantity }}</td>
                                                <td class="text-right">{{ (int) $item->received_quantity }}</td>
                                                <td class="text-right"><strong>{{ $remaining }}</strong></td>
                                                <td class="ec-receive-qty text-right">
                                                    <input type="number" class="form-control form-control-sm"
                                                           name="qty[{{ $item->id }}]" min="0" max="{{ $remaining }}"
                                                           step="1" value="0" data-max="{{ $remaining }}">
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="form-group mb-0">
                            <label class="ec-form-label" for="receive_notes">{{ trans('lang.notes') }}</label>
                            <input type="text" id="receive_notes" class="form-control" autocomplete="off">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn ec-btn-ghost" data-dismiss="modal">{{ trans('lang.cancel') }}</button>
                        <button type="button" class="btn ec-btn-brand" id="receive_submit">
                            {{ trans('lang.receive_submit') }}
                        </button>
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

    var ecOrderId = {{ (int) $order->id }};
    var ecStatusUrl = @json(route('procurement.orders.status', $order->id));
    var ecDeleteUrl = @json(route('procurement.orders.destroy', $order->id));
    var ecReceiptUrl = @json(route('procurement.receipts.store'));

    function ecEscapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    document.addEventListener("DOMContentLoaded", async function () {
        // A finished order has no actions left: don't render an empty toolbar.
        if (!$('#po_actions').children().length) $('#po_actions').hide();

        if (authRole === 'employee') {
            const perm = await getEmployeePermissionForTitle(vendorUserId, "Manage Procurement");
            if (!(perm.isActive ?? false)) {
                alert('{{ trans("lang.no_permission") }}');
                window.location.href = '{{ url("/dashboard") }}';
            }
        }
    });

    // ── Status transitions (approve / mark ordered / cancel) ────────────────
    $(document).on('click', '.po-status-btn', function () {
        var $btn = $(this);
        var status = $btn.data('status');
        var confirmMsg = $btn.data('confirm') || '';

        var run = function () {
            ecProcurement.busy($btn, '{{ trans("lang.loading") }}');

            ecProcurement.ajax(ecStatusUrl, { type: 'PATCH', data: { status: status } })
                .done(function (resp) {
                    ecProcurement.idle($btn);
                    ecProcurement.success(resp, { reload: true });
                })
                .fail(function (xhr) {
                    ecProcurement.idle($btn);
                    ecProcurement.handleErrors(xhr);
                });
        };

        if (confirmMsg) {
            ecConfirm(confirmMsg).then(function (ecOk) { if (ecOk) run(); });
        } else {
            run();
        }
    });

    // ── Delete purchase order ───────────────────────────────────────────────
    $(document).on('click', '.po-delete', function () {
        var $btn = $(this);

        ecConfirm(@json(trans('lang.po_delete_confirm'))).then(function (ecOk) {
            if (!ecOk) return;

            ecProcurement.busy($btn, '{{ trans("lang.loading") }}');

            ecProcurement.ajax(ecDeleteUrl, { type: 'DELETE' })
                .done(function (resp) {
                    ecProcurement.success(resp, { redirect: false, onDone: function () {
                        window.location.href = @json(route('procurement.orders.index'));
                    } });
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

                    ecProcurement.handleErrors(xhr);
                });
        });
    });

    // ── Retry the Firestore stock write for a partially-synced receipt ──────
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

    // ── Receive stock ───────────────────────────────────────────────────────
    $(function () {
        $('#receive_submit').on('click', function () {
            var $btn = $(this);
            var $errors = $('#receive_errors');
            var items = [];

            ecProcurement.clearErrors($errors);

            $('#receive_rows tr').each(function () {
                var quantity = parseFloat($(this).find('.ec-receive-qty input').val() || 0);
                if (quantity > 0) {
                    items.push({
                        purchase_order_item_id: $(this).data('item-id'),
                        quantity: Math.round(quantity)
                    });
                }
            });

            if (!items.length) {
                ecProcurement.showError('{{ trans("lang.nothing_to_receive") }}', $errors);
                return;
            }

            var payload = {
                purchase_order_id: ecOrderId,
                items: items,
                notes: $('#receive_notes').val()
            };

            ecProcurement.busy($btn, '{{ trans("lang.loading") }}');

            ecProcurement.ajax(ecReceiptUrl, { type: 'POST', data: payload })
                .done(function (resp) {
                    ecProcurement.idle($btn);

                    var goToOrder = function () {
                        if (resp.redirect) window.location.href = resp.redirect;
                        else window.location.reload();
                    };

                    if (resp.warnings && resp.warnings.length) {
                        Swal.fire({
                            icon: 'warning',
                            title: resp.message || '{{ trans("lang.stock_sync_warning") }}',
                            html: resp.warnings.map(ecEscapeHtml).join('<br>'),
                            confirmButtonColor: '#FF6839',
                            customClass: { popup: 'ec-swal' }
                        }).then(goToOrder, goToOrder);
                    } else {
                        ecProcurement.success(resp, {});
                    }
                })
                .fail(function (xhr) {
                    ecProcurement.idle($btn);
                    ecProcurement.handleErrors(xhr, $errors);
                });
        });
    });
</script>
@endsection
