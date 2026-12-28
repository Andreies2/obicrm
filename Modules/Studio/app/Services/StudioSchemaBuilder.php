where('show_in_detail', true)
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
                'decimal' => Forms\Components\TextInput::make($name)->label($field->label)->numeric(),
                'date' => Forms\Components\DatePicker::make($name)->label($field->label),
                'datetime' => Forms\Components\DateTimePicker::make($name)->label($field->label),
                'boolean' => Forms\Components\Toggle::make($name)->label($field->label),
                'select' => Forms\Components\Select::make($name)
                    ->label($field->label)
                    ->options(fn () => CustomDictionary::where('code', $field->dictionary_code)->first()?->getOptionsArray() ?? [])
                    ->searchable(),
                'multiselect' => Forms\Components\Select::make($name)
                    ->label($field->label)
                    ->multiple()
                    ->options(fn () => CustomDictionary::where('code', $field->dictionary_code)->first()?->getOptionsArray() ?? []),
                'file' => Forms\Components\FileUpload::make($name)->label($field->label)->directory("studio/{$entityCode}"),
                default => Forms\Components\TextInput::make($name)->label($field->label),
            };

            if ($field->is_required) {
                $component->required();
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
            $columns[] = match ($field->field_type) {
                'boolean' => Tables\Columns\IconColumn::make($name)->label($field->label)->boolean(),
                'date' => Tables\Columns\TextColumn::make($name)->label($field->label)->date('d.m.Y'),
                'datetime' => Tables\Columns\TextColumn::make($name)->label($field->label)->dateTime('d.m.Y H:i'),
                default => Tables\Columns\TextColumn::make($name)->label($field->label)->searchable(),
            };
        }

        return $columns;
    }
}