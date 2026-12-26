<?php

namespace App\Services;

use App\Models\Subscriber;
use App\Services\Sms\SmsText;

/**
 * Turns a campaign's template into the exact text one recipient receives.
 */
class MessageRenderer
{
    public function __construct(private SpintaxService $spintax) {}

    public function render(string $template, ?Subscriber $subscriber = null): string
    {
        $values = $this->values($subscriber);

        // Placeholders share their braces with spintax, so set them aside
        // first. Filling them in last also keeps a "|" in someone's name from
        // being read as spintax.
        $template = preg_replace_callback(
            '/{([a-z][a-z0-9_]*)}/i',
            fn ($m) => $this->isPlaceholder($m[1], $values) ? "\x02{$m[1]}\x03" : $m[0],
            $template
        );

        return preg_replace_callback(
            "/\x02([^\x03]*)\x03/",
            fn ($m) => (string) ($values[$m[1]] ?? ''),
            $this->spintax->process($template)
        );
    }

    /**
     * The most pages this template can take for a recipient, whichever
     * spintax options are picked.
     */
    public function maxPages(string $template, ?Subscriber $subscriber = null): int
    {
        $values = $this->values($subscriber);
        $used = '';

        $longest = function (callable $length) use ($template, $values, &$used) {
            // Swap each value for filler of the same length, as it may itself
            // contain braces.
            $text = preg_replace_callback('/{([a-z][a-z0-9_]*)}/i', function ($m) use ($values, $length, &$used) {
                if (! $this->isPlaceholder($m[1], $values)) {
                    return $m[0];
                }
                $value = (string) ($values[$m[1]] ?? '');
                $used .= $value;

                return str_repeat('a', $length($value));
            }, $template);

            do {
                $text = preg_replace_callback('/{([^{}]*)}/', function ($m) use ($length) {
                    $options = explode('|', $m[1]);
                    usort($options, fn ($a, $b) => $length($b) <=> $length($a));

                    return $options[0];
                }, $text, -1, $replaced);
            } while ($replaced > 0);

            return $length($text);
        };

        $gsm = SmsText::pagesForLength($longest(SmsText::gsmLength(...)), true);

        // One accented option anywhere can push the message into Unicode.
        return SmsText::isGsm($template.$used)
            ? $gsm
            : max($gsm, SmsText::pagesForLength($longest(SmsText::unicodeLength(...)), false));
    }

    /** Whether the text can differ from one recipient to the next by name etc. */
    public function isPersonalised(string $template): bool
    {
        preg_match_all('/{([a-z][a-z0-9_]*)}/i', $template, $m);

        return collect($m[1])->contains(fn ($name) => $this->isPlaceholder($name, $this->values(null)));
    }

    private function isPlaceholder(string $name, array $values): bool
    {
        return array_key_exists($name, $values) || str_starts_with($name, 'custom_');
    }

    private function values(?Subscriber $subscriber): array
    {
        $name = trim($subscriber->name ?? '');
        $words = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);

        $values = [
            'name' => $name,
            'first_name' => $words[0] ?? '',
            'last_name' => count($words) > 1 ? end($words) : '',
            'phone' => $subscriber->phone_number ?? '',
            'email' => $subscriber->metadata['email'] ?? '',
        ];

        foreach ($subscriber->metadata ?? [] as $key => $value) {
            if (is_scalar($value)) {
                $values["custom_{$key}"] = $value;
            }
        }

        return $values;
    }
}
