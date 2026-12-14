<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuestionResponse extends Model
{
    protected $table = 'question_responses';
    protected $primaryKey = 'response_id';

    protected $fillable = [
        'screening_id',
        'question_id',
        'answer_value',
        'is_active',
        'observation_note',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function screening(): BelongsTo
    {
        return $this->belongsTo(ScreeningRecord::class, 'screening_id', 'screening_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(ScreeningQuestion::class, 'question_id', 'question_id');
    }
}