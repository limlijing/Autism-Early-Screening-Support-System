<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParentProfile extends Model
{
    protected $table = 'Parent';

    protected $primaryKey = 'Pemail';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'Pemail',
        'UserID',
        'Pname',
        'Pemailverified',
        'Paddress',
        'Poccupation',
        'PMyKad',
    ];

    protected function casts(): array
    {
        return [
            'Pemailverified' => 'datetime',
        ];
    }

    // Parent subclass belongs to one User superclass record.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'UserID', 'UserID');
    }

    // One Parent manages one or more Children.
    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'Pemail', 'Pemail');
    }
}
