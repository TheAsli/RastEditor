# RastEditor Bridge — Laravel ↔ WordPress

پل اتصال بین اپلیکیشن Laravel و بک‌اند ادیتور RastEditor روی وردپرس.

```
Browser (Laravel panel)
   │  GET /rasteditor/editor/{page}
   ▼
Laravel  ── HMAC-signed REST ──►  WordPress (editor.example.com)
   │                                 ├─ RastEditor + RastEditor Pro
   ├─ iframe  ◄──── editor session ──┤  one-time login token
   │                                 ├─ rendered HTML + editor JSON
   └─ GET /rasteditor/pages/{id}/html
```

- **WordPress** روی زیردامنه (مثلاً `editor.example.com`) فقط بک‌اند ادیتور است.
- **Laravel** مالک کاربران، دسترسی‌ها و نمایش سایت است.
- ارتباط دوطرفه با **HMAC-SHA256** امضا می‌شود؛ هیچ درخواست بی‌امضا پذیرفته نمی‌شود.
- ورود به ادیتور با **توکن یکبارمصرف ۱۲۰ ثانیه‌ای** انجام می‌شود، نه ارسال رمز.

---

## 1. پیش‌نیازها

- WordPress 6.8+ روی یک زیردامنه با HTTPS (مثلاً `editor.example.com`).
- پلاگین‌های `rasteditor` و در صورت نیاز `rasteditor-pro` فعال.
- PHP 7.4+ روی وردپرس، PHP 8.1+ و Laravel 9/10/11/12 روی اپ.
- هر دو دامنه زیر یک registrable domain باشند تا کوکی ورود داخل iframe کار کند (`app.example.com` + `editor.example.com`).
  اگر دامنه‌ها کاملاً متفاوت‌اند، ورود داخل iframe با محدودیت کوکی شخص ثالث مواجه می‌شود؛ در آن حالت ادیتور را در تب جدید باز کنید.

---

## 2. نصب سمت وردپرس

### ۲.۱ فایل پل

`bridge/wordpress/rasteditor-bridge.php` را در `wp-content/mu-plugins/` بگذارید:

```bash
cp bridge/wordpress/rasteditor-bridge.php /path/to/wp-content/mu-plugins/
```

mu-plugin نیازی به فعال‌سازی ندارد و همیشه بارگذاری می‌شود.

### ۲.۲ تنظیمات در `wp-config.php`

```php
define( 'RASTEDITOR_BRIDGE_SECRET', 'PUT_A_64_CHAR_HEX_SECRET_HERE' );
define( 'RASTEDITOR_BRIDGE_ORIGINS', 'https://app.example.com' );
define( 'RASTEDITOR_BRIDGE_USER', 'admin' ); // کاربری که ادیتور با آن باز می‌شود
```

ساخت secret:

```bash
openssl rand -hex 32
```

`RASTEDITOR_BRIDGE_ORIGINS` با کاما جدا می‌شود و فقط همین originها اجازه‌ی frame کردن ادیتور را دارند.
این مقدار هم در هدر `Content-Security-Policy: frame-ancestors` و هم به‌عنوان `targetOrigin` پیام‌های postMessage استفاده می‌شود.

### ۲.۳ پیوندهای یکتا

REST باید روی `/wp-json/` در دسترس باشد. در پیشخوان: **Settings → Permalinks → Post name**.

بررسی سلامت:

```bash
curl https://editor.example.com/wp-json/rasteditor-bridge/v1/health
```

```json
{
  "ok": true,
  "bridge": "1.0.0",
  "wordpress": "7.1.5",
  "elementor": "4.4.2",
  "rasteditor": "1.0.0",
  "configured": true
}
```

`configured: false` یعنی secret در `wp-config.php` ست نشده است.

### ۲.۴ رفتار پل

| قابلیت | جزئیات |
| --- | --- |
| آزادسازی iframe | روی صفحات ادیتور، `X-Frame-Options` حذف و `frame-ancestors` فقط برای originهای مجاز ست می‌شود |
| ورود یکبارمصرف | `POST /editor-session` توکن می‌سازد؛ مصرف توکن کوکی ورود می‌دهد و ریدایرکت می‌کند |
| postMessage | `rasteditor:ready`, `rasteditor:saved`, `rasteditor:error`, `rasteditor:closed` به والد ارسال می‌شود؛ پیام `rasteditor:save` ذخیره را اجرا می‌کند |
| محدودیت بازگشت | `return_url` فقط روی همان هاست وردپرس پذیرفته می‌شود |

---

## 3. نصب سمت Laravel

### ۳.۱ افزودن پکیج

پکیج در `bridge/laravel/` است. بسته به ساختار پروژه یکی را انتخاب کنید:

**الف) Path repository (مونوریپو / توسعه)**

```json
"repositories": [
    { "type": "path", "url": "../RastEditor/bridge/laravel", "options": { "symlink": true } }
]
```

```bash
composer require argneshin/rasteditor-bridge:*
```

**ب) کپی مستقیم**

