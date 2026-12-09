
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParentProfile extends Model
{
    protected $table = 'parents';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'user_id',
        'address',
        'occupation',
        'welcome_completed',
    ];

    protected function casts(): array
    {
        return [
            'welcome_completed' => 'boolean',
        ];
    }

    // Parent profile belongs to one user
    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'user_id'
        );
    }

    // One parent can have multiple children
    public function children(): HasMany
    {
        return $this->hasMany(
            Child::class,
            'parent_id',
            'user_id'
        );
    }
}
