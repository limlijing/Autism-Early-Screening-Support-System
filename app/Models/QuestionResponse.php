<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionResponse extends Model
{
    protected $table = 'Screening_Answer';

    protected $primaryKey = 'AnswerID';

    public $timestamps = false;

    protected $fillable = [
        'ScreeningID',
        'QuestionID',
        'SAanswerValue',
        'AnswerNote',
    ];

    public function screening(): BelongsTo
    {
        return $this->belongsTo(ScreeningRecord::class, 'ScreeningID', 'ScreeningID');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ScreeningQuestion::class, 'QuestionID', 'QuestionID');
    }
}
