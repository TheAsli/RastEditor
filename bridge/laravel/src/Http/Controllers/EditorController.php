<?php

declare(strict_types=1);

namespace RastEditor\Bridge\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RastEditor\Bridge\Client;
use RastEditor\Bridge\Exceptions\RastEditorException;

class EditorController
{
    public function __construct(protected Client $client)
    {
    }

    public function show(Request $request, int $page): View
    {
        $error = null;
        $content = [];
        $session = [];
        $editUrl = '';

        try {
            $content = $this->client->page($page);
            $session = $this->client->editorSession($page, config('rasteditor.return_url'));
            $editUrl = (string) ($session['edit_url'] ?? '');
        } catch (RastEditorException $exception) {
            $error = $exception->getMessage();
        }

        return view('rasteditor::editor', [
            'pageId' => $page,
            'title' => (string) ($content['title'] ?? ('RastEditor #'.$page)),
            'url' => (string) ($session['url'] ?? ''),
            'editUrl' => $editUrl,
            'origin' => $this->origin(),
            'error' => $error,
            'panelTitle' => (string) config('rasteditor.panel_title', 'RastEditor'),
            'height' => (string) config('rasteditor.iframe_height', 'calc(100vh - 64px)'),
            'sessionRoute' => route('rasteditor.editor.session', ['page' => $page]),
        ]);
    }

    public function session(Request $request, int $page): JsonResponse
    {
        try {
            return response()->json($this->client->editorSession(
                $page,
                config('rasteditor.return_url')
            ));
        } catch (RastEditorException $exception) {
            return response()->json([
                'error' => $exception->getMessage(),
                'code' => $exception->errorCode,
            ], 502);
        }
    }

    protected function origin(): string
    {
        $base = (string) config('rasteditor.base_url');
        $parts = parse_url($base);

        if (! is_array($parts) || empty($parts['host'])) {
            return '';
        }

        $scheme = $parts['scheme'] ?? 'https';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return $scheme.'://'.$parts['host'].$port;
    }
}
