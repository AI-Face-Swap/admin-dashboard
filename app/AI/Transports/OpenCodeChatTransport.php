<?php

namespace App\AI\Transports;

use App\AI\Contracts\ChatTransportInterface;
use App\AI\DTOs\ChatCompletionResult;
use App\AI\Exceptions\AIGenerationFailedException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * OpenAI-compatible chat transport for OpenCode Go (used by Astrology RAG chat).
 */
class OpenCodeChatTransport implements ChatTransportInterface
{
    public const SLUG = 'opencode-go';

    public function providerSlug(): string
    {
        return self::SLUG;
    }

    public function complete(
        string $model,
        string $fullPrompt,
        ?string $systemPrompt = null,
        ?string $userPrompt = null,
        ?string $imageUrl = null,
        ?string $responseType = null,
    ): ChatCompletionResult {
        $config = config('ai.providers.opencode_go', []);
        $baseUrl = rtrim((string) ($config['base_url'] ?? config('services.rag.chat.url', '')), '/');
        $apiKey = (string) ($config['api_key'] ?? config('services.rag.chat.key', ''));
        $sessionHeader = (string) ($config['session_header'] ?? config('services.rag.chat.session_header', ''));

        if ($baseUrl === '' || $apiKey === '') {
            throw new AIGenerationFailedException(
                'OpenCode Go chat provider is not configured (RAG_CHAT_URL / RAG_CHAT_API_KEY).'
            );
        }

        $headers = $sessionHeader !== ''
            ? [$sessionHeader => 'ses_'.Str::ulid()]
            : [];

        $messages = [];
        if ($systemPrompt !== null && trim($systemPrompt) !== '') {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
            $messages[] = ['role' => 'user', 'content' => $userPrompt !== null && trim($userPrompt) !== '' ? $userPrompt : $fullPrompt];
        } else {
            $messages[] = ['role' => 'user', 'content' => $fullPrompt];
        }

        $payload = [
            'model' => $model,
            'messages' => $messages,
        ];

        $response = Http::baseUrl($baseUrl)
            ->withToken($apiKey)
            ->withUserAgent(Str::slug((string) config('app.name', 'htut-ai')).'-rag/1.0')
            ->withHeaders($headers)
            ->connectTimeout(5)
            ->timeout(120)
            ->acceptJson()
            ->post('/chat/completions', $payload);

        if (! $response->successful()) {
            $errorBody = $response->json() ?? $response->body();
            Log::error('OpenCode Go LLM Chat request failed', [
                'status' => $response->status(),
                'base_url' => $baseUrl,
                'model' => $model,
                'error' => $errorBody,
            ]);

            throw new AIGenerationFailedException(
                "OpenCode Go LLM request failed with HTTP {$response->status()}: ".json_encode($errorBody),
                null,
                is_array($errorBody) ? $errorBody : ['body' => $errorBody],
            );
        }

        $responseData = $response->json() ?? [];
        $rawContent = (string) ($responseData['choices'][0]['message']['content'] ?? '');
        $usage = $responseData['usage'] ?? [];
        $promptTokens = (int) ($usage['prompt_tokens'] ?? 0);
        $completionTokens = (int) ($usage['completion_tokens'] ?? 0);
        $totalTokens = (int) ($usage['total_tokens'] ?? ($promptTokens + $completionTokens));

        return new ChatCompletionResult(
            rawContent: $rawContent,
            requestId: $responseData['id'] ?? null,
            promptTokens: $promptTokens,
            completionTokens: $completionTokens,
            totalTokens: $totalTokens,
            costUsd: $this->calculateCostUsd($promptTokens, $completionTokens),
            rawResponse: is_array($responseData) ? $responseData : [],
        );
    }

