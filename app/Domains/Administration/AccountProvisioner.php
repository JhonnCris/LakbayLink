<?php

namespace App\Domains\Administration;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AccountProvisioner
{
    public function create(string $email, string $name, string $password, string $role): bool
    {
        $email = mb_strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || trim($name) === '' || mb_strlen($name) > 255) {
            return false;
        }

        return DB::transaction(function () use ($email, $name, $password, $role): bool {
            $roleId = DB::table('roles')->where('name', $role)->value('id');
            if (! $roleId || User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return false;
            }

            $user = new User(['email' => $email, 'name' => $name, 'password' => $password]);
            $user->email_verified_at = now();
            $user->save();
            DB::table('role_user')->insert([
                'role_id' => $roleId,
                'user_id' => $user->id,
                'assigned_at' => now(),
            ]);

            return true;
        });
    }
}
