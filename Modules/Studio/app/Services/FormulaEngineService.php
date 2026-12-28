<?php

namespace Modules\Studio\Services;

use Modules\Studio\Models\CustomEntity;

class FormulaEngineService
{
    public static function applyBeforeSave(string $entityCode, array $data): array
    {
        $entity = CustomEntity::where('code', $entityCode)->first();
        if (! $entity || blank($entity->before_save_formula)) {
            return $data;
        }

        $lines = preg_split("/\r\n|\n|\r/", (string) $entity->before_save_formula);
        foreach ($lines as $line) {
            $line = trim(rtrim(trim($line), ';'));
            if ($line === '' || str_starts_with($line, '//') || ! str_contains($line, '=')) {
                continue;
            }

            [$target, $expr] = array_map('trim', explode('=', $line, 2));
            if ($target === '' || $expr === '') {
                continue;
            }

            // Поддержка string\concatenate(...) как в EspoCRM
            if (preg_match('/^string\\\\concatenate\((.+)\)$/iu', $expr, $m)) {
                $parts = str_getcsv($m[1], ',');
                $out = '';
                foreach ($parts as $p) {
                    $p = trim($p);
                    if ((str_starts_with($p, "'") && str_ends_with($p, "'")) || (str_starts_with($p, '"') && str_ends_with($p, '"'))) {
                        $out .= substr($p, 1, -1);
                    } else {
                        $out .= (string) ($data[$p] ?? '');
                    }
                }
                $data[$target] = $out;
                continue;
            }

            // Поддержка арифметики: price * quantity + delivery
            $evalExpr = preg_replace_callback('/\b([a-zA-Z_][a-zA-Z0-9_]*)\b/', function ($matches) use ($data) {
                $key = $matches[1];
                $val = $data[$key] ?? 0;
                return is_numeric($val) ? (string) $val : '0';
            }, $expr);

            if (preg_match('/^[0-9\+\-\*\/\(\)\.\s]+$/', $evalExpr)) {
                try {
                    $data[$target] = eval("return ({$evalExpr});");
                } catch (\Throwable) {
                }
            }
        }

        return $data;
    }
}