    /**
     * True SSE streaming completion from OpenCode Go so tokens flow within seconds
     * and clients/proxies never hit 60s idle timeouts on long Burmese responses.
     *
     * @param  callable(string): void  $onDelta
     *
     * @throws AIGenerationFailedException
     */
    public function streamComplete(
        string $model,
        string $fullPrompt,
        callable $onDelta,
        ?string $systemPrompt = null,
        ?string $userPrompt = null,
        ?string $imageUrl = null,
        ?string $responseType = null,
    ): ChatCompletionResult {
        $config = config('ai.providers.opencode_go', []);
        $baseUrl = rtrim((string) ($config['base_url'] ?? config('services.rag.chat.url', '')), '/');
        $apiKey = (string) ($config['api_key'] ?? config('services.rag.chat.key', ''));
        $sessionHeader = (string) ($config['session_header'] ?? config('services.rag.chat.session_header', ''));

        if ($baseUrl === '' || $apiKey === '') {
            throw new AIGenerationFailedException(
                'OpenCode Go chat provider is not configured (RAG_CHAT_URL / RAG_CHAT_API_KEY).'
            );
        }

        $headers = $sessionHeader !== ''
            ? [$sessionHeader => 'ses_'.Str::ulid()]
            : [];

        $messages = [];
        if ($systemPrompt !== null && trim($systemPrompt) !== '') {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
            $messages[] = ['role' => 'user', 'content' => $userPrompt !== null && trim($userPrompt) !== '' ? $userPrompt : $fullPrompt];
        } else {
            $messages[] = ['role' => 'user', 'content' => $fullPrompt];
        }

        $payload = [
            'model' => $model,
            'messages' => $messages,
            'stream' => true,
        ];

        $response = Http::baseUrl($baseUrl)
            ->withToken($apiKey)
            ->withUserAgent(Str::slug((string) config('app.name', 'htut-ai')).'-rag/1.0')
            ->withHeaders(array_merge($headers, ['Accept' => 'text/event-stream']))
            ->withOptions(['stream' => true])
            ->connectTimeout(10)
            ->timeout(180)
            ->post('/chat/completions', $payload);

        if (! $response->successful()) {
            $errorBody = $response->json() ?? $response->body();
            Log::error('OpenCode Go LLM streaming request failed', [
                'status' => $response->status(),
                'base_url' => $baseUrl,
                'model' => $model,
                'error' => $errorBody,
            ]);

            throw new AIGenerationFailedException(
                "OpenCode Go LLM request failed with HTTP {$response->status()}: ".json_encode($errorBody),
                null,
                is_array($errorBody) ? $errorBody : ['body' => $errorBody],
            );
        }

        $body = $response->toPsrResponse()->getBody();
        $lineBuffer = '';
        $fullContent = '';
        $requestId = null;
        $promptTokens = 0;
        $completionTokens = 0;
        $totalTokens = 0;

        // Hold back trailing tag marker so [RELATED_QUESTIONS] never flashes during live streaming
        $tagMarker = '[RELATED_QUESTIONS]';
        $pendingOutput = '';
        $inRelatedBlock = false;
        $isTesting = app()->environment('testing');

        $flushSafe = static function (string $delta) use ($onDelta, $tagMarker, &$pendingOutput, &$inRelatedBlock): void {
            if ($inRelatedBlock || $delta === '') {
                return;
            }

            $pendingOutput .= $delta;

            $markerPos = strpos($pendingOutput, $tagMarker);
            if ($markerPos !== false) {
                $before = rtrim(substr($pendingOutput, 0, $markerPos));
                if ($before !== '') {
                    $onDelta($before);
                }
                $pendingOutput = '';
                $inRelatedBlock = true;

                return;
            }

            // Keep up to strlen($tagMarker) - 1 chars if a '[' might start the marker
            $lastBracket = strrpos($pendingOutput, '[');
            if ($lastBracket !== false) {
                $tail = substr($pendingOutput, $lastBracket);
                if (str_starts_with($tagMarker, $tail)) {
                    $safe = substr($pendingOutput, 0, $lastBracket);
                    if ($safe !== '') {
                        $onDelta($safe);
                    }
                    $pendingOutput = $tail;

                    return;
                }
            }

            $onDelta($pendingOutput);
            $pendingOutput = '';
        };

        while (! $body->eof()) {
            if (! $isTesting && connection_aborted()) {
                break;
            }

            $chunk = $body->read(1024);
            if ($chunk === '') {
                continue;
            }

            $lineBuffer .= $chunk;

            while (($newlinePos = strpos($lineBuffer, "\n")) !== false) {
                $line = trim(substr($lineBuffer, 0, $newlinePos));
                $lineBuffer = substr($lineBuffer, $newlinePos + 1);

                if ($line === '' || str_starts_with($line, ':') || ! str_starts_with($line, 'data:')) {
                    continue;
                }

                $dataStr = trim(substr($line, 5));
                if ($dataStr === '[DONE]') {
                    break 2;
                }

                $decoded = json_decode($dataStr, true);
                if (! is_array($decoded)) {
                    continue;
                }

                if ($requestId === null && ! empty($decoded['id'])) {
                    $requestId = (string) $decoded['id'];
                }

                if (isset($decoded['usage']) && is_array($decoded['usage'])) {
                    $promptTokens = (int) ($decoded['usage']['prompt_tokens'] ?? $promptTokens);
                    $completionTokens = (int) ($decoded['usage']['completion_tokens'] ?? $completionTokens);
                    $totalTokens = (int) ($decoded['usage']['total_tokens'] ?? ($promptTokens + $completionTokens));
                }

                $deltaContent = $decoded['choices'][0]['delta']['content']
                    ?? $decoded['choices'][0]['message']['content']
                    ?? '';

                if (is_string($deltaContent) && $deltaContent !== '') {
                    $fullContent .= $deltaContent;
                    $flushSafe($deltaContent);
                }
            }
        }

        if (! $inRelatedBlock && $pendingOutput !== '') {
            $onDelta($pendingOutput);
        }

        return new ChatCompletionResult(
            rawContent: $fullContent,
            requestId: $requestId,
            promptTokens: $promptTokens,
            completionTokens: $completionTokens,
            totalTokens: $totalTokens,
            costUsd: $this->calculateCostUsd($promptTokens, $completionTokens),
            rawResponse: ['streamed' => true, 'id' => $requestId],
        );
    }

    protected function calculateCostUsd(int $promptTokens, int $completionTokens): string
    {
        // OpenCode Go flat/subscription tier — record estimated token cost if applicable, else 0.0000000
        $inputRate = (float) config('ai.providers.opencode_go.input_cost_per_token', 0.0);
        $outputRate = (float) config('ai.providers.opencode_go.output_cost_per_token', 0.0);
        $calculatedCost = ($promptTokens * $inputRate) + ($completionTokens * $outputRate);

        return number_format($calculatedCost, 7, '.', '');
    }
}
