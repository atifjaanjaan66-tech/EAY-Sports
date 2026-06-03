<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'last_name', 'phone', 'profile_image', 'email_notifications', 'newsletter', 'two_factor_auth'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'email_notifications' => 'boolean',
            'newsletter' => 'boolean',
            'two_factor_auth' => 'boolean',
        ];
    }

    /**
     * Get orders placed by this user.
     */
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get saved designs created by this user.
     */
    public function savedDesigns()
    {
        return $this->hasMany(SavedDesign::class);
    }

    /**
     * Get coupon usage history for this user.
     */
    public function couponUses()
    {
        return $this->hasMany(CouponUse::class);
    }
}
