<?php

namespace Modules\Studio\Services;

use App\Models\User;
use Filament\Forms;
use Filament\Tables;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Orders\Models\Order;
use Modules\Studio\Models\CustomDictionary;
use Modules\Studio\Models\CustomField;

class StudioSchemaBuilder
{
    public static function getFormComponents(string $entityCode, bool $portalOnly = false): array
    {
        $query = CustomField::where('entity_code', $entityCode)
            ->where('show_in_detail', true)
            ->orderBy('sort_order');

        if ($portalOnly) {
            $query->where('show_in_portal', true);
        }

        $components = [];
        foreach ($query->get() as $field) {
            $name = "custom_attributes.{$field->code}";
            $component = match ($field->field_type) {
                'textarea' => Forms\Components\Textarea::make($name)->label($field->label)->rows(3),
                'number' => Forms\Components\TextInput::make($name)->label($field->label)->numeric()->integer(),
                'decimal', 'currency' => Forms\Components\TextInput::make($name)->label($field->label)->numeric(),
                'date' => Forms\Components\DatePicker::make($name)->label($field->label),
                'datetime' => Forms\Components\DateTimePicker::make($name)->label($field->label),
                'boolean' => Forms\Components\Toggle::make($name)->label($field->label)->inline(false),
                'select' => Forms\Components\Select::make($name)
                    ->label($field->label)
                    ->options(fn () => CustomDictionary::where('code', $field->dictionary_code)->first()?->getOptionsArray() ?? [])
                    ->searchable(),
                'multiselect' => Forms\Components\Select::make($name)
                    ->label($field->label)
                    ->multiple()
                    ->options(fn () => CustomDictionary::where('code', $field->dictionary_code)->first()?->getOptionsArray() ?? []),
                'link' => Forms\Components\Select::make($name)
                    ->label($field->label)
                    ->options(fn () => self::getLinkedOptions($field->target_entity))
                    ->searchable(),
                'file' => Forms\Components\FileUpload::make($name)->label($field->label)->directory("studio/{$entityCode}"),
                default => Forms\Components\TextInput::make($name)->label($field->label),
            };

            if (! empty($field->placeholder) && method_exists($component, 'placeholder')) {
                $component->placeholder($field->placeholder);
            }
            if (! empty($field->tooltip) && method_exists($component, 'helperText')) {
                $component->helperText($field->tooltip);
            }
            if (! empty($field->default_value) && method_exists($component, 'default')) {
                $component->default($field->default_value);
            }
            if ($field->is_required) {
                $component->required();
            }
            if ($field->is_readonly) {
                $component->disabled();
            }
            if (($field->column_span ?? 1) === 2) {
                $component->columnSpanFull();
            }

            $components[] = $component;
        }

        return $components;
    }

    public static function getTableColumns(string $entityCode, bool $portalOnly = false): array
    {
        $query = CustomField::where('entity_code', $entityCode)
            ->where('show_in_list', true)
            ->orderBy('sort_order');

        if ($portalOnly) {
            $query->where('show_in_portal', true);
        }

        $columns = [];
        foreach ($query->get() as $field) {
            $name = "custom_attributes.{$field->code}";
            $col = match ($field->field_type) {
                'boolean' => Tables\Columns\IconColumn::make($name)->label($field->label)->boolean(),
                'date' => Tables\Columns\TextColumn::make($name)->label($field->label)->date('d.m.Y'),
                'datetime' => Tables\Columns\TextColumn::make($name)->label($field->label)->dateTime('d.m.Y H:i'),
                default => Tables\Columns\TextColumn::make($name)->label($field->label),
            };
            if ($field->is_searchable && method_exists($col, 'searchable')) {
                $col->searchable();
            }
            $columns[] = $col;
        }

        return $columns;
    }

    private static function getLinkedOptions(?string $targetEntity): array
    {
        return match ($targetEntity) {
            'company' => Company::pluck('name', 'id')->toArray(),
            'vehicle' => Vehicle::pluck('plate_number', 'id')->toArray(),
            'order' => Order::pluck('number', 'id')->toArray(),
            'user' => User::pluck('name', 'id')->toArray(),
            default => [],
        };
    }
}