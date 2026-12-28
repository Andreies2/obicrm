<?php

namespace Modules\Studio\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Counterparties\Models\Company;
use Modules\Fleet\Models\Vehicle;
use Modules\Studio\Models\CustomEntity;
use Modules\Studio\Models\CustomField;

class SmartEntityImportService
{
    public static function parseFile(string $filePath, ?string $originalName = null): array
    {
        $ext = strtolower(pathinfo($originalName ?: $filePath, PATHINFO_EXTENSION));
        if ($ext === 'xlsx') {
            return self::parseXlsx($filePath);
        }

        return self::parseCsv((string) file_get_contents($filePath));
    }

    public static function parseXlsx(string $filePath): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            return ['headers' => [], 'rows' => []];
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xml = @simplexml_load_string($ssXml);
            if ($xml) {
                foreach ($xml->si as $si) {
                    $text = '';
                    if (isset($si->t)) {
                        $text = (string) $si->t;
                    } elseif (isset($si->r)) {
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                    }
                    $sharedStrings[] = trim($text);
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) {
            return ['headers' => [], 'rows' => []];
        }

        $sheet = @simplexml_load_string($sheetXml);
        if (! $sheet || ! isset($sheet->sheetData->row)) {
            return ['headers' => [], 'rows' => []];
        }

        $rawRows = [];
        foreach ($sheet->sheetData->row as $rowNode) {
            $rowVals = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                $colLetters = preg_replace('/[0-9]/', '', $ref);
                $colIdx = 0;
                for ($i = 0; $i < strlen($colLetters); $i++) {
                    $colIdx = $colIdx * 26 + (ord($colLetters[$i]) - 64);
                }
                $colIdx = max(0, $colIdx - 1);

                $type = (string) $cell['t'];
                $val = isset($cell->v) ? (string) $cell->v : '';
                if ($type === 's' && isset($sharedStrings[(int) $val])) {
                    $val = $sharedStrings[(int) $val];
                } elseif ($type === 'inlineStr' && isset($cell->is->t)) {
                    $val = (string) $cell->is->t;
                }
                $rowVals[$colIdx] = trim($val);
            }
            if (! empty($rowVals)) {
                $maxIdx = max(array_keys($rowVals));
                $line = [];
                for ($c = 0; $c <= $maxIdx; $c++) {
                    $line[] = $rowVals[$c] ?? '';
                }
                $rawRows[] = $line;
            }
        }

        if (empty($rawRows)) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map('trim', array_shift($rawRows));
        $rows = [];
        foreach ($rawRows as $r) {
            $assoc = [];
            foreach ($headers as $idx => $h) {
                if ($h !== '') {
                    $assoc[$h] = isset($r[$idx]) && $r[$idx] !== '' ? $r[$idx] : null;
                }
            }
            if (! empty($assoc)) {
                $rows[] = $assoc;
            }
        }

