<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Survey extends Model
{
    protected $table = 'surveys';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['Title', 'Description', 'IsActive', 'CreateDate'];

    protected $casts = [
        'IsActive' => 'boolean',
        'CreateDate' => 'datetime',
    ];

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class, 'Survey_id', 'ID');
    }
}
