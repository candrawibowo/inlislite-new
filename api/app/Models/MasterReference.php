<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MasterReference extends Model
{
    protected $fillable = ['category', 'code', 'name', 'meta', 'is_active'];

    protected $casts = [
        'meta' => 'array',
        'is_active' => 'boolean',
    ];
}
