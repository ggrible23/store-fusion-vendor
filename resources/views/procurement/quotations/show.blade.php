@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">

        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ $quotation->quote_number }} @include('procurement.partials.status-badge', ['status' => $quotation->status])</h3>
                <p class="mb-0 text-muted">{{ trans('lang.quotation') }} · {{ $quotation->supplier_name }}</p>
            </div>
            <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{{ route('procurement.quotations.index') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.quotations') }}
                </a>
            </div>
        </div>

        {{-- Quotation actions --}}
        <div class="ec-actions-bar mb-3">
            @if ($quotation->status === 'pending')
                <button type="button" class="btn ec-btn-brand quote-status-btn"
                        data-url="{{ route('procurement.quotations.status', $quotation->id) }}" data-status="accepted"
                        data-confirm="Accept this quotation?">
                    <i class="mdi mdi-check"></i> {{ trans('lang.accept_quotation') }}
                </button>
                <button type="button" class="btn ec-btn-ghost quote-status-btn"
                        data-url="{{ route('procurement.quotations.status', $quotation->id) }}" data-status="rejected"
                        data-confirm="Reject this quotation?">
                    <i class="mdi mdi-close"></i> {{ trans('lang.reject_quotation') }}
                </button>
                <button type="button" class="btn ec-btn-ghost quote-status-btn"
                        data-url="{{ route('procurement.quotations.status', $quotation->id) }}" data-status="expired"
                        data-confirm="Mark this quotation as expired?">
                    <i class="mdi mdi-clock-outline"></i> {{ trans('lang.mark_expired') }}
                </button>
            @endif

            @if ($quotation->status === 'accepted' && ! $quotation->converted_po_id)
                <a href="{{ route('procurement.quotations.convert', $quotation->id) }}" class="btn ec-btn-brand">
                    <i class="mdi mdi-swap-horizontal"></i> {{ trans('lang.convert_to_purchase_order') }}
                </a>
            @endif

            @if ($quotation->converted_po_id)
                <a href="{{ route('procurement.orders.show', $quotation->converted_po_id) }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-cart-outline"></i> {{ trans('lang.purchase_order') }}
                </a>
            @endif
        </div>

        <div class="row">
            <div class="col-lg-5 mb-3">
                <div class="card ec-card ec-form-card">
                    <div class="card-header d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-domain"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.supplier_quote_for') }}</h5>
                    </div>
                    <div class="card-body">
                        <ul class="ec-meta-list">
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.supplier') }}</span>
                                <span class="ec-meta-value">
                                    @if ($quotation->supplier)
                                        <a href="{{ route('procurement.suppliers.edit', $quotation->supplier->id) }}">{{ $quotation->supplier_name }}</a>
                                    @else
                                        {{ $quotation->supplier_name }}
                                    @endif
                                </span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.quote_date') }}</span>
                                <span class="ec-meta-value">{{ $quotation->quote_date?->format('d M Y') }}</span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.valid_until') }}</span>
                                <span class="ec-meta-value">
                                    {{ $quotation->valid_until?->format('d M Y') ?: '—' }}
                                    @if ($quotation->valid_until && $quotation->valid_until->isPast())
                                        <span class="badge badge-warning py-1 px-2 ml-1">{{ trans('lang.procurement_status_expired') }}</span>
                                    @endif
                                </span>
                            </li>
                            <li>
                                <span class="ec-meta-label">{{ trans('lang.total') }}</span>
                                <span class="ec-meta-value">{{ number_format((float) $quotation->total_amount, 2) }}</span>
                            </li>
                            @if ($quotation->request)
                                <li>
                                    <span class="ec-meta-label">{{ trans('lang.procurement_requests') }}</span>
                                    <span class="ec-meta-value">
                                        <a href="{{ route('procurement.requests.index') }}">{{ $quotation->request->title }}</a>
                                    </span>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>

                <div class="card ec-card ec-form-card mt-3">
                    <div class="card-header d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-note-text-outline"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.notes') }}</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-0" style="white-space:pre-wrap">{{ $quotation->notes ?: '—' }}</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-7 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ trans('lang.quotation_items') }}</h5>
                        <span class="text-muted" style="font-size:13px">{{ $quotation->items->count() }} ×</span>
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
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($quotation->items as $item)
                                        <tr>
                                            <td>{{ $item->product_name }}</td>
                                            <td class="text-right">{{ (int) $item->quantity }}</td>
                                            <td class="text-right">{{ number_format((float) $item->unit_cost, 2) }}</td>
                                            <td class="text-right"><strong>{{ number_format((float) $item->line_total, 2) }}</strong></td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">{{ trans('lang.no_quotations_yet') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="ec-totals-bar">
                            <div class="ec-totals-row ec-totals-grand">
                                <span>{{ trans('lang.total') }}</span>
                                <strong>{{ number_format((float) $quotation->total_amount, 2) }}</strong>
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

    // ── Accept / reject / expire ────────────────────────────────────────────
    $(document).on('click', '.quote-status-btn', function () {
        var $btn = $(this);
        var url = $btn.data('url');
        var status = $btn.data('status');
        var confirmMsg = $btn.data('confirm') || '';

        ecConfirm(confirmMsg).then(function (ecOk) {
            if (!ecOk) return;

            ecProcurement.busy($btn, '{{ trans("lang.loading") }}');

            ecProcurement.ajax(url, { type: 'PATCH', data: { status: status } })
                .done(function (resp) {
                    ecProcurement.idle($btn);
                    ecProcurement.success(resp, { reload: true });
                })
                .fail(function (xhr) {
                    ecProcurement.idle($btn);

                    if ((xhr.status === 422 || xhr.status === 409) && xhr.responseJSON && xhr.responseJSON.message && !xhr.responseJSON.errors) {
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
</script>
@endsection
