<?php

declare(strict_types=1);

namespace RastEditor\Bridge;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Response;
use RastEditor\Bridge\Exceptions\RastEditorException;
use RastEditor\Bridge\Support\Signer;

class Client
{
    public const REST_PREFIX = '/rasteditor-bridge/v1';

    public function __construct(
        protected string $baseUrl,
        protected string $secret,
        protected int $timeout = 15,
        protected ?HttpFactory $http = null
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pages(): array
    {
        return $this->request('GET', '/pages')['items'] ?? [];
    }

    /**
     * Full page payload: metadata, rendered HTML, editor data and styles.
     *
     * @return array<string, mixed>
     */
    public function page(int $pageId): array
    {
        return $this->request('GET', '/pages/'.$pageId);
    }

    public function html(int $pageId): string
    {
        return (string) ($this->page($pageId)['html'] ?? '');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function data(int $pageId): array
    {
        return (array) ($this->page($pageId)['data'] ?? []);
    }

    /**
     * Create a one-time editor login URL on the WordPress backend.
     *
     * @return array{url: string, expires: int, page_id: int, edit_url: string}
     */
    public function editorSession(int $pageId, ?string $returnUrl = null): array
    {
        $payload = ['page_id' => $pageId];

        if ($returnUrl) {
            $payload['return_url'] = $returnUrl;
        }

        return $this->request('POST', '/editor-session', $payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function health(): array
    {
        return $this->request('GET', '/health');
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>
     */
    protected function request(string $method, string $route, ?array $payload = null): array
    {
        if ('' === $this->secret) {
            throw new RastEditorException('RASTEDITOR_SECRET is not configured.', 0, 'unconfigured');
        }

        $body = null === $payload
            ? ''
            : (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $timestamp = time();
        $restRoute = self::REST_PREFIX.$route;
        $signature = Signer::signature($method, $restRoute, $body, $timestamp, $this->secret);

        $url = rtrim($this->baseUrl, '/').'/wp-json'.$restRoute;

        /** @var Response $response */
        $response = $this->http()->timeout($this->timeout)
            ->withHeaders([
                'X-RastEditor-Timestamp' => (string) $timestamp,
                'X-RastEditor-Signature' => $signature,
                'Accept' => 'application/json',
            ])
            ->withBody($body, 'application/json')
            ->send($method, $url);

        if ($response->failed()) {
            $json = $response->json();
            $message = is_array($json) ? (string) ($json['message'] ?? '') : $response->body();
            $code = is_array($json) ? (string) ($json['code'] ?? '') : null;

            throw RastEditorException::fromResponse($response->status(), $code ?: null, $message);
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new RastEditorException('Unexpected response from the RastEditor backend.', $response->status(), 'invalid_json');
        }

        return $json;
    }

    protected function http(): HttpFactory
    {
        return $this->http ??= new HttpFactory();
    }
}
