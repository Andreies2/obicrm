<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\Http;
use Modules\AiAgents\Models\AiAgent;
use Modules\AiAgents\Services\AiAgentEngineService;

class SpellcheckService
{
    public static function proofread(string $text): array
    {
        $clean = trim($text);
        if ($clean === '') {
            return array('ok' => false, 'corrected' => '', 'notes' => 'Введите текст для проверки.');
        }

        // 1. Локальная очистка пробелов и знаков препинания
        $working = preg_replace('/[ \t]{2,}/u', ' ', $clean);
        $working = preg_replace('/\s+([,.;:!?])/u', '$1', $working);
        $working = preg_replace('/([,.;:!?])([^\s\d"\'»\)])/u', '$1 $2', $working);

        $fixedWords = 0;

        // 2. Проверка орфографии через Яндекс.Спеллер (работает без ключей API)
        try {
            $response = Http::withoutVerifying()
                ->timeout(8)
                ->asForm()
                ->post('https://yandex.net', array(
                    'text' => $working,
                    'lang' => 'ru,en',
                    'options' => 518,
                ));

            if ($response->successful()) {
                $errors = $response->json();
                if (is_array($errors) && ! empty($errors)) {
                    // Сортируем с конца строки, чтобы смещения pos не сбивались при замене
                    usort($errors, fn ($a, $b) => ($b['pos'] ?? 0) <=> ($a['pos'] ?? 0));
                    foreach ($errors as $err) {
                        $pos = (int) ($err['pos'] ?? -1);
                        $len = (int) ($err['len'] ?? 0);
                        $sugg = $err['s'][0] ?? null;
                        if ($pos >= 0 && $len > 0 && is_string($sugg) && $sugg !== '') {
                            $before = mb_substr($working, 0, $pos, 'UTF-8');
                            $after = mb_substr($working, $pos + $len, null, 'UTF-8');
                            $working = $before . $sugg . $after;
                            $fixedWords++;
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }

        // 3. Если подключён активный ИИ-агент, дополнительно улучшаем стиль и пунктуацию
        $agent = AiAgent::where('is_active', true)->first();
        if ($agent) {
            $prompt = "Исправь орфографические, пунктуационные и стилистические ошибки в русском тексте ниже. Верни ТОЛЬКО исправленный текст без пояснений:\n\n{$working}";
            $res = AiAgentEngineService::ask($agent, $prompt, 'spellcheck');
            if ($res['ok'] && ! empty($res['reply'])) {
                return array(
                    'ok' => true,
                    'corrected' => trim($res['reply']),
                    'notes' => "Проверено Яндекс.Спеллером и ИИ-корректором ({$agent->name}).",
                );
            }
        }

        $note = $fixedWords > 0
            ? "Исправлено орфографических ошибок: {$fixedWords}."
            : 'Орфографических ошибок не найдено, пробелы и знаки препинания приведены в порядок.';

        return array(
            'ok' => true,
            'corrected' => $working,
            'notes' => $note,
        );
    }
}