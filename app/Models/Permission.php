<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{


    public static function can($roleId, $permission, $vue)
    {
        // Compatibility entry point only: no verified mapping connects these legacy
        // caller-supplied IDs/labels to the authenticated administrator's authority.
        // Missing, duplicated or even matching rows must never grant a capability.
        return false;

    }



}
