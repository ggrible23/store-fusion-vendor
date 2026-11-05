@extends('layouts.app')
@section('content')
    <div class="page-wrapper listings-page form-page">
        
        <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.advertisement_details') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.advertisement_table_text') }}</p>
                </div>
                <div class="d-flex align-items-center">
                    <a href="{{ route('advertisement.chat', $id) }}" class="btn ec-btn-ghost mr-2"><i class="mdi mdi-wechat"></i> {{ trans('lang.chat') }}</a><a href="{!! route('advertisements') !!}" class="btn ec-btn-ghost"><i class="mdi mdi-arrow-left"></i> {{ trans('lang.advertisement_plural') }}</a>
                </div>
            </div>
            <div>
                
                <div class="order_detail" id="order_detail">
                    <div class="order_detail-top">
                        <div class="row ad-view">
                            <div class="col-lg-7 col-md-12">
                                <div class="card ec-card ec-form-card mb-4">
<div class="card-header d-flex align-items-center"><span class="ec-filter-badge"><i class="mdi mdi-clipboard-text-outline"></i></span><h5 class="mb-0 ml-2">{{ trans('lang.general_details') }}</h5></div>
                                    <div class="card-body">
                                        <div class="ec-detail-list">
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.id') }}</span><span class="ec-detail-value"><span id="advId"></span></span></div>
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.date_created') }}</span><span class="ec-detail-value"><span id="createdAt"></span></span></div>
                                            <div class="ec-detail-row advType"><span class="ec-detail-label">{{ trans('lang.advertisement_type') }}</span><span class="ec-detail-value"><span id="advType"></span></span></div>
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.duration') }}</span><span class="ec-detail-value"><span id="duration"></span></span></div>

                                        </div>
                                    </div>
                                </div>
                                <div class="card ec-card ec-form-card mb-4">
<div class="card-header d-flex align-items-center"><span class="ec-filter-badge"><i class="mdi mdi-clipboard-text-outline"></i></span><h5 class="mb-0 ml-2">{{ trans('lang.advertisement_details') }}</h5></div>
                                    <div class="card-body">
                                        <div class="ec-detail-list">
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.title') }}</span><span class="ec-detail-value"><span id="advTitle"></span></span></div>
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.description') }}</span><span class="ec-detail-value"><span id="advDesc"></span></span></div>
                                            <div class="ad-media">
                                                <div class="ad-media-tile image-div">
                                                    <span class="ad-media-cap">{{ trans('lang.profile_image') }}</span>
                                                    <div class="ad-media-frame" id="profileImage"></div>
                                                </div>
                                                <div class="ad-media-tile ad-media-tile-wide image-div">
                                                    <span class="ad-media-cap">{{ trans('lang.cover_image') }}</span>
                                                    <div class="ad-media-frame" id="coverImage"></div>
                                                </div>
                                                <div class="ad-media-tile ad-media-tile-full video-div">
                                                    <span class="ad-media-cap">{{ trans('lang.video') }}</span>
                                                    <div class="ad-media-frame ad-media-video" id="video"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-5 col-md-12">
                                <div class="card ec-card ec-form-card mb-4">
<div class="card-header d-flex align-items-center"><span class="ec-filter-badge"><i class="mdi mdi-clipboard-text-outline"></i></span><h5 class="mb-0 ml-2">{{ trans('lang.advertisement_status') }}</h5></div>
                                    <div class="card-body">
                                        <div class="ec-detail-list">
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.payment_status') }}</span><span class="ec-detail-value"><span id="paymentStatus"></span></span></div>
                                            <div class="ec-detail-row"><span class="ec-detail-label">{{ trans('lang.status') }}</span><span class="ec-detail-value"><span id="status"></span></span></div>
                                            <div class="ec-detail-row d-none paused-note-div"><span class="ec-detail-label">{{ trans('lang.paused_note') }}</span><span class="ec-detail-value"><span id="paused_note" class="text-danger"></span></span></div>
                                            <div class="ec-detail-row d-none cancel-note-div"><span class="ec-detail-label">{{ trans('lang.cancel_note') }}</span><span class="ec-detail-value"><span id="cancel_note" class="text-danger"></span></span></div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
    </div>

