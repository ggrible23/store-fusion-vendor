{{-- Left branding panel of the guest split layout. $auth_tagline picks the copy per page.
     .auth-brand-logo / #auth-app-name are repainted from Firestore globalSettings
     (appLogo / applicationName) by the page script once it loads. --}}
@php $ec_brand_app = $_COOKIE['application_name'] ?? config('app.name'); @endphp
<div class="auth-brand">
    <div class="auth-brand-inner">
        <img src="{{ asset('images/logo_web.png') }}" class="auth-brand-logo dark-logo" alt="logo">
        <h1>{{ trans('lang.auth_welcome_to') }} <span id="auth-app-name">{{ $ec_brand_app }}</span> {{ trans('lang.auth_restaurant_panel') }}</h1>
        <p>{{ trans($auth_tagline ?? 'lang.auth_brand_tagline') }}</p>
    </div>
</div>
