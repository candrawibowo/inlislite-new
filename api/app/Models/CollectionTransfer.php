<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionTransfer extends Model
{
    protected $table = 'collection_transfers';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = [
        'TransferCode',
        'Collection_id',
        'FromLocation',
        'ToLocation',
        'Status',
        'SentBy',
        'SentAt',
        'ReceivedBy',
        'ReceivedAt',
        'Notes',
    ];

    protected $casts = [
        'SentAt' => 'datetime',
        'ReceivedAt' => 'datetime',
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'Collection_id', 'ID');
    }
}
