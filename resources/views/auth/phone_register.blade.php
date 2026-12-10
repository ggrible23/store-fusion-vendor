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
            <p class="auth-sub">{{ trans('lang.auth_signup_phone_sub') }}</p>

            <div class="error_top"></div>
            <div class="alert alert-success" style="display:none;"></div>

            {{-- Ids kept for the page script: #firstName_div/#firstName/#hidden_fName, #lastName_div/#lastName/#hidden_lName,
                 #email_div/#email/#hidden_email, #phone-box, #country_selector.country_code, #phone, #error2,
                 #otp-box, #verificationcode, .otp_error, #recaptcha-container, #verify_btn, #send-code. --}}
            <form class="form-material" name="loginwithphon" id="login-with-phone-box" action="#">
                @csrf
                <div class="auth-field" id="firstName_div">
                    <label for="firstName">{{ trans('lang.first_name') }}</label>
                    <input type="text" placeholder="{{ trans('lang.enter_first_name') }}" id="firstName" required>
                    <input type="hidden" id="hidden_fName" />
                </div>
                <div class="auth-field" id="lastName_div">
                    <label for="lastName">{{ trans('lang.last_name') }}</label>
                    <input type="text" placeholder="{{ trans('lang.enter_last_name') }}" id="lastName" required>
                    <input type="hidden" id="hidden_lName" />
                </div>
                <div class="auth-field" id="email_div">
                    <label for="email">{{ trans('lang.email') }}</label>
                    <input type="email" placeholder="{{ trans('lang.enter_email') }}" class="user_email" id="email" required>
                    <input type="hidden" id="hidden_email" />
                </div>
                <div class="auth-field" id="phone-box">
                    <label for="phone">{{ trans('lang.phone') }}</label>
                    <div class="phone-box position-relative">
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
                </div>
                <div class="auth-field" id="otp-box" style="display:none;">
                    <label for="verificationcode">{{ trans('lang.otp') }}</label>
                    <input placeholder="{{ trans('lang.otp') }}" id="verificationcode" type="text" name="otp" value="{{ old('otp') }}"
                           required autocomplete="otp">
                    <div class="otp_error"></div>
                </div>
                <div id="recaptcha-container" style="display:none;"></div>

                <button type="button" style="display:none;" onclick="applicationVerifier()" id="verify_btn" class="auth-btn">{{ trans('lang.otp_verify') }}</button>
                <button type="button" onclick="sendOTP()" id="send-code" class="auth-btn">{{ trans('lang.otp_send') }}</button>
            </form>

            <div class="auth-or"><span>{{ trans('lang.or') }}</span></div>

            <a href="{{ url('login') }}" class="auth-btn-outline">{{ trans('lang.already_an_account') }} {{ trans('lang.sign_in') }}</a>
        </div>
    </div>
</section>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="{{ asset('assets/plugins/bootstrap/js/popper.min.js') . '?v=' . @filemtime(public_path('assets/plugins/bootstrap/js/popper.min.js')) }}"></script>
<script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') . '?v=' . @filemtime(public_path('assets/plugins/bootstrap/js/bootstrap.min.js')) }}"></script>
<script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/js/select2.min.js')) }}"></script>
<script src="{{ asset('js/jquery.slimscroll.js') . '?v=' . @filemtime(public_path('js/jquery.slimscroll.js')) }}"></script>
<script src="{{ asset('js/waves.js') . '?v=' . @filemtime(public_path('js/waves.js')) }}"></script>
<script src="{{ asset('js/sidebarmenu.js') . '?v=' . @filemtime(public_path('js/sidebarmenu.js')) }}"></script>
<script src="{{ asset('assets/plugins/sticky-kit-master/dist/sticky-kit.min.js') . '?v=' . @filemtime(public_path('assets/plugins/sticky-kit-master/dist/sticky-kit.min.js')) }}"></script>
<script src="{{ asset('assets/plugins/sparkline/jquery.sparkline.min.js') . '?v=' . @filemtime(public_path('assets/plugins/sparkline/jquery.sparkline.min.js')) }}"></script>
<script src="{{ asset('js/custom.min.js') . '?v=' . @filemtime(public_path('js/custom.min.js')) }}"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-database-compat.js"></script>
<script src="{{ asset('js/crypto-js.js') . '?v=' . @filemtime(public_path('js/crypto-js.js')) }}"></script>
<script src="{{ asset('js/jquery.cookie.js') . '?v=' . @filemtime(public_path('js/jquery.cookie.js')) }}"></script>
<script src="{{ asset('js/jquery.validate.js') . '?v=' . @filemtime(public_path('js/jquery.validate.js')) }}"></script>
<script src="https://unpkg.com/geofirestore/dist/geofirestore.js"></script>
<script src="https://cdn.firebase.com/libs/geofire/5.0.1/geofire.min.js"></script>

<script type="text/javascript">
      
    var database = firebase.firestore();
    // Brand colour / logo / app name from Firestore (first paint used the store_panel_color cookie)
    database.collection('settings').doc('globalSettings').get().then(function (snap) {
        var g = snap.data() || {};
        if (g.store_panel_color && window.applyAdminTheme) { window.applyAdminTheme(g.store_panel_color); }
        if (g.applicationName) { $('#auth-app-name, #ec-loader-text').text(g.applicationName); }
        if (g.appLogo) { $('.dark-logo').attr('src', g.appLogo); }
    }).catch(function () {});
    var createdAtman = firebase.firestore.Timestamp.fromDate(new Date());
    var createdAt = {
        _nanoseconds: createdAtman.nanoseconds,
        _seconds: createdAtman.seconds
    };
    var adminEmail = '';
    var emailSetting = database.collection('settings').doc('emailSetting');
    var email_templates = database.collection('email_templates').where('type', '==', 'new_vendor_signup');
    var emailTemplatesData = null;
    var restaurant_user_active = false;
    var autoAprroveRestaurantUser = database.collection('settings').doc("restaurant");
    autoAprroveRestaurantUser.get().then(async function(snapshots) {
        var restaurantdata = snapshots.data();
        if (restaurantdata.auto_approve_restaurant == true) {
            restaurant_user_active = true;
        }
    });
    window.recaptchaVerifier = new firebase.auth.RecaptchaVerifier('recaptcha-container', {
        'size': 'invisible',
        'callback': (response) => {}
    });

    let isRestaurantVerification = false;

    jQuery(document).ready(async function() {

        let docRef = await database.collection('settings').doc('document_verification_settings').get();
        let docData =  docRef.data();
        isRestaurantVerification = docData.isRestaurantVerification;

        await email_templates.get().then(async function(snapshots) {
            emailTemplatesData = snapshots.docs[0].data();
        });
        await emailSetting.get().then(async function(snapshots) {
            var emailSettingData = snapshots.data();
            adminEmail = emailSettingData.userName;
        });
        jQuery("#country_selector").select2({
            templateResult: formatState,
            templateSelection: formatState2,
            placeholder: "Select Country",
            allowClear: true
        });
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

    // A RecaptchaVerifier is single-use: after one signInWithPhoneNumber the same instance never
    // resolves again (resend OTP hung with the loader up). Rebuild it for every send.
    function freshRecaptchaVerifier() {
        if (window.recaptchaVerifier) { try { window.recaptchaVerifier.clear(); } catch (e) {} window.recaptchaVerifier = null; }
        jQuery("#recaptcha-container").show();
        window.recaptchaVerifier = new firebase.auth.RecaptchaVerifier('recaptcha-container', {
            'size': 'invisible',
            'callback': (response) => {}
        });
        return window.recaptchaVerifier;
    }
    function sendOTP() {
        $(".otp").val("");
        freshRecaptchaVerifier();
        var firstName = $('#firstName').val().trim();
        var lastName = $('#lastName').val().trim();
        var email = $('#email').val().trim().toLowerCase();
        // Validate field by field and stop at the first problem — querying Firestore with empty
        // values matched records whose email / phone is blank and produced bogus "already exists" errors.
        function fieldError(msg) { $(".error_top").show().html("").append("<p>" + msg + "</p>"); window.scrollTo(0, 0); }
        if (firstName == "") { fieldError("{{ trans('lang.enter_owners_name_error') }}"); return; }
        if (lastName == "") { fieldError("{{ trans('lang.enter_owners_last_name_error') }}"); return; }
        if (email == "") { fieldError("{{ trans('lang.enter_owners_email') }}"); return; }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { fieldError("{{ trans('lang.login_invalid_email') }}"); return; }
        if (jQuery("#phone").val().trim() == "") { fieldError("{{ trans('lang.enter_owners_phone') }}"); return; }
        if (!/^\d{6,15}$/.test(jQuery("#phone").val().trim())) { fieldError("{{ trans('lang.login_invalid_phone') }}"); return; }
        database.collection("users")
        .where("email", "==", email)
        .limit(1)
        .get()
        .then(function(emailSnapshot) {
            if (!emailSnapshot.empty) {
                fieldError("{{ trans('lang.already_account_with_same_email') }}");
                return;
            }
            var phone = jQuery("#phone").val();
            var phoneCode = jQuery("#country_selector option:selected").attr('phoneCode');
            var phoneNumber = '+' + phoneCode + jQuery("#phone").val();
            database.collection("users").where('phoneNumber', '==', phone).get().then(async function(snapshots) {
                if (snapshots.docs.length > 0) {
                    fieldError("{{ trans('lang.already_account_with_phone') }}");
                    return false;
                } else {
                    $('#hidden_fName').val(firstName);
                    $('#hidden_lName').val(lastName);
                    $('#hidden_email').val(email);
                    firebase.auth().signInWithPhoneNumber(phoneNumber, window.recaptchaVerifier)
                        .then(function(confirmationResult) {
                            window.confirmationResult = confirmationResult;
                            if (confirmationResult.verificationId) {
                                $('#firstName_div').hide();
                                $('#lastName_div').hide();
                                $(".error_top").hide();
                                $('#phone-box').hide();
                                jQuery("#recaptcha-container").hide();
                                jQuery("#verify_btn").show();
                                jQuery("#otp-box").show();
                            }
                        })
                        .catch(function(error) {
                            // e.g. auth/invalid-phone-number (TOO_LONG) — surface it, do not leave the loader up
                            fieldError(window.authErrorText ? authErrorText(error) : (error && error.message) || 'Error');
                        });
                }
            })
        })
    }

    function applicationVerifier() {
        var code = $('#verificationcode').val();
        if (code == "") {
            $('.otp_error').html('Please Enter OTP')
        } else {
            window.confirmationResult.confirm(document.getElementById("verificationcode").value)
                .then(async function(result) {
                    var phone = jQuery("#phone").val();
                    var countryCode = '+' + $(".country_code option:selected").attr('phoneCode');
                    var isoCode = $(".country_code").val();
                    var firstName = $('#hidden_fName').val();
                    var lastName = $('#hidden_lName').val();
                    var email = $('#hidden_email').val();
                    var password = "";
                    var uuid = result.user.uid;
                    database.collection("users").doc(uuid).set({
                        'email': email,
                        'firstName': firstName,
                        'lastName': lastName,
                        'id': uuid,
                        'countryCode': countryCode,
                        'phoneNumber': phone,
                        'countryISOCode': isoCode,
                        'role': "vendor",
                        'profilePictureURL': "",
                        'active': restaurant_user_active,
                        'createdAt': createdAtman,
                        'provider': "phone",
                        'isDocumentVerify': isRestaurantVerification === true ? false : true,
                        'isAutoVerify': isRestaurantVerification === false ? true : false,
                    }).then(() => {
                        autoAprroveRestaurantUser.get().then(async function(snapshots) {
                            var formattedDate = new Date();
                            var month = formattedDate.getMonth() + 1;
                            var day = formattedDate.getDate();
                            var year = formattedDate.getFullYear();
                            month = month < 10 ? '0' + month : month;
                            day = day < 10 ? '0' + day : day;
                            formattedDate = day + '-' + month + '-' + year;
                            var message = emailTemplatesData.message;
                            message = message.replace(/{userid}/g, uuid);
                            message = message.replace(/{username}/g, firstName + ' ' + lastName);
                            message = message.replace(/{useremail}/g, "");
                            message = message.replace(/{userphone}/g, phone);
                            message = message.replace(/{date}/g, formattedDate);
                            emailTemplatesData.message = message;
                            var url = "{{ url('send-email') }}";
                            var sendEmailStatus = await sendEmail(url, emailTemplatesData.subject, emailTemplatesData.message, [adminEmail]);
                            if (sendEmailStatus) {
                                var approvaldata = snapshots.data();
                                if (approvaldata.auto_approve_restaurant == false) {
                                    $(".alert-success").show();
                                    $(".alert-success").html("");
                                    $(".alert-success").append("<p>{{ trans('lang.signup_waiting_approval') }}</p>");
                                    window.scrollTo(0, 0);
                                    setTimeout(function() {
                                        window.location.href = '{{ route('login') }}';
                                    }, 5000);
                                } else {
                                    $(".alert-success").show();
                                    $(".alert-success").html("");
                                    $(".alert-success").append("<p>{{ trans('lang.thank_you_signup_msg') }}</p>");
                                    window.scrollTo(0, 0);
                                    setTimeout(function() {
                                        window.location.href = '{{ route('login') }}';
                                    }, 5000);
                                }
                            }
                        });
                    });
                }).catch((error) => {
                    console.error("OTP verification failed ", error);
                    $(".otp_error").html("Invalid OTP");
                });
        }
    }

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
</script>
@include('auth.partials.tail')
</body>
</html>
