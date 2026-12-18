<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReadOnLocation extends Model
{
    protected $table = 'bacaditempat';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = [
        'Collection_id',
        'Member_id',
        'MemberNo',
        'NoPengunjung',
        'VisitorName',
        'LocationName',
        'LocationLibraryName',
        'ReadAt',
        'ReturnedAt',
    ];

    protected $casts = [
        'ReadAt' => 'datetime',
        'ReturnedAt' => 'datetime',
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'Collection_id', 'ID');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'Member_id', 'ID');
    }
}
