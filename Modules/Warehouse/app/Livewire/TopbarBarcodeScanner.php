<?php

namespace Modules\Warehouse\Livewire;

use Filament\Notifications\Notification;
use Livewire\Component;
use Modules\Warehouse\Filament\Resources\ProductResource;
use Modules\Warehouse\Services\BarcodeScannerService;

class TopbarBarcodeScanner extends Component
{
    public bool $modalOpen = false;
    public bool $createMode = false;
    public string $scannedCode = '';
    public ?array $result = null;

    public string $newName = '';
    public string $newUnit = 'шт';
    public float $newPurchasePrice = 0;
    public float $newPrice = 0;
    public bool $createSerial = true;

    public function handleScan(string $rawCode): void
    {
        $res = BarcodeScannerService::lookup($rawCode);
        if ($res['code'] === '') {
            return;
        }

        $this->scannedCode = $res['code'];
        $this->result = $res;
        $this->createMode = ! $res['found'];
        $this->newName = '';
        $this->modalOpen = true;
    }

    public function closeModal(): void
    {
        $this->modalOpen = false;
        $this->createMode = false;
        $this->result = null;
    }

    public function saveNewProduct()
    {
        if (trim($this->newName) === '') {
            Notification::make()->title('Укажите наименование позиции')->danger()->send();
            return;
        }

        $product = BarcodeScannerService::quickCreateProduct(array(
            'sku' => $this->scannedCode,
            'name' => $this->newName,
            'unit' => $this->newUnit,
            'purchase_price' => $this->newPurchasePrice,
            'price' => $this->newPrice,
            'create_serial' => $this->createSerial,
        ));

        $this->modalOpen = false;
        Notification::make()
            ->title('Позиция добавлена на склад')
            ->body("{$product->name} (Код: {$product->sku})")
            ->success()
            ->send();

        return redirect(ProductResource::getUrl('edit', array('record' => $product->id)));
    }

    public function render()
    {
        return view('warehouse::livewire.topbar-barcode-scanner');
    }
}