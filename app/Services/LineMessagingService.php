<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class LineMessagingService
{
    public function configured(): bool
    {
        return filled(config('services.line.channel_access_token'));
    }

    public function ownerConfigured(): bool
    {
        return $this->configured() && filled($this->ownerUserId());
    }

    public function ownerUserId(): ?string
    {
        return config('services.line.owner_user_id')
            ?: Setting::query()->where('group', 'LINE')->where('key', 'owner_user_id')->value('value');
    }

    public function push(string $userId, string $message): Response
    {
        return Http::withToken(config('services.line.channel_access_token'))
            ->acceptJson()
            ->post('https://api.line.me/v2/bot/message/push', [
                'to' => $userId,
                'messages' => [
                    ['type' => 'text', 'text' => $message],
                ],
            ])
            ->throw();
    }

    /**
     * @param  array<int, array<string, mixed>>  $messages
     */
    public function reply(string $replyToken, array $messages): Response
    {
        return Http::withToken(config('services.line.channel_access_token'))
            ->acceptJson()
            ->post('https://api.line.me/v2/bot/message/reply', [
                'replyToken' => $replyToken,
                'messages' => $messages,
            ])
            ->throw();
    }

    public function replyText(string $replyToken, string $message): Response
    {
        return $this->reply($replyToken, [
            ['type' => 'text', 'text' => $message],
        ]);
    }

    public function messageContent(string $messageId): Response
    {
        return Http::withToken(config('services.line.channel_access_token'))
            ->get("https://api-data.line.me/v2/bot/message/{$messageId}/content")
            ->throw();
    }
}
