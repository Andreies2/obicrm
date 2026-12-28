<?php

namespace Modules\Billing\Filament\Resources\BankPaymentResource\Pages;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Modules\Billing\Filament\Resources\BankPaymentResource;
class EditBankPayment extends EditRecord { protected static string $resource = BankPaymentResource::class; protected function getHeaderActions(): array { return [Actions\DeleteAction::make()]; } protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
