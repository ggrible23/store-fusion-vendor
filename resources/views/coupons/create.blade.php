@extends('layouts.app')
@section('content')

<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{trans('lang.coupon_create')}}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.coupon_create_desc') }}</p>
                </div>
                <a href="{!! route('coupons') !!}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{trans('lang.coupon_plural')}}
                </a>
            </div>
            <div class="error_top"></div>

            <div class="card ec-card ec-form-card mb-3">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-form-select"></i></span>
                    <h5 class="mb-0 ml-2">{{trans('lang.coupon_create')}}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                                        <label class="ec-form-label">{{trans('lang.coupon_code')}}</label>
                                        <div class="ec-fcol">
                                          <input type="text" type="text" class="form-control coupon_code">
                                        </div>
                                      </div>
                                      <div class="col-md-6 mb-3">
                                        <label class="ec-form-label">{{trans('lang.coupon_discount_type')}}</label>
                                        <div class="ec-fcol">
                                          <select id="coupon_discount_type" class="form-control">
                                            <option vale="Percentage">{{trans('lang.coupon_percent')}}</option>
                                            <option value="Fix Price">{{trans('lang.coupon_fixed')}}</option>
                                          </select>
                                        </div>
                                      </div>
                                      <div class="col-md-6 mb-3">
                                        <label class="ec-form-label">{{trans('lang.coupon_discount')}}</label>
                                        <div class="ec-fcol">
                                          <input type="number" type="text" class="form-control coupon_discount">
                                          <div class="ec-form-help">{{ trans("lang.coupon_discount_help") }}</div>
                                        </div>
                                      </div>
                                      <div class="col-md-6 mb-3">
                                        <label class="ec-form-label">{{trans('lang.coupon_expires_at')}}</label>
                                        <div class="ec-fcol">
                                          <div class='input-group date' id='datetimepicker1'>
                                            <input type='text' class="form-control date_picker input-group-addon" />
                                            <span class="">
                                            </span>
                                          </div>
                                        </div>
                                      </div>
                                      <div class="col-12 mb-3">
                                        <label class="ec-form-label">{{trans('lang.coupon_description')}}</label>
                                        <div class="ec-fcol">
                                          <textarea rows="12" class="form-control coupon_description" id="coupon_description"></textarea>
                                        </div>
                                      </div>
                                      <div class="col-12 mb-3">
                                        <label class="ec-form-label">{{trans('lang.category_image')}}</label>
                                        <div class="ec-fcol">
                                          <label class="ec-upload" data-placeholder="{{ trans('lang.click_to_upload') }}">
                                              <input type="file" onChange="handleFileSelect(event)">
                                              <i class="mdi mdi-cloud-upload-outline"></i>
                                              <span class="ec-upload-text">{{ trans('lang.click_to_upload') }}</span>
                                          </label>
                                          <div class="placeholder_img_thumb coupon_image"></div>
                                          <div id="uploding_image"></div>
                                        </div>
                                      </div>
                                      <div class="col-md-3 col-sm-6 mb-2">
<div class="switch-box switch-box-tight">
                                                    <label class="ec-form-label" for="coupon_enabled">{{trans('lang.coupon_enabled')}}</label>
                                                    <label class="switch">
                                                        <input type="checkbox" class="coupon_enabled" id="coupon_enabled">
                                                        <span class="slider round"></span>
                                                    </label>
                                                </div>
</div>
                                      <div class="col-md-3 col-sm-6 mb-2">
<div class="switch-box switch-box-tight">
                                                    <label class="ec-form-label" for="coupon_public">{{trans('lang.coupon_public')}}</label>
                                                    <label class="switch">
                                                        <input type="checkbox" class="coupon_public" id="coupon_public">
                                                        <span class="slider round"></span>
                                                    </label>
                                                </div>
</div>
                    </div>
                </div>

                <div class="ec-form-actions">
                <button type="button" class="btn ec-btn-brand save_coupon_btn">{{ trans('lang.create_coupon') }}</button>
                <a href="{!! route('coupons') !!}" class="btn ec-btn-ghost">{{
                trans('lang.cancel')}}</a>
            </div>
            </div>
    </div>
