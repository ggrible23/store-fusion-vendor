@extends('layouts.app')

@section('content')

<div class="page-wrapper listings-page">
<div class="container-fluid">
    <div class="ec-page-head mb-4">
        <div class="ec-page-head-text">
            <h3 class="mb-1 restaurantTitle">{{trans('lang.admin_food_items')}}</h3>
            <p class="mb-0 text-muted">{{trans('lang.food_table_text')}}</p>
        </div>
        <a href="{!! route('foods') !!}" class="btn ec-btn-ghost"><i class="mdi mdi-arrow-left"></i> {{trans('lang.food_plural')}}</a>
    </div>

    <div id="data-table_processing" class="dataTables_processing panel panel-default" style="display: none;">
        {{trans('lang.processing')}}
    </div>
    <div class="card ec-card ec-filter-card mb-3">
        <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
            <div class="d-flex align-items-center">
                <span class="ec-filter-badge"><i class="mdi mdi-filter-variant"></i></span>
                <h5 class="mb-0 ml-2">{{ trans('lang.filters_search') }}</h5>
            </div>
        </div>
        <div class="card-body">
            <div class="row ec-filter-row">
                <div class="col-lg-6 col-md-8 mb-2">
                    <label class="ec-filter-label" for="search-product">{{ trans('lang.search') }}...</label>
                    <div class="form-group mb-0" id="search-box">
                        <input type="text" name="search-product" id="search-product" class="form-control" placeholder="{{trans('lang.search_products')}}" autocomplete="off">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card ec-card ec-list-card ec-global-menu">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h5 class="mb-0">{{trans('lang.admin_food_items')}}</h5>
        </div>
        <div class="card-body">
            <div class="row gm-grid" id="product-list">
            </div>
            <div class="pagination-container mt-3">
                <div class="d-flex justify-content-center">
                    <nav aria-label="Page navigation">
                        <ul class="pagination" id="pagination-numbers"></ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@section('scripts')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

    var database = firebase.firestore();
    var refProducts = database.collection('admin_products').where('publish','==',true);
    var refUsers = database.collection('users');    
    var pageSize = 12;   
    var currentPage = 1;
    var totalPages = 1;
    var pageCursors = {}; 
    
    var activeVendorId = "{{ $vendorUserId }}";
    
    var searchText = "";
    var isCommissionEnabled;
    var commissionType;
    var commissionValue;
    let selectedProductId = null;
    let selectedProductTaxes = [];
    
    var placeholderImage = '';
    var placeholder = database.collection('settings').doc('placeHolderImage');
    var refCurrency = database.collection('currencies').where('isActive', '==', true);    

    var subscriptionModel = false;
    var createdItem = 0;
    var itemLimit = '-1';

    document.addEventListener('DOMContentLoaded', async function() {   
        
        refUsers.doc(activeVendorId).get().then(async function(userSnap){
            var userData = userSnap.data();            
            activeVendorId = userData.vendorID;

            var subscriptionBusinessModel = database.collection('settings').doc("restaurant");
            await subscriptionBusinessModel.get().then(async function(snapshots) {
                var subscriptionSetting = snapshots.data();
                if (subscriptionSetting.subscription_model == true) {
                    subscriptionModel = true;
                }
            });
            if (subscriptionModel) {
                if (userData.hasOwnProperty('subscription_plan') && userData.subscription_plan != null && userData.subscription_plan != '') {
                    itemLimit = userData.subscription_plan.itemLimit;
                }
                itemCountRef = await database.collection('vendor_products').where('vendorID', '==', activeVendorId).get();
                createdItem = itemCountRef.size;
            }
        })

        placeholder.get().then(async function (snapshotsimage) {            
            var placeholderImageData = snapshotsimage.data();            
            placeholderImage = placeholderImageData.image;
        });

        refCurrency.get().then(async function (snapshots) {
            var currencyData = snapshots.docs[0].data();
            currentCurrency = currencyData.symbol;
            currencyAtRight = currencyData.symbolAtRight;
            if (currencyData.decimal_degits) {
                decimal_degits = currencyData.decimal_degits;
            }
        });
        
        $('#data-table_processing').show();
        
        await loadProducts();
        
        function resetPagination() {
            currentPage = 1;
            pageCursors = {};
            lastVisible = null;
            isLastPage = false;
        }            

        let debounceTimeout;
      
        $('#search-product').on('input', function () {
            clearTimeout(debounceTimeout);
            debounceTimeout = setTimeout(async () => {
                searchText = $(this).val().trim().toLowerCase();
                currentPage = 1;
                pageCursors = {};
                await loadProducts(1);
            }, 300);
        });  
        
    });
 
    async function loadProducts(page = 1) {

        $('#data-table_processing').show();

        if (!activeVendorId) {
            $('#product-list').html(`
                <div class="col-12 d-flex justify-content-center align-items-center" style="min-height:150px;">
                    <p class="text-center w-100 text-muted">
                        {{ trans('lang.select_restaurant_to_browse') }}
                    </p>
                </div>
            `);
            $('#pagination-numbers').html('');
            $('#data-table_processing').hide();
            return;
        }

        currentPage = page;
        
        try {
            let query = refProducts;

            let docs = [];

            if (searchText) {
                const snapshot = await query.get();
                const allDocs = snapshot.docs;

                const matched = allDocs.filter((doc) => {
                    const data = doc.data();
                    return data.name && data.name.toLowerCase().includes(searchText.toLowerCase());
                });

                totalPages = Math.ceil(matched.length / pageSize);
                docs = matched.slice((page - 1) * pageSize, page * pageSize);
            } else {
                query = query.orderBy('name').limit(pageSize + 1);

                if (page > 1 && pageCursors[page - 1]) {
                    query = query.startAfter(pageCursors[page - 1]);
                }

                const snapshot = await query.get();
                docs = snapshot.docs;

                if (docs.length > pageSize) {
                    pageCursors[page] = docs[pageSize - 1];
                    docs = docs.slice(0, pageSize);
                } else {
                    pageCursors[page] = null;
                }

                totalPages = pageCursors[page] ? currentPage + 1 : currentPage;
            }

            let html = '';
            if (docs.length === 0) {
                $('#product-list').html(`
                    <div class="col-12 d-flex justify-content-center align-items-center" style="min-height:150px;">
                        <p class="text-center w-100">{{ trans("lang.no_products_found") }}</p>
                    </div>
                `);
                $('#pagination-numbers').html('');
                $('#data-table_processing').hide();
                return;
            }

            // Helper to format price
            function formatPrice(amount) {
                const formatted = parseFloat(amount).toFixed(decimal_degits);
                return currencyAtRight 
                    ? `${formatted}${currentCurrency}` 
                    : `${currentCurrency}${formatted}`;
            }
          
            docs.forEach((doc) => {
                const data = doc.data();
                const id = doc.id;
                const name = data.name || 'Unnamed';
                const photo = data.photo || placeholderImage;

                let priceHtmlContent = '';
                let originalCartPrice = 0; // ← This is what goes to hidden input (original price)                

                function formatPrice(amount) {
                    const formatted = parseFloat(amount).toFixed(decimal_degits);
                    return currencyAtRight 
                        ? `${formatted}${currentCurrency}` 
                        : `${currentCurrency}${formatted}`;
                }

                // Case 1: Product with disPrice (no variants)
                if (data.disPrice && data.disPrice !== '0' && data.disPrice !== "" && !data.item_attribute) {
                    let originalPrice = parseFloat(data.price || 0);
                    let discountedPrice = parseFloat(data.disPrice);

                    originalCartPrice = discountedPrice; // ← Store original discounted price

                    let displayOriginal = originalPrice;
                    let displayDiscounted = discountedPrice;

                    priceHtmlContent = `${formatPrice(displayDiscounted)} <s>${formatPrice(displayOriginal)}</s>`;
                } 
                // Case 2: Product with variants
                else if (data.item_attribute && data.item_attribute.variants && data.item_attribute.variants.length > 0) {
                    let originalVariantPrices = data.item_attribute.variants.map(v => parseFloat(v.variant_price || 0));
                    let displayVariantPrices = originalVariantPrices.map(price => 
                        // isCommissionEnabled ? applyCommission(price) : price
                        isCommissionEnabled ? price : price
                    );

                    const displayMin = Math.min(...displayVariantPrices);
                    const displayMax = Math.max(...displayVariantPrices);

                    if (displayMin === displayMax) {
                        priceHtmlContent = formatPrice(displayMax);
                    } else {
                        priceHtmlContent = `${formatPrice(displayMin)} - ${formatPrice(displayMax)}`;
                    }

                    // Store the ORIGINAL lowest price (without commission)
                    originalCartPrice = Math.min(...originalVariantPrices);
                } 
                // Case 3: Regular product
                else {
                    let originalPrice = parseFloat(data.price || 0);
                    originalCartPrice = originalPrice;

                    let displayPrice = isCommissionEnabled ? originalPrice : originalPrice;
                    priceHtmlContent = formatPrice(displayPrice);
                }

                let route1 = '{{route("foods.edit",":id")}}'.replace(':id', id);

                html += `
                    <div class="col-xl-3 col-lg-4 col-md-6 mb-3">
                        <div class="gm-item">
                            <div class="gm-item-img">
                                <img class="item-image" src="${photo}" alt="${name}" onerror="this.onerror=null;this.src='${placeholderImage}';">
                            </div>
                            <div class="gm-item-body">
                                <h3 class="gm-item-title shop-item-title h6 mb-1" title="${name}">${name}</h3>
                                <div class="gm-item-price shop-price">${priceHtmlContent}</div>
                                <button type="button" class="btn ec-btn-brand btn-block gm-item-btn add_to_store_btn" data-id="${id}"><i class="mdi mdi-plus"></i> {{trans('lang.add_restaurant')}}</button>
                            </div>
                        </div>
                    </div>
                `;
            });

            $('#product-list').html(html);
            renderPagination();

        } catch (error) {
            console.error("Error loading products:", error);
        } finally {
            $('#data-table_processing').hide();
        }
        $('#data-table_processing').hide();
    }


    function renderPagination() {
        let paginationHtml = '';
        // Previous button
        paginationHtml += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="loadProducts(${currentPage - 1})">{{trans('lang.previous')}}</a>
        </li>`;
        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            paginationHtml += `<li class="page-item ${currentPage === i ? 'active' : ''}">
                <a class="page-link" href="#" onclick="loadProducts(${i})">${i}</a>
            </li>`;
        }
        // Next button
        paginationHtml += `<li class="page-item ${currentPage >= totalPages ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="loadProducts(${currentPage + 1})">{{trans('lang.next')}}</a>
        </li>`;
        $('#pagination-numbers').html(paginationHtml);
    }


    $(document).on('click', '.add_to_store_btn', async function () {

        $('#data-table_processing').show();

        if (!activeVendorId) {
            $('#data-table_processing').hide();
            Swal.fire({ icon: 'error', text: '{{trans('lang.vendor_not_found')}}' });
            return;
        }

        if (parseInt(itemLimit) != -1 && parseInt(createdItem) >= parseInt(itemLimit)) {
            $('#data-table_processing').hide();
            Swal.fire({ icon: 'error', text: '{{ trans('lang.create_food_limit_exceed') }}' });
            return;
        }

        selectedProductId = $(this).data('id');

        let globalTaxSnapshot = await database.collection('settings').doc('globalSettings').get();
        let globalTax = globalTaxSnapshot.data();
        let countryName = getCookie('vendorCountryName') ?? '';
        
        if(globalTax.taxScope == "product" && countryName){

            let taxSnapshots = await database.collection('tax').where('enable','==',true).where('scope','==','product').where('country','==',countryName).get();
            let taxesHtml = '';
            if(taxSnapshots.docs.length > 0){
                taxSnapshots.docs.forEach((doc) => {
                    let data = doc.data();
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
                    taxesHtml += `
                        <div class="form-check mb-2">
                            <input class="form-check-input product-tax" type="checkbox" data-tax="${encodeURIComponent(JSON.stringify(data))}" id="tax_${doc.id}">
                            <label class="form-check-label" for="tax_${doc.id}">${taxText}</label>
                        </div>
                    `;
                });
                $('#product_taxes').html(taxesHtml);
                $('#data-table_processing').hide();
                $('#taxModal').modal('show');
                return false;
            }else{
                addProductToVendor(selectedProductId, []);
                return false;
            }
        }
        
        addProductToVendor(selectedProductId, []);
    });

    $(document).on('click', '#modal-add-taxes-btn', function () {
        $('#data-table_processing').show();
        selectedProductTaxes = [];
        $('.product-tax:checked').each(function () {
            let taxObj = $(this).data('tax');
            taxObj = JSON.parse(decodeURIComponent(taxObj));
            selectedProductTaxes.push(taxObj);
        });
        $('#taxModal').modal('hide');
        addProductToVendor(selectedProductId, selectedProductTaxes);
    });

    async function addProductToVendor(productId, taxes) {

        try {

            let docSnap = await database.collection('admin_products').doc(productId).get();
            let productData = docSnap.data();

            let vendorProductRef = database.collection('vendor_products').doc();

            productData.id = vendorProductRef.id;
            productData.vendorID = activeVendorId;
            productData.adminProductId = productId;
            productData.createdAt = firebase.firestore.FieldValue.serverTimestamp();
            productData.taxSetting = taxes;
            productData.hasTax = taxes.length > 0;

            await vendorProductRef.set(productData);

            $('#data-table_processing').hide();
            Swal.fire({
                icon: 'success',
                title: '{{ trans("lang.product_added_success") }}',
                showConfirmButton: false,
                timer: 2000
            }).then(() => {
                location.reload();
            });

        } catch (error) {
            console.error(error);
            Swal.fire({ icon: 'error', text: 'Something went wrong' });
        }
    }

    function formatAmount(amount) {
        let num = parseFloat(amount) || 0;
        return num.toFixed(decimal_degits);
    }
    
</script>

@endsection
