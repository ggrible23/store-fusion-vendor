@extends('layouts.app')
@section('content')
<?php
    $countries = file_get_contents(public_path('countriesdata.json'));
    $countries = json_decode($countries);
    $countries = (array)$countries;
    $newcountries = array();
    $newcountriesjs = array();
    foreach ($countries as $keycountry => $valuecountry) {
        $newcountries[$valuecountry->phoneCode] = $valuecountry;
        $newcountriesjs[$valuecountry->phoneCode] = $valuecountry->code;
        $newcountriesjs[$valuecountry->code] = strtolower($valuecountry->code);
    }
    ?>

<div class="page-wrapper listings-page form-page">
    <div class="container-fluid">
            <div class="ec-page-head mb-4">
                <div class="ec-page-head-text">
                    <h3 class="mb-1">{{ trans('lang.create_employee') }}</h3>
                    <p class="mb-0 text-muted">{{ trans('lang.employee_create_desc') }}</p>
                </div>
                <a href="{!! route('employee.index') !!}" class="btn ec-btn-ghost">
                    <i class="mdi mdi-arrow-left"></i> {{ trans('lang.employee_plural') }}
                </a>
            </div>
            <div class="error_top"></div>

            <div class="card ec-card ec-form-card mb-3">
                <div class="card-header d-flex align-items-center">
                    <span class="ec-filter-badge"><i class="mdi mdi-form-select"></i></span>
                    <h5 class="mb-0 ml-2">{{ trans('lang.basic_details') }}</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                                                                <label class="ec-form-label">{{trans('lang.employee_role')}}</label>
                                                                <div class="ec-fcol">
                                                                    <select class="form-control" id="employee_role" required>
                                                                        <option value="">{{trans('lang.select_role')}}</option>
                                                                    </select>
                                                                    <div class="ec-form-help">{{trans('lang.employee_role_help')}}</div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="ec-form-label">{{ trans('lang.first_name') }}</label>
                                                                <div class="ec-fcol">
                                                                    <input type="text" class="form-control user_first_name" required>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="ec-form-label">{{ trans('lang.last_name') }}</label>
                                                                <div class="ec-fcol">
                                                                    <input type="text" class="form-control user_last_name">
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="ec-form-label">{{ trans('lang.email') }}</label>
                                                                <div class="ec-fcol">
                                                                    <input type="email" class="form-control user_email" required>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="ec-form-label">{{ trans('lang.password') }}</label>
                                                                <div class="ec-fcol">
                                                                    <input type="password" class="form-control password res_password" required>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6 mb-3">
                                                                <label class="ec-form-label">{{ trans('lang.user_phone') }}</label>
                                                                <div class="ec-fcol">
                                                                    <div class="phone-box position-relative" id="phone-box">
                                                                       <select name="country" id="country_selector" class="country_code">
                                                                            @foreach($countries as $country)
                                                                            <option phoneCode="{{ $country->phoneCode }}" value="{{ $country->code }}">
                                                                                +{{ $country->phoneCode }} {{ $country->countryName }}</option>
                                                                            @endforeach
                                                                        </select>
                                                                        <input class="form-control user_phone" placeholder="{{trans('lang.phone')}}" id="phone" type="phone" name="phone" value="{{ old('phone') }}" required autocomplete="phone" autofocus>
                                                                        <div id="error2" class="err"></div>
                                                                    </div>
                                                                </div>
                                                            </div>
                        
                        
                        
                                                            <div class="col-12 mb-3">
                                                                <label class="ec-form-label">{{ trans('lang.profile_pic') }}</label>
                                                                <div class="ec-fcol">
                                                                    <label class="ec-upload" data-placeholder="{{ trans('lang.click_to_upload') }}">
                                                                        <input type="file" onChange="handleFileSelectProfile(event,'vendor')">
                                                                        <i class="mdi mdi-cloud-upload-outline"></i>
                                                                        <span class="ec-upload-text">{{ trans('lang.click_to_upload') }}</span>
                                                                    </label>
                                                                    <div id="uploding_image_owner"></div>
                                                                    <div class="uploaded_image_owner mt-3" style="display:none;"><img id="uploaded_image_owner" src="" width="150px" height="150px;">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-3 col-sm-6 mb-2">
