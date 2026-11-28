@php
    $uiLocale = (string) (config('rasteditor.locale') ?: app()->getLocale());
    $localeKey = strtolower(str_replace('_', '-', $uiLocale));
    $isRtl = str_starts_with($localeKey, 'fa') || str_starts_with($localeKey, 'ar') || str_starts_with($localeKey, 'he');
    $isFa = str_starts_with($localeKey, 'fa');
    $t = $isFa ? [
        'save' => 'ذخیره',
        'reload' => 'بارگذاری مجدد',
        'open' => 'باز کردن در وردپرس',
        'ready' => 'آماده',
        'saving' => 'در حال ذخیره…',
        'saved' => 'ذخیره شد',
        'error' => 'خطا',
        'closed' => 'بسته شد',
        'loading' => 'در حال بارگذاری…',
        'reloading' => 'در حال بارگذاری مجدد…',
        'unavailable' => 'در دسترس نیست',
        'backend_error' => 'بک‌اند ادیتور در دسترس نیست',
    ] : [
        'save' => 'Save',
        'reload' => 'Reload',
        'open' => 'Open in WordPress',
        'ready' => 'Ready',
        'saving' => 'Saving…',
        'saved' => 'Saved',
        'error' => 'Error',
        'closed' => 'Closed',
        'loading' => 'Loading…',
        'reloading' => 'Reloading…',
        'unavailable' => 'Unavailable',
        'backend_error' => 'Editor backend unavailable',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $uiLocale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $panelTitle }} — {{ $title }}</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #0f1115; color: #e8eaed; }
        .rasteditor-bar { display: flex; align-items: center; gap: 12px; height: 56px; padding: 0 16px; background: #0f1115; border-bottom: 1px solid #262b33; }
        .rasteditor-bar__title { font-weight: 600; font-size: 14px; margin-inline-end: auto; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .rasteditor-bar__meta { font-size: 12px; color: #9aa4b2; }
        .rasteditor-bar button, .rasteditor-bar a {
            display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px;
            border-radius: 6px; border: 1px solid #2f3641; background: #171a21; color: #e8eaed;
            font-size: 12px; font-weight: 500; cursor: pointer; text-decoration: none;
        }
        .rasteditor-bar button:hover, .rasteditor-bar a:hover { background: #1f242d; }
        .rasteditor-bar button[disabled] { opacity: .5; cursor: not-allowed; }
        .rasteditor-frame-wrap { position: relative; height: {{ $height }}; background: #fff; }
        .rasteditor-frame-wrap iframe { display: block; width: 100%; height: 100%; border: 0; background: #fff; }
        .rasteditor-state { font-size: 12px; color: #9aa4b2; min-width: 86px; text-align: end; }
        .rasteditor-error { margin: 24px auto; max-width: 640px; padding: 20px; border-radius: 10px; background: #2a1416; border: 1px solid #5c2a2f; color: #ffd5d8; }
        .rasteditor-error h1 { font-size: 16px; margin: 0 0 8px; }
        .rasteditor-error code { font-size: 12px; color: #ffb3b8; }
    </style>
</head>
<body>
    <div class="rasteditor-bar">
        <span class="rasteditor-bar__title">{{ $panelTitle }} · {{ $title }}</span>
        <span class="rasteditor-bar__meta">#{{ $pageId }}</span>
        <span class="rasteditor-state" id="rasteditor-state">—</span>
        <button type="button" id="rasteditor-save">{{ $t['save'] }}</button>
        <button type="button" id="rasteditor-reload">{{ $t['reload'] }}</button>
        @if ($editUrl !== '')
            <a href="{{ $editUrl }}" target="_blank" rel="noopener">{{ $t['open'] }}</a>
        @endif
    </div>

    @if ($error)
        <div class="rasteditor-error" role="alert">
            <h1>{{ $t['backend_error'] }}</h1>
            <p>{{ $error }}</p>
            <p><code>{{ config('rasteditor.base_url') }}</code></p>
        </div>
    @else
        <div class="rasteditor-frame-wrap">
            <iframe
                id="rasteditor-frame"
                src="{{ $url }}"
                title="{{ $panelTitle }}"
                allow="clipboard-read; clipboard-write; fullscreen"
                referrerpolicy="strict-origin-when-cross-origin"
            ></iframe>
        </div>
    @endif

    @if (! $error)
    <script>
    ( function () {
        var frame = document.getElementById( 'rasteditor-frame' );
        var state = document.getElementById( 'rasteditor-state' );
        var saveButton = document.getElementById( 'rasteditor-save' );
        var reloadButton = document.getElementById( 'rasteditor-reload' );
        var targetOrigin = @json( $origin );
        var sessionRoute = @json( $sessionRoute );
        var labels = @json( $t );
        var csrf = document.querySelector( 'meta[name="csrf-token"]' ).content;

        function setState( text ) {
            state.textContent = text;
        }

        function send( type ) {
            try {
                frame.contentWindow.postMessage( { type: type }, targetOrigin || '*' );
            } catch ( error ) {
                setState( labels.unavailable );
            }
        }

        window.addEventListener( 'message', function ( event ) {
            if ( targetOrigin && event.origin !== targetOrigin ) {
                return;
            }
            if ( ! event.data || ! event.data.type ) {
                return;
            }
            if ( event.data.type === 'rasteditor:ready' ) {
                setState( labels.ready );
            } else if ( event.data.type === 'rasteditor:saved' ) {
                setState( labels.saved );
            } else if ( event.data.type === 'rasteditor:error' ) {
                setState( labels.error );
            } else if ( event.data.type === 'rasteditor:closed' ) {
                setState( labels.closed );
            }
        } );

        saveButton.addEventListener( 'click', function () {
            setState( labels.saving );
            send( 'rasteditor:save' );
        } );

        reloadButton.addEventListener( 'click', function () {
            setState( labels.reloading );
            fetch( sessionRoute, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                }
            } ).then( function ( response ) {
                return response.json();
            } ).then( function ( data ) {
                if ( data.url ) {
                    frame.src = data.url;
                    setState( labels.ready );
                } else {
                    setState( labels.error );
                }
            } ).catch( function () {
                setState( labels.error );
            } );
        } );

        frame.addEventListener( 'load', function () {
            if ( '—' === state.textContent ) {
                setState( labels.loading );
            }
        } );
    } )();
    </script>
    @endif
</body>
</html>
