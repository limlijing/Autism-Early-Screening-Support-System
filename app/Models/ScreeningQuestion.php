<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScreeningQuestion extends Model
{
    protected $table = 'screening_questions';
    protected $primaryKey = 'question_id';

    protected $fillable = [
        'question_number',
        'question_text',
        'is_active',
        'maintained_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function responses(): HasMany
    {
        return $this->hasMany(QuestionResponse::class, 'question_id', 'question_id');
    }
}