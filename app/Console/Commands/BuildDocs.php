<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Knuckles\Scribe\Scribe;
use Symfony\Component\Yaml\Yaml;

/**
 * Writes the API reference from the code. Run it after changing the API and
 * commit resources/docs; DeveloperDocsTest fails when they are out of step.
 */
class BuildDocs extends Command
{
    protected $signature = 'docs:build';

    protected $description = 'Write the API reference, OpenAPI file and Postman collection from the code';

    public function handle(): int
    {
        if (! class_exists(Scribe::class)) {
            $this->error('Scribe is a development tool. Run this where composer install was run without --no-dev.');

            return self::FAILURE;
        }

        // Its own cache keeps hand edits, which would hide changes in the code.
        File::deleteDirectory(base_path('.scribe'));

        if ($this->call('scribe:generate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        File::ensureDirectoryExists(resource_path('docs'));
        $made = storage_path('app/scribe');
        File::move("{$made}/openapi.yaml", resource_path('docs/openapi.yaml'));
        File::move("{$made}/collection.json", resource_path('docs/collection.json'));
        File::put(resource_path('docs/reference.json'), json_encode($this->reference(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        File::deleteDirectory($made);
        File::deleteDirectory(base_path('.scribe'));

        return self::SUCCESS;
    }

    /** What the reference page shows, in the order it shows it. */
    private function reference(): array
    {
        return collect(File::glob(base_path('.scribe/endpoints/[0-9]*.yaml')))->map(function (string $file) {
            $group = Yaml::parseFile($file);

            return [
                'name' => $group['name'],
                'description' => $group['description'],
                'endpoints' => array_map(fn (array $endpoint) => [
                    'method' => $endpoint['httpMethods'][0],
                    'path' => '/'.preg_replace('#^api/v1/#', '', $endpoint['uri']),
                    'title' => $endpoint['metadata']['title'],
                    'description' => $endpoint['metadata']['description'],
                    'params' => collect(['path' => 'urlParameters', 'query' => 'queryParameters', 'body' => 'bodyParameters'])
                        ->map(fn (string $kind) => collect($endpoint[$kind])->map(fn (array $param) => [
                            'name' => $param['name'], 'type' => $param['type'], 'required' => $param['required'],
                            'description' => $param['description'], 'example' => $param['example'] ?? null,
                        ])->values())->all(),
                    'responses' => array_map(fn (array $response) => [
                        'status' => $response['status'], 'description' => $response['description'], 'body' => json_decode($response['content'], true),
                    ], $endpoint['responses']),
                ], $group['endpoints']),
            ];
        })->all();
    }
}
