<?php

namespace Tests\Concerns;

use Symfony\Component\Mime\Email;

/** Reads what was really sent, through the in-memory mailer. */
trait ReadsEmails
{
    /** @return array<int, Email> */
    protected function emails(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()->map(fn ($sent) => $sent->getOriginalMessage())->all();
    }

    /** @return string[] */
    protected function subjects(): array
    {
        return array_map(fn (Email $email) => $email->getSubject(), $this->emails());
    }

    /** The only email with this subject, after checking both versions are sound. */
    protected function email(string $subject, ?string $to = null): Email
    {
        $found = array_values(array_filter($this->emails(), fn (Email $email) => $email->getSubject() === $subject));
        $this->assertCount(1, $found, "Expected one “{$subject}”. Sent: ".implode(' | ', $this->subjects()));

        [$email] = $found;
        $this->assertSame(config('mail.reply_to.address'), $email->getReplyTo()[0]->getAddress());
        $this->assertStringNotContainsString('{{', $email->getTextBody());
        $this->assertStringContainsString('windsms-wordmark-white.png', $email->getHtmlBody());
        $this->assertDoesNotMatchRegularExpression('#</?(p|a|td|table|strong|br|span)\b#', $email->getTextBody());
        $this->assertDoesNotMatchRegularExpression('/&#?\w+;|\{\{|\{!!|@if|@endif/', $email->getTextBody());
        $this->assertDoesNotMatchRegularExpression('/\{\{|\{!!|@if|@endif/', $email->getHtmlBody());

        if ($to) {
            $this->assertSame([$to], array_map(fn ($address) => $address->getAddress(), $email->getTo()));
        }

        return $email;
    }

    protected function assertSays(Email $email, string ...$words): void
    {
        $html = html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($email->getHtmlBody())), ENT_QUOTES);
        $text = preg_replace('/\s+/', ' ', $email->getTextBody());

        foreach ($words as $word) {
            $this->assertStringContainsString($word, $html);
            $this->assertStringContainsString($word, $text);
        }
    }

    protected function assertLinksTo(Email $email, string $url): void
    {
        $this->assertStringContainsString('href="'.e($url).'"', $email->getHtmlBody());
        $this->assertStringContainsString($url, $email->getTextBody());
    }
}
