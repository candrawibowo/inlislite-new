<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberGuest extends Model
{
    protected $table = 'member_guests';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['MemberNo', 'VisitorName', 'VisitorType', 'Purpose', 'Location', 'VisitedAt'];

    protected $casts = ['VisitedAt' => 'datetime'];
}
