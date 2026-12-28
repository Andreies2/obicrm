<?php

namespace Modules\Studio\Filament\Actions;

use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Modules\Studio\Models\CustomField;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SmartExportAction
{
    public static function make(string $entityCode, string $entityLabel, string $modelClass): Action
    {
        return Action::make('smart_export')
            ->label('Экспорт CSV')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('gray')
            ->action(function () use ($entityCode, $modelClass): StreamedResponse {
                /** @var Model $instance */
                $instance = new $modelClass();
                $table = $instance->getTable();
                $dbColumns = Schema::hasTable($table) ? Schema::getColumnListing($table) : [];
                $skip = ['password', 'remember_token', 'deleted_at', 'custom_attributes'];
                $sysCols = array_values(array_diff($dbColumns, $skip));

                $customFields = CustomField::where('entity_code', $entityCode)
                    ->orderBy('sort_order')
                    ->get();

                $headers = $sysCols;
                foreach ($customFields as $cf) {
                    $headers[] = $cf->label;
                }

                $fileName = "{$entityCode}_export_" . now()->format('Y-m-d_H-i') . '.csv';

                return response()->streamDownload(function () use ($modelClass, $sysCols, $customFields, $headers): void {
                    $out = fopen('php://output', 'w');
                    // UTF-8 BOM для корректного открытия русских букв в Excel
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, $headers, ';');

                    $modelClass::query()->chunk(500, function ($records) use ($out, $sysCols, $customFields): void {
                        foreach ($records as $record) {
                            $row = [];
                            foreach ($sysCols as $col) {
                                $val = $record->{$col} ?? '';
                                $row[] = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : (string) $val;
                            }
                            $custom = is_array($record->custom_attributes) ? $record->custom_attributes : [];
                            foreach ($customFields as $cf) {
                                $val = $custom[$cf->code] ?? '';
                                $row[] = is_array($val) ? implode(', ', $val) : (string) $val;
                            }
                            fputcsv($out, $row, ';');
                        }
                    });

                    fclose($out);
                }, $fileName, [
                    'Content-Type' => 'text/csv; charset=UTF-8',
                ]);
            });
    }
}