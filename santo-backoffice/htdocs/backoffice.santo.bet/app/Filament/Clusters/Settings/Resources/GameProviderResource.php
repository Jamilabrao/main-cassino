<?php

// dev

namespace App\Filament\Clusters\Settings\Resources;

use App\Filament\Clusters\Settings;
use App\Filament\Clusters\Settings\Resources\GameProviderResource\Pages;
use App\Models\Config;
use App\Models\GameProvider;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;

class GameProviderResource extends Resource
{
    protected static function getResourcePolicy()
    {
        return \App\Policies\GameProviderPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['SuperAdmin', 'Dev']);
    }

    protected static ?string $cluster = Settings::class;

    protected static ?string $model = GameProvider::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationLabel = 'Provedores';

    protected static ?string $modelLabel = 'Provedores';

    protected static ?int $navigationSort = 14;

    protected static ?string $navigationGroup = 'Credenciais';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('callback_url')
                    ->label('URL de callback')
                    ->helperText('Cole esta URL na configuração da Playfivers.')
                    ->formatStateUsing(fn () => static::playfiversCallbackUrl())
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn ($record) => $record?->provider_name === 'FIVERS')
                    ->suffixAction(
                        Forms\Components\Actions\Action::make('copyCallback')
                            ->icon('heroicon-o-clipboard')
                            ->tooltip('Copiar')
                            ->action(function ($livewire) {
                                $url = static::playfiversCallbackUrl();
                                $livewire->js('window.navigator.clipboard.writeText(' . json_encode($url) . ')');

                                Notification::make()
                                    ->title('URL copiada')
                                    ->body($url)
                                    ->success()
                                    ->send();
                            })
                    ),
                Forms\Components\TextInput::make('provider_name')
                    ->label('Nome')
                    ->disabled()
                    ->maxLength(255),
                Forms\Components\TextInput::make('agent_code')
                    ->label('Código do agente')
                    ->helperText('Na Playfivers, é o agent_code enviado no webhook de transação.')
                    ->maxLength(255),
                Forms\Components\TextInput::make('agent_token')
                    ->label('Token do agente')
                    ->helperText('Na Playfivers, é o agentToken usado para abrir o jogo.')
                    ->password()
                    ->revealable()
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn ($record) => blank($record?->agent_token))
                    ->maxLength(255),
                Forms\Components\TextInput::make('agent_secret')
                    ->label('Chave secreta')
                    ->helperText('Na Playfivers, é a secretKey. O webhook de aposta só é aceito se ela coincidir.')
                    ->password()
                    ->revealable()
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn ($record) => blank($record?->agent_secret))
                    ->maxLength(255),
                Forms\Components\Toggle::make('is_active')
                    ->label('Ativo')
                    ->required(),
                \App\Services\TwoFactorGuard::field(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description('Callback da Playfivers: ' . static::playfiversCallbackUrl())
            ->columns([
                Tables\Columns\TextColumn::make('provider_name')
                    ->label('Nome')
                    ->searchable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Ativo')
                    ->disabled(fn () => auth()->user() instanceof \App\Models\User && auth()->user()->hasTwoFactorEnabled())
                    ->tooltip(fn () => auth()->user() instanceof \App\Models\User && auth()->user()->hasTwoFactorEnabled()
                        ? 'Com o 2FA ativo, altere pelo botão Editar.'
                        : 'Liga ou desliga este provedor.')
                    ->beforeStateUpdated(function () {
                        if (auth()->user() instanceof \App\Models\User && auth()->user()->hasTwoFactorEnabled()) {
                            Notification::make()
                                ->title('Com o 2FA ativo, altere o provedor pelo botão Editar.')
                                ->danger()
                                ->send();

                            throw new \Filament\Support\Exceptions\Halt();
                        }
                    })
                    ->afterStateUpdated(function ($record, $state) {
                        Notification::make()
                            ->title($state ? 'Provedor ligado' : 'Provedor desligado')
                            ->body($record->provider_name)
                            ->success()
                            ->send();
                    }),
                Tables\Columns\TextColumn::make('callback_url')
                    ->label('URL de callback')
                    ->getStateUsing(fn ($record) => $record->provider_name === 'FIVERS' ? static::playfiversCallbackUrl() : null)
                    ->placeholder('—')
                    ->copyable()
                    ->copyMessage('URL copiada')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('agent_code')
                    ->label('Código do agente')
                    ->searchable(),
                Tables\Columns\IconColumn::make('agent_token')
                    ->label('Token')
                    ->boolean()
                    ->getStateUsing(fn ($record) => filled($record->agent_token)),
                Tables\Columns\IconColumn::make('agent_secret')
                    ->label('Segredo')
                    ->boolean()
                    ->getStateUsing(fn ($record) => filled($record->agent_secret)),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime('d/m/y H:i:s')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\Action::make('sync_games')
                    ->label('Baixar jogos')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn ($record) => $record->provider_name === 'FIVERS')
                    ->modalHeading('Baixar jogos da Playfivers')
                    ->modalDescription('A listagem é gravada no banco. Jogos que já existem são atualizados. Categorias novas entram desligadas, para você ativar só as que quiser mostrar.')
                    ->modalSubmitActionLabel('Baixar')
                    ->form([
                        \App\Services\TwoFactorGuard::field(),
                    ])
                    ->action(function (array $data) {
                        if (!\App\Services\TwoFactorGuard::authorize($data['two_factor_code'] ?? null)) {
                            throw ValidationException::withMessages([
                                'two_factor_code' => 'Código 2FA inválido.',
                            ]);
                        }

                        $result = app(\App\Services\PlayfiversCatalog::class)->sync();

                        Notification::make()
                            ->title($result['games'] . ' jogos gravados')
                            ->body($result['categories'] . ' categorias novas foram criadas desligadas.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function playfiversCallbackUrl(): string
    {
        $base = Config::query()->value('websiteurl');

        if (!is_string($base) || !str_starts_with($base, 'http')) {
            $base = rtrim((string) config('app.url'), '/');
        }

        return rtrim($base, '/') . '/gold_api';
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
            'index' => Pages\ListGameProviders::route('/'),
            'edit' => Pages\EditGameProvider::route('/{record}/edit'),
        ];
    }
}
