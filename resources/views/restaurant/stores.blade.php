@extends('layouts.app')
@section('content')

<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
        <div class="ec-page-head mb-4">
            <div class="ec-page-head-text">
                <h3 class="mb-1">{{ trans('lang.my_stores') }}</h3>
                <p class="mb-0 text-muted">{{ trans('lang.restaurant_edit_desc') }}</p>
            </div>
            <div class="d-flex align-items-center flex-wrap">
                <span class="badge badge-light border mr-2 px-3 py-2" id="storeCountChip" style="display:none;font-size:13px;font-weight:500;">
                    <i class="mdi mdi-store-outline"></i> <span id="storeCountText"></span>
                </span>
                <span class="text-muted mr-2" id="storeLimitNote" style="display:none;font-size:13px;">
                    <i class="mdi mdi-information-outline"></i> <span id="storeLimitNoteText"></span>
                </span>
                <a href="{!! route('stores.create') !!}" id="createStoreBtn" class="btn ec-btn-brand mr-2">
                    <i class="mdi mdi-plus"></i> {{ trans('lang.create_store') }}
                </a>
                <a href="{!! route('dashboard') !!}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.dashboard') }}
                </a>
            </div>
        </div>
        <div class="error_top"></div>

        <div class="card ec-card ec-form-card mb-3">
            <div class="card-header d-flex align-items-center">
                <span class="ec-filter-badge"><i class="mdi mdi-storefront-outline"></i></span>
                <h5 class="mb-0 ml-2">{{ trans('lang.my_stores') }}</h5>
            </div>
            <div class="card-body">
                <div id="storesLoading" class="text-center py-5 text-muted">
                    <div class="spinner-border text-primary mb-2" role="status"></div>
                    <p class="mb-0">{{ trans('lang.loading_stores') }}</p>
                </div>

                <div id="storesError" class="text-center py-5" style="display:none;">
                    <p class="mb-2"><i class="mdi mdi-alert-circle-outline text-danger" style="font-size:2rem;"></i></p>
                    <p class="mb-3 text-muted">{{ trans('lang.error_loading_stores') }}</p>
                    <button type="button" class="btn ec-btn-ghost" onclick="loadStores()">{{ trans('lang.reload') }}</button>
                </div>

                <div id="storesEmpty" class="text-center py-5" style="display:none;">
                    <p class="mb-2"><i class="mdi mdi-storefront-outline text-muted" style="font-size:3rem;"></i></p>
                    <p class="mb-1 font-weight-bold">{{ trans('lang.no_stores_yet') }}</p>
                    <p class="mb-3 text-muted">{{ trans('lang.create_your_first_store') }}</p>
                    <a href="{!! route('stores.create') !!}" id="createStoreBtnEmpty" class="btn ec-btn-brand">
                        <i class="mdi mdi-plus"></i> {{ trans('lang.create_store') }}
                    </a>
                </div>

                <div id="storesGrid" class="row" style="display:none;"></div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')

