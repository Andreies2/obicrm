<?php

namespace Modules\AiAgents\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Laravel\Sanctum\PersonalAccessToken;
use Modules\AiAgents\Models\AiDialogLog;
use Modules\AiAgents\Models\McpEndpoint;
use Modules\AiAgents\Services\McpToolRegistry;

class McpServerController extends Controller
{
    public function handle(Request $request, string $slug): JsonResponse
    {
        $endpoint = McpEndpoint::where('slug', $slug)->where('is_active', true)->first();
        if (! $endpoint) {
            return response()->json(['jsonrpc' => '2.0', 'error' => ['code' => -32001, 'message' => 'MCP Endpoint не найден или отключён']], 404);
        }

        if ($endpoint->require_auth) {
            $bearer = $request->bearerToken();
            $token = $bearer ? PersonalAccessToken::findToken($bearer) : null;
            if (! $token) {
                return response()->json(['jsonrpc' => '2.0', 'error' => ['code' => -32002, 'message' => 'Неверный или отсутствующий Bearer API-токен']], 401);
            }
        }

        $endpoint->increment('requests_count');
        $endpoint->update(['last_called_at' => now()]);

        $id = $request->input('id');
        $method = (string) $request->input('method');
        $params = (array) $request->input('params', []);

        if ($method === 'initialize') {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => [
                    'protocolVersion' => '2024-11-05',
                    'serverInfo' => ['name' => $endpoint->name, 'version' => '3.0.0', 'description' => $endpoint->public_description ?? ''],
                    'capabilities' => ['tools' => (object) []],
                ],
            ]);
        }

        if ($method === 'tools/list') {
            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => [
                    'tools' => McpToolRegistry::definitions($endpoint->allowed_tools),
                ],
            ]);
        }

        if ($method === 'tools/call') {
            $toolName = (string) ($params['name'] ?? '');
            $arguments = (array) ($params['arguments'] ?? []);

            if (! empty($endpoint->allowed_tools) && ! in_array($toolName, $endpoint->allowed_tools, true)) {
                return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32601, 'message' => "Инструмент {$toolName} запрещён для этого MCP Endpoint"]]);
            }

            $output = McpToolRegistry::execute($toolName, $arguments);

            AiDialogLog::create([
                'channel' => "mcp:{$slug}",
                'user_message' => "MCP tool: {$toolName} " . json_encode($arguments, JSON_UNESCAPED_UNICODE),
                'assistant_reply' => json_encode($output, JSON_UNESCAPED_UNICODE),
                'status' => 'success',
            ]);

            return response()->json([
                'jsonrpc' => '2.0',
                'id' => $id,
                'result' => [
                    'content' => [
                        ['type' => 'text', 'text' => json_encode($output, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)],
                    ],
                ],
            ]);
        }

        return response()->json(['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => -32601, 'message' => "Метод {$method} не поддерживается"]]);
    }
}