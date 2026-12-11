<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SerialCardex extends Model
{
    protected $table = 'serial_cardex';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = [
        'Catalog_id',
        'SerialTitle',
        'ISSN',
        'Volume',
        'IssueNumber',
        'PublishDate',
        'ReceivedAt',
        'IsBound',
        'BindingCode',
    ];

    protected $casts = [
        'PublishDate' => 'date:Y-m-d',
        'ReceivedAt' => 'datetime',
        'IsBound' => 'boolean',
    ];
}
