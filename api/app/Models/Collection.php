<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Collection extends Model
{
    public const STATUS_AVAILABLE = 1;
    public const STATUS_DAMAGED = 3;
    public const STATUS_LOANED = 5;

    protected $table = 'collections';
    protected $primaryKey = 'ID';

    public const CREATED_AT = 'CreateDate';
    public const UPDATED_AT = 'UpdateDate';

    protected $fillable = [
        'NomorBarcode',
        'RFID',
        'NoInduk',
        'TanggalPengadaan',
        'Title',
        'Author',
        'CallNumber',
        'Catalog_id',
        'MediaName',
        'SourceName',
        'SourceDetail',
        'CategoryName',
        'RuleName',
        'LocationLibraryName',
        'LocationName',
        'Currency',
        'Price',
        'SerialEdition',
        'SerialPublishDate',
        'SerialAccompanyingMaterial',
        'SerialOtherInfo',
        'IsOPAC',
        'Status_id',
        'LoanDurationDays',
        'QuarantinedAt',
        'IDJILID',
        'TahunJilid',
        'NOMORPANGGILJILID',
        'TGLENTRYJILID',
        'JILIDCREATEBY',
    ];

    protected $casts = [
        'TanggalPengadaan' => 'date:Y-m-d',
        'SerialPublishDate' => 'date:Y-m-d',
        'Price' => 'float',
        'IsOPAC' => 'boolean',
        'Status_id' => 'integer',
        'LoanDurationDays' => 'integer',
        'QuarantinedAt' => 'datetime',
        'TGLENTRYJILID' => 'datetime',
    ];

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(Catalog::class, 'Catalog_id', 'ID');
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(CollectionLoanItem::class, 'Collection_id', 'ID');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->Status_id) {
            self::STATUS_AVAILABLE => 'Tersedia',
            self::STATUS_LOANED => 'Dipinjam',
            self::STATUS_DAMAGED => 'Rusak',
            default => 'Lainnya',
        };
    }
}
