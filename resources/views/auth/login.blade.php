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
{{-- Processing overlay: the Google / phone flows show and hide this by id. --}}
{{-- Standard panel loader (same markup as layouts/app.blade.php): brand spinner + app name --}}
<div id="data-table_processing" class="page-overlay" style="display:none;">
    <div class="ec-loader-box">
        <span class="ec-spinner" role="status" aria-label="Loading"></span>
        <span class="ec-spinner-label" id="ec-loader-text">{{ $_COOKIE['application_name'] ?? config('app.name') }}</span>
    </div>
</div>

<section class="auth-split">
    @include('auth.partials.brand', ['auth_tagline' => 'lang.auth_brand_tagline'])

    <!-- Form panel -->
    <div class="auth-form-wrap">
        <div class="auth-card">
            <img src="{{ asset('images/logo_web.png') }}" class="auth-logo dark-logo" alt="logo">
            <h2>{{ trans('lang.auth_welcome_back') }}</h2>
            <p class="auth-sub">{{ trans('lang.auth_login_sub') }}</p>

            @if (count($errors) > 0)
                @foreach ($errors->all() as $message)
                    <div class="auth-alert">{{ $message }}</div>
                @endforeach
            @endif
            <div id="google_error" class="error mt-2" style="display:none;"></div>

            {{-- Email + password login. Every id / class below is read by the page script:
                 #email, #password, input[name=role], .email_error, .password_error, .role_error,
                 #password_required, #login_btn, #loginphon_btn, #googleBtn, #signup_btn, #signup_phone. --}}
            <form class="form-material" name="login" id="login-box">
                @csrf
                <div class="auth-field">
                    <label for="email">{{ trans('lang.email') }}</label>
                    <input placeholder="{{ trans('lang.email_address') }}" id="email" type="email" name="email"
                           value="{{ old('email') }}" autocomplete="email" autofocus>
                    <div class="error email_error"></div>
                    @error('email')
                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="auth-field">
                    <label for="password">{{ trans('lang.password') }}</label>
                    <input id="password" placeholder="{{ trans('lang.password') }}" type="password" name="password"
                           autocomplete="current-password">
                    <div class="error password_error"></div>
                    @error('password')
                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="auth-field">
                    <label>{{ trans('lang.login_as') }}</label>
                    <div class="auth-roles">
                        <div class="auth-role">
                            <input type="radio" name="role" id="role_vendor" value="vendor" checked>
                            <label for="role_vendor">{{ trans('lang.owner') }}</label>
                        </div>
                        <div class="auth-role">
                            <input type="radio" name="role" id="role_employee" value="employee">
                            <label for="role_employee">{{ trans('lang.employee') }}</label>
                        </div>
                    </div>
                    <div class="error role_error"></div>
                    @error('role')
                        <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
                <div class="auth-links">
                    <a href="{{ url('forgot-password') }}" class="standard-link">{{ trans('lang.forgot_password') }}?</a>
                </div>
                <div class="error" id="password_required"></div>

                <button type="submit" id="login_btn" class="auth-btn">{{ trans('lang.login') }}</button>
                <!-- <button type="button" onclick="loginWithPhoneClick()" id="loginphon_btn" class="auth-btn-outline">
                    <i class="fa fa-phone"></i> {{ trans('lang.login_with_phone') }}
                </button>

                <div id="googleBtn"></div>

                <div class="auth-or"><span>{{ trans('lang.or') }}</span></div>

                <a href="{{ route('register') }}" id="signup_btn" class="auth-btn">{{ trans('lang.sign_up') }}</a>
                <a href="{{ route('register.phone') }}" class="auth-btn-outline" id="signup_phone">
                    <i class="fa fa-phone"></i> {{ trans('lang.signup_with_phone') }}
                </a> -->
            </form>

            {{-- Phone (OTP) login. Ids kept: #phone-box, #country_selector.country_code, #phone,
                 #error2, #otp-box, #verificationcode, #recaptcha-container, #verify_btn, #sendotp_btn,
                 #password_required_new. --}}
            <form class="form-material" name="loginwithphon" id="login-with-phone-box" action="#" style="display:none">
                @csrf
                <div class="auth-field" id="phone-box">
                    <label for="phone">{{ trans('lang.phone') }}</label>
                    <div class="phone-box position-relative">
                        <select name="country" id="country_selector" class="country_code" @if(request('loginType') === 'phone') disabled @endif>
                            @foreach($countries as $country)
                            <option phoneCode="{{ $country->phoneCode }}" value="{{ $country->code }}">
                                +{{ $country->phoneCode }} {{ $country->countryName }}</option>
                            @endforeach
                        </select>
                        <input class="form-control user_phone" placeholder="{{ trans('lang.phone') }}" id="phone" type="text" name="phone" value="{{ old('phone') }}"
                               required autocomplete="phone">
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
                </div>
                <div id="recaptcha-container" style="display:none;"></div>

                <button type="button" style="display:none;" onclick="applicationVerifier()" id="verify_btn" class="auth-btn">
                    {{ trans('lang.otp_verify') }}
                </button>
                <button type="button" style="display:none;" onclick="sendOTP()" id="sendotp_btn" class="auth-btn">
                    {{ trans('lang.otp_send') }}
                </button>
                <button type="button" onclick="loginBackClick()" class="auth-btn-outline">
                    {{ trans('lang.login_with_email') }}
                </button>
                <div class="error mt-3" id="password_required_new"></div>
            </form>
        </div>
    </div>
</section>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/js/select2.min.js')) }}"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-database-compat.js"></script>
<script src="https://accounts.google.com/gsi/client" async defer></script>
<script src="{{ asset('js/crypto-js.js') . '?v=' . @filemtime(public_path('js/crypto-js.js')) }}"></script>
<script src="{{ asset('js/jquery.cookie.js') . '?v=' . @filemtime(public_path('js/jquery.cookie.js')) }}"></script>
<script src="{{ asset('js/jquery.validate.js') . '?v=' . @filemtime(public_path('js/jquery.validate.js')) }}"></script>
<script type="text/javascript">
    var database=firebase.firestore();
    var documentVerificationEnable=false;
    database.collection('settings').doc("document_verification_settings").get().then(async function(snapshots) {
        var documentVerification=snapshots.data();
        if(documentVerification.isRestaurantVerification) {
            documentVerificationEnable=true;
        }
    })
    var subscriptionModel=false;
    var businessModel=database.collection('settings').doc("restaurant");
    businessModel.get().then(async function(snapshots) {
        var businessModelSettings=snapshots.data();
        if(businessModelSettings.hasOwnProperty('subscription_model')&&
            businessModelSettings.subscription_model==true) {
            subscriptionModel=true;
        }
    });
    var commisionModel=false;
    var businessModel=database.collection('settings').doc("AdminCommission");
    businessModel.get().then(async function(snapshots) {
        var commissionSetting=snapshots.data();
        if(commissionSetting.isEnabled) {
            commisionModel=true;
        }
    });
    // User-facing role names: the stored role value "vendor" is shown as "Owner".
    function roleLabel(r) {
        return r === 'vendor' ? "{{ trans('lang.owner') }}" : (r === 'employee' ? "{{ trans('lang.employee') }}" : r);
    }
    function loginClick() {
        var email=$("#email").val();
        var password=$("#password").val();
        var role = $('input[name="role"]:checked').val();   
        $(".email_error").hide();
        $(".password_error").hide();
        $(".role_error").hide();
        if(email=='') {
            $(".email_error").show();
            $(".email_error").html("");
            $(".email_error").append("<p>{{ trans('lang.enter_owners_email') }}</p>");
            window.scrollTo(0,0);
            return;
        } 
        if(password=='') {
            $(".password_error").show();
            $(".password_error").html("");
            $(".password_error").append("<p>{{ trans('lang.enter_owners_password_error') }}</p>");
            window.scrollTo(0,0);
            return;
        }
        if (!role) {
            $(".role_error").show();
            $(".role_error").html("");
            $(".role_error").append("<p>{{ trans('lang.please_select_login_role') }}</p>");
            window.scrollTo(0,0);
            return;

        }
        // Email errors must report as email errors: validate the format here, and check the account
        // exists before signing in (Firebase answers wrong-email and wrong-password with the same
        // auth/invalid-credential code, so the sign-in error alone cannot tell them apart).
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            $(".email_error").show().html("").append("<p>{{ trans('lang.login_invalid_email') }}</p>");
            window.scrollTo(0,0);
            return;
        }
        database.collection("users").where("email", "==", email.toLowerCase().trim()).get().then(function(preSnap) {
            if (preSnap.docs.length <= 0) {
                $(".email_error").show().html("").append("<p>{{ trans('lang.email_user') }}</p>");
                window.scrollTo(0,0);
                return;
            }
            signInWithEmail(email, password, role);
        }).catch(function() {
            signInWithEmail(email, password, role);
        });
        return false;
    }
    // Firebase auth error → the field it belongs to (email vs password), in plain words
    function loginAuthError(error) {
        var code = (error && error.code) || '';
        if (code === 'auth/invalid-email' || code === 'auth/user-not-found') {
            $(".email_error").show().html("").append("<p>" + (code === 'auth/invalid-email' ? "{{ trans('lang.login_invalid_email') }}" : "{{ trans('lang.email_user') }}") + "</p>");
        } else if (code === 'auth/wrong-password' || code === 'auth/invalid-login-credentials' || code === 'auth/invalid-credential') {
            $(".password_error").show().html("").append("<p>{{ trans('lang.login_invalid_password') }}</p>");
        } else if (code === 'auth/too-many-requests') {
            $("#password_required").html("{{ trans('lang.login_too_many_attempts') }}");
        } else if (code === 'auth/user-disabled') {
            $("#password_required").html("{{ trans('lang.login_account_disabled') }}");
        } else if (code === 'auth/network-request-failed') {
            $("#password_required").html("{{ trans('lang.login_network_error') }}");
        } else {
            $("#password_required").html((error && error.message) || "{{ trans('lang.login_invalid_password') }}");
        }
        window.scrollTo(0,0);
    }
    function signInWithEmail(email, password, role) {
        firebase.auth().signInWithEmailAndPassword(email,password).then(function(result) {
            var userEmail=result.user.email;
            database.collection("users").where("email","==",userEmail).get().then(async function(snapshots) {
                if(snapshots.docs.length<=0) {
                    $("#password_required").html("<p>{{ trans('lang.email_user') }}</p>");
                    return false;
                }
                var userData=snapshots.docs[0].data();
                if (userData.role !== role) {
                    $("#password_required").html(
                        `<p>{{ trans('lang.selected_role') }} (${roleLabel(role)}) {{ trans('lang.does_not_match_your_account_type') }} (${roleLabel(userData.role)}).</p>`
                    ).css('color','red');
                    return;
                }

                if (!userData.active) {
                    $("#password_required").css('color','black').html(
                        "<p>{{ trans('lang.waiting_for_approval') }}</p>"
                    );
                    return;
                }
                var userToken=result.user.getIdToken();
                var uid=result.user.uid;
                if(userData.active==true) {
                    if(userData.role=="vendor") {
                        var user=userData.id;
                        var firstName=userData.firstName;
                        var lastName=userData.lastName;
                        var imageURL=userData.profilePictureURL;
                        if(userData.hasOwnProperty('isDocumentVerify')) {
                            var documentVerify=userData.isDocumentVerify
                        } else {
                            var documentVerify=false;
                        }
                        setCookie('documentVerify',documentVerify);
                        if(subscriptionModel||commisionModel) { 
                            if(userData.hasOwnProperty('subscriptionPlanId')&&userData.subscriptionPlanId!='' &&userData.subscriptionPlanId!=null) {
                                var isSubscribed='true';
                            }else{
                                var isSubscribed='false';
                            }
                        }else{
                            var isSubscribed='';
                        }
                        var url="{{ route('setToken') }}";
                        $.ajax({
                            type: 'POST',
                            url: url,
                            data: {
                                id: uid,
                                userId: user,
                                email: email,
                                password: password,
                                firstName: firstName,
                                lastName: lastName,
                                profilePicture: imageURL,
                                isSubscribed:isSubscribed
                            },
                            headers: {
                                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function(data) {
                                if(data.access) {
                                    var isDocumentVerified = userData.hasOwnProperty('isDocumentVerify') 
                                            ? userData.isDocumentVerify 
                                            : false;
                                    var isAutoVerified = userData.hasOwnProperty('isAutoVerify') 
                                            ? userData.isAutoVerify 
                                            : false;

                                    if(userData.hasOwnProperty('subscriptionPlanId') && userData.subscriptionPlanId != '' && userData.subscriptionPlanId != null) {

                                        if ((documentVerificationEnable == true && isAutoVerified == false) || (documentVerificationEnable == true && isDocumentVerified == false) ) {                                                        
                                            window.location = "{{ route('vendors.document') }}";
                                        } else if(documentVerificationEnable && isAutoVerified){
                                            window.location = "{{ route('dashboard') }}";
                                        }else if(!documentVerificationEnable && isAutoVerified){
                                            window.location = "{{ route('dashboard') }}";
                                        }else{
                                            window.location = "{{ route('dashboard') }}";
                                        }
                                        
                                    } else {
                                        if(subscriptionModel || commisionModel) {
                                             window.location= "{{ route('subscription-plan.show') }}";
                                        } else {

                                            if ((documentVerificationEnable == true && isAutoVerified == false) || (documentVerificationEnable == true && isDocumentVerified == false) ){                                                           
                                                window.location = "{{ route('vendors.document') }}";
                                            } else if(documentVerificationEnable && isAutoVerified){
                                                window.location = "{{ route('dashboard') }}";
                                            }else if(!documentVerificationEnable && isAutoVerified){
                                                window.location = "{{ route('dashboard') }}";
                                            }else{
                                                window.location = "{{ route('dashboard') }}";
                                            }
                                        }
                                    }
                                }
                            }
                        })
                    }else if (role === "employee") {
                        userToken.then(token => {
                            $.ajax({
                                type: 'POST',
                                url: "{{ route('setToken') }}",
                                data: {
                                    id: uid,
                                    userId: userData.id || uid,
                                    email: email,
                                    password: password,
                                    firstName: userData.firstName || '',
                                    lastName: userData.lastName || '',
                                    profilePicture: userData.profilePictureURL || '',
                                    isSubscribed: '',               
                                    role: role                     
                                },
                                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                                success: function(data) {
                                    if (data.access) {
                                        window.location = "{{ route('dashboard') }}";   // or employee-specific dashboard
                                    } else {
                                        $("#password_required").html("Login failed - token issue");
                                    }
                                },
                                error: function() {
                                    $("#password_required").html("Server error during login");
                                }
                            });
                        });
                    } else {
                    }
                } else {
                    $("#password_required").css('color','black').html(
                        "<p>{{ trans('lang.waiting_for_approval') }}</p>");
                    return false;
                }
            })
        }).catch(function(error) {
            $("#password_required").html("The entered password is invalid. Please check and try again.");
        });
        return false;
    }
    $('#phone').on('keypress',function(event) {
        if(!(event.which>=48&&event.which<=57)) {
            document.getElementById('error2').innerHTML="Accept only Number";
            return false;
        } else {
            document.getElementById('error2').innerHTML="";
            return true;
        }
    });
    var provider=new firebase.auth.PhoneAuthProvider();
    function loginWithPhoneClick() {
        jQuery("#login-box").hide();
        jQuery("#login-with-phone-box").show();
        jQuery("#phone-box").show();
        jQuery("#recaptcha-container").show();
        jQuery("#sendotp_btn").show();
        freshRecaptchaVerifier();
    }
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
    function loginBackClick() {
        jQuery("#login-box").show();
        jQuery("#login-with-phone-box").hide();
        jQuery("#sendotp_btn").hide();
    }
    function sendOTP() {
        $("#verificationcode").val(" ");
        $(".otp_error").html('');
        freshRecaptchaVerifier();
        if(jQuery("#phone").val() == ""){
            jQuery("#password_required_new").html("Please enter phonenumber.");
        }
        else
        {
            jQuery("#password_required_new").html("");
        }
        if(jQuery("#phone").val()&&jQuery("#country_selector").val()) {
            var phn = jQuery("#phone").val();
            var phoneNumber = '+' + $(".country_code option:selected").attr('phoneCode')+''+jQuery("#phone").val();
            database.collection("users").where("phoneNumber","==",phn).where("role","==",'vendor').where(
                "active","==",true).get().then(async function(snapshots) {
                    if(snapshots.docs.length) {
                        var userData=snapshots.docs[0].data();
                        firebase.auth().signInWithPhoneNumber(phoneNumber,window.recaptchaVerifier)
                            .then(function(confirmationResult) {
                                window.confirmationResult=confirmationResult;
                                if(confirmationResult.verificationId) {
                                    jQuery("#phone-box").hide();
                                    jQuery("#recaptcha-container").hide();
                                    jQuery("#otp-box").show();
                                    jQuery("#verify_btn").show();
                                }
                            })
                            .catch(function(error) {
                                jQuery("#password_required_new").html(window.authErrorText ? authErrorText(error) : (error && error.message) || 'Error');
                            });
                    } else {
                        jQuery("#password_required_new").html("User is inactive or not found.");
                    }
                });
        }
    }
    function applicationVerifier() {
        var code=$('#verificationcode').val().trim();
        if(code==="") {
            $('#password_required_new').html('Please Enter OTP');
            return;
        }
        var phone=$('#phone').val().trim();
        var countryCode=$(".country_code option:selected").attr('phoneCode');
        if(phone==="") {
            $('#password_required_new').html('Please Enter Phone Number');
            return;
        }
        var fullPhoneNumber='+'+countryCode+phone;
        database.collection("users").where('countryCode','==','+'+countryCode).where('phoneNumber','==',phone).get()
            .then(function(snapshots_login) {
                if(snapshots_login.empty) {
                    $('#password_required_new').html("No user found with this phone number.");
                    return;
                }
                var userData=snapshots_login.docs[0].data();
                if(userData.role==="vendor"&&userData.active===true) {
                    var uid=userData.id;
                    var firstName=userData.firstName;
                    var phoneNumber=userData.phoneNumber;
                    var lastName=userData.lastName;
                    var imageURL='';
                    var documentVerify=userData.hasOwnProperty('isDocumentVerify')? userData.isDocumentVerify:
                        false;
                    setCookie('documentVerify',documentVerify);
                    if(subscriptionModel||commisionModel) {
                        if(userData.hasOwnProperty('subscriptionPlanId')&&userData.subscriptionPlanId!='' &&userData.subscriptionPlanId!=null) {
                            var isSubscribed='true';
                        } else {
                            var isSubscribed='false';
                        }
                    } else {
                        var isSubscribed='';
                    }
                    $.ajax({
                        type: 'POST',
                        url: "{{ route('setToken') }}",
                        data: {
                            id: uid,
                            userId: uid,
                            email: phoneNumber,
                            password: '',
                            firstName: firstName,
                            lastName: lastName,
                            profilePicture: imageURL,
                            isSubscribed:isSubscribed
                        },
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(data) {
                            if(data.access) {
                                if(userData.hasOwnProperty('subscriptionPlanId')&&
                                    userData.subscriptionPlanId!='' &&userData.subscriptionPlanId!=null) {
                                    if(documentVerify===true||documentVerificationEnable===
                                        false) {
                                        window.location="{{ route('dashboard') }}";
                                    } else {
                                        window.location="{{ route('vendors.document') }}";
                                    }
                                } else {
                                    if(subscriptionModel||commisionModel) {
                                        window.location=
                                            "{{ route('subscription-plan.show') }}";
                                    } else {
                                        if(documentVerify==true||
                                            documentVerificationEnable==false) {
                                            window.location=
                                                "{{ route('dashboard') }}";
                                        } else {
                                            window.location=
                                                "{{ route('vendors.document') }}";
                                        }
                                    }
                                }
                            } else {
                                $('#password_required_new').html("Failed to set token.");
                            }
                        },
                        error: function() {
                            $('#password_required_new').html(
                                "An error occurred while setting the token.");
                        }
                    });
                } else {
                    $('#password_required_new').html("User is inactive or not found.");
                }
            })
            .catch(function(error) {
                console.error("Error fetching user data: ",error);
                $('#password_required_new').html("An error occurred while verifying the code.");
            });
    }
   
    jQuery(document).ready(function() {
        jQuery("#country_selector").select2({
            templateResult: formatState,
            templateSelection: formatState2,
            placeholder: "Select Country",
            allowClear: true
        });
        var loginForm=document.forms['login'];
        loginForm.addEventListener('submit',function(event) {
            event.preventDefault();
            loginClick();
        });
    });
    var ref=database.collection('settings').doc("globalSettings");
    $(document).ready(function() {
        ref.get().then(async function(snapshots) {
            var globalSettings=snapshots.data();
            store_panel_color=globalSettings.store_panel_color;
            setCookie('meta_title',globalSettings.meta_title,365);
            document.title=globalSettings.meta_title;
            setCookie('store_panel_color',store_panel_color,365);
            setCookie('favicon',globalSettings.favicon,365);
            if (store_panel_color && window.applyAdminTheme) { window.applyAdminTheme(store_panel_color); }
            if (globalSettings.applicationName) {
                setCookie('application_name', globalSettings.applicationName, 365);
                $('#auth-app-name, #ec-loader-text').text(globalSettings.applicationName);
            }
            if (globalSettings.appLogo) { $('.dark-logo').attr('src', globalSettings.appLogo); }
            if (globalSettings.favicon) { $('#favicon').attr('href', globalSettings.favicon); }
        })
    });
    function setCookie(cname,cvalue,exdays) {
        const d=new Date();
        d.setTime(d.getTime()+(exdays*24*60*60*1000));
        let expires="expires="+d.toUTCString();
        document.cookie=cname+"="+cvalue+";"+expires+";path=/";
    }            
    function saveUserData(user) {
        jQuery('#data-table_processing').show();
        database.collection("users").doc(user.uid).get().then(async function(snapshots_login) {
            var userData=snapshots_login.data();
            if(userData) {
                if(userData.role=="vendor"&&userData.active) {
                    var uid=userData.id;
                    var firstName=userData.firstName;
                    var phoneNumber=userData.phoneNumber;
                    var lastName=userData.lastName;
                    var imageURL='';
                    var documentVerify=userData.hasOwnProperty('isDocumentVerify')? userData
                        .isDocumentVerify:false;
                    setCookie('documentVerify',documentVerify);
                    if(subscriptionModel||commisionModel) {
                        if(userData.hasOwnProperty('subscriptionPlanId')&&userData.subscriptionPlanId!='' &&userData.subscriptionPlanId!=null) {
                            var isSubscribed='true';
                        } else {
                            var isSubscribed='false';
                        }
                    } else {
                        var isSubscribed='';
                    }
                    $.ajax({
                        type: 'POST',
                        url: "{{ route('setToken') }}",
                        data: {
                            id: uid,
                            userId: uid,
                            email: phoneNumber,
                            password: '',
                            firstName: firstName,
                            lastName: lastName,
                            profilePicture: imageURL,
                            provider: "google",
                            isSubscribed:isSubscribed
                        },
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(data) {
                            if(data.access) {
                                jQuery('#data-table_processing').hide();
                                if(userData.hasOwnProperty('subscriptionPlanId')&&
                                    userData.subscriptionPlanId!='' &&userData.subscriptionPlanId!=null) {
                                    if(documentVerify===true||
                                        documentVerificationEnable===
                                        false) {
                                        window.location="{{ route('dashboard') }}";
                                    } else {
                                        window.location="{{ route('vendors.document') }}";
                                    }
                                } else {
                                    if(subscriptionModel||commisionModel) {
                                        window.location=
                                            "{{ route('subscription-plan.show') }}";
                                    } else {
                                        if(documentVerify==true||
                                            documentVerificationEnable==false) {
                                            window.location=
                                                "{{ route('dashboard') }}";
                                        } else {
                                            window.location=
                                                "{{ route('vendors.document') }}";
                                        }
                                    }
                                }
                            } else {
                                jQuery('#data-table_processing').hide();
                                $(".email_error").hide();
                                $(".password_error").show();
                                $(".password_error").html("");
                                window.scrollTo(0,0);
                                $(".password_error").append(
                                    "<p>{{ trans('lang.set_token_error') }}</p>");
                            }
                        },
                        error: function() {
                            jQuery('#data-table_processing').hide();
                            $(".email_error").hide();
                            $(".password_error").show();
                            $(".password_error").html("");
                            window.scrollTo(0,0);
                            $(".password_error").append(
                                "<p>{{ trans('lang.set_token_error') }}</p>");
                        }
                    });
                } else {
                    jQuery('#data-table_processing').hide();
                    $(".email_error").hide();
                    $(".password_error").show();
                    $(".password_error").html("");
                    window.scrollTo(0,0);
                    $(".password_error").append("<p>{{ trans('lang.user_active_error') }}</p>");
                }
            } else {
                var loginType='google';
                var phoneNumber=user.phoneNumber||'';
                var firstName=user.displayName? user.displayName.split(' ')[0]:'';
                var lastName=user.displayName? user.displayName.split(' ')[1]:'';
                var uuid=user.uid;
                var email=user.email||'';
                var photoURL=user.photoURL||'';
                var createdAtman=firebase.firestore.Timestamp.fromDate(new Date());
                var redirectUrl=
                    `{{ url('register') }}?uuid=${encodeURIComponent(uuid)}&loginType=${encodeURIComponent(loginType)}&phoneNumber=${encodeURIComponent(phoneNumber)}&firstName=${encodeURIComponent(firstName)}&lastName=${encodeURIComponent(lastName)}&email=${encodeURIComponent(email)}&photoURL=${encodeURIComponent(photoURL)}&createdAt=${createdAtman.toDate()}`;
                jQuery('#data-table_processing').hide();
                window.location.href=redirectUrl;
            }
        }).catch(function(error) {
            console.log(error);
            jQuery('#data-table_processing').hide();
            $(".email_error").hide();
            $(".password_error").show();
            $(".password_error").html("");
            window.scrollTo(0,0);
            $(".password_error").append("<p>"+error.message+"</p>");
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
    window.onload = function () {
        google.accounts.id.initialize({
            client_id: "{{env('GOOGLE_CLIENT_ID')}}",
            callback: handleGoogleCredential
        });

        google.accounts.id.renderButton(
            document.getElementById("googleBtn"),
            {
                theme: "outline",
                size: "large",                      
                width: 400,
                text: "continue_with"
            }
        );
    };
    async function handleGoogleCredential(response) {
        try {
            const idToken = response.credential;
            const payload = JSON.parse(atob(idToken.split('.')[1]));
            const email = payload.email;

            const methods = await firebase.auth()
                .fetchSignInMethodsForEmail(email);

            if (methods.includes('password')) {
                $("#google_error").show()
                    .html("The account already exists for that email.")
                    .css("color","red");
                return;
            }

            const snapshot = await firebase.firestore()
                .collection('users')
                .where('email', '==', email)
                .limit(1)
                .get();

            if (!snapshot.empty) {
                const userData = snapshot.docs[0].data();

                if (
                    (userData.provider === 'google' || userData.provider === 'apple' || userData.provider === 'phone') &&
                    userData.role !== 'customer'
                ) {
                    $("#google_error").show()
                        .html("The account already exists for that email.")
                        .css("color","red");
                    return;
                }
            }

            const credential = firebase.auth.GoogleAuthProvider.credential(idToken);
            const userCredential = await firebase.auth()
                .signInWithCredential(credential);

            saveUserData(userCredential.user);

        } catch (e) {
            console.error("Google Sign-In Error:", e);
        }
    }

</script>
@include('auth.partials.tail')
</body>
</html>
