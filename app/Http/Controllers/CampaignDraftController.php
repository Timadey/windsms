<?php

namespace App\Http\Controllers;

use App\Enums\SmsRoute;
use App\Exceptions\InsufficientBalanceException;
use App\Http\Requests\StoreCampaignRequest;
use App\Models\CampaignDraft;
use App\Models\SenderId;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\Admin\Signals;
use App\Services\AudienceService;
use App\Services\CampaignService;
use App\Services\MessageMixer;
use App\Services\MessageRenderer;
use App\Services\SingleSmsService;
use App\Services\Sms\SmsText;
use App\Services\Wallet\CampaignQuoteService;
use App\Services\Wallet\PricingService;
use App\Support\NigerianPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Writing a campaign, one step at a time: who, message (and AI mixer), review.
 * Every step is saved, so leaving to top up or add contacts loses nothing.
 */
class CampaignDraftController extends Controller
{
    /** Typed numbers are kept on the campaign itself; longer lists belong in a group. */
    private const MAX_TYPED = 1000;

    public function __construct(private AudienceService $audience) {}

    public function who(Request $request)
    {
        $user = $request->user();
        $draft = CampaignDraft::of($user);
        $groups = $user->tags()->withCount('subscribers')->orderByDesc('subscribers_count')->get();
        $chosen = $groups->find((int) $request->query('group'));

        return Inertia::render('Campaigns/Create/Who', [
            'groups' => $groups->map(fn ($tag) => $tag->only(['id', 'name', 'color']) + ['count' => $tag->subscribers_count]),
            'contacts' => $user->subscribers()->count(),
            'draft' => $chosen || $request->query('group') === 'all'
                ? ['recipient_type' => $chosen ? 'tags' : 'all', 'tag_ids' => $chosen ? [$chosen->id] : [], 'numbers' => '']
                : [
                    'recipient_type' => $draft->get('recipient_type'),
                    'tag_ids' => $groups->pluck('id')->intersect($draft->get('tag_ids', []))->values(),
                    'numbers' => $draft->get('numbers', ''),
                ],
            'started' => $draft->exists && filled($draft->get('message')),
        ]);
    }

    /** How many people the current choice reaches, for the footer. */
    public function audience(Request $request)
    {
        $data = $this->validateWho($request);

        return response()->json($this->audience->summary($request->user(), $data) + [
            'invalid' => array_slice($data['invalid'], 0, 5),
            'invalid_count' => count($data['invalid']),
            'typed_twice' => $data['repeats'],
        ]);
    }

    public function saveWho(Request $request): RedirectResponse
    {
        $data = $this->validateWho($request);
        $people = $this->audience->summary($request->user(), $data)['people'];

        if ($people === 0) {
            return back()->withErrors(['recipients' => $data['recipient_type'] === 'manual'
                ? 'Add at least one Nigerian mobile number, like 0803 456 7890.'
                : 'Choose at least one group with contacts in it.']);
        }

        if ($data['recipient_type'] === 'manual' && $people > self::MAX_TYPED) {
            return back()->withErrors(['recipients' => 'That is '.number_format($people).' numbers. Save lists over '.number_format(self::MAX_TYPED).' as a contact group, then choose the group here.']);
        }

        CampaignDraft::of($request->user())->put(collect($data)->except(['invalid', 'repeats'])->all());

        return redirect()->route('campaigns.create.message');
    }

    public function message(Request $request)
    {
        $user = $request->user();
        $draft = CampaignDraft::of($user);

        if (! $draft->get('recipient_type')) {
            return redirect()->route('campaigns.create');
        }

        return Inertia::render('Campaigns/Create/Message', [
            'message' => $draft->get('message', ''),
            'senderId' => $this->sender($user, $draft),
            'senderIds' => $user->senderIds()->whereIn('status', ['approved', 'pending'])->latest('approved_at')
                ->get(['sender_id', 'status', 'corporate_approved_at']),
            'sharedSender' => SenderId::shared(),
            'versions' => count($draft->keptVersions()),
            'nameless' => $this->audience->summary($user, $draft->data)['nameless'],
        ]);
    }

