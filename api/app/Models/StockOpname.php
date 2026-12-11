<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOpname extends Model
{
    protected $table = 'stock_opnames';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['SessionCode', 'Name', 'StartedAt', 'CompletedAt', 'Status'];

    protected $casts = [
        'StartedAt' => 'datetime',
        'CompletedAt' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(StockOpnameItem::class, 'StockOpname_id', 'ID');
    }
}
