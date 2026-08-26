<?php

namespace App\Http\Controllers;

use App\Models\LineWebhookEvent;
use App\Models\TenantLineLinkToken;
use App\Services\LineMessagingService;
use App\Services\LineSlipSubmissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LineWebhookController extends Controller
{
    public function status(): JsonResponse
    {
        return response()->json([
            'message' => 'LINE webhook endpoint is ready. LINE will call this URL with POST.',
            'post_signature_verification' => filled(config('services.line.channel_secret')),
            'channel_access_token_configured' => filled(config('services.line.channel_access_token')),
        ]);
    }

    public function __invoke(Request $request, LineMessagingService $line, LineSlipSubmissionService $lineSlipSubmission): JsonResponse
    {
        $secret = config('services.line.channel_secret');
        $signature = (string) $request->header('X-Line-Signature');
        $body = $request->getContent();

        if (! $secret || ! hash_equals(base64_encode(hash_hmac('sha256', $body, $secret, true)), $signature)) {
            return response()->json(['message' => 'invalid signature'], 403);
        }

        foreach ($request->input('events', []) as $event) {
            $userId = data_get($event, 'source.userId');
            $replyToken = data_get($event, 'replyToken');
            $messageType = data_get($event, 'message.type');
            $messageId = data_get($event, 'message.id');
            $text = trim((string) data_get($event, 'message.text'));

            LineWebhookEvent::query()->create([
                'event_type' => data_get($event, 'type'),
                'user_id' => $userId,
                'reply_token' => data_get($event, 'replyToken'),
                'message_text' => $text ?: null,
                'payload' => $event,
                'received_at' => now(),
            ]);

            if (! $userId || ! str_starts_with(strtoupper($text), 'LINK ')) {
                if ($userId && $replyToken && $messageType === 'image' && $messageId) {
                    $lineSlipSubmission->handleImage($userId, $replyToken, $messageId);
                }

                continue;
            }

            $token = TenantLineLinkToken::query()
                ->with('tenant')
                ->where('token', trim(substr($text, 5)))
                ->whereNull('used_at')
                ->where('expires_at', '>', now())
                ->first();

            if ($token) {
                $token->tenant->update(['line_user_id' => $userId]);
                $token->update(['used_at' => now()]);

                if ($replyToken && $line->configured()) {
                    $line->replyText($replyToken, 'ผูก LINE กับผู้เช่า '.$token->tenant->full_name.' เรียบร้อยแล้ว');
                }
            } elseif ($replyToken && $line->configured()) {
                $line->replyText($replyToken, 'รหัส LINK ไม่ถูกต้อง หมดอายุ หรือถูกใช้ไปแล้ว');
            }
        }

        return response()->json(['message' => 'ok']);
    }
}