پوشه را به `packages/rasteditor-bridge` کپی کنید و همان path repository را با مسیر جدید ثبت کنید.

Service provider به‌صورت auto-discovery ثبت می‌شود. اگر نسخه‌ی Laravel شما auto-discovery ندارد:

```php
// config/app.php
RastEditor\Bridge\RastEditorBridgeServiceProvider::class,
```

### ۳.۲ انتشار کانفیگ

```bash
php artisan vendor:publish --tag=rasteditor-config
```

### ۳.۳ متغیرهای `.env`

```dotenv
RASTEDITOR_URL=https://editor.example.com
RASTEDITOR_SECRET=همان مقدار RASTEDITOR_BRIDGE_SECRET
RASTEDITOR_ROUTE_PREFIX=rasteditor
RASTEDITOR_MIDDLEWARE=web,auth
RASTEDITOR_TIMEOUT=15
RASTEDITOR_CACHE_TTL=300
RASTEDITOR_PANEL_TITLE=RastEditor
RASTEDITOR_IFRAME_HEIGHT=calc(100vh - 64px)
# زبان نوار ابزار embed؛ خالی = زبان اپ لاراول (fa → RTL)
RASTEDITOR_LOCALE=fa
# RASTEDITOR_RETURN_URL=https://app.example.com/admin/pages
```

> `RASTEDITOR_MIDDLEWARE` را حتماً شامل `auth` (و در صورت نیاز gate/Policy) کنید. پیش‌فرض `web` است تا نصب اولیه ساده باشد.

### ۳.۴ محدودکردن دسترسی

روت‌ها با middleware کانفیگ محافظت می‌شوند. برای کنترل دقیق‌تر:

```php
// app/Providers/AppServiceProvider.php
Gate::define('edit-rasteditor', fn (User $user) => $user->is_admin);
```

و در `.env`:

```dotenv
RASTEDITOR_MIDDLEWARE=web,auth,can:edit-rasteditor
```

---

## 4. API پل

همه‌ی روت‌ها زیر prefix کانفیگ‌شده (پیش‌فرض `rasteditor`) قرار می‌گیرند.

| Method | مسیر | توضیح |
| --- | --- | --- |
| GET | `/rasteditor/pages` | لیست صفحه‌های ساخته‌شده با RastEditor |
| GET | `/rasteditor/pages/{id}` | JSON کامل: متادیتا + `html` + `data` + `styles` |
| GET | `/rasteditor/pages/{id}/html` | فقط HTML رندرشده (برای تزریق در Blade) |
| GET | `/rasteditor/editor/{id}` | صفحه‌ی embed ادیتور (iframe + نوار ابزار) |
| POST | `/rasteditor/editor/{id}/session` | توکن تازه‌ی ورود برای reload |

پارامتر `?fresh=1` کش را دور می‌زند (برای دو روت اول).

### نمونه‌ی پاسخ صفحه

```json
{
  "id": 12,
  "title": "About us",
  "slug": "about-us",
  "status": "publish",
  "type": "page",
  "modified": "2026-11-28T09:12:44+00:00",
  "permalink": "https://editor.example.com/about-us/",
  "edit_url": "https://editor.example.com/wp-admin/post.php?post=12&action=elementor",
  "html": "<style>.elementor-12 …</style><div class=\"elementor-element …\">…</div>",
  "data": [ { "id": "a1b2c3d", "elType": "container", "settings": {}, "elements": [] } ],
  "styles": [ "https://editor.example.com/wp-content/uploads/elementor/css/post-12.css" ]
}
```

- `html` همان خروجی `Elementor\Frontend::get_builder_content_for_display()` است و CSS اختصاصی صفحه را به‌صورت inline دارد.
- `data` همان `_elementor_data` است؛ برای بازسازی/مهاجرت یا رندر سمت خودتان.
- `styles` فایل‌های CSS خارجی Elementor (در صورت وجود) است.

---

## 5. استفاده در Laravel

### 5.1 نمایش کامل ادیتور

لینک مستقیم:

```blade
<a href="{{ route('rasteditor.editor.show', ['page' => 12]) }}">Edit with RastEditor</a>
```

یا embed داخل پنل خودتان:

```blade
<iframe
    src="{{ route('rasteditor.editor.show', ['page' => 12]) }}"
    style="width:100%;height:calc(100vh - 64px);border:0"
    allow="clipboard-read; clipboard-write; fullscreen"
></iframe>
```

### 5.2 گرفتن محتوا برای نمایش در سایت

```php
use RastEditor\Bridge\RastEditor;

$page = RastEditor::page(12);      // آرایه کامل
$html = RastEditor::html(12);      // فقط HTML
$tree = RastEditor::data(12);      // ساختار ادیتور
```

```blade
<div class="rasteditor-content">
    {!! $html !!}
</div>
```

برای صفحه‌های public، به‌جای فراخوانی مستقیم می‌توانید خروجی را کش کنید:

```php
$html = Cache::remember("page:about:html", 300, fn () => RastEditor::html(12));
```

### 5.3 رویدادهای ادیتور