<script>
    var database = firebase.firestore();
    var vendorUserId = "{{ $vendorUserId }}";
    var authRole = "{{ $authRole }}";
    var empVendorId = "{{ $empVendorId }}";
    var editStoreBase = "{{ route('stores.edit') }}";
    var placeholderImage = '';
    var storeLimit = 5;          // platform default (StoreService::DEFAULT_LIMIT), Admin config overrides
    var loadedStoreCount = null; // stores currently known to this page

    function fetchStoreLimit(authorId) {
        var globalFallback = function() {
            return database.collection('settings').doc('store_settings').get().then(function(snap) {
                var v = snap.exists ? parseInt(snap.data().max_stores_per_vendor, 10) : NaN;
                return (isFinite(v) && v >= 1) ? v : 5;
            }).catch(function() {
                return 5;
            });
        };
        if (!authorId) {
            return globalFallback().then(function(v) { storeLimit = v; return v; });
        }
        // Per-vendor override (Admin → Vendor Profile → Stores) first,
        // then the global fallback, then the platform default of 5.
        return database.collection('users').doc(authorId).get().then(function(snap) {
            var v = snap.exists ? parseInt(snap.data().maxStoresAllowed, 10) : NaN;
            return (isFinite(v) && v >= 1) ? v : null;
        }).catch(function() {
            return null;
        }).then(function(perVendor) {
            if (perVendor !== null) {
                return perVendor;
            }
            return globalFallback();
        }).then(function(v) {
            storeLimit = v;
            return v;
        });
    }

    function limitText(template, current) {
        return String(template).replace('{current}', current).replace('{max}', storeLimit);
    }

    function applyLimitUi(current) {
        $('#storeCountChip').show();
        $('#storeCountText').text(limitText("{{ trans('lang.stores_count_of') }}", current));
        var atLimit = current >= storeLimit;
        $('#createStoreBtn, #createStoreBtnEmpty').toggleClass('d-none', atLimit);
        $('#storeLimitNote').toggle(atLimit);
        if (atLimit) {
            $('#storeLimitNoteText').text(limitText("{{ trans('lang.store_limit_reached') }}", current));
        }
    }

    // After a delete: if the account's primary store pointer referenced the
    // removed store, repoint it at a remaining store (or clear it) so the
    // rest of the panel never scopes to a deleted document.
    function repairPrimaryStorePointer(ownerAuthor, deletedId, replacementId) {
        if (!ownerAuthor) { return; }
        var userRef = database.collection('users').doc(ownerAuthor);
        userRef.get().then(function(u) {
            if (u.exists && u.data().vendorID === deletedId) {
                return userRef.update({ 'vendorID': replacementId || '' });
            }
        }).catch(function(err) {
            console.error('ERR repair primary store pointer', err);
        });
    }

    $(function() {
        database.collection('settings').doc('placeHolderImage').get().then(function(s) {
            if (s.exists) {
                placeholderImage = s.data().image || '';
            }
        });

        loadStores();
    });

    function loadStores() {
        $('#storesLoading').show();
        $('#storesError').hide();
        $('#storesEmpty').hide();
        $('#storesGrid').hide().empty();

        resolveOwnerAuthor().then(function(authorId) {
            if (!authorId) {
                $('#storesLoading').hide();
                $('#storesEmpty').show();
                return;
            }
            Promise.all([
                database.collection('vendors').where('author', '==', authorId).get(),
                fetchStoreLimit(authorId)
            ]).then(function(results) {
                var snapshots = results[0];
                $('#storesLoading').hide();
                var stores = [];
                snapshots.docs.forEach(function(doc) {
                    var data = doc.data();
                    if (!data || data.author !== authorId) {
                        return;
                    }
                    stores.push({
                        id: data.id || doc.id,
                        title: data.title || '',
                        location: data.location || '',
                        latitude: data.latitude,
                        longitude: data.longitude,
                        reststatus: data.reststatus === true,
                        photo: data.photo || (data.photos && data.photos.length ? data.photos[0] : '')
                    });
                });
                stores.sort(function(a, b) {
                    return (a.title || '').localeCompare(b.title || '');
                });

                loadedStoreCount = stores.length;
                applyLimitUi(stores.length);
                if (!stores.length) {
                    $('#storesEmpty').show();
                    return;
                }
                renderStores(stores);
            }).catch(function(err) {
                console.error('ERR loadStores', err);
                $('#storesLoading').hide();
                $('#storesError').show();
            });
        });
    }

    function resolveOwnerAuthor() {
        return new Promise(function(resolve) {
            if (authRole === 'vendor') {
                resolve(vendorUserId);
                return;
            }
            if (!empVendorId) {
                resolve(null);
                return;
            }
            database.collection('vendors').doc(empVendorId).get().then(function(s) {
                resolve(s.exists ? (s.data().author || null) : null);
            }).catch(function() {
                resolve(null);
            });
        });
    }

    function renderStores(stores) {
        var $grid = $('#storesGrid');
        $.each(stores, function(i, store) {
            var hasCoords = store.latitude != null && store.longitude != null &&
                !isNaN(parseFloat(store.latitude)) && !isNaN(parseFloat(store.longitude)) &&
                store.latitude >= -90 && store.latitude <= 90 && store.longitude >= -180 && store.longitude <= 180;

            var statusBadge = store.reststatus ?
                '<span class="badge badge-success">{{ trans('lang.store_online') }}</span>' :
                '<span class="badge badge-secondary">{{ trans('lang.store_offline') }}</span>';

            var coordsBadge = hasCoords ?
                '<span class="badge badge-light">{{ trans('lang.restaurant_latitude') }}: ' + store.latitude + ', {{ trans('lang.restaurant_longitude') }}: ' + store.longitude + '</span>' :
                '<span class="badge badge-warning">{{ trans('lang.stores_map_empty') }}</span>';

            var card = '' +
                '<div class="col-md-12 mb-3" id="store-card-' + store.id + '">' +
                    '<div class="card h-100 ec-card">' +
                        '<div class="card-body">' +
                            '<div class="d-flex align-items-start mb-2">' +
                                '<div class="mr-3">' +
                                    '<img src="' + (store.photo || placeholderImage) + '" onerror="this.onerror=null;this.src=\'' + placeholderImage + '\'" width="64" height="64" class="rounded" style="object-fit:cover;">' +
                                '</div>' +
                                '<div class="flex-grow-1 min-width-0">' +
                                    '<h5 class="mb-1 text-truncate">' + escapeHtml(store.title) + '</h5>' +
                                    '<p class="mb-1 text-muted"><i class="mdi mdi-map-marker-outline"></i> ' + escapeHtml(store.location || '—') + '</p>' +
                                    '<div>' + statusBadge + '</div>' +
                                '</div>' +
                            '</div>' +
                            '<div class="mb-2">' + coordsBadge + '</div>' +
                            '<div class="d-flex flex-wrap">' +
                                '<a href="' + editStoreBase + '?store=' + encodeURIComponent(store.id) + '" class="btn ec-btn-brand btn-sm mr-2 mb-1"><i class="mdi mdi-pencil-outline"></i> {{ trans('lang.edit') }}</a>' +
                                '<button type="button" class="btn ' + (store.reststatus ? 'btn-outline-secondary' : 'btn-outline-success') + ' btn-sm mr-2 mb-1 toggle-online" data-id="' + store.id + '" data-status="' + (store.reststatus ? '1' : '0') + '">' +
                                    (store.reststatus ? '<i class="mdi mdi-power-off"></i> {{ trans('lang.set_offline') }}' : '<i class="mdi mdi-power"></i> {{ trans('lang.set_online') }}') +
                                '</button>' +
                                '<button type="button" class="btn btn-outline-danger btn-sm mb-1 delete-store" data-id="' + store.id + '"><i class="mdi mdi-trash-can-outline"></i> {{ trans('lang.delete') }}</button>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>';

            $grid.append(card);
        });
        $grid.show();
    }

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    $(document).on('click', '.toggle-online', function() {
        var $btn = $(this);
        var id = $btn.attr('data-id');
        var status = $btn.attr('data-status') === '1';
        var target = !status;
        settifyStoreStatus(id, target).then(function() {
            $btn.attr('data-status', target ? '1' : '0');
            if (target) {
                $btn.removeClass('btn-outline-success').addClass('btn-outline-secondary');
                $btn.html('<i class="mdi mdi-power-off"></i> {{ trans('lang.set_offline') }}');
            } else {
                $btn.removeClass('btn-outline-secondary').addClass('btn-outline-success');
                $btn.html('<i class="mdi mdi-power"></i> {{ trans('lang.set_online') }}');
            }
            toastr.success("{{ trans('lang.store_status_updated') }}");
        }).catch(function(err) {
            console.error('ERR toggle', err);
            toastr.error("{{ trans('lang.error_loading_stores') }}");
        });
    });

    function settifyStoreStatus(id, status) {
        var authorPromise = resolveOwnerAuthor();
        return authorPromise.then(function(authorId) {
            return database.collection('vendors').doc(id).get().then(function(s) {
                if (!s.exists || !authorId || s.data().author !== authorId) {
                    throw new Error('not owner');
                }
                return database.collection('vendors').doc(id).update({ 'reststatus': status === true });
            });
        });
    }

    $(document).on('click', '.delete-store', function() {
        var $btn = $(this);
        var id = $btn.attr('data-id');
        Swal.fire({
            title: "{{ trans('lang.delete_store') }}?",
            text: "{{ trans('lang.delete_store_confirm') }}",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#aaa',
            confirmButtonText: "{{ trans('lang.delete') }}"
        }).then(function(result) {
            if (!result.isConfirmed) {
                return;
            }
            var ownerAuthor = null;
            resolveOwnerAuthor().then(function(authorId) {
                ownerAuthor = authorId;
                return database.collection('vendors').doc(id).get().then(function(s) {
                    if (!s.exists || !authorId || s.data().author !== authorId) {
                        throw new Error('not owner');
                    }
                    return database.collection('vendors').doc(id).delete();
                });
            }).then(function() {
                $('#store-card-' + id).remove();
                toastr.success("{{ trans('lang.store_deleted') }}");
                var remaining = $('#storesGrid [id^="store-card-"]').map(function() {
                    return this.id.replace('store-card-', '');
                }).get();
                loadedStoreCount = remaining.length;
                applyLimitUi(remaining.length);
                if (!remaining.length) {
                    $('#storesGrid').hide();
                    $('#storesEmpty').show();
                } else {
                    repairPrimaryStorePointer(ownerAuthor, id, remaining[0]);
                }
            }).catch(function(err) {
                console.error('ERR delete', err);
                toastr.error("{{ trans('lang.error_loading_stores') }}");
            });
        });
    });
</script>

@endsection