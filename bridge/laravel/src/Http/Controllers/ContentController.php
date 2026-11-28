<?php

declare(strict_types=1);

namespace RastEditor\Bridge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use RastEditor\Bridge\Client;

class ContentController
{
    public function __construct(protected Client $client)
    {
    }

    /**
     * Full page payload: metadata, rendered HTML, editor JSON and styles.
     */
    public function show(Request $request, int $page): JsonResponse
    {
        return response()->json($this->payload($page, $request->boolean('fresh')));
    }

    /**
     * Rendered page markup, ready to inject into a Blade view.
     */
    public function html(Request $request, int $page): Response
    {
        $payload = $this->payload($page, $request->boolean('fresh'));

        return response((string) ($payload['html'] ?? ''), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-RastEditor-Modified' => (string) ($payload['modified'] ?? ''),
            'X-RastEditor-Id' => (string) ($payload['id'] ?? $page),
            'Cache-Control' => 'private, max-age='.(int) config('rasteditor.cache_ttl', 300),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(int $page, bool $fresh = false): array
    {
        $ttl = (int) config('rasteditor.cache_ttl', 300);

        if ($fresh || $ttl <= 0) {
            return $this->client->page($page);
        }

        return Cache::remember("rasteditor:page:{$page}", $ttl, fn () => $this->client->page($page));
    }
}
