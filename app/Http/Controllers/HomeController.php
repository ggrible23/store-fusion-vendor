<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('home');
    }

    public function welcome()
    {
        return view('welcome');
    }

    public function dashboard()
    {
        return view('dashboard');
    }    
    
    public function users()
    {
        return view('users');
    }

    public function storeFirebaseService(Request $request)
    {
        if (empty($request->serviceJson)) {
            return response()->json(['status' => false, 'message' => 'No service json supplied.'], 422);
        }

        // Only (re)write when the current file is missing or unusable — a stale
        // but VALID file is left alone.
        $existing = Storage::disk('local')->exists('firebase/credentials.json')
            ? Storage::disk('local')->get('firebase/credentials.json')
            : null;
        if ($this->isServiceAccountJson($existing)) {
            return response()->json(['status' => true, 'message' => 'Already provisioned.']);
        }

        $url = base64_decode($request->serviceJson);
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return response()->json(['status' => false, 'message' => 'Invalid service json url.'], 422);
        }

        // Http (curl) rather than file_get_contents: hosts commonly disable
        // allow_url_fopen, and a failed read there returned false — which used to
        // be written as an EMPTY credentials file that broke every later request.
        try {
            $res = Http::timeout(20)->get($url);
            $body = $res->successful() ? $res->body() : null;
        } catch (\Throwable $e) {
            $body = null;
        }

        if (! $this->isServiceAccountJson($body)) {
            return response()->json(['status' => false, 'message' => 'Could not download a valid service account.'], 502);
        }

        Storage::disk('local')->put('firebase/credentials.json', $body);
        return response()->json(['status' => true, 'message' => 'Provisioned.']);
    }

    /** A usable Google service-account JSON (never logs or returns its contents). */
    private function isServiceAccountJson(?string $body): bool
    {
        if (! $body) return false;
        $j = json_decode($body, true);
        return is_array($j)
            && ($j['type'] ?? '') === 'service_account'
            && ! empty($j['private_key'])
            && ! empty($j['client_email']);
    }
}
