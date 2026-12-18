<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroupGuest extends Model
{
    protected $table = 'group_guests';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = [
        'NoPengunjung',
        'NamaKetua',
        'AsalInstansi',
        'CountPersonel',
        'Location',
        'LocationLibraryName',
        'Purpose',
        'TeleponKetua',
        'AlamatInstansi',
        'VisitedAt',
    ];

    protected $casts = [
        'CountPersonel' => 'integer',
        'VisitedAt' => 'datetime',
    ];
}
