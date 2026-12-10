<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@include('auth.partials.head')
<body class="foodie-auth">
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
            <h2>{{ trans('lang.auth_forgot_title') }}</h2>
            <p class="auth-sub">{{ trans('lang.auth_forgot_sub') }}</p>

            {{-- Ids kept for the page script: #email_address, #email_address_error, #authentication_error, #login_btn. --}}
            <form class="form-material" name="login" id="login-box" action="#" onsubmit="return false;">
                <div class="auth-field">
                    <label for="email_address">{{ trans('lang.email_address') }}</label>
                    <input placeholder="{{ trans('lang.email_address') }}" id="email_address" type="email" name="email_address"
                           autocomplete="email" autofocus>
                    <div class="error" id="email_address_error"></div>
                </div>
                <div class="error" id="authentication_error"></div>

                <button type="button" onclick="callForgotPassword()" id="login_btn" class="auth-btn">{{ trans('lang.send_link') }}</button>
                <p class="auth-note mt-3"><a href="{{ route('login') }}" id="signup_btn" class="auth-link"><i class="mdi mdi-arrow-left"></i> {{ trans('lang.back_to_login') }}</a></p>
            </form>
        </div>
    </div>
</section>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
<script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.min.js') . '?v=' . @filemtime(public_path('assets/plugins/bootstrap/js/bootstrap.min.js')) }}"></script>
<script src="{{ asset('assets/plugins/select2/dist/js/select2.min.js') . '?v=' . @filemtime(public_path('assets/plugins/select2/dist/js/select2.min.js')) }}"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-firestore-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-storage-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-auth-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/9.23.0/firebase-database-compat.js"></script>
<script src="{{ asset('js/crypto-js.js') . '?v=' . @filemtime(public_path('js/crypto-js.js')) }}"></script>
<script src="{{ asset('js/jquery.cookie.js') . '?v=' . @filemtime(public_path('js/jquery.cookie.js')) }}"></script>
<script src="{{ asset('js/jquery.validate.js') . '?v=' . @filemtime(public_path('js/jquery.validate.js')) }}"></script>
<script type="text/javascript">
    var database = firebase.firestore();
    // Brand colour / logo / app name from Firestore (first paint used the store_panel_color cookie)
    database.collection('settings').doc('globalSettings').get().then(function (snap) {
        var g = snap.data() || {};
        if (g.store_panel_color && window.applyAdminTheme) { window.applyAdminTheme(g.store_panel_color); }
        if (g.applicationName) { $('#auth-app-name, #ec-loader-text').text(g.applicationName); }
        if (g.appLogo) { $('.dark-logo').attr('src', g.appLogo); }
    }).catch(function () {});
    function callForgotPassword() {
var email_address = $('#email_address').val();
$('.error').html("");
if (email_address == "") {
    $('#email_address_error').html("{{trans('lang.email_address_error')}}");
} else {
    database.collection("users").where("email", "==", email_address).where('role', '==', 'vendor').get().then(async function (snapshots) {
        if (snapshots.docs.length > 0) {
            const userDoc = snapshots.docs[0];
            const userData = userDoc.data();
            if (userData.provider === 'email') {
                firebase.auth().sendPasswordResetEmail(email_address).then((result) => {
                    $('#authentication_error').html("{{trans('lang.email_sent')}}");
                }).catch((error) => {
                    $('#authentication_error').html(error.message);
                });
            }else {
                $('#authentication_error').html(
                    "{{ trans('lang.email_not_registered_with_email_password') }}"
                );
            }
        } else {
            $('#authentication_error').html("{{trans('lang.email_user')}}");
        }
    });
}
    }
</script>
@include('auth.partials.tail')
</body>
</html>
