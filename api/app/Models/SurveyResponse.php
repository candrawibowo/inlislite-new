<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyResponse extends Model
{
    protected $table = 'survey_responses';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['Survey_id', 'RespondentName', 'Rating', 'Comment', 'CreateDate'];

    protected $casts = [
        'Rating' => 'integer',
        'CreateDate' => 'datetime',
    ];
}
