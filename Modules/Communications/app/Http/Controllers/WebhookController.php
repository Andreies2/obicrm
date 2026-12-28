<?php

namespace Modules\Communications\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Modules\AiAgents\Models\AiAgent;
use Modules\AiAgents\Services\AiAgentEngineService;
use Modules\Communications\Models\CommunicationChannel;
use Modules\Communications\Models\CommunicationMessage;
use Modules\Orders\Models\Order;

class WebhookController extends Controller
{
    public function telegram(Request $request, int $channelId): JsonResponse
    {
        $channel = CommunicationChannel::where('id', $channelId)->where('driver', 'telegram')->where('is_active', true)->firstOrFail();
        $msg = $request->input('message');
        if (! is_array($msg) || empty($msg['text'])) {
            return response()->json(['ok' => true]);
        }

        $chatId = (string) ($msg['chat']['id'] ?? '');
        $sender = trim(($msg['from']['first_name'] ?? '') . ' ' . ($msg['from']['last_name'] ?? '')) ?: ($msg['from']['username'] ?? 'Клиент Telegram');
        $text = (string) $msg['text'];

        $reply = $this->processIncoming($channel, $chatId, $sender, $text, 'telegram');
        if ($reply && ! empty($channel->bot_token)) {
            Http::post("https://telegram.org{$channel->bot_token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $reply,
            ]);
        }

        return response()->json(['ok' => true]);
    }

    public function max(Request $request, int $channelId): JsonResponse
    {
        $channel = CommunicationChannel::where('id', $channelId)->where('driver', 'max')->where('is_active', true)->firstOrFail();
        $text = (string) ($request->input('message.body.text') ?? $request->input('text') ?? '');
        if ($text === '') {
            return response()->json(['ok' => true]);
        }

        $chatId = (string) ($request->input('message.recipient.chat_id') ?? $request->input('chat_id') ?? '');
        $sender = (string) ($request->input('message.sender.name') ?? 'Клиент MAX');

        $reply = $this->processIncoming($channel, $chatId, $sender, $text, 'max');
        if ($reply && ! empty($channel->bot_token) && $chatId !== '') {
            Http::withToken($channel->bot_token)->post("https://max.ru{$chatId}", [
                'text' => $reply,
            ]);
        }

        return response()->json(['ok' => true]);
    }

    public function vk(Request $request, int $channelId): Response
    {
        $channel = CommunicationChannel::where('id', $channelId)->where('driver', 'vk')->where('is_active', true)->firstOrFail();
        if ($request->input('type') === 'confirmation') {
            return response((string) $channel->secret_token, 200);
        }

        if ($request->input('type') === 'message_new') {
            $obj = (array) $request->input('object.message', []);
            $text = (string) ($obj['text'] ?? '');
            $peerId = (string) ($obj['peer_id'] ?? '');
            if ($text !== '') {
                $reply = $this->processIncoming($channel, $peerId, "VK ID {$peerId}", $text, 'vk');
                if ($reply && ! empty($channel->bot_token)) {
                    Http::asForm()->post('https://vk.com', [
                        'peer_id' => $peerId,
                        'message' => $reply,
                        'random_id' => random_int(1, 2147483647),
                        'access_token' => $channel->bot_token,
                        'v' => '5.199',
                    ]);
                }
            }
        }

        return response('ok', 200);
    }

    private function processIncoming(CommunicationChannel $channel, string $chatId, string $sender, string $text, string $source): ?string
    {
        $orderId = null;
        if ($channel->auto_create_order) {
            $order = Order::create([
                'number' => 'З-' . now()->format('Y') . '-' . str_pad((string) (Order::max('id') + 1), 5, '0', STR_PAD_LEFT),
                'source' => 'bot',
                'status' => 'new',
                'description' => "[{$channel->name} / {$sender}]: {$text}",
            ]);
            $orderId = $order->id;
        }

        CommunicationMessage::create([
            'channel_id' => $channel->id,
            'order_id' => $orderId,
            'direction' => 'incoming',
            'external_chat_id' => $chatId,
            'sender_name' => $sender,
            'body' => $text,
        ]);

        if ($channel->ai_auto_reply) {
            $agent = AiAgent::where('is_active', true)->first();
            if ($agent) {
                $res = AiAgentEngineService::ask($agent, $text, $source);
                if ($res['ok']) {
                    CommunicationMessage::create([
                        'channel_id' => $channel->id,
                        'order_id' => $orderId,
                        'direction' => 'outgoing',
                        'external_chat_id' => $chatId,
                        'sender_name' => $agent->name,
                        'body' => $res['reply'],
                    ]);
                    return $res['reply'];
                }
            }
        }

        return $orderId ? "Ваше обращение принято. Создана заявка №{$order->number}." : null;
    }
}