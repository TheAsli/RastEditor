<?php

use Illuminate\Support\Facades\Route;
use RastEditor\Bridge\Http\Controllers\ContentController;
use RastEditor\Bridge\Http\Controllers\EditorController;
use RastEditor\Bridge\Http\Controllers\PagesController;

if ('' === (string) config('rasteditor.base_url')) {
    return;
}

$prefix = trim((string) config('rasteditor.route_prefix', 'rasteditor'), '/');
$middleware = (array) config('rasteditor.middleware', ['web']);

Route::prefix($prefix)
    ->middleware($middleware)
    ->name('rasteditor.')
    ->group(function () {
        Route::get('/pages', [PagesController::class, 'index'])->name('pages.index');

        Route::get('/pages/{page}', [ContentController::class, 'show'])
            ->whereNumber('page')
            ->name('pages.show');

        Route::get('/pages/{page}/html', [ContentController::class, 'html'])
            ->whereNumber('page')
            ->name('pages.html');

        Route::get('/editor/{page}', [EditorController::class, 'show'])
            ->whereNumber('page')
            ->name('editor.show');

        Route::post('/editor/{page}/session', [EditorController::class, 'session'])
            ->whereNumber('page')
            ->name('editor.session');
    });
