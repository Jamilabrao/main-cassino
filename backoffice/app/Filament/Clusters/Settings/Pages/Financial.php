<?php

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Clusters\Settings;
use App\Models\Config;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Components\Actions\Action;

class Financial extends Page
{
    protected static ?string $navigationIcon = 'uni-money-bill-stack-o';

    protected static string $view = 'filament.clusters.settings.pages.financial';

    protected static ?string $cluster = Settings::class;

    protected static ?string $navigationLabel = 'Financeiro';

    protected static ?string $title = 'Financeiro';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationGroup = 'Configurações';

    public ?array $data = [];
    public Config $config;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    public function mount(): void
    {
        $this->config = Config::first();
        $this->form->fill($this->config->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([

                Section::make("Financeiro")
                    ->icon('uni-money-bill-stack-o')
                    ->schema([
                        TextInput::make('minimodeposit')
                            ->prefix('$')
                            ->label('Depósito mínimo')
                            ->numeric()
                            ->maxLength(191),
                        TextInput::make('minimosaque')
                            ->prefix('$')
                            ->label('Saque mínimo')
                            ->numeric()
                            ->maxLength(191),
                        TextInput::make('base_rollover')
                            ->prefix('x')
                            ->minValue(0)
                            ->label('Base de rollover')
                            ->numeric(),
                        TextInput::make('maxsaque')
                            ->prefix('$')
                            ->label('Saque máximo')
                            ->numeric()
                            ->maxLength(191),
                        Toggle::make('activate_bonus')
                            ->label('Bônus do primeiro depósito')
                            ->inline(),
                        Toggle::make('tax_active')
                            ->label('Taxa de saque')
                            ->inline(),
                        TextInput::make('rollover')
                            ->prefix('x')
                            ->minValue(0)
                            ->label('Rollover Bônus')
                            ->numeric()
                            ->maxLength(191),
                        TextInput::make('tax_withdraw')
                            ->prefix('%')
                            ->label('Taxa de saque')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->maxLength(191),
                        TextInput::make('bonus_percentage')
                            ->prefix('%')
                            ->label('Bônus do primeiro depósito')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(200),
                        TextInput::make('daily_limit_whitdrawal	')
                            ->label('Limite diário de saque')
                            ->prefixIcon('heroicon-o-banknotes')
                            ->minValue(0)
                            ->numeric(),
                    ])->columns(2),

                Section::make("Saque automático")
                    ->icon('uni-money-bill-stack-o')
                    ->schema([
                        TextInput::make('maxauto_withdraw')
                            ->prefix('$')
                            ->label('Valor máximo')
                            ->numeric()
                            ->maxLength(191),
                        TextInput::make('daily_max_auto_withdraw')
                            ->prefix('$')
                            ->label('Limite diário de aprovação')
                            ->numeric()
                            ->maxLength(191),
                        Toggle::make('auto_withdraw')
                            ->label('Ativar')
                            ->inline(false)
                    ])->columns(3),

                Section::make("Gestão de risco")
                    ->icon('uni-money-bill-stack-o')
                    ->schema([
                        TextInput::make('max_risk')
                            ->prefix('$')
                            ->label('Limite de risco')
                            ->numeric()
                            ->maxLength(191),
                        Toggle::make('manage_risk')
                            ->label('Ativar')
                            ->inline(false)
                    ])->columns(2),

                    \App\Services\TwoFactorGuard::field(),

            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label('Salvar')
                ->action(fn() => $this->submit())
                ->submit('submit'),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data;
    }

    public function submit(): void
    {
        try {

            if (!auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev'])) {
                Notification::make()
                    ->title('Atenção')
                    ->body('Você não tem permissão para alterar estes campos.')
                    ->danger()
                    ->send();
                return;
            }

            if (env('APP_DEMO')) {
                Notification::make()
                    ->title('Atenção')
                    ->body('Esta alteração não pode ser feita na versão de demonstração.')
                    ->danger()
                    ->send();
                return;
            }

            if (!\App\Services\TwoFactorGuard::consume($this->data)) {
                return;
            }

            $config = Config::first();

            if (!empty($config)) {

                if ($config->update($this->data)) {

                    Notification::make()
                        ->title('Dados alterados')
                        ->body('Dados alterados com sucesso!')
                        ->success()
                        ->send();
                }
            }
        } catch (Halt $exception) {
            Notification::make()
                ->title('Erro ao alterar os dados!')
                ->body('Erro ao alterar os dados!')
                ->danger()
                ->send();
        }
    }
}
