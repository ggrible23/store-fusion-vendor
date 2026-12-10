@extends('layouts.app')
@section('content')
    
@if (request()->is('advertisements/pending'))
                    @php $type = 'pending'; @endphp
                @else
                    @php $type = 'all'; @endphp
                @endif
<div class="page-wrapper listings-page">
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.advertisement_plural') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.advertisement_table_text') }}</p>
                </div>
                <div class="ec-page-head-actions d-flex align-items-center flex-wrap" style="gap:8px">
                <a href="{!! route('advertisements.create') !!}" class="btn ec-head-btn" onclick="localStorage.removeItem('copiedAdvertisement')"><i class="mdi mdi-plus"></i> {{ trans('lang.advertisement_create') }}</a>
                </div>
            </div>
            <div class="mb-2"><span class="font-weight-bold text-danger food-limit-note"></span></div>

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
                    <h5 class="mb-0">{{ trans('lang.advertisement_plural') }} {{ trans('lang.list') }}</h5>
                    <span id="ec-export-mount"></span>
                </div>
                <div class="card-body">

                    <div id="ec-bulk-bar" class="ec-bulk-bar mb-3" style="display:none">
                        <span class="ec-bulk-count">
                            <strong id="ec-sel-count">0</strong> {{ trans('lang.bulk_selected') }}
                        </span>
                        <div class="ec-bulk-actions">
                            <a id="deleteAll" class="btn ec-btn-ghost btn-sm ec-act-danger do_not_delete" href="javascript:void(0)"><i class="mdi mdi-delete-outline"></i> {{ trans('lang.delete') }}</a>
                            <button type="button" class="btn ec-btn-ghost btn-sm" id="ec-bulk-clear">{{ trans('lang.bulk_clear') }}</button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="advertisementTable" class="display nowrap table table-hover ec-list-table" cellspacing="0" width="100%">
                        <thead>
                        <th class="ec-check-col"><input type="checkbox" class="ec-check" id="is_active" title="{{ trans('lang.bulk_select_all') }}"></th>
                        <th>{{ trans('lang.ads_title') }}</th>
                        <th> {{ trans('lang.ads_type') }}</th>
                        <th> {{ trans('lang.duration') }}</th>
                        <th> {{ trans('lang.status') }}</th>
                        <th> {{ trans('lang.priority') }}</th>
                        <th>{{ trans('lang.actions') }}</th>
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
    <div class="modal fade" id="advPauseModal" aria-hidden="true">
        <div class="modal-dialog status-warning-modal">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body pb-5 pt-0">
                    <div class="max-349 mx-auto mb-20">
                        <div>
                            <div class="text-center">
                                <img id="toggle-status-image" alt="" class="mb-20" src="{{ asset('images/ad-pause.png') }}">
                                <h5 class="modal-title" id="toggle-status-title">{{ trans('lang.are_you_sure_you_want_to_pause_the_request') }}</h5>
                            </div>
                            <div class="text-center mt-3" id="toggle-status-message">
                                <p class="toggal-status-msg">{{ trans('lang.this_add_will_paused_not_show_in_app_and_web') }}</p>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group row">
                                <div class="form-group row width-100">

                                    <div class="col-12">
                                        <input type="text" placeholder="{{ trans('lang.your_note_here') }}" name="pause_reason" class="form-control" id="pause_reason">
                                        <div id="add_pause_error" class="font-weight-bold text-danger"></div>
                                    </div>
                                    <input type="hidden" id="pauseAdvId">
                                </div>
                            </div>
                        </div>
                        <div class="btn-container justify-content-center text-center">
                            <button type="button" id="toggle-status-ok-button" class="btn btn-primary min-w-120 confirm-pause-btn" toggle-ok-button="is_paid">{{ trans('lang.ok') }}</button>
                            <button id="reset_btn" type="reset" class="btn btn-cancel min-w-120" data-dismiss="modal">
                                {{ trans('lang.cancel') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="advResumeModal" aria-hidden="true">
        <div class="modal-dialog status-warning-modal">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body pb-5 pt-0">
                    <div class="max-349 mx-auto mb-20">
                        <div>
                            <div class="text-center">
                                <img id="toggle-status-image" alt="" class="mb-20" src="{{ asset('images/ad-resume.png') }}">
                                <h5 class="modal-title" id="toggle-status-title">{{ trans('lang.are_you_sure_you_want_to_resume_the_request') }}</h5>
                            </div>
                            <div class="text-center mt-3" id="toggle-status-message">
                                <p class="toggal-status-msg">{{ trans('lang.this_app_will_resume_and_show_in_app_and_web') }}</p>
                            </div>
                            <input type="hidden" id="resumeAdvId">
                        </div>

                        <div class="btn-container justify-content-center text-center">
                            <button type="button" id="toggle-status-ok-button" class="btn btn-primary min-w-120 confirm-resume-btn" toggle-ok-button="is_paid">{{ trans('lang.ok') }}</button>
                            <button id="reset_btn" type="reset" class="btn btn-cancel min-w-120" data-dismiss="modal">
                                {{ trans('lang.cancel') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <script type="text/javascript">
        var database = firebase.firestore();
        var offest = 1;
        var pagesize = 10;
        var end = null;
        var endarray = [];
        var start = null;
        var vendorUserId = "{{ $vendorUserId }}";        
        var authRole = "{{ $authRole }}";
        var empVendorId = "{{ $empVendorId }}";
        var type = "{{ $type }}";
        var vendorId;
        var ref;
        var append_list = '';
        var placeholderImage = '';
        let currentPermissions = {
            isActive: true   
        };
        ref = database.collection('advertisements').where("status", "in", ["approved", "canceled"]);
        if (type == 'pending') {
            ref = database.collection('advertisements').where("status", "in", ["pending", "updated"]);
        }         
        document.addEventListener("DOMContentLoaded", async function() {           
            if (authRole === 'employee') {               
                const perm = await getEmployeePermissionForTitle(vendorUserId, "Advertisement");

                currentPermissions = {
                    isActive: perm.isActive ?? false
                };               

                if (!currentPermissions.isActive) {
                    alert('{{ trans("lang.no_permission") }}');
                    $('#advertisementTable').hide();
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
           
            const table = $('#advertisementTable').DataTable({
                initComplete: function () { $('#ec-export-mount').append($('.dt-buttons').detach()); },
                dom: "<'row align-items-center ec-dt-top'<'col-sm-6'l><'col-sm-6 ec-dt-info'i>>rtp",   // search lives in the filter card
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
                    const orderableColumns = ['', 'title', 'type', 'duration', 'status', 'priority', ''];
                    const orderByField = orderableColumns[orderColumnIndex];
                    if (searchValue.length >= 3 || searchValue.length === 0) {
                        $('#data-table_processing').show();
                    }
                    try {
                    
                        const VendorIds = await getVendorIds(vendorUserId);
                        const querySnapshot = await queryByVendorIds(ref, 'vendorId', VendorIds);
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
                            childData.vendorId = Vendor;

                            const options = {
                                year: 'numeric',
                                month: 'long',
                                day: 'numeric'
                            };
                            const startDate = childData.startDate.toDate().toLocaleDateString('en-US', options);
                            const endDate = childData.endDate.toDate().toLocaleDateString('en-US', options);
                            const ExpiryDate = childData.endDate;
                            if (childData.status == 'approved') {
                                if (ExpiryDate && new Date(ExpiryDate.seconds * 1000) < new Date()) {
                                    childData.status = 'Expired';
                                } else {
                                    const startDate = childData.startDate;
                                    if (startDate && new Date(startDate.seconds * 1000) < new Date() && childData.paymentStatus) {
                                        childData.status = 'Running';
                                    } else {
                                        childData.status = 'Approved';

                                    }
                                }
                            } else if (childData.status == 'canceled') {
                                childData.status = 'Canceled';
                            } else {
                                childData.status = 'Pending';
                            }

                            if (searchValue) {
                                if (
                                    (childData.title && childData.title.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.type && childData.type.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.status && childData.status.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.priority && childData.priority.toString().toLowerCase().includes(searchValue)) ||
                                    (childData.duration && childData.duration.toString().toLowerCase().includes(searchValue))


                                ) {
                                    filteredRecords.push(childData);
                                }
                            } else {
                                filteredRecords.push(childData);
                            }
                        }));
                        filteredRecords.sort((a, b) => {
                            let aValue = a[orderByField] ? a[orderByField].toString().toLowerCase() : '';
                            let bValue = b[orderByField] ? b[orderByField].toString().toLowerCase() : '';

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
                order: [1, 'asc'],
                columnDefs: [{
                        orderable: false,
                        targets: [0, 6]
                    },
                    {
                        type: "num",
                        targets: 5
                    }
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
        });

        async function buildHTML(val) {
            var html = [];
            var id = val.id;
            var route1 = '{{ route('advertisements.edit', ':id') }}';
            route1 = route1.replace(':id', id);

            var advertisementsView = '{{ route('advertisements.view', ':id') }}';
            advertisementsView = advertisementsView.replace(':id', id);

            const options = {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            const startDate = val.startDate.toDate().toLocaleDateString('en-US', options);
            const endDate = val.endDate.toDate().toLocaleDateString('en-US', options);
            
            html.push('<td class="ec-check-col"><input type="checkbox" id="is_open_' + id + '" class="is_open ec-check" dataId="' + id + '"></td>');
           

            html.push('<td><a href="' + advertisementsView + '">' + val.title + '</a></td>');

            if (val.type === 'restaurant_promotion') {
                html.push('<td>{{ trans('lang.restaurant_promotion') }}</td>');
            } else {
                html.push('<td>Video Promotion</td>');
            }

            html.push('<td>' + startDate + '-' + endDate + '</td>');
            if (val.hasOwnProperty('isPaused') && val.isPaused) {
                html.push('<td><span class="badge badge-info py-2 px-3" >{{ trans('lang.paused') }}</span></td>');
            } else {
                if (val.status == "Running") {
                    html.push('<td><span class="badge badge-info py-2 px-3" >{{ trans('lang.running') }}</span></td>');
                } else if (val.status == "Expired") {
                    html.push('<td><span class="badge badge-danger py-2 px-3" >{{ trans('lang.expired') }}</span></td>')
                } else if (val.status == "Pending") {
                    html.push('<td><span class="badge badge-primary py-2 px-3" >{{ trans('lang.pending') }}</span></td>')
                } else if (val.status == "Canceled") {
                    html.push('<td><span class="badge badge-danger py-2 px-3" >{{ trans('lang.canceled') }}</span></td>')
                } else {
                    html.push('<td><span class="badge badge-success py-2 px-3" >{{ trans('lang.approved') }}</span></td>')
                }
            }

            html.push('<td>' + val.priority + '</td>');

            var action = '';
            action = action + '<span class="action-btn ec-actions"><a href="' + advertisementsView + '" class="ec-act"><i class="mdi mdi-eye-outline"></i></a><a href="' + route1 + '" class="ec-act"><i class="mdi mdi-lead-pencil"></i></a>';
            
            action = action + '<a id="' + val.id +
                '" class="do_not_delete ec-act ec-act-danger" name="advertisements-delete" href="javascript:void(0)"><i class="mdi mdi-delete-outline"></i></a>';
            
            action = action + '<a id="' + val.id +
                '"  name="advertisements-copy" href="javascript:void(0)" class="ec-act"><i class="mdi mdi-content-copy"></i></a>';

            if (type != 'pending') {
                if (val.status == "Running") {
                    if (val.hasOwnProperty('isPaused') && val.isPaused) {
                        var actionClass = "mdi mdi-play-circle-outline";
                        tooltipTxt = '{{trans("lang.Play")}}';
                    } else {
                        var actionClass = "mdi mdi-pause-circle-outline";
                        tooltipTxt = '{{trans("lang.Pause")}}';
                    }

                    action = action + '<a class="ec-act" href="javascript:void(0)" name="pause-btn" id="' + val.id + '" data-status="' + val.isPaused + '"  data-bs-toggle="tooltip" data-bs-placement="top" title="' + tooltipTxt + '"><i class="' + actionClass + '"></i></a>'
                }
            }
            action = action + '</span>';
            html.push(action);
            return html;
        }

        $("#is_active").click(function() {
            $("#advertisementTable .is_open").prop('checked', $(this).prop('checked'));
        });
        $("#deleteAll").click(function() {
            if ($('#advertisementTable .is_open:checked').length) {
                ecConfirm('{{trans("lang.are_you_sure_want_to_delete_selected_data")}}').then(async function (ecOk) {
 if (!ecOk) return;
                    jQuery("#data-table_processing").show();
                    $('#advertisementTable .is_open:checked').each(async function() {
                        var dataId = $(this).attr('dataId');
                        await database.collection('advertisements').doc(dataId).get().then(async function(snapshots) {
                            var data = snapshots.data();
                            if (data.type == 'video_promotion') {
                                var checkVideoSize = await database.collection('advertisements').where('video', '==', data.video).get();
                                var videoSize = checkVideoSize.size;
                                if (videoSize > 1) {
                                    await deleteDocumentWithImage('advertisements', dataId);
                                } else {
                                    await deleteDocumentWithImage('advertisements', dataId, ['video']);
                                }

                            } else {
                                var checkprofileSize = await database.collection('advertisements').where('profileImage', '==', data.profileImage).get();
                                var profileSize = checkprofileSize.size;
                                var checkCoverSize = await database.collection('advertisements').where('coverImage', '==', data.coverImage).get();
                                var coverSize = checkCoverSize.size;
                                let fieldsToDelete = [];

                                if (profileSize === 1) {
                                    fieldsToDelete.push('profileImage');
                                }

                                if (coverSize === 1) {
                                    fieldsToDelete.push('coverImage');
                                }

                                if (fieldsToDelete.length > 0) {

                                    await deleteDocumentWithImage('advertisements', dataId, fieldsToDelete);
                                } else {
                                    await deleteDocumentWithImage('advertisements', dataId);
                                }
                            }
                        })

                        window.location.reload();
                    });
                });
            } else {
                alert('{{trans("lang.please_select_any_one_record")}}');
            }
        });

        $(document).on("click", "a[name='advertisements-delete']", async function(e) {
            var id = this.id;
            jQuery("#data-table_processing").show();
            await database.collection('advertisements').doc(id).get().then(async function(snapshots) {
                var data = snapshots.data();
                if (data.type == 'video_promotion') {
                    var checkVideoSize = await database.collection('advertisements').where('video', '==', data.video).get();
                    var videoSize = checkVideoSize.size;
                    if (videoSize > 1) {
                        await deleteDocumentWithImage('advertisements', id);
                    } else {
                        await deleteDocumentWithImage('advertisements', id, ['video']);
                    }

                } else {
                    var checkprofileSize = await database.collection('advertisements').where('profileImage', '==', data.profileImage).get();
                    var profileSize = checkprofileSize.size;
                    var checkCoverSize = await database.collection('advertisements').where('coverImage', '==', data.coverImage).get();
                    var coverSize = checkCoverSize.size;
                    let fieldsToDelete = [];

                    if (profileSize === 1) {
                        fieldsToDelete.push('profileImage');
                    }

                    if (coverSize === 1) {
                        fieldsToDelete.push('coverImage');
                    }

                    if (fieldsToDelete.length > 0) {

                        await deleteDocumentWithImage('advertisements', id, fieldsToDelete);
                    } else {                        
                        await deleteDocumentWithImage('advertisements', id);
                    }
                }
            })

            window.location.reload();
        });

        // ── multi-store helpers ─────────────────────────────────────────────
        // Every store this account owns (vendors.author == uid), primary pointer
        // first then title/id so the order is stable. A vendor with several
        // stores sees the data of ALL of them here.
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
        // .size/.forEach) so every existing caller keeps working unchanged. A
        // single-store account runs exactly one query, i.e. the previous cost.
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
        $(document).on("click", "a[name='pause-btn']", async function(e) {
            var id = this.id;
            var status = $(this).attr('data-status');
            if (status == null || status == "null") {
                $('#pauseAdvId').val(id);
                $('#advPauseModal').modal('show');
            } else if (status.toString() == "false") {
                $('#pauseAdvId').val(id);
                $('#advPauseModal').modal('show');
            } else {
                $('#resumeAdvId').val(id);
                $('#advResumeModal').modal('show');

            }

        });
        $('.confirm-resume-btn').click(async function() {
            var id = $('#resumeAdvId').val();
            localStorage.setItem('storeModifiedAd', id);
            await database.collection('advertisements').doc(id).update({
                'isPaused': false
            }).then(async function(snapshot) {

                window.location.href = '{{ route('advertisements') }}';
            })
        })
        $('.confirm-pause-btn').click(async function() {

            var id = $('#pauseAdvId').val();
            var reason = $('#pause_reason').val();
            if (reason == '') {
                $('#add_pause_error').html("{{ trans('lang.add_pause_note') }}").show();
                return false;
            }
            localStorage.setItem('storeModifiedAd', id);
            await database.collection('advertisements').doc(id).update({
                'isPaused': true,
                'pauseNote': reason
            }).then(async function(snapshot) {

                window.location.href = '{{ route('advertisements') }}';
            })

        })

        $(document).on('click', 'a[name="advertisements-copy"]', async function() {
            let id = this.id;
            await database.collection('advertisements').doc(id).get().then(async function(snapshot) {
                var advData = snapshot.data();
                localStorage.setItem('copiedAdvertisement', JSON.stringify(advData));
                window.location.href = "{{ route('advertisements.create') }}"
            })
        });
       
    </script>

<script>
    // ── ec listing wiring (design-system port) ────────────────────────────────
    // #f_search drives the table (DataTables' own box is off in the dom string);
    // the bulk bar shows once a row is ticked, and #deleteAll keeps its old id.
    $(function () {
        var $t = $('#advertisementTable');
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
