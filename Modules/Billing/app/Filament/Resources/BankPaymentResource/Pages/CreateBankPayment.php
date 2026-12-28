<?php

namespace Modules\Billing\Filament\Resources\BankPaymentResource\Pages;
use Filament\Resources\Pages\CreateRecord;
use Modules\Billing\Filament\Resources\BankPaymentResource;
class CreateBankPayment extends CreateRecord { protected static string $resource = BankPaymentResource::class; protected function getRedirectUrl(): string { return $this->getResource()::getUrl('index'); } }
