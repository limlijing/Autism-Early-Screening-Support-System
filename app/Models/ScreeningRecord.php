<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScreeningRecord extends Model
{
    protected $table = 'screening_records';
    protected $primaryKey = 'screening_id';

    protected $fillable = [
        'child_id',
        'parent_user_id',
        'date_completed',
        'total_score',
        'risk_level',
        'status',
        'notes',
    ];

    protected $casts = [
        'date_completed' => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id', 'child_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id', 'user_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(QuestionResponse::class, 'screening_id', 'screening_id');
    }
}