{{-- Shared tail for the guest pages. The country selector is the panel's PhonePicker
     (phone-picker.js + the binding in ec-form.js): flag + dial code pill joined to the number
     input, searchable flag/name/code list — the same control as foodie-admin's user form. The
     native <select class="country_code"> stays the source of truth for the page scripts, and
     ec-form.js makes their own select2() init a no-op on it. Requires jQuery (loaded by each page). --}}
<link rel="stylesheet" href="https://cdn.materialdesignicons.com/7.2.96/css/materialdesignicons.min.css">
<script src="{{ asset('js/phone-picker.js') }}?v={{ filemtime(public_path('js/phone-picker.js')) }}"></script>
<script>window.ecLang = window.ecLang || { error: @json(trans('lang.error')) }; window.ecStrings = window.ecStrings || {};</script>
<script src="{{ asset('js/ec-form.js') }}?v={{ filemtime(public_path('js/ec-form.js')) }}"></script>
{{-- toastr + the guest-page bridge: inline errors → toasts, busy overlay on login / OTP / sign-up --}}
<script src="{{ asset('js/toastr.min.js') . '?v=' . @filemtime(public_path('js/toastr.min.js')) }}"></script>
<script src="{{ asset('js/auth-toast.js') }}?v={{ filemtime(public_path('js/auth-toast.js')) }}"></script>
