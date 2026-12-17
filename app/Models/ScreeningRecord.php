<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScreeningRecord extends Model
{
    protected $table = 'Screening';

    protected $primaryKey = 'ScreeningID';

    public $timestamps = false;

    protected $fillable = [
        'ChildID',
        'SscreeningDate',
        'Sstatus',
    ];

    protected $casts = [
        'SscreeningDate' => 'datetime',
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'ChildID', 'ChildID');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(QuestionResponse::class, 'ScreeningID', 'ScreeningID');
    }

    public function result(): HasOne
    {
        return $this->hasOne(ScreeningResult::class, 'ScreeningID', 'ScreeningID');
    }
}
