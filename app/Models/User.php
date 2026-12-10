<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\VendorUsers;
use Illuminate\Support\Facades\Auth;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'isSubscribed'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * The Firestore uuid this panel account is a login mapping for.
     *
     * ASSUMPTION: vendor_users holds ONE row per Laravel account (it maps a
     * login to a single Firestore identity — it is NOT the store list; stores
     * live in `vendors.author` and a vendor may own several). If a legacy
     * account ever has more than one row we take the oldest, so the answer is
     * deterministic instead of whichever row the DB happened to return first.
     */
    public function getvendorId(){

        $exist = VendorUsers::where('user_id',Auth::user()->id)->orderBy('id')->first();
        if($exist){
            return $exist->uuid;
        }else{
            return null;
        }
        
    }
}
