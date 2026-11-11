
// The Firebase web config reaches the browser as hex-encoded cookies set by
// AppServiceProvider from config/firebase.php (.env FIREBASE_*). When those
// values are empty the server deletes the cookies, $.decrypt() throws and
// firebase.initializeApp() never runs - which shows up as the cryptic
// "No Firebase App '[DEFAULT]' has been created (app-compat/no-app)".
// Fail fast with the real cause instead.
(function () {
    var required = ['XSRF-TOKEN-AK', 'XSRF-TOKEN-AD', 'XSRF-TOKEN-DU', 'XSRF-TOKEN-PI',
                    'XSRF-TOKEN-SB', 'XSRF-TOKEN-MS', 'XSRF-TOKEN-AI', 'XSRF-TOKEN-MI'];
    var missing = required.filter(function (name) { return !$.cookie(name); });

    if (missing.length) {
        var message = 'Store Fusion: Firebase config cookie(s) missing on this browser: '
            + missing.join(', ')
            + '. The server sent them empty - fill in the FIREBASE_* values in .env and run '
            + '"php artisan config:clear" (or "php artisan config:cache" again after editing .env).';
        console.error(message);
        throw new Error(message);
    }
})();

var firebaseConfig = {
    apiKey: $.decrypt($.cookie('XSRF-TOKEN-AK')),
    authDomain: $.decrypt($.cookie('XSRF-TOKEN-AD')),
    databaseURL: $.decrypt($.cookie('XSRF-TOKEN-DU')),
    projectId: $.decrypt($.cookie('XSRF-TOKEN-PI')),
    storageBucket: $.decrypt($.cookie('XSRF-TOKEN-SB')),
    messagingSenderId: $.decrypt($.cookie('XSRF-TOKEN-MS')),
    appId: $.decrypt($.cookie('XSRF-TOKEN-AI')),
    measurementId: $.decrypt($.cookie('XSRF-TOKEN-MI'))
}

const firebaseApp = firebase.initializeApp(firebaseConfig); 
const firebaseDb = firebase.firestore(firebaseApp);
// Which Firestore database to talk to, from FIREBASE_PROJECT_DB in .env.
// Unset or "(default)" means the live database.
var firebaseDbCookie = $.cookie('XSRF-TOKEN-DB');
var firebaseProjectDb = firebaseDbCookie ? $.decrypt(firebaseDbCookie) : '(default)';
if (firebaseProjectDb && firebaseProjectDb !== '(default)') {
    firebaseDb._delegate._databaseId.database = firebaseProjectDb;
}