@endsection
@section('style')
@section('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/printThis/1.15.0/printThis.js"></script>
    <script>
        var id = "{{ $id }}";
        var database = firebase.firestore();
        var placeholder = database.collection('settings').doc('placeHolderImage');
        placeholder.get().then(async function(snapshotsimage) {
            var placeholderImageData = snapshotsimage.data();
            placeholderImage = placeholderImageData.image;
        });
        var ref = database.collection('advertisements').where("id", "==", id);

        ref.get().then(async function(snapshots) {
            var data = snapshots.docs[0].data();
            $('#advId').html(data.id);

            var date1 = data.createdAt.toDate().toDateString();
            var date = new Date(date1);
            var dd = String(date.getDate()).padStart(2, '0');
            var mm = String(date.getMonth() + 1).padStart(2, '0'); //January is 0!
            var yyyy = date.getFullYear();
            var createdAt_val = yyyy + '-' + mm + '-' + dd;
            var time = data.createdAt.toDate().toLocaleTimeString('en-US');
            $('#createdAt').html(createdAt_val + ' ' + time);
            (data.type == 'restaurant_promotion') ? $('#advType').html('{{ trans('lang.restaurant_promotion') }}'): $('#advType').html('{{ trans('lang.video_promotion') }}');
            if (data.type == 'restaurant_promotion') {
                $('.video-div').addClass('d-none');
                $('#profileImage').append('<img src="' + data.profileImage + '" onerror="this.onerror=null;this.src=\'' + placeholderImage + '\'"> ');
                $('#coverImage').append('<img src="' + data.coverImage + '" onerror="this.onerror=null;this.src=\'' + placeholderImage + '\'"> ')
            } else {
                $('.image-div').addClass('d-none');
                $('#video').append('<video controls="controls" src="' + data.video + '" type="video/mp4"></video>')
            }
            const options = {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            var startDate = data.startDate.toDate().toLocaleDateString('en-US', options);
            var endDate = data.endDate.toDate().toLocaleDateString('en-US', options);
            $('#duration').html(startDate + '-' + endDate);
            startDate = new Date(data.startDate.seconds * 1000);
            endDate = new Date(data.endDate.seconds * 1000);
            if (data.paymentStatus) {
                $('#paymentStatus').html('<span class="badge badge-success py-2 px-3">{{ trans('lang.paid') }}</span>');
                $("#update_pay_status").prop('checked', true);
            } else {
                $('#paymentStatus').html('<span class="badge badge-danger py-2 px-3">{{ trans('lang.unpaid') }}</span>');
                $("#update_pay_status").prop('checked', false);
            }
            var status = data.status.charAt(0).toUpperCase() + data.status.slice(1);
            if (data.hasOwnProperty('isPaused') && data.isPaused) {
                $('.paused-note-div').removeClass('d-none');
                if (data.hasOwnProperty('pauseNote') && data.pauseNote != null && data.pauseNote != '') {
                    $('#paused_note').html(data.pauseNote);
                }
                $('#status').html('<span class="badge badge-info py-2 px-3">{{ trans('lang.paused') }}</span>');
            } else {
                if (data.status == 'approved') {
                    const ExpiryDate = data.endDate;
                    if (ExpiryDate && new Date(ExpiryDate.seconds * 1000) < new Date()) {
                        $('#status').html('<span class="badge badge-danger py-2 px-3">{{ trans('lang.expired') }}</span>');
                    } else {
                        const startDate = data.startDate;
                        if (startDate && new Date(startDate.seconds * 1000) < new Date() && data.paymentStatus) {
                            $('#status').html('<span class="badge badge-success py-2 px-3">{{ trans('lang.running') }}</span>');
                        } else {
                            $('#status').html('<span class="badge badge-success py-2 px-3">{{ trans('lang.approved') }}</span>');

                        }
                    }
                } else if (data.status == 'pending' || data.status == 'updated') {

                    $('#status').html('<span class="badge badge-info py-2 px-3">{{ trans('lang.pending') }}</span>');
                } else {
                    $('.cancel-note-div').removeClass('d-none');
                    if (data.hasOwnProperty('canceledNote') && data.canceledNote != null && data.canceledNote != '') {
                        $('#cancel_note').html(data.canceledNote);
                    }
                    $('#status').html('<span class="badge badge-danger py-2 px-3">{{ trans('lang.canceled') }}</span>');
                }
            }
            $('#advTitle').html(data.title);
            $('#advDesc').html(data.description);

        })
    </script>
@endsection
