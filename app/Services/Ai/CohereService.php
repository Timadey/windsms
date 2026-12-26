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
        $content = Http::withToken(AiSettings::key('cohere'))
            ->connectTimeout(10)
            ->timeout(40)
            ->post(config('ai.providers.cohere.base_url').'/chat', [
                'model' => AiSettings::model('cohere'),
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
                'temperature' => 0.8,
                'max_tokens' => 1500,
            ])
            ->throw()
            ->json('message.content');

        // Models that reason put their thinking first.
        $text = collect($content)->firstWhere('text')['text'] ?? '';

        return trim($text) ?: throw new Exception('Cohere sent an empty answer.');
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
