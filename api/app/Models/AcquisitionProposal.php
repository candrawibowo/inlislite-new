<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcquisitionProposal extends Model
{
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_ACQUIRED = 'ACQUIRED';

    protected $table = 'koleksi_usulan';
    protected $primaryKey = 'ID';

    public const CREATED_AT = 'CreateDate';
    public const UPDATED_AT = 'UpdateDate';

    protected $fillable = [
        'Title',
        'Author',
        'Publisher',
        'PublishYear',
        'ISBN',
        'ProposedBy',
        'CopiesRequested',
        'Status',
        'Notes',
        'Catalog_id',
    ];

    protected $casts = [
        'CopiesRequested' => 'integer',
    ];

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(Catalog::class, 'Catalog_id', 'ID');
    }
}
