<?php
namespace Modules\Analytics\Filament\Resources\DashboardWidgetResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Analytics\Filament\Resources\DashboardWidgetResource;
class EditDashboardWidget extends EditRecord { protected static string $resource = DashboardWidgetResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
