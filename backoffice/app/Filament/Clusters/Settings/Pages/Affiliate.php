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

class Affiliate extends Page
{
    protected static ?string $navigationIcon = 'uni-users-alt-o';

    protected static string $view = 'filament.clusters.settings.pages.affiliate';

    protected static ?string $cluster = Settings::class;

    protected static ?string $navigationLabel = 'Afiliado';

    protected static ?string $title = 'Afiliado';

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

                Section::make("Afiliados")
                    ->icon('uni-users-alt-o')
                    ->description('Configurações de cadastro')
                    ->schema([
                        TextInput::make('cpa_value')
                            ->prefix('$')
                            ->label('CPA')
                            ->minValue(0)
                            ->numeric()
                            ->maxLength(191)
                            ->hintIcon(
                                'heroicon-m-question-mark-circle',
                                tooltip: 'Commission for the first deposit of each user that the affiliate brings.'
                            )
                            ->hintColor('warning'),
                        TextInput::make('cpa_min')
                            ->prefix('$')
                            ->label('Valor base')
                            ->numeric()
                            ->maxLength(191)
                            ->hintIcon(
                                'heroicon-m-question-mark-circle',
                                tooltip: 'The minimum deposit amount for the affiliate to receive the CPA.'
                            )
                            ->hintColor('warning'),
                        TextInput::make('cpa_chance')
                            ->prefix('%')
                            ->label('Chance de CPA')
                            ->minValue(0)
                            ->maxValue(100)
                            ->hintIcon(
                                'heroicon-m-question-mark-circle',
                                tooltip: 'Chance de o afiliado ser comissionado. Para comissionar sempre, defina 100.'
                            )
                            ->hintColor('warning')
                            ->numeric(),
                        TextInput::make('ngr_percent')
                            ->prefix('%')
                            ->label('Revenue share')
                            ->minValue(5)
                            ->maxValue(100)
                            ->hintIcon(
                                'heroicon-m-question-mark-circle',
                                tooltip: 'Percentual de participação no lucro ou na perda da pessoa indicada.'
                            )
                            ->hintColor('warning')
                            ->numeric(),
                        TextInput::make('rev_fake')
                            ->prefix('%')
                            ->label('Revenue share simulado')
                            ->minValue(0)
                            ->maxValue(100)
                            ->hintIcon(
                                'heroicon-m-question-mark-circle',
                                tooltip: 'Este valor será somado ao revenue share real.'
                            )
                            ->hintColor('warning')
                            ->numeric(),
                        TextInput::make('sub_percent')
                            ->prefix('%')
                            ->label('Comissão de subafiliado')
                            ->minValue(0)
                            ->maxValue(100)
                            ->hintIcon(
                                'heroicon-m-question-mark-circle',
                                tooltip: 'Percentual que o afiliado recebe com base no ganho ou na perda do subafiliado.'
                            )
                            ->hintColor('warning')
                            ->numeric(),
                        Toggle::make('affiliate_auto')
                            ->label('Aprovação automática')
                            ->hint('Learn more')
                            ->hintIcon(
                                'heroicon-m-question-mark-circle',
                                tooltip: 'By enabling this option, access requests for the affiliate plan will be automatically approved..'
                            )
                            ->hintColor('warning')
                    ])->columns(3),

                Section::make("Financeiro (afiliado)")
                    ->icon('uni-users-alt-o')
                    ->schema([
                        TextInput::make('w_min_affiliate')
                            ->prefix('$')
                            ->label('Saque mínimo')
                            ->minValue(0)
                            ->numeric()
                            ->maxLength(191),
                        TextInput::make('w_max_affiliate')
                            ->prefix('$')
                            ->label('Saque máximo')
                            ->minValue(0)
                            ->numeric()
                            ->maxLength(191),
                        TextInput::make('dl_affiliate')
                            ->prefixIcon('heroicon-o-banknotes')
                            ->label('Limite diário de saque')
                            ->minValue(0)
                            ->maxValue(100),
                    ])->columns(3),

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
