<?php

declare(strict_types=1);

namespace RastEditor\Bridge;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array pages()
 * @method static array page(int $pageId)
 * @method static string html(int $pageId)
 * @method static array data(int $pageId)
 * @method static array editorSession(int $pageId, ?string $returnUrl = null)
 * @method static array health()
 *
 * @see \RastEditor\Bridge\Client
 */
class RastEditor extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Client::class;
    }
}
