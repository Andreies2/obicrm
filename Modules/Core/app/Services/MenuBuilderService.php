<?php

namespace Modules\Core\Services;

use App\Filament\Pages\Dashboard;
use Filament\Navigation\NavigationBuilder;
use Illuminate\Support\Facades\Cache;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Modules\AiAgents\Filament\Resources\AiAgentResource;
use Modules\AiAgents\Filament\Resources\AiKnowledgeEntryResource;
use Modules\AiAgents\Filament\Resources\AiDialogLogResource;
use Modules\Communications\Filament\Resources\CommunicationChannelResource;
use Modules\AiAgents\Filament\Resources\McpEndpointResource;
use Modules\Billing\Filament\Resources\BankPaymentResource;
use Modules\Billing\Filament\Resources\GlonasssoftSubscriptionResource;
use Modules\Billing\Filament\Resources\InvoiceResource;
use Modules\Billing\Filament\Resources\TariffResource;
use Modules\Billing\Filament\Resources\VehicleSubscriptionResource;
use Modules\Communications\Filament\Pages\StaffChatPage;
use Modules\Communications\Filament\Resources\CommunicationMessageResource;
use Modules\Contracts\Filament\Resources\ContractResource;
use Modules\Core\Filament\Pages\AdministrationPage;
use Modules\Core\Models\SystemSetting;
use Modules\Counterparties\Filament\Resources\CompanyResource;
use Modules\Telematics\Filament\Resources\GlonasssoftClientResource;
use Modules\Counterparties\Filament\Resources\OwnCompanyResource;
use Modules\Documents\Filament\Resources\DocumentResource;
use Modules\Fleet\Filament\Pages\FleetMapPage;
use Modules\Fleet\Filament\Resources\DriverCardResource;
use Modules\Fleet\Filament\Resources\VehicleResource;
use Modules\Orders\Filament\Resources\OrderResource;
use Modules\Orders\Filament\Resources\UserServiceBonusResource;
use Modules\Studio\Filament\Pages\CustomRecordsPage;
use Modules\Studio\Models\CustomEntity;
use Modules\Warehouse\Filament\Resources\ProductResource;
use Modules\Warehouse\Filament\Resources\ProductSerialResource;
use Modules\Warehouse\Filament\Resources\ProductTypeResource;
use Modules\Warehouse\Filament\Resources\StockDocumentResource;
use Modules\Warehouse\Filament\Resources\WarehouseResource;
class MenuBuilderService
{
    public static function registry(): array
    {
        return [
            'Контрагенты ГЛОНАССSoft' => ['url' => fn () => GlonasssoftClientResource::getUrl(), 'icon' => 'heroicon-o-globe-alt', 'active' => fn () => request()->routeIs('filament.admin.resources.glonasssoft-clients.*')],
            'Контрагенты' => ['url' => fn () => CompanyResource::getUrl(), 'icon' => 'heroicon-o-building-office-2', 'active' => fn () => request()->routeIs('filament.admin.resources.companies.*')],
            'Наши организации' => ['url' => fn () => OwnCompanyResource::getUrl(), 'icon' => 'heroicon-o-briefcase', 'active' => fn () => request()->routeIs('filament.admin.resources.own-companies.*')],
            'Карты' => ['url' => fn () => DriverCardResource::getUrl(), 'icon' => 'heroicon-o-identification', 'active' => fn () => request()->routeIs('filament.admin.resources.driver-cards.*')],
            'Транспортные средства' => ['url' => fn () => VehicleResource::getUrl(), 'icon' => 'heroicon-o-truck', 'active' => fn () => request()->routeIs('filament.admin.resources.vehicles.*')],
            'Карта автопарка' => ['url' => fn () => FleetMapPage::getUrl(), 'icon' => 'heroicon-o-map-pin', 'active' => fn () => request()->routeIs('filament.admin.pages.fleet-map-page')],
            'Склады' => ['url' => fn () => WarehouseResource::getUrl(), 'icon' => 'heroicon-o-building-storefront', 'active' => fn () => request()->routeIs('filament.admin.resources.warehouses.*')],
            'Типы позиций' => ['url' => fn () => ProductTypeResource::getUrl(), 'icon' => 'heroicon-o-swatch', 'active' => fn () => request()->routeIs('filament.admin.resources.product-types.*')],
            'Номенклатура и услуги' => ['url' => fn () => ProductResource::getUrl(), 'icon' => 'heroicon-o-cube', 'active' => fn () => request()->routeIs('filament.admin.resources.products.*')],
            'Серийные номера (СКЗИ / ТО)' => ['url' => fn () => ProductSerialResource::getUrl(), 'icon' => 'heroicon-o-qr-code', 'active' => fn () => request()->routeIs('filament.admin.resources.product-serials.*')],
            'Складские документы' => ['url' => fn () => StockDocumentResource::getUrl(), 'icon' => 'heroicon-o-document-duplicate', 'active' => fn () => request()->routeIs('filament.admin.resources.stock-documents.*')],
            'Заявки и наряды' => ['url' => fn () => OrderResource::getUrl(), 'icon' => 'heroicon-o-clipboard-document-check', 'active' => fn () => request()->routeIs('filament.admin.resources.orders.*')],
            'Бонусы сотрудников' => ['url' => fn () => UserServiceBonusResource::getUrl(), 'icon' => 'heroicon-o-currency-dollar', 'active' => fn () => request()->routeIs('filament.admin.resources.user-service-bonuses.*')],
            'Банк и выписки 1С' => ['url' => fn () => BankPaymentResource::getUrl(), 'icon' => 'heroicon-o-building-library', 'active' => fn () => request()->routeIs('filament.admin.resources.bank-payments.*')],
            'Учёт абонплаты ГЛОНАССSoft' => ['url' => fn () => GlonasssoftSubscriptionResource::getUrl(), 'icon' => 'heroicon-o-calculator', 'active' => fn () => request()->routeIs('filament.admin.resources.glonasssoft-subscriptions.*')],
            'Счета на оплату' => ['url' => fn () => InvoiceResource::getUrl(), 'icon' => 'heroicon-o-banknotes', 'active' => fn () => request()->routeIs('filament.admin.resources.invoices.*')],
            'Тарифы мониторинга' => ['url' => fn () => TariffResource::getUrl(), 'icon' => 'heroicon-o-tag', 'active' => fn () => request()->routeIs('filament.admin.resources.tariffs.*')],
            'Подписки ТС' => ['url' => fn () => VehicleSubscriptionResource::getUrl(), 'icon' => 'heroicon-o-signal', 'active' => fn () => request()->routeIs('filament.admin.resources.vehicle-subscriptions.*')],
            'AI-агенты' => ['url' => fn () => AiAgentResource::getUrl(), 'icon' => 'heroicon-o-cpu-chip', 'active' => fn () => request()->routeIs('filament.admin.resources.ai-agents.*')],
            'База знаний ИИ' => ['url' => fn () => AiKnowledgeEntryResource::getUrl(), 'icon' => 'heroicon-o-book-open', 'active' => fn () => request()->routeIs('filament.admin.resources.ai-knowledge-entries.*')],
            'Журнал диалогов AI' => ['url' => fn () => AiDialogLogResource::getUrl(), 'icon' => 'heroicon-o-chat-bubble-left-right', 'active' => fn () => request()->routeIs('filament.admin.resources.ai-dialog-logs.*')],
            'Чаты' => ['url' => fn () => StaffChatPage::getUrl(), 'icon' => 'heroicon-o-chat-bubble-left-right', 'active' => fn () => request()->routeIs('filament.admin.pages.staff-chat-page')],
            'Каналы связи и боты' => ['url' => fn () => CommunicationChannelResource::getUrl(), 'icon' => 'heroicon-o-chat-bubble-oval-left-ellipsis', 'active' => fn () => request()->routeIs('filament.admin.resources.communication-channels.*')],
            'Входящие и диалоги' => ['url' => fn () => CommunicationMessageResource::getUrl(), 'icon' => 'heroicon-o-inbox-stack', 'active' => fn () => request()->routeIs('filament.admin.resources.communication-messages.*')],
            'Точки подключения MCP' => ['url' => fn () => McpEndpointResource::getUrl(), 'icon' => 'heroicon-o-server-stack', 'active' => fn () => request()->routeIs('filament.admin.resources.mcp-endpoints.*')],
        ];
    }

