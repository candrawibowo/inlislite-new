<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use SoftDeletes;
    public const STATUS_PENDING = 1;
    public const STATUS_ACTIVE = 3;
    public const STATUS_SUSPENDED = 5;

    protected $table = 'members';
    protected $primaryKey = 'ID';

    public const CREATED_AT = 'CreateDate';
    public const UPDATED_AT = 'UpdateDate';

    protected $hidden = ['Password'];

    protected $fillable = [
        'MemberNo',
        'Fullname',
        'IdentityType',
        'IdentityNo',
        'PlaceOfBirth',
        'DateOfBirth',
        'Email',
        'Phone',
        'HomePhone',
        'Address',
        'Province',
        'City',
        'AddressNow',
        'ProvinceNow',
        'CityNow',
        'Gender',
        'EducationLevel',
        'JobName',
        'MotherName',
        'InstitutionName',
        'InstitutionAddress',
        'InstitutionPhone',
        'EmergencyName',
        'EmergencyAddress',
        'EmergencyPhone',
        'EmergencyRelation',
        'MaritalStatus',
        'Religion',
        'UnitKerja',
        'Notes',
        'RegistrationFee',
        'IsPaid',
        'LoanLocations',
        'LoanCollectionTypes',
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
        'RegistrationFee' => 'float',
        'IsPaid' => 'boolean',
        'LoanLocations' => 'array',
        'LoanCollectionTypes' => 'array',
        'DateOfBirth' => 'date:Y-m-d',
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

    public function getJenisAnggotaLabelAttribute(): string
    {
        return match ($this->JenisAnggota_id) {
            2 => 'Mahasiswa / Pelajar',
            3 => 'Peneliti / Pegawai PPKS',
            default => 'Umum',
        };
    }
}