        return ['headers' => array_values(array_filter($headers)), 'rows' => $rows];
    }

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
        $instance = new $modelClass();
        $table = $instance->getTable();
        $dbColumns = Schema::hasTable($table) ? Schema::getColumnListing($table) : array();
        $customFields = CustomField::where('entity_code', $entityCode)->get()->keyBy('code');
        $customByLabel = CustomField::where('entity_code', $entityCode)->get()->keyBy(fn ($f) => mb_strtolower($f->label));

        $sysAliases = array(
            'название' => 'name', 'наименование' => 'name', 'имя' => 'name', 'фио' => 'name',
            'инн' => 'inn', 'кпп' => 'kpp', 'огрн' => 'ogrn', 'телефон' => 'phone',
            'email' => 'email', 'почта' => 'email', 'адрес' => 'legal_address',
            'госномер' => 'plate_number', 'гос номера' => 'plate_number', 'номер тс' => 'plate_number',
            'марка' => 'brand', 'модель' => 'model', 'vin' => 'vin', 'vin/code' => 'vin',
            'артикул' => 'sku', 'цена' => 'price', 'закупочная цена' => 'purchase_price', 'единица' => 'unit',
            'серийный номер' => 'serial_number', 'скзи' => 'skzi_number', 'номер' => 'number',
            'описание' => 'description', 'комментарий' => 'notes', 'сумма' => 'total_amount',
        );

        $mapping = array();
        foreach ($headers as $header) {
            $lower = mb_strtolower($header);
            $slug = Str::slug($header, '_');
            if ($slug === '') {
                $slug = 'field_' . substr(md5($header), 0, 6);
            }

            if (in_array($lower, $dbColumns, true)) {
                $mapping[] = array('header' => $header, 'target' => $lower, 'label' => $header, 'field_type' => 'text', 'is_new' => false, 'create_field' => false, 'show_in_list' => true);
            } elseif (isset($sysAliases[$lower]) && in_array($sysAliases[$lower], $dbColumns, true)) {
                $mapping[] = array('header' => $header, 'target' => $sysAliases[$lower], 'label' => $header, 'field_type' => 'text', 'is_new' => false, 'create_field' => false, 'show_in_list' => true);
            } elseif ($customFields->has($slug)) {
                $cf = $customFields->get($slug);
                $mapping[] = array('header' => $header, 'target' => "custom:{$cf->code}", 'label' => $cf->label, 'field_type' => $cf->field_type, 'is_new' => false, 'create_field' => false, 'show_in_list' => $cf->show_in_list);
            } elseif ($customByLabel->has($lower)) {
                $cf = $customByLabel->get($lower);
                $mapping[] = array('header' => $header, 'target' => "custom:{$cf->code}", 'label' => $cf->label, 'field_type' => $cf->field_type, 'is_new' => false, 'create_field' => false, 'show_in_list' => $cf->show_in_list);
            } else {
                $guessedType = preg_match('/(дата|срок|замена|поверк|окончан|начал)/iu', $header) ? 'date' : 'text';
                $mapping[] = array(
                    'header' => $header,
                    'target' => "custom:{$slug}",
                    'label' => $header,
                    'field_type' => $guessedType,
                    'is_new' => true,
                    'create_field' => true,
                    'show_in_list' => true,
                );
            }
        }

        return $mapping;
    }
    public static function executeImport(string $entityCode, string $entityLabel, string $modelClass, array $rows, array $mapping): array
    {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        CustomEntity::firstOrCreate(
            array('code' => $entityCode),
            array('label_singular' => $entityLabel, 'label_plural' => $entityLabel, 'is_system' => true, 'show_in_menu' => false)
        );

        $createdFieldsCount = 0;
        $activeMap = array();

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

                CustomField::updateOrCreate(
                    array('entity_code' => $entityCode, 'code' => $code),
                    array(
                        'label' => trim((string) ($item['label'] ?: $header)),
                        'field_type' => $item['field_type'] ?? 'text',
                        'section_name' => 'Импортированные поля',
                        'column_span' => 1,
                        'show_in_list' => (bool) ($item['show_in_list'] ?? true),
                        'show_in_detail' => true,
                        'sort_order' => (CustomField::where('entity_code', $entityCode)->max('sort_order') ?? 0) + 10,
                    )
                );
                $target = "custom:{$code}";
                $createdFieldsCount++;
            } elseif (str_starts_with($target, 'custom:')) {
                $code = substr($target, 7);
                $upd = array();
                if (! empty($item['label'])) {
                    $upd['label'] = trim((string) $item['label']);
                }
                if (! empty($item['field_type'])) {
                    $upd['field_type'] = $item['field_type'];
                }
                if (array_key_exists('show_in_list', $item)) {
                    $upd['show_in_list'] = (bool) $item['show_in_list'];
                }
                if (! empty($upd)) {
                    CustomField::where('entity_code', $entityCode)->where('code', $code)->update($upd);
                }
            }

            $activeMap[$header] = $target;
        }

        $instance = new $modelClass();
        $table = $instance->getTable();
        $hasCustomColumn = Schema::hasColumn($table, 'custom_attributes');
        $importedRows = 0;

        $companyCache = Company::pluck('id', 'name')->toArray();
        $vehicleCache = Vehicle::pluck('id', 'plate_number')->toArray();

        $modelClass::withoutEvents(function () use ($rows, $activeMap, $hasCustomColumn, $entityCode, $modelClass, &$importedRows, &$companyCache, $vehicleCache): void {
            Company::withoutEvents(function () use ($rows, $activeMap, $hasCustomColumn, $entityCode, $modelClass, &$importedRows, &$companyCache, $vehicleCache): void {
                foreach ($rows as $row) {
                    $attrs = array();
                    $customAttrs = array();

                    foreach ($activeMap as $header => $target) {
                        $val = $row[$header] ?? null;
                        if ($val === '' || $val === null) {
                            continue;
                        }
                        $cleanHeader = mb_strtolower($header);
                        if (is_numeric($val) && (float) $val > 25000 && 70000 > (float) $val && preg_match('/(дата|срок|замена|поверк)/iu', $cleanHeader)) {
                            $val = gmdate('Y-m-d', ((int) round((float) $val) - 25569) * 86400);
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

                    if ($entityCode === 'vehicle') {
                        $companyName = trim((string) ($row['Контрагент'] ?? $row['контрагент'] ?? $customAttrs['kontragent'] ?? ''));
                        if ($companyName === '') {
                            $companyName = 'Без контрагента (Импорт)';
                        }
                        if (! isset($companyCache[$companyName])) {
                            $companyCache[$companyName] = Company::firstOrCreate(array('name' => $companyName))->id;
                        }
                        $attrs['company_id'] = $companyCache[$companyName];

                        if (empty($attrs['plate_number'])) {
                            $attrs['plate_number'] = trim((string) ($row['Гос номера'] ?? $row['Госномер'] ?? $customAttrs['gos_nomera'] ?? ('Б/Н-' . ($importedRows + 1))));
                        }

                        $modelClass::updateOrCreate(array('plate_number' => $attrs['plate_number']), $attrs);
                        $importedRows++;
                        continue;
                    }

                    if ($entityCode === 'order') {
                        $rawNum = trim((string) ($row['Номер заявки'] ?? $customAttrs['nomer_zaiavki'] ?? ''));
                        $attrs['number'] = $rawNum !== '' ? $rawNum : ('З-IMP-' . ($importedRows + 1));

                        $companyName = trim((string) ($row['Контрагент'] ?? $customAttrs['kontragent'] ?? ''));
                        if ($companyName === '') {
                            $companyName = 'Частное лицо / Без контрагента';
                        }
                        if (! isset($companyCache[$companyName])) {
                            $companyCache[$companyName] = Company::firstOrCreate(array('name' => $companyName))->id;
                        }
                        $attrs['company_id'] = $companyCache[$companyName];

                        $carRaw = trim((string) ($row['Автомобиль'] ?? $customAttrs['avtomobil'] ?? ''));
                        if ($carRaw !== '') {
                            $parts = array_map('trim', explode('|', $carRaw));
                            $plateCandidate = end($parts) ?: $carRaw;
                            if (isset($vehicleCache[$plateCandidate])) {
                                $attrs['vehicle_id'] = $vehicleCache[$plateCandidate];
                            }
                        }

                        $rawStatus = mb_strtolower(trim((string) ($row['Статус заявки'] ?? $customAttrs['status_zaiavki'] ?? '')));
                        $attrs['status'] = match (true) {
                            str_contains($rawStatus, 'выполн') || str_contains($rawStatus, 'закрыт') || str_contains($rawStatus, 'заверш') => 'completed',
                            str_contains($rawStatus, 'работ') => 'in_progress',
                            str_contains($rawStatus, 'оплат') => 'waiting_payment',
                            str_contains($rawStatus, 'отмен') => 'cancelled',
                            default => 'new',
                        };

                        if (empty($attrs['description'])) {
                            $attrs['description'] = trim((string) ($row['Название заявки'] ?? $customAttrs['nazvanie_zaiavki'] ?? ''));
                        }

                        $modelClass::updateOrCreate(array('number' => $attrs['number']), $attrs);
                        $importedRows++;
                        continue;
                    }

                    if (! empty($attrs)) {
                        $modelClass::create($attrs);
                        $importedRows++;
                    }
                }
            });
        });

        $tick = ((int) Cache::get('obicrm_realtime_tick', 0)) + 1;
        Cache::forever('obicrm_realtime_tick', $tick);
        Cache::forever('obicrm_realtime_last', array(
            'tick' => $tick,
            'entity' => class_basename($modelClass),
            'action' => 'imported',
            'label' => "Импортировано: {$importedRows}",
            'company_id' => null,
        ));

        return array(
            'imported' => $importedRows,
            'created_fields' => $createdFieldsCount,
        );
    }
}