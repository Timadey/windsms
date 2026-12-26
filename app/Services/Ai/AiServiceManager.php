<?php

namespace App\Services\Ai;

use App\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\App;

class AiServiceManager
{
    protected AiProviderInterface $provider;

    public function __construct()
    {
        $driver = config('ai.default', 'openai');

        $this->provider = match ($driver) {
            'openai' => App::make(OpenAIService::class),
            'cohere' => App::make(CohereService::class),
            'gemini' => App::make(GeminiService::class),
            default => App::make(CohereService::class),
        };
    }

    public function complete(string $system, string $user): string
    {
        return $this->provider->complete($system, $user);
    }

    public function test(): bool
    {
        return $this->provider->test();
    }
}
