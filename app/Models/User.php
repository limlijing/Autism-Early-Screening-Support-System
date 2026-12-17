<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'User';

    protected $primaryKey = 'UserID';

    public $timestamps = false;

    protected $fillable = [
        'Upassword',
    ];

    protected $hidden = [
        'Upassword',
    ];

    protected function casts(): array
    {
        return [
            'Upassword' => 'hashed',
        ];
    }

    // AESS stores the hashed password in User.Upassword.
    public function getAuthPasswordName(): string
    {
        return 'Upassword';
    }

    // User table strictly follows the PDF Data Dictionary (UserID, Upassword).
    public function getRememberTokenName(): ?string
    {
        return null;
    }

    public function getEmailForPasswordReset(): string
    {
        return (string) ($this->parentProfile?->Pemail ?? '');
    }

    public function parentProfile(): HasOne
    {
        return $this->hasOne(ParentProfile::class, 'UserID', 'UserID');
    }

    public function administrator(): HasOne
    {
        return $this->hasOne(Administrator::class, 'UserID', 'UserID');
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->parentProfile?->Pemailverified !== null;
    }

    public function isParent(): bool
    {
        return $this->parentProfile !== null;
    }

    public function isAdmin(): bool
    {
        return $this->administrator !== null;
    }

    // Convenience accessors delegating to Parent / NGO_Administrator subclass tables.
    public function getNameAttribute(): string
    {
        return $this->parentProfile?->Pname
            ?? $this->administrator?->Ausername
            ?? 'User';
    }

    public function getEmailAttribute(): string
    {
        return $this->parentProfile?->Pemail
            ?? ($this->administrator ? $this->administrator->Ausername . '@aess.local' : '');
    }

    public function getEmailVerifiedAtAttribute()
    {
        return $this->parentProfile?->Pemailverified;
    }
}
