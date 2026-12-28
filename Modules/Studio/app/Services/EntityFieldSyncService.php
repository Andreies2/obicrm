<?php

namespace Modules\Studio\Services;

use Modules\Studio\Models\CustomField;

class EntityFieldSyncService
{
    public static function syncEntity(string $entityCode): void
    {
        $catalog = array(
            'company' => array(
                array('code' => 'name', 'label' => 'Название организации', 'field_type' => 'varchar', 'section_name' => 'Основные реквизиты', 'column_span' => 2, 'is_required' => true, 'show_in_list' => true, 'show_in_filter' => true),
                array('code' => 'inn', 'label' => 'ИНН', 'field_type' => 'varchar', 'section_name' => 'Основные реквизиты', 'column_span' => 1, 'show_in_list' => true, 'show_in_filter' => true),
                array('code' => 'kpp', 'label' => 'КПП', 'field_type' => 'varchar', 'section_name' => 'Основные реквизиты', 'column_span' => 1, 'show_in_list' => false),
                array('code' => 'ogrn', 'label' => 'ОГРН / ОГРНИП', 'field_type' => 'varchar', 'section_name' => 'Основные реквизиты', 'column_span' => 1, 'show_in_list' => false),
                array('code' => 'phone', 'label' => 'Телефон', 'field_type' => 'varchar', 'section_name' => 'Контакты и адрес', 'column_span' => 1, 'show_in_list' => true),
                array('code' => 'email', 'label' => 'Email', 'field_type' => 'varchar', 'section_name' => 'Контакты и адрес', 'column_span' => 1, 'show_in_list' => true),
                array('code' => 'legal_address', 'label' => 'Юридический / фактический адрес', 'field_type' => 'address', 'section_name' => 'Контакты и адрес', 'column_span' => 2, 'show_in_list' => false),
                array('code' => 'is_blocked', 'label' => 'Заблокирован за долги', 'field_type' => 'bool', 'section_name' => 'Доступ и расчёты', 'column_span' => 1, 'show_in_list' => true, 'show_in_filter' => true),
                array('code' => 'portal_enabled', 'label' => 'Доступ в клиентский портал', 'field_type' => 'bool', 'section_name' => 'Доступ и расчёты', 'column_span' => 1, 'show_in_list' => true, 'show_in_filter' => true),
            ),
            'vehicle' => array(
                array('code' => 'company_id', 'label' => 'Контрагент (владелец)', 'field_type' => 'link', 'target_entity' => 'company', 'section_name' => 'Паспорт ТС', 'column_span' => 1, 'is_required' => true, 'show_in_list' => true, 'show_in_filter' => true),
                array('code' => 'plate_number', 'label' => 'Госномер ТС', 'field_type' => 'varchar', 'section_name' => 'Паспорт ТС', 'column_span' => 1, 'is_required' => true, 'show_in_list' => true, 'show_in_filter' => true),
                array('code' => 'brand', 'label' => 'Марка', 'field_type' => 'varchar', 'section_name' => 'Паспорт ТС', 'column_span' => 1, 'show_in_list' => true),
                array('code' => 'model', 'label' => 'Модель', 'field_type' => 'varchar', 'section_name' => 'Паспорт ТС', 'column_span' => 1, 'show_in_list' => true),
                array('code' => 'vin', 'label' => 'VIN-код', 'field_type' => 'varchar', 'section_name' => 'Паспорт ТС', 'column_span' => 1, 'show_in_list' => true),
                array('code' => 'status', 'label' => 'Статус ТС', 'field_type' => 'enum', 'section_name' => 'Паспорт ТС', 'column_span' => 1, 'show_in_list' => true, 'show_in_filter' => true, 'show_in_kanban' => true),
            ),
            'order' => array(
                array('code' => 'number', 'label' => 'Номер заявки', 'field_type' => 'number', 'section_name' => 'Общие данные заявки', 'column_span' => 1, 'is_required' => true, 'show_in_list' => true, 'show_in_kanban' => true),
                array('code' => 'company_id', 'label' => 'Контрагент', 'field_type' => 'link', 'target_entity' => 'company', 'section_name' => 'Общие данные заявки', 'column_span' => 1, 'is_required' => true, 'show_in_list' => true, 'show_in_filter' => true, 'show_in_kanban' => true),
                array('code' => 'vehicle_id', 'label' => 'Транспортное средство', 'field_type' => 'link', 'target_entity' => 'vehicle', 'section_name' => 'Общие данные заявки', 'column_span' => 1, 'show_in_list' => true, 'show_in_kanban' => true),
                array('code' => 'status', 'label' => 'Статус заявки', 'field_type' => 'enum', 'section_name' => 'Общие данные заявки', 'column_span' => 1, 'show_in_list' => true, 'show_in_filter' => true, 'show_in_kanban' => true),
                array('code' => 'description', 'label' => 'Описание работ / неисправности', 'field_type' => 'text', 'section_name' => 'Общие данные заявки', 'column_span' => 2, 'show_in_list' => true),
                array('code' => 'total_amount', 'label' => 'Итоговая сумма (₽)', 'field_type' => 'currency', 'section_name' => 'Финансы и сроки', 'column_span' => 1, 'show_in_list' => true, 'show_in_kanban' => true),
            ),
            'product' => array(
                array('code' => 'sku', 'label' => 'Артикул (SKU)', 'field_type' => 'varchar', 'section_name' => 'Карточка позиции', 'column_span' => 1, 'show_in_list' => true),
                array('code' => 'name', 'label' => 'Наименование товара / услуги', 'field_type' => 'varchar', 'section_name' => 'Карточка позиции', 'column_span' => 1, 'is_required' => true, 'show_in_list' => true),
                array('code' => 'unit', 'label' => 'Единица измерения', 'field_type' => 'varchar', 'section_name' => 'Карточка позиции', 'column_span' => 1, 'show_in_list' => true),
                array('code' => 'purchase_price', 'label' => 'Закупочная цена (₽)', 'field_type' => 'currency', 'section_name' => 'Цены', 'column_span' => 1, 'show_in_list' => true),
                array('code' => 'price', 'label' => 'Цена продажи (₽)', 'field_type' => 'currency', 'section_name' => 'Цены', 'column_span' => 1, 'show_in_list' => true),
            ),
            'invoice' => array(
                array('code' => 'number', 'label' => 'Номер счёта', 'field_type' => 'number', 'section_name' => 'Реквизиты счёта', 'column_span' => 1, 'is_required' => true, 'show_in_list' => true),
                array('code' => 'company_id', 'label' => 'Контрагент', 'field_type' => 'link', 'target_entity' => 'company', 'section_name' => 'Реквизиты счёта', 'column_span' => 1, 'is_required' => true, 'show_in_list' => true, 'show_in_filter' => true),
                array('code' => 'status', 'label' => 'Статус оплаты', 'field_type' => 'enum', 'section_name' => 'Реквизиты счёта', 'column_span' => 1, 'show_in_list' => true, 'show_in_filter' => true),
                array('code' => 'total_amount', 'label' => 'Сумма счёта (₽)', 'field_type' => 'currency', 'section_name' => 'Реквизиты счёта', 'column_span' => 1, 'show_in_list' => true),
            ),
        );

        $items = $catalog[$entityCode] ?? array();
        $order = 1;
        foreach ($items as $item) {
            CustomField::firstOrCreate(
                array('entity_code' => $entityCode, 'code' => $item['code']),
                array_merge(array(
                    'is_system_field' => true,
                    'show_in_detail' => true,
                    'sort_order' => $order++,
                ), $item)
            );
        }
    }
}