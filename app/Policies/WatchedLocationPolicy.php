<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WatchedLocation;

class WatchedLocationPolicy
{
    public function sync(User $user, WatchedLocation $watchedLocation): bool
    {
        return $watchedLocation->user_id === $user->id;
    }

    public function delete(User $user, WatchedLocation $watchedLocation): bool
    {
        return $watchedLocation->user_id === $user->id;
    }
}