<div class="switch-box switch-box-tight">
                                                    <label class="ec-form-label" for="is_active">{{ trans('lang.active') }}</label>
                                                    <label class="switch">
                                                        <input type="checkbox" id="is_active">
                                                        <span class="slider round"></span>
                                                    </label>
                                                </div>
</div>
                    </div>
                </div>

                <div class="ec-form-actions">
                <button type="button" class="btn ec-btn-brand save_from_btn">{{ trans('lang.create_employee_btn') }}</button>
                <a href="{!! route('employee.index') !!}" class="btn ec-btn-ghost">{{ trans('lang.cancel') }}</a>
            </div>
            </div>
    </div>
</div>
@endsection
@section('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/compressorjs/1.1.1/compressor.min.js" integrity="sha512-VaRptAfSxXFAv+vx33XixtIVT9A/9unb1Q8fp63y1ljF+Sbka+eMJWoDAArdm7jOYuLQHVx5v60TQ+t3EA8weA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.26.0/moment.min.js"></script>
    <script>
        var database = firebase.firestore();
        var geoFirestore = new GeoFirestore(database);
        var storageRef = firebase.storage().ref('images');
        var storage = firebase.storage();
        var photo = "";
        var profilephoto = '';
        var profileFileName = '';
        var documentphoto = '';
        var docuemntFileName = '';

        var restaurant_id = "";
        var vendorUserId = "{{ $vendorUserId }}";
        var zoneId = '';
        var authRole = "{{ $authRole }}";
        var empVendorId = "{{ $empVendorId }}";
        let currentPermissions = {
            isActive: true   
        };

        var placeholderImage = '';
        var createdAtman = firebase.firestore.Timestamp.fromDate(new Date());
        var placeholder = database.collection('settings').doc('placeHolderImage');
        placeholder.get().then(async function(snapshotsimage) {
            var placeholderImageData = snapshotsimage.data();
            placeholderImage = placeholderImageData.image;
        })        
        
        loadEmployeeRoles();

        async function loadEmployeeRoles() {
            try {
                // First check if logged in user is vendor owner
                if (authRole === 'employee') {
                    // Employee login
                    const employeeDoc = await database.collection('users').doc(vendorUserId).get();
                    if (employeeDoc.exists) {
                        const employeeData = employeeDoc.data();
                        // Get vendor/restaurant ID from employee
                        restaurant_id = employeeData.vendorID || "";
                        zoneId = employeeData.zoneId || "";
                    }
                }else{
                    // Vendor owner login
                    const vendorSnapshots = await database.collection('vendors').where('author', "==", vendorUserId).get();
                    if (!vendorSnapshots.empty) {
                        const vendorData = vendorSnapshots.docs[0].data();
                        restaurant_id = vendorData.id;
                        zoneId = vendorData.zoneId;
                    }
                }
                if (!restaurant_id) {
                    console.warn("Store ID not found");
                    return;
                }
                // Load roles
                const roleSnapshot = await database
                    .collection('vendor_employee_roles')
                    .where('vendorId', '==', restaurant_id)
                    .where('isEnable', '==', true)
                    .get();

                const select = document.getElementById('employee_role');
                select.innerHTML = `<option value="">{{ trans("lang.select_role") }}</option>`;

                if (roleSnapshot.empty) {
                    console.warn("No roles found for vendor:", restaurant_id);
                    return;
                }

                roleSnapshot.forEach(function(doc) {
                    const role = doc.data();
                    const option = document.createElement('option');
                    option.value = doc.id;
                    option.textContent = role.title || `Unnamed Role (${doc.id})`;
                    select.appendChild(option);
                });

            } catch (err) {
                console.error("Error loading roles:", err);
            }
        }

        document.addEventListener("DOMContentLoaded", async function() {
            if (authRole === 'employee') {               
                const perm = await getEmployeePermissionForTitle(vendorUserId, "All Employee");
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
            $("#country_selector").select2({
                templateResult: formatState,
                templateSelection: formatState2,
                placeholder: "{{trans('lang.select_country')}}",
                allowClear: true
            });

        });

        $(".save_from_btn").click(async function() {
            var userFirstName = $(".user_first_name").val();
            var userLastName = $(".user_last_name").val();
            var email = $(".user_email").val();
            var password = $(".password").val();
            var userPhone = $(".user_phone").val();
            var countryCode = '+' + $("#country_selector option:selected").attr('phoneCode');
		    var isoCode = $("#country_selector").val();
            var isActive = $("#is_active").is(':checked') ? true : false;           
            var selectedRoleId = $("#employee_role").val();
            if (!selectedRoleId) {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{ trans('lang.please_select_an_employee_role') }}</p>");
                window.scrollTo(0, 0);
                return;
            }
            else if (userFirstName == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{ trans('lang.user_first_name_help') }}</p>");
                window.scrollTo(0, 0);
            } else if (email == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{ trans('lang.user_email_help') }}</p>");
                window.scrollTo(0, 0);
            } else if (password == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{ trans('lang.user_password_help') }}</p>");
                window.scrollTo(0, 0);
            } else if ($("#country_selector").val() == '' || $("#country_selector").val() == null) {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{ trans('lang.select_country_code') }}</p>");
                window.scrollTo(0, 0);
            } else if (userPhone == '') {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append("<p>{{ trans('lang.user_phone_help') }}</p>");
                window.scrollTo(0, 0);
            } else if (!restaurant_id) {
                $(".error_top").show();
                $(".error_top").html("");
                $(".error_top").append(
                    "<p>{{ trans('lang.vendor_id_not_found_please_try_again') }}</p>");
                window.scrollTo(0, 0);
                return;
            }  else {
                jQuery("#data-table_processing").show();
                var id = database.collection('tmp').doc().id;
                await storeImageData().then(async (IMG) => {
                    firebase.auth().createUserWithEmailAndPassword(email, password)
                        .then(async function(firebaseUser) {
                            user_id = firebaseUser.user.uid;
                            database.collection('users').doc(user_id).set({
                                'firstName': userFirstName,
                                'lastName': userLastName,
                                'email': email,
                                'countryCode': countryCode,
                                'phoneNumber': userPhone,
                                'countryISOCode': isoCode,
                                'profilePictureURL': IMG && IMG.profileImage ? IMG.profileImage : "",
                                'role': 'employee',
                                'id': user_id,
                                'createdAt': createdAtman,
                                'provider': "email",
                                'appIdentifier': "web",
                                'vendorID': restaurant_id,
                                'active': isActive,
                                'isDocumentVerify': true,
                                'zoneId': zoneId,
                                'isActive': false,
                                'employeePermissionId': selectedRoleId,

                            }).then(function(result) {

                                 $.ajax({
                                    type: 'POST',
                                    url: "{{route('setTokenEmployee')}}",
                                    data: {
                                        id: user_id,
                                        userId: user_id,
                                        email: email,
                                        password: password,
                                        firstName: userFirstName,
                                        lastName: userLastName,
                                        profilePicture: IMG && IMG.profileImage ? IMG.profileImage : ""
                                    },
                                    headers: {
                                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                                    },
                                    success: function (data) {
                                        if (data.access) {
                                            window.location = "{{ route('employee.index') }}";
                                        } else {
                                            jQuery('#data-table_processing').hide();
                                            $(".error_top").show();
                                            $(".error_top").html("");
                                            $(".error_top").append("<p>Failed to set token.</p>");
                                        }
                                    },
                                    error: function () {
                                        jQuery('#data-table_processing').hide();
                                        $(".error_top").show();
                                        $(".error_top").html("");
                                        $(".error_top").append("<p>An error occurred while setting the token.</p>");
                                    }
                                });

                                jQuery("#data-table_processing").hide();
                            });
                        }).catch(error => {
                            jQuery("#data-table_processing").hide();
                            $(".error_top").show();
                            $(".error_top").html("");
                            var errorMessage = handleFirebaseAuthError(error);
                            $(".error_top").append("<p>" + errorMessage + "</p>");
                            window.scrollTo(0, 0);
                        });
                }).catch(function(error) {
                    jQuery("#data-table_processing").hide();
                    $(".error_top").show();
                    $(".error_top").html("");
                    $(".error_top").append("<p>" + error + "</p>");
                    window.scrollTo(0, 0);
                });
            }
        })
        async function storeImageData() {
            var newPhoto = [];
            newPhoto['profileImage'] = profilephoto;
            try {
                if (profilephoto != '' && profilephoto != null) {
                    profilephoto = profilephoto.replace(/^data:image\/[a-z]+;base64,/, "")
                    var uploadTask = await storageRef.child(profileFileName).putString(profilephoto, 'base64', {
                        contentType: 'image/jpg'
                    });
                    var downloadURL = await uploadTask.ref.getDownloadURL();
                    newPhoto['profileImage'] = downloadURL;
                    profilephoto = downloadURL;
                }

            } catch (error) {
                console.log("ERR ===", error);
            }
            return newPhoto;
        }

        function handleFileSelectProfile(evt) {
            var f = evt.target.files[0];
            var reader = new FileReader();
            new Compressor(f, {
                quality: <?php echo env('IMAGE_COMPRESSOR_QUALITY', 0.8); ?>,
                success(result) {
                    f = result;
                    reader.onload = (function(theFile) {
                        return function(e) {
                            var filePayload = e.target.result;
                            var hash = CryptoJS.SHA256(Math.random() + CryptoJS.SHA256(filePayload));
                            var val = f.name;
                            var ext = val.split('.')[1];
                            var docName = val.split('fakepath')[1];
                            var filename = (f.name).replace(/C:\\fakepath\\/i, '');
                            var timestamp = Number(new Date());
                            var filename = filename.split('.')[0] + "_" + timestamp + '.' + ext;
                            profilephoto = filePayload;
                            profileFileName = filename;
                            $("#uploaded_image_owner").attr('src', profilephoto);
                            $(".uploaded_image_owner").show();
                        };
                    })(f);
                    reader.readAsDataURL(f);
                },
                error(err) {
                    console.log(err.message);
                },
            });
        }


        var newcountriesjs = '<?php echo json_encode($newcountriesjs); ?>';
        var newcountriesjs = JSON.parse(newcountriesjs);
        function formatState(state) {
            if (!state.id) {
                return state.text;
            }
            var countryCode = state.element.value.toLowerCase(); // "GB" → "gb"
            var baseUrl = "<?php echo URL::to('/'); ?>/scss/icons/flag-icon-css/flags";
            var $state = $(
                '<span><img src="' + baseUrl + '/' + countryCode + '.svg' + '" class="img-flag" /> ' + state.text + '</span>'
            );
            return $state;
        }
        function formatState2(state) {
            if (!state.id) {
            return state.text;
            }
            var countryCode = state.element.value.toLowerCase();
            var baseUrl = "<?php echo URL::to('/'); ?>/scss/icons/flag-icon-css/flags";
            var $state = $(
            '<span><img class="img-flag" src="' + baseUrl + '/' + countryCode + '.svg' + '" /> <span>' + state.text + '</span></span>'
            );
            return $state;
        }
       
        var globalSettingsRef = database.collection('settings').doc("globalSettings");

        globalSettingsRef.get().then(function(snapshot) {

            var globalSettings = snapshot.data();

            // No stored default — preselect the Philippines (PH).
            let defaultCountryCode = (globalSettings && globalSettings.defaultCountryCode)
                ? globalSettings.defaultCountryCode.toString().trim()
                : 'PH';
            let $option = null;
            $option = $("#country_selector option[value='" + defaultCountryCode.toUpperCase() + "']");

            if ($option.length === 0) {
            let phoneCode = defaultCountryCode.replace('+', '');
            $option = $("#country_selector option[phoneCode='" + phoneCode + "']");
            }

            if ($option.length === 0) {
            $option = $("#country_selector option[value='PH']");
            }

            if ($option.length > 0) {
            $("#country_selector").val($option.val()).trigger('change');
            } else {
            console.warn("Default country not found:", defaultCountryCode);
            }

        }).catch(function(error) {
            console.error("Error fetching global settings:", error);
        });
        // --- END OF DEFAULT COUNTRY LOGIC ---
    </script>
@endsection
