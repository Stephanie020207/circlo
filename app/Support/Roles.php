<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

class Roles
{
    // Works with an is_admin boolean column or a role column that holds 'admin'
    public static function isAdmin($user): bool
    {
        if (! $user) {
            return false;
        }

        $attributes = $user->getAttributes();

        return ! empty($attributes['is_admin']) || (($attributes['role'] ?? null) === 'admin');
    }

    // Restricts a users query to regular students (everyone who is not an admin)
    public static function students($query)
    {
        if (Schema::hasColumn('users', 'is_admin')) {
            return $query->where(fn ($q) => $q->where('is_admin', false)->orWhereNull('is_admin'));
        }
        if (Schema::hasColumn('users', 'role')) {
            return $query->where(fn ($q) => $q->where('role', '!=', 'admin')->orWhereNull('role'));
        }

        return $query;
    }
}
