<?php

namespace Modules\AiAgents\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\AiAgents\Models\AiAgent;
use Modules\AiAgents\Models\AiDialogLog;
use Modules\AiAgents\Models\AiKnowledgeEntry;
use Throwable;

class AiAgentEngineService
{
    public static function testConnection(AiAgent $agent): array
    {
        try {
            if ($agent->provider === 'yandexgpt') {
                if (empty($agent->folder_id) || empty($agent->yandex_api_key)) {
                    throw new \RuntimeException('Не заполнен Folder ID или API-ключ Yandex Cloud.');
                }
                $reply = self::callYandexGpt($agent, 'Проверка связи. Ответь одним словом: ОК.', []);
            } else {
                if (empty($agent->credentials)) {
                    throw new \RuntimeException('Не заполнен Ключ авторизации GigaChat.');
                }
                self::getGigaChatToken($agent);
                $reply = 'Токен GigaChat получен';
            }

            $agent->update([
                'connection_status' => 'connected',
                'last_checked_at' => now(),
                'last_error' => null,
            ]);

            return ['ok' => true, 'message' => "Подключено ({$reply})"];
        } catch (Throwable $e) {
            $agent->update([
                'connection_status' => 'error',
                'last_checked_at' => now(),
                'last_error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private static function sslOption(AiAgent $agent): bool|string
    {
        if (! $agent->verify_ssl) {
            return false;
        }
        if (! empty($agent->ca_cert_path) && file_exists(base_path($agent->ca_cert_path))) {
            return base_path($agent->ca_cert_path);
        }
        return true;
    }

    private static function getGigaChatToken(AiAgent $agent): string
    {
        $res = Http::withOptions(['verify' => self::sslOption($agent)])
            ->timeout(20)
            ->asForm()
            ->withHeaders([
                'Authorization' => 'Basic ' . trim((string) $agent->credentials),
                'RqUID' => (string) Str::uuid(),
                'Accept' => 'application/json',
            ])
            ->post('https://sberbank.ru', [
                'scope' => $agent->gigachat_scope ?: 'GIGACHAT_API_PERS',
            ]);

        $res->throw();
        $token = $res->json('access_token');
        if (empty($token)) {
            throw new \RuntimeException('GigaChat не вернул access_token.');
        }

        return $token;
    }

    private static function callGigaChat(AiAgent $agent, string $systemPrompt, string $userMessage, string $model): array
    {
        $token = self::getGigaChatToken($agent);
        $baseUrl = rtrim($agent->api_url ?: 'https://sberbank.ru', '/');
        if (str_contains($baseUrl, 'api.giga.chat')) {
            $baseUrl = 'https://sberbank.ru';
        }

        $res = Http::withOptions(['verify' => self::sslOption($agent)])
            ->timeout(30)
            ->withToken($token)
            ->post("{$baseUrl}/api/v1/chat/completions", [
                'model' => $model ?: 'GigaChat-Pro',
                'temperature' => (float) ($agent->temperature ?? 0.2),
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userMessage],
                ],
            ]);

        $res->throw();
        $reply = (string) ($res->json('choices.0.message.content') ?? 'Пустой ответ модели.');
        $tokens = (int) ($res->json('usage.total_tokens') ?? 0);

        return ['reply' => $reply, 'tokens' => $tokens];
    }

    private static function callYandexGpt(AiAgent $agent, string $userMessage, array $prefixMessages = [], ?string $model = null): string
    {
        $folderId = trim((string) $agent->folder_id);
        $apiKey = trim((string) $agent->yandex_api_key);
        $modelName = $model ?: $agent->model_name ?: 'yandexgpt-lite';

        $messages = array_merge($prefixMessages, [
            ['role' => 'user', 'text' => $userMessage],
        ]);

        $res = Http::timeout(30)
            ->withHeaders([
                'Authorization' => "Api-Key {$apiKey}",
                'x-folder-id' => $folderId,
            ])
            ->post('https://yandex.net', [
                'modelUri' => "gpt://{$folderId}/{$modelName}/latest",
                'completionOptions' => [
                    'stream' => false,
                    'temperature' => (float) ($agent->temperature ?? 0.2),
                    'maxTokens' => 1500,
                ],
                'messages' => $messages,
            ]);

        $res->throw();
        return (string) ($res->json('result.alternatives.0.message.text') ?? 'Пустой ответ YandexGPT.');
    }
    public static function ask(AiAgent $agent, string $userMessage, string $channel = 'widget'): array
    {
        $systemContext = self::buildSystemPrompt($agent, $userMessage);

        try {
            $result = self::dispatchToProvider($agent, $agent->provider, $agent->model_name, $systemContext, $userMessage);
        } catch (Throwable $primaryError) {
            if ($agent->fallback_enabled && ! empty($agent->fallback_provider)) {
                try {
                    $result = self::dispatchToProvider(
                        $agent,
                        $agent->fallback_provider,
                        $agent->fallback_model ?: 'yandexgpt-lite',
                        $systemContext,
                        $userMessage
                    );
                } catch (Throwable $fallbackError) {
                    return self::logAndFail($agent, $userMessage, $channel, $fallbackError->getMessage());
                }
            } else {
                return self::logAndFail($agent, $userMessage, $channel, $primaryError->getMessage());
            }
        }

        AiDialogLog::create([
            'ai_agent_id' => $agent->id,
            'user_id' => Auth::id(),
            'channel' => $channel,
            'user_message' => $userMessage,
            'assistant_reply' => $result['reply'],
            'tokens_used' => $result['tokens'],
            'status' => 'success',
        ]);

        return ['ok' => true, 'reply' => $result['reply']];
    }

    private static function dispatchToProvider(AiAgent $agent, string $provider, string $model, string $systemPrompt, string $userMessage): array
    {
        if ($provider === 'yandexgpt') {
            $text = self::callYandexGpt($agent, $userMessage, [['role' => 'system', 'text' => $systemPrompt]], $model);
            return ['reply' => $text, 'tokens' => 0];
        }

        return self::callGigaChat($agent, $systemPrompt, $userMessage, $model);
    }

    private static function buildSystemPrompt(AiAgent $agent, string $userMessage): string
    {
        $base = $agent->system_prompt ?: 'Ты ИИ-ассистент ObiCRM. Отвечай кратко, точно и по делу на русском языке, опираясь на данные из базы знаний и CRM.';

        $kbItems = AiKnowledgeEntry::where('is_approved', true)
            ->where(fn ($q) => $q->whereNull('ai_agent_id')->orWhere('ai_agent_id', $agent->id))
            ->latest('id')
            ->limit(15)
            ->get();

        $kbBlock = '';
        if ($kbItems->isNotEmpty()) {
            $lines = $kbItems->map(fn ($e) => "- [{$e->topic}] Вопрос: {$e->question_pattern} -> Ответ: {$e->answer_solution}")->implode("\n");
            $kbBlock = "\n\nБаза знаний компании:\n{$lines}";
        }

        $crmContext = self::gatherCrmContext($userMessage);

        return $base . $kbBlock . $crmContext;
    }

    private static function gatherCrmContext(string $query): string
    {
        $words = array_filter(preg_split('/[\s,.;:!?]+/u', trim($query)), fn ($w) => mb_strlen($w) >= 3);
        $blocks = [];

        foreach (array_slice($words, 0, 4) as $word) {
            $companies = McpToolRegistry::execute('search_companies', ['query' => $word]);
            if (! empty($companies)) {
                $blocks[] = 'Найденные контрагенты: ' . json_encode($companies, JSON_UNESCAPED_UNICODE);
            }
            $vehicles = McpToolRegistry::execute('search_vehicles', ['plate_number' => $word]);
            if (! empty($vehicles)) {
                $blocks[] = 'Найденный транспорт: ' . json_encode($vehicles, JSON_UNESCAPED_UNICODE);
            }
            $serials = McpToolRegistry::execute('check_serial_number', ['serial_number' => $word]);
            if (! empty($serials)) {
                $blocks[] = 'Серийные номера СКЗИ/ТО: ' . json_encode($serials, JSON_UNESCAPED_UNICODE);
            }
        }

        $orders = McpToolRegistry::execute('list_orders', []);
        if (! empty($orders)) {
            $blocks[] = 'Последние заявки в CRM: ' . json_encode(array_slice($orders, 0, 5), JSON_UNESCAPED_UNICODE);
        }

        return empty($blocks) ? '' : "\n\nАктуальные данные из базы ObiCRM:\n" . implode("\n", array_unique($blocks));
    }

    private static function logAndFail(AiAgent $agent, string $userMessage, string $channel, string $error): array
    {
        AiDialogLog::create([
            'ai_agent_id' => $agent->id,
            'user_id' => Auth::id(),
            'channel' => $channel,
            'user_message' => $userMessage,
            'status' => 'error',
            'error_message' => $error,
        ]);

        return ['ok' => false, 'reply' => "Ошибка обращения к ИИ: {$error}"];
    }
}