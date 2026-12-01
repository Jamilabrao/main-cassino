<x-filament-panels::page>
    <div style="display:grid;gap:1.25rem;max-width:40rem">
        @if ($recoveryCodes)
            <section style="display:grid;gap:0.75rem">
                <h2 style="font-size:1.05rem;font-weight:700">Códigos de recuperação</h2>
                <p style="opacity:.8">
                    Guarde estes códigos agora. Cada um funciona uma vez se você perder o autenticador.
                    Eles não serão mostrados de novo.
                </p>
                <ul style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;font-family:ui-monospace,monospace">
                    @foreach ($recoveryCodes as $recoveryCode)
                        <li style="padding:.55rem .75rem;border:1px solid rgba(255,255,255,.12);border-radius:.5rem">
                            {{ $recoveryCode }}
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if (auth()->user()->hasTwoFactorEnabled())
            <section style="display:grid;gap:.75rem">
                <p>
                    O 2FA está ativo nesta conta desde
                    {{ auth()->user()->two_factor_confirmed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}.
                </p>
                <p style="opacity:.8">
                    Financeiro, e-mail, webhooks, provedores, gateways e a aprovação ou recusa de saques
                    passam a pedir o código.
                </p>
                <form wire:submit="disable" style="display:grid;gap:.75rem;max-width:18rem">
                    <label>
                        <span style="display:block;margin-bottom:.35rem">Código 2FA para desativar</span>
                        <input wire:model="code" autocomplete="one-time-code" inputmode="numeric" maxlength="32"
                            style="width:100%;border-radius:.5rem;padding:.55rem .75rem;background:transparent;border:1px solid rgba(255,255,255,.2)" />
                    </label>
                    <x-filament::button type="submit" color="danger">Desativar 2FA</x-filament::button>
                </form>
            </section>
        @elseif ($pendingSecret)
            <section style="display:grid;gap:.9rem">
                <p>Escaneie o QR no Google Authenticator, Authy ou app compatível. Depois confirme com o código de 6 dígitos.</p>
                <div style="background:#fff;padding:12px;width:max-content;border-radius:12px">{!! $qrSvg !!}</div>
                <p style="opacity:.8">Se não conseguir escanear, digite esta chave no app:</p>
                <p style="font-family:ui-monospace,monospace;letter-spacing:.08em">{{ $pendingSecret }}</p>
                <form wire:submit="confirm" style="display:grid;gap:.75rem;max-width:18rem">
                    <label>
                        <span style="display:block;margin-bottom:.35rem">Código de confirmação</span>
                        <input wire:model="code" autocomplete="one-time-code" inputmode="numeric" maxlength="6"
                            style="width:100%;border-radius:.5rem;padding:.55rem .75rem;background:transparent;border:1px solid rgba(255,255,255,.2)" />
                    </label>
                    <x-filament::button type="submit">Ativar 2FA</x-filament::button>
                </form>
            </section>
        @else
            <section style="display:grid;gap:.75rem">
                <p>
                    Ative o autenticador desta conta. Depois disso, alterações de financeiro, e-mail, webhooks,
                    provedores, gateways e a aprovação ou recusa de saques pedem o código.
                </p>
                <div>
                    <x-filament::button wire:click="start" type="button">Cadastrar 2FA</x-filament::button>
                </div>
            </section>
        @endif
    </div>
</x-filament-panels::page>
