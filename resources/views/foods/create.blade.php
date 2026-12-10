@extends('layouts.app')
@section('content')

<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.food_create') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.food_create_desc') }}</p>
                </div>
                <a href="{!! route('foods') !!}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.food_plural') }}
                </a>
            </div>
            <div class="error_top"></div>

            <div class="card ec-card ec-form-card mb-3">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-form-select"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.food_information') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 mb-3" id="admin_commision_info" style="display:none">
                                                        <div class="">
                                                            <div class="form-text font-weight-bold text-danger h6">
                                                                {{ trans('lang.price_instruction') }}
                                                            </div>
                                                            <div class="form-text font-weight-bold text-danger h6" id="admin_commision"></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 mb-3">
                                                        @if (isset($openai_settings) && data_get($openai_settings, 'status') == true)
                                                            <div class="w-100">
                                                                <label class="ec-form-label">{{ trans('lang.item_name') }}</label>
                                                                <button type="button" class="btn bg-white text-primary generate_btn_wrapper opacity-1 pl-1 mb-2 auto_fill_title"
                                                                    data-error="{{ trans('lang.ai_name_error') }}"
                                                                    data-lang="{{ App::getLocale() }}"
                                                                    data-route="{{ route('ai.title-auto-fill') }}">
                                                                    <div class="btn-svg-wrapper">
                                                                        <img width="18" height="18" class="" src="{{ asset('images/svg/blink-icon-orange.svg') }}" alt="">
                                                                    </div>
                                                                    <span class="ai-text-animation d-none" role="status">
                                                                        {{ trans('lang.ai_just_asecond') }}
                                                                    </span>
                                                                    <span class="btn-text">{{ trans('lang.ai_generate') }}</span>
                                                                </button>
                                                                <div class="ec-fcol outline-wrapper">
                                                                    <input type="text" class="form-control" id="item_name" required>
                                                                </div>
                                                            </div>
                                                        @else
                                                            <label class="ec-form-label">{{ trans('lang.item_name') }}</label>
                                                            <div class="ec-fcol">
                                                                <input type="text" class="form-control" id="item_name" required>
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="col-12 mb-3 desciption-wrapper">
                                                       @if (isset($openai_settings) && data_get($openai_settings, 'status') == true)
                                                            <div class="w-100">
                                                                <label class="ec-form-label">{{ trans('lang.item_description') }}</label>
                                                                <button type="button" class="btn bg-white text-primary generate_btn_wrapper opacity-1 pl-1 mb-2 auto_fill_description"
                                                                    data-error="{{ trans('lang.ai_description_error') }}"
                                                                    data-lang="{{ App::getLocale() }}"
                                                                    data-route="{{ route('ai.description-auto-fill') }}">
                                                                    <div class="btn-svg-wrapper">
                                                                        <img width="18" height="18" class="" src="{{ asset('images/svg/blink-icon-orange.svg') }}" alt="">
                                                                    </div>
                                                                    <span class="ai-text-animation d-none" role="status">
                                                                        {{ trans('lang.ai_just_asecond') }}
                                                                    </span>
                                                                    <span class="btn-text">{{ trans('lang.ai_generate') }}</span>
                                                                </button>
                                                                <div class="ec-fcol outline-wrapper">
                                                                    <textarea rows="8" class="form-control" id="item_description"></textarea>
                                                                </div>
                                                            </div>
                                                        @else
                                                            <label class="ec-form-label">{{ trans('lang.item_description') }}</label>
                                                            <div class="ec-fcol">
                                                                <textarea rows="8" class="form-control" id="item_description"></textarea>
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="col-12 mb-3">
                                                        <label class="ec-form-label">{{ trans('lang.food_image') }}</label>
                                                        <div class="ec-fcol">
                                                            <label class="ec-upload" data-placeholder="{{ trans('lang.click_to_upload') }}">
                                                                <input type="file" id="product_image">
                                                                <i class="mdi mdi-cloud-upload-outline"></i>
                                                                <span class="ec-upload-text">{{ trans('lang.click_to_upload') }}</span>
                                                            </label>
                                                            <div class="placeholder_img_thumb product_image"></div>
                                                            <div id="uploding_image"></div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="ec-form-label">{{ trans('lang.food_price') }}</label>
                                                        <div class="ec-fcol">
                                                            <input type="number" class="form-control food_price" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="ec-form-label">{{ trans('lang.food_discount') }}</label>
                                                        <div class="ec-fcol">
                                                            <input type="number" class="form-control food_discount">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6 mb-3">
                                                        <label class="ec-form-label">{{ trans('lang.item_quantity') }}</label>
                                                        <div class="ec-fcol">
                                                            <input type="number" class="form-control item_quantity" value="-1">
                                                            <div class="ec-form-help">
                                                                {{ trans('lang.item_quantity_help') }}
                                                            </div>
                                                        </div>
                                                    </div>
                        
                                                    <div class="variation_wrapper col-12">
                                                        @if (isset($openai_settings) && data_get($openai_settings, 'status') == true)
                                                        <div class="width-100 text-right">
                                                            <button type="button" class="btn bg-white text-primary generate_btn_wrapper opacity-1 pl-1 mb-2 variation_setup_auto_fill"
                                                                data-error="{{ trans('lang.ai_name_description_error') }}"
                                                                data-lang="{{ App::getLocale() }}"
                                                                data-route="{{ route('ai.variation-setup-auto-fill') }}">
                                                                <div class="btn-svg-wrapper">
                                                                    <img width="18" height="18" class="" src="{{ asset('images/svg/blink-icon-orange.svg') }}" alt="">
                                                                </div>
                                                                <span class="ai-text-animation d-none" role="status">
                                                                    {{ trans('lang.ai_just_asecond') }}
                                                                </span>
                                                                <span class="btn-text">{{ trans('lang.ai_generate') }}</span>
                                                            </button>
                                                        </div>
                                                        @endif
                                                        <div class="outline-wrapper">
                                                            <div class="col-md-6 mb-3">
                                                                <label class="ec-form-label">{{ trans('lang.item_category_id') }}</label>
                                                                <div class="ec-fcol">
                                                                    <select id='item_category' class="form-control" required>
                                                                        <option value="">{{ trans('lang.select_category') }}</option>
                                                                    </select>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-12 mb-3">
                                                                <label class="ec-form-label">Assign to Stores</label>
                                                                <div class="ec-fcol">
                                                                    <select id='product_stores' class="form-control chosen-select" multiple="multiple">
                                                                    </select>
                                                                    <div class="ec-form-help">Select stores to assign this product to</div>
                                                                </div>
                                                            </div>

                                                            <div class="col-12 mb-3" id="attributes_div">
                                                                <label class="ec-form-label">{{ trans('lang.item_attribute_id') }}</label>
                                                                <div class="ec-fcol">
                                                                    <select id='item_attribute' class="form-control chosen-select" required multiple="multiple" onchange="selectAttribute();"></select>
                                                                </div>
                                                            </div>
                                                            <div class="col-12 mb-3">
                                                                <div class="item_attributes" id="item_attributes"></div>
                                                                <div class="item_variants" id="item_variants"></div>
                                                                <input type="hidden" id="attributes" value="" />
                                                                <input type="hidden" id="variants" value="" />
                                                            </div>
                                                        </div>
                                                    </div>
                        
                                                    <div class="col-md-3 col-sm-6 mb-2">
