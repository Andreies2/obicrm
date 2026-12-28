<?php

namespace Modules\Billing\Filament\Resources\GlonasssoftSubscriptionResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Billing\Filament\Resources\GlonasssoftSubscriptionResource;
class EditGlonasssoftSubscription extends EditRecord { protected static string $resource = GlonasssoftSubscriptionResource::class; protected function getHeaderActions(): array { return array(Actions\DeleteAction::make()); } }
