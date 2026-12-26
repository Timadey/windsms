<?php

namespace App\Services\Api;

use App\Enums\SmsRoute;
use App\Exceptions\RefusedException;
use App\Jobs\SubmitSmsBatch;
use App\Models\ApiKey;
use App\Models\SenderId;
use App\Services\SingleSmsService;
use App\Services\Sms\Dto\OutgoingSms;
use App\Services\Sms\SmsText;
use App\Support\Api\PublicId;
use App\Support\NigerianPhone;
use Illuminate\Support\Carbon;

/** Turns the body of a send request into messages, or says exactly what is wrong with it. */
class ApiSender
{
    /** Stands in while testing before any sender ID has been requested. */
    private const TEST_NAME = 'windsms';

    public function __construct(private SingleSmsService $sms) {}

    /** @return array{sms: OutgoingSms, skipped: array, duplicates: int} */
    public function read(ApiKey $key, array $body, bool $forSending = true): array
    {
        $route = SmsRoute::tryFrom($this->string($body, 'route') ?? SmsRoute::Promotional->value)
            ?? throw new RefusedException('validation_failed', 'route must be promotional or corporate.', 'route');
        $text = $this->text($body);
        $reference = $this->string($body, 'reference');

        if ($reference !== null && mb_strlen($reference) > 64) {
            throw new RefusedException('validation_failed', 'reference can be up to 64 characters.', 'reference');
        }

        $people = $this->numbers($body);

        return [
            'sms' => new OutgoingSms(
                user: $key->user,
                route: $route,
                text: $text,
                numbers: $people['numbers'],
                senderId: $forSending ? $this->sender($key, $this->string($body, 'from'), $route) : '',
                apiKey: $key,
                sendId: PublicId::make('snd'),
                reference: $reference,
                notBefore: $this->notBefore($key, $route),
            ),
            'skipped' => $people['skipped'],
            'duplicates' => $people['duplicates'],
        ];
    }

    public function send(OutgoingSms $sms): void
    {
        foreach ($this->sms->prepare($sms) as $batch) {
            SubmitSmsBatch::dispatch($batch)->delay($sms->notBefore)->afterCommit();
        }
    }

    /** Networks and customers only welcome promo messages in the day. Test ones reach nobody. */
    private function notBefore(ApiKey $key, SmsRoute $route): ?Carbon
    {
        $now = now('Africa/Lagos');

        if ($key->isTest() || $route === SmsRoute::Corporate || ($now->hour >= 8 && $now->hour < 20)) {
            return null;
        }

        return ($now->hour < 8 ? $now : $now->addDay())->copy()->setTime(8, 0)->setTimezone(config('app.timezone'));
    }

    private function text(array $body): string
    {
        $text = $this->string($body, 'text');

        if ($text === null || trim($text) === '') {
            throw new RefusedException('message_empty', 'Write the message in text.', 'text');
        }

        // The first check keeps a huge text from being counted character by character.
        if (strlen($text) > 10_000 || SmsText::pages($text) > SmsText::MAX_PAGES) {
            throw new RefusedException('message_too_long', 'The text is longer than '.SmsText::MAX_PAGES.' pages. Make it shorter.', 'text');
        }

        return $text;
    }

    private function sender(ApiKey $key, ?string $name, SmsRoute $route): string
    {
        if ($name === null || $name === '') {
            return match (true) {
                $route === SmsRoute::Promotional && SenderId::shared() !== null => SenderId::shared(),
                $key->isTest() => self::TEST_NAME,
                default => throw new RefusedException('validation_failed', $route === SmsRoute::Corporate
                    ? 'The corporate route needs your own approved sender ID in from.'
                    : 'Put one of your approved sender IDs in from.', 'from'),
            };
        }

        if (SenderId::allows($key->user_id, $name, $route)) {
            return $name;
        }

        $sender = SenderId::where('user_id', $key->user_id)->where('sender_id', $name)->whereIn('status', ['approved', 'pending'])->latest('id')->first();

        if ($sender && $key->isTest()) {
            return $name;
        }

        throw $sender?->is_approved
            ? new RefusedException('sender_id_not_corporate', "{$name} is not approved for the corporate route yet.", 'from')
            : new RefusedException('sender_id_not_approved', mb_strimwidth($name, 0, 40, '…').($sender ? ' is still waiting for approval.' : ' is not one of your approved sender IDs.'), 'from');
    }

    /** @return array{numbers: string[], skipped: array, duplicates: int} */
    private function numbers(array $body): array
    {
        $to = $body['to'] ?? null;
        $many = is_array($to);
        $skip = $body['skip_invalid'] ?? false;

        if (! is_bool($skip)) {
            throw new RefusedException('validation_failed', 'skip_invalid must be true or false.', 'skip_invalid');
        }

        if ($to === null || $to === [] || $to === '') {
            throw new RefusedException('validation_failed', 'Put at least one phone number in to.', 'to');
        }

        if ($many && ! array_is_list($to)) {
            throw new RefusedException('validation_failed', 'to must be a phone number, or a list of them.', 'to');
        }

        $list = $many ? $to : [$to];

        if (count($list) > config('api.max_recipients')) {
            throw new RefusedException('too_many_recipients', 'One request can hold up to '.number_format(config('api.max_recipients')).' numbers. Split longer lists.', 'to');
        }

        $numbers = $wrong = [];

        foreach ($list as $i => $raw) {
            $param = $many ? "to[{$i}]" : 'to';

            if (! is_string($raw) && ! is_int($raw)) {
                throw new RefusedException('validation_failed', 'Every phone number must be text.', $param);
            }

            $raw = (string) $raw;
            $number = strlen($raw) <= 40 ? NigerianPhone::normalise($raw) : null;

            if ($number === null) {
                $wrong[] = ['param' => $param, 'to' => mb_strimwidth($raw, 0, 40, '…'), 'reason' => strlen($raw) <= 40 ? NigerianPhone::problem($raw) : NigerianPhone::TOO_LONG];
            } else {
                $numbers["n{$number}"] = $number; // The letter stops PHP from making it an integer.
            }
        }

        if ($wrong && (! $skip || ! $numbers)) {
            $errors = array_map(fn (array $one) => ['param' => $one['param'], 'code' => 'invalid_phone_number', 'reason' => $one['reason'], 'message' => $this->explain($one)], $wrong);

            throw new RefusedException('invalid_phone_number', $errors[0]['message'], $errors[0]['param'], ['errors' => $errors]);
        }

        return ['numbers' => array_values($numbers), 'skipped' => $wrong, 'duplicates' => count($list) - count($wrong) - count($numbers)];
    }

    private function explain(array $wrong): string
    {
        return $wrong['to'].match ($wrong['reason']) {
            NigerianPhone::TOO_SHORT => ' is too short to be a Nigerian mobile number.',
            NigerianPhone::TOO_LONG => ' is too long to be a Nigerian mobile number.',
            NigerianPhone::FOREIGN => ' is not a Nigerian number.',
            default => ' is not a mobile number.',
        };
    }

    private function string(array $body, string $field): ?string
    {
        $value = $body[$field] ?? null;

        if ($value !== null && ! is_string($value)) {
            throw new RefusedException('validation_failed', "{$field} must be text.", $field);
        }

        return $value;
    }
}
