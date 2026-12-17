<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Child extends Model
{
    protected $table = 'Child';

    protected $primaryKey = 'ChildID';

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'Pemail',
        'Cname',
        'Cdateofbirth',
        'Cgender',
        'Cnotes',
        'Cphoto',
        'CMykad',
        'Crace',
    ];

    protected function casts(): array
    {
        return [
            'Cdateofbirth' => 'date',
        ];
    }

    // Each Child belongs to exactly one Parent.
    public function parentProfile(): BelongsTo
    {
        return $this->belongsTo(ParentProfile::class, 'Pemail', 'Pemail');
    }

    // Live star balance computed from the Reward table (SUM of StarAwarded).
    public function getStarsAttribute(): int
    {
        return max(0, (int) DB::table('Reward')
            ->where('ChildID', $this->ChildID)
            ->sum('StarAwarded'));
    }
}
