{{--
    Shared supplier fields — included by suppliers/create and suppliers/edit.

    Vars:
      $supplier — Supplier model or null (create)
--}}
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="ec-form-label" for="f_name">{{ trans('lang.supplier_name') }}</label>
        <div class="ec-fcol">
            <input type="text" id="f_name" class="form-control" value="{{ ($supplier ?? null)?->name }}" autocomplete="off">
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <label class="ec-form-label" for="f_contact_person">{{ trans('lang.contact_person') }}</label>
        <div class="ec-fcol">
            <input type="text" id="f_contact_person" class="form-control" value="{{ ($supplier ?? null)?->contact_person }}" autocomplete="off">
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <label class="ec-form-label" for="f_email">{{ trans('lang.email') }}</label>
        <div class="ec-fcol">
            <input type="email" id="f_email" class="form-control" value="{{ ($supplier ?? null)?->email }}" autocomplete="off">
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <label class="ec-form-label" for="f_phone">{{ trans('lang.phone') }}</label>
        <div class="ec-fcol">
            <input type="text" id="f_phone" class="form-control" value="{{ ($supplier ?? null)?->phone }}" autocomplete="off">
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <label class="ec-form-label" for="f_city">City</label>
        <div class="ec-fcol">
            <input type="text" id="f_city" class="form-control" value="{{ ($supplier ?? null)?->city }}" autocomplete="off">
        </div>
    </div>

    <div class="col-md-6 mb-3">
        <label class="ec-form-label" for="f_payment_terms">{{ trans('lang.payment_terms') }}</label>
        <div class="ec-fcol">
            <input type="text" id="f_payment_terms" class="form-control" value="{{ ($supplier ?? null)?->payment_terms }}" autocomplete="off">
            <div class="ec-form-help">{{ trans('lang.payment_terms_help') }}</div>
        </div>
    </div>

    <div class="col-12 mb-3">
        <label class="ec-form-label" for="f_address">{{ trans('lang.address') }}</label>
        <div class="ec-fcol">
            <input type="text" id="f_address" class="form-control" value="{{ ($supplier ?? null)?->address }}" autocomplete="off">
        </div>
    </div>

    <div class="col-12 mb-3">
        <label class="ec-form-label" for="f_notes">{{ trans('lang.notes') }}</label>
        <div class="ec-fcol">
            <textarea rows="4" id="f_notes" class="form-control">{{ ($supplier ?? null)?->notes }}</textarea>
        </div>
    </div>

    <div class="col-md-4 col-sm-6 mb-2">
        <div class="switch-box switch-box-tight">
            <label class="ec-form-label" for="f_is_active">{{ trans('lang.active') }}</label>
            <label class="switch">
                <input type="checkbox" id="f_is_active" @checked(! isset($supplier) || $supplier->is_active)>
                <span class="slider round"></span>
            </label>
        </div>
        <div class="ec-form-help">{{ trans('lang.supplier_active_help') }}</div>
    </div>
</div>
