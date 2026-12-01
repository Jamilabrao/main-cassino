<?php

namespace App\Filament\Pages;

use App\Models\AffiliateApproval;
use App\Models\Config;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;

class RequestAccess extends Page implements HasForms, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms;

    protected static ?string $slug = 'request-access';

    protected static ?string $title = 'Solicitar Acesso ao Painel';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $layout = 'filament-panels::components.layout.simple';
    protected static string $view = 'filament.pages.request-access';

    public string $status = '';
    public ?array $data = [];

    public function mount()
    {
        if (auth()->user()->affiliate) {
            return redirect()->route('filament.app.pages.dashboard');
        }

        $this->form->fill();
    }

    public function boot ()
    {
        $user = auth()->user();

        $pendingRequest = AffiliateApproval::where('user_id', $user->id)
            ->where('status', 'pending')
            ->exists();
        $rejectRequests = AffiliateApproval::where('user_id', $user->id)
            ->where('status', 'rejected')
            ->count();

        if ($rejectRequests >= 3) {
            $this->status = 'rejected';
        }
        else if ($pendingRequest) {
            $this->status = 'pending';
        }
        else {
            $this->status = 'non-affiliate';
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('cpf')
                    ->visible(fn () => !auth()->user()->cpf)
                    ->label('CPF')
                    ->required()
                    ->mask('999.999.999-99')
                    ->rules(['cpf', 'unique:users,cpf'])
                    ->mutateStateForValidationUsing(fn ($state) => str_replace(['.', '-'], '', $state))
                    ->validationMessages([
                        'cpf' => 'Digite um CPF válido.',
                        'unique' => 'CPF já cadastrado.',
                    ])
                    ->helperText('Informe seu CPF para participar do programa.')
            ])
            ->statePath('data');
    }

    public function submit (): void
    {
        $data = $this->form->getState();
        $config = Config::first();
        $user = auth()->user();

        if (!$user->cpf) {
            $user->cpf = str_replace(['.', '-'], '', $data['cpf']);
            $user->save();
        }

        if ($config->affiliate_auto) {
            $user->affiliate = true;
            $user->save();
        }
        else {
            AffiliateApproval::create([
                'user_id'    => $user->id,
                'user_email' => $user->email,
                'user_cpf'   => $user->cpf,
                'user_ddi'   => $user->ddi,
                'user_phone' => $user->phone,
                'status'     => 'pending'
            ]);
        }
        $this->status = 'requested';
    }

    public function hasLogo(): bool
    {
        return true;
    }
}
