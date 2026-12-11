<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionLoan extends Model
{
    protected $table = 'collectionloans';
    protected $primaryKey = 'ID';
    public $incrementing = false;
    protected $keyType = 'string';

    public const CREATED_AT = 'CreateDate';
    public const UPDATED_AT = 'UpdateDate';

    protected $fillable = [
        'ID',
        'CollectionCount',
        'LateCount',
        'ExtendCount',
        'LoanCount',
        'ReturnCount',
        'Member_id',
        'Branch_id',
        'CreateBy',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'Member_id', 'ID');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CollectionLoanItem::class, 'CollectionLoan_id', 'ID');
    }
}
