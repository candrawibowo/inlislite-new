<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SearchHistory extends Model
{
    protected $table = 'search_histories';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['Channel', 'SearchMode', 'QueryText', 'ResultCount', 'IpAddress', 'SearchedAt'];

    protected $casts = [
        'ResultCount' => 'integer',
        'SearchedAt' => 'datetime',
    ];
}
