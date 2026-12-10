@extends('layouts.app')
@section('content')
    <div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.food_plural') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.food_table_text') }}</p>
                </div>
                <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                    <a href="{!! route('foods.global') !!}" class="btn ec-btn-ghost"><i class="mdi mdi-plus"></i> {{trans('lang.food_add_global')}}</a>
                    <a href="{!! route('foods.create') !!}" class="btn ec-head-btn"><i class="mdi mdi-plus"></i> {{ trans('lang.food_create') }}</a>
                </div>
            </div>

            <div class="card ec-card ec-filter-card mb-3">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap">
                    <div class="d-flex align-items-center">
                        <span class="ec-filter-badge"><i class="mdi mdi-filter-variant"></i></span>
                        <h5 class="mb-0 ml-2">{{ trans('lang.filters_search') }}</h5>
                    </div>
                    <div class="ec-filter-actions">
                        <button type="button" class="btn ec-btn-ghost" id="f_reset">
                            <i class="mdi mdi-refresh"></i> {{ trans('lang.reset') }}
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row ec-filter-row">
                        <div class="col-lg-4 col-md-6 mb-2">
                            <label class="ec-filter-label" for="f_search">{{ trans('lang.search') }}...</label>
                            {{-- readonly until focus: stops Chrome's password manager autofilling a saved login into the list search box. --}}
                            <input type="search" id="f_search" name="ec_list_search" class="form-control" readonly
                                   onfocus="this.removeAttribute('readonly')" autocomplete="off" autocorrect="off"
                                   autocapitalize="off" spellcheck="false" data-form-type="other" data-lpignore="true"
                                   placeholder="{{ trans('lang.search_here') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card ec-card ec-list-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h5 class="mb-0">{{ trans('lang.food_plural') }} {{ trans('lang.list') }}</h5>
                    <span id="ec-export-mount"></span>
                </div>
                <div class="card-body">
                    <div class="mb-3 d-none" id="assign-tax-container" style="display: inline-block;margin: 12px;">
                    <button type="button" class="btn btn-sm btn-warning" id="assign-taxes-btn">
                    {{ trans('lang.assign_taxes') }}
                    </button>
                    </div>

                    <div id="ec-bulk-bar" class="ec-bulk-bar mb-3" style="display:none">
                        <span class="ec-bulk-count">
                            <strong id="ec-sel-count">0</strong> {{ trans('lang.bulk_selected') }}
                        </span>
                        <div class="ec-bulk-actions">
                            <a id="deleteAll" class="btn ec-btn-ghost btn-sm ec-act-danger do_not_delete" href="javascript:void(0)"><i class="mdi mdi-delete-outline"></i> {{ trans('lang.delete') }}</a>
                            <button type="button" class="btn ec-btn-ghost btn-sm" id="ec-bulk-clear">{{ trans('lang.bulk_clear') }}</button>
                        </div>
                    </div>
                    <span class="ec-note food-limit-note"></span>
                    <div class="table-responsive">
                        <table id="example24"
                        class="display nowrap table table-hover ec-list-table"
                        cellspacing="0" width="100%">
                        <thead>
                        <tr>
                        <th class="ec-check-col"><input type="checkbox" class="ec-check" id="is_active" title="{{ trans('lang.bulk_select_all') }}"></th>
                        <th>{{ trans('lang.food_image') }}</th>
                        <th>{{ trans('lang.item_name') }}</th>
                        <th>{{ trans('lang.food_price') }}</th>
                        <th>{{ trans('lang.item_category_id') }}</th>
                        <th>{{ trans('lang.date') }}</th>
                        <th>{{ trans('lang.food_publish') }}</th>
                        <th>{{ trans('lang.actions') }}</th>
                        </tr>
                        </thead>
                        <tbody id="append_list1">
                        </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>
<div class="modal fade" id="taxModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ trans('lang.select_taxes') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="product-details mb-3">
                    <div class="box border p-3">
                        <div id="product_taxes"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-center">
                <button type="button" class="btn btn-primary" id="modal-add-taxes-btn">
                    {{ trans('lang.add_taxes') }}
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script type="text/javascript">

    var database = firebase.firestore();
    var offest = 1;
    var pagesize = 10;
    var end = null;
    var endarray = [];
    var start = null;
    var user_number = [];
    var vendorUserId = "{{ $vendorUserId }}";
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";
    var vendorId;
    var ref = database.collection('vendor_products');
    var append_list = '';
    var placeholderImage = '';
    var activeCurrencyref = database.collection('currencies').where('isActive', "==", true);
    var activeCurrency = '';
    var currencyAtRight = false;
    var decimal_degits = 0;
    let currentPermissions = {
        isActive: true   
    };

    activeCurrencyref.get().then(async function(currencySnapshots) {
        currencySnapshotsdata = currencySnapshots.docs[0].data();
        activeCurrency = currencySnapshotsdata.symbol;
        currencyAtRight = currencySnapshotsdata.symbolAtRight;
        if (currencySnapshotsdata.decimal_degits) {
            decimal_degits = currencySnapshotsdata.decimal_degits;
        }
    });

    let selectedProductIds = [];
    let globalTaxScope = null;
    (async function() {
        let globalTaxSnapshot = await database.collection('settings').doc('globalSettings').get();
        let globalTax = globalTaxSnapshot.data();
        globalTaxScope = globalTax.taxScope;
    })();

    document.addEventListener("DOMContentLoaded", async function() {       
        $('#category_search_dropdown').hide();
        if (authRole === 'employee') {               
            const perm = await getEmployeePermissionForTitle(vendorUserId, "Manage Products");

            currentPermissions = {
                isActive: perm.isActive ?? false
            };           

            if (!currentPermissions.isActive) {
                alert('{{ trans("lang.no_permission") }}');
                $('#example24').hide();
                $('.page-menu').html('<p class="text-center text-danger font-weight-bold">{{ trans("lang.no_permission") }}</p>');
                return;
            }
        }
    
        $(document.body).on('click', '.redirecttopage', function() {
            var url = $(this).attr('data-url');
            window.location.href = url;
        });
        
        var placeholder = database.collection('settings').doc('placeHolderImage');
        placeholder.get().then(async function(snapshotsimage) {
            var placeholderImageData = snapshotsimage.data();
            placeholderImage = placeholderImageData.image;
        })

        const table = $('#example24').DataTable({
                initComplete: function () {
                    $('#ec-export-mount').append($('.dt-buttons').detach());
                    // the item-limit note lives in the list band, centred between length + info
                    $('.ec-dt-note-slot').append($('.food-limit-note'));
                },
                dom: "<'row align-items-center ec-dt-top'<'col-sm-3'l><'col-sm-5 ec-dt-note-slot'><'col-sm-4 ec-dt-info'i>>rtp",   // search lives in the filter card
            pageLength: 10, // Number of rows per page
            processing: false, // Show processing indicator
            serverSide: true, // Enable server-side processing
            responsive: true,
            ajax: async function(data, callback, settings) {
                const start = data.start;
                const length = data.length;
                const searchValue = data.search.value.toLowerCase();
                const orderColumnIndex = data.order[0].column;
                const orderDirection = data.order[0].dir;
                const orderableColumns = ['', '', 'name', 'finalPrice', 'categoryName', 'createdAt',
                    '', ''
                ]; // Ensure this matches the actual column names
                const orderByField = orderableColumns[orderColumnIndex];
                if (searchValue.length >= 3 || searchValue.length === 0) {
                    $('#data-table_processing').show();
                }
                try {
                    const VendorIds = await getVendorIds(vendorUserId);
                    await applyFoodLimitNote(VendorIds);
                    const querySnapshot = await queryByVendorIds(ref, 'vendorID', VendorIds);
                    if (!querySnapshot || querySnapshot.empty) {
                        console.error("No data found in Firestore.");
                        $('#data-table_processing').hide(); // Hide loader
                        callback({
                            draw: data.draw,
                            recordsTotal: 0,
                            recordsFiltered: 0,
                            data: [] // No data
                        });
                        return;
                    }
                    let records = [];
                    let filteredRecords = [];
                    await Promise.all(querySnapshot.docs.map(async (doc) => {
                        let childData = doc.data();
                        childData.id = doc
                            .id; // Ensure the document ID is included in the data
                        var finalPrice = 0;
                        if (childData.hasOwnProperty('disPrice') && childData
                            .disPrice != '' && childData.disPrice != '0') {
                            finalPrice = childData.disPrice;
                        } else {
                            finalPrice = childData.price;
                        }
                        childData.finalPrice = parseInt(finalPrice);
                        childData.categoryName = await productCategory(childData
                            .categoryID);
                        var date = '';
                        var time = '';
                        if (childData.hasOwnProperty("createdAt") && childData
                            .expiresAt != '') {
                            try {
                                date = childData.createdAt.toDate().toDateString();
                                time = childData.createdAt.toDate()
                                    .toLocaleTimeString('en-US');
                            } catch (err) {}
                        }
                        var createdAt = date + ' ' + time;
                        childData.createDateTime=createdAt;
                        if (searchValue) {
                            if (
                                (childData.name && childData.name.toString()
                                    .toLowerCase().includes(searchValue)) ||
                                (childData.finalPrice && childData.finalPrice
                                    .toString().toLowerCase().includes(searchValue)
                                ) ||
                                (childData.categoryName && childData.categoryName
                                    .toString().toLowerCase().includes(
                                        searchValue) ||
                                    (createdAt && createdAt.toString().toLowerCase()
                                        .indexOf(searchValue) > -1)
                                )
                            ) {
                                filteredRecords.push(childData);
                            }
                        } else {
                            filteredRecords.push(childData);
                        }
                    }));
                    filteredRecords.sort((a, b) => {
                        let aValue = a[orderByField];
                        let bValue = b[orderByField];
                        if (orderByField === 'createdAt' && a[orderByField] != '' && b[
                                orderByField] != '') {
                            try {
                                aValue = a[orderByField] ? new Date(a[orderByField]
                                .toDate()).getTime() : 0;
                                bValue = b[orderByField] ? new Date(b[orderByField]
                                .toDate()).getTime() : 0;
                            } catch (err) {}
                        }
                        if (orderByField === 'finalPrice') {
                            aValue = a[orderByField] ? parseInt(a[orderByField]) : 0;
                            bValue = b[orderByField] ? parseInt(b[orderByField]) : 0;
                        } else {
                            aValue = a[orderByField] ? a[orderByField].toString()
                                .toLowerCase().trim() : '';
                            bValue = b[orderByField] ? b[orderByField].toString()
                                .toLowerCase().trim() : '';
                        }
                        if (orderDirection === 'asc') {
                            return (aValue > bValue) ? 1 : -1;
                        } else {
                            return (aValue < bValue) ? 1 : -1;
                        }
                    });
                    const totalRecords = filteredRecords.length;
                    const paginatedRecords = filteredRecords.slice(start, start + length);
                    const formattedRecords = await Promise.all(paginatedRecords.map(async (
                        childData) => {
                        return await buildHTML(childData);
                    }));
                    $('#data-table_processing').hide(); // Hide loader
                    callback({
                        draw: data.draw,
                        recordsTotal: totalRecords,
                        recordsFiltered: totalRecords,
                        data: formattedRecords
                    });
                } catch (error) {
                    console.error("Error fetching data from Firestore:", error);
                    jQuery('#overlay').hide();
                    callback({
                        draw: data.draw,
                        recordsTotal: 0,
                        recordsFiltered: 0,
                        data: []
                    });
                }
            },
            order: [5, 'asc'],
            columnDefs: [{
                    orderable: false,
                    targets: [0, 1, 6, 7]
                },
                {
                    targets: 5,
                    type: 'date',
                    render: function(data) {
                        return data;
                    }
                },
            ],
            "language": datatableLang,
        });

        function debounce(func, wait) {
            let timeout;
            const context = this;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(context, args), wait);
            };
        }

         $('#assign-tax-container').insertAfter($('#example24_length'));
    });

    $(document.body).on('change', '#selected_search', function() {
        if (jQuery(this).val() == 'category') {
            var ref_category = database.collection('vendor_categories');
            ref_category.get().then(async function(snapshots) {
                snapshots.docs.forEach((listval) => {
                    var data = listval.data();
                    $('#category_search_dropdown').append($("<option></option").attr(
                        "value", data.id).text(data.title));
                });
            });
            jQuery('#search').hide();
            jQuery('#category_search_dropdown').show();
        } else {
            jQuery('#search').show();
            jQuery('#category_search_dropdown').hide();
        }
    });

    async function buildHTML(val) {
        var html = [];
        var id = val.id;
        var route1 = '{{ route('foods.edit', ':id') }}';
        route1 = route1.replace(':id', id);
       
        html.push('<td class="ec-check-col"><input type="checkbox" id="is_open_' + id + '" class="is_open ec-check" dataId="' + id + '"></td>');
       
        if (val.photo == '' && val.photo == null) {
            html.push('<td><div class="any"><img class="rounded" style="width:50px" src="' + placeholderImage +
                '" alt="image"></div></td>');
        } else {
            html.push('<td><div class="any"><img onerror="this.onerror=null;this.src=\'' + placeholderImage +
                '\'" class="rounded" style="width:50px" src="' + val.photo + '" alt="image"></div></td>');
        }
        const tax = val.taxSetting || [];

        let tax_titles = '';

      
        if (globalTaxScope === "product" && tax.length > 0) {
            const taxDisplay = tax
                .map(t => {
                    const value = t.type === 'percentage'
                        ? `${t.tax}%`
                        : currencyAtRight
                            ? `${t.tax} ${activeCurrency}`
                            : `${activeCurrency} ${t.tax}`;

                    return `${t.title}(${value})`;
                })
                .join(', ');

            tax_titles = `<p class="d-block text-muted">Taxes: ${taxDisplay}</p>`;
        }
        html.push('<td data-url="' + route1 + '" class="redirecttopage any">' + val.name + tax_titles + '</td>');

        if (val.item_attribute && val.item_attribute.variants && val.item_attribute.variants.length > 0) {

            let originalVariantPrices = val.item_attribute.variants
            .map(v => parseFloat(v.variant_price))
            .filter(price => !isNaN(price) && price > 0);

            if (originalVariantPrices.length > 0) {

                const displayMin = Math.min(...originalVariantPrices);
                const displayMax = Math.max(...originalVariantPrices);

                let minPriceFormatted = '';
                let maxPriceFormatted = '';

                if (currencyAtRight) {
                    minPriceFormatted = parseFloat(displayMin).toFixed(decimal_degits) + '' + activeCurrency;
                    maxPriceFormatted = parseFloat(displayMax).toFixed(decimal_degits) + '' + activeCurrency;
                } else {
                    minPriceFormatted = activeCurrency + '' + parseFloat(displayMin).toFixed(decimal_degits);
                    maxPriceFormatted = activeCurrency + '' + parseFloat(displayMax).toFixed(decimal_degits);
                }

                if (displayMin === displayMax) {
                    html.push('<span class="text-green">' + minPriceFormatted + '</span>');
                } else {
                    html.push('<span class="text-green">' + minPriceFormatted + ' - ' + maxPriceFormatted + '</span>');
                }
            }
        }
        else if (val.hasOwnProperty('disPrice') && val.disPrice != '' && val.disPrice != '0') {
            if (currencyAtRight) {
                html.push('<span class="text-green">' + parseFloat(val.disPrice).toFixed(decimal_degits) + '' + activeCurrency + '  <s>' + parseFloat(val.price).toFixed(decimal_degits) + '' + activeCurrency + '</s></span>');
            } else {
                html.push('<span class="text-green">' + activeCurrency + parseFloat(val.disPrice).toFixed(decimal_degits) + '  <s>' + activeCurrency + '' + parseFloat(val.price).toFixed(decimal_degits) + '</s></span>');
            }
        } else {
            if (currencyAtRight) {
                html.push('<span class="text-green">' + parseFloat(val.price).toFixed(decimal_degits) + '' + activeCurrency + '</span>');
            } else {
                html.push('<span class="text-green">' + activeCurrency + '' + parseFloat(val.price).toFixed(decimal_degits) + '</span>');

            }
        }
        
        html.push('<td class="category_' + val.categoryID + '">' + val.categoryName + '</td>');
        html.push('<td>'+val.createDateTime+'</td>');
        if (val.publish) {
            html.push('<td><label class="switch"><input type="checkbox" checked id="' + val.id +
                '" name="publish"><span class="slider round"></span></label></td>');
        } else {
            html.push('<td><label class="switch"><input type="checkbox" id="' + val.id +
                '" name="publish"><span class="slider round"></span></label></td>');
        }
        var action = '';
        action = action + '<span class="action-btn ec-actions"><a href="' + route1 + '" class="ec-act"><i class="mdi mdi-lead-pencil"></i></a>';
        
        action = action + '<a id="' + val.id +
            '" class="do_not_delete ec-act ec-act-danger" name="food-delete" href="javascript:void(0)"><i class="mdi mdi-delete-outline"></i></a>';
        
        action = action + '</span>';
        html.push(action);
        return html;
    }
    $(document).on("click", "input[name='publish']", function(e) {
        var ischeck = $(this).is(':checked');
        var id = this.id;
        if (ischeck) {
            database.collection('vendor_products').doc(id).update({
                'publish': true
            }).then(function(result) {});
        } else {
            database.collection('vendor_products').doc(id).update({
                'publish': false
            }).then(function(result) {});
        }
    });

    $("#is_active").click(function() {
        $("#example24 .is_open").prop('checked', $(this).prop('checked')).trigger('change');
    });
    
    $("#deleteAll").click(function() {
        if ($('#example24 .is_open:checked').length) {
            ecConfirm('{{trans("lang.are_you_sure_want_to_delete_selected_data")}}').then(async function (ecOk) {
 if (!ecOk) return;
                jQuery("#data-table_processing").show();
                $('#example24 .is_open:checked').each(async function() {
                    var dataId = $(this).attr('dataId');
                    await deleteDocumentWithImage('vendor_products', dataId, 'photo', 'photos');
                    window.location.reload();
                });
            });
        } else {
            alert('{{trans("lang.please_select_any_one_record")}}');
        }
    });

    async function productCategory(category) {
        var productCategory = '';
        await database.collection('vendor_categories').where("id", "==", category).get().then(async function(
            snapshotss) {
            if (snapshotss.docs[0]) {
                var category_data = snapshotss.docs[0].data();
                productCategory = category_data.title;
            }
        });
        return productCategory;
    }

    $(document).on("click", "a[name='food-delete']", async function(e) {
        jQuery("#data-table_processing").show();
        var id = this.id;
        await deleteDocumentWithImage('vendor_products', id, 'photo', 'photos');
        window.location.reload();
    });
    
    // ── multi-store helpers ─────────────────────────────────────────────────
    // Every store this account owns (vendors.author == uid), primary pointer
    // first then title/id so the order is stable. A vendor with several stores
    // gets ALL of their products in the table below.
    async function getVendorIds(vendorUser) {
        let stores = [];
        const role = (typeof authRole !== 'undefined' && authRole) ? authRole : 'vendor';
        if (role === 'vendor') {
            const snap = await database.collection('vendors').where('author', '==', vendorUser).get();
            snap.docs.forEach(function (doc) {
                const data = doc.data();
                stores.push({id: data.id || doc.id, title: (data.title || '') + ''});
            });
            stores.sort(function (a, b) {
                const byTitle = a.title.localeCompare(b.title);
                return byTitle !== 0 ? byTitle : a.id.localeCompare(b.id);
            });
            let primary = null;
            try {
                const userSnap = await database.collection('users').doc(vendorUser).get();
                primary = userSnap.exists ? (userSnap.data().vendorID || null) : null;
            } catch (e) {
                console.error('getVendorIds: could not read user doc', e);
            }
            if (primary) {
                const idx = stores.findIndex(function (s) { return s.id === primary; });
                if (idx > 0) {
                    stores.unshift(stores.splice(idx, 1)[0]);
                } else if (idx < 0) {
                    stores.unshift({id: primary, title: ''});
                }
            }
        } else if (typeof empVendorId !== 'undefined' && empVendorId) {
            stores = [{id: empVendorId, title: ''}];
        }
        return stores.map(function (s) { return s.id; });
    }

    // One query per store merged into a snapshot-shaped object (.docs/.empty/
    // .size/.forEach) so every existing caller keeps working. One store = one
    // query, i.e. exactly the previous cost.
    async function queryByVendorIds(base, field, ids, chain) {
        const list = (ids || []).filter(Boolean);
        if (!list.length) {
            return {docs: [], empty: true, size: 0, forEach: function () {}};
        }
        const snaps = await Promise.all(list.map(function (id) {
            let q = base.where(field, '==', id);
            if (typeof chain === 'function') {
                q = chain(q);
            }
            return q.get();
        }));
        const docs = [];
        snaps.forEach(function (snap) {
            snap.forEach(function (doc) { docs.push(doc); });
        });
        return {
            docs: docs,
            size: docs.length,
            empty: docs.length === 0,
            forEach: function (cb) { docs.forEach(cb); }
        };
    }

    // Subscription item limit + product-tax note. Both describe the STORE the
    // owner is working in, so they are read once for the primary store (first
    // fallback) instead of once per store on every table redraw.
    var foodLimitNoteLoaded = false;
    async function applyFoodLimitNote(vendorIds) {
        if (foodLimitNoteLoaded || !vendorIds || !vendorIds.length) {
            return;
        }
        foodLimitNoteLoaded = true;
        try {
            const vendorSnap = await database.collection('vendors').doc(vendorIds[0]).get();
            const vendorData = vendorSnap.exists ? vendorSnap.data() : null;

            const subscriptionSnap = await database.collection('settings').doc('restaurant').get();
            const subscriptionSetting = subscriptionSnap.data();
            const subscriptionModel = subscriptionSetting?.subscription_model === true;

            if (subscriptionModel && vendorData && vendorData.subscription_plan && vendorData.subscription_plan.itemLimit) {
                const itemLimit = vendorData.subscription_plan.itemLimit;
                if (itemLimit !== '-1') {
                    $('.food-limit-note').html(
                        `{{ trans('lang.note') }} :
                        {{ trans('lang.your_food_limit_is') }} ${itemLimit}
                        {{ trans('lang.so_only_first') }} ${itemLimit}
                        {{ trans('lang.foods_will_visible_to_customer') }}`
                    );
                }
            }

            let countryName = getCookie('vendorCountryName') ?? '';
            if (globalTaxScope == "product" && countryName) {
                const taxSnapshots = await database.collection('tax').where('enable', '==', true).where('scope', '==', 'product').where('country', '==', countryName).get();
                if (taxSnapshots.docs.length > 0) {
                    window.taxSnapshots = taxSnapshots;
                    $('#assign-tax-container').removeClass('d-none');
                }
            }
        } catch (e) {
            console.error('applyFoodLimitNote error:', e);
            foodLimitNoteLoaded = false;
        }
    }

    $('#assign-taxes-btn').on('click', async function() {

        $('#data-table_processing').show();

        $("#example24 .is_open:checked").each(function () {
            selectedProductIds.push($(this).attr('dataId'));
        });

        if (!selectedProductIds.length) {
            Swal.fire({ icon: 'warning', text: 'No products selected.' });
            $('#data-table_processing').hide();
            return;
        }

        let taxesHtml = '';
        window.taxSnapshots.docs.forEach((doc) => {
            let data = doc.data();
            let taxText = data.title + ' (';
            if (data.type === 'percentage') {
                taxText += data.tax + '%';
            } else {
                if (currencyAtRight) {
                    taxText += parseFloat(data.tax).toFixed(decimal_degits) + ' ' + activeCurrency;
                } else {
                    taxText += activeCurrency + parseFloat(data.tax).toFixed(decimal_degits);
                }
            }
            taxText += ')';
            let taxData = encodeURIComponent(JSON.stringify(data));
            taxesHtml += `
                <div class="form-check mb-2">
                    <input class="form-check-input product-tax"
                        type="checkbox"
                        data-tax='${taxData}'
                        id="tax_${doc.id}">
                    <label class="form-check-label" for="tax_${doc.id}">${taxText}</label>
                </div>
            `;
        });

        $('#product_taxes').html(taxesHtml);
        $('.product-tax').prop('checked', false);
        $('#taxModal').modal('show');
        $('#data-table_processing').hide();
    });

    $('#modal-add-taxes-btn').on('click', async function() {
        $('#taxModal').modal('hide');
        let selectedTaxes = [];
        $('.product-tax:checked').each(function () {
            let taxObj = $(this).data('tax');
            taxObj = JSON.parse(decodeURIComponent(taxObj));
            selectedTaxes.push(taxObj);
        });
        Swal.fire({
            title: 'Assigning taxes...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        try {
            for (let productId of selectedProductIds) {
                const productRef = database.collection('vendor_products').doc(productId);
                await productRef.update({ taxSetting: selectedTaxes });
            }
            Swal.fire({
                icon: 'success',
                title: 'Taxes assigned successfully!',
                showConfirmButton: false,
                timer: 2000
            }).then(() => {
                location.reload();
            });
        } catch (error) {
            console.error(error);
            Swal.fire({ icon: 'error', text: 'Error assigning taxes.' });
        }
    });

</script>


<script>
    // ── ec listing wiring (design-system port) ────────────────────────────────
    // #f_search drives the table (DataTables' own box is off in the dom string);
    // the bulk bar shows once a row is ticked, and #deleteAll keeps its old id.
    $(function () {
        var $t = $('#example24');
        var _ecSearchTimer = null;
        $('#f_search').on('keyup search input', function () {
            var term = this.value;
            clearTimeout(_ecSearchTimer);
            _ecSearchTimer = setTimeout(function () {
                if (!$.fn.DataTable.isDataTable($t)) return;
                var dt = $t.DataTable();
                if (dt.search() !== term) dt.search(term).draw();
            }, 300);
        });
        $('#f_reset').on('click', function () {
            $('#f_search').val('');
            if ($.fn.DataTable.isDataTable($t)) $t.DataTable().search('').draw();
        });
        function ecRefreshBulkBar() {
            var n = $t.find('.is_open:checked').length;
            $('#ec-sel-count').text(n);
            $('#ec-bulk-bar').toggle(n > 0);
            var total = $t.find('.is_open').length;
            $('#is_active').prop('checked', total > 0 && n === total);
        }
        $t.on('change', '.is_open', ecRefreshBulkBar);
        $t.on('draw.dt', ecRefreshBulkBar);
        $('#is_active').on('change', ecRefreshBulkBar);
        $('#ec-bulk-clear').on('click', function () {
            $t.find('.is_open').prop('checked', false);
            $('#is_active').prop('checked', false);
            ecRefreshBulkBar();
        });
    });
</script>
@endsection
