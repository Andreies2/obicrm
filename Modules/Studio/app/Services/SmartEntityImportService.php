<?php

namespace Modules\Studio\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Studio\Models\CustomEntity;
use Modules\Studio\Models\CustomField;

class SmartEntityImportService
{
    public static function parseCsv(string $rawContent): array
    {
        if (! mb_check_encoding($rawContent, 'UTF-8')) {
            $rawContent = mb_convert_encoding($rawContent, 'UTF-8', 'Windows-1251');
        }
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);

        $lines = preg_split("/\r\n|\n|\r/", trim($rawContent));
        if (empty($lines)) {
            return ['headers' => [], 'rows' => []];
        }

        $delimiter = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $headers = array_map('trim', str_getcsv(array_shift($lines), $delimiter));
        $rows = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $values = str_getcsv($line, $delimiter);
            $row = [];
            foreach ($headers as $idx => $h) {
                if ($h !== '') {
                    $row[$h] = isset($values[$idx]) ? trim($values[$idx]) : null;
                }
            }
            if (! empty($row)) {
                $rows[] = $row;
            }
        }

        return ['headers' => array_values(array_filter($headers)), 'rows' => $rows];
    }

    public static function analyzeHeaders(string $entityCode, string $modelClass, array $headers): array
    {
        /** @var Model $instance */
        $instance = new $modelClass();
        $table = $instance->getTable();
        $dbColumns = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
        $customFields = CustomField::where('entity_code', $entityCode)->get()->keyBy('code');
        $customByLabel = CustomField::where('entity_code', $entityCode)->get()->keyBy(fn ($f) => mb_strtolower($f->label));

        $sysAliases = [
            'название' => 'name', 'наименование' => 'name', 'имя' => 'name', 'фио' => 'name',
            'инн' => 'inn', 'кпп' => 'kpp', 'огрн' => 'ogrn', 'телефон' => 'phone',
            'email' => 'email', 'почта' => 'email', 'адрес' => 'legal_address',
            'госномер' => 'plate_number', 'номер тс' => 'plate_number', 'марка' => 'brand', 'модель' => 'model', 'vin' => 'vin',
            'артикул' => 'sku', 'цена' => 'price', 'закупочная цена' => 'purchase_price', 'единица' => 'unit',
            'серийный номер' => 'serial_number', 'скзи' => 'skzi_number', 'номер' => 'number',
            'статус' => 'status', 'описание' => 'description', 'комментарий' => 'notes', 'сумма' => 'total_amount',
        ];

        $mapping = [];
        foreach ($headers as $header) {
            $lower = mb_strtolower($header);
            $slug = Str::slug($header, '_');
            if ($slug === '') {
                $slug = 'field_' . substr(md5($header), 0, 6);
            }

            if (in_array($lower, $dbColumns, true)) {
                $mapping[] = ['header' => $header, 'target' => $lower, 'label' => $header, 'field_type' => 'text', 'is_new' => false, 'create_field' => false, 'show_in_list' => true];
            } elseif (isset($sysAliases[$lower]) && in_array($sysAliases[$lower], $dbColumns, true)) {
                $mapping[] = ['header' => $header, 'target' => $sysAliases[$lower], 'label' => $header, 'field_type' => 'text', 'is_new' => false, 'create_field' => false, 'show_in_list' => true];
            } elseif ($customFields->has($slug)) {
                $cf = $customFields->get($slug);
                $mapping[] = ['header' => $header, 'target' => "custom:{$cf->code}", 'label' => $cf->label, 'field_type' => $cf->field_type, 'is_new' => false, 'create_field' => false, 'show_in_list' => $cf->show_in_list];
            } elseif ($customByLabel->has($lower)) {
                $cf = $customByLabel->get($lower);
                $mapping[] = ['header' => $header, 'target' => "custom:{$cf->code}", 'label' => $cf->label, 'field_type' => $cf->field_type, 'is_new' => false, 'create_field' => false, 'show_in_list' => $cf->show_in_list];
            } else {
                $mapping[] = [
                    'header' => $header,
                    'target' => "custom:{$slug}",
                    'label' => $header,
                    'field_type' => 'text',
                    'is_new' => true,
                    'create_field' => true,
                    'show_in_list' => true,
                ];
            }
        }

        return $mapping;
    }

    public static function executeImport(string $entityCode, string $entityLabel, string $modelClass, array $rows, array $mapping): array
    {
        CustomEntity::firstOrCreate(
            ['code' => $entityCode],
            ['label_singular' => $entityLabel, 'label_plural' => $entityLabel, 'is_system' => true, 'show_in_menu' => false]
        );

        $createdFieldsCount = 0;
        $activeMap = [];

        foreach ($mapping as $item) {
            $header = $item['header'] ?? '';
            $target = $item['target'] ?? '';
            if ($header === '' || $target === '' || $target === 'ignore') {
                continue;
            }

            if (! empty($item['is_new'])) {
                if (empty($item['create_field'])) {
                    continue;
                }
                $code = str_starts_with($target, 'custom:') ? substr($target, 7) : Str::slug($item['label'] ?? $header, '_');
                $code = $code ?: 'field_' . substr(md5($header), 0, 6);

                CustomField::firstOrCreate(
                    ['entity_code' => $entityCode, 'code' => $code],
                    [
                        'label' => trim((string) ($item['label'] ?: $header)),
                        'field_type' => $item['field_type'] ?? 'text',
                        'section_name' => 'Импортированные поля',
                        'column_span' => 1,
                        'show_in_list' => (bool) ($item['show_in_list'] ?? true),
                        'show_in_detail' => true,
                        'sort_order' => (CustomField::where('entity_code', $entityCode)->max('sort_order') ?? 0) + 10,
                    ]
                );
                $target = "custom:{$code}";
                $createdFieldsCount++;
            } elseif (str_starts_with($target, 'custom:') && ! empty($item['label'])) {
                $code = substr($target, 7);
                CustomField::where('entity_code', $entityCode)->where('code', $code)->update([
                    'label' => trim((string) $item['label']),
                ]);
            }

            $activeMap[$header] = $target;
        }

        /** @var Model $instance */
        $instance = new $modelClass();
        $table = $instance->getTable();
        $hasCustomColumn = Schema::hasColumn($table, 'custom_attributes');
        $importedRows = 0;

        foreach ($rows as $row) {
            $attrs = [];
            $customAttrs = [];

            foreach ($activeMap as $header => $target) {
                $val = $row[$header] ?? null;
                if ($val === '' || $val === null) {
                    continue;
                }
                if (str_starts_with($target, 'custom:')) {
                    $customAttrs[substr($target, 7)] = $val;
                } else {
                    $attrs[$target] = $val;
                }
            }

            if ($hasCustomColumn && ! empty($customAttrs)) {
                $attrs['custom_attributes'] = $customAttrs;
            }

            if (! empty($attrs)) {
                $modelClass::create($attrs);
                $importedRows++;
            }
        }

        return [
            'imported' => $importedRows,
            'created_fields' => $createdFieldsCount,
        ];
    }
}