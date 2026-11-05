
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