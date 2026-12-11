<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pelanggaran extends Model
{
    protected $table = 'pelanggaran';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = [
        'CollectionLoan_id',
        'CollectionLoanItem_id',
        'JenisPelanggaran_id',
        'JumlahDenda',
        'JumlahSuspend',
        'Paid',
        'Notes',
        'Member_id',
        'Collection_id',
        'CreateBy',
        'CreateDate',
    ];

    protected $casts = [
        'JumlahDenda' => 'float',
        'JumlahSuspend' => 'integer',
        'Paid' => 'boolean',
        'CreateDate' => 'datetime',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'Member_id', 'ID');
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'Collection_id', 'ID');
    }
}
