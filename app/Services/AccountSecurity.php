<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

final class AccountSecurity
{
    /** Called under a row lock, including manual resets and sign-in revocation. */
    public static function revoke(User $user, #[\SensitiveParameter] ?string $newPassword = null): void
    {
        if ($newPassword !== null) {
            $user->password = Hash::make($newPassword);
        }
        $user->session_version++;
        $user->setRememberToken(Str::random(60));
        $user->save();
        if ($user->email) {
            Password::deleteToken($user);
        }
    }
}
