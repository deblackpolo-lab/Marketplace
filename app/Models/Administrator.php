<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Administrator extends Authenticatable
{
    protected $table = 'user';

    public $timestamps = false;

    protected $guarded = ['*'];

    protected $hidden = ['password'];

    protected $rememberTokenName = '';

    protected $casts = ['auth_enabled' => 'boolean'];

    public function isEnabled(): bool
    {
        $enabled = $this->attributes['auth_enabled'] ?? null;

        return $enabled === true || $enabled === 1 || $enabled === '1';
    }
}
