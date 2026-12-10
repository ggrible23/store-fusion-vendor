@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">

        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.procurement') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.procurement_desc') }}</p>
            </div>
            <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{{ route('procurement.reports') }}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-chart-box-outline"></i> {{ trans('lang.procurement_reports') }}
                </a>
                <a href="{{ route('procurement.suppliers.create') }}" class="btn ec-head-btn">
                    <i class="mdi mdi-plus"></i> {{ trans('lang.add_supplier') }}
                </a>
                <a href="{{ route('procurement.orders.create') }}" class="btn ec-btn-brand">
                    <i class="mdi mdi-cart-plus"></i> {{ trans('lang.create_purchase_order') }}
                </a>
            </div>
        </div>

        {{-- KPI tiles — 4 per row --}}
        <div class="row ec-kpi-row mb-1">
            <div class="col-xl-3 col-md-6 mb-3">
                <a href="{{ route('procurement.orders.index') }}" class="ec-kpi kpi-brand">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-cart-outline"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.kpi_total_orders') }}</span>
                    </div>
                    <div class="ec-kpi-value">{{ number_format((int) $stats['total_orders']) }}</div>
                </a>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="ec-kpi kpi-blue">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-cash-multiple"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.kpi_open_value') }}</span>
                    </div>
                    <div class="ec-kpi-value ec-kpi-money">{{ number_format((float) $stats['open_value'], 2) }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="ec-kpi kpi-green">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-calendar-month"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.kpi_monthly_spend') }}</span>
                    </div>
                    <div class="ec-kpi-value ec-kpi-money">{{ number_format((float) $stats['month_spend'], 2) }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <a href="{{ route('procurement.suppliers.index') }}" class="ec-kpi kpi-purple">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-account-multiple-outline"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.active_suppliers') }}</span>
                    </div>
                    <div class="ec-kpi-value">{{ number_format((int) $stats['active_suppliers']) }}</div>
                </a>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <a href="{{ route('procurement.orders.index', ['status' => 'pending']) }}" class="ec-kpi kpi-amber">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-clock-outline"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.awaiting_approval') }}</span>
                    </div>
                    <div class="ec-kpi-value">{{ number_format((int) $stats['awaiting_approval']) }}</div>
                </a>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <a href="{{ route('procurement.orders.index') }}" class="ec-kpi kpi-cyan">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-truck-outline"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.awaiting_stock') }}</span>
                    </div>
                    <div class="ec-kpi-value">{{ number_format((int) $stats['to_receive']) }}</div>
                </a>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <a href="{{ route('procurement.requests.index') }}" class="ec-kpi kpi-rose">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-clipboard-text-outline"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.pending_requests_kpi') }}</span>
                    </div>
                    <div class="ec-kpi-value">{{ number_format((int) $stats['pending_requests']) }}</div>
                </a>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <a href="{{ route('procurement.quotations.index') }}" class="ec-kpi kpi-indigo">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-format-quote"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.pending_quotations_kpi') }}</span>
                    </div>
                    <div class="ec-kpi-value">{{ number_format((int) $stats['pending_quotations']) }}</div>
                </a>
            </div>
        </div>

        {{-- Recent purchase orders + recent activity --}}
        <div class="row">
            <div class="col-lg-7 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ trans('lang.recent_purchase_orders') }}</h5>
                        <a class="ec-link-btn" href="{{ route('procurement.orders.index') }}">
                            {{ trans('lang.view_all') }} <i class="mdi mdi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        @if ($recentOrders->isEmpty())
                            <p class="text-center text-muted py-4 mb-0">{{ trans('lang.no_orders_yet') }}</p>
                        @else
                            <div class="table-responsive">
                                <table class="table mb-0 ec-recent-table">
                                    <thead>
                                        <tr>
                                            <th>{{ trans('lang.po_number') }}</th>
                                            <th>{{ trans('lang.supplier') }}</th>
                                            <th>{{ trans('lang.status') }}</th>
                                            <th class="text-right">{{ trans('lang.amount') }}</th>
                                            <th>{{ trans('lang.date') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($recentOrders as $order)
                                            <tr>
                                                <td><a href="{{ route('procurement.orders.show', $order->id) }}">{{ $order->po_number }}</a></td>
                                                <td>{{ $order->supplier_name }}</td>
                                                <td>@include('procurement.partials.status-badge', ['status' => $order->status])</td>
                                                <td class="text-right">{{ number_format((float) $order->total_amount, 2) }}</td>
                                                <td class="text-nowrap">{{ $order->created_at?->format('d M Y') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-5 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ trans('lang.recent_activity') }}</h5>
                        <a class="ec-link-btn" href="{{ route('procurement.reports') }}">
                            {{ trans('lang.view_all') }} <i class="mdi mdi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        @if ($recentTransactions->isEmpty())
                            <p class="text-center text-muted py-4 mb-0">{{ trans('lang.no_transactions') }}</p>
                        @else
                            <div class="table-responsive">
                                <table class="table mb-0 ec-recent-table">
                                    <thead>
                                        <tr>
                                            <th>{{ trans('lang.transaction_type') }}</th>
                                            <th>{{ trans('lang.reference') }}</th>
                                            <th class="text-right">{{ trans('lang.amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($recentTransactions as $txn)
                                            @php
                                                $txnKey = 'lang.txn_' . $txn->type;
                                                $txnLabel = \Illuminate\Support\Facades\Lang::has($txnKey)
                                                    ? trans($txnKey)
                                                    : ucwords(str_replace('_', ' ', (string) $txn->type));
                                            @endphp
                                            <tr>
                                                <td>
                                                    {{ $txnLabel }}
                                                    <small class="text-muted d-block">{{ $txn->user_name }} · {{ $txn->created_at?->diffForHumans() }}</small>
                                                </td>
                                                <td class="text-nowrap">{{ $txn->reference_number }}</td>
                                                <td class="text-right">{{ number_format((float) $txn->amount, 2) }}</td>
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

        {{-- Status breakdown across every purchase order --}}
        <div class="row">
            <div class="col-12 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ trans('lang.status_breakdown') }}</h5>
                        <a class="ec-link-btn" href="{{ route('procurement.reports') }}">
                            {{ trans('lang.view_all') }} <i class="mdi mdi-arrow-right"></i>
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table mb-0 ec-recent-table">
                                <thead>
                                    <tr>
                                        <th>{{ trans('lang.status') }}</th>
                                        <th class="text-right">{{ trans('lang.orders_count') }}</th>
                                        <th class="text-right">{{ trans('lang.amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($statusCounts as $status => $count)
                                        <tr>
                                            <td>@include('procurement.partials.status-badge', ['status' => $status, 'count' => $count])</td>
                                            <td class="text-right">{{ number_format((int) $count) }}</td>
                                            <td class="text-right">{{ number_format((float) ($statusAmounts[$status] ?? 0), 2) }}</td>
                                        </tr>
                                    @endforeach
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
</script>
@endsection
