<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class ApiDocsController extends Controller
{
    /**
     * Dynamically generate an OpenAPI 3.0.3 schema from registered API routes
     * so interactive documentation never drifts out of sync with routes/api.php.
     */
    public function schema(): JsonResponse
    {
        $paths = [];
        $tagsSet = [];

        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');
            if (! Str::startsWith($uri, 'api/v2/') && $uri !== 'oai') {
                continue;
            }

            $methods = array_values(array_filter(
                array_map('strtolower', $route->methods()),
                fn (string $m) => ! in_array($m, ['head', 'options'], true)
            ));

            $middlewares = $route->gatherMiddleware();
            $requiresAuth = in_array('auth:sanctum', $middlewares, true);
            $permission = $this->extractPermission($middlewares);
            $throttle = $this->extractThrottle($middlewares);
            $tag = $this->resolveTag($uri);
            $tagsSet[$tag] = true;

            $openApiPath = '/'.$uri;
            $parameters = $this->extractPathParameters($uri);

            foreach ($methods as $method) {
                $operation = [
                    'tags' => [$tag],
                    'summary' => $this->buildSummary($method, $uri),
                    'operationId' => $this->buildOperationId($method, $uri),
                    'responses' => [
                        '200' => [
                            'description' => 'Permintaan berhasil',
                            'content' => [
                                'application/json' => [
                                    'schema' => [
                                        '$ref' => '#/components/schemas/ApiSuccessResponse',
                                    ],
                                ],
                            ],
                        ],
                        '422' => ['description' => 'Validasi gagal'],
                    ],
                ];

                $notes = [];
                if ($permission !== null) {
                    $notes[] = "Memerlukan izin RBAC: `{$permission}`.";
                }
                if ($throttle !== null) {
                    $notes[] = "Rate limit: `{$throttle}`.";
                }
                if ($notes !== []) {
                    $operation['description'] = implode(' ', $notes);
                }

                if ($parameters !== []) {
                    $operation['parameters'] = $parameters;
                }

                if ($requiresAuth) {
                    $operation['security'] = [['bearerAuth' => []]];
                    $operation['responses']['401'] = ['description' => 'Unauthorized (token tidak valid atau tidak ada)'];
                }

                if (in_array($method, ['post', 'put', 'patch'], true)) {
                    $isMultipart = Str::contains($uri, ['/photo', '/cover', '/upload-file', '/import-']);
                    $operation['requestBody'] = [
                        'required' => false,
                        'content' => $isMultipart
                            ? ['multipart/form-data' => ['schema' => ['type' => 'object']]]
                            : ['application/json' => ['schema' => ['type' => 'object']]],
                    ];
                }

                $paths[$openApiPath][$method] = $operation;
            }
        }

        ksort($paths);
        $tagNames = array_keys($tagsSet);
        sort($tagNames);

        return response()->json([
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'Iopri Library API',
                'version' => '2.0.0',
                'description' => 'Dokumentasi interaktif REST API v2 untuk Portal Publik dan Back Office Iopri Library (Perpustakaan Pusat Penelitian Kelapa Sawit).',
            ],
            'servers' => [
                ['url' => 'https://api-inlislite.vercel.app', 'description' => 'Production (Vercel)'],
                ['url' => 'http://localhost:8000', 'description' => 'Local Development'],
            ],
            'tags' => array_map(fn (string $name) => ['name' => $name], $tagNames),
            'paths' => $paths,
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                        'bearerFormat' => 'Sanctum Token',
                        'description' => 'Token yang diperoleh dari POST /api/v2/auth/login',
                    ],
                ],
                'schemas' => [
                    'ApiSuccessResponse' => [
                        'type' => 'object',
                        'properties' => [
                            'success' => ['type' => 'boolean', 'example' => true],
                            'message' => ['type' => 'string', 'example' => 'OK'],
                            'data' => ['type' => 'object'],
                        ],
                    ],
                    'ApiErrorResponse' => [
                        'type' => 'object',
                        'properties' => [
                            'success' => ['type' => 'boolean', 'example' => false],
                            'error' => [
                                'type' => 'object',
                                'properties' => [
                                    'code' => ['type' => 'string', 'example' => 'VALIDATION_ERROR'],
                                    'message' => ['type' => 'string'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);
    }

    public function ui(): Response
    {
        $specUrl = url('/api/openapi.json');

        $html = <<<HTML
<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Iopri Library API Documentation</title>
  </head>
  <body>
    <script
      id="api-reference"
      data-url="{$specUrl}"
    ></script>
    <script src="https://cdn.jsdelivr.net/npm/@scalar/api-reference"></script>
  </body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    private function resolveTag(string $uri): string
    {
        if ($uri === 'oai' || Str::startsWith($uri, 'api/v2/public/oai')) {
            return 'Public - OAI-PMH';
        }
        if (Str::startsWith($uri, 'api/v2/public/')) {
            $segment = Str::of($uri)->after('api/v2/public/')->before('/')->toString();

            return 'Public - '.Str::headline($segment);
        }

        $segment = Str::of($uri)->after('api/v2/')->before('/')->toString();

        return 'Back Office - '.Str::headline($segment);
    }

    /**
     * @param  array<int, string>  $middlewares
     */
    private function extractPermission(array $middlewares): ?string
    {
        foreach ($middlewares as $mw) {
            if (is_string($mw) && Str::startsWith($mw, 'permission:')) {
                return Str::after($mw, 'permission:');
            }
        }

        return null;
    }

    /**
     * @param  array<int, string>  $middlewares
     */
    private function extractThrottle(array $middlewares): ?string
    {
        foreach ($middlewares as $mw) {
            if (is_string($mw) && Str::startsWith($mw, 'throttle:')) {
                return Str::after($mw, 'throttle:').' req/menit';
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function extractPathParameters(string $uri): array
    {
        preg_match_all('/\{([^}]+)\}/', $uri, $matches);
        $params = [];

        foreach ($matches[1] ?? [] as $paramName) {
            $params[] = [
                'name' => $paramName,
                'in' => 'path',
                'required' => true,
                'schema' => ['type' => 'string'],
            ];
        }

        return $params;
    }

    private function buildSummary(string $method, string $uri): string
    {
        $clean = Str::of($uri)->after('api/v2/')->replace('/', ' / ')->toString();

        return strtoupper($method).' '.$clean;
    }

    private function buildOperationId(string $method, string $uri): string
    {
        return strtolower($method).'_'.Str::slug(str_replace(['/', '{', '}'], '_', $uri), '_');
    }
}
