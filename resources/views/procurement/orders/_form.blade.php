{{--
    Shared purchase-order form (create + edit).

    Vars:
      $suppliers    — active suppliers (id, name)
      $supplierId   — preselected supplier id or null
      $expectedDate — 'Y-m-d' or null
      $notes        — notes text
      $discount     — discount amount
      $submitLabel  — label for the save button
--}}
<div class="card ec-card ec-form-card mb-3">
    <div class="card-header d-flex align-items-center">
        <span class="ec-filter-badge"><i class="mdi mdi-file-document-edit-outline"></i></span>
        <h5 class="mb-0 ml-2">{{ trans('lang.purchase_order') }}</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-3">
                <label class="ec-form-label" for="po_supplier">{{ trans('lang.supplier') }}</label>
                <div class="ec-fcol">
                    <select id="po_supplier" class="form-control">
                        <option value="">{{ trans('lang.select_supplier') }}</option>
                        @foreach ($suppliers as $supplierOption)
                            <option value="{{ $supplierOption->id }}"
                                    @selected((string) $supplierOption->id === (string) ($supplierId ?? null))>
                                {{ $supplierOption->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 mb-3">
                <label class="ec-form-label" for="po_expected_date">{{ trans('lang.expected_delivery') }}</label>
                <div class="ec-fcol">
                    <input type="date" id="po_expected_date" class="form-control" value="{{ $expectedDate ?? '' }}">
                </div>
            </div>

            <div class="col-12 mb-3">
                <label class="ec-form-label" for="po_notes">{{ trans('lang.notes') }}</label>
                <div class="ec-fcol">
                    <textarea rows="3" id="po_notes" class="form-control">{{ $notes ?? '' }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card ec-card ec-form-card mb-3">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
        <div class="d-flex align-items-center">
            <span class="ec-filter-badge"><i class="mdi mdi-format-list-numbered"></i></span>
            <h5 class="mb-0 ml-2">{{ trans('lang.order_items') }}</h5>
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
                        <th>{{ trans('lang.tax_rate') }}</th>
                        <th class="text-right">{{ trans('lang.line_total') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="po_rows"></tbody>
            </table>
        </div>

        <p class="ec-form-help mt-2 mb-0">{{ trans('lang.manual_item_hint') }}</p>

        <div class="ec-totals-bar">
            <div class="ec-totals-row">
                <span>{{ trans('lang.subtotal') }}</span>
                <strong id="sum_subtotal">0.00</strong>
            </div>
            <div class="ec-totals-row">
                <span>{{ trans('lang.tax_amount') }}</span>
                <strong id="sum_tax">0.00</strong>
            </div>
            <div class="ec-totals-row">
                <span>{{ trans('lang.discount_amount') }}</span>
                <input type="number" min="0" step="0.01" class="form-control form-control-sm" id="discount_amount"
                       value="{{ $discount ?? 0 }}">
            </div>
            <div class="ec-totals-row ec-totals-grand">
                <span>{{ trans('lang.total') }}</span>
                <strong id="sum_total">0.00</strong>
            </div>
        </div>
    </div>

    <div class="ec-form-actions">
        <button type="button" class="btn ec-btn-brand save_order_btn">{{ $submitLabel }}</button>
        <a href="{{ $backUrl }}" class="btn ec-btn-ghost">{{ trans('lang.cancel') }}</a>
    </div>
</div>
