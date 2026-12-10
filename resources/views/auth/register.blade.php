<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@include('auth.partials.head')
<body class="foodie-auth">
<?php
$countries = file_get_contents(public_path('countriesdata.json'));
$countries = json_decode($countries);
$countries = (array) $countries;
$newcountries = [];
$newcountriesjs = [];
foreach ($countries as $keycountry => $valuecountry) {
    $newcountries[$valuecountry->phoneCode] = $valuecountry;
    $newcountriesjs[$valuecountry->phoneCode] = $valuecountry->code;
}
?>
{{-- Standard panel loader (same markup as layouts/app.blade.php): brand spinner + app name --}}
<div id="data-table_processing" class="page-overlay" style="display:none;">
    <div class="ec-loader-box">
        <span class="ec-spinner" role="status" aria-label="Loading"></span>
        <span class="ec-spinner-label" id="ec-loader-text">{{ $_COOKIE['application_name'] ?? config('app.name') }}</span>
    </div>
</div>

<section class="auth-split">
    @include('auth.partials.brand', ['auth_tagline' => 'lang.auth_signup_tagline'])

    <!-- Form panel -->
    <div class="auth-form-wrap">
        <div class="auth-card">
            <img src="{{ asset('images/logo_web.png') }}" class="auth-logo dark-logo" alt="logo">
            <h2>{{ trans('lang.sign_up_with_us') }}</h2>
            <p class="auth-sub">{{ trans('lang.auth_signup_sub') }}</p>

            {{-- The script writes into .error_top / .alert-success and reads the .user_* fields,
                 #country_selector.country_code, #phone, #error2, #hidden_uuid, #hidden_loginType. --}}
            <div class="error_top"></div>
            <div class="alert alert-success" style="display:none;"></div>

            <div class="auth-field">
                <label>{{ trans('lang.first_name') }}</label>
                <input type="text" class="user_first_name" placeholder="{{ trans('lang.user_first_name_help') }}" required>
            </div>
            <div class="auth-field">
                <label>{{ trans('lang.last_name') }}</label>
                <input type="text" class="user_last_name" placeholder="{{ trans('lang.user_last_name_help') }}">
            </div>
            <div class="auth-field">
                <label>{{ trans('lang.email') }}</label>
                <input type="email" class="user_email" placeholder="{{ trans('lang.user_email_help') }}" required>
            </div>
            <div class="auth-field">
                <label>{{ trans('lang.password') }}</label>
                <input type="password" class="user_password" placeholder="{{ trans('lang.user_password_help') }}" required>
            </div>
            <div class="auth-field">
                <label for="phone">{{ trans('lang.user_phone') }}</label>
                <div class="phone-box position-relative" id="phone-box">
                    <select name="country" id="country_selector" class="country_code">
                        @foreach($countries as $country)
                        <option phoneCode="{{ $country->phoneCode }}" value="{{ $country->code }}">
                            +{{ $country->phoneCode }} {{ $country->countryName }}</option>
                        @endforeach
                    </select>
                    <input class="form-control user_phone" placeholder="{{ trans('lang.phone') }}" id="phone" type="phone" name="phone"
                           value="{{ old('phone') }}" required autocomplete="phone">
                </div>
                <div id="error2" class="err"></div>
                @error('phone')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
                <input type="hidden" id="hidden_uuid" />
                <input type="hidden" id="hidden_loginType" />
            </div>

            <button type="button" class="auth-btn create_restaurant_btn">{{ trans('lang.create_account') }}</button>

            <div class="auth-or"><span>{{ trans('lang.or') }}</span></div>

            <a href="{{ route('login') }}" class="auth-btn-outline">{{ trans('lang.already_an_account') }} {{ trans('lang.sign_in') }}</a>
        </div>
    </div>
</section>
<script src="https://cdnjs.cloudflare.com/ajax/libs/compressorjs/1.1.1/compressor.min.js"
    integrity="sha512-VaRptAfSxXFAv+vx33XixtIVT9A/9unb1Q8fp63y1ljF+Sbka+eMJWoDAArdm7jOYuLQHVx5v60TQ+t3EA8weA=="
    crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/3.1.9-1/crypto-js.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/js/select2.min.js')) }}"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-database-compat.js"></script>
<script src="https://unpkg.com/geofirestore/dist/geofirestore.js"></script>
<script src="https://cdn.firebase.com/libs/geofire/5.0.1/geofire.min.js"></script>
<script src="{{ asset('js/crypto-js.js') . '?v=' . @filemtime(public_path('js/crypto-js.js')) }}"></script>
<script src="{{ asset('js/jquery.cookie.js') . '?v=' . @filemtime(public_path('js/jquery.cookie.js')) }}"></script>
<script src="{{ asset('js/jquery.validate.js') . '?v=' . @filemtime(public_path('js/jquery.validate.js')) }}"></script>
<script>
    document.querySelector('.user_phone').addEventListener('input', function(e) {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
    
    var database = firebase.firestore();
    var geoFirestore = new GeoFirestore(database);
    var storageRef = firebase.storage().ref('images');
    var createdAt = firebase.firestore.Timestamp.fromDate(new Date());
    var autoAprroveRestaurant = database.collection('settings').doc("restaurant");
    
    var adminEmail = '';
    var emailSetting = database.collection('settings').doc('emailSetting');
    var email_templates = database.collection('email_templates').where('type', '==', 'new_vendor_signup');
    var emailTemplatesData = null;
    var commissionBusinessModel = database.collection('settings').doc("AdminCommission");
    var subscriptionBusinessModel = database.collection('settings').doc("restaurant");
    let isRestaurantVerification = false;

    $(document).ready(async function() {
        
        jQuery("#data-table_processing").show();
        const urlParams = new URLSearchParams(window.location.search);          

        const firstName = urlParams.get('firstName') ? decodeURIComponent(urlParams.get('firstName')) : '';
        const lastName = urlParams.get('lastName') ? decodeURIComponent(urlParams.get('lastName')) : '';
        const email = urlParams.get('email') ? decodeURIComponent(urlParams.get('email')) : '';
        const uuid = urlParams.get('uuid') || '';
        const loginType = urlParams.get('loginType') || '';  

        if (firstName) {
            $(".user_first_name").val(firstName);          
        }
        if (lastName) {
            $(".user_last_name").val(lastName);          
        }
        if (email) {
            $(".user_email").val(email);
            $(".user_email").attr("readonly", true);           
        }
        if (uuid) {
            $("#hidden_uuid").val(uuid);
        }
        if (loginType) {
            $("#hidden_loginType").val(loginType);
            if (loginType === "google") {
                // the Google account authenticates the owner — nothing here creates a
                // password, so the field is hidden and dropped from validation
                $(".user_password").val('').prop('required', false)
                    .closest('.auth-field').hide();
            }
        }

        jQuery("#country_selector").select2({
            templateResult: formatState,
            templateSelection: formatState2,
            placeholder: "Select Country",
            allowClear: true
        });
        await email_templates.get().then(async function(snapshots) {
            emailTemplatesData = snapshots.docs[0].data();
        });
        await emailSetting.get().then(async function(snapshots) {
            var emailSettingData = snapshots.data();
            adminEmail = emailSettingData.userName;
        });
        jQuery("#data-table_processing").hide();
    });

    $(".create_restaurant_btn").click(async function() {
        
        $(".error_top").hide();

        var userFirstName = $(".user_first_name").val();
        var userLastName = $(".user_last_name").val();
        var email = $(".user_email").val().toLowerCase().trim();
        var password = $(".user_password").val();
        
        var countryCode = '+' + $(".country_code option:selected").attr('phoneCode');
        var userPhone = $(".user_phone").val();
		var isoCode = $(".country_code").val();
        var userFullPhoneNumber = '+' + countryCode + '' + userPhone;

        // Field validation comes first — the duplicate-account check runs only on valid input.
        function fieldError(msg) {
            $(".error_top").show().html("").append("<p>" + msg + "</p>");
            window.scrollTo(0, 0);
        }
        if (userFirstName == '') { fieldError("{{ trans('lang.enter_owners_name_error') }}"); return false; }
        if (userLastName == '') { fieldError("{{ trans('lang.enter_owners_last_name_error') }}"); return false; }
        if (email == '') { fieldError("{{ trans('lang.enter_owners_email') }}"); return false; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { fieldError("{{ trans('lang.login_invalid_email') }}"); return false; }
        var isGoogleSignup = $("#hidden_loginType").val() === "google" && !!$("#hidden_uuid").val();
        if (!isGoogleSignup && password == '') { fieldError("{{ trans('lang.enter_owners_password_error') }}"); return false; }
        if (userPhone == '') { fieldError("{{ trans('lang.enter_owners_phone') }}"); return false; }
        if (!/^\d{6,15}$/.test(userPhone)) { fieldError("{{ trans('lang.login_invalid_phone') }}"); return false; }

        let docRef = await database.collection('settings').doc('document_verification_settings').get();
        let docData = docRef.data();
        isRestaurantVerification = docData.isRestaurantVerification;

        var restaurant_active = false;
        const snapshots = await autoAprroveRestaurant.get();

        const emailCheck = await database.collection("users").where('email', '==', email).get();
        if (emailCheck.docs.length > 0) {
            fieldError("{{ trans('lang.already_account_with_same_email') }}");
            return false;
        }
        var restaurantSettingdata = snapshots.data();
        if (restaurantSettingdata.auto_approve_restaurant === true) {
            restaurant_active = true;
        }
        
        var user_name = userFirstName + " " + userLastName;        
        var user_id = '';
        var name = userFirstName + " " + userLastName;
        var existingUUID = $("#hidden_uuid").val();
        var loginType = $("#hidden_loginType").val();

        // If coming from Google, use the passed UUID; else, create new one
        if (loginType === "google" && existingUUID) {
            user_id = existingUUID;
        } else {
            user_id = "<?php echo uniqid(); ?>";
        }

        {
            jQuery("#data-table_processing").show();
            var ecSignup = isGoogleSignup
                ? Promise.resolve({ user: { uid: existingUUID } })   // Google account already exists
                : firebase.auth().createUserWithEmailAndPassword(email, password);
            ecSignup
                .then(async function(firebaseUser) {
                    user_id = firebaseUser.user.uid;
                    database.collection('users').doc(user_id).set({
                        'appIdentifier': "web",
                        'firstName': userFirstName,
                        'lastName': userLastName,
                        'email': email,
                        'countryCode': countryCode,
                        'phoneNumber': userPhone,
                        'countryISOCode': isoCode,
                        'role': 'vendor',
                        'id': user_id,
                        'active': restaurant_active,
                        'createdAt': createdAt,
                        'provider': isGoogleSignup ? "google" : "email",
                        'isDocumentVerify': isRestaurantVerification === true ? false : true,
                        'isAutoVerify': isRestaurantVerification === false ? true : false,
                    }).then(function(result) {
                        autoAprroveRestaurant.get().then(async function(snapshots) {
                            var formattedDate = new Date();
                            var month = formattedDate.getMonth() + 1;
                            var day = formattedDate.getDate();
                            var year = formattedDate.getFullYear();
                            month = month < 10 ? '0' + month : month;
                            day = day < 10 ? '0' + day : day;
                            formattedDate = day + '-' + month + '-' + year;
                            var message = emailTemplatesData.message;
                            message = message.replace(/{userid}/g, user_id);
                            message = message.replace(/{username}/g,
                                userFirstName + ' ' + userLastName);
                            message = message.replace(/{useremail}/g, email);
                            message = message.replace(/{userphone}/g,
                                userPhone);
                            message = message.replace(/{date}/g, formattedDate);
                            emailTemplatesData.message = message;
                            var url = "{{ url('send-email') }}";
                            var sendEmailStatus = await sendEmail(url,
                                emailTemplatesData.subject,
                                emailTemplatesData.message, [adminEmail]);
                            if (sendEmailStatus) {
                                var restaurantdata = snapshots.data();
                                if (restaurantdata.auto_approve_restaurant ==
                                    false) {
                                    $(".alert-success").show();
                                    $(".alert-success").html("");
                                    $(".alert-success").append(
                                        "<p>{{ trans('lang.signup_waiting_approval') }}</p>"
                                    );
                                    window.scrollTo(0, 0);
                                    setTimeout(function() {
                                        window.location.href =
                                            '{{ route('login') }}';
                                    }, 5000);
                                } else {
                                    $(".alert-success").show();
                                    $(".alert-success").html("");
                                    $(".alert-success").append(
                                        "<p>{{ trans('lang.thank_you_signup_msg') }}</p>"
                                    );
                                    window.scrollTo(0, 0);
                                    setTimeout(function() {
                                        window.location.href ="{{ route('subscription-plan.show') }}";
                                    }, 5000);
                                }
                            }
                        });
                    }).catch(err => {
                        jQuery("#data-table_processing").hide();
                        $(".error_top").show();
                        $(".error_top").html("");
                        $(".error_top").append("<p>" + err + "</p>");
                        window.scrollTo(0, 0);
                    });
                }).catch(function(error) {                  
                    jQuery("#data-table_processing").hide();
                    $(".error_top").show();
                    $(".error_top").html("");

                    let errorMessage = "{{ trans('lang.something_went_wrong') }}"; 

                    if (error.code === 'auth/email-already-in-use') {
                        errorMessage = "{{ trans('lang.already_account_with_same_email') }}";
                        $(".user_email").focus();
                    } else if (error.code === 'auth/invalid-email') {
                        errorMessage = "{{ trans('lang.enter_owners_email_error') }}"; 
                    } else if (error.code === 'auth/weak-password') {
                        errorMessage = "{{ trans('lang.password_too_weak') }}"; 
                    } else if (error.code === 'auth/operation-not-allowed') {
                        errorMessage = "{{ trans('lang.email_password_sign_up_is_not_enabled_in_firebase_console') }}";
                    } else {
                        console.error("Firebase Auth Error:", error.code, error.message);
                        errorMessage = error.message || "{{ trans('lang.something_went_wrong') }}";
                    }

                    $(".error_top").append("<p>" + errorMessage + "</p>");
                    window.scrollTo(0, 0);
                });
        }
    })
    async function sendEmail(url, subject, message, recipients) {
        var checkFlag = false;
        await $.ajax({
            type: 'POST',
            data: {
                subject: subject,
                message: message,
                recipients: recipients
            },
            url: url,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(data) {
                checkFlag = true;
            },
            error: function(xhr, status, error) {
                checkFlag = true;
            }
        });
        return checkFlag;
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
		if (globalSettings) {
			if (globalSettings.store_panel_color && window.applyAdminTheme) { window.applyAdminTheme(globalSettings.store_panel_color); }
			if (globalSettings.applicationName) { $('#auth-app-name, #ec-loader-text').text(globalSettings.applicationName); }
			if (globalSettings.appLogo) { $('.dark-logo').attr('src', globalSettings.appLogo); }
		}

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
    $('#phone').on('keypress', function(event) {
        if (!(event.which >= 48 && event.which <= 57)) {
            document.getElementById('error2').innerHTML = "Accept only Number";
            return false;
        } else {
            document.getElementById('error2').innerHTML = "";
            return true;
        }
    });
</script>
@include('auth.partials.tail')
</body>
</html>
