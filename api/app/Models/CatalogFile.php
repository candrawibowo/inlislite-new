<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatalogFile extends Model
{
    protected $table = 'catalogfiles';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = [
        'Catalog_id',
        'FileName',
        'FileURL',
        'FileType',
        'FileSize',
        'IsPublish',
        'CreateDate',
    ];

    protected $casts = [
        'FileSize' => 'integer',
        'IsPublish' => 'boolean',
        'CreateDate' => 'datetime',
    ];

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(Catalog::class, 'Catalog_id', 'ID');
    }
}
