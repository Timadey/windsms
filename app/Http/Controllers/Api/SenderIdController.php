<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RefusedException;
use App\Http\Requests\StoreSenderIdRequest;
use App\Models\SenderId;
use App\Services\SenderIdService;
use App\Support\Api\Examples;
use App\Support\Api\Present;
use App\Support\ProtectedNames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\QueryParam;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\UrlParam;

#[Group('Sender IDs', 'The names people see on your messages. They belong to your account, so test and live keys see the same ones.')]
class SenderIdController extends ApiController
{
    #[Endpoint('List sender IDs', 'shared_sender_id is the name promotional messages use when from is left out, or null if you need your own.')]
    #[QueryParam('limit', 'integer', 'How many on a page, 1 to 100.', required: false, example: 20)]
    #[QueryParam('cursor', 'string', 'The next_cursor of the page before.', required: false, example: 'No-example')]
    #[Response(Examples::SENDER_IDS)]
    public function index(Request $request): JsonResponse
    {
        return $this->page($request, SenderId::where('user_id', $request->user()->id), Present::senderId(...), ['shared_sender_id' => SenderId::shared()]);
    }

    #[Endpoint('Get a sender ID', '')]
    #[UrlParam('id', 'string', 'The id of the sender ID.', example: 'sid_01JG7Z8XK2C4D6F8H0J2M4N6PQ')]
    #[Response(Examples::SENDER_ID)]
    public function show(Request $request, string $id): JsonResponse
    {
        $sender = SenderId::where('user_id', $request->user()->id)->where('public_id', $id)->first() ?? throw $this->notFound('sender ID');

        return response()->json(Present::senderId($sender));
    }

    #[Endpoint('Request a sender ID', 'We check every name with the networks, which takes 24 to 72 hours. You hear by email, and by webhook if you have one. This is a real request, even with a test key.')]
    #[BodyParam('name', 'string', 'Up to 11 letters, numbers and spaces.', example: 'Kadunafoods')]
    #[BodyParam('purpose', 'string', 'What your business does and who you will message, up to 500 characters.', example: 'Order updates for customers of our food store in Kaduna')]
    #[Response(Examples::NEW_SENDER_ID, 201, 'Requested')]
    public function store(Request $request, SenderIdService $service): JsonResponse
    {
        $data = ['sender_id' => $request->json('name'), 'purpose' => $request->json('purpose')];

        if (is_string($data['sender_id']) && $brand = ProtectedNames::match($data['sender_id'])) {
            throw new RefusedException('sender_id_protected', "This looks like {$brand}, which is a protected name. If it is yours, contact support.", 'name');
        }

        $validator = Validator::make($data, StoreSenderIdRequest::rulesFor($request->user()), StoreSenderIdRequest::wording(), ['sender_id' => 'name']);

        if ($validator->fails()) {
            throw ValidationException::withMessages(collect($validator->errors()->messages())->mapWithKeys(fn ($messages, $field) => [$field === 'sender_id' ? 'name' : $field => $messages])->all());
        }

        // Each one emails the team. The same counter as the form on the website.
        $counter = 'sender-ids.store:'.sha1((string) $request->user()->id);

        if (RateLimiter::tooManyAttempts($counter, 10)) {
            throw new RefusedException('rate_limited', 'You can request 10 sender IDs an hour. Try again later.');
        }

        RateLimiter::hit($counter, 3600);

        return response()->json(Present::senderId($service->createSenderIdApplication($validator->validated(), $request->user())) + ['review_time' => '24 to 72 hours'], 201);
    }
}
