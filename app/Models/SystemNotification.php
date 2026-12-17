<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemNotification extends Model
{
    protected $table = 'Notification';

    protected $primaryKey = 'NotificationID';

    public $timestamps = false;

    protected $fillable = [
        'UserID',
        'NotificationMessage',
        'NotificationDate',
    ];

    protected $casts = [
        'NotificationDate' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'UserID', 'UserID');
    }
}
