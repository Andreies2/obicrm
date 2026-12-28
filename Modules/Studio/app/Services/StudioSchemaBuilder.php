<?php

namespace Modules\Studio\Services;

use App\Models\User;
use Filament\Forms;
use Filament\Tables;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Orders\Models\Order;
use Modules\Studio\Models\CustomDictionaryItem;
use Modules\Studio\Models\CustomField;

class StudioSchemaBuilder
{
    public static function getTableColumns(string $entityCode): array
    {
        return self::tableColumns($entityCode);
    }

    public static function getFormSections(string $entityCode): array
    {
        return self::formSections($entityCode);
    }

    public static function formSections(string $entityCode): array
    {
        $fields = CustomField::where('entity_code', $entityCode)
            ->where('show_in_detail', true)->where('is_system_field', false)
            ->orderBy('sort_order')
            ->get();

        if ($fields->isEmpty()) {
            return array();
        }

        $grouped = $fields->groupBy(fn (CustomField $f) => $f->section_name ?: 'Дополнительные поля');
        $sections = array();

        foreach ($grouped as $sectionTitle => $sectionFields) {
            $components = array();
            foreach ($sectionFields as $field) {
                $comp = self::makeFormComponent($field);
                if ($comp) {
                    $components[] = $comp;
                }
            }
            if (! empty($components)) {
                $sections[] = Forms\Components\Section::make($sectionTitle)
                    ->schema($components)
                    ->columns(2);
            }
        }

        return $sections;
    }

    public static function makeFormComponent(CustomField $field)
    {
        $name = "custom_attributes.{$field->code}";
        $label = $field->label;

        $component = match ($field->field_type) {
            'text', 'textarea' => Forms\Components\Textarea::make($name)->label($label)->rows(3),
            'wysiwyg' => Forms\Components\RichEditor::make($name)->label($label),
            'int', 'number', 'autoincrement' => Forms\Components\TextInput::make($name)->label($label)->numeric()->disabled($field->field_type === 'autoincrement'),
            'float', 'decimal' => Forms\Components\TextInput::make($name)->label($label)->numeric()->step(0.01),
            'currency' => Forms\Components\TextInput::make($name)->label($label)->numeric()->prefix('₽'),
            'date' => Forms\Components\DatePicker::make($name)->label($label),
            'datetime' => Forms\Components\DateTimePicker::make($name)->label($label),
            'bool', 'boolean' => Forms\Components\Toggle::make($name)->label($label),
            'array' => Forms\Components\TagsInput::make($name)->label($label),
            'url' => Forms\Components\TextInput::make($name)->label($label)->url()->prefix('https://'),
            'urlMultiple' => Forms\Components\TagsInput::make($name)->label($label)->placeholder('Введите URL и нажмите Enter'),
            'barcode' => Forms\Components\TextInput::make($name)->label($label)->prefixIcon('heroicon-o-qr-code'),
            'address' => Forms\Components\Textarea::make($name)->label($label)->rows(2)->placeholder('Индекс, регион, город, улица, дом'),
            'checklist' => Forms\Components\Repeater::make($name)->label($label)->schema(array(
                Forms\Components\Checkbox::make('done')->label('Выполнено'),
                Forms\Components\TextInput::make('title')->label('Пункт проверки')->required(),
            ))->columns(2)->defaultItems(0),
            'enum', 'select' => Forms\Components\Select::make($name)
                ->label($label)
                ->searchable()
                ->options(fn () => CustomDictionaryItem::where('dictionary_code', $field->dictionary_code)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->pluck('label', 'value')
                    ->toArray()),
            'multiEnum', 'multiselect' => Forms\Components\Select::make($name)
                ->label($label)
                ->multiple()
                ->searchable()
                ->options(fn () => CustomDictionaryItem::where('dictionary_code', $field->dictionary_code)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->pluck('label', 'value')
                    ->toArray()),
            'link' => Forms\Components\Select::make($name)
                ->label($label)
                ->searchable()
                ->options(fn () => self::linkOptions($field->target_entity)),
            'foreign' => Forms\Components\TextInput::make($name)->label($label)->disabled(),
            'image' => Forms\Components\FileUpload::make($name)->label($label)->image()->disk('public')->directory("studio/{$field->entity_code}"),
            'file' => Forms\Components\FileUpload::make($name)->label($label)->disk('public')->directory("studio/{$field->entity_code}"),
            'attachmentMultiple' => Forms\Components\FileUpload::make($name)->label($label)->multiple()->disk('public')->directory("studio/{$field->entity_code}"),
            default => Forms\Components\TextInput::make($name)->label($label),
        };

        if (filled($field->placeholder) && method_exists($component, 'placeholder')) {
            $component->placeholder($field->placeholder);
        }
        if (filled($field->tooltip) && method_exists($component, 'helperText')) {
            $component->helperText($field->tooltip);
        }
        if (filled($field->default_value) && method_exists($component, 'default')) {
            $component->default($field->default_value);
        }
        if ($field->is_required && method_exists($component, 'required')) {
            $component->required();
        }
        if ($field->is_readonly && method_exists($component, 'disabled')) {
            $component->disabled();
        }

        return $component->columnSpan($field->column_span === 2 ? 2 : 1);
    }

