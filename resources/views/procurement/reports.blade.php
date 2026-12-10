@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page">
    <div class="container-fluid">

        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.procurement_reports') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.reports_desc') }}</p>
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

        {{-- Date / supplier filters (GET) --}}
        <div class="card ec-card ec-filter-card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
                <div class="d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-filter-variant"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.date_range') }}</h5>
                </div>
                <div class="ec-filter-actions">
                    <a href="{{ route('procurement.reports') }}" class="btn ec-btn-ghost">
                        <i class="mdi mdi-refresh"></i> {{ trans('lang.reset') }}
                    </a>
                </div>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('procurement.reports') }}" class="ec-report-filter">
                    <div class="row ec-filter-row">
                        <div class="col-lg-3 col-md-6 mb-2">
                            <label class="ec-filter-label" for="f_from">{{ trans('lang.from_date') }}</label>
                            <input type="date" id="f_from" name="from" class="form-control" value="{{ $from }}">
                        </div>
                        <div class="col-lg-3 col-md-6 mb-2">
                            <label class="ec-filter-label" for="f_to">{{ trans('lang.to_date') }}</label>
                            <input type="date" id="f_to" name="to" class="form-control" value="{{ $to }}">
                        </div>
                        <div class="col-lg-3 col-md-6 mb-2">
                            <label class="ec-filter-label" for="f_supplier">{{ trans('lang.supplier') }}</label>
                            <select id="f_supplier" name="supplier_id" class="form-control">
                                <option value="">{{ trans('lang.all_suppliers') }}</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected((string) $supplier->id === (string) $supplierId)>
                                        {{ $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-3 col-md-6 mb-2 d-flex align-items-center ec-report-filter-actions" style="gap:8px">
                            <button type="submit" class="btn ec-btn-brand">
                                <i class="mdi mdi-magnify"></i> {{ trans('lang.apply_filters') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        {{-- Summary KPIs for the selected period --}}
        <div class="row ec-kpi-row mb-1">
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="ec-kpi kpi-brand">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-cart-outline"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.orders_count') }}</span>
                    </div>
                    <div class="ec-kpi-value">{{ number_format((int) ($summary['orders'] ?? 0)) }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="ec-kpi kpi-blue">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-cash-multiple"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.order_value') }}</span>
                    </div>
                    <div class="ec-kpi-value ec-kpi-money">{{ number_format((float) ($summary['ordered_value'] ?? 0), 2) }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="ec-kpi kpi-green">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-truck-check-outline"></i></span>
                        <span class="ec-kpi-label">{{ trans('lang.received_value') }}</span>
                    </div>
                    <div class="ec-kpi-value ec-kpi-money">{{ number_format((float) ($summary['received_value'] ?? 0), 2) }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="ec-kpi kpi-purple">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-check-circle-outline"></i></span>
                        <span class="ec-kpi-label">Completed Orders</span>
                    </div>
                    <div class="ec-kpi-value">{{ number_format((int) ($summary['completed'] ?? 0)) }}</div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6 mb-3">
                <div class="ec-kpi kpi-rose">
                    <div class="ec-kpi-head">
                        <span class="ec-kpi-icon"><i class="mdi mdi-close-circle-outline"></i></span>
                        <span class="ec-kpi-label">Cancelled Orders</span>
                    </div>
                    <div class="ec-kpi-value">{{ number_format((int) ($summary['cancelled'] ?? 0)) }}</div>
                </div>
            </div>
        </div>

        {{-- Status breakdown + supplier spend --}}
        <div class="row">
            <div class="col-lg-6 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header">
                        <h5 class="mb-0">{{ trans('lang.status_breakdown') }}</h5>
                    </div>
                    <div class="card-body">
                        @if ($statusBreakdown->isEmpty())
                            <p class="text-center text-muted py-4 mb-0">{{ trans('lang.no_orders_yet') }}</p>
                        @else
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
                                        @foreach ($statusBreakdown as $row)
                                            <tr>
                                                <td>@include('procurement.partials.status-badge', ['status' => $row->status])</td>
                                                <td class="text-right">{{ number_format((int) $row->total) }}</td>
                                                <td class="text-right">{{ number_format((float) $row->amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-6 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header">
                        <h5 class="mb-0">{{ trans('lang.top_suppliers_by_spend') }}</h5>
                    </div>
                    <div class="card-body">
                        @if ($supplierSpend->isEmpty())
                            <p class="text-center text-muted py-4 mb-0">{{ trans('lang.no_orders_yet') }}</p>
                        @else
                            <div class="table-responsive">
                                <table class="table mb-0 ec-recent-table">
                                    <thead>
                                        <tr>
                                            <th>{{ trans('lang.supplier_spend') }}</th>
                                            <th class="text-right">{{ trans('lang.orders_count') }}</th>
                                            <th class="text-right">{{ trans('lang.amount') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($supplierSpend as $row)
                                            <tr>
                                                <td>{{ $row->supplier_name }}</td>
                                                <td class="text-right">{{ number_format((int) $row->total) }}</td>
                                                <td class="text-right">{{ number_format((float) $row->amount, 2) }}</td>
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

        {{-- Transaction ledger (server-paginated) --}}
        <div class="row">
            <div class="col-12 mb-3">
                <div class="card ec-card ec-list-card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h5 class="mb-0">{{ trans('lang.transaction_records') }}</h5>
                        <span class="text-muted" style="font-size:13px">
                            {{ $from ? \Illuminate\Support\Facades\Date::parse($from)->format('d M Y') : '—' }}
                            –
                            {{ $to ? \Illuminate\Support\Facades\Date::parse($to)->format('d M Y') : '—' }}
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table mb-0 table-hover ec-list-table">
                                <thead>
                                    <tr>
                                        <th>{{ trans('lang.date') }}</th>
                                        <th>{{ trans('lang.transaction_type') }}</th>
                                        <th>{{ trans('lang.reference') }}</th>
                                        <th>{{ trans('lang.description') }}</th>
                                        <th>{{ trans('lang.name') }}</th>
                                        <th class="text-right">{{ trans('lang.amount') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($transactions as $txn)
                                        @php
                                            $txnKey = 'lang.txn_' . $txn->type;
                                            $txnLabel = \Illuminate\Support\Facades\Lang::has($txnKey)
                                                ? trans($txnKey)
                                                : ucwords(str_replace('_', ' ', (string) $txn->type));
                                        @endphp
                                        <tr>
                                            <td class="text-nowrap">{{ $txn->created_at?->format('d M Y, h:i A') }}</td>
                                            <td>{{ $txnLabel }}</td>
                                            <td class="text-nowrap">{{ $txn->reference_number }}</td>
                                            <td>{{ $txn->description }}</td>
                                            <td>{{ $txn->user_name }}</td>
                                            <td class="text-right">{{ number_format((float) $txn->amount, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">{{ trans('lang.no_transactions_period') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="ec-pagination">
                            {{ $transactions->links() }}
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
