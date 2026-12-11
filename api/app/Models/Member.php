<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    public const STATUS_PENDING = 1;
    public const STATUS_ACTIVE = 3;
    public const STATUS_SUSPENDED = 5;

    protected $table = 'members';
    protected $primaryKey = 'ID';

    public const CREATED_AT = 'CreateDate';
    public const UPDATED_AT = 'UpdateDate';

    protected $fillable = [
        'MemberNo',
        'Fullname',
        'IdentityNo',
        'Email',
        'Phone',
        'Address',
        'PhotoUrl',
        'JenisAnggota_id',
        'StatusAnggota_id',
        'RegisterDate',
        'EndDate',
        'MaxLoanQuota',
        'SuspendUntil',
    ];

    protected $casts = [
        'JenisAnggota_id' => 'integer',
        'StatusAnggota_id' => 'integer',
        'MaxLoanQuota' => 'integer',
        'RegisterDate' => 'date:Y-m-d',
        'EndDate' => 'date:Y-m-d',
        'SuspendUntil' => 'date:Y-m-d',
    ];

    public function loanItems(): HasMany
    {
        return $this->hasMany(CollectionLoanItem::class, 'member_id', 'ID');
    }

    public function activeLoans(): HasMany
    {
        return $this->loanItems()->where('LoanStatus', 'Loan');
    }

    public function pelanggaran(): HasMany
    {
        return $this->hasMany(Pelanggaran::class, 'Member_id', 'ID');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->StatusAnggota_id) {
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_SUSPENDED => 'Suspend',
            default => 'Pending',
        };
    }
}
