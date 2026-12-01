<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Actions\ChangeUserBalanceAction;
use App\Actions\ChangePasswordAction;
use App\Actions\ChangeUserBonusAction;
use App\Actions\ToggleDemoUserAction;
use App\Actions\ToggleAffiliateUserAction;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Widgets\UserInfosWidget;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;
use Filament\Support\Enums\IconPosition;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    public function getBreadcrumbs(): array
    {
        return [
            UserResource::getUrl('index') => UserResource::getTitleCasePluralModelLabel(),
            UserResource::getUrl('edit', [$this->record]) => '#' . $this->record->id,
            '' => 'Editar',
        ];
    }

    public function getHeading(): string|Htmlable
    {
        return new HtmlString(Blade::render(
            "
        <div style='display:flex;align-items:center;flex-wrap:wrap;gap:0.7rem'>
            <x-heroicon-m-user style='width:1.8rem;margin-top:6px' /> " .
                $this->record->email .
                ($this->record->user_demo ? "<x-filament::badge color='info'>USUÁRIO DEMO</x-filament::badge>" : '') .
                ($this->record->deleted_at ? "<x-filament::badge color='danger'>EXCLUÍDO</x-filament::badge>" : '') .
                ($this->record->banned ? "<x-filament::badge color='danger'>BANIDO</x-filament::badge>" : '') .
                ($this->record->affiliate ? "<x-filament::badge color='success'>AFILIADO</x-filament::badge>" : '') .
                ($this->panelBadge() ? "<x-filament::badge color='info'>" . $this->panelBadge() . "</x-filament::badge>" : '') .
                "</div>"
        ));
    }

    public function getSubheading(): string|Htmlable|null
    {
        if (!$this->record->invitedBy) return null;
        return new HtmlString('<span style="font-size:1rem;opacity:0.7">' .
            'Convidado por: ' . $this->record->invitedBy->email .
            '</span>');
    }

    protected function getHeaderWidgets(): array
    {
        return [
            UserInfosWidget::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ChangeUserBalanceAction::make()
                ->size('sm'),
            ChangeUserBonusAction::make()
                ->size('sm'),

            Actions\ActionGroup::make([
                Actions\ActionGroup::make([
                    ToggleDemoUserAction::make(),
                    ToggleAffiliateUserAction::make(),
                    ChangePasswordAction::make(),
                ])->dropdown(false),

                Actions\Action::make('ban')
                    ->label(fn($record) => $record->banned ? 'Desbanir usuário' : 'Banir usuário')
                    ->icon('uni-ban-o')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function () {
                        $this->record->banned = $this->record->banned == 1 ? 0 : 1;
                        $this->record->save();

                        Notification::make()
                            ->success()
                            ->title(fn() => 'O usuário foi ' . ($this->record->banned ? 'banido ' : 'desbanido'))
                            ->send();
                    }),

                Actions\Action::make('delete-user')
                    ->label('Excluir usuário')
                    ->icon('uni-user-times-o')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function () {
                        $this->record->deleted_at = now();
                        $this->record->save();
                        Notification::make()
                            ->success()
                            ->title('Usuário excluído com sucesso!')
                            ->send();
                        $this->redirect(UserResource::getUrl('index'));
                    }),
            ])
                ->label('Opções')
                ->hiddenLabel()
                ->color('Gray')
                ->iconPosition(IconPosition::After)
                ->button()
                ->dropdownWidth('user-dropdown'),
        ];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Usuário atualizado';
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['panel_role'] = UserResource::highestPanelRole($this->record);

        return $data;
    }

    protected function afterSave(): void
    {
        if (!auth()->user()?->hasAnyRole(['SuperAdmin', 'Dev'])) {
            return;
        }

        $selected = $this->data['panel_role'] ?? null;
        $allowed = ['none', 'Support', 'Admin', 'SuperAdmin'];

        if (auth()->user()->hasRole('Dev')) {
            $allowed[] = 'Dev';
        }

        if (!in_array($selected, $allowed, true)) {
            return;
        }

        $target = User::query()->find($this->record->id);

        if (!$target) {
            return;
        }

        if ($target->hasRole('Dev') && !auth()->user()->hasRole('Dev')) {
            return;
        }

        if ($target->id === auth()->id() && $selected === 'none') {
            Notification::make()
                ->title('O seu acesso ao painel foi mantido')
                ->body('Você não pode remover o seu próprio acesso.')
                ->warning()
                ->send();

            return;
        }

        $panelRoles = ['Support', 'Admin', 'SuperAdmin', 'Dev'];
        $keep = array_values(array_diff($target->getRoleNames()->all(), $panelRoles));

        if ($selected !== 'none') {
            $keep[] = $selected;
        }

        $target->syncRoles($keep);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function panelBadge(): ?string
    {
        return UserResource::panelRoleLabel(UserResource::highestPanelRole($this->record));
    }
}
