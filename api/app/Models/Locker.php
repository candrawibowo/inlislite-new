<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Locker extends Model
{
    protected $table = 'master_loker';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['Code', 'Name', 'Status'];

    public function activeTransaction(): HasOne
    {
        return $this->hasOne(LockerTransaction::class, 'Locker_id', 'ID')
            ->whereNull('CheckedOutAt')
            ->latest('ID');
    }
}
