<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyQuestion extends Model
{
    protected $table = 'survey_questions';
    protected $primaryKey = 'ID';
    public $timestamps = false;

    protected $fillable = ['Survey_id', 'QuestionText', 'QuestionType', 'Options', 'SortOrder'];

    protected $casts = [
        'Options' => 'array',
        'SortOrder' => 'integer',
    ];
}
