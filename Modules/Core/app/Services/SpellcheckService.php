<?php

namespace Modules\Core\Services;

use Modules\AiAgents\Models\AiAgent;
use Modules\AiAgents\Services\AiAgentEngineService;

class SpellcheckService
{
    public static function proofread(string $text): array
    {
        $clean = trim($text);
        if ($clean === '') {
            return ['ok' => false, 'corrected' => '', 'notes' => 'Введите текст для проверки.'];
        }

        // Базовая типографика и очистка двойных пробелов
        $typographed = preg_replace('/[ \t]{2,}/u', ' ', $clean);
        $typographed = preg_replace('/\s+([,.;:!?])/u', '$1', $typographed);

        $agent = AiAgent::where('is_active', true)->first();
        if (! $agent) {
            return [
                'ok' => true,
                'corrected' => $typographed,
                'notes' => 'Выполнена базовая корректура пробелов и знаков препинания (активный ИИ-агент не подключён).',
            ];
        }

        $prompt = "Выступи как профессиональный корректор и редактор делового русского языка. Исправь орфографические, пунктуационные и стилистические ошибки в тексте ниже, сохранив смысл и термины. Верни ТОЛЬКО исправленный текст без лишних комментариев:\n\n{$typographed}";
        $res = AiAgentEngineService::ask($agent, $prompt, 'spellcheck');

        if ($res['ok'] && ! empty($res['reply'])) {
            return [
                'ok' => true,
                'corrected' => trim($res['reply']),
                'notes' => 'Проверено ИИ-корректором (' . $agent->name . ').',
            ];
        }

        return [
            'ok' => true,
            'corrected' => $typographed,
            'notes' => 'Применена базовая корректура.',
        ];
    }
}