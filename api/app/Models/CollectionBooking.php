<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionBooking extends Model
{
    protected $table = 'collection_bookings';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['Member_id', 'Collection_id', 'BookedAt', 'ExpiresAt', 'Status'];

    protected $casts = [
        'BookedAt' => 'datetime',
        'ExpiresAt' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'Member_id', 'ID');
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'Collection_id', 'ID');
    }
}
