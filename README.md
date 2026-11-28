# RastEditor

RastEditor is the Argneshin visual page builder: a fully rebranded, self-hosted build of the
Elementor editor engine prepared for the Argneshin platform and coded by AsliCode.

- Product version: **1.0.0** (see `VERSION`)
- Engine build: Elementor 4.4.2 + Elementor Pro 4.2.3 (WordPress plugins)
- Brand: **RastEditor** / **RastEditor Pro**
- Mandatory credit footer: `© Argneshin · Coded by AsliCode`

## Important: runtime requirement

RastEditor is a **WordPress plugin pair**. The editor boots inside WordPress (`wp-admin`,
the WP REST API, nonces, `$wpdb`, the WP document model). It cannot be loaded directly by a
Laravel or plain-PHP application, because that application does not provide the WordPress
runtime the editor is built on.

To use RastEditor on a Laravel/plain-PHP site, run WordPress as the editing backend next to
your application, for example:

```
https://example.com            -> your Laravel site
https://editor.example.com     -> WordPress + RastEditor (editing backend)
```

Publish pages from RastEditor, then consume the rendered HTML/JSON in your Laravel site
(through the WP REST API or a small read-only endpoint). Embedding the editor itself is done
by opening the WordPress editor URL in an iframe or a new tab from your admin panel.

## Installation

1. Copy `rasteditor/` into `wp-content/plugins/rasteditor/`.
2. Copy `rasteditor-pro/` into `wp-content/plugins/rasteditor-pro/` (optional Pro package).
3. Activate **RastEditor**, then **RastEditor Pro** in the WordPress Plugins screen.
4. Enter your own RastEditor Pro license key if you use Pro features that require activation.

The plugin directory names are part of the product identity: `rasteditor/rasteditor.php` and
`rasteditor-pro/rasteditor-pro.php`. Keep them.

## Branding layer

`rasteditor/includes/rasteditor/brand.php` is loaded before the engine boots and provides:

| Feature | Behaviour |
| --- | --- |
| Plugin identity | Plugins screen shows RastEditor / RastEditor Pro, author Argneshin, version 1.0.0 |
| UI strings | Builder text domains are rewritten from Elementor to RastEditor at runtime |
| Admin menu | Menu label and icon are rebranded |
| Editor footer | Fixed `© Argneshin · Coded by AsliCode` bar with the product version |
| Front-end footer | Credit footer on every page built with RastEditor |

## Versioning

`VERSION` and the `RASTEDITOR_VERSION` constant are the product version (`vX.Y.Z`).
`RASTEDITOR_PRO_VERSION` tracks the Pro package. The upstream engine version is kept
internally (`ELEMENTOR_VERSION` / `ELEMENTOR_PRO_VERSION`) because database migrations and
Pro/Core compatibility checks depend on it. Do not change those internal constants.

Release flow:

```bash
echo 1.0.1 > VERSION          # bump product version
./scripts/set-version.sh 1.0.1
./scripts/build-zips.sh
git add -A && git commit -m "Release v1.0.1"
git tag v1.0.1 && git push origin main --tags
```

The release workflow builds the plugin ZIPs and publishes a GitHub Release for the tag.

## Development checks

```bash
./scripts/lint-php.sh          # php -l on every first-party PHP file
./scripts/build-zips.sh        # dist/rasteditor-<version>.zip (+ Pro when present)
```

CI runs the same lint plus package build on every push and pull request.

## Persian UI and RTL

The builder interface ships a bundled Persian translation and RTL layout:

- `rasteditor/languages/` contains the Persian PHP and JavaScript translations, so no WordPress language pack is required.
- The editor locale defaults to `fa_IR`; override it with the `RASTEDITOR_LOCALE` constant or the `rasteditor_ui_locale` filter.
- Direction is derived from the locale (`fa`, `ar`, `he` are RTL) and can be overridden with `rasteditor_ui_is_rtl`.
- Elementor/WordPress RTL stylesheets, the editor markup direction and the embed toolbar all follow it.

```php
// wp-config.php
define( 'RASTEDITOR_LOCALE', 'fa_IR' );
```

## Laravel integration

`bridge/` contains the connector for a Laravel front end:

- `bridge/wordpress/rasteditor-bridge.php` — signed REST bridge mu-plugin for WordPress.
- `bridge/laravel/` — Composer package with the HMAC client, editor embed and content routes.

See [bridge/README.md](bridge/README.md) for the full setup, routes, security model and troubleshooting.

## Licensing

- The RastEditor engine is distributed under GPL-3.0 (see `LICENSE`), inherited from the
  Elementor free plugin.
- **RastEditor Pro is not part of this repository.** Elementor Pro is commercial software;
  its code is proprietary and must not be redistributed. Keep `rasteditor-pro/` on your own
  server, out of version control and out of public releases. It is listed in `.gitignore`.

## Security note

The Pro package originally contained an unlicensed build that injected a fake license and
proxied template downloads over plain HTTP with TLS verification disabled. That block was
removed. RastEditor Pro now relies on a legitimate license key entered in the normal
activation flow.

---

**Argneshin** · RastEditor v1.0.0 · Coded by AsliCode
