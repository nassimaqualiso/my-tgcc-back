<?php

namespace App\Traits;

use App\Models\Lockdown;

trait hasLockdowns
{
    // Please add this snippet to your model: protected $appends = ['is_locked'];

    public function lockdown()
    {
        return $this->morphOne(Lockdown::class, 'lockdownable');
    }

    public function getIsLockedAttribute()
    {
        return $this->lockdown ? $this->lockdown->locked : false;
    }
}
