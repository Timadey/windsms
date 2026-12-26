<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use Exception;
use Illuminate\Support\Facades\Log;
use OpenAI\Laravel\Facades\OpenAI;

class OpenAIService implements AiProviderInterface
{
    public function complete(string $system, string $user): string
    {
        $response = OpenAI::chat()->create([
            'model' => config('services.openai.model'),
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ],
            'temperature' => 0.8,
        ]);

        return trim((string) $response->choices[0]->message->content) ?: throw new Exception('OpenAI sent an empty answer.');
    }

    /**
     * Test connection to OpenAI API
     */
    public function test(): bool
    {
        try {
            return $this->complete('Reply with one word.', 'Say OK') !== '';
        } catch (Exception $e) {
            Log::error('OpenAI test failed', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
