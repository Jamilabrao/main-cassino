<?php

namespace App\Services;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class TwoFactorGuard
{
    public static function field(): TextInput
    {
        return TextInput::make('two_factor_code')
            ->label('Código 2FA')
            ->helperText('Código de 6 dígitos do autenticador, ou um código de recuperação.')
            ->autocomplete('one-time-code')
            ->maxLength(32)
            ->visible(fn () => auth()->user() instanceof User && auth()->user()->hasTwoFactorEnabled())
            ->required(fn () => auth()->user() instanceof User && auth()->user()->hasTwoFactorEnabled())
            ->dehydrated(false);
    }

    public static function consume(array &$data): bool
    {
        $code = $data['two_factor_code'] ?? null;
        unset($data['two_factor_code']);

        return self::authorize(is_string($code) ? $code : null);
    }

    public static function authorize(?string $code): bool
    {
        $user = auth()->user();

        if (!$user instanceof User || !$user->hasTwoFactorEnabled()) {
            return true;
        }

        if ((int) Cache::get(self::lockKey($user), 0) >= 5) {
            Notification::make()
                ->title('Muitas tentativas de 2FA')
                ->body('Aguarde alguns minutos e tente de novo.')
                ->danger()
                ->send();

            return false;
        }

        $code = strtoupper(trim((string) $code));
        $timestep = null;

        if (Totp::verify((string) $user->two_factor_secret, $code, $timestep)) {
            if ($user->two_factor_last_timestep !== null && $timestep <= (int) $user->two_factor_last_timestep) {
                return self::fail($user);
            }

            $user->two_factor_last_timestep = $timestep;
            $user->save();
            Cache::forget(self::lockKey($user));

            return true;
        }

        if (self::consumeRecoveryCode($user, $code)) {
            Cache::forget(self::lockKey($user));

            return true;
        }

        return self::fail($user);
    }

    public static function recoveryCodes(): array
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $plain = [];
        $hashes = [];

        for ($i = 0; $i < 8; $i++) {
            $code = '';

            for ($j = 0; $j < 8; $j++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $plain[] = substr($code, 0, 4) . '-' . substr($code, 4, 4);
            $hashes[] = Hash::make($code);
        }

        return [$plain, $hashes];
    }

    private static function consumeRecoveryCode(User $user, string $code): bool
    {
        $normalized = preg_replace('/[^A-Z0-9]/', '', $code) ?? '';

        if (strlen($normalized) !== 8) {
            return false;
        }

        $hashes = $user->two_factor_recovery_codes ?? [];

        if (!is_array($hashes)) {
            return false;
        }

        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && Hash::check($normalized, $hash)) {
                unset($hashes[$index]);
                $user->two_factor_recovery_codes = array_values($hashes);
                $user->save();

                return true;
            }
        }

        return false;
    }

    private static function fail(User $user): bool
    {
        $key = self::lockKey($user);

        if (!Cache::has($key)) {
            Cache::put($key, 1, now()->addMinutes(5));
        } else {
            Cache::increment($key);
        }

        Notification::make()
            ->title('Código 2FA inválido')
            ->danger()
            ->send();

        return false;
    }

    private static function lockKey(User $user): string
    {
        return 'two-factor-attempts:' . $user->id;
    }
}