<div class="switch-box switch-box-tight">
                                                    <label class="ec-form-label" for="food_publish">{{ trans('lang.food_publish') }}</label>
                                                    <label class="switch">
                                                        <input type="checkbox" class="food_publish" id="food_publish">
                                                        <span class="slider round"></span>
                                                    </label>
                                                </div>
</div>
                                                    <div class="col-md-3 col-sm-6 mb-2">
<div class="switch-box switch-box-tight">
                                                    <label class="ec-form-label" for="food_nonveg">{{ trans('lang.non_veg') }}</label>
                                                    <label class="switch">
                                                        <input type="checkbox" class="food_nonveg" id="food_nonveg">
                                                        <span class="slider round"></span>
                                                    </label>
                                                </div>
</div>
                                                    <div class="col-md-3 col-sm-6 mb-2">
<div class="switch-box switch-box-tight">
                                                    <label class="ec-form-label" for="food_take_away_option">{{ trans('lang.food_take_away') }}</label>
                                                    <label class="switch">
                                                        <input type="checkbox" class="food_take_away_option" id="food_take_away_option">
                                                        <span class="slider round"></span>
                                                    </label>
                                                </div>
</div>
                    </div>
                </div>
            </div>

            <div class="card ec-card ec-form-card mb-3 product-taxes d-none">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-form-select"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.tax_settings') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 mb-3">
                                                        <label class="ec-form-label">{{ trans('lang.select_taxes') }}</label>
                                                        <div class="ec-fcol">
                                                            <select id="taxes" class="form-control chosen-select" multiple="multiple"></select>
                                                        </div>
                                                    </div>
                    </div>
                </div>
            </div>

            <div class="card ec-card ec-form-card mb-3 ingredients-wrapper">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-form-select"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.ingredients') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @if (isset($openai_settings) && data_get($openai_settings, 'status') == true)
                                                    <div class="width-100 text-right">
                                                        <button type="button" class="btn bg-white text-primary generate_btn_wrapper opacity-1 pl-1 mb-2 ingredients_auto_fill"
                                                            data-error="{{ trans('lang.ai_ingredients_error') }}"
                                                            data-lang="{{ App::getLocale() }}"
                                                            data-route="{{ route('ai.ingredients-auto-fill') }}">
                                                            <div class="btn-svg-wrapper">
                                                                <img width="18" height="18" class="" src="{{ asset('images/svg/blink-icon-orange.svg') }}" alt="">
                                                            </div>
                                                            <span class="ai-text-animation d-none" role="status">
                                                                {{ trans('lang.ai_just_asecond') }}
                                                            </span>
                                                            <span class="btn-text">{{ trans('lang.ai_generate') }}</span>
                                                        </button>
                                                    </div>
                                                    @endif
                                                    <div class="outline-wrapper">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="ec-form-label">{{ trans('lang.calories') }}</label>
                                                            <div class="ec-fcol">
                                                                <input type="number" class="form-control food_calories">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="ec-form-label">{{ trans('lang.grams') }}</label>
                                                            <div class="ec-fcol">
                                                                <input type="number" class="form-control food_grams">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="ec-form-label">{{ trans('lang.fats') }}</label>
                                                            <div class="ec-fcol">
                                                                <input type="number" class="form-control food_fats">
                                                            </div>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="ec-form-label">{{ trans('lang.proteins') }}</label>
                                                            <div class="ec-fcol">
                                                                <input type="number" class="form-control food_proteins">
                                                            </div>
                                                        </div>
                                                    </div>
                    </div>
                </div>
            </div>

            <div class="card ec-card ec-form-card mb-3 addons-wrapper">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-form-select"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.food_add_one') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @if (isset($openai_settings) && data_get($openai_settings, 'status') == true)
                                                    <div class="width-100 text-right">
                                                        <button type="button" class="btn bg-white text-primary generate_btn_wrapper opacity-1 pl-1 mb-2 addons_auto_fill"
                                                            data-error="{{ trans('lang.ai_addons_error') }}"
                                                            data-lang="{{ App::getLocale() }}"
                                                            data-route="{{ route('ai.addons-auto-fill') }}">
                                                            <div class="btn-svg-wrapper">
                                                                <img width="18" height="18" class="" src="{{ asset('images/svg/blink-icon-orange.svg') }}" alt="">
                                                            </div>
                                                            <span class="ai-text-animation d-none" role="status">
                                                                {{ trans('lang.ai_just_asecond') }}
                                                            </span>
                                                            <span class="btn-text">{{ trans('lang.ai_generate') }}</span>
                                                        </button>
                                                    </div>
                                                    @endif
                                                    <div class="outline-wrapper">
                                                        <div class="form-group add_ons_list extra-row">
                                                        </div>
                                                        <div class="col-12 mb-3">
                                                            <div class="ec-fcol">
                                                                <button type="button" onclick="addOneFunction()" class="btn ec-btn-brand" id="add_one_btn">{{ trans('lang.food_add_one') }}</button>
                                                            </div>
                                                        </div>
                                                        <div class="col-12 mb-3" id="add_ones_div" style="display:none">
                                                            <div class="row">
                                                                <div class="col-6">
                                                                    <label class="ec-form-label">{{ trans('lang.food_title') }}</label>
                                                                    <div class="ec-fcol">
                                                                        <input type="text" class="form-control add_ons_title">
                                                                    </div>
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="ec-form-label">{{ trans('lang.food_price') }}</label>
                                                                    <div class="ec-fcol">
                                                                        <input type="number" class="form-control add_ons_price">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-12 mb-3 save_add_one_btn" style="display:none">
                                                            <div class="ec-fcol">
                                                                <button type="button" onclick="saveAddOneFunction()" class="btn ec-btn-brand">{{ trans('lang.save_add_ones') }}</button>
                                                            </div>
                                                        </div>
                                                    </div>
                    </div>
                </div>
            </div>

            <div class="card ec-card ec-form-card mb-3 specification-wrapper">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-form-select"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.product_specification') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @if (isset($openai_settings) && data_get($openai_settings, 'status') == true)
                                                    <div class="width-100 text-right">
                                                        <button type="button" class="btn bg-white text-primary generate_btn_wrapper opacity-1 pl-1 mb-2 specification_auto_fill"
                                                            data-error="{{ trans('lang.ai_specification_error') }}"
                                                            data-lang="{{ App::getLocale() }}"
                                                            data-route="{{ route('ai.specification-auto-fill') }}">
                                                            <div class="btn-svg-wrapper">
                                                                <img width="18" height="18" class="" src="{{ asset('images/svg/blink-icon-orange.svg') }}" alt="">
                                                            </div>
                                                            <span class="ai-text-animation d-none" role="status">
                                                                {{ trans('lang.ai_just_asecond') }}
                                                            </span>
                                                            <span class="btn-text">{{ trans('lang.ai_generate') }}</span>
                                                        </button>
                                                    </div>
                                                    @endif
                                                    <div class="outline-wrapper">
                                                        <div class="form-group product_specification extra-row">
                                                        </div>
                                                        <div class="col-12 mb-3">
                                                            <div class="ec-fcol">
                                                                <button type="button" onclick="addProductSpecificationFunction()" class="btn ec-btn-brand" id="add_one_btn">
                                                                    {{ trans('lang.add_product_specification') }}</button>
                                                            </div>
                                                        </div>
                                                        <div class="col-12 mb-3" id="add_product_specification_div" style="display:none">
                                                            <div class="row">
                                                                <div class="col-6">
                                                                    <label class="ec-form-label">{{ trans('lang.lable') }}</label>
                                                                    <div class="ec-fcol">
                                                                        <input type="text" class="form-control add_label">
                                                                    </div>
                                                                </div>
                                                                <div class="col-6">
                                                                    <label class="ec-form-label">{{ trans('lang.value') }}</label>
                                                                    <div class="ec-fcol">
                                                                        <input type="text" class="form-control add_value">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-12 mb-3 save_product_specification_btn" style="display:none">
                                                            <div class="ec-fcol">
                                                                <button type="button" onclick="saveProductSpecificationFunction()" class="btn ec-btn-brand">{{ trans('lang.save_product_specification') }}</button>
                                                            </div>
                                                        </div>
                                                    </div>
                    </div>
                </div>

                <div class="ec-form-actions">
                <button type="button" class="btn ec-btn-brand create_food_btn">{{ trans('lang.create_food') }}</button>
                <a href="{!! route('foods') !!}" class="btn ec-btn-ghost">{{ trans('lang.cancel') }}</a>
            </div>
            </div>
    </div>
