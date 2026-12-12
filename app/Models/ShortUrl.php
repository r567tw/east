<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShortUrl extends Model
{
    use HasFactory;

    //
    protected $fillable = ['url', 'title', 'short', 'user_id', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];
}
