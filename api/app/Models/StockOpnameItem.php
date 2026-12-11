<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockOpnameItem extends Model
{
    protected $table = 'stock_opname_items';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['StockOpname_id', 'Collection_id', 'ScannedAt', 'Condition'];

    protected $casts = [
        'ScannedAt' => 'datetime',
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'Collection_id', 'ID');
    }
}
