<?php

namespace Modules\Studio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomEntity extends Model
{
    protected $fillable = [
        'code',
        'label_singular',
        'label_plural',
        'entity_type',
        'icon',
        'color',
        'is_system',
        'is_disabled',
        'show_in_menu',
        'show_in_portal',
        'has_stream',
        'api_enabled',
        'default_order_field',
        'default_order_direction',
        'text_filter_fields',
        'status_field',
        'before_save_formula',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_disabled' => 'boolean',
            'show_in_menu' => 'boolean',
            'show_in_portal' => 'boolean',
            'has_stream' => 'boolean',
            'api_enabled' => 'boolean',
            'text_filter_fields' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (CustomEntity $entity): void {
            if ($entity->is_system || $entity->fields()->count() > 0) {
                return;
            }

            $presets = match ($entity->entity_type) {
                'Person' => array(
                    array('code' => 'full_name', 'label' => 'ФИО / Имя', 'field_type' => 'varchar', 'is_required' => true, 'sort_order' => 10),
                    array('code' => 'phone', 'label' => 'Телефон', 'field_type' => 'varchar', 'is_required' => false, 'sort_order' => 20),
                    array('code' => 'email', 'label' => 'Email', 'field_type' => 'varchar', 'is_required' => false, 'sort_order' => 30),
                    array('code' => 'company_link', 'label' => 'Организация', 'field_type' => 'link', 'target_entity' => 'company', 'is_required' => false, 'sort_order' => 40),
                ),
                'Company' => array(
                    array('code' => 'inn', 'label' => 'ИНН', 'field_type' => 'varchar', 'is_required' => false, 'sort_order' => 10),
                    array('code' => 'phone', 'label' => 'Телефон', 'field_type' => 'varchar', 'is_required' => false, 'sort_order' => 20),
                    array('code' => 'email', 'label' => 'Email', 'field_type' => 'varchar', 'is_required' => false, 'sort_order' => 30),
                    array('code' => 'address', 'label' => 'Адрес', 'field_type' => 'address', 'column_span' => 2, 'is_required' => false, 'sort_order' => 40),
                ),
                'Event' => array(
                    array('code' => 'date_start', 'label' => 'Дата и время начала', 'field_type' => 'datetime', 'is_required' => true, 'sort_order' => 10),
                    array('code' => 'date_end', 'label' => 'Дата и время окончания', 'field_type' => 'datetime', 'is_required' => false, 'sort_order' => 20),
                    array('code' => 'assigned_user', 'label' => 'Ответственный', 'field_type' => 'link', 'target_entity' => 'user', 'is_required' => false, 'sort_order' => 30),
                    array('code' => 'notes', 'label' => 'Описание события', 'field_type' => 'text', 'column_span' => 2, 'is_required' => false, 'sort_order' => 40),
                ),
                default => array(
                    array('code' => 'notes', 'label' => 'Описание / Примечание', 'field_type' => 'text', 'column_span' => 2, 'is_required' => false, 'sort_order' => 10),
                ),
            };

            foreach ($presets as $p) {
                CustomField::create(array_merge(array(
                    'entity_code' => $entity->code,
                    'section_name' => 'Основная информация',
                    'column_span' => 1,
                    'show_in_list' => true,
                    'show_in_detail' => true,
                ), $p));
            }
        });
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CustomField::class, 'entity_code', 'code')->orderBy('sort_order');
    }

    public function records(): HasMany
    {
        return $this->hasMany(CustomEntityRecord::class, 'entity_code', 'code');
    }
}