<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Child extends Model
{
    protected $table = 'children';

    protected $primaryKey = 'child_id';

    protected $keyType = 'int';

    protected $fillable = [
        'parent_id',
        'mykad_number',
        'child_name',
        'date_of_birth',
        'gender',
        'photo_path',
        'communication_type',
        'diagnosis_level',
        'notes',
        'stars',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
        ];
    }

    // Each child belongs to one parent.
    public function parentProfile(): BelongsTo
    {
        return $this->belongsTo(
            ParentProfile::class,
            'parent_id',
            'user_id'
        );
    }
}
