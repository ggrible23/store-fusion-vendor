@extends('layouts.app')

@section('style')
<link href="{{ asset('css/procurement.css') . '?v=' . @filemtime(public_path('css/procurement.css')) }}" rel="stylesheet">
@endsection

@section('content')
<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.add_supplier') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.supplier_create_desc') }}</p>
            </div>
            <a href="{!! route('procurement.suppliers.index') !!}" class="btn ec-btn-ghost">
                <i class="mdi mdi-arrow-left"></i> {{ trans('lang.suppliers') }}
            </a>
        </div>

        <div class="error_top"></div>

        <div class="card ec-card ec-form-card mb-3">
            <div class="card-header d-flex align-items-center">
                <span class="ec-filter-badge"><i class="mdi mdi-account-multiple-plus"></i></span>
                <h5 class="mb-0 ml-2">{{ trans('lang.add_supplier') }}</h5>
            </div>
            <div class="card-body">
                @include('procurement.suppliers._form', ['supplier' => null])
            </div>

            <div class="ec-form-actions">
                <button type="button" class="btn ec-btn-brand save_supplier_btn">{{ trans('lang.save') }}</button>
                <a href="{!! route('procurement.suppliers.index') !!}" class="btn ec-btn-ghost">{{ trans('lang.cancel') }}</a>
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
        $('.save_supplier_btn').on('click', function () {
            var $btn = $(this);
            var $errors = $('.error_top');
            var name = $.trim($('#f_name').val() || '');

            ecProcurement.clearErrors($errors);

            if (!name) {
                ecProcurement.showError('{{ trans("lang.supplier_name_required") }}', $errors);
                $('#f_name').trigger('focus');
                return;
            }

            var payload = {
                name: name,
                contact_person: $('#f_contact_person').val(),
                email: $('#f_email').val(),
                phone: $('#f_phone').val(),
                address: $('#f_address').val(),
                city: $('#f_city').val(),
                payment_terms: $('#f_payment_terms').val(),
                notes: $('#f_notes').val(),
                is_active: $('#f_is_active').is(':checked') ? 1 : 0
            };

            ecProcurement.busy($btn, '{{ trans("lang.loading") }}');

            ecProcurement.ajax('{{ route("procurement.suppliers.store") }}', { type: 'POST', data: payload })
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
