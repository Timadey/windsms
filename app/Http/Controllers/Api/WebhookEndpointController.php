<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\RefusedException;
use App\Models\WebhookEndpoint;
use App\Services\Api\EventRecorder;
use App\Services\Api\WebhookEndpoints;
use App\Support\Api\Examples;
use App\Support\Api\Present;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\BodyParam;
use Knuckles\Scribe\Attributes\Endpoint;
use Knuckles\Scribe\Attributes\Group;
use Knuckles\Scribe\Attributes\Response;
use Knuckles\Scribe\Attributes\UrlParam;

#[Group('Webhook endpoints', 'Addresses on your server that hear about events as they happen. Test keys manage test endpoints, and live keys live ones.')]
class WebhookEndpointController extends ApiController
{
    public function __construct(private WebhookEndpoints $endpoints) {}

    #[Endpoint('List webhook endpoints', '')]
    #[Response(Examples::ENDPOINTS)]
    public function index(Request $request): JsonResponse
    {
        return $this->page($request, $this->mine($request), Present::endpoint(...));
    }

    #[Endpoint('Add a webhook endpoint', 'You can have 5 in each mode. secret is only in this answer, so save it: you need it to check that events are from us.')]
    #[BodyParam('url', 'string', 'Where to send events. Live endpoints must use https.', example: 'https://shop.example.com/hooks/windsms')]
    #[BodyParam('events', 'string[]', 'Which events to send. Leave it out for all of them.', required: false, example: ['message.delivered', 'message.undelivered', 'message.failed'])]
    #[BodyParam('description', 'string', 'A note for yourself, up to 200 characters.', required: false, example: 'Order updates')]
    #[Response(Examples::NEW_ENDPOINT, 201, 'Added')]
    public function store(Request $request): JsonResponse
    {
        $mode = $this->key($request)->mode;
        $data = validator($request->json()->all(), $this->endpoints->rules($mode, creating: true), $this->endpoints->wording())->validate();
        $endpoint = $this->endpoints->create($request->user(), $mode, $data);

        return response()->json(Present::endpoint($endpoint) + ['secret' => $endpoint->secret], 201);
    }

    #[Endpoint('Get a webhook endpoint', '')]
    #[UrlParam('id', 'string', 'The id of the endpoint.', example: 'we_01JG7ZB5M7Q9S1T3V5W7X9Y1Z3')]
    #[Response(Examples::ENDPOINT)]
    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json(Present::endpoint($this->find($request, $id)));
    }

    #[Endpoint('Change a webhook endpoint', 'Send only what should change.')]
    #[UrlParam('id', 'string', 'The id of the endpoint.', example: 'we_01JG7ZB5M7Q9S1T3V5W7X9Y1Z3')]
    #[BodyParam('url', 'string', 'A new address.', required: false, example: 'https://shop.example.com/hooks/windsms')]
    #[BodyParam('events', 'string[]', 'The full new list of events.', required: false, example: ['message.delivered', 'message.undelivered', 'message.failed'])]
    #[BodyParam('description', 'string', 'A new note.', required: false, example: 'Order updates')]
    #[BodyParam('enabled', 'boolean', 'false stops events, true starts them again.', required: false, example: true)]
    #[Response(Examples::ENDPOINT)]
    public function update(Request $request, string $id): JsonResponse
    {
        $endpoint = $this->find($request, $id);
        $this->endpoints->update($endpoint, validator($request->json()->all(), $this->endpoints->rules($endpoint->mode, creating: false), $this->endpoints->wording())->validate());

        return response()->json(Present::endpoint($endpoint));
    }

    #[Endpoint('Delete a webhook endpoint', 'Events still on their way to it are dropped.')]
    #[UrlParam('id', 'string', 'The id of the endpoint.', example: 'we_01JG7ZB5M7Q9S1T3V5W7X9Y1Z3')]
    #[Response(Examples::DELETED)]
    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->find($request, $id)->delete();

        return response()->json(['id' => $id, 'object' => 'webhook_endpoint', 'deleted' => true]);
    }

    #[Endpoint('Send a test event', 'Sends a webhook.test event to this endpoint, signed like any other.')]
    #[UrlParam('id', 'string', 'The id of the endpoint.', example: 'we_01JG7ZB5M7Q9S1T3V5W7X9Y1Z3')]
    #[Response(Examples::TESTED, 202, 'On its way')]
    public function test(Request $request, string $id, EventRecorder $events): JsonResponse
    {
        $endpoint = $this->find($request, $id);

        if (! $endpoint->enabled) {
            throw new RefusedException('validation_failed', 'This endpoint is switched off. Set enabled to true first.');
        }

        return response()->json(['object' => 'webhook_test', 'event_id' => $events->test($endpoint)->webhook_event_id, 'type' => EventRecorder::TEST], 202);
    }

    private function mine(Request $request)
    {
        return WebhookEndpoint::where('user_id', $request->user()->id)->where('mode', $this->key($request)->mode);
    }

    private function find(Request $request, string $id): WebhookEndpoint
    {
        return $this->mine($request)->where('public_id', $id)->first() ?? throw $this->notFound('webhook endpoint');
    }
}
