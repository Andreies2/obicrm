<?php

namespace Modules\Core\Filament\Resources\RoleResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Core\Filament\Resources\RoleResource;
use Spatie\Permission\Models\Permission;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected function afterCreate(): void
    {
        if (in_array($this->record->name, array('Администратор', 'super_admin'), true)) {
            $defaults = RoleResource::fullAdminDefaults();
            $this->record->forceFill($defaults)->save();
            $this->record->syncPermissions(Permission::all());
        }
    }
}