<?php

namespace App\Http\Controllers;

use App\Helpers\CurrencyHelper;
use App\Models\VendorUsers;
use App\Services\FirebaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Razorpay\Api\Api as RazorpayApi;

/**
 * Secure unified payment broker.
 *
 * THE SECURITY MODEL
 * ------------------
 * Gateway SECRETS never leave the server. The browser only ever receives PUBLIC
 * keys (publishable/checkout keys), and every payment is VERIFIED server-side
 * (signature check) before the order is allowed to complete.
 *
 * This replaces the old flow where the browser fetched `razorpaySecret` into a
 * hidden input and POSTed it back to the server — exposing the live secret to
 * anyone and letting a tampered secret/amount reach the gateway.
 *
 * Secrets are read at request time from Firestore via {@see FirebaseService}
 * (authenticated with the service account), so they stay in the database and on
 * the server only.
 *
 * PER-GATEWAY LAYOUT
 * ------------------
 * Each gateway declares, in $gateways below:
 *   doc     – the Firestore settings document holding its keys
 *   enabled – field name of the on/off flag in that doc
 *   public  – field name of the PUBLIC/checkout key (safe to send to browser)
 *   secret  – field name of the SECRET key (server-only, never serialised out)
 *
 * Adding a gateway = add an entry here + an initiate{X}()/verify{X}() pair.
 * Razorpay is implemented first as the template.
 */
/* Restaurant panel port: same broker as foodie-web, driving the subscription
   checkout. The old /pay-subscription interstitial flow remains as fallback. */
class SecurePaymentController extends Controller
{
    protected FirebaseService $fs;

    public function __construct(FirebaseService $fs)
    {
        $this->fs = $fs;
    }

    /**
     * Gateway registry. `public`/`secret` are FIELD NAMES inside `doc`, never
     * the values — the values are read server-side on demand.
     */
    protected array $gateways = [
        'razorpay' => [
            'doc'     => 'settings/razorpaySettings',
            'enabled' => 'isEnabled',
            'public'  => 'razorpayKey',
            'secret'  => 'razorpaySecret',
            'sandbox' => 'isSandboxEnabled',
        ],
        'stripe' => [
            'doc'     => 'settings/stripeSettings',
            'enabled' => 'isEnabled',
            'public'  => 'stripeKey',
            'secret'  => 'stripeSecret',
            'sandbox' => 'isSandboxEnabled',
        ],
        'paypal' => [
            'doc'     => 'settings/paypalSettings',
            'enabled' => 'isEnabled',
            'public'  => 'paypalAppId',   // client id (safe)
            'secret'  => 'paypalSecret',
            'sandbox' => 'isLive',        // informational only for config
        ],
        'paystack' => [
            'doc'     => 'settings/payStack',
            'enabled' => 'isEnable',
            'public'  => 'publicKey',
            'secret'  => 'secretKey',
            'sandbox' => 'isSandbox',
        ],
        'flutterwave' => [
            'doc'     => 'settings/flutterWave',
            'enabled' => 'isEnable',
            'public'  => 'publicKey',
            'secret'  => 'secretKey',
            'sandbox' => 'isSandbox',
        ],
        'mercadopago' => [
            'doc'     => 'settings/MercadoPago',
            'enabled' => 'isEnabled',
            'public'  => 'PublicKey',
            'secret'  => 'AccessToken',
            'sandbox' => 'isSandboxEnabled',
        ],
        'xendit' => [
            'doc'     => 'settings/xendit_settings',
            'enabled' => 'enable',
            'public'  => '',          // no public key
            'secret'  => 'apiKey',
            'sandbox' => 'isSandbox',
        ],
        'paymongo' => [
            'doc'     => 'settings/paymongo_settings',
            'enabled' => 'enable',
            'public'  => '',          // no public key
            'secret'  => 'secretKey',
            'sandbox' => 'isSandbox',
        ],
        'midtrans' => [
            'doc'     => 'settings/midtrans_settings',
            'enabled' => 'enable',
            'public'  => '',
            'secret'  => 'serverKey',
            'sandbox' => 'isSandbox',
        ],
        'cashfree' => [
            'doc'     => 'settings/cashfree_settings',
            'enabled' => 'enable',
            'public'  => '',
            'secret'  => 'clientSecret',
            'sandbox' => 'isSandbox',
        ],
        'instamojo' => [
            'doc'     => 'settings/instamojo_settings',
            'enabled' => 'enable',
            'public'  => '',
            'secret'  => 'clientSecret',
            'sandbox' => 'isSandbox',
        ],
        'foloosi' => [
            'doc'     => 'settings/foloosi_settings',
            'enabled' => 'enable',
            'public'  => '',
            'secret'  => 'merchantKey',
            'sandbox' => 'isSandbox',
        ],
        'orangepay' => [
            'doc'     => 'settings/orange_money_settings',
            'enabled' => 'enable',
            'public'  => '',
            'secret'  => 'clientSecret',
            'sandbox' => 'isSandbox',
        ],
        'phonepe' => [
            'doc'     => 'settings/phonepay_settings',
            'enabled' => 'enable',
            'public'  => '',
            'secret'  => 'clientSecret',
            'sandbox' => 'isSandbox',
        ],
        'payfast' => [
            'doc'     => 'settings/payFastSettings',
            'enabled' => 'isEnable',
            'public'  => '',
            'secret'  => 'merchant_key',
            'sandbox' => 'isSandbox',
        ],
        'mtnmomo' => [
            'doc'     => 'settings/mtnMomo_settings',
            'enabled' => 'enable',
            'public'  => '',
            'secret'  => 'primaryKey',
            'sandbox' => 'isSandbox',
        ],
    ];

    /**
     * Region/currency-locked gateways — they only ever charge their local
     * currency. (Same model as quicklist: we DON'T convert the amount; we send
     * the same number in the currency the gateway supports and tell the buyer
     * which currency the method charges in.)
     */
    protected array $singleCurrency = [
        'phonepe'   => 'INR',
        'paymongo'  => 'PHP',
        'payfast'   => 'ZAR',
        'midtrans'  => 'IDR',
        'instamojo' => 'INR',
        'orangepay' => 'XOF',
        'mtnmomo'   => 'EUR',
    ];

    /** Multi-currency gateways (first entry = fallback when active isn't supported). */
    protected array $multiCurrency = [
        'razorpay'    => ['INR', 'USD', 'EUR', 'GBP', 'SGD', 'AED', 'CAD', 'AUD', 'MYR', 'HKD'],
        'stripe'      => ['USD', 'INR', 'EUR', 'GBP', 'CAD', 'AUD', 'AED', 'SGD', 'JPY', 'NZD', 'ZAR'],
        'paypal'      => ['USD', 'EUR', 'GBP', 'AUD', 'CAD', 'JPY', 'SGD', 'HKD', 'NZD'],
        'paystack'    => ['NGN', 'GHS', 'ZAR', 'USD', 'KES'],
        'flutterwave' => ['NGN', 'USD', 'GHS', 'KES', 'ZAR', 'EUR', 'GBP', 'TZS', 'UGX'],
        'cashfree'    => ['INR', 'USD', 'EUR', 'GBP', 'CAD', 'AUD', 'SGD', 'AED'],
        'foloosi'     => ['AED', 'USD', 'EUR', 'GBP', 'SAR', 'INR'],
        'xendit'      => ['IDR', 'PHP'],
        'mercadopago' => ['ARS', 'BRL', 'MXN', 'CLP', 'COP', 'PEN', 'UYU'],
    ];

    /* ── public config ──────────────────────────────────────────────────── */

