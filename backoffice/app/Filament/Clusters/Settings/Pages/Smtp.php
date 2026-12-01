<?php

namespace App\Filament\Clusters\Settings\Pages;

use App\Filament\Clusters\Settings;
use Filament\Pages\Page;
use App\Models\SmtpCredential;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Components\Actions\Action;

class Smtp extends Page
{
    protected static ?string $cluster = Settings::class;

    protected static string $view = 'filament.clusters.settings.pages.smtp';

    protected static function getResourcePolicy()
    {
        return \App\Policies\SmtpPolicy::class;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasAnyRole(['Admin', 'SuperAdmin', 'Dev']);
    }

    protected static ?string $navigationIcon = 'uni-envelope-edit-o';

    protected static ?string $navigationLabel = 'E-mail';

    protected static ?string $title = 'Configurações de e-mail';

    protected static ?int $navigationSort = 17;

    protected static ?string $navigationGroup = 'Configurações';

    public ?array $data = [];
    public SmtpCredential $smtpCredential;

    public function mount(): void
    {
        $this->smtpCredential = SmtpCredential::first();
        $this->form->fill($this->smtpCredential->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([

                Section::make("Configurações de e-mail")
                    ->icon('heroicon-o-envelope')
                    ->schema([
                        TextInput::make('username')
                            ->label('Usuário SMTP')
                            ->disabled()
                            ->prefixIcon('uni-user-circle-o')
                            ->maxLength(191),
                        TextInput::make('password')
                            ->label('Senha SMTP')
                            ->prefixIcon('uni-key-skeleton-alt-o')
                            ->disabled()
                            ->password(),
                        TextInput::make('from_name')
                            ->label('Nome do remetente')
                            ->prefixIcon('uni-user-o')
                            ->maxLength(50),
                        TextInput::make('from_address')
                            ->label('E-mail do remetente')
                            ->disabled()
                            ->prefixIcon('uni-envelope-edit-o')
                            ->maxLength(50),
                    ])->columns(2),

                Section::make("Servidor SMTP")
                    ->icon('uni-server-connection-o')
                    ->schema([
                        TextInput::make('host')
                            ->label('Servidor')
                            ->disabled()
                            ->prefixIcon('uni-link-alt-o')
                            ->maxLength(191),
                        TextInput::make('port')
                            ->label('Porta')
                            ->disabled()
                            ->numeric(),
                        Select::make('encryption')
                            ->label('Criptografia')
                            ->disabled()
                            ->prefixIcon('uni-keyhole-circle-o')
                            ->options([
                                'tls' => "TLS",
                                'ssl' => "SSL"
                            ]),
                    ])->columns(3),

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

            if (!auth()->user()->hasAnyRole(['SuperAdmin', 'Dev'])) {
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

            $smtpCredential = SmtpCredential::first();

            if (!empty($smtpCredential)) {

                if ($smtpCredential->update($this->data)) {

                    Notification::make()
                        ->title('Dados alterados')
                        ->body('Dados alterados com sucesso!')
                        ->success()
                        ->send();
                }
            }
        } catch (\Exception $e) {
            Notification::make()
                ->title('Erro ao alterar os dados!')
                ->body('Erro ao alterar os dados!')
                ->danger()
                ->send();
        }
    }
}
