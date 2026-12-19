<?php

namespace App\Services\AI;

use App\Models\AiSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

class InternalAiClient
{
    public function generateReply(AiSetting $settings, array $payload): array
    {
        $endpoint = trim((string) ($settings->endpoint_url ?? config('ai.internal_endpoint', '')));
        if ($endpoint === '') {
            return [
                'handoff' => true,
                'reason' => 'AI endpoint is not configured.',
            ];
        }

        $timeout = max(5, (int) config('ai.request_timeout_seconds', 20));
        $retries = max(0, (int) config('ai.max_retries', 1));

        $request = Http::timeout($timeout)->acceptJson();
        $apiKey = $settings->apiKey();
        if (!empty($apiKey)) {
            $request = $request->withToken($apiKey);
        }

        $startedAt = microtime(true);
        try {
            $response = $request
                ->retry($retries, 300)
                ->post($endpoint, $payload);
        } catch (Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            return [
                'handoff' => true,
                'reason' => 'AI service timeout/error.',
                'error' => $e->getMessage(),
                'latency_ms' => $latencyMs,
            ];
        }
        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        if (!$response->ok()) {
            return [
                'handoff' => true,
                'reason' => 'AI service request failed.',
                'error' => $response->body(),
                'latency_ms' => $latencyMs,
            ];
        }

        $json = $response->json() ?: [];
        $reply = trim((string) ($json['reply'] ?? ''));
        $confidence = is_numeric($json['confidence'] ?? null)
            ? (float) $json['confidence']
            : null;
        $handoff = (bool) ($json['handoff'] ?? false);
        $reason = isset($json['reason']) ? (string) $json['reason'] : null;

        return [
            'reply' => $reply,
            'confidence' => $confidence,
            'handoff' => $handoff,
            'reason' => $reason,
            'raw' => $json,
            'latency_ms' => $latencyMs,
        ];
    }
}
