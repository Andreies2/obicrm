<?php

namespace Modules\Orders\Filament\Portal\Resources\PortalOrderResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;
use Modules\Orders\Filament\Portal\Resources\PortalOrderResource;
use Modules\Orders\Models\Order;

class CreatePortalOrder extends CreateRecord
{
    protected static string $resource = PortalOrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['company_id'] = Auth::user()->company_id;
        $data['created_by_user_id'] = Auth::id();
        $data['source'] = 'portal';
        $data['status'] = 'new';
        $data['number'] = 'З-' . now()->format('Y') . '-' . str_pad((string) (Order::max('id') + 1), 5, '0', STR_PAD_LEFT);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}