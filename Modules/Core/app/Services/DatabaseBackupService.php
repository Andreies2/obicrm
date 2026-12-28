<?php

namespace Modules\Warehouse\Services;

use Modules\Fleet\Filament\Resources\VehicleResource;
use Modules\Fleet\Models\Vehicle;
use Modules\Orders\Filament\Resources\OrderResource;
use Modules\Orders\Models\Order;
use Modules\Warehouse\Filament\Resources\ProductResource;
use Modules\Warehouse\Filament\Resources\ProductSerialResource;
use Modules\Warehouse\Models\Product;
use Modules\Warehouse\Models\ProductSerial;
use Modules\Warehouse\Models\Warehouse;

class BarcodeScannerService
{
    public static function normalizeScan(string $raw): string
    {
        $code = trim($raw);
        if ($code === '') {
            return '';
        }

        // Если сканер считал латинский штрихкод при русской раскладке клавиатуры — конвертируем в QWERTY
        $ru = array('й','ц','у','к','е','н','г','ш','щ','з','х','ъ','ф','ы','в','а','п','р','о','л','д','ж','э','я','ч','с','м','и','т','ь','б','ю','Й','Ц','У','К','Е','Н','Г','Ш','Щ','З','Х','Ъ','Ф','Ы','В','А','П','Р','О','Л','Д','Ж','Э','Я','Ч','С','М','И','Т','Ь','Б','Ю');
        $en = array('q','w','e','r','t','y','u','i','o','p','[',']','a','s','d','f','g','h','j','k','l',';','\'','z','x','c','v','b','n','m',',','.','Q','W','E','R','T','Y','U','I','O','P','{','}','A','S','D','F','G','H','J','K','L',':','"','Z','X','C','V','B','N','M','<','>');

        return str_replace($ru, $en, $code);
    }

    public static function lookup(string $rawCode): array
    {
        $code = self::normalizeScan($rawCode);
        if ($code === '') {
            return array('found' => false, 'code' => '');
        }

        // 1. Поиск в серийных номерах (СКЗИ, тахографы, терминалы, датчики)
        $serial = ProductSerial::with(array('product', 'warehouse', 'vehicle'))
            ->where('serial_number', $code)
            ->orWhere('skzi_number', $code)
            ->first();

        if ($serial) {
            return array(
                'found' => true,
                'code' => $code,
                'kind' => 'serial',
                'badge' => 'Серийный номер / СКЗИ',
                'title' => ($serial->product?->name ?? 'Оборудование') . ' №' . $serial->serial_number,
                'details' => array_filter(array(
                    'Статус' => (string) $serial->status,
                    'Склад' => $serial->warehouse?->name,
                    'Установлен на ТС' => $serial->vehicle?->plate_number,
                    'Номер СКЗИ' => $serial->skzi_number,
                )),
                'url' => ProductSerialResource::getUrl('edit', array('record' => $serial->id)),
            );
        }

        // 2. Поиск в номенклатуре склада по артикулу (SKU) или названию
        $product = Product::where('sku', $code)
            ->orWhere('name', 'LIKE', "%{$code}%")
            ->first();

        if ($product) {
            return array(
                'found' => true,
                'code' => $code,
                'kind' => 'product',
                'badge' => 'Номенклатура склада',
                'title' => $product->name,
                'details' => array_filter(array(
                    'Артикул / Штрихкод' => $product->sku,
                    'Цена продажи' => number_format((float) $product->price, 2, '.', ' ') . ' ₽',
                    'Ед. изм.' => $product->unit ?? 'шт',
                )),
                'url' => ProductResource::getUrl('edit', array('record' => $product->id)),
            );
        }

        // 3. Поиск по VIN или госномеру ТС (если отсканирован QR со свидетельства/паспорта ТС)
        $vehicle = Vehicle::with('company')
            ->where('vin', $code)
            ->orWhere('plate_number', $code)
            ->first();

        if ($vehicle) {
            return array(
                'found' => true,
                'code' => $code,
                'kind' => 'vehicle',
                'badge' => 'Транспортное средство',
                'title' => trim(($vehicle->brand ?? '') . ' ' . ($vehicle->model ?? '') . ' (' . $vehicle->plate_number . ')'),
                'details' => array_filter(array(
                    'Контрагент' => $vehicle->company?->name,
                    'VIN' => $vehicle->vin,
                )),
                'url' => VehicleResource::getUrl('edit', array('record' => $vehicle->id)),
            );
        }

        // 4. Поиск по номеру заявки / QR заказ-наряда
        $order = Order::with('company')
            ->where('number', $code)
            ->orWhere('number', '№' . $code)
            ->first();

        if ($order) {
            return array(
                'found' => true,
                'code' => $code,
                'kind' => 'order',
                'badge' => 'Заявка / Заказ-наряд',
                'title' => 'Заявка ' . $order->number,
                'details' => array_filter(array(
                    'Контрагент' => $order->company?->name,
                    'Статус' => (string) $order->status,
                )),
                'url' => OrderResource::getUrl('edit', array('record' => $order->id)),
            );
        }

        return array(
            'found' => false,
            'code' => $code,
        );
    }

    public static function quickCreateProduct(array $data): Product
    {
        $product = Product::create(array(
            'sku' => trim((string) ($data['sku'] ?? '')),
            'name' => trim((string) ($data['name'] ?? 'Новая позиция')),
            'unit' => trim((string) ($data['unit'] ?? 'шт')),
            'purchase_price' => (float) ($data['purchase_price'] ?? 0),
            'price' => (float) ($data['price'] ?? 0),
        ));

        if (! empty($data['create_serial'])) {
            $whId = Warehouse::value('id');
            ProductSerial::create(array(
                'product_id' => $product->id,
                'warehouse_id' => $whId,
                'serial_number' => trim((string) ($data['sku'] ?? '')),
                'status' => 'in_stock',
            ));
        }

        return $product;
    }
}