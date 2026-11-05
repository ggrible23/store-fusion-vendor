<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ProductStore;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ProductStoreController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function attach(Request $request)
    {
        $request->validate([
            'product_id' => 'required|string',
            'vendor_id' => 'required|string',
        ]);
        $user = Auth::user();
        $vendorId = $request->vendor_id;
        if ($user->role != 'admin') {
            $userRecord = User::where('id', $user->id)->first();
            if (!$userRecord || $userRecord->vendorID != $vendorId) {
                abort(403, 'Unauthorized');
            }
        }
        ProductStore::firstOrCreate([
            'product_id' => $request->product_id,
            'vendor_id' => $request->vendor_id,
        ]);
        return response()->json(['status' => true]);
    }

    public function detach(Request $request)
    {
        $request->validate([
            'product_id' => 'required|string',
            'vendor_id' => 'required|string',
        ]);
        $user = Auth::user();
        if ($user->role != 'admin') {
            $userRecord = User::where('id', $user->id)->first();
            if (!$userRecord || $userRecord->vendorID != $request->vendor_id) {
                abort(403, 'Unauthorized');
            }
        }
        ProductStore::where('product_id', $request->product_id)
            ->where('vendor_id', $request->vendor_id)
            ->delete();
        return response()->json(['status' => true]);
    }

    public function byProduct($productId)
    {
        return ProductStore::where('product_id', $productId)->pluck('vendor_id');
    }
}
