<?php

// dev

namespace App\Filament\Clusters\Settings\Resources;

use App\Filament\Clusters\Settings;
use App\Filament\Clusters\Settings\Resources\GatewayResource\Pages;
use App\Models\Config;
use App\Models\Gateway;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GatewayResource extends Resource
{
    protected static function getResourcePolicy()
    {
        return \App\Policies\GatewayPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['SuperAdmin', 'Dev']);
    }

    protected static ?string $cluster = Settings::class;

    protected static ?string $model = Gateway::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Gateway';

    protected static ?string $modelLabel = 'Gateway';

    protected static ?int $navigationSort = 15;

    protected static ?string $navigationGroup = 'Credenciais';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('callback_url')
                    ->label('URL de callback')
                    ->helperText('Cole esta URL no painel da CajuPay, nos eventos pix.payment.paid, pix.payment.refunded, payout.paid e payout.failed.')
                    ->formatStateUsing(fn () => static::callbackUrl())
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn ($record) => $record?->gateway_name === 'CajuPay')
                    ->suffixAction(
                        Forms\Components\Actions\Action::make('copyCallback')
                            ->icon('heroicon-o-clipboard')
                            ->tooltip('Copiar')
                            ->action(function ($livewire) {
                                $url = static::callbackUrl();
                                $livewire->js('window.navigator.clipboard.writeText(' . json_encode($url) . ')');
                                Notification::make()->title('URL copiada')->body($url)->success()->send();
                            })
                    ),
                Forms\Components\TextInput::make('gateway_name')
                    ->label('Gateway')
                    ->required()
                    ->disabled()
                    ->maxLength(255),
                Forms\Components\TextInput::make('position')
                    ->label('Ordem')
                    ->required()
                    ->numeric()
                    ->default(100),
                Forms\Components\TextInput::make('gateway_id')
                    ->label(fn ($record) => $record?->gateway_name === 'CajuPay' ? 'Chave da API' : 'ID do cliente')
                    ->helperText(fn ($record) => $record?->gateway_name === 'CajuPay' ? 'X-API-Key. Fica só no servidor.' : null)
                    ->required()
                    ->maxLength(512),
                Forms\Components\TextInput::make('gateway_secret')
                    ->label(fn ($record) => $record?->gateway_name === 'CajuPay' ? 'Segredo da API' : 'Segredo do cliente')
                    ->helperText(fn ($record) => $record?->gateway_name === 'CajuPay' ? 'X-API-Secret. Não é enviado ao navegador.' : null)
                    ->password()
                    ->revealable()
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn ($record) => blank($record?->gateway_secret))
                    ->maxLength(512),
                Forms\Components\TextInput::make('webhook_secret')
                    ->label('Segredo do webhook')
                    ->helperText('signing_secret (cwhsec) mostrado uma vez ao criar o webhook na CajuPay.')
                    ->password()
                    ->revealable()
                    ->visible(fn ($record) => $record?->gateway_name === 'CajuPay')
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn ($record) => $record?->gateway_name === 'CajuPay' && blank($record?->webhook_secret))
                    ->maxLength(512),
                Forms\Components\Toggle::make('is_active')
                    ->label('Ativo')
                    ->required(),
                \App\Services\TwoFactorGuard::field(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(
                Gateway::query()
                    ->where('show_admin', '1')
                    ->orderBy('position', 'asc')
            )
            ->columns([
                Tables\Columns\TextColumn::make('gateway_name')
                    ->label('Gateway')
                    ->searchable(),
                Tables\Columns\TextColumn::make('gateway_id')
                    ->label('ID do cliente')
                    ->searchable(),
                Tables\Columns\TextColumn::make('gateway_secret')
                    ->label('Segredo do cliente')
                    ->hidden()
                    ->searchable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Ativo')
                    ->disabled(fn () => auth()->user() instanceof \App\Models\User && auth()->user()->hasTwoFactorEnabled())
                    ->tooltip(fn () => auth()->user() instanceof \App\Models\User && auth()->user()->hasTwoFactorEnabled()
                        ? 'Com o 2FA ativo, altere pelo botão Editar.'
                        : null)
                    ->beforeStateUpdated(function () {
                        if (auth()->user() instanceof \App\Models\User && auth()->user()->hasTwoFactorEnabled()) {
                            \Filament\Notifications\Notification::make()
                                ->title('Com o 2FA ativo, altere o gateway pelo botão Editar.')
                                ->danger()
                                ->send();

                            throw new \Filament\Support\Exceptions\Halt();
                        }
                    }),
                Tables\Columns\TextColumn::make('position')
                    ->label('Ordem')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Atualizado em')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGateways::route('/'),
            'edit' => Pages\EditGateway::route('/{record}/edit'),
        ];
    }

    public static function callbackUrl(): string
    {
        $base = \App\Models\Config::query()->value('websiteurl');

        if (!is_string($base) || !str_starts_with($base, 'http')) {
            $base = rtrim((string) config('app.url'), '/');
        }

        return rtrim($base, '/') . '/gateway/cajupay';
    }
}
