<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class UserController extends Controller
{

	public function __construct()
    
    {
        $this->middleware('auth');
    }

	  public function profile()
    {
      	return view('users.profile');
    }
public function stores()
    {
        return view('restaurant.stores');
    }

    public function storeEdit(Request $request)
    {
        $storeId = trim((string) $request->query('store', ''));

        if ($storeId === '') {
            return redirect()->route('stores');
        }

        return view('restaurant.myrestaurant', ['storeId' => $storeId]);
    }

    public function storeCreate()
    {
        return view('restaurant.myrestaurant', ['storeId' => 'new']);
    }
}
