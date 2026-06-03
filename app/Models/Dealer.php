<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;

#[Fillable(['name', 'phone', 'address', 'email', 'password', 'city', 'latitude', 'longitude', 'status', 'area_id', 'user_id', 'approved_at'])]
#[Hidden(['password', 'remember_token'])]
class Dealer extends Authenticatable
{
    use HasFactory, SoftDeletes;

    /**
     * Get the orders placed by this dealer.
     */
    public function orders()
    {
        return $this->hasMany(DealerOrder::class);
    }

    /**
     * Get the area associated with the dealer.
     */
    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Get the coupons assigned exclusively to this B2B dealer.
     */
    public function coupons()
    {
        return $this->hasMany(Coupon::class);
    }
}
