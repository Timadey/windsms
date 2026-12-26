<?php

namespace App\Http\Controllers\Api;

use App\Enums\SmsRoute;
use App\Models\CampaignLog;
use App\Models\User;
use App\Services\Api\ApiSender;
use App\Services\Sms\Dto\OutgoingSms;
use App\Services\Sms\SmsText;
use App\Services\Wallet\PricingService;
use App\Support\Api\Examples;
use App\Support\Api\Present;
use App\Support\NigerianPhone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Header;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\UrlParam;

#[Group('Messages', 'Send texts and see what became of them.')]
class MessageController extends ApiController
{
    private const STATUSES = ['queued', 'sending', 'sent', 'delivered', 'undelivered', 'failed', 'unconfirmed'];

    #[Endpoint('Send a message', 'Sends one text to one or many numbers. The full cost is held from your wallet before this answers, so either everything is queued or nothing is. Promotional messages sent between 8pm and 8am Lagos time wait until 8am.')]
    #[Header('Idempotency-Key', '7d1f3c2e-order-1042')]
    #[BodyParam('to', 'string[]', 'One phone number, or a list of up to 1,000. Any common Nigerian format works.', example: ['08031234567', '+234 802 123 4567'])]
    #[BodyParam('text', 'string', 'The message, up to 3 pages.', example: 'Your order 1042 is on its way.')]
    #[BodyParam('from', 'string', 'One of your approved sender IDs. Always needed on the corporate route.', required: false, example: 'Kadunafoods')]
    #[BodyParam('route', 'string', 'promotional (the default) for offers and news, or corporate for login codes and alerts. Corporate also reaches numbers on Do Not Disturb.', required: false, example: 'corporate', enum: ['promotional', 'corporate'])]
    #[BodyParam('reference', 'string', 'Your own id for this send, up to 64 characters. It comes back on every message and webhook.', required: false, example: 'order-1042')]
    #[BodyParam('skip_invalid', 'boolean', 'Send to the good numbers and list the bad ones under skipped, instead of refusing them all.', required: false, example: false)]
    #[Response(Examples::SEND, 202, 'Queued')]
    #[Response(Examples::NO_MONEY, 402, 'The wallet does not cover it')]
    #[Response(Examples::INVALID_NUMBER, 422, 'A number is wrong')]
    public function store(Request $request, ApiSender $sender, PricingService $pricing): JsonResponse
    {
        $read = $sender->read($this->key($request), $request->json()->all());
        /** @var OutgoingSms $sms */
        $sms = $read['sms'];
        $price = $pricing->requirePricePerPage($sms->route);

        $sender->send($sms);

        $logs = CampaignLog::withTests()->where('user_id', $sms->user->id)
            ->whereHas('smsBatch', fn ($query) => $query->where('send_id', $sms->sendId))
            ->orderBy('id')->get(['public_id', 'phone_number', 'price_kobo']);

        return response()->json([
            'id' => $sms->sendId,
            'object' => 'send',
            'mode' => Present::mode($sms->isTest()),
            'route' => $sms->route->value,
            'from' => $sms->senderId,
            'reference' => $sms->reference,
            'pages' => SmsText::pages($sms->text),
            'encoding' => Present::encoding($sms->text),
            'recipients' => $logs->count(),
            'duplicates_removed' => $read['duplicates'],
            'skipped' => $read['skipped'],
            'price_per_page_kobo' => $price,
            'total_kobo' => (int) $logs->sum('price_kobo'),
            'currency' => 'NGN',
            'balance_after_kobo' => $this->balance($sms->user),
            'scheduled_for' => Present::time($sms->notBefore),
            'messages' => $logs->map(fn (CampaignLog $log) => [
                'id' => $log->public_id,
                'to' => Present::number($log->phone_number),
                'status' => 'queued',
                'cost_kobo' => (int) $log->price_kobo,
            ]),
            'created_at' => Present::time(now()),
        ], 202);
    }

