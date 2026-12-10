@extends('layouts.app')

@php
    // Values the shared form renders; the script below posts them back.
    $supplierId = $order->supplier_id;
    $items = $order->items->map(fn ($item) => [
        'product_id'   => $item->product_id,
        'variant_id'   => $item->variant_id,
        'product_name' => $item->product_name,
        'quantity'     => $item->quantity,
        'unit_cost'    => $item->unit_cost,
        'tax_rate'     => $item->tax_rate,
    ])->all();
    $expectedDate = $order->expected_date?->format('Y-m-d');
    $notes = $order->notes;
    $discount = $order->discount_amount;
    $submitLabel = trans('lang.edit_purchase_order');
    $backUrl = route('procurement.orders.show', $order->id);
@endphp

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.edit_purchase_order') }} <span class="text-muted">{{ $order->po_number }}</span></h3>
                <p class="mb-0 text-muted">{{ trans('lang.po_edit_desc') }}</p>
            </div>
            <a href="{!! route('procurement.orders.show', $order->id) !!}" class="btn ec-btn-ghost">
                <i class="mdi mdi-arrow-left"></i> {{ $order->po_number }}
            </a>
        </div>

        <div class="error_top"></div>

        @include('procurement.orders._form')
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

    var ecActionUrl = @json(route('procurement.orders.update', $order->id));
    var ecMethod = 'PUT';
    var ecSeedItems = @json($items);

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
        var poManager = ecProcurement.lineItems({
            tbody: '#po_rows',
            tax: true,
            discount: true,
            placeholderName: @json(trans('lang.product_search_placeholder')),
            removeLabel: @json(trans('lang.remove_item'))
        });

        $('#ec_add_item').on('click', function () {
            var $row = poManager.add({ quantity: 1 });
            $row.find('.ec-li-name').trigger('focus');
        });

        if (ecSeedItems && ecSeedItems.length) {
            poManager.seed(ecSeedItems);
        } else {
            poManager.add({ quantity: 1 });
        }

        ecProcurement.lineForm({
            submit: '.save_order_btn',
            actionUrl: ecActionUrl,
            method: ecMethod,
            manager: poManager,
            errorBox: '.error_top',
            labels: {
                items: @json(trans('lang.items_required')),
                incomplete: 'Enter a name for every line item.',
                loading: @json(trans('lang.loading'))
            },
            validate: function () {
                if (!$('#po_supplier').val()) return 'Please select a supplier.';
                return null;
            },
            fields: function () {
                return {
                    supplier_id: $('#po_supplier').val() || null,
                    expected_date: $('#po_expected_date').val() || '',
                    notes: $('#po_notes').val(),
                    discount_amount: $('#discount_amount').val() || 0
                };
            }
        });
    });
</script>
@endsection
