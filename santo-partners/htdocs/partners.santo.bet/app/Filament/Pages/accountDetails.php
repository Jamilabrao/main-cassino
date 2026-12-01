<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Policies\SecurityPolicy;
use Filament\Pages\Page;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Split;



class accountDetails extends Page
{
    protected static ?string $navigationIcon = 'uni-user-circle-o';

    protected static string $view = 'filament.pages.account-details';

    protected static ?string $navigationLabel = 'Conta';

    protected static ?string $title = 'Conta';

    protected static ?int $navigationSort = 4;

    protected static function getResourcePolicy()
    {
        return SecurityPolicy::class;
    }

    public ?array $data = [];
    public User $user;

    public function mount(): void
    {
        $this->user = auth()->user();
        $this->form->fill($this->user->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Split::make([
                    Section::make('Detalhes da Conta')
                        ->schema([

                            TextInput::make('name')
                                ->prefixIcon('uni-user-circle-o')
                                ->label('Nome')
                                ->disabled(),
                            TextInput::make('username')
                                ->prefixIcon('uni-user-circle-o')
                                ->label('Usuário')
                                ->disabled(),
                            TextInput::make('email')
                                ->prefixIcon('heroicon-o-envelope')
                                ->label('E-mail')
                                ->email()
                                ->disabled(),
                            TextInput::make('phone')
                                ->prefixIcon('uni-phone-volume-o')
                                ->label('Telefone')
                                ->mask('(99) 99999-9999')
                                ->default('phone')
                                ->disabled()
                                ->tel(),
                            TextInput::make('revenue_total')
                                ->prefixIcon('uni-percentage-o')
                                ->label('RevShare')
                                ->disabled(),
                            TextInput::make('value_cpa')
                                ->prefix('R$')
                                ->label('CPA')
                                ->disabled()

                        ])->columns(1),

                    Section::make('Método de Recebimento')
                        ->schema([
                            Select::make('')
                                ->options([
                                    'pix' => 'PIX',
                                ])
                                ->label('Forma de Pagamento')
                                ->default('pix')
                                ->selectablePlaceholder(false)
                                ->disabled(),

                            TextInput::make('name')
                                ->prefixIcon('uni-user-circle-o')
                                ->label('Nome')
                                ->disabled(),

                            Split::make([
                                Select::make('')
                                    ->options([
                                        'cpf' => 'CPF',
                                    ])
                                    ->label('Tipo:')
                                    ->default('cpf')
                                    ->selectablePlaceholder(false)
                                    ->disabled(),

                                TextInput::make('cpf')
                                    ->label('Chave:')
                                    ->mask('999.999.999-99')
                                    ->numeric()
                                    ->disabled(),
                            ])->columns('2')

                        ])
                ])->from('md')


            ])->columns(1)
            ->statePath('data');
    }
}
