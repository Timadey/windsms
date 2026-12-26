<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CohereService implements AiProviderInterface
{
    public function complete(string $system, string $user): string
    {
        $text = Http::withToken((string) config('ai.providers.cohere.api_key'))
            ->connectTimeout(10)
            ->timeout(40)
            ->post(config('ai.providers.cohere.base_url').'/chat', [
                'model' => 'command-a-03-2025',
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
                'temperature' => 0.8,
                'max_tokens' => 1500,
            ])
            ->throw()
            ->json('message.content.0.text');

        return trim((string) $text) ?: throw new Exception('Cohere sent an empty answer.');
    }

    /**
     * Simple connectivity test
     */
    public function test(): bool
    {
        try {
            return $this->complete('Reply with one word.', 'Say OK') !== '';
        } catch (Exception $e) {
            Log::error('Cohere test failed', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
