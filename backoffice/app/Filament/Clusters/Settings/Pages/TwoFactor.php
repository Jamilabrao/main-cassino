<?php

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Clusters\Settings;
use App\Models\Config;
use App\Models\User;
use App\Services\QrCode;
use App\Services\Totp;
use App\Services\TwoFactorGuard;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class TwoFactor extends Page
{
    protected static ?string $cluster = Settings::class;

    protected static string $view = 'filament.clusters.settings.pages.two-factor';

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = '2FA';

    protected static ?string $title = 'Autenticação em duas etapas';

    protected static ?string $slug = '2fa';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationGroup = 'Configurações';

    public string $code = '';

    public ?string $pendingSecret = null;

    public ?string $qrSvg = null;

    public array $recoveryCodes = [];

    public static function canAccess(): bool
    {
        return auth()->user() instanceof User
            && auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public function mount(): void
    {
        $pending = session($this->sessionKey());

        if (is_string($pending) && $pending !== '') {
            $this->rememberPending($pending);
        }
    }

    public function start(): void
    {
        $user = $this->user();

        if ($user->hasTwoFactorEnabled()) {
            return;
        }

        $this->rememberPending(Totp::generateSecret());
        $this->code = '';
        $this->recoveryCodes = [];
    }

    public function confirm(): void
    {
        $user = $this->user();
        $secret = session($this->sessionKey());

        if (!is_string($secret) || $secret === '') {
            Notification::make()
                ->title('Gere um novo autenticador antes de confirmar')
                ->danger()
                ->send();

            return;
        }

        if (!Totp::verify($secret, $this->code)) {
            Notification::make()
                ->title('Código 2FA inválido')
                ->danger()
                ->send();

            return;
        }

        [$plain, $hashes] = TwoFactorGuard::recoveryCodes();

        $user->two_factor_secret = $secret;
        $user->two_factor_recovery_codes = $hashes;
        $user->two_factor_confirmed_at = now();
        $user->two_factor_last_timestep = null;
        $user->save();

        session()->forget($this->sessionKey());
        $this->pendingSecret = null;
        $this->qrSvg = null;
        $this->code = '';
        $this->recoveryCodes = $plain;

        Notification::make()
            ->title('2FA ativado')
            ->body('Guarde os códigos de recuperação. Eles aparecem só desta vez.')
            ->success()
            ->send();
    }

    public function disable(): void
    {
        $user = $this->user();

        if (!$user->hasTwoFactorEnabled()) {
            return;
        }

        if (!TwoFactorGuard::authorize($this->code)) {
            return;
        }

        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->two_factor_last_timestep = null;
        $user->save();
        $this->code = '';
        $this->recoveryCodes = [];

        Notification::make()
            ->title('2FA desativado')
            ->success()
            ->send();
    }

    public function issuer(): string
    {
        $name = Config::query()->value('website_name');

        return ($name ?: 'Painel') . ' Admin';
    }

    private function rememberPending(string $secret): void
    {
        session([$this->sessionKey() => $secret]);
        $this->pendingSecret = $secret;
        $user = $this->user();
        $uri = Totp::provisioningUri($secret, (string) $user->email, $this->issuer());
        $this->qrSvg = QrCode::svg($uri);
    }

    private function sessionKey(): string
    {
        return 'two_factor_pending.' . auth()->id();
    }

    private function user(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }
}
