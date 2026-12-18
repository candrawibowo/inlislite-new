<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberGuest extends Model
{
    protected $table = 'member_guests';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = [
        'MemberNo',
        'NoPengunjung',
        'VisitorName',
        'VisitorType',
        'JenisAnggota',
        'JenisKelamin',
        'Alamat',
        'Purpose',
        'Location',
        'LocationLibraryName',
        'VisitedAt',
    ];

    protected $casts = ['VisitedAt' => 'datetime'];
}
