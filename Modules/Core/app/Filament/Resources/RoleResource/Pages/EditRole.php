<?php

namespace Modules\Core\Filament\Resources\RoleResource\Pages;

use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Modules\Core\Filament\Resources\RoleResource;
use Spatie\Permission\Models\Permission;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return array(
            Actions\Action::make('grant_all_admin')
                ->label('Выдать все права (Администратор)')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->action(function (): void {
                    $defaults = RoleResource::fullAdminDefaults();
                    $this->record->forceFill($defaults)->save();
                    $this->record->syncPermissions(Permission::all());
                    $this->fillForm();
                    Notification::make()->title('Роли выданы все права доступа по умолчанию')->success()->send();
                }),

            Actions\DeleteAction::make()
                ->visible(fn () => ! in_array($this->record->name, array('super_admin', 'Администратор'), true)),
        );
    }

    protected function afterSave(): void
    {
        if (in_array($this->record->name, array('Администратор', 'super_admin'), true)) {
            $this->record->syncPermissions(Permission::all());
        }
    }
}