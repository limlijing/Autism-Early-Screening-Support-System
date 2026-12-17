<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScreeningResult extends Model
{
    protected $table = 'Screening_Result';

    protected $primaryKey = 'ResultID';

    public $timestamps = false;

    protected $fillable = [
        'ScreeningID',
        'SRscore',
        'SRriskLevel',
    ];

    public function screening(): BelongsTo
    {
        return $this->belongsTo(ScreeningRecord::class, 'ScreeningID', 'ScreeningID');
    }
}
