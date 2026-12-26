<?php

use Knuckles\Scribe\Extracting\Strategies;

// Only read by `php artisan docs:build`, on a developer's machine. Scribe is
// not installed in production.
if (! class_exists(Strategies\StaticData::class)) {
    return [];
}

return [
    'title' => 'windsms API',
    'description' => 'Send SMS in Nigeria, and hear what became of every message.',
    'intro_text' => '',
    // Replaced with the site's own address when the files are served.
    'base_url' => 'https://windsms.example',
    'routes' => [[
        'match' => ['prefixes' => ['api/v1/*'], 'domains' => ['*']],
        'include' => [],
        'exclude' => ['api/v1/webhooks/*'],
    ]],
    'type' => 'static',
    'theme' => 'default',
    'static' => ['output_path' => 'storage/app/scribe'],
    'laravel' => ['add_routes' => false],
    'external' => ['html_attributes' => []],
    'try_it_out' => ['enabled' => false],
    'auth' => [
        'enabled' => true,
        'default' => true,
        'in' => 'bearer',
        'name' => 'key',
        'use_value' => 'wsk_test_your_key',
        'placeholder' => 'wsk_test_your_key',
        'extra_info' => 'Make a key on the Developers page of your dashboard.',
    ],
    'example_languages' => ['bash'],
    'postman' => ['enabled' => true, 'overrides' => []],
    'openapi' => ['enabled' => true, 'version' => '3.1.0', 'overrides' => ['info.version' => '1.0.0'], 'generators' => []],
    'groups' => ['default' => 'Other', 'order' => ['Messages', 'Account', 'Sender IDs', 'Webhook endpoints']],
    'logo' => false,
    'last_updated' => '',
    'examples' => ['faker_seed' => 1234, 'models_source' => []],
    // Everything comes from the attributes on the controllers. Nothing here may
    // call the API or read the database.
    'strategies' => [
        'metadata' => [Strategies\Metadata\GetFromMetadataAttributes::class],
        'headers' => [
            Strategies\Headers\GetFromHeaderAttribute::class,
            Strategies\StaticData::withSettings(data: ['Content-Type' => 'application/json', 'Accept' => 'application/json']),
        ],
        'urlParameters' => [Strategies\UrlParameters\GetFromLaravelAPI::class, Strategies\UrlParameters\GetFromUrlParamAttribute::class],
        'queryParameters' => [Strategies\QueryParameters\GetFromQueryParamAttribute::class],
        'bodyParameters' => [Strategies\BodyParameters\GetFromBodyParamAttribute::class],
        'responses' => [Strategies\Responses\UseResponseAttributes::class],
        'responseFields' => [Strategies\ResponseFields\GetFromResponseFieldAttribute::class],
    ],
    'database_connections_to_transact' => [],
    'fractal' => ['serializer' => null],
];