    public function saveMessage(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'message' => ['required', 'string', StoreCampaignRequest::fits(...)],
            'sender_id' => [Rule::requiredIf(! SenderId::shared()), 'nullable', Rule::exists('sender_ids')->where('user_id', $user->id)->where('status', 'approved')],
            'next' => ['required', 'in:mixer,review'],
        ], [
            'message.required' => 'Write your message first.',
            'sender_id.required' => 'You need your own approved sender ID to send this.',
            'sender_id.exists' => 'That sender ID is not approved yet.',
        ]);

        $draft = CampaignDraft::of($user);
        $changes = ['message' => $data['message'], 'sender_id' => $data['sender_id'] ?? null, 'sender_chosen' => true];

        // Versions of an older text would send the wrong message.
        if ($data['message'] !== $draft->get('message')) {
            $changes['versions'] = [];
        }

        $draft->put($changes);

        return redirect()->route("campaigns.create.{$data['next']}");
    }

    public function mixer(Request $request)
    {
        $draft = CampaignDraft::of($request->user());

        return $draft->get('message')
            ? Inertia::render('Campaigns/Create/Mixer', ['message' => $draft->get('message'), 'versions' => $draft->get('versions', [])])
            : redirect()->route('campaigns.create');
    }

    public function mix(Request $request, MessageMixer $mixer): RedirectResponse
    {
        $draft = CampaignDraft::of($request->user());
        $message = (string) $draft->get('message');
        abort_if($message === '', 404);

        try {
            $versions = $mixer->mix($message);
            $versions === [] ? Signals::mixerFailed('The answer had no versions that were safe to send.') : Signals::mixerWorked();
        } catch (\Throwable $e) {
            Log::error('AI mixer failed', ['error' => $e->getMessage()]);
            Signals::mixerFailed($e->getMessage());
            $versions = [];
        }

        if ($versions === []) {
            return back()->withErrors(['mix' => 'We could not mix your message just now. Try again, or send it as you wrote it.']);
        }

        // The message may have been edited in another tab while the AI worked.
        $draft = CampaignDraft::of($request->user());

        if ($draft->get('message') === $message) {
            $draft->put(['versions' => $versions]);
        }

        return back();
    }

    public function keepVersions(Request $request): RedirectResponse
    {
        $data = $request->validate(['keep' => ['present', 'array'], 'keep.*' => ['integer']]);
        $draft = CampaignDraft::of($request->user());

        $draft->put(['versions' => collect($draft->get('versions', []))
            ->map(fn ($version, $i) => ['text' => $version['text'], 'keep' => in_array($i, $data['keep'], false)])
            ->all()]);

        return redirect()->route('campaigns.create.review');
    }

    public function review(Request $request, CampaignQuoteService $quotes, CampaignService $campaigns, PricingService $pricing)
    {
        $user = $request->user();
        $draft = CampaignDraft::of($user);

        if (! $draft->get('message') || ! $draft->get('recipient_type')) {
            return redirect()->route('campaigns.create');
        }

        $corporateSender = $this->allowsCorporate($user, $draft->get('sender_id'));

        if ($draft->get('route') === SmsRoute::Corporate->value && ! $corporateSender) {
            $draft->put(['route' => SmsRoute::Promotional->value]);
        }

        $campaign = $draft->toCampaign();
        $prices = $pricing->all();
        $quote = $prices[$campaign['route']] ? $quotes->quote($user, $campaign) : null;
        $sendsAt = $campaigns->getValidDispatchTime($campaign);
        $wantedAt = $campaign['dispatch_at'] ? now()->parse($campaign['dispatch_at']) : now();
        $audience = $this->audience->summary($user, $draft->data);
        $testPhone = $user->phone;

        return Inertia::render('Campaigns/Create/Review', [
            'draft' => collect($campaign)->only(['name', 'route', 'dispatch_at', 'recurrence_type', 'recurrence_interval', 'recurrence_end_date']),
            'people' => $audience['people'],
            'nameless' => $this->usesName([$campaign['message'], ...$campaign['versions'] ?? []]) ? $audience['nameless'] : 0,
            'sender' => $campaign['sender_id'] ?? SenderId::shared(),
            'versions' => count($campaign['versions'] ?? []),
            'prices' => $prices,
            'corporateSender' => $corporateSender,
            'quote' => $quote,
            'balanceKobo' => $user->wallet_balance_kobo,
            'shortfallKobo' => max(0, ($quote['total_kobo'] ?? 0) - $user->wallet_balance_kobo),
            // Set when sending hours move it from the time that was asked for.
            'movedTo' => $sendsAt->diffInMinutes($wantedAt, true) >= 1 ? $sendsAt->toIso8601String() : null,
            'test' => [
                'phone' => $testPhone,
                'kobo' => ($prices[$campaign['route']] ?? 0) * SmsText::pages($this->testMessage($user, $campaign)),
            ],
        ]);
    }

    public function saveReview(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'route' => ['sometimes', Rule::enum(SmsRoute::class)],
            'dispatch_at' => ['sometimes', 'nullable', 'date', 'after:now'],
            'recurrence_type' => ['sometimes', 'nullable', 'in:daily,weekly,monthly,custom'],
            'recurrence_interval' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:365'],
            'recurrence_end_date' => ['sometimes', 'nullable', 'date', 'after:now'],
        ], ['dispatch_at.after' => 'Pick a time that is still to come.', 'recurrence_end_date.after' => 'Pick a day that is still to come.']);

        CampaignDraft::of($request->user())->put($data);

        return back();
    }

    public function test(Request $request, SingleSmsService $sms): RedirectResponse
    {
        $user = $request->user();
        $phone = NigerianPhone::normalise($request->input('phone'));
        $campaign = CampaignDraft::of($user)->toCampaign();
        abort_unless($campaign['message'], 404);

        if (! $phone) {
            return back()->withErrors(['phone' => 'Enter a Nigerian mobile number, like 0803 456 7890.']);
        }

        if (! SenderId::allows($user->id, $campaign['sender_id'], SmsRoute::from($campaign['route']))) {
            return back()->withErrors(['phone' => $campaign['sender_id']
                ? 'This sender ID is not approved for the selected route.'
                : 'You need your own approved sender ID to send this.']);
        }

        try {
            $sms->sendSingleSms([
                'recipient_type' => 'manual', 'phone_number' => $phone, 'route' => $campaign['route'],
                'sender_id' => $campaign['sender_id'], 'message' => $this->testMessage($user, $campaign),
            ], $user);
        } catch (InsufficientBalanceException) {
            return back()->withErrors(['phone' => 'Your wallet does not have enough for a test message.']);
        } catch (\Exception $e) {
            return back()->withErrors(['phone' => $this->reason($e)]);
        }

        return back()->with('success', "Test sent to {$phone}.");
    }

    public function destroy(Request $request): RedirectResponse
    {
        CampaignDraft::of($request->user())->delete();

        return redirect()->route('campaigns.create');
    }

    /** The first wording, as the user themselves would receive it. */
    private function testMessage(User $user, array $campaign): string
    {
        return app(MessageRenderer::class)->render(
            $campaign['versions'][0] ?? $campaign['message'],
            new Subscriber(['name' => $user->name, 'phone_number' => $user->phone]),
        );
    }

    /** What is saved, or the sender ID they most likely want. */
    private function sender(User $user, CampaignDraft $draft): ?string
    {
        $approved = $user->senderIds()->approved()->latest('approved_at')->pluck('sender_id');

        if ($draft->get('sender_chosen') && ($draft->get('sender_id') === null || $approved->contains($draft->get('sender_id')))) {
            return $draft->get('sender_id');
        }

        $last = $user->campaigns()->latest('id')->value('sender_id');

        return $approved->contains($last) ? $last : $approved->first();
    }

    private function allowsCorporate(User $user, ?string $senderId): bool
    {
        return $senderId !== null
            && $user->senderIds()->approved()->whereNotNull('corporate_approved_at')->where('sender_id', $senderId)->exists();
    }

    /** @param string[] $messages */
    private function usesName(array $messages): bool
    {
        return Str::contains(implode(' ', $messages), ['{name}', '{first_name}', '{last_name}'], ignoreCase: true);
    }

    /**
     * @return array{recipient_type: string, tag_ids: int[], numbers: string|null, phone_numbers: string[], invalid: string[], repeats: int}
     */
    private function validateWho(Request $request): array
    {
        $data = $request->validate([
            'recipient_type' => ['required', 'in:all,tags,manual'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', Rule::exists('tags', 'id')->where('user_id', $request->user()->id)],
            'numbers' => ['nullable', 'string', 'max:100000'],
        ]);
        $manual = $data['recipient_type'] === 'manual';
        $found = NigerianPhone::extract($manual ? $data['numbers'] ?? '' : '');

        return [
            'recipient_type' => $data['recipient_type'],
            'tag_ids' => $data['recipient_type'] === 'tags' ? array_map('intval', $data['tag_ids'] ?? []) : [],
            'numbers' => $manual ? $data['numbers'] ?? '' : '',
            'phone_numbers' => $found['numbers'],
            'invalid' => $found['invalid'],
            'repeats' => $found['repeats'],
        ];
    }
}