    public static function tableColumns(string $entityCode): array
    {
        $fields = CustomField::where('entity_code', $entityCode)
            ->where('show_in_list', true)->where('is_system_field', false)
            ->orderBy('sort_order')
            ->get();

        $cols = array();
        foreach ($fields as $field) {
            $name = "custom_attributes.{$field->code}";
            if ($field->field_type === 'bool' || $field->field_type === 'boolean') {
                $cols[] = Tables\Columns\IconColumn::make($name)->label($field->label)->boolean()->toggleable();
            } elseif ($field->field_type === 'image') {
                $cols[] = Tables\Columns\ImageColumn::make($name)->label($field->label)->toggleable();
            } elseif ($field->field_type === 'currency') {
                $cols[] = Tables\Columns\TextColumn::make($name)->label($field->label)->money('RUB')->toggleable();
            } elseif ($field->field_type === 'date') {
                $cols[] = Tables\Columns\TextColumn::make($name)->label($field->label)->date('d.m.Y')->toggleable();
            } elseif ($field->field_type === 'datetime') {
                $cols[] = Tables\Columns\TextColumn::make($name)->label($field->label)->dateTime('d.m.Y H:i')->toggleable();
            } else {
                $cols[] = Tables\Columns\TextColumn::make($name)->label($field->label)->searchable()->toggleable();
            }
        }

        return $cols;
    }

    public static function tableFilters(string $entityCode): array
    {
        $fields = CustomField::where('entity_code', $entityCode)
            ->where('show_in_filter', true)
            ->orderBy('sort_order')
            ->get();

        $filters = array();
        foreach ($fields as $field) {
            $jsonCol = "custom_attributes->{$field->code}";
            if (in_array($field->field_type, array('enum', 'select'), true)) {
                $filters[] = Tables\Filters\SelectFilter::make("cf_{$field->code}")
                    ->label($field->label)
                    ->attribute($jsonCol)
                    ->options(fn () => CustomDictionaryItem::where('dictionary_code', $field->dictionary_code)
                        ->orderBy('sort_order')
                        ->pluck('label', 'value')
                        ->toArray());
            } elseif (in_array($field->field_type, array('bool', 'boolean'), true)) {
                $filters[] = Tables\Filters\TernaryFilter::make("cf_{$field->code}")
                    ->label($field->label)
                    ->attribute($jsonCol);
            }
        }

        return $filters;
    }

    private static function linkOptions(?string $target): array
    {
        return match ($target) {
            'company' => Company::orderBy('name')->limit(100)->pluck('name', 'id')->toArray(),
            'vehicle' => Vehicle::orderBy('plate_number')->limit(100)->pluck('plate_number', 'id')->toArray(),
            'order' => Order::latest('id')->limit(100)->pluck('number', 'id')->toArray(),
            'user' => User::orderBy('name')->limit(100)->pluck('name', 'id')->toArray(),
            default => array(),
        };
    }
}