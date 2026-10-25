<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Client extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

    protected $table = 'client';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $hidden = ['password', 'code'];

    protected $rememberTokenName = '';

    protected $casts = ['email_verified_at' => 'datetime'];

    public function setEmailAttribute(?string $email): void
    {
        $this->attributes['email'] = $email === null ? null : mb_strtolower(trim($email));
    }

    public function canAuthenticate(): bool
    {
        return ($this->auth_status === 'pending' && !$this->hasVerifiedEmail())
            || $this->hasAccountAccess();
    }

    public function hasAccountAccess(): bool
    {
        return $this->auth_status === 'active' && $this->hasVerifiedEmail();
    }

    /** Only the current pending identity may become active through verification. */
    public function markEmailAsVerified(): bool
    {
        if ($this->auth_status !== 'pending' || $this->hasVerifiedEmail()) {
            return false;
        }

        $updated = $this->newQuery()
            ->whereKey($this->getKey())
            // The database collation may equate a newly changed address with the old proof.
            ->whereRaw('BINARY `email` = ?', [$this->getEmailForVerification()])
            ->where('auth_status', 'pending')
            ->whereNull('email_verified_at')
            ->update([
                'email_verified_at' => $this->freshTimestamp(),
                'auth_status' => 'active',
            ]);

        $this->refresh();

        return $updated === 1;
    }

    public function sendEmailVerificationNotification(): void
    {
        if (config('auth.notifications_enabled', false) !== true) {
            return;
        }

        $this->notify((new VerifyEmail)->locale(app()->getLocale()));
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        if (config('auth.notifications_enabled', false) !== true) {
            return;
        }

        $this->notify((new ResetPassword($token))->locale(app()->getLocale()));
    }
}
