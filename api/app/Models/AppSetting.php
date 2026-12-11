<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $table = 'app_settings';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['Group', 'Key', 'Value', 'Label', 'UpdateDate'];

    protected $casts = [
        'UpdateDate' => 'datetime',
    ];
}
