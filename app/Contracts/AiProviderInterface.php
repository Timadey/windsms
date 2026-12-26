<?php

namespace App\Contracts;

interface AiProviderInterface
{
    /**
     * Answer one question.
     *
     * @throws \Exception when there is no answer
     */
    public function complete(string $system, string $user): string;

    /**
     * Test API connectivity.
     */
    public function test(): bool;
}