    public static function build(NavigationBuilder $builder): NavigationBuilder
    {
        $builder->items([
            NavigationItem::make('Главная страница')
                ->icon('heroicon-o-home')
                ->url(fn () => \App\Filament\Pages\Dashboard::getUrl())
                ->isActiveWhen(fn () => request()->routeIs('filament.admin.pages.dashboard')),
        ]);

        $saved = SystemSetting::getValue('menu_builder');
        $config = is_string($saved) ? (json_decode($saved, true) ?: AdministrationPage::defaultMenuItems()) : AdministrationPage::defaultMenuItems();
        $map = self::registry();

        $grouped = [];
        foreach ($config as $row) {
            if (empty($row['visible'])) {
                continue;
            }
            $label = $row['label'] ?? '';
            if (! isset($map[$label])) {
                continue;
            }
            $groupName = $row['group'] ?: 'Разделы';
            $meta = $map[$label];
            $grouped[$groupName][] = NavigationItem::make($label)
                ->icon($meta['icon'])
                ->url($meta['url'])
                ->isActiveWhen($meta['active']);
        }

        if (CustomEntity::where('is_system', false)->where('show_in_menu', true)->exists()) {
            $grouped['Пользовательские объекты'][] = NavigationItem::make('Записи объектов Studio')
                ->icon('heroicon-o-squares-plus')
                ->url(fn () => CustomEntityRecordResource::getUrl())
                ->isActiveWhen(fn () => request()->routeIs('filament.admin.resources.custom-entity-records.*'));
        }

        $groups = [];
        foreach ($grouped as $groupLabel => $items) {
            $groups[] = NavigationGroup::make($groupLabel)->items($items);
        }

        return $builder->groups($groups);
    }
}