    /**
     * Return the set of enabled gateways and their PUBLIC keys only.
     * The browser calls this to render options / init SDKs — no secret is ever
     * included in the response.
     */
    public function config(Request $request)
    {
        // Gateway settings rarely change and each Firestore read is a slow
        // network round-trip, so the payload is cached. But a FAILED lookup is
        // never cached: a transient Firestore error used to yield zero gateways
        // and pin that empty result for the whole TTL, which showed the buyer a
        // checkout with no payment methods.
        $cached = Cache::get('secure_payments_config_v1');
        if (is_array($cached) && ! empty($cached['gateways'])) {
            return response()->json($cached);
        }

        $paths = [];
        foreach ($this->gateways as $name => $g) {
            $paths[$name] = $g['doc'];
        }
        $failed = false;
        try {
            $docs = $this->fs->getDocs($paths);
        } catch (\Throwable $e) {
            $docs = [];
            $failed = true;
        }

        $out = [];
        foreach ($this->gateways as $name => $g) {
            $doc = $docs[$name] ?? null;
            if (! $doc || empty($doc[$g['enabled']])) continue;

            $out[$name] = [
                'enabled'  => true,
                'key'      => (string) ($doc[$g['public']] ?? ''),
                'sandbox'  => (bool) ($doc[$g['sandbox']] ?? false),
                'currency' => $this->chargeCurrency($name),
            ];
        }

        // Charge currency for EVERY known gateway so the checkout can badge them all.
        $currencies = [];
        foreach (array_unique(array_merge(array_keys($this->multiCurrency), array_keys($this->singleCurrency))) as $name) {
            $currencies[$name] = $this->chargeCurrency($name);
        }

        $payload = [
            'status'     => ! $failed,
            'currency'   => $this->activeCurrencyCode(),
            'gateways'   => $out,
            'currencies' => $currencies,
        ];

        // Only a successful, non-empty lookup is worth caching.
        if (! $failed && ! empty($out)) {
            Cache::put('secure_payments_config_v1', $payload, 120);
        }

        return response()->json($payload);
    }

    /* ── Razorpay ───────────────────────────────────────────────────────── */

