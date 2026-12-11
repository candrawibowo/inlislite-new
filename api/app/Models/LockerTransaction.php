<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LockerTransaction extends Model
{
    protected $table = 'loker_transaksi';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['Locker_id', 'MemberNo', 'MemberName', 'CheckedInAt', 'CheckedOutAt', 'Notes'];

    protected $casts = [
        'CheckedInAt' => 'datetime',
        'CheckedOutAt' => 'datetime',
    ];

    public function locker(): BelongsTo
    {
        return $this->belongsTo(Locker::class, 'Locker_id', 'ID');
    }
}