</div>
@endsection
@section('scripts')
<script src="{{ asset('js/bootstrap-datepicker.min.js') . '?v=' . @filemtime(public_path('js/bootstrap-datepicker.min.js')) }}"></script>
<link href="{{ asset('css/bootstrap-datepicker.min.css') . '?v=' . @filemtime(public_path('css/bootstrap-datepicker.min.css')) }}" rel="stylesheet">
<script>
  var database = firebase.firestore();
  var photo_coupon = "";
  var fileName = "";
  var photo = "";
  var restaurantOwnerId = "";
  var restaurantOwnerOnline = false;
  var vendorUserId = "{{ $vendorUserId }}";
  var authRole = "{{ $authRole }}";
  var empVendorId = "{{ $empVendorId }}";
  let currentPermissions = {
    isActive: true   
  };
  var vandorId = '';
  document.addEventListener("DOMContentLoaded", async function() {  
        if (authRole === 'employee') {               
            const perm = await getEmployeePermissionForTitle(vendorUserId, "Offers");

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
})
  getVendorId(vendorUserId).then(data => {
    vandorId = data;
    $(document).ready(function() {
      jQuery("#data-table_processing").show();
      
      $(function() {
        $('#datetimepicker1 .date_picker').datepicker({
          dateFormat: 'mm/dd/yyyy',
          startDate: new Date(),
        });
      });
      
      var id = database.collection('temp').doc().id;
      
      $(".save_coupon_btn").click(function() {
        var code = $(".coupon_code").val();
        var discount = $(".coupon_discount").val();
        var description = $(".coupon_description").val();
        var newdate = new Date($(".date_picker").val());
        var expiresAt = new Date(newdate.setHours(23, 59, 59, 999));
        var isEnabled = $(".coupon_enabled").is(":checked");
        var discountType = $("#coupon_discount_type").val();
        var isPublic = $(".coupon_public").is(":checked");
        var codeAlreadyExist = false;
        database.collection('coupons').where('code', '==', code).get().then(async function (snapshot) {
          if (!snapshot.empty && snapshot.docs.length > 0) {
            codeAlreadyExist = true;
          }
          if (code == '') {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append("<p>{{trans('lang.enter_coupon_code_error')}}</p>");
            window.scrollTo(0, 0);
          } else if (discount == '') {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append("<p>{{trans('lang.enter_coupon_discount_error')}}</p>");
            window.scrollTo(0, 0);
          } else if (discountType == '') {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append("<p>{{trans('lang.select_coupon_discountType_error')}}</p>");
            window.scrollTo(0, 0);
          } else if (newdate == 'Invalid Date') {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append("<p>{{trans('lang.select_coupon_expdate_error')}}</p>");
            window.scrollTo(0, 0);
          } else if (codeAlreadyExist == true) {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append("<p>{{trans('lang.enter_coupon_code_already_exist_error')}}</p>");
            window.scrollTo(0, 0);
          } else if (discountType == "{{trans('lang.coupon_percent')}}" && (discount >= 100 || discount < 0)) {
            $(".error_top").show();
            $(".error_top").html("");
            $(".error_top").append("<p>{{trans('lang.enter_coupon_percentage_discount_error')}}</p>");
            window.scrollTo(0, 0);
          } else {
            storeImageData().then(IMG => {
              database.collection('coupons').doc(id).set({
                'code': code,
                'description': description,
                'discount': discount,
                'expiresAt': expiresAt,
                'isEnabled': isEnabled,
                'id': id,
                'discountType': discountType,
                'image': IMG,
                'resturant_id': vandorId,
                'isPublic': isPublic
              }).then(function (result) {
                window.location.href = '{{ route("coupons")}}';
              });
            }).catch(function (error) {
              jQuery("#data-table_processing").hide();
              $(".error_top").show();
              $(".error_top").html("");
              $(".error_top").append("<p>" + error + "</p>");
            });
          }
        });
      })
      jQuery("#data-table_processing").hide();
    });
  })
  var storageRef = firebase.storage().ref('images');
  async function storeImageData() {
    var newPhoto = '';
    try {
      photo_coupon = photo_coupon.replace(/^data:image\/[a-z]+;base64,/, "")
      var uploadTask = await storageRef.child(fileName).putString(photo_coupon, 'base64', {
        contentType: 'image/jpg'
      });
      var downloadURL = await uploadTask.ref.getDownloadURL();
      newPhoto = downloadURL;
      photo_coupon = downloadURL;
    } catch (error) {
      console.log("ERR ===", error);
    }
    return newPhoto;
  }
  function handleFileSelect(evt) {
    var f = evt.target.files[0];
    var reader = new FileReader();
    reader.onload = (function(theFile) {
      return function(e) {
        var filePayload = e.target.result;
        var val = "categorytestpng";
        var ext = val.split('.')[1];
        var docName = val.split('fakepath')[1];
        var filename = ('categorytest.png').replace(/C:\\fakepath\\/i, '')
        var timestamp = Number(new Date());
        var filename = filename.split('.')[0] + "_" + timestamp + '.' + ext;
        photo_coupon = filePayload;
        fileName = filename;
        $(".coupon_image").empty();
        $(".coupon_image").append('<img class="rounded" style="width:50px" src="' + photo_coupon + '" alt="image">');
      };
    })(f);
    reader.readAsDataURL(f);
  }
  async function getVendorId(vendorUser) {
      var vendorId = '';
      if (authRole == 'vendor') {  
        var vendorSnapshots = await database.collection('vendors').where('author', '==', vendorUser).get();
        if (!vendorSnapshots.empty) {
          var vendorData = vendorSnapshots.docs[0].data();
          vendorId = vendorSnapshots.docs[0].id;
        }
      }else{
        var vendorSnapshots = await database.collection('vendors').where('id', '==', empVendorId).get();
        if (!vendorSnapshots.empty) {
          var vendorData = vendorSnapshots.docs[0].data();
          vendorId = vendorSnapshots.docs[0].id;
        }
      }
      return vendorId;
  }
</script>
@endsection