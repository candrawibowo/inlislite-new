<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberDonation extends Model
{
    protected $table = 'member_donations';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['MemberNo', 'DonorName', 'ItemTitle', 'Quantity', 'Notes', 'DonatedAt'];

    protected $casts = [
        'Quantity' => 'integer',
        'DonatedAt' => 'datetime',
    ];
}
