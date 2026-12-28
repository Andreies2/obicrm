<?php

namespace Modules\AiAgents\Services;

use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Orders\Models\Order;
use Modules\Warehouse\Models\ProductSerial;

class McpToolRegistry
{
    public static function availableToolOptions(): array
    {
        return [
            'search_companies' => 'Поиск контрагентов (по названию или ИНН)',
            'search_vehicles' => 'Поиск транспортных средств (по госномеру)',
            'check_serial_number' => 'Проверка серийного номера СКЗИ / тахографа',
            'list_orders' => 'Просмотр списка заявок и нарядов',
            'create_order' => 'Создание новой заявки в CRM',
        ];
    }

    public static function definitions(?array $allowed = null): array
    {
        $all = [
            [
                'name' => 'search_companies',
                'description' => 'Поиск контрагентов в ObiCRM по названию или ИНН',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Название компании или ИНН'],
                    ],
                    'required' => ['query'],
                ],
            ],
            [
                'name' => 'search_vehicles',
                'description' => 'Поиск транспортных средств по госномеру или марке',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'plate_number' => ['type' => 'string', 'description' => 'Госномер или часть номера ТС'],
                    ],
                    'required' => ['plate_number'],
                ],
            ],
            [
                'name' => 'check_serial_number',
                'description' => 'Проверка статуса серийного блока СКЗИ, тахографа или ДУТ и сроков поверки',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'serial_number' => ['type' => 'string', 'description' => 'Серийный номер устройства'],
                    ],
                    'required' => ['serial_number'],
                ],
            ],
            [
                'name' => 'list_orders',
                'description' => 'Получить список последних заявок и нарядов',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'description' => 'Фильтр статуса: new, in_progress, completed'],
                    ],
                ],
            ],
            [
                'name' => 'create_order',
                'description' => 'Создать новую заявку на обслуживание или ремонт в ObiCRM',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'company_id' => ['type' => 'integer', 'description' => 'ID контрагента'],
                        'vehicle_id' => ['type' => 'integer', 'description' => 'ID транспортного средства (необязательно)'],
                        'description' => ['type' => 'string', 'description' => 'Описание задачи или неисправности'],
                    ],
                    'required' => ['company_id', 'description'],
                ],
            ],
        ];

        if (empty($allowed)) {
            return $all;
        }

        return array_values(array_filter($all, fn (array $t) => in_array($t['name'], $allowed, true)));
    }

    public static function execute(string $name, array $args): array
    {
        return match ($name) {
            'search_companies' => Company::where('name', 'like', '%' . ($args['query'] ?? '') . '%')
                ->orWhere('inn', 'like', '%' . ($args['query'] ?? '') . '%')
                ->limit(10)
                ->get(['id', 'name', 'inn', 'phone', 'balance'])
                ->toArray(),

            'search_vehicles' => Vehicle::with('company:id,name')
                ->where('plate_number', 'like', '%' . ($args['plate_number'] ?? '') . '%')
                ->limit(10)
                ->get(['id', 'company_id', 'plate_number', 'brand', 'model', 'status', 'last_seen_at'])
                ->toArray(),

            'check_serial_number' => ProductSerial::with(['product:id,name', 'warehouse:id,name', 'vehicle:id,plate_number'])
                ->where('serial_number', 'like', '%' . ($args['serial_number'] ?? '') . '%')
                ->limit(10)
                ->get(['id', 'product_id', 'serial_number', 'status', 'warehouse_id', 'vehicle_id', 'calibration_due_at', 'skzi_expires_at'])
                ->toArray(),

            'list_orders' => Order::with(['company:id,name', 'vehicle:id,plate_number'])
                ->when(! empty($args['status']), fn ($q) => $q->where('status', $args['status']))
                ->latest('id')
                ->limit(10)
                ->get(['id', 'number', 'company_id', 'vehicle_id', 'status', 'total_amount', 'description'])
                ->toArray(),

            'create_order' => (function () use ($args) {
                $order = Order::create([
                    'number' => 'З-' . now()->format('Y') . '-' . str_pad((string) (Order::max('id') + 1), 5, '0', STR_PAD_LEFT),
                    'company_id' => $args['company_id'],
                    'vehicle_id' => $args['vehicle_id'] ?? null,
                    'source' => 'bot',
                    'status' => 'new',
                    'description' => $args['description'],
                ]);
                return ['created' => true, 'id' => $order->id, 'number' => $order->number];
            })(),

            default => ['error' => "Инструмент {$name} не найден"],
        };
    }
}