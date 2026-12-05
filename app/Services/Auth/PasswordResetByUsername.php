<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Restablecimiento por nombre de usuario (único).
 * El correo solo se usa para entregar el enlace; el token se guarda
 * asociado al username para no mezclar cuentas que comparten email.
 */
final class PasswordResetByUsername
{
    public const STATUS_OK = 'ok';

    public const STATUS_INVALID = 'invalid';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_INACTIVE = 'inactive';

    public function sendLink(User $user): void
    {
        $username = Str::lower(trim((string) $user->username));
        if ($username === '' || trim((string) $user->email) === '') {
            return;
        }

        $plain = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $username],
            [
                'token' => Hash::make($plain),
                'created_at' => now(),
            ],
        );

        $user->notify(new ResetPasswordNotification($plain, $username));
    }

    /**
     * @return self::STATUS_*
     */
    public function reset(string $username, string $token, string $password): string
    {
        $username = Str::lower(trim($username));
        if ($username === '' || $token === '') {
            return self::STATUS_INVALID;
        }

        $row = DB::table('password_reset_tokens')->where('email', $username)->first();
        if ($row === null || ! Hash::check($token, (string) $row->token)) {
            return self::STATUS_INVALID;
        }

        $expireMinutes = (int) config('auth.passwords.users.expire', 60);
        $createdAt = $row->created_at ? Carbon::parse($row->created_at) : null;
        if ($createdAt === null || $createdAt->addMinutes($expireMinutes)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $username)->delete();

            return self::STATUS_EXPIRED;
        }

        $user = User::query()
            ->where('username', $username)
            ->first();

        if ($user === null) {
            return self::STATUS_INVALID;
        }

        if (! $user->is_active) {
            return self::STATUS_INACTIVE;
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $username)->delete();
        event(new PasswordReset($user));

        return self::STATUS_OK;
    }
}
