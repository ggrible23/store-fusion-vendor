/* ============================================================================
   Guest pages (login / register / phone register / forgot password)
   ----------------------------------------------------------------------------
   1. Errors as toasts. The page scripts report failures by writing text into
      inline containers (.email_error, #password_required, .error_top, …). Instead
      of rewriting every call site, those containers are watched: whatever lands in
      them is raised as a toastr toast and the inline element is emptied. Success
      containers (.alert-success) become success toasts. Same treatment
      public/js/ec-form.js gives .error_top inside the panel.
   2. Busy state. Login / OTP / sign-up flows take a few seconds (Firebase Auth →
      Firestore → setToken → redirect) and used to give no feedback at all. The
      submit / action buttons now show the #data-table_processing overlay; it is
      hidden again on any toast, when the flow reveals its next step (OTP box),
      or after a safety timeout.
   ========================================================================== */
(function () {
    'use strict';
    if (typeof jQuery === 'undefined') return;
    var $ = jQuery;

    var ERROR_TARGETS = ['.email_error', '.password_error', '.role_error', '#password_required', '#password_required_new',
        '#google_error', '.error_top', '#email_address_error', '#authentication_error', '.otp_error', '#error2', '#form_error'];
    var SUCCESS_TARGETS = ['.alert-success', '.success_top'];
    var BUSY_TRIGGERS = 'form[name="login"], form[name="loginwithphon"], #login_btn, #sendotp_btn, #verify_btn, #send-code, .create_restaurant_btn';
    var SAFETY_MS = 25000;
    var busyTimer = null;

    function toastReady() { return typeof toastr !== 'undefined'; }
    if (toastReady()) {
        toastr.options = $.extend({}, toastr.options, {
            positionClass: 'toast-top-right', closeButton: true, progressBar: true,
            newestOnTop: true, preventDuplicates: true, timeOut: 5000
        });
    }

    function busy(on) {
        var $o = $('#data-table_processing');
        clearTimeout(busyTimer);
        if (on) { $o.stop(true, true).show(); busyTimer = setTimeout(function () { busy(false); }, SAFETY_MS); }
        else { $o.hide(); }
    }

    // buffer + dedupe: several call sites append 2–3 <p> in a row
    var buffer = [], flushTimer = null, lastKind = 'error';
    function flush() {
        var items = buffer.slice(); buffer = [];
        items.forEach(function (it) {
            if (!toastReady()) { window.alert(it.msg); return; }
            if (it.kind === 'success') toastr.success(it.msg); else toastr.error(it.msg);
        });
    }
    function drain(el, kind) {
        var $e = $(el);
        var text = $.trim($e.text());
        if (!text) return;
        var lines = $e.find('p').map(function () { return $.trim($(this).text()); }).get().filter(Boolean);
        if (!lines.length) lines = [text];
        lines.forEach(function (l) { if (!buffer.some(function (b) { return b.msg === l; })) buffer.push({ msg: l, kind: kind }); });
        $e.empty().hide();               // emptying re-fires the observer, which then sees no text
        busy(false);                     // any message means the flow ended
        clearTimeout(flushTimer); flushTimer = setTimeout(flush, 60);
    }
    function watch(sel, kind) {
        $(sel).each(function () {
            if (this.__authWatched) return;
            this.__authWatched = true;
            var el = this;
            new MutationObserver(function (muts) {
                // ec-form.js (loaded before this file) drains .error_top itself, so by the time this
                // observer runs the text may already be gone — a message was still written, so the flow
                // has ended: clear the busy overlay on any write, not only when we do the draining.
                if (muts.some(function (m) { return m.addedNodes.length || m.type === 'characterData'; })) busy(false);
                drain(el, kind);
            }).observe(el, { childList: true, subtree: true, characterData: true });
            drain(el, kind);             // anything already rendered server-side
        });
    }

    // Firebase error → plain words (code-based; falls back to the message without the "Firebase:" / "(auth/…)" noise)
    var FRIENDLY = {
        'auth/invalid-phone-number': 'Please enter a valid phone number.',
        'auth/missing-phone-number': 'Please enter a phone number.',
        'auth/invalid-verification-code': 'The OTP you entered is invalid.',
        'auth/missing-verification-code': 'Please enter the OTP.',
        'auth/code-expired': 'This OTP has expired. Please request a new one.',
        'auth/too-many-requests': 'Too many attempts. Please try again later.',
        'auth/network-request-failed': 'Please check your internet connection.',
        'auth/captcha-check-failed': 'Verification failed. Please try again.',
        'auth/quota-exceeded': 'SMS quota exceeded. Please try again later.',
        'auth/user-disabled': 'This account has been disabled.',
        'auth/invalid-email': 'Please enter a valid email address.',
        'auth/email-already-in-use': 'This email address is already registered.',
        'auth/weak-password': 'Password should be at least 6 characters.',
        'auth/wrong-password': 'The entered password is invalid. Please check and try again.',
        'auth/invalid-credential': 'Invalid email or password.',
        'auth/invalid-login-credentials': 'Invalid email or password.'
    };
    window.authErrorText = function (err) {
        if (!err) return 'Something went wrong. Please try again.';
        var code = err.code || '';
        if (FRIENDLY[code]) return FRIENDLY[code];
        var msg = String(err.message || err);
        return msg.replace(/^Firebase:\s*/, '').replace(/\s*\(auth\/[^)]+\)\.?$/, '').replace(/^[A-Z_]+\s*$/, 'Something went wrong. Please try again.') || 'Something went wrong. Please try again.';
    };

    // Safety net: any promise the page scripts leave un-caught (Firebase phone / OTP calls) must not
    // leave the loader up with the error only in the console — hide the loader and toast it.
    window.addEventListener('unhandledrejection', function (e) {
        busy(false);
        var text = window.authErrorText(e && e.reason);
        if (toastReady()) toastr.error(text); else nativeAlert(text);
        if (e && e.preventDefault) e.preventDefault();
    });

    // Native alert() → toast (no browser dialogs on the guest pages). Runs after ec-form.js, so this
    // wins over its Swal/native fallback; ends the busy state like any other message.
    var nativeAlert = window.alert;
    window.alert = function (msg) {
        busy(false);
        if (toastReady()) { toastr.error(String(msg)); } else { nativeAlert(msg); }
    };
    window.ecAlert = function (msg) { window.alert(msg); return Promise.resolve(); };

    $(function () {
        ERROR_TARGETS.forEach(function (s) { watch(s, 'error'); });
        SUCCESS_TARGETS.forEach(function (s) { watch(s, 'success'); });
        // Laravel validation errors rendered server-side
        $('.auth-alert').each(function () { var t = $.trim($(this).text()); if (t && toastReady()) { toastr.error(t); $(this).remove(); } });

        // Busy overlay: capture phase so it runs before the page's own handlers
        document.addEventListener('submit', function (e) {
            if (e.target && e.target.matches && e.target.matches('form[name="login"], form[name="loginwithphon"]')) busy(true);
        }, true);
        document.addEventListener('click', function (e) {
            var t = e.target && e.target.closest ? e.target.closest('#login_btn, #sendotp_btn, #verify_btn, #send-code, .create_restaurant_btn') : null;
            if (t) busy(true);
        }, true);
        // The OTP flow reveals its next step instead of navigating — that ends the busy state too
        var otp = document.getElementById('otp-box');
        if (otp) new MutationObserver(function () { if (otp.style.display !== 'none') busy(false); }).observe(otp, { attributes: true, attributeFilter: ['style'] });
        var verify = document.getElementById('verify_btn');
        if (verify) new MutationObserver(function () { if (verify.style.display !== 'none') busy(false); }).observe(verify, { attributes: true, attributeFilter: ['style'] });
        window.addEventListener('pageshow', function () { busy(false); });
    });
})();
