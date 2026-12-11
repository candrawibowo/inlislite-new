<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepositTransaction extends Model
{
    protected $table = 'deposit_transactions';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = [
        'LetterNo',
        'ThankYouLetterNo',
        'PublisherName',
        'Title',
        'Author',
        'ISBN',
        'DepositType',
        'Copies',
        'ReceivedAt',
        'Notes',
    ];

    protected $casts = [
        'Copies' => 'integer',
        'ReceivedAt' => 'datetime',
    ];
}
