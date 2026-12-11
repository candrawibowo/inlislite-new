<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsLog extends Model
{
    protected $table = 'sms_logs';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['RecipientPhone', 'MemberNo', 'Category', 'Message', 'Status', 'SentAt'];

    protected $casts = ['SentAt' => 'datetime'];
}
