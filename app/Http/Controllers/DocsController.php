<?php

namespace App\Http\Controllers;

use App\Services\Api\EventRecorder;
use App\Services\Wallet\PricingService;
use App\Support\Api\ApiErrors;
use Illuminate\Http\Response;
use Inertia\Inertia;

/** The public API docs. */
class DocsController extends Controller
{
    private const PAGES = [
        'quickstart', 'authentication', 'test-mode', 'phone-numbers', 'pricing', 'sender-ids', 'webhooks',
        'errors', 'rate-limits', 'idempotency', 'reference', 'changelog',
    ];

    public function show(PricingService $pricing, string $page = 'quickstart')
    {
        abort_unless(in_array($page, self::PAGES, true), 404);

        return Inertia::render('docs/show', [
            'page' => $page,
            'apiUrl' => url('/api/v1'),
            ...match ($page) {
                'reference' => ['reference' => json_decode(self::file('reference.json'), true)],
                'errors' => ['errors' => collect(ApiErrors::ALL)->map(fn (array $error, string $code) => ['code' => $code, 'status' => $error[0], 'type' => $error[1], 'meaning' => $error[2]])->values()],
                'webhooks' => ['eventTypes' => EventRecorder::TYPES],
                'pricing' => ['prices' => $pricing->all()],
                default => [],
            },
        ]);
    }

    public function openapi(): Response
    {
        return response(self::file('openapi.yaml'), 200, ['Content-Type' => 'application/yaml; charset=utf-8']);
    }

    public function collection(): Response
    {
        return response(self::file('collection.json'), 200, ['Content-Type' => 'application/json', 'Content-Disposition' => 'attachment; filename="windsms-api.postman_collection.json"']);
    }

    /** With this site's address in place of the one in the examples. */
    private static function file(string $name): string
    {
        $url = rtrim(url('/'), '/');

        // The collection has addresses inside JSON, and inside JSON inside that.
        return str_replace(
            ['https://windsms.example', 'https:\/\/windsms.example', 'https:\\\\\/\\\\\/windsms.example'],
            [$url, str_replace('/', '\/', $url), str_replace('/', '\\\\\/', $url)],
            file_get_contents(resource_path("docs/{$name}")),
        );
    }
}
