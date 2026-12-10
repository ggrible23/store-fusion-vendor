@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.new_request') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.request_create_desc') }}</p>
            </div>
            <a href="{!! route('procurement.requests.index') !!}" class="btn ec-btn-ghost">
                <i class="mdi mdi-arrow-left"></i> {{ trans('lang.procurement_requests') }}
            </a>
        </div>

        <div class="error_top"></div>

        <div class="card ec-card ec-form-card mb-3">
            <div class="card-header d-flex align-items-center">
                <span class="ec-filter-badge"><i class="mdi mdi-clipboard-text-outline"></i></span>
                <h5 class="mb-0 ml-2">{{ trans('lang.new_request') }}</h5>
            </div>
            <div class="card-body">
                <datalist id="ec_product_list"></datalist>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="ec-form-label" for="f_title">{{ trans('lang.request_title') }}</label>
                        <div class="ec-fcol">
                            <input type="text" id="f_title" class="form-control" autocomplete="off">
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="ec-form-label" for="f_priority">{{ trans('lang.priority') }}</label>
                        <div class="ec-fcol">
                            <select id="f_priority" class="form-control">
                                <option value="low">{{ trans('lang.priority_low') }}</option>
                                <option value="normal" selected>{{ trans('lang.priority_normal') }}</option>
                                <option value="high">{{ trans('lang.priority_high') }}</option>
                                <option value="urgent">{{ trans('lang.priority_urgent') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="ec-form-label" for="f_product_name">{{ trans('lang.product_name') }}</label>
                        <div class="ec-fcol">
                            <input type="text" id="f_product_name" class="form-control" list="ec_product_list"
                                   autocomplete="off" placeholder="{{ trans('lang.product_search_placeholder') }}">
                            <input type="hidden" id="f_product_id" value="">
                            <div class="ec-form-help">{{ trans('lang.manual_item_hint') }}</div>
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="ec-form-label" for="f_quantity">{{ trans('lang.quantity') }}</label>
                        <div class="ec-fcol">
                            <input type="number" id="f_quantity" class="form-control" min="1" step="1" value="1">
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="ec-form-label" for="f_needed_by">{{ trans('lang.needed_by') }}</label>
                        <div class="ec-fcol">
                            <input type="date" id="f_needed_by" class="form-control">
                        </div>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="ec-form-label" for="f_supplier">{{ trans('lang.supplier') }}</label>
                        <div class="ec-fcol">
                            <select id="f_supplier" class="form-control">
                                <option value="">{{ trans('lang.select_an_option') }}</option>
                                @foreach ($suppliers as $supplierOption)
                                    <option value="{{ $supplierOption->id }}">{{ $supplierOption->name }}</option>
                                @endforeach
                            </select>
                            <div class="ec-form-help">{{ trans('lang.optional') }}</div>
                        </div>
                    </div>

                    <div class="col-12 mb-3">
                        <label class="ec-form-label" for="f_description">{{ trans('lang.description') }}</label>
                        <div class="ec-fcol">
                            <textarea rows="4" id="f_description" class="form-control"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="ec-form-actions">
                <button type="button" class="btn ec-btn-brand save_request_btn">{{ trans('lang.save') }}</button>
                <a href="{!! route('procurement.requests.index') !!}" class="btn ec-btn-ghost">{{ trans('lang.cancel') }}</a>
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
        // Catalog picker: an exact product name match stores its id, free text stays manual.
        ecProcurement.bindProductPicker('#f_product_name', '#f_product_id');

        $('.save_request_btn').on('click', function () {
            var $btn = $(this);
            var $errors = $('.error_top');
            var title = $.trim($('#f_title').val() || '');
            var quantity = parseInt($('#f_quantity').val(), 10);

            ecProcurement.clearErrors($errors);

            if (!title) {
                ecProcurement.showError('Enter the request title.', $errors);
                $('#f_title').trigger('focus');
                return;
            }

            if (!quantity || quantity < 1) {
                ecProcurement.showError('Quantity must be at least 1.', $errors);
                $('#f_quantity').trigger('focus');
                return;
            }

            var payload = {
                title: title,
                description: $('#f_description').val(),
                product_id: $('#f_product_id').val() || null,
                product_name: $('#f_product_name').val(),
                quantity: quantity,
                needed_by: $('#f_needed_by').val() || '',
                supplier_id: $('#f_supplier').val() || null,
                priority: $('#f_priority').val()
            };

            ecProcurement.busy($btn, '{{ trans("lang.loading") }}');

            ecProcurement.ajax(@json(route('procurement.requests.store')), { type: 'POST', data: payload })
                .done(function (resp) {
                    ecProcurement.idle($btn);
                    ecProcurement.success(resp, {});
                })
                .fail(function (xhr) {
                    ecProcurement.idle($btn);
                    ecProcurement.handleErrors(xhr, $errors);
                });
        });
    });
</script>
@endsection
