<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeBanner extends Model
{
    protected $table = 'banners';

    protected $fillable = [
        'image',
        'status',
        'order',
    ];

    protected static function booted()
    {
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('home_banners'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('home_banners'));
    }
}