    #[Endpoint('Estimate a message', 'Takes the same body as a send and tells you the pages and the cost. Nothing is sent and no money is held.')]
    #[BodyParam('to', 'string[]', 'One phone number, or a list of up to 1,000.', example: ['08031234567', '+234 802 123 4567'])]
    #[BodyParam('text', 'string', 'The message, up to 3 pages.', example: 'Your order 1042 is on its way.')]
    #[BodyParam('route', 'string', 'promotional (the default) or corporate.', required: false, example: 'corporate', enum: ['promotional', 'corporate'])]
    #[BodyParam('skip_invalid', 'boolean', 'Leave bad numbers out instead of refusing the request.', required: false, example: false)]
    #[Response(Examples::ESTIMATE)]
    public function estimate(Request $request, ApiSender $sender, PricingService $pricing): JsonResponse
    {
        ['sms' => $sms, 'skipped' => $skipped, 'duplicates' => $duplicates] = $sender->read($this->key($request), $request->json()->all(), forSending: false);
        $price = $pricing->requirePricePerPage($sms->route);
        $gsm = SmsText::isGsm($sms->text);
        $length = $gsm ? SmsText::gsmLength($sms->text) : SmsText::unicodeLength($sms->text);
        $pages = SmsText::pages($sms->text);
        [$single, $split] = $gsm ? [160, 153] : [70, 67];
        $total = count($sms->numbers) * $pages * $price;
        $balance = $this->balance($sms->user);

        return response()->json([
            'object' => 'estimate',
            'mode' => Present::mode($sms->isTest()),
            'route' => $sms->route->value,
            'pages' => $pages,
            'encoding' => Present::encoding($sms->text),
            'characters' => $length,
            'characters_left_on_page' => ($pages === 1 ? $single : $pages * $split) - $length,
            'recipients' => count($sms->numbers),
            'duplicates_removed' => $duplicates,
            'skipped' => $skipped,
            'price_per_page_kobo' => $price,
            'total_kobo' => $total,
            'currency' => 'NGN',
            'balance_kobo' => $balance,
            'balance_covers_it' => $balance >= $total,
            'scheduled_for' => Present::time($sms->notBefore),
        ]);
    }

    #[Endpoint('List messages', 'Messages sent through the API in the mode of your key, newest first. Messages from the dashboard and from campaigns are not included.')]
    #[QueryParam('status', 'string', 'Only messages in this state.', required: false, example: 'delivered', enum: self::STATUSES)]
    #[QueryParam('to', 'string', 'Only messages to this number, in any format.', required: false, example: '08031234567')]
    #[QueryParam('reference', 'string', 'Only messages with this reference.', required: false, example: 'order-1042')]
    #[QueryParam('send_id', 'string', 'Only messages from this send.', required: false, example: 'snd_01JG7Z4QC5M4V7Y2H8K3N6P9RT')]
    #[QueryParam('route', 'string', 'promotional or corporate.', required: false, example: 'corporate', enum: ['promotional', 'corporate'])]
    #[QueryParam('created_after', 'string', 'Only messages from this time on, such as 2026-12-26T00:00:00Z.', required: false, example: '2026-12-26T00:00:00Z')]
    #[QueryParam('created_before', 'string', 'Only messages from before this time.', required: false, example: '2026-12-27T00:00:00Z')]
    #[QueryParam('limit', 'integer', 'How many on a page, 1 to 100.', required: false, example: 20)]
    #[QueryParam('cursor', 'string', 'The next_cursor of the page before.', required: false, example: 'No-example')]
    #[Response(Examples::MESSAGES)]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'to' => ['sometimes', 'string', 'max:40', fn ($attribute, $value, $fail) => NigerianPhone::normalise((string) $value) ?: $fail('to is not a Nigerian mobile number.')],
            'reference' => ['sometimes', 'string', 'max:64'],
            'send_id' => ['sometimes', 'string', 'max:40'],
            'route' => ['sometimes', Rule::enum(SmsRoute::class)],
            'created_after' => ['sometimes', 'string', 'max:40', 'date'],
            'created_before' => ['sometimes', 'string', 'max:40', 'date'],
        ]);
        $time = fn (string $value) => Carbon::parse($value, 'UTC')->setTimezone(config('app.timezone'));
        $batch = array_filter(['send_id' => $filters['send_id'] ?? null, 'route' => $filters['route'] ?? null]);

        $query = $this->mine($request)
            ->when($filters['status'] ?? null, fn ($query, $status) => Present::whereStatus($query, $status))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('phone_number', NigerianPhone::normalise($to)))
            ->when($filters['reference'] ?? null, fn ($query, $reference) => $query->where('reference', $reference))
            ->when($batch, fn ($query) => $query->whereHas('smsBatch', fn ($query) => $query->where($batch)))
            ->when($filters['created_after'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', $time($from)))
            ->when($filters['created_before'] ?? null, fn ($query, $to) => $query->where('created_at', '<', $time($to)));

        return $this->page($request, $query->with('smsBatch'), fn (CampaignLog $log) => Present::message($log));
    }

    #[Endpoint('Get a message', 'One message and where it has got to.')]
    #[UrlParam('id', 'string', 'The id of the message.', example: 'msg_01JG7Z4RD6N5W8Z3J9M4P7QASV')]
    #[Response(Examples::MESSAGE)]
    #[Response(Examples::NOT_FOUND, 404, 'Not found')]
    public function show(Request $request, string $id): JsonResponse
    {
        $log = $this->mine($request)->with('smsBatch')->where('public_id', $id)->first() ?? throw $this->notFound('message');

        return response()->json(Present::message($log));
    }

    private function mine(Request $request)
    {
        return CampaignLog::withTests()->where('user_id', $request->user()->id)->where('is_test', $this->key($request)->isTest())->whereNotNull('public_id');
    }

    private function balance(User $user): int
    {
        return (int) User::whereKey($user->id)->value('wallet_balance_kobo');
    }
}
