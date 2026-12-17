<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScreeningQuestion extends Model
{
    protected $table = 'Screening_Question';

    protected $primaryKey = 'QuestionID';

    public $timestamps = false;

    protected $fillable = [
        'Ausername',
        'QuestionNumber',
        'SQquestionText',
        'SQactiveStatus',
    ];

    protected $casts = [
        'SQactiveStatus' => 'boolean',
    ];

    public function administrator(): BelongsTo
    {
        return $this->belongsTo(Administrator::class, 'Ausername', 'Ausername');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(QuestionResponse::class, 'QuestionID', 'QuestionID');
    }
}
