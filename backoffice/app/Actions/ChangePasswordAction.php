<?php

namespace App\Actions;

use App\Models\AuditLog;
use Filament\Notifications\Notification;
use Filament\Forms;
use Filament\Actions\Action;
use Filament\Support\Enums\Alignment;
use Illuminate\Support\Facades\Hash;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class ChangePasswordAction
{

    public static function make(): Action
    {
        return Action::make('change_password')
            ->label('Alterar senha')
            ->icon('heroicon-o-key')
            ->color('success')

            ->modalIcon('heroicon-o-key')
            ->modalHeading(fn($record) => new HtmlString("Alterar senha de<br> {$record->email}"))
            ->modalSubmitActionLabel('Alterar')
            ->modalAlignment(Alignment::Center)
            ->modalWidth(MaxWidth::Large)

            ->form([
                Forms\Components\TextInput::make('password')
                    ->label('Senha:')
                    ->password()
                    ->revealable()
                    ->required()
                    ->dehydrateStateUsing(fn($state) => Hash::make($state))
                    ->dehydrated()
                    ->prefixAction(
                        \Filament\Forms\Components\Actions\Action::make('generate')
                            ->icon('uni-redo')
                            ->label('gerar')
                            ->color('success')
                            ->action(fn($state, $set) => $set('password', Str::random(11)))
                    ),
            ])
            ->action(function ($record, $data): void {
                try {
                    $record->password = $data['password'];
                    $record->save();

                    AuditLog::create([
                        'user_id' => auth()->user()->id,
                        'user_email' => auth()->user()->email,
                        'user_modified' => $record->email,
                        'message' => 'password changed',
                        'type' => 'admin',
                    ]);


                    Notification::make()
                        ->title('Senha alterada com sucesso')
                        ->success()
                        ->send();
                } catch (\Exception $e) {
                    Notification::make()
                        ->title('Ocorreu um erro ao alterar a senha')
                        ->body('Tente novamente.')
                        ->danger()
                        ->send();
                }
            });;
    }
}
