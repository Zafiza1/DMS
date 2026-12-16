<?php

namespace Tests\Feature\Docs;

use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/** T-015: docs/api/openapi.yaml and the Postman collection must list every /api/v1 route (regenerate: php scripts/generate-api-docs.php). */
class OpenApiCoverageTest extends TestCase
{
    private const HINT = ' Run: php scripts/generate-api-docs.php';

    /** @return array<string, true> "method path" => true */
    private function routes(): array
    {
        $out = [];
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1/')) {
                continue;
            }
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $out[strtolower($method).' /'.substr($route->uri(), 7)] = true;
            }
        }

        return $out;
    }

    public function test_every_route_is_in_openapi_and_vice_versa(): void
    {
        $spec = Yaml::parseFile(base_path('../docs/api/openapi.yaml'));
        $this->assertStringStartsWith('3.1', $spec['openapi']);

        $documented = [];
        foreach ($spec['paths'] as $path => $ops) {
            foreach (array_keys($ops) as $method) {
                $documented[$method.' '.$path] = true;
            }
        }

        $this->assertSame([], array_keys(array_diff_key($this->routes(), $documented)), 'Routes missing from openapi.yaml.'.self::HINT);
        $this->assertSame([], array_keys(array_diff_key($documented, $this->routes())), 'openapi.yaml lists routes that no longer exist.'.self::HINT);
    }

    public function test_postman_collection_matches_openapi(): void
    {
        $collection = json_decode(file_get_contents(base_path('../docs/api/DMS.postman_collection.json')), true, 512, JSON_THROW_ON_ERROR);
        $requests = [];
        foreach ($collection['item'] as $folder) {
            foreach ($folder['item'] as $item) {
                $requests[strtolower($item['request']['method']).' '.substr($item['name'], strlen($item['request']['method']) + 1)] = true;
            }
        }

        $this->assertSame([], array_keys(array_diff_key($this->routes(), $requests)), 'Routes missing from the Postman collection.'.self::HINT);
    }
}