</div>
@includeif('layouts.ai_sidebar')
@endsection

@section('scripts')

    @if (isset($openai_settings) && data_get($openai_settings, 'status') == true)
        <link href="{{ asset('css/AI/ai-sidebar.css') . '?v=' . @filemtime(public_path('css/AI/ai-sidebar.css')) }}" rel="stylesheet">
        <script src="{{ asset('js/AI/product-details-autofill.js') . '?v=' . @filemtime(public_path('js/AI/product-details-autofill.js')) }}"></script>
        <script src="{{ asset('js/AI/variation-setup-auto-fill.js') . '?v=' . @filemtime(public_path('js/AI/variation-setup-auto-fill.js')) }}"></script>
        <script src="{{ asset('js/AI/ai-sidebar.js') . '?v=' . @filemtime(public_path('js/AI/ai-sidebar.js')) }}"></script>
        <script src="{{ asset('js/AI/compressor/image-compressor.js') . '?v=' . @filemtime(public_path('js/AI/compressor/image-compressor.js'))}}"></script>
        <script src="{{ asset('js/AI/compressor/compressor.min.js') . '?v=' . @filemtime(public_path('js/AI/compressor/compressor.min.js'))}}"></script>
    @endif

    <script>
        var database = firebase.firestore();
        var addOnesTitle = [];
        var addOnesPrice = [];
        var sizeTitle = [];
        var sizePrice = [];
        var photo = "";
        var photos = [];
        var product_image_filename = [];
        var variant_photos = [];
        var variant_filename = [];
        var variant_vIds = [];
        var categories_list=[];
        var productImagesCount = 0;
        var itemLimit = '-1';
        var vandorId;
        var createdItem = 0;
        var vendorUserId = "{{ $vendorUserId }}";
        var authRole = "{{ $authRole }}";
        var empVendorId = "{{ $empVendorId }}";
        var attributes_list = [];
        var product_specification = {};
        var adminCommission = false;
        var currentCurrency = '';
        var currencyAtRight = false;
        var decimal_degits = 0;
        var currencyData = '';
        let currentPermissions = {
            isActive: true   
        };

        var refCurrency = database.collection('currencies').where('isActive', '==', true);
        refCurrency.get().then(async function(snapshots) {
            currencyData = snapshots.docs[0].data();
            currentCurrency = currencyData.symbol;
            currencyAtRight = currencyData.symbolAtRight;
            if (currencyData.decimal_degits) {
                decimal_degits = currencyData.decimal_degits;
            }
        });
        
        setTimeout(() => { 
            database.collection('users').where('id', '==', vendorUserId).get().then(async function(snapshots) {
                var data = snapshots.docs[0].data();
                if (subscriptionModel) {
                    if (data.hasOwnProperty('subscription_plan') && data.subscription_plan != null && data.subscription_plan != '') {
                        itemLimit = data.subscription_plan.itemLimit;
                    }
                }
            });
        }, 1000);

        database.collection('settings').doc("AdminCommission").get().then(async function(snapshots) {
            var commissionSetting = snapshots.data();
            if (commissionSetting.isEnabled == true) {
                adminCommission = true;
            }
        });

        document.addEventListener("DOMContentLoaded", async function() {   
            await loadVendorStores();
            if (authRole === 'employee') {               
                const perm = await getEmployeePermissionForTitle(vendorUserId, "Manage Products");
                currentPermissions = {
                    isActive: perm.isActive ?? false
                };
                if (!currentPermissions.isActive) {
                    alert('{{ trans("lang.no_permission") }}');
                    $('.page-btn').hide();
                    $('.restaurant_payout_create').html('<p class="text-center text-danger font-weight-bold">{{ trans("lang.no_permission") }}</p>');
                    return;
                }
            } 
        });

        function formatAmount(amount) {
            let num = parseFloat(amount) || 0;
            return num.toFixed(decimal_degits);
        }

        // Firebase errors read "FirebaseError: [storage/...] message" — strip the
        // noise so the vendor gets a sentence they can act on.
        function productFormError(err) {
            var msg = String((err && err.message) || err || '');
            msg = msg.replace(/^FirebaseError:\s*/i, '')
                .replace(/^Firebase:\s*/i, '')
                .replace(/\s*\((auth|firestore|storage)\/[^)]+\)\.?$/i, '.')
                .trim();
            return msg || '{{ trans('lang.something_went_wrong') }}';
        }
        
        // The form must bind even when the store lookup fails or returns nothing —
        // otherwise the Create button handler is never attached and the button
        // silently does nothing (the "vendor cannot add product" bug).
        (async function() {
            try {
                var resolvedStoreId = await getVendorId(vendorUserId);
                vandorId = resolvedStoreId || '';
                if (vandorId) {
                    var itemCountRef = await database.collection('vendor_products').where('vendorID', '==', vandorId).get();
                    createdItem = itemCountRef.size;
                }
            } catch (storeErr) {
                // A missing store must not disable product creation.
                console.error('Could not resolve vendor store:', storeErr);
                vandorId = '';
            }

            $(document).ready(function() {
                jQuery(document).on("click", ".mdi-cloud-upload", function() {
                    var variant = jQuery(this).data('variant');
                    $('[id="file_' + variant + '"]').click();
                });
                jQuery(document).on("click", ".mdi-delete", function() {
                    var variant = jQuery(this).data('variant');
                    $('[id="variant_' + variant + '_image"]').empty();
                    var photo_remove = $(this).attr('data-img');
                    index = variant_photos.indexOf(photo_remove);
                    if (index > -1) {
                        variant_photos.splice(index, 1); // 2nd parameter means remove one item only
                    }
                    var file_remove = $(this).attr('data-file');
                    fileindex = variant_filename.indexOf(file_remove);
                    if (fileindex > -1) {
                        variant_filename.splice(fileindex,
                            1); // 2nd parameter means remove one item only
                    }
                    variantindex = variant_vIds.indexOf(variant);
                    if (variantindex > -1) {
                        variant_vIds.splice(variantindex,
                            1); // 2nd parameter means remove one item only
                    }
                });
                database.collection('vendor_categories').where('publish', '==', true).get().then(async function(
                    snapshots) {

                    snapshots.docs.forEach((listval) => {
                        var data = listval.data();
                        categories_list.push(data);
                    })
                    function appendCategoryOptions(filterIds) {
                        categories_list.forEach((val) => {
                            if (!filterIds || filterIds.length === 0 || filterIds.includes(val.id)) {
                                $('#item_category').append($("<option></option>")
                                    .attr("value", val.id)
                                    .text(val.title));
                            }
                        });
                    }
                    if (!vandorId) {
                        // No store resolved: show every published category rather than
                        // leaving the dropdown permanently empty (which blocked every
                        // save with "Please select product category").
                        appendCategoryOptions(null);
                    } else {
                        database.collection('vendors').doc(vandorId).get().then(async function(snapshot) {
                            var data = snapshot.exists ? snapshot.data() : {};
                            // Older store docs have no categoryID field — guard it so one
                            // missing field can't abort the whole dropdown.
                            appendCategoryOptions(Array.isArray(data.categoryID) ? data.categoryID : []);
                        }).catch(catErr => {
                            console.error('Could not load store categories:', catErr);
                            appendCategoryOptions(null);
                        });
                    }
                });

                var attributes = database.collection('vendor_attributes').orderBy('title', 'asc');
                attributes.get().then(async function(snapshots) {
                    snapshots.docs.forEach((listval) => {
                        var data = listval.data();
                        attributes_list.push(data);
                        $('#item_attribute').append($("<option></option>")
                            .attr("value", data.id)
                            .text(data.title));
                    })
                    $("#item_attribute").show().chosen({
                        "placeholder_text": "{{ trans('lang.select_attribute') }}"
                    });
                });

                $(".create_food_btn").click(async function() {
                    // One try/catch around the whole flow: any unexpected error must
                    // surface in the error area instead of dying as an unhandled
                    // promise rejection — that silent failure is what made the Create
                    // button appear to do nothing.
                    try {
                    // A missing/non-numeric itemLimit means "unlimited" — never block
                    // the form with a bogus "limit exceed" error.
                    var limit = parseInt(itemLimit, 10);
                    var created = parseInt(createdItem, 10) || 0;
                    if (isNaN(limit) || limit == -1 || created < limit) {
                        var id = database.collection('tmp').doc().id;
                        var name = $("#item_name").val();
                        var price = $(".food_price").val();
                        var discount = $(".food_discount").val();
                        var category = $("#item_category option:selected").val();
                        var size = $("#food_size option:selected").val();
                        var foodCalories = parseInt($(".food_calories").val());
                        var foodGrams = parseInt($(".food_grams").val());
                        var foodProteins = parseInt($(".food_proteins").val());
                        var foodFats = parseInt($(".food_fats").val());
                        var quantity = 0;
                        var description = $("#item_description").val();
                        var foodPublish = $(".food_publish").is(":checked");
                        var nonveg = $(".food_nonveg").is(":checked");
                        var foodTakeaway = $(".food_take_away_option").is(":checked");
                        var item_quantity = $(".item_quantity").val();
                        var veg = !nonveg;
                        if (discount == '') {
                            discount = "0";
                        }
                        if (!foodCalories) {
                            foodCalories = 0;
                        }
                        if (!foodGrams) {
                            foodGrams = 0;
                        }
                        if (!foodFats) {
                            foodFats = 0;
                        }
                        if (!foodProteins) {
                            foodProteins = 0;
                        }

                        let selectedTaxes = [];
                        $('#taxes option:selected').each(function() {
                            let taxData = $(this).attr('data-tax');
                            if (taxData) {
                                selectedTaxes.push(JSON.parse(decodeURIComponent(taxData)));
                            }
                        });
                        
                        if (name == '') {
                            $(".error_top").show();
                            $(".error_top").html("");
                            $(".error_top").append(
                                "<p>{{ trans('lang.enter_item_name_error') }}</p>");
                            window.scrollTo(0, 0);
                        } else if (price == '') {
                            $(".error_top").show();
                            $(".error_top").html("");
                            $(".error_top").append(
                                "<p>{{ trans('lang.enter_food_price_error') }}</p>");
                            window.scrollTo(0, 0);
                        } else if (category == '') {
                            $(".error_top").show();
                            $(".error_top").html("");
                            $(".error_top").append(
                                "<p>{{ trans('lang.select_item_category_error') }}</p>");
                            window.scrollTo(0, 0);
                        } else if (description == '') {
                            $(".error_top").show();
                            $(".error_top").html("");
                            $(".error_top").append(
                                "<p>{{ trans('lang.enter_item_description_error') }}</p>");
                            window.scrollTo(0, 0);
                        } else if (parseInt(price) < parseInt(discount)) {
                            $(".error_top").show();
                            $(".error_top").html("");
                            $(".error_top").append(
                                "<p>{{ trans('lang.price_should_not_less_then_discount_error') }}</p>"
                            );
                            window.scrollTo(0, 0);
                        } else {
                            $(".error_top").hide();
                            //start-item attribute
                            var attributes = [];
                            var variants = [];
                            if ($("#item_attribute").val().length > 0) {
                                if ($('#attributes').val().length > 0) {
                                    var attributes = $.parseJSON($('#attributes').val());
                                } else {
                                    alert('{{trans("lang.please_add_your_attribute_value")}}');
                                    return false;
                                }
                                if ($("#item_attribute").val().length !== attributes.length) {
                                    alert('{{trans("lang.please_add_your_attribute_value")}}');
                                    return false;
                                }
                            }
                            if ($('#variants').val().length > 0) {
                                var variantsSet = $.parseJSON($('#variants').val());
                                await storeVariantImageData().then(async (vIMG) => {
                                    $.each(variantsSet, function(key, variant) {
                                        var variant_id = uniqid();
                                        var variant_sku = variant;
                                        var variant_price = $(
                                            '[id="price_' +
                                            variant + '"]').val();
                                        var variant_quantity = $(
                                            '[id="qty_' +
                                            variant + '"]').val();
                                        var variant_image = $(
                                            '[id="variant_' +
                                            variant + '_url"]').val();
                                        if (variant_image) {
                                            variants.push({
                                                'variant_id': variant_id,
                                                'variant_sku': variant_sku,
                                                'variant_price': variant_price,
                                                'variant_quantity': variant_quantity,
                                                'variant_image': variant_image
                                            });
                                        } else {
                                            variants.push({
                                                'variant_id': variant_id,
                                                'variant_sku': variant_sku,
                                                'variant_price': variant_price,
                                                'variant_quantity': variant_quantity
                                            });
                                        }
                                    });
                                }).catch(err => {
                                    // Abort the save: without this rethrow the form
                                    // continued and silently stored the product without
                                    // its variants/attributes.
                                    throw err;
                                });
                            }
                            var item_attribute = null;
                            if (attributes.length > 0 && variants.length > 0) {
                                var item_attribute = {
                                    'attributes': attributes,
                                    'variants': variants
                                };
                            }
                            jQuery("#data-table_processing").show();
                            await storeProductImageData().then(async (IMG) => {
                                if (IMG.length > 0) {
                                    photo = IMG[0];
                                }
                                // Use the store id resolved on THIS page (from the vendors
                                // collection). The layout's vendorId comes from users.vendorID,
                                // which is empty for several vendor accounts — those products
                                // were saved with vendorID: null, never matched the list query,
                                // and never appeared in the product list.
                                var primaryVendorId = (authRole == 'vendor')
                                    ? (vandorId || vendorId || '')
                                    : (empVendorId || vandorId || '');
                                var storeIds = $('#product_stores').val() || [];
                                if (primaryVendorId && storeIds.indexOf(primaryVendorId) === -1) {
                                    storeIds.push(primaryVendorId);
                                }
                                // awaited: a rejected write must reach the catch below so the
                                // vendor sees the failure instead of a silent no-op
                                await database.collection('vendor_products').doc(id).set({
                                    'name': name,
                                    'price': price,
                                    'quantity': parseInt(item_quantity),
                                    'disPrice': discount,
                                    'vendorID': primaryVendorId,
                                    'vendorIDs': storeIds,
                                    'categoryID': category,
                                    'photo': photo,
                                    'calories': foodCalories,
                                    "grams": foodGrams,
                                    'proteins': foodProteins,
                                    'fats': foodFats,
                                    'description': description,
                                    'publish': foodPublish,
                                    'nonveg': nonveg,
                                    'veg': veg,
                                    'addOnsTitle': addOnesTitle,
                                    'addOnsPrice': addOnesPrice,
                                    'takeawayOption': foodTakeaway,
                                    'id': id,
                                    'item_attribute': item_attribute,
                                    'product_specification': product_specification,
                                    'photos': IMG,
                                    'createdAt': firebase.firestore.FieldValue.serverTimestamp(),
                                    'taxSetting': selectedTaxes,
                                });
                                window.location.href = '{{ route('foods') }}';
                            }).catch(err => {
                                jQuery("#data-table_processing").hide();
                                $(".error_top").show();
                                $(".error_top").html("");
                                $(".error_top").append("<p>" + productFormError(err) + "</p>");
                                window.scrollTo(0, 0);
                            });
                        }
                    } else {
                        $(".error_top").show();
                        $(".error_top").html("");
                        $(".error_top").append(
                            "<p>{{ trans('lang.create_food_limit_exceed') }}</p>"
                        );
                        window.scrollTo(0, 0);
                    }
                    } catch (saveErr) {
                        jQuery("#data-table_processing").hide();
                        $(".error_top").show();
                        $(".error_top").html("");
                        $(".error_top").append("<p>" + productFormError(saveErr) + "</p>");
                        window.scrollTo(0, 0);
                    }
                });
            });
        })();
        var storageRef = firebase.storage().ref('images');

        function handleFileSelectProduct(evt) {
            var f = evt.target.files[0];
            var reader = new FileReader();
            reader.onload = (function(theFile) {
                return function(e) {
                    var filePayload = e.target.result;
                    var hash = CryptoJS.SHA256(Math.random() + CryptoJS.SHA256(filePayload));
                    var val = f.name;
                    var ext = val.split('.')[1];
                    var docName = val.split('fakepath')[1];
                    var filename = (f.name).replace(/C:\\fakepath\\/i, '')
                    var timestamp = Number(new Date());
                    var filename = filename.split('.')[0] + "_" + timestamp + '.' + ext;
                    var uploadTask = storageRef.child(filename).put(theFile);
                    uploadTask.on('state_changed', function(snapshot) {
                        var progress = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;
                        console.log('Upload is ' + progress + '% done');
                        $('.product_image').find(".uploding_image_photos").text(
                            "{{trans('lang.image_is_uploading')}}");
                    }, function(error) {}, function() {
                        uploadTask.snapshot.ref.getDownloadURL().then(function(downloadURL) {
                            jQuery("#uploding_image").text("{{trans('lang.upload_is_completed')}}");
                            if (downloadURL) {
                                productImagesCount++;
                                photos_html = '<span class="image-item" id="photo_' +
                                    productImagesCount +
                                    '"><span class="remove-btn" data-id="' +
                                    productImagesCount + '" data-img="' + downloadURL +
                                    '"><i class="fa fa-remove"></i></span><img width="100px" id="" height="auto" src="' +
                                    downloadURL + '"></span>';
                                $(".product_image").append(photos_html);
                                photos.push(downloadURL);
                            }
                        });
                    });
                };
            })(f);
            reader.readAsDataURL(f);
        }
        $(document).on("click", ".remove-btn", function() {
            var id = $(this).attr('data-id');
            var photo_remove = $(this).attr('data-img');
            $("#photo_" + id).remove();
            index = photos.indexOf(photo_remove);
            if (index > -1) {
                photos.splice(index, 1); // 2nd parameter means remove one item only
            }
        });

        function handleFileSelect(evt) {
            var f = evt.target.files[0];
            var reader = new FileReader();
            new Compressor(f, {
                quality: <?php echo env('IMAGE_COMPRESSOR_QUALITY', 0.8); ?>,
                success(result) {
                    f = result;
                    reader.onload = (function(theFile) {
                        return function(e) {
                            var filePayload = e.target.result;
                            var val = f.name;
                            var ext = val.split('.')[1];
                            var docName = val.split('fakepath')[1];
                            var filename = (f.name).replace(/C:\\fakepath\\/i, '')
                            var timestamp = Number(new Date());
                            var filename = filename.split('.')[0] + "_" + timestamp + '.' + ext;
                            var uploadTask = storageRef.child(filename).put(theFile);
                            uploadTask.on('state_changed', function(snapshot) {
                                var progress = (snapshot.bytesTransferred / snapshot
                                    .totalBytes) * 100;
                                console.log('Upload is ' + progress + '% done');
                                jQuery("#uploding_image").text("{{trans('lang.image_is_uploading')}}");
                            }, function(error) {}, function() {
                                uploadTask.snapshot.ref.getDownloadURL().then(function(
                                    downloadURL) {
                                    jQuery("#uploding_image").text(
                                        "{{trans('lang.upload_is_completed')}}");
                                    photo = downloadURL;
                                    $("#uploaded_image").attr('src', photo);
                                    $(".uploaded_image").show();
                                });
                            });
                        };
                    })(f);
                    reader.readAsDataURL(f);
                },
                error(err) {
                    console.log(err.message);
                },
            });
        }

        async function loadVendorStores() {
            var select = $('#product_stores');
            if (!select.length) return;
            if (typeof $.fn.chosen !== 'undefined' && !select.parent().hasClass('chosen-container')) {
                select.chosen({ width: '100%', placeholder_text_multiple: 'Select stores' });
            }
            select.empty();
            var vendorQuery = (authRole === 'vendor')
                ? database.collection('vendors').where('author', "==", vendorUserId)
                : database.collection('vendors').where('id', "==", empVendorId);
            await vendorQuery.get().then(function(snapshots) {
                snapshots.forEach(function(doc) {
                    var d = doc.data();
                    if (d && d.id) {
                        select.append($('<option></option>').attr('value', d.id).text(d.title || d.id));
                    }
                });
                if (typeof $.fn.chosen !== 'undefined') {
                    select.trigger('chosen:updated');
                }
            });
        }

        async function getVendorId(vendorUser) {
            var vendorID = '';
            var ref;
            // For an owner the logged-in user is the vendor's author; for an employee the
            // logged-in user is NOT the author, so resolve the vendor by empVendorId instead.
            var vendorQuery = (authRole === 'vendor')
                ? database.collection('vendors').where('author', "==", vendorUser)
                : database.collection('vendors').where('id', "==", empVendorId);
            await vendorQuery.get().then(async function(
                vendorSnapshots) {
                if (vendorSnapshots.empty) {
                    return;
                }
                var vendorData = vendorSnapshots.docs[0].data();
                vendorID = vendorData.id;

                if (adminCommission) {
                    if (vendorData.hasOwnProperty('adminCommission')) {
                        var commission_type = vendorData.adminCommission.commissionType;
                        var commission_value = vendorData.adminCommission.fix_commission;
                        if (commission_type == "Percent") {
                            var commission_text = commission_value + '%';
                        } else {
                            if (currencyAtRight) {
                                commission_text = parseFloat(commission_value).toFixed(
                                    decimal_degits) + "" + currentCurrency;
                            } else {
                                commission_text = currentCurrency + "" + parseFloat(
                                    commission_value).toFixed(decimal_degits);
                            }
                        }
                        $("#admin_commision_info").show();
                        $("#admin_commision").html('{{trans("lang.admin_commission")}}: ' + commission_text);
                    }
                }

                database.collection('settings').doc('globalSettings').get().then(async function(snapshots) {
                    
                    let globalTax = snapshots.data();
                    let countryName = getCookie('vendorCountryName') ?? '';

                    if(globalTax.taxScope == "product" && countryName){
                        $(".product-taxes").removeClass('d-none');
                        $('#taxes').chosen('destroy').empty();
                        database.collection('tax').where('enable','==',true).where('scope','==','product').where('country','==',countryName).get().then(async function(snapshots) {
                            if(snapshots.docs.length > 0){
                                snapshots.docs.forEach((listval) => {
                                    var data = listval.data();
                                    let taxText = data.title + ' (';
                                    if (data.type === 'percentage') {
                                        taxText += data.tax + '%';
                                    } else {
                                        let formattedAmount = formatAmount(data.tax);
                                        if (currencyAtRight) {
                                            taxText += formattedAmount + ' ' + currentCurrency;
                                        } else {
                                            taxText += currentCurrency + formattedAmount;
                                        }
                                    }
                                    taxText += ')';
                                    $('#taxes').append(
                                        $('<option></option>')
                                            .attr('value', data.id)
                                            .attr('data-tax', encodeURIComponent(JSON.stringify(data)))
                                            .text(taxText)
                                    );
                                })
                                $('#taxes').chosen({
                                    width: '100%',
                                    placeholder_text_multiple: '{{ trans('lang.select_taxes') }}',
                                });
                            }else{
                                $(".product-taxes").addClass('d-none');        
                            }
                        });
                    }else{
                        $(".product-taxes").addClass('d-none');
                    }
                });
                
            })
            return vendorID;
        }

        function addOneFunction() {
            $("#add_ones_div").show();
            $(".save_add_one_btn").show();
        }

        function deleteAddOnesSingle(index) {
            addOnesTitle.splice(index, 1);
            addOnesPrice.splice(index, 1);
            $("#add_ones_list_iteam_" + index).hide();
        }

        function addProductSpecificationFunction() {
            $("#add_product_specification_div").show();
            $(".save_product_specification_btn").show();
        }

        function saveProductSpecificationFunction() {
            var optionlabel = $(".add_label").val();
            var optionvalue = $(".add_value").val();
            $(".add_label").val('');
            $(".add_value").val('');
            if (optionlabel != '' && optionlabel != '') {
                product_specification[optionlabel] = optionvalue;
                $(".product_specification").append(
                    '<div class="row" style="margin-top:5px;" id="add_product_specification_iteam_' + optionlabel +
                    '"><div class="col-5"><input class="form-control" type="text" value="' + optionlabel +
                    '" disabled ></div><div class="col-5"><input class="form-control" type="text" value="' +
                    optionvalue +
                    '" disabled ></div><div class="col-2"><button class="btn" type="button" onclick=deleteProductSpecificationSingle("' +
                    optionlabel + '")><span class="fa fa-trash"></span></button></div></div>');
            } else {
                alert("{{trans('lang.please_enter_label_and_value')}}");
            }
        }

        function deleteProductSpecificationSingle(index) {
            delete product_specification[index];
            $("#add_product_specification_iteam_" + index).hide();
        }

        function saveAddOneFunction() {
            var optiontitle = $(".add_ons_title").val();
            var optionPrice = $(".add_ons_price").val();
            $(".add_ons_price").val('');
            $(".add_ons_title").val('');
            if (optiontitle != '' && optionPrice != '') {
                addOnesPrice.push(optionPrice);
                addOnesTitle.push(optiontitle);
                var index = addOnesTitle.length - 1;
                $(".add_ons_list").append('<div class="row" style="margin-top:5px;" id="add_ones_list_iteam_' + index +
                    '"><div class="col-5"><input class="form-control" type="text" value="' + optiontitle +
                    '" disabled ></div><div class="col-5"><input class="form-control" type="text" value="' +
                    optionPrice +
                    '" disabled ></div><div class="col-2"><button class="btn" type="button" onclick="deleteAddOnesSingle(' +
                    index + ')"><span class="fa fa-trash"></span></button></div></div>');
            } else {
                alert("{{trans('lang.please_enter_title_and_price')}}");
            }
        }
        $(document).on("click", ".remove-btn", function() {
            var id = $(this).attr('data-id');
            var photo_remove = $(this).attr('data-img');
            $("#photo_" + id).remove();
            index = photos.indexOf(photo_remove);
            if (index > -1) {
                photos.splice(index, 1); // 2nd parameter means remove one item only
            }
        });
        async function storeVariantImageData() {
            var newPhoto = [];
            if (variant_photos.length > 0) {
                await Promise.all(variant_photos.map(async (variantPhoto, index) => {
                    variantPhoto = variantPhoto.replace(/^data:image\/[a-z]+;base64,/, "");
                    var uploadTask = await storageRef.child(variant_filename[index]).putString(
                        variantPhoto, 'base64', {
                            contentType: 'image/jpg'
                        });
                    var downloadURL = await uploadTask.ref.getDownloadURL();
                    $('[id="variant_' + variant_vIds[index] + '_url"]').val(downloadURL);
                    newPhoto.push(downloadURL);
                }));
            }
            return newPhoto;
        }

        function handleVariantFileSelect(evt, vid) {
            var f = evt.target.files[0];
            var reader = new FileReader();
            reader.onload = (function(theFile) {
                return function(e) {
                    var filePayload = e.target.result;
                    var hash = CryptoJS.SHA256(Math.random() + CryptoJS.SHA256(filePayload));
                    var val = f.name;
                    var ext = val.split('.')[1];
                    var docName = val.split('fakepath')[1];
                    var timestamp = Number(new Date());
                    var filename = (f.name).replace(/C:\\fakepath\\/i, '')
                    var filename = 'variant_' + vid + '_' + timestamp + '.' + ext;
                    variant_filename.push(filename);
                    variant_photos.push(filePayload);
                    variant_vIds.push(vid);
                    $('[id="variant_' + vid + '_image"]').empty();
                    $('[id="variant_' + vid + '_image"]').html('<img class="rounded" style="width:50px" src="' +
                        filePayload + '" alt="image"><i class="mdi mdi-delete" data-variant="' + vid +
                        '" data-img="' + filePayload + '" data-file="' + filename + '"></i>');
                };
            })(f);
            reader.readAsDataURL(f);
        }

        function selectAttribute(item_attribute = '') {
            if (item_attribute) {
                var item_attribute = $.parseJSON(atob(item_attribute));
            }
            var html = '';
            $("#item_attribute").find('option:selected').each(function() {
                var $this = $(this);
                var selected_options = [];
                if (item_attribute) {
                    $.each(item_attribute.attributes, function(index, attribute) {
                        if ($this.val() == attribute.attribute_id) {
                            selected_options.push(attribute.attribute_options);
                        }
                    });
                }
                html += '<div class="row" id="attr_' + $this.val() + '">';
                html += '<div class="col-md-3">';
                html += '<label>' + $this.text() + '</label>';
                html += '</div>';
                html += '<div class="col-lg-9">';
                html += '<input type="text" class="form-control" id="attribute_options_' + $this.val() + '" value="' + selected_options + '" placeholder="Add attribute values" data-role="tagsinput" onchange="variants_update(\'' + btoa(JSON.stringify(item_attribute)) + '\')">';
                html += '</div>';
                html += '</div>';
            });
            $("#item_attributes").html(html);
            $("#item_attributes input[data-role=tagsinput]").tagsinput();
            if ($("#item_attribute").val().length == 0) {
                $("#attributes").val('');
                $("#variants").val('');
                $("#item_variants").html('');
            }
        }

        function variants_update() {
            var html = '';
            variant_photos = [];
            variant_vIds = [];
            variant_filename = [];
            var item_attribute = $("#item_attribute").map(function(idx, ele) {
                return $(ele).val();
            }).get();
            if (item_attribute.length > 0) {
                var attributes = [];
                var attributeSet = [];
                $.each(item_attribute, function(index, attribute) {
                    var attribute_options = $("#attribute_options_" + attribute).val();
                    if (attribute_options) {
                        var attribute_options = attribute_options.split(',');
                        attribute_options = $.map(attribute_options, function(value) {
                            return value.replace(/[^a-zA-Z0-9]/g, '');
                        });
                        attributeSet.push(attribute_options);
                        attributes.push({
                            'attribute_id': attribute,
                            'attribute_options': attribute_options
                        });
                    }
                });
                $('#attributes').val(JSON.stringify(attributes));
                var variants = getCombinations(attributeSet);
                $('#variants').val(JSON.stringify(variants));
                if (attributeSet.length > 0) {
                    html += '<table class="table table-bordered">';
                    html += '<thead class="thead-light">';
                    html += '<tr>';
                    html += '<th class="text-center"><span class="control-label">{{trans("lang.variant")}}</span></th>';
                    html += '<th class="text-center"><span class="control-label">{{trans("lang.variant_price")}}</span></th>';
                    html += '<th class="text-center"><span class="control-label">{{trans("lang.variant_quantity")}}</span></th>';
                    html += '<th class="text-center"><span class="control-label">{{trans("lang.variant_image")}}</span></th>';
                    html += '</tr>';
                    html += '</thead>';
                    html += '<tbody>';
                    $.each(variants, function(index, variant) {
                        html += '<tr>';
                        html += '<td><label for="" class="control-label">' + variant + '</label></td>';
                        html += '<td>';
                        var check_variant_price = $('#price_' + variant).val() ? $('#price_' + variant).val() : 1;
                        html += '<input type="number" id="price_' + variant + '" value="' + check_variant_price +
                            '" min="0" class="form-control">';
                        html += '</td>';
                        html += '<td>';
                        var check_variant_qty = $('#price_' + variant).val() ? $('#price_' + variant).val() : -1;
                        html += '<input type="number" id="qty_' + variant + '" value="' + check_variant_qty +
                            '" min="-1" class="form-control">';
                        html += '</td>';
                        html += '<td>';
                        html += '<div class="variant-image">';
                        html += '<div class="upload">';
                        html += '<div class="image" id="variant_' + variant + '_image"></div>';
                        html += '<div class="icon"><i class="mdi mdi-cloud-upload" data-variant="' + variant +
                            '"></i></div>';
                        html += '</div>';
                        html += '<div id="variant_' + variant + '_process"></div>';
                        html += '<div class="input-file">';
                        html += '<input type="file" id="file_' + variant +
                            '" onChange="handleVariantFileSelect(event,\'' + variant +
                            '\')" class="form-control" style="display:none;">';
                        html += '<input type="hidden" id="variant_' + variant + '_url" value="">';
                        html += '</div>';
                        html += '</div>';
                        html += '</td>';
                        html += '</tr>';
                    });
                    html += '</tbody>';
                    html += '</table>';
                }
            }
            $("#item_variants").html(html);
        }

        function getCombinations(arr) {
            if (arr.length) {
                if (arr.length == 1) {
                    return arr[0];
                } else {
                    var result = [];
                    var allCasesOfRest = getCombinations(arr.slice(1));
                    for (var i = 0; i < allCasesOfRest.length; i++) {
                        for (var j = 0; j < arr[0].length; j++) {
                            result.push(arr[0][j] + '-' + allCasesOfRest[i]);
                        }
                    }
                    return result;
                }
            }
        }
        async function storeProductImageData() {
            var newPhoto = [];
            if (photos.length > 0) {
                await Promise.all(photos.map(async (productPhoto, index) => {
                    productPhoto = productPhoto.replace(/^data:image\/[a-z]+;base64,/, "");
                    var uploadTask = await storageRef.child(product_image_filename[index]).putString(
                        productPhoto, 'base64', {
                            contentType: 'image/jpg'
                        });
                    var downloadURL = await uploadTask.ref.getDownloadURL();
                    newPhoto.push(downloadURL);
                }));
            }
            return newPhoto;
        }
        $("#product_image").resizeImg({
            callback: function(base64str) {
                var val = $('#product_image').val().toLowerCase();
                var ext = val.split('.')[1];
                var docName = val.split('fakepath')[1];
                var filename = $('#product_image').val().replace(/C:\\fakepath\\/i, '')
                var timestamp = Number(new Date());
                var filename = filename.split('.')[0] + "_" + timestamp + '.' + ext;
                product_image_filename.push(filename);
                productImagesCount++;
                photos_html = '<span class="image-item" id="photo_' + productImagesCount +
                    '"><span class="remove-btn" data-id="' + productImagesCount + '" data-img="' + base64str +
                    '"><i class="fa fa-remove"></i></span><img class="rounded" width="50px" id="" height="auto" src="' +
                    base64str + '"></span>'
                $(".product_image").append(photos_html);
                photos.push(base64str);
                $("#product_image").val('');
            }
        });

        function uniqid(prefix = "", random = false) {
            const sec = Date.now() * 1000 + Math.random() * 1000;
            const id = sec.toString(16).replace(/\./g, "").padEnd(14, "0");
            return `${prefix}${id}${random? `.${Math.trunc(Math.random()*100000000)}`:""}`;
        }
    </script>
@endsection
