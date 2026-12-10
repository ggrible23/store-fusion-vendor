@extends('layouts.app')

@php
    $actionUrl = route('procurement.quotations.store');
    $submitLabel = trans('lang.record_quotation');
    $seedItems = [];

    if ($procurementRequest) {
        $seedItems = [[
            'product_id'   => $procurementRequest->product_id,
            'variant_id'   => null,
            'product_name' => $procurementRequest->product_name ?: $procurementRequest->title,
            'quantity'     => $procurementRequest->quantity,
            'unit_cost'    => 0,
            'tax_rate'     => 0,
        ]];
    }
@endphp

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.record_quotation') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.quote_create_desc') }}</p>
            </div>
            <a href="{!! route('procurement.quotations.index') !!}" class="btn ec-btn-ghost">
                <i class="mdi mdi-arrow-left"></i> {{ trans('lang.quotations') }}
            </a>
        </div>

        <div class="error_top"></div>

        <div class="card ec-card ec-form-card mb-3">
            <div class="card-header d-flex align-items-center">
                <span class="ec-filter-badge"><i class="mdi mdi-format-quote"></i></span>
                <h5 class="mb-0 ml-2">{{ trans('lang.quotation') }}</h5>
            </div>
            <div class="card-body">
                @if ($procurementRequest)
                    <div class="alert alert-info py-2 px-3 mb-3 d-inline-flex align-items-center">
                        <i class="mdi mdi-link-variant mr-2"></i>
                        For request: <strong class="ml-1">{{ $procurementRequest->title }}</strong>
                    </div>
                @endif

                <div class="row">
                    <div class="col-lg-4 col-md-6 mb-3">
                        <label class="ec-form-label" for="q_supplier">{{ trans('lang.supplier') }}</label>
                        <div class="ec-fcol">
                            <select id="q_supplier" class="form-control">
                                <option value="">{{ trans('lang.select_supplier') }}</option>
                                @foreach ($suppliers as $supplierOption)
                                    <option value="{{ $supplierOption->id }}"
                                            @selected((string) $supplierOption->id === (string) ($procurementRequest?->supplier_id ?? null))>
                                        {{ $supplierOption->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6 mb-3">
                        <label class="ec-form-label" for="q_quote_date">{{ trans('lang.quote_date') }}</label>
                        <div class="ec-fcol">
                            <input type="date" id="q_quote_date" class="form-control" value="{{ now()->format('Y-m-d') }}">
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6 mb-3">
                        <label class="ec-form-label" for="q_valid_until">{{ trans('lang.valid_until') }}</label>
                        <div class="ec-fcol">
                            <input type="date" id="q_valid_until" class="form-control">
                            <div class="ec-form-help">{{ trans('lang.optional') }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card ec-card ec-form-card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
                <div class="d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-format-list-numbered"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.quotation_items') }}</h5>
                </div>
                <button type="button" class="btn ec-btn-ghost" id="ec_add_item">
                    <i class="mdi mdi-plus"></i> {{ trans('lang.add_item') }}
                </button>
            </div>
            <div class="card-body">
                <datalist id="ec_product_list"></datalist>

                <div class="table-responsive">
                    <table class="table mb-0 ec-items-table">
                        <thead>
                            <tr>
                                <th>{{ trans('lang.product_name') }}</th>
                                <th>{{ trans('lang.quantity') }}</th>
                                <th>{{ trans('lang.unit_cost') }}</th>
                                <th class="text-right">{{ trans('lang.line_total') }}</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="quote_rows"></tbody>
                    </table>
                </div>

                <p class="ec-form-help mt-2 mb-0">{{ trans('lang.manual_item_hint') }}</p>

                <div class="ec-totals-bar">
                    <div class="ec-totals-row ec-totals-grand">
                        <span>{{ trans('lang.total') }}</span>
                        <strong id="sum_total">0.00</strong>
                    </div>
                </div>
            </div>

            <div class="card-body border-top">
                <label class="ec-form-label" for="q_notes">{{ trans('lang.notes') }}</label>
                <textarea rows="3" id="q_notes" class="form-control">{{ $procurementRequest?->description ?? '' }}</textarea>
            </div>

            <div class="ec-form-actions">
                <button type="button" class="btn ec-btn-brand save_quote_btn">{{ $submitLabel }}</button>
                <a href="{{ route('procurement.quotations.index') }}" class="btn ec-btn-ghost">{{ trans('lang.cancel') }}</a>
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

    var ecActionUrl = @json($actionUrl);
    var ecMethod = 'POST';
    var ecSeedItems = @json($seedItems);
    var ecRequestId = @json($procurementRequest?->id ?? null);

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
        var quoteManager = ecProcurement.lineItems({
            tbody: '#quote_rows',
            tax: false,
            discount: false,
            total: '#sum_total',
            placeholderName: @json(trans('lang.product_search_placeholder')),
            removeLabel: @json(trans('lang.remove_item'))
        });

        $('#ec_add_item').on('click', function () {
            var $row = quoteManager.add({ quantity: 1 });
            $row.find('.ec-li-name').trigger('focus');
        });

        if (ecSeedItems && ecSeedItems.length) {
            quoteManager.seed(ecSeedItems);
        } else {
            quoteManager.add({ quantity: 1 });
        }

        ecProcurement.lineForm({
            submit: '.save_quote_btn',
            actionUrl: ecActionUrl,
            method: ecMethod,
            manager: quoteManager,
            errorBox: '.error_top',
            labels: {
                items: 'Add at least one quoted item.',
                incomplete: 'Enter a name for every line item.',
                loading: @json(trans('lang.loading'))
            },
            validate: function () {
                if (!$('#q_supplier').val()) return 'Please select a supplier.';
                if (!$('#q_quote_date').val()) return 'Enter the quote date.';
                return null;
            },
            fields: function () {
                return {
                    supplier_id: $('#q_supplier').val() || null,
                    request_id: ecRequestId,
                    quote_date: $('#q_quote_date').val(),
                    valid_until: $('#q_valid_until').val() || '',
                    notes: $('#q_notes').val()
                };
            }
        });
    });
</script>
@endsection
