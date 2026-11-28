<?php

declare(strict_types=1);

namespace RastEditor\Bridge\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use RastEditor\Bridge\Client;

class PagesController
{
    public function __construct(protected Client $client)
    {
    }

    public function index(): JsonResponse
    {
        $ttl = (int) config('rasteditor.cache_ttl', 300);

        $pages = $ttl > 0
            ? Cache::remember('rasteditor:pages', $ttl, fn () => $this->client->pages())
            : $this->client->pages();

        return response()->json(['items' => $pages]);
    }
}
