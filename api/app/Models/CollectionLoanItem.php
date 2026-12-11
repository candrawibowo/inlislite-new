<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionLoanItem extends Model
{
    protected $table = 'collectionloanitems';
    protected $primaryKey = 'ID';

    public const CREATED_AT = 'CreateDate';
    public const UPDATED_AT = 'UpdateDate';

    protected $fillable = [
        'CollectionLoan_id',
        'LoanDate',
        'DueDate',
        'ActualReturn',
        'LateDays',
        'LoanStatus',
        'Collection_id',
        'member_id',
        'CreateBy',
    ];

    protected $casts = [
        'LoanDate' => 'datetime',
        'DueDate' => 'datetime',
        'ActualReturn' => 'datetime',
        'LateDays' => 'integer',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(CollectionLoan::class, 'CollectionLoan_id', 'ID');
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'Collection_id', 'ID');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id', 'ID');
    }
}
