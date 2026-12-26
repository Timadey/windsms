<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService implements AiProviderInterface
{
    public function complete(string $system, string $user): string
    {
        $text = Http::withHeaders(['x-goog-api-key' => (string) config('ai.providers.gemini.api_key')])
            ->connectTimeout(10)
            ->timeout(40)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent', [
                'systemInstruction' => ['parts' => [['text' => $system]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
            ])
            ->throw()
            ->json('candidates.0.content.parts.0.text');

        return trim((string) $text) ?: throw new Exception('Gemini sent an empty answer.');
    }

    public function test(): bool
    {
        try {
            return $this->complete('Reply with one word.', 'Say OK') !== '';
        } catch (Exception $e) {
            Log::error('Gemini test failed', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
