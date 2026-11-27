<?php

namespace App\Services\Auth;

use App\Models\User;

class AccessRevoker
{
    public static function revokeUser(User $user): void
    {
        $user->tokens()->delete();
    }

    public static function revokeCompany(int $companyId): void
    {
        User::where('company_id', $companyId)->each(function (User $user) {
            $user->tokens()->delete();
        });
    }
}