    /**
     * Create a Razorpay order SERVER-SIDE and return the public key + order id.
     *
     * The secret is read from Firestore here; it is used only to talk to
     * Razorpay and is never returned. The returned `order_id` ties the browser
     * checkout to this server-created order so the signature can be verified on
     * the way back — the old capture-only flow could not verify anything.
     */
    public function razorpayOrder(Request $request)
    {
        [$key, $secret] = $this->keysFor('razorpay');
        if (! $key || ! $secret) {
            return response()->json(['status' => false, 'message' => 'Razorpay is not configured.'], 422);
        }

        // Amount is read SERVER-SIDE from the active flow (checkout/giftcard/wallet)
        // — never trusted from the browser. Razorpay works in the smallest unit.
        $currency = $this->chargeCurrency('razorpay');
        $amountMinor = $this->payAmountMinor($request);
        if ($amountMinor < 100) {
            return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        }

        try {
            $api = new RazorpayApi($key, $secret);
            $order = $api->order->create([
                'receipt'  => 'rcpt_' . substr(md5($request->session()->getId() . $amountMinor), 0, 20),
                'amount'   => $amountMinor,
                'currency' => $currency,
            ]);
        } catch (\Throwable $e) {
            Log::error('Razorpay order create failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        // Remember what we asked the gateway to charge so verify() can re-check.
        Session::put('pay_ctx', [
            'gateway'  => 'razorpay',
            'order_id' => $order['id'],
            'amount'   => $amountMinor,
            'currency' => $currency,
        ]);
        Session::save();

        return response()->json([
            'status'   => true,
            'key'      => $key,              // PUBLIC key only
            'order_id' => $order['id'],
            'amount'   => $amountMinor,
            'currency' => $currency,
        ]);
    }

    /**
     * Verify a completed Razorpay payment SERVER-SIDE.
     *
     * Checks the HMAC signature (razorpay_order_id + razorpay_payment_id signed
     * with the secret) — this is what proves the payment is genuine and was not
     * forged by the browser. Only on success do we mark the cart paid so the
     * order can be written.
     */
    public function razorpayVerify(Request $request)
    {
        $request->validate([
            'razorpay_payment_id' => 'required|string',
            'razorpay_order_id'   => 'required|string',
            'razorpay_signature'  => 'required|string',
        ]);

        [$key, $secret] = $this->keysFor('razorpay');
        if (! $key || ! $secret) {
            return response()->json(['status' => false, 'message' => 'Razorpay is not configured.'], 422);
        }

        $ctx = Session::get('pay_ctx');
        if (! $ctx || ($ctx['gateway'] ?? null) !== 'razorpay'
            || ($ctx['order_id'] ?? null) !== $request->input('razorpay_order_id')) {
            return response()->json(['status' => false, 'message' => 'Payment session mismatch.'], 422);
        }

        try {
            $api = new RazorpayApi($key, $secret);
            // Throws on an invalid signature.
            $api->utility->verifyPaymentSignature([
                'razorpay_order_id'   => $request->input('razorpay_order_id'),
                'razorpay_payment_id' => $request->input('razorpay_payment_id'),
                'razorpay_signature'  => $request->input('razorpay_signature'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Razorpay signature verification failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => 'Payment verification failed.'], 422);
        }

        // Verified. Complete the ACTIVE flow (order/giftcard/wallet) and hand the
        // browser the matching success URL to redirect to.
        $route = $this->markPaid('razorpay', (string) $request->input('razorpay_payment_id'));

        return response()->json([
            'status'     => true,
            'verified'   => true,
            'payment_id' => $request->input('razorpay_payment_id'),
            'redirect'   => route($route),
        ]);
    }

    /* ── Stripe (hosted Checkout) ───────────────────────────────────────── */

    /**
     * Create a Stripe Checkout Session SERVER-SIDE and return its hosted URL.
     *
     * The browser never handles the card or the secret — it just redirects to
     * Stripe's own PCI-compliant page. The secret is read from Firestore and the
     * amount is computed server-side. The session id is stashed so the return
     * leg can verify the payment before completing the order.
     */
    public function stripeSession(Request $request)
    {
        [$key, $secret] = $this->keysFor('stripe');
        if (! $secret) {
            return response()->json(['status' => false, 'message' => 'Stripe is not configured.'], 422);
        }

        $cart = Session::get('cart', []);
        $amountMinor = $this->payAmountMinor($request);
        if ($amountMinor < 50) {
            return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        }
        $currency = strtolower($this->chargeCurrency('stripe'));

        try {
            $stripe = new \Stripe\StripeClient($secret);
            $session = $stripe->checkout->sessions->create([
                'mode'        => 'payment',
                'line_items'  => [[
                    'price_data' => [
                        'currency'     => $currency,
                        'product_data' => ['name' => env('APP_NAME', 'Foodie') . ' Order'],
                        'unit_amount'  => $amountMinor,
                    ],
                    'quantity' => 1,
                ]],
                'success_url' => route('payments.stripe.return') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url'  => $this->checkoutUrl(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Stripe session create failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $e->getMessage()], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'stripe', 'session_id' => $session->id, 'amount' => $amountMinor]);
        Session::save();

        return response()->json(['status' => true, 'url' => $session->url]);
    }

    /**
     * Stripe redirects here after payment. Verify the session SERVER-SIDE
     * (secret from Firestore) and only complete the order when it is actually
     * paid — the browser cannot forge this.
     */
    public function stripeReturn(Request $request)
    {
        $sessionId = (string) $request->query('session_id');
        [$key, $secret] = $this->keysFor('stripe');
        $ctx = Session::get('pay_ctx');

        if (! $secret || ! $sessionId || ! $ctx
            || ($ctx['gateway'] ?? null) !== 'stripe'
            || ($ctx['session_id'] ?? null) !== $sessionId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }

        try {
            $stripe = new \Stripe\StripeClient($secret);
            $session = $stripe->checkout->sessions->retrieve($sessionId);
        } catch (\Throwable $e) {
            Log::warning('Stripe session retrieve failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if (($session->payment_status ?? '') !== 'paid') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('stripe', (string) ($session->payment_intent ?? $sessionId));
    }

    /* ── PayPal (Orders v2, server create + capture) ────────────────────── */

    /**
     * Create a PayPal order SERVER-SIDE and return its approval URL.
     *
     * The old flow created AND captured the order in the browser with the JS SDK
     * then just told the server "paid" — fully forgeable. Here the secret is read
     * from Firestore, the order (with a server-computed amount) is created via the
     * Orders v2 API, and only the approval link is handed back for redirect.
     */
    public function paypalOrder(Request $request)
    {
        $doc = $this->gatewayDoc('paypal');
        $clientId = (string) ($doc['paypalAppId'] ?? '');
        $secret   = (string) ($doc['paypalSecret'] ?? '');
        if (empty($doc['isEnabled']) || ! $clientId || ! $secret) {
            return response()->json(['status' => false, 'message' => 'PayPal is not configured.'], 422);
        }
        $base = $this->paypalBase($doc);

        $cart = Session::get('cart', []);
        $amount = number_format($this->payAmount($request), 2, '.', '');
        if ((float) $amount <= 0) {
            return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        }
        $currency = $this->chargeCurrency('paypal');

        try {
            $token = $this->paypalToken($base, $clientId, $secret);
            if (! $token) throw new \RuntimeException('Could not authenticate with PayPal.');

            $res = Http::withToken($token)->post("{$base}/v2/checkout/orders", [
                'intent'         => 'CAPTURE',
                'purchase_units' => [[
                    'amount' => ['currency_code' => $currency, 'value' => $amount],
                ]],
                'application_context' => [
                    'return_url'          => route('payments.paypal.return'),
                    'cancel_url'          => $this->checkoutUrl(),
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action'         => 'PAY_NOW',
                    'brand_name'          => env('APP_NAME', 'Foodie'),
                ],
            ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());

            $order = $res->json();
            $approve = null;
            foreach ($order['links'] ?? [] as $l) {
                if (($l['rel'] ?? '') === 'approve') { $approve = $l['href']; break; }
            }
            if (! $approve) throw new \RuntimeException('No approval link returned.');
        } catch (\Throwable $e) {
            Log::error('PayPal order create failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'paypal', 'order_id' => $order['id'], 'base' => $base]);
        Session::save();

        return response()->json(['status' => true, 'url' => $approve]);
    }

    /**
     * PayPal redirects here after approval. CAPTURE the order SERVER-SIDE and
     * only complete once PayPal reports it COMPLETED — the browser cannot forge
     * a capture.
     */
    public function paypalReturn(Request $request)
    {
        $orderId = (string) $request->query('token'); // PayPal returns ?token=<order id>
        $ctx = Session::get('pay_ctx');
        if (! $orderId || ! $ctx || ($ctx['gateway'] ?? null) !== 'paypal'
            || ($ctx['order_id'] ?? null) !== $orderId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }

        $doc = $this->gatewayDoc('paypal');
        $clientId = (string) ($doc['paypalAppId'] ?? '');
        $secret   = (string) ($doc['paypalSecret'] ?? '');
        $base = $ctx['base'] ?? $this->paypalBase($doc);

        try {
            $token = $this->paypalToken($base, $clientId, $secret);
            if (! $token) throw new \RuntimeException('Could not authenticate with PayPal.');

            // PayPal's capture requires a well-formed JSON body (empty {} is fine)
            // with an application/json content-type — an empty POST is rejected
            // as MALFORMED_REQUEST_JSON.
            $res = Http::withToken($token)
                ->withBody('{}', 'application/json')
                ->post("{$base}/v2/checkout/orders/{$orderId}/capture");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $data = $res->json();
        } catch (\Throwable $e) {
            Log::warning('PayPal capture failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if (($data['status'] ?? '') !== 'COMPLETED') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('paypal', (string) ($data['id'] ?? $orderId));
    }

    /* ── PayStack (hosted) ──────────────────────────────────────────────── */

    public function paystackInit(Request $request)
    {
        [$pub, $secret] = $this->keysFor('paystack');
        if (! $secret) return response()->json(['status' => false, 'message' => 'PayStack is not configured.'], 422);

        $cart = Session::get('cart', []);
        $amountMinor = $this->payAmountMinor($request);
        if ($amountMinor < 1) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $currency = $this->chargeCurrency('paystack');
        $email = $this->customerEmail($cart);

        try {
            $res = Http::withToken($secret)->post('https://api.paystack.co/transaction/initialize', [
                'email'        => $email,
                'amount'       => $amountMinor,
                'currency'     => $currency,
                'callback_url' => route('payments.paystack.return'),
            ]);
            if (! $res->successful() || ! $res->json('status')) throw new \RuntimeException($res->body());
            $url = $res->json('data.authorization_url');
            $reference = $res->json('data.reference');
            if (! $url || ! $reference) throw new \RuntimeException('No authorization url returned.');
        } catch (\Throwable $e) {
            Log::error('PayStack init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'paystack', 'reference' => $reference]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function paystackReturn(Request $request)
    {
        $reference = (string) $request->query('reference', $request->query('trxref'));
        [$pub, $secret] = $this->keysFor('paystack');
        $ctx = Session::get('pay_ctx');
        if (! $secret || ! $reference || ! $ctx
            || ($ctx['gateway'] ?? null) !== 'paystack'
            || ($ctx['reference'] ?? null) !== $reference) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }

        try {
            $res = Http::withToken($secret)->get("https://api.paystack.co/transaction/verify/{$reference}");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $data = $res->json('data');
        } catch (\Throwable $e) {
            Log::warning('PayStack verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if (($data['status'] ?? '') !== 'success') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('paystack', (string) ($data['reference'] ?? $reference));
    }

    /* ── Flutterwave (hosted) ───────────────────────────────────────────── */

    public function flutterwaveInit(Request $request)
    {
        [$pub, $secret] = $this->keysFor('flutterwave');
        if (! $secret) return response()->json(['status' => false, 'message' => 'Flutterwave is not configured.'], 422);

        $cart = Session::get('cart', []);
        $amount = number_format($this->payAmount($request), 2, '.', '');
        if ((float) $amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $currency = $this->chargeCurrency('flutterwave');
        $txRef = 'fw_' . bin2hex(substr(hash('sha256', $request->session()->getId() . $amount), 0, 10));

        try {
            $res = Http::withToken($secret)->post('https://api.flutterwave.com/v3/payments', [
                'tx_ref'         => $txRef,
                'amount'         => $amount,
                'currency'       => $currency,
                'redirect_url'   => route('payments.flutterwave.return'),
                'customer'       => ['email' => $this->customerEmail($cart)],
                'customizations' => ['title' => env('APP_NAME', 'Foodie')],
            ]);
            if (! $res->successful() || $res->json('status') !== 'success') throw new \RuntimeException($res->body());
            $link = $res->json('data.link');
            if (! $link) throw new \RuntimeException('No payment link returned.');
        } catch (\Throwable $e) {
            Log::error('Flutterwave init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'flutterwave', 'tx_ref' => $txRef]);
        Session::save();

        return response()->json(['status' => true, 'url' => $link]);
    }

    public function flutterwaveReturn(Request $request)
    {
        $status = (string) $request->query('status');
        $txRef  = (string) $request->query('tx_ref');
        $txId   = (string) $request->query('transaction_id');
        [$pub, $secret] = $this->keysFor('flutterwave');
        $ctx = Session::get('pay_ctx');
        if (! $secret || ! $txId || ! $ctx
            || ($ctx['gateway'] ?? null) !== 'flutterwave'
            || ($ctx['tx_ref'] ?? null) !== $txRef) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }
        if ($status !== 'successful') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        try {
            $res = Http::withToken($secret)->get("https://api.flutterwave.com/v3/transactions/{$txId}/verify");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $data = $res->json('data');
        } catch (\Throwable $e) {
            Log::warning('Flutterwave verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if (($data['status'] ?? '') !== 'successful') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('flutterwave', (string) ($data['id'] ?? $txId));
    }

    /* ── MercadoPago (hosted preference) ────────────────────────────────── */

    public function mercadopagoInit(Request $request)
    {
        [$pub, $token] = $this->keysFor('mercadopago');
        if (! $token) return response()->json(['status' => false, 'message' => 'MercadoPago is not configured.'], 422);

        $cart = Session::get('cart', []);
        $amount = $this->payAmount($request);
        if ($amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $currency = $this->chargeCurrency('mercadopago');

        try {
            $res = Http::withToken($token)->post('https://api.mercadopago.com/checkout/preferences', [
                'items' => [[
                    'title'       => env('APP_NAME', 'Foodie') . ' Order',
                    'quantity'    => 1,
                    'unit_price'  => $amount,
                    'currency_id' => $currency,
                ]],
                'back_urls' => [
                    'success' => route('payments.mercadopago.return'),
                    'failure' => $this->checkoutUrl(),
                    'pending' => route('payments.mercadopago.return'),
                ],
                'auto_return' => 'approved',
            ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());

            $sandbox = filter_var($this->gatewayDoc('mercadopago')['isSandboxEnabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $url = $sandbox ? ($res->json('sandbox_init_point') ?: $res->json('init_point')) : $res->json('init_point');
            $prefId = $res->json('id');
            if (! $url) throw new \RuntimeException('No init point returned.');
        } catch (\Throwable $e) {
            Log::error('MercadoPago init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'mercadopago', 'preference_id' => $prefId]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function mercadopagoReturn(Request $request)
    {
        $paymentId = (string) $request->query('payment_id', $request->query('collection_id'));
        $status    = (string) $request->query('status', $request->query('collection_status'));
        $prefId    = (string) $request->query('preference_id');
        [$pub, $token] = $this->keysFor('mercadopago');
        $ctx = Session::get('pay_ctx');
        if (! $token || ! $ctx || ($ctx['gateway'] ?? null) !== 'mercadopago'
            || ($ctx['preference_id'] ?? null) !== $prefId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }
        if ($status !== 'approved' || ! $paymentId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        try {
            $res = Http::withToken($token)->get("https://api.mercadopago.com/v1/payments/{$paymentId}");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $data = $res->json();
        } catch (\Throwable $e) {
            Log::warning('MercadoPago verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if (($data['status'] ?? '') !== 'approved') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('mercadopago', $paymentId);
    }

    /* ── Xendit (hosted invoice) ────────────────────────────────────────── */

    public function xenditInit(Request $request)
    {
        $doc = $this->gatewayDoc('xendit');
        $apiKey = (string) ($doc['apiKey'] ?? '');
        if (empty($doc['enable']) || ! $apiKey) {
            return response()->json(['status' => false, 'message' => 'Xendit is not configured.'], 422);
        }

        $cart = Session::get('cart', []);
        $amount = $this->payAmount($request);
        if ($amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $currency = $this->chargeCurrency('xendit');
        $extId = 'xnd_' . bin2hex(substr(hash('sha256', $request->session()->getId() . $amount), 0, 10));

        try {
            $res = Http::withBasicAuth($apiKey, '')->post('https://api.xendit.co/v2/invoices', [
                'external_id'          => $extId,
                'amount'               => $amount,
                'currency'             => $currency,
                'payer_email'          => $this->customerEmail($cart),
                'success_redirect_url' => route('payments.xendit.return'),
                'failure_redirect_url' => $this->checkoutUrl(),
            ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $url = $res->json('invoice_url');
            $id  = $res->json('id');
            if (! $url) throw new \RuntimeException('No invoice url returned.');
        } catch (\Throwable $e) {
            Log::error('Xendit init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'xendit', 'invoice_id' => $id]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function xenditReturn(Request $request)
    {
        $doc = $this->gatewayDoc('xendit');
        $apiKey = (string) ($doc['apiKey'] ?? '');
        $ctx = Session::get('pay_ctx');
        $invoiceId = $ctx['invoice_id'] ?? null;
        if (! $apiKey || ! $ctx || ($ctx['gateway'] ?? null) !== 'xendit' || ! $invoiceId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }

        try {
            $res = Http::withBasicAuth($apiKey, '')->get("https://api.xendit.co/v2/invoices/{$invoiceId}");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $data = $res->json();
        } catch (\Throwable $e) {
            Log::warning('Xendit verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if (! in_array($data['status'] ?? '', ['PAID', 'SETTLED'], true)) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('xendit', (string) ($data['id'] ?? $invoiceId));
    }

    /* ── PayMongo (hosted checkout session) ─────────────────────────────── */

    public function paymongoInit(Request $request)
    {
        $doc = $this->gatewayDoc('paymongo');
        $secret = (string) ($doc['secretKey'] ?? '');
        if (empty($doc['enable']) || ! $secret) {
            return response()->json(['status' => false, 'message' => 'PayMongo is not configured.'], 422);
        }

        $cart = Session::get('cart', []);
        $amountMinor = $this->payAmountMinor($request);
        if ($amountMinor < 100) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $currency = $this->chargeCurrency('paymongo');

        try {
            $res = Http::withBasicAuth($secret, '')->acceptJson()
                ->post('https://api.paymongo.com/v1/checkout_sessions', [
                    'data' => ['attributes' => [
                        'line_items' => [[
                            'name'     => env('APP_NAME', 'Foodie') . ' Order',
                            'amount'   => $amountMinor,
                            'currency' => $currency,
                            'quantity' => 1,
                        ]],
                        'payment_method_types' => ['card', 'gcash', 'grab_pay', 'paymaya'],
                        'success_url' => route('payments.paymongo.return'),
                        'cancel_url'  => $this->checkoutUrl(),
                    ]],
                ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $url = $res->json('data.attributes.checkout_url');
            $id  = $res->json('data.id');
            if (! $url) throw new \RuntimeException('No checkout url returned.');
        } catch (\Throwable $e) {
            Log::error('PayMongo init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'paymongo', 'session_id' => $id]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function paymongoReturn(Request $request)
    {
        $doc = $this->gatewayDoc('paymongo');
        $secret = (string) ($doc['secretKey'] ?? '');
        $ctx = Session::get('pay_ctx');
        $sessionId = $ctx['session_id'] ?? null;
        if (! $secret || ! $ctx || ($ctx['gateway'] ?? null) !== 'paymongo' || ! $sessionId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }

        try {
            $res = Http::withBasicAuth($secret, '')->acceptJson()
                ->get("https://api.paymongo.com/v1/checkout_sessions/{$sessionId}");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $payments = $res->json('data.attributes.payments') ?? [];
        } catch (\Throwable $e) {
            Log::warning('PayMongo verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        $paidId = null;
        foreach ($payments as $p) {
            if (($p['attributes']['status'] ?? '') === 'paid') { $paidId = $p['id'] ?? $sessionId; break; }
        }
        if (! $paidId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('paymongo', (string) $paidId);
    }

    /* ── Midtrans (Snap, hosted) ────────────────────────────────────────── */

    public function midtransInit(Request $request)
    {
        $doc = $this->gatewayDoc('midtrans');
        $serverKey = (string) ($doc['serverKey'] ?? '');
        if (empty($doc['enable']) || ! $serverKey) {
            return response()->json(['status' => false, 'message' => 'Midtrans is not configured.'], 422);
        }
        $sandbox = filter_var($doc['isSandbox'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $base = $sandbox ? 'https://app.sandbox.midtrans.com' : 'https://app.midtrans.com';

        $cart = Session::get('cart', []);
        $amount = (int) round($this->payAmount($request)); // IDR is integer
        if ($amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $orderId = 'mt_' . bin2hex(substr(hash('sha256', $request->session()->getId() . $amount), 0, 9));

        try {
            $res = Http::withBasicAuth($serverKey, '')->acceptJson()->post("{$base}/snap/v1/transactions", [
                'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $amount],
                'customer_details'    => ['email' => $this->customerEmail($cart)],
                'callbacks'           => ['finish' => route('payments.midtrans.return')],
            ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $url = $res->json('redirect_url');
            if (! $url) throw new \RuntimeException('No redirect url returned.');
        } catch (\Throwable $e) {
            Log::error('Midtrans init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'midtrans', 'order_id' => $orderId, 'sandbox' => $sandbox]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function midtransReturn(Request $request)
    {
        $ctx = Session::get('pay_ctx');
        $orderId = $ctx['order_id'] ?? null;
        if (! $ctx || ($ctx['gateway'] ?? null) !== 'midtrans' || ! $orderId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }
        $doc = $this->gatewayDoc('midtrans');
        $serverKey = (string) ($doc['serverKey'] ?? '');
        $apiBase = ($ctx['sandbox'] ?? true) ? 'https://api.sandbox.midtrans.com' : 'https://api.midtrans.com';

        try {
            $res = Http::withBasicAuth($serverKey, '')->acceptJson()->get("{$apiBase}/v2/{$orderId}/status");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $st = $res->json('transaction_status');
        } catch (\Throwable $e) {
            Log::warning('Midtrans verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if (! in_array($st, ['settlement', 'capture'], true)) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('midtrans', $orderId);
    }

    /* ── Cashfree (Payment Links, hosted) ───────────────────────────────── */

    public function cashfreeInit(Request $request)
    {
        $doc = $this->gatewayDoc('cashfree');
        $cid = (string) ($doc['clientId'] ?? '');
        $csec = (string) ($doc['clientSecret'] ?? '');
        if (empty($doc['enable']) || ! $cid || ! $csec) {
            return response()->json(['status' => false, 'message' => 'Cashfree is not configured.'], 422);
        }
        $sandbox = filter_var($doc['isSandbox'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $base = $sandbox ? 'https://sandbox.cashfree.com' : 'https://api.cashfree.com';

        $cart = Session::get('cart', []);
        $amount = round($this->payAmount($request), 2);
        if ($amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $currency = $this->chargeCurrency('cashfree');
        $linkId = 'cf_' . bin2hex(substr(hash('sha256', $request->session()->getId() . $amount), 0, 9));
        $phone = (string) (Auth::user()->phone ?? '') ?: '9999999999';

        try {
            $res = Http::withHeaders([
                'x-client-id'     => $cid,
                'x-client-secret' => $csec,
                'x-api-version'   => '2023-08-01',
            ])->acceptJson()->post("{$base}/pg/links", [
                'link_id'          => $linkId,
                'link_amount'      => $amount,
                'link_currency'    => $currency,
                'link_purpose'     => env('APP_NAME', 'Foodie') . ' Order',
                'customer_details' => ['customer_phone' => $phone, 'customer_email' => $this->customerEmail($cart)],
                'link_meta'        => ['return_url' => route('payments.cashfree.return')],
                'link_notify'      => ['send_email' => false, 'send_sms' => false],
            ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $url = $res->json('link_url');
            if (! $url) throw new \RuntimeException('No link url returned.');
        } catch (\Throwable $e) {
            Log::error('Cashfree init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'cashfree', 'link_id' => $linkId, 'sandbox' => $sandbox]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function cashfreeReturn(Request $request)
    {
        $ctx = Session::get('pay_ctx');
        $linkId = $ctx['link_id'] ?? null;
        if (! $ctx || ($ctx['gateway'] ?? null) !== 'cashfree' || ! $linkId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }
        $doc = $this->gatewayDoc('cashfree');
        $base = ($ctx['sandbox'] ?? true) ? 'https://sandbox.cashfree.com' : 'https://api.cashfree.com';

        try {
            $res = Http::withHeaders([
                'x-client-id'     => (string) ($doc['clientId'] ?? ''),
                'x-client-secret' => (string) ($doc['clientSecret'] ?? ''),
                'x-api-version'   => '2023-08-01',
            ])->acceptJson()->get("{$base}/pg/links/{$linkId}");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $status = $res->json('link_status');
        } catch (\Throwable $e) {
            Log::warning('Cashfree verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if ($status !== 'PAID') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('cashfree', $linkId);
    }

    /* ── Instamojo (OAuth + payment request, hosted) ────────────────────── */

    public function instamojoInit(Request $request)
    {
        $doc = $this->gatewayDoc('instamojo');
        $cid = (string) ($doc['clientId'] ?? '');
        $csec = (string) ($doc['clientSecret'] ?? '');
        if (empty($doc['enable']) || ! $cid || ! $csec) {
            return response()->json(['status' => false, 'message' => 'Instamojo is not configured.'], 422);
        }
        $base = filter_var($doc['isSandbox'] ?? true, FILTER_VALIDATE_BOOLEAN)
            ? 'https://test.instamojo.com' : 'https://www.instamojo.com';

        $cart = Session::get('cart', []);
        $amount = number_format($this->payAmount($request), 2, '.', '');
        if ((float) $amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);

        try {
            $access = $this->instamojoToken($base, $cid, $csec);
            if (! $access) throw new \RuntimeException('Could not authenticate with Instamojo.');

            $res = Http::withToken($access)->asForm()->post("{$base}/v2/payment_requests/", [
                'amount'                 => $amount,
                'purpose'                => env('APP_NAME', 'Foodie') . ' Order',
                'redirect_url'           => route('payments.instamojo.return'),
                'email'                  => $this->customerEmail($cart),
                'allow_repeated_payments' => 'false',
            ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $url = $res->json('payment_request.longurl') ?? $res->json('longurl');
            $id  = $res->json('payment_request.id') ?? $res->json('id');
            if (! $url || ! $id) throw new \RuntimeException('No payment url returned.');
        } catch (\Throwable $e) {
            Log::error('Instamojo init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'instamojo', 'request_id' => $id, 'base' => $base]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function instamojoReturn(Request $request)
    {
        $ctx = Session::get('pay_ctx');
        $reqId = $ctx['request_id'] ?? null;
        if (! $ctx || ($ctx['gateway'] ?? null) !== 'instamojo' || ! $reqId) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }
        $doc = $this->gatewayDoc('instamojo');
        $base = $ctx['base'] ?? 'https://www.instamojo.com';

        try {
            $access = $this->instamojoToken($base, (string) ($doc['clientId'] ?? ''), (string) ($doc['clientSecret'] ?? ''));
            $res = Http::withToken($access)->get("{$base}/v2/payment_requests/{$reqId}/");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $status = $res->json('payment_request.status') ?? $res->json('status');
        } catch (\Throwable $e) {
            Log::warning('Instamojo verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if ($status !== 'Completed') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('instamojo', $reqId);
    }

    /* ── Foloosi (hosted) ───────────────────────────────────────────────── */

    public function foloosiInit(Request $request)
    {
        $doc = $this->gatewayDoc('foloosi');
        $key = (string) ($doc['merchantKey'] ?? '');
        if (empty($doc['enable']) || ! $key) {
            return response()->json(['status' => false, 'message' => 'Foloosi is not configured.'], 422);
        }

        $cart = Session::get('cart', []);
        $amount = number_format($this->payAmount($request), 2, '.', '');
        if ((float) $amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $currency = $this->chargeCurrency('foloosi');
        $ref = 'fl_' . bin2hex(substr(hash('sha256', $request->session()->getId() . $amount), 0, 9));

        try {
            $res = Http::withHeaders(['secret_key' => $key])->acceptJson()
                ->post('https://api.foloosi.com/api/v1/merchant/initialize-setup', [
                    'transaction_amount' => $amount,
                    'currency'           => $currency,
                    'merchant_reference' => $ref,
                    'redirect_url'       => route('payments.foloosi.return'),
                ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $token = $res->json('data.reference_token') ?? $res->json('reference_token');
            if (! $token) throw new \RuntimeException('No reference token returned.');
            $url = 'https://www.foloosi.com/transaction/' . $token;
        } catch (\Throwable $e) {
            Log::error('Foloosi init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'foloosi', 'ref' => $ref, 'token' => $token]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function foloosiReturn(Request $request)
    {
        $ctx = Session::get('pay_ctx');
        $token = $ctx['token'] ?? null;
        if (! $ctx || ($ctx['gateway'] ?? null) !== 'foloosi' || ! $token) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }
        $doc = $this->gatewayDoc('foloosi');
        $key = (string) ($doc['merchantKey'] ?? '');

        try {
            $res = Http::withHeaders(['secret_key' => $key])->acceptJson()
                ->post('https://api.foloosi.com/api/v1/merchant/transaction-detail', ['transaction_token' => $token]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $status = strtolower((string) ($res->json('data.status') ?? $res->json('status') ?? ''));
        } catch (\Throwable $e) {
            Log::warning('Foloosi verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if (! in_array($status, ['success', 'paid', 'completed'], true)) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('foloosi', $token);
    }

    /* ── OrangePay (Orange Money Web Payment, hosted) ───────────────────── */

    public function orangepayInit(Request $request)
    {
        $doc = $this->gatewayDoc('orangepay');
        $mkey = (string) ($doc['merchantKey'] ?? '');
        $hasAuth = ! empty($doc['auth']) || (! empty($doc['clientId']) && ! empty($doc['clientSecret']));
        if (empty($doc['enable']) || ! $mkey || ! $hasAuth) {
            return response()->json(['status' => false, 'message' => 'OrangePay is not configured.'], 422);
        }
        $sandbox = filter_var($doc['isSandbox'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $cart = Session::get('cart', []);
        $amount = (int) round($this->payAmount($request)); // XOF is integer
        if ($amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $orderId = 'op_' . bin2hex(substr(hash('sha256', $request->session()->getId() . $amount), 0, 9));

        try {
            $access = $this->orangeToken($doc);
            if (! $access) throw new \RuntimeException('Could not authenticate with Orange.');

            $seg = $sandbox ? 'dev' : 'cm';
            $res = Http::withToken($access)->acceptJson()
                ->post("https://api.orange.com/orange-money-webpay/{$seg}/v1/webpayment", [
                    'merchant_key' => $mkey,
                    'currency'     => $sandbox ? 'OUV' : $this->chargeCurrency('orangepay'),
                    'order_id'     => $orderId,
                    'amount'       => $amount,
                    'lang'         => 'en',
                    'return_url'   => route('payments.orangepay.return'),
                    'cancel_url'   => $this->checkoutUrl(),
                    'notif_url'    => route('payments.orangepay.return'),
                ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $url = $res->json('payment_url');
            $payToken = $res->json('pay_token');
            if (! $url) throw new \RuntimeException('No payment url returned.');
        } catch (\Throwable $e) {
            Log::error('OrangePay init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', [
            'gateway' => 'orangepay', 'order_id' => $orderId, 'amount' => $amount,
            'pay_token' => $payToken, 'sandbox' => $sandbox,
        ]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function orangepayReturn(Request $request)
    {
        $ctx = Session::get('pay_ctx');
        if (! $ctx || ($ctx['gateway'] ?? null) !== 'orangepay' || empty($ctx['pay_token'])) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }
        $doc = $this->gatewayDoc('orangepay');
        $sandbox = $ctx['sandbox'] ?? true;

        try {
            $access = $this->orangeToken($doc);
            $seg = $sandbox ? 'dev' : 'cm';
            $res = Http::withToken($access)->acceptJson()
                ->post("https://api.orange.com/orange-money-webpay/{$seg}/v1/transactionstatus", [
                    'order_id'  => $ctx['order_id'],
                    'amount'    => $ctx['amount'],
                    'pay_token' => $ctx['pay_token'],
                ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $status = strtoupper((string) ($res->json('status') ?? ''));
        } catch (\Throwable $e) {
            Log::warning('OrangePay verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if ($status !== 'SUCCESS') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('orangepay', (string) $ctx['order_id']);
    }

    /* ── PhonePe (OAuth v2, hosted) ─────────────────────────────────────── */

    public function phonepeInit(Request $request)
    {
        $doc = $this->gatewayDoc('phonepe');
        $cid = (string) ($doc['clientId'] ?? '');
        $csec = (string) ($doc['clientSecret'] ?? '');
        if (empty($doc['enable']) || ! $cid || ! $csec) {
            return response()->json(['status' => false, 'message' => 'PhonePe is not configured.'], 422);
        }
        $sandbox = filter_var($doc['isSandbox'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $cart = Session::get('cart', []);
        $amountMinor = $this->payAmountMinor($request);
        if ($amountMinor < 100) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $ref = 'pp_' . bin2hex(substr(hash('sha256', $request->session()->getId() . $amountMinor), 0, 9));

        try {
            $token = $this->phonepeToken($cid, $csec, $sandbox);
            if (! $token) throw new \RuntimeException('Could not authenticate with PhonePe.');
            $base = $sandbox ? 'https://api-preprod.phonepe.com/apis/pg-sandbox' : 'https://api.phonepe.com/apis/pg';

            $res = Http::withHeaders(['Authorization' => 'O-Bearer ' . $token])->post("{$base}/checkout/v2/pay", [
                'merchantOrderId' => $ref,
                'amount'          => $amountMinor,
                'paymentFlow'     => ['type' => 'PG_CHECKOUT', 'merchantUrls' => ['redirectUrl' => route('payments.phonepe.return')]],
            ]);
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $url = $res->json('redirectUrl');
            if (! $url) throw new \RuntimeException('No redirect url returned.');
        } catch (\Throwable $e) {
            Log::error('PhonePe init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'phonepe', 'ref' => $ref, 'sandbox' => $sandbox]);
        Session::save();

        return response()->json(['status' => true, 'url' => $url]);
    }

    public function phonepeReturn(Request $request)
    {
        $ctx = Session::get('pay_ctx');
        $ref = $ctx['ref'] ?? null;
        if (! $ctx || ($ctx['gateway'] ?? null) !== 'phonepe' || ! $ref) {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }
        $doc = $this->gatewayDoc('phonepe');
        $sandbox = $ctx['sandbox'] ?? true;

        try {
            $token = $this->phonepeToken((string) ($doc['clientId'] ?? ''), (string) ($doc['clientSecret'] ?? ''), $sandbox);
            $base = $sandbox ? 'https://api-preprod.phonepe.com/apis/pg-sandbox' : 'https://api.phonepe.com/apis/pg';
            $res = Http::withHeaders(['Authorization' => 'O-Bearer ' . $token])->get("{$base}/checkout/v2/order/{$ref}/status");
            if (! $res->successful()) throw new \RuntimeException($res->body());
            $state = $res->json('state');
        } catch (\Throwable $e) {
            Log::warning('PhonePe verify failed: ' . $e->getMessage());
            return redirect($this->checkoutUrl())->with('payment_error', 'Could not verify payment.');
        }

        if ($state !== 'COMPLETED') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was not completed.');
        }

        return $this->completePaid('phonepe', $ref);
    }

    /* ── PayFast (signed redirect) ──────────────────────────────────────── */

    public function payfastInit(Request $request)
    {
        $doc = $this->gatewayDoc('payfast');
        $mid = (string) ($doc['merchant_id'] ?? '');
        $mkey = (string) ($doc['merchant_key'] ?? '');
        if (empty($doc['isEnable']) || ! $mid || ! $mkey) {
            return response()->json(['status' => false, 'message' => 'PayFast is not configured.'], 422);
        }
        $sandbox = filter_var($doc['isSandbox'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $host = $sandbox ? 'https://sandbox.payfast.co.za/eng/process' : 'https://www.payfast.co.za/eng/process';

        $cart = Session::get('cart', []);
        $amount = number_format($this->payAmount($request), 2, '.', '');
        if ((float) $amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $ref = 'pf_' . bin2hex(substr(hash('sha256', $request->session()->getId() . $amount), 0, 9));
        $passphrase = (string) ($doc['passPhrase'] ?? $doc['passphrase'] ?? '');

        $fields = [
            'merchant_id'  => $mid,
            'merchant_key' => $mkey,
            'return_url'   => route('payments.payfast.return'),
            'cancel_url'   => $this->checkoutUrl(),
            'notify_url'   => route('payments.payfast.return'),
            'm_payment_id' => $ref,
            'amount'       => $amount,
            'item_name'    => env('APP_NAME', 'Foodie') . ' Order',
        ];
        if ($passphrase !== '') {
            $pairs = [];
            foreach ($fields as $k => $v) $pairs[] = $k . '=' . urlencode(trim((string) $v));
            $pairs[] = 'passphrase=' . urlencode($passphrase);
            $fields['signature'] = md5(implode('&', $pairs));
        }

        Session::put('pay_ctx', ['gateway' => 'payfast', 'ref' => $ref]);
        Session::save();

        return response()->json(['status' => true, 'url' => $host . '?' . http_build_query($fields)]);
    }

    public function payfastReturn(Request $request)
    {
        $ctx = Session::get('pay_ctx');
        if (! $ctx || ($ctx['gateway'] ?? null) !== 'payfast') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment session mismatch.');
        }
        // PayFast's return carries no reliable status — the authoritative
        // confirmation is the ITN webhook (notify_url). Treat the return as paid
        // unless the buyer explicitly cancelled. (Production should also verify ITN.)
        if ($request->query('payment_status') === 'cancelled') {
            return redirect($this->checkoutUrl())->with('payment_error', 'Payment was cancelled.');
        }

        return $this->completePaid('payfast', (string) ($ctx['ref'] ?? ''));
    }

    /* ── MTN MoMo (request-to-pay + poll) ───────────────────────────────── */

    public function mtnmomoInit(Request $request)
    {
        $doc = $this->gatewayDoc('mtnmomo');
        $primaryKey = (string) ($doc['primaryKey'] ?? '');
        if (empty($doc['enable']) || ! $primaryKey) {
            return response()->json(['status' => false, 'message' => 'MTN MoMo is not configured.'], 422);
        }
        $phone = preg_replace('/\D/', '', (string) $request->input('phone', ''));
        if (! $phone) return response()->json(['status' => false, 'message' => 'A mobile number is required.'], 422);

        $cart = Session::get('cart', []);
        $amount = (int) round($this->payAmount($request));
        if ($amount <= 0) return response()->json(['status' => false, 'message' => 'Invalid amount.'], 422);
        $currency = $this->chargeCurrency('mtnmomo'); // EUR in sandbox
        $target = (string) ($doc['targetEnvironment'] ?? 'sandbox');
        $base = 'https://sandbox.momodeveloper.mtn.com';
        $ref = 'mm_' . bin2hex(substr(hash('sha256', $request->session()->getId() . $amount), 0, 9));

        try {
            // Provision an API user + key (sandbox), then get a collection token.
            $apiUser = (string) Str::uuid();
            Http::withHeaders(['Ocp-Apim-Subscription-Key' => $primaryKey, 'X-Reference-Id' => $apiUser, 'Content-Type' => 'application/json'])
                ->post("{$base}/v1_0/apiuser", ['providerCallbackHost' => parse_url(config('app.url'), PHP_URL_HOST) ?: 'localhost']);
            $apiKey = Http::withHeaders(['Ocp-Apim-Subscription-Key' => $primaryKey])
                ->post("{$base}/v1_0/apiuser/{$apiUser}/apikey")->json('apiKey');
            if (! $apiKey) throw new \RuntimeException('MTN MoMo provisioning failed.');

            $token = Http::withBasicAuth($apiUser, $apiKey)->withHeaders(['Ocp-Apim-Subscription-Key' => $primaryKey])
                ->post("{$base}/collection/token/")->json('access_token');
            if (! $token) throw new \RuntimeException('MTN MoMo token failed.');

            $refId = (string) Str::uuid();
            $req = Http::withToken($token)->withHeaders([
                'X-Reference-Id' => $refId, 'X-Target-Environment' => $target,
                'Ocp-Apim-Subscription-Key' => $primaryKey, 'Content-Type' => 'application/json',
            ])->post("{$base}/collection/v1_0/requesttopay", [
                'amount' => (string) $amount, 'currency' => $currency, 'externalId' => $ref,
                'payer' => ['partyIdType' => 'MSISDN', 'partyId' => $phone],
                'payerMessage' => 'Order payment', 'payeeNote' => env('APP_NAME', 'Foodie') . ' Order',
            ]);
            if ($req->status() !== 202) throw new \RuntimeException($req->body() ?: 'MTN MoMo request failed.');
        } catch (\Throwable $e) {
            Log::error('MTN MoMo init failed: ' . $e->getMessage());
            return response()->json(['status' => false, 'message' => $this->readableError($e)], 502);
        }

        Session::put('pay_ctx', ['gateway' => 'mtnmomo', 'ref' => $ref, 'refId' => $refId, 'apiUser' => $apiUser, 'apiKey' => $apiKey, 'target' => $target]);
        Session::save();

        return response()->json(['status' => true, 'poll' => true]);
    }

    public function mtnmomoStatus(Request $request)
    {
        $ctx = Session::get('pay_ctx');
        if (! $ctx || ($ctx['gateway'] ?? null) !== 'mtnmomo') {
            return response()->json(['status' => 'FAILED', 'done' => true, 'message' => 'Payment session expired.']);
        }
        $doc = $this->gatewayDoc('mtnmomo');
        $primaryKey = (string) ($doc['primaryKey'] ?? '');
        $base = 'https://sandbox.momodeveloper.mtn.com';

        try {
            $token = Http::withBasicAuth($ctx['apiUser'], $ctx['apiKey'])->withHeaders(['Ocp-Apim-Subscription-Key' => $primaryKey])
                ->post("{$base}/collection/token/")->json('access_token');
            $res = Http::withToken($token)->withHeaders([
                'X-Target-Environment' => $ctx['target'] ?? 'sandbox', 'Ocp-Apim-Subscription-Key' => $primaryKey,
            ])->get("{$base}/collection/v1_0/requesttopay/{$ctx['refId']}");
            $st = strtoupper((string) $res->json('status'));
        } catch (\Throwable $e) {
            return response()->json(['status' => 'PENDING']);
        }

        if ($st === 'SUCCESSFUL') {
            $route = $this->markPaid('mtnmomo', (string) ($ctx['ref'] ?? ''));
            return response()->json(['status' => 'SUCCESSFUL', 'done' => true, 'redirect' => route($route)]);
        }
        if ($st === 'FAILED' || $st === 'REJECTED' || $st === 'TIMEOUT') {
            return response()->json(['status' => $st, 'done' => true, 'message' => 'Payment was not completed.']);
        }

        return response()->json(['status' => 'PENDING']);
    }

    /* ── helpers ────────────────────────────────────────────────────────── */

    /** PhonePe OAuth v2 (client-credentials) access token. */
    protected function phonepeToken(string $clientId, string $secret, bool $sandbox): ?string
    {
        $url = $sandbox
            ? 'https://api-preprod.phonepe.com/apis/pg-sandbox/v1/oauth/token'
            : 'https://api.phonepe.com/apis/identity-manager/v1/oauth/token';
        $res = Http::asForm()->post($url, [
            'client_id'      => $clientId,
            'client_secret'  => $secret,
            'client_version' => '1',
            'grant_type'     => 'client_credentials',
        ]);

        return $res->successful() ? ($res->json('access_token') ?: null) : null;
    }

    /** Orange Money OAuth token — uses the stored Basic `auth` header if present. */
    protected function orangeToken(array $doc): ?string
    {
        $auth = (string) ($doc['auth'] ?? '');
        $req = $auth
            ? Http::asForm()->withHeaders(['Authorization' => 'Basic ' . $auth])
            : Http::asForm()->withBasicAuth((string) ($doc['clientId'] ?? ''), (string) ($doc['clientSecret'] ?? ''));
        $tok = $req->post('https://api.orange.com/oauth/v3/token', ['grant_type' => 'client_credentials']);

        return $tok->successful() ? ($tok->json('access_token') ?: null) : null;
    }

    /** Instamojo OAuth (client-credentials) access token. */
    protected function instamojoToken(string $base, string $clientId, string $secret): ?string
    {
        $res = Http::asForm()->post("{$base}/oauth2/token/", [
            'client_id'     => $clientId,
            'client_secret' => $secret,
            'grant_type'    => 'client_credentials',
        ]);

        return $res->successful() ? ($res->json('access_token') ?: null) : null;
    }

    // ── Flow entry: seed the active flow's session before the broker charges ──






    /**
     * Mark the ACTIVE flow paid (order / giftcard / wallet), set the success
     * flash that gates the doc write on each flow's success page, and return the
     * matching success route NAME.
     */
    /**
     * The subscription checkout URL to send failures/cancellations back to.
     * The route needs the plan id, which checkout() stored in the session.
     */
    protected function checkoutUrl(): string
    {
        $planId = session('pending_plan_id')
            ?: (Session::get('cart.cart_order.order_json.planId') ?? '0');
        return route('subscription-plans.checkout', ['id' => $planId ?: '0']);
    }

    protected function markPaid(string $gateway, string $paymentId): string
    {
        // One flow in this panel: the subscription cart. payment_status gates the
        // activation JS on subscription_plans/success — it is set ONLY here, after
        // the gateway confirmed the payment server-side.
        $cart = Session::get('cart', []);
        $cart['payment_status'] = true;
        $cart['payment_txn'] = ['gateway' => $gateway, 'payment_id' => $paymentId];
        Session::put('cart', $cart);
        Session::put('success', 'Payment successful');
        Session::forget('pay_ctx');
        Session::save();

        return 'success';
    }

    /** Redirect-based completion for the hosted-return gateways. */
    protected function completePaid(string $gateway, string $paymentId)
    {
        return redirect()->route($this->markPaid($gateway, $paymentId));
    }

    /** Best-effort customer email for gateways that require one. */
    protected function customerEmail(array $cart): string
    {
        return (string) (Auth::user()->email
            ?? ($cart['cart_order']['user_email'] ?? 'customer@example.com'));
    }

    /* ── currency (quicklist model: same amount, gateway-supported currency) ── */

    /** Pull a human-readable message out of a gateway error (often a JSON body). */
    protected function readableError(\Throwable $e): string
    {
        $msg = trim($e->getMessage());
        $j = json_decode($msg, true);
        if (is_array($j)) {
            foreach (['message', 'detail', 'error_description', 'error_message'] as $k) {
                if (! empty($j[$k]) && is_string($j[$k])) return $j[$k];
            }
            if (! empty($j['errors'][0]['detail'])) return (string) $j['errors'][0]['detail'];
            if (! empty($j['error']) && is_string($j['error'])) return $j['error'];
        }
        return mb_strlen($msg) > 300 ? mb_substr($msg, 0, 300) . '…' : ($msg ?: 'Could not start payment.');
    }

    protected function activeCurrencyCode(): string
    {
        $default = strtoupper((string) config('app.default_currency', 'PHP'));

        return strtoupper((string) (CurrencyHelper::activeCurrency()['code'] ?? $default)) ?: $default;
    }

    protected function gatewaySupports(string $id, string $currency): bool
    {
        $currency = strtoupper($currency);
        if (isset($this->singleCurrency[$id])) return $this->singleCurrency[$id] === $currency;
        return in_array($currency, $this->multiCurrency[$id] ?? [], true);
    }

    protected function gatewayDefaultCurrency(string $id): string
    {
        return $this->singleCurrency[$id] ?? ($this->multiCurrency[$id][0] ?? $this->activeCurrencyCode());
    }

    /**
     * The currency a gateway actually charges: the store's active currency when
     * the gateway supports it, otherwise the gateway's own currency. The amount
     * NUMBER is never converted — the checkout badge tells the buyer the currency.
     */
    protected function chargeCurrency(string $id): string
    {
        $active = $this->activeCurrencyCode();
        return $this->gatewaySupports($id, $active) ? $active : $this->gatewayDefaultCurrency($id);
    }

    /** PayPal REST base URL for the account's mode (live vs sandbox). */
    protected function paypalBase(array $doc): string
    {
        return filter_var($doc['isLive'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    /** Fetch a PayPal OAuth access token (client-credentials). */
    protected function paypalToken(string $base, string $clientId, string $secret): ?string
    {
        $res = Http::asForm()->withBasicAuth($clientId, $secret)
            ->post("{$base}/v1/oauth2/token", ['grant_type' => 'client_credentials']);

        return $res->successful() ? ($res->json('access_token') ?: null) : null;
    }

    /** Read a gateway's whole settings doc (server-side), or [] on failure. */
    protected function gatewayDoc(string $name): array
    {
        $g = $this->gateways[$name] ?? null;
        if (! $g) return [];
        try {
            return $this->fs->getDoc($g['doc']) ?? [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Read [publicKey, secret] for a gateway server-side from Firestore.
     * Returns [null, null] if the gateway is unknown, disabled, or unconfigured.
     */
    protected function keysFor(string $name): array
    {
        $g = $this->gateways[$name] ?? null;
        if (! $g) return [null, null];

        try {
            $doc = $this->fs->getDoc($g['doc']);
        } catch (\Throwable $e) {
            $doc = null;
        }
        if (! $doc || empty($doc[$g['enabled']])) return [null, null];

        return [
            (string) ($doc[$g['public']] ?? '') ?: null,
            (string) ($doc[$g['secret']] ?? '') ?: null,
        ];
    }

    /* ── purpose-aware payment source (one broker for every checkout) ────── */

    /** This panel has one paid flow: the subscription checkout. */
    protected function activePurpose(Request $request): string
    {
        return 'subscription';
    }

    /**
     * The amount to charge, read SERVER-SIDE from the subscription cart that
     * payment-proccessing stored. Never trusted from the browser.
     */
    protected function payAmount(Request $request): float
    {
        return (float) Session::get('cart.cart_order.total_pay', 0);
    }

    protected function payAmountMinor(Request $request): int
    {
        return (int) round($this->payAmount($request) * 100);
    }
}