داخل صفحه‌ی embed، پیام‌های زیر از iframe می‌رسد:

| پیام | معنی |
| --- | --- |
| `rasteditor:ready` | ادیتور آماده است |
| `rasteditor:saved` | ذخیره با موفقیت انجام شد |
| `rasteditor:error` | ذخیره ناموفق بود |
| `rasteditor:closed` | iframe در حال بسته‌شدن است |

دکمه‌ی Save در نوار ابزار پیام `rasteditor:save` را به ادیتور می‌فرستد و همان مسیر ذخیره‌ی خود Elementor را اجرا می‌کند.

---

## 5.4 فارسی و راست‌به‌چپ

رابط ادیتور به‌صورت پیش‌فرض فارسی (`fa_IR`) و RTL است:

- بسته ترجمه فارسی (PHP و JS) داخل `rasteditor/languages/` قرار دارد و به زبان‌پک وردپرس وابسته نیست.
- locale ادیتور با ثابت `RASTEDITOR_LOCALE` یا فیلتر `rasteditor_ui_locale` قابل تغییر است:

```php
// wp-config.php
define( 'RASTEDITOR_LOCALE', 'fa_IR' );
```

```php
add_filter( 'rasteditor_ui_locale', fn () => 'en_US' );
add_filter( 'rasteditor_ui_is_rtl', fn ( $rtl, $locale ) => 'fa' === substr( $locale, 0, 2 ), 10, 2 );
```

- جهت صفحه، CSSهای `-rtl` المنتور و `dir="rtl"` به‌صورت خودکار فعال می‌شوند.
- نوار ابزار embed شده در لاراول از `RASTEDITOR_LOCALE` (یا locale اپ) پیروی می‌کند؛ `fa` برچسب‌ها را فارسی و چیدمان را RTL می‌کند.
- برای صفحه‌های قدیمی که با کش ذخیره شده‌اند، یک‌بار `?fresh=1` یا پاک‌سازی کش لاراول کافی است.

## 6. امنیت

- **HMAC اجباری:** هر درخواست باید `X-RastEditor-Timestamp` و `X-RastEditor-Signature` داشته باشد.
  امضا روی `METHOD\nROUTE\nTIMESTAMP\nsha256(body)` با secret مشترک محاسبه می‌شود.
- **پنجره‌ی زمانی ۳۰۰ ثانیه:** درخواست قدیمی رد می‌شود؛ ساعت سرورها را همگام نگه دارید (NTP).
- **توکن یکبارمصرف:** TTL ۱۲۰ ثانیه، بعد از اولین استفاده حذف می‌شود.
- **کوکی ورود:** فقط برای کاربر مجاز (`RASTEDITOR_BRIDGE_USER`) و روی HTTPS با پرچم امن ست می‌شود.
- **iframe:** فقط originهای `RASTEDITOR_BRIDGE_ORIGINS` اجازه‌ی frame دارند؛ بقیه با CSP بلاک می‌شوند.
- **Laravel:** روت‌ها را پشت `auth` و Policy نگه دارید؛ HTML خروجی را فقط برای کاربران مجاز سرو کنید.
- secret را در `.env` و `wp-config.php` نگه دارید؛ در گیت، لاگ یا کد فرانت‌اند قرار ندهید.

---

## 7. عیب‌یابی

| نشانه | علت | راه‌حل |
| --- | --- | --- |
| `401 unsigned` | هدرهای امضا نرسیده‌اند | کلاینت پکیج را استفاده کنید؛ پروکسی هدرها را حذف نکند |
| `401 expired` | اختلاف ساعت بیش از ۳۰۰ ثانیه | NTP را روی هر دو سرور فعال کنید |
| `401 bad_signature` | secret متفاوت است | مقدار `.env` و `wp-config.php` را یکی کنید |
| `503 unconfigured` | secret در وردپرس ست نشده | `RASTEDITOR_BRIDGE_SECRET` را اضافه کنید |
| iframe سفید / refused to frame | origin در لیست نیست | `RASTEDITOR_BRIDGE_ORIGINS` را دقیق تنظیم کنید (scheme + host + port) |
| ورود داخل iframe نمی‌ماند | دامنه‌ها cross-site هستند | زیردامنه‌ی همان دامنه استفاده کنید یا ادیتور را در تب جدید باز کنید |
| HTML بدون استایل | سایت Laravel CSS المنتور را ندارد | خروجی `styles` و استایل‌های inline داخل `html` را در صفحه قرار دهید |
| `404` روی `/wp-json/...` | پیوندهای یکتا ساده هستند | Permalinks را روی Post name بگذارید |

---

## 8. نسخه‌بندی

نسخه‌ی پل در `bridge/VERSION`، هدر mu-plugin و `composer.json` نگه‌داری می‌شود.
برای انتشار:

```bash
echo 1.1.0 > bridge/VERSION
# هدر Version در bridge/wordpress/rasteditor-bridge.php و version در composer.json را هم به‌روز کنید
./scripts/build-zips.sh
```

---

**Argneshin** · RastEditor Bridge v1.0.0 · Coded by AsliCode
