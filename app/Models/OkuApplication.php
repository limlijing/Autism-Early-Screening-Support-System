<?php

namespace App\Models;

use App\Services\OkuFormService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * BPPOKU Bahagian A (Biodata Pemohon) for one child.
 */
class OkuApplication extends Model
{
    protected $table = 'oku_applications';

    protected $primaryKey = 'oku_application_id';

    protected $guarded = ['oku_application_id'];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id', 'child_id');
    }

    public function isCompleted(): bool
    {
        return $this->status === OkuFormService::STATUS_COMPLETED;
    }
}
