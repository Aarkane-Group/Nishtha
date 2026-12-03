<?php
/** Shared helpers: URLs, escaping, HTML sanitising, SEO head model. */

/** Sub-folder the app is served from (e.g. "/nishtha" under XAMPP), "" at the web root. */
function base_path(): string
{
    static $b;
    return $b ??= rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
}

/** Prefix root-relative paths with the base path so links work in a sub-folder. */
function url(string $path = '/'): string
{
    if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
        return $path;
    }
    return base_path() . $path;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function origin(): string
{
    $configured = cfg('site_url');
    if ($configured) {
        return rtrim($configured, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
}

/** Request path relative to the app root, without query string or trailing slash. */
function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = rawurldecode($path);
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $path = '/' . trim($path, '/');
    return $path;
}

/**
 * Thrown instead of sending output while the admin SEO overview renders a page in capture mode
 * (see seo_capture_page()). $data holds the final head, the head before admin overrides, or a redirect.
 */
final class SeoCapture extends RuntimeException
{
    public function __construct(public readonly array $data)
    {
        parent::__construct('seo-capture');
    }
}

function seo_capturing(): bool
{
    return !empty($GLOBALS['__seo_capture']);
}

function redirect(string $to, int $status = 301): never
{
    if (seo_capturing()) {
        throw new SeoCapture(['redirect' => $to, 'status' => $status]);
    }
    header('Location: ' . (preg_match('#^https?://#i', $to) ? $to : url($to)), true, $status);
    exit;
}

/** Company details: static defaults overlaid with the live site_settings.website_content.company. */
function site(): array
{
    static $s;
    if ($s === null) {
        $s = cfg('site');
        $company = get_website_content()['company'] ?? [];
        foreach (['name', 'legalName', 'logo', 'email', 'phone', 'address'] as $k) {
            if (!empty($company[$k]) && is_string($company[$k])) {
                $s[$k] = $company[$k];
            }
        }
        $s['phoneHref'] = 'tel:' . preg_replace('/[^+0-9]/', '', $s['phone']);
        $s['emailHref'] = 'mailto:' . $s['email'];
        $s['url'] = origin();
    }
    return $s;
}

/** Absolute URL on the public site for a root-relative path ("/images/x.jpg" → "https://site/images/x.jpg"). */
function abs_url(?string $path): ?string
{
    if ($path === null || $path === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return $path[0] === '/' ? site()['url'] . $path : null;
}

/** width/height attributes for a local image (prevents layout shift); empty when unknown. */
function img_size_attrs(?string $src): string
{
    static $cache = [];
    if (!$src || $src[0] !== '/' || str_starts_with($src, '//')) {
        return '';
    }
    if (!array_key_exists($src, $cache)) {
        $cache[$src] = '';
        $file = dirname(__DIR__) . parse_url($src, PHP_URL_PATH);
        if (!is_file($file) && preg_match('#^/api/public/media/([0-9a-f-]{36})#i', $src, $m)) {
            $row = db_get('media_library?select=storage_path&id=eq.' . $m[1] . '&limit=1')[0] ?? null;
            $file = $row && !str_contains($row['storage_path'], '..') ? dirname(__DIR__) . '/uploads/' . ltrim($row['storage_path'], '/') : '';
        }
        if ($file && is_file($file) && ($size = @getimagesize($file))) {
            $cache[$src] = ' width="' . (int) $size[0] . '" height="' . (int) $size[1] . '"';
        }
    }
    return $cache[$src];
}

/** Alt text for an image: the media library's alt text when set, otherwise the given fallback. */
function img_alt(?string $src, string $fallback): string
{
    static $map;
    if ($map === null) {
        $map = [];
        foreach (db_get('media_library?select=public_url,alt_text&limit=5000') as $r) {
            if (!empty($r['alt_text'])) {
                $map[$r['public_url']] = $r['alt_text'];
            }
        }
    }
    return ($src !== null ? ($map[$src] ?? null) : null) ?: $fallback;
}

/** <img> tag with alt text, intrinsic size and lazy loading. */
function img_tag(?string $src, string $alt, string $class = '', bool $lazy = true, string $extra = ''): string
{
    if (!$src) {
        return '';
    }
    return '<img src="' . e(url($src)) . '" alt="' . e(img_alt($src, $alt)) . '"' . img_size_attrs($src)
        . ($class !== '' ? ' class="' . e($class) . '"' : '') . ($lazy ? ' loading="lazy" decoding="async"' : '') . $extra . '>';
}

/** First candidate that fits within $max characters (search result title/description limits), else the last one. */
function seo_fit(array $candidates, int $max): string
{
    foreach ($candidates as $c) {
        if (mb_strlen($c) <= $max) {
            return $c;
        }
    }
    return end($candidates);
}

/** BreadcrumbList JSON-LD from [[name, path-or-url], ...]. */
function breadcrumb_schema(array $crumbs): array
{
    return [
        '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => array_map(fn($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => abs_url($c[1]) ?? $c[1]], $crumbs, array_keys($crumbs)),
    ];
}

/** Visible breadcrumb trail from [[name, path|null], ...]; the last item is the current page. $style: 'light' bar or 'dark' (inside a steel header). */
function breadcrumb_nav(array $crumbs, string $style = 'light'): string
{
    $dark = $style === 'dark';
    $parts = [];
    $last = count($crumbs) - 1;
    foreach ($crumbs as $i => [$name, $path]) {
        $parts[] = $i === $last || !$path
            ? '<span' . ($i === $last ? ' aria-current="page" class="' . ($dark ? 'text-steel-foreground' : 'text-foreground') . ' font-medium"' : '') . '>' . e($name) . '</span>'
            : '<a href="' . e(url($path)) . '" class="transition-colors ' . ($dark ? 'hover:text-steel-foreground' : 'hover:text-primary') . '">' . e($name) . '</a>';
    }
    $nav = '<nav aria-label="Breadcrumb" class="mx-auto flex max-w-7xl flex-wrap items-center gap-2 px-4 text-xs sm:px-6 ' . ($dark ? 'pt-8 text-steel-foreground/60' : 'py-4 text-muted-foreground') . '">'
        . implode(breadcrumb_chevron(), $parts) . '</nav>';
    return $dark ? $nav : '<div class="border-b border-border bg-muted/40">' . $nav . '</div>';
}

function safe_href(string $href): string
{
    return preg_match('#^(https?://|mailto:|tel:|/(?!/)|\#)#i', $href) ? $href : '#';
}

/** Like safe_href but also rebases root-relative paths for sub-folder installs. */
function href(string $href): string
{
    return url(safe_href($href));
}

function string_list($value): array
{
    return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
}

function spec_list($value): array
{
    $out = [];
    if (is_array($value)) {
        foreach ($value as $i) {
            if (is_array($i) && is_string($i['label'] ?? null) && is_string($i['value'] ?? null)) {
                $out[] = ['label' => $i['label'], 'value' => $i['value']];
            }
        }
    }
    return $out;
}

/** Allow-list HTML sanitiser equivalent to src/lib/html.server.ts (sanitize-html). */
function clean_html(string $html): string
{
    if (trim($html) === '') {
        return '';
    }
    $allowed = array_flip(['address', 'article', 'aside', 'footer', 'header', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hgroup', 'main', 'nav', 'section', 'blockquote', 'dd', 'div', 'dl', 'dt', 'figcaption', 'figure', 'hr', 'li', 'ol', 'p', 'pre', 'ul', 'a', 'abbr', 'b', 'bdi', 'bdo', 'br', 'cite', 'code', 'data', 'dfn', 'em', 'i', 'kbd', 'mark', 'q', 'rb', 'rp', 'rt', 'rtc', 'ruby', 's', 'samp', 'small', 'span', 'strike', 'strong', 'sub', 'sup', 'time', 'u', 'var', 'wbr', 'caption', 'col', 'colgroup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr', 'img']);
    $dropWithContent = array_flip(['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'textarea', 'template', 'svg', 'math', 'form', 'select', 'option', 'button', 'input']);
    $attrs = ['a' => ['href', 'title', 'target', 'rel'], 'img' => ['src', 'alt', 'width', 'height'], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan']];

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $doc->getElementById('__root');
    if (!$root) {
        return e(strip_tags($html));
    }

    $walk = function (DOMNode $node) use (&$walk, $allowed, $dropWithContent, $attrs, $doc): void {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }
            if (!($child instanceof DOMElement)) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if (isset($dropWithContent[$tag])) {
                $node->removeChild($child);
                continue;
            }
            $walk($child);
            if (!isset($allowed[$tag])) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->name);
                $ok = $name === 'class' || in_array($name, $attrs[$tag] ?? [], true);
                if ($ok && in_array($name, ['href', 'src'], true) && !preg_match('#^(https?:|mailto:|tel:|/(?!/)|\#)#i', trim($attr->value))) {
                    $ok = false;
                }
                if (!$ok) {
                    $child->removeAttribute($attr->name);
                }
            }
        }
    };
    $walk($root);
    $out = '';
    foreach ($root->childNodes as $c) {
        $out .= $doc->saveHTML($c);
    }
    return $out;
}

/** HTML-ish text to paragraphs (mirrors plainToHtml). */
function plain_to_html(string $text): string
{
    return implode('', array_map(fn($p) => '<p>' . nl2br(e($p), false) . '</p>', preg_split('/\n\n+/', $text)));
}

/**
 * Page head model. Keys: title, description, og (assoc), robots, canonical, jsonld (list), og_type.
 * Applies admin-managed per-page SEO overrides (page_seo) like withSeo() in src/lib/seo.ts.
 */
function apply_seo(array $head, ?array $seo): array
{
    if (!$seo) {
        return $head;
    }
    if (!empty($seo['meta_title'])) {
        $head['title'] = $seo['meta_title'];
    }
    if (!empty($seo['meta_description'])) {
        $head['description'] = $seo['meta_description'];
        $head['og']['og:description'] = $seo['og_description'] ?: $seo['meta_description'];
        $head['og']['twitter:description'] = $seo['meta_description'];
    } elseif (!empty($seo['og_description'])) {
        $head['og']['og:description'] = $seo['og_description'];
    }
    if (!empty($seo['og_title']) || !empty($seo['meta_title'])) {
        $head['og']['og:title'] = $seo['og_title'] ?: $seo['meta_title'];
    }
    if (!empty($seo['meta_title'])) {
        $head['og']['twitter:title'] = $seo['meta_title'];
    }
    if (!empty($seo['keywords'])) {
        $head['keywords'] = $seo['keywords'];
    }
    if (!empty($seo['og_image']) && ($img = abs_url($seo['og_image']))) {
        $head['og']['og:image'] = $img;
        $head['og']['twitter:image'] = $img;
    }
    if (!empty($seo['noindex'])) {
        $head['robots'] = 'noindex, ' . (($seo['robots_follow'] ?? true) ? 'follow' : 'nofollow');
    } elseif (array_key_exists('robots_follow', $seo) && !$seo['robots_follow']) {
        $head['robots'] = 'index, nofollow';
    }
    if (!empty($seo['canonical_url'])) {
        $head['canonical'] = $seo['canonical_url'];
    }
    return $head;
}

/**
 * Standard head for a public static page. $crumb is the page's breadcrumb label;
 * every page except the home page gets BreadcrumbList structured data.
 */
function page_head(string $title, string $description, string $path, ?string $crumb = null, ?string $image = null): array
{
    $canonical = site()['url'] . $path;
    $og = [
        'og:title' => $title,
        'og:description' => $description,
        'og:type' => 'website',
        'og:url' => $canonical,
        'twitter:card' => 'summary_large_image',
    ];
    if ($image && ($abs = abs_url($image))) {
        $og['og:image'] = $abs;
        $og['twitter:image'] = $abs;
    }
    $page = ['@context' => 'https://schema.org', '@type' => 'WebPage', '@id' => $canonical . '#webpage', 'url' => $canonical, 'name' => $title,
        'description' => $description, 'isPartOf' => ['@id' => site()['url'] . '/#website'], 'inLanguage' => 'en'];
    if ($image && ($abs = abs_url($image))) {
        $page['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $abs];
    }
    $jsonld = [$page];
    if ($path !== '/') {
        $jsonld[] = breadcrumb_schema([['Home', '/'], [$crumb ?? ucwords(str_replace('-', ' ', trim($path, '/'))), $path]]);
    }
    return [
        'title' => $title,
        'description' => $description,
        'canonical' => $canonical,
        'og' => $og,
        'jsonld' => $jsonld,
    ];
}

/** reCAPTCHA secret key: Admin → Integrations (database) first, then the RECAPTCHA_SECRET_KEY environment variable. */
function recaptcha_secret(): string
{
    try {
        $v = db()->query('SELECT recaptcha_secret_key FROM site_settings WHERE id = 1')->fetchColumn();
        if (is_string($v) && trim($v) !== '') {
            return trim($v);
        }
    } catch (Throwable $e) {
        // Column not added yet — fall back to the environment variable.
    }
    return (string) (getenv('RECAPTCHA_SECRET_KEY') ?: '');
}

/** Ask Google to verify a reCAPTCHA response token. Returns Google's JSON reply (['success' => bool, 'error-codes' => [...]]). */
function recaptcha_verify(string $secret, string $token, ?string $ip = null): array
{
    $post = ['secret' => $secret, 'response' => $token];
    if ($ip) {
        $post['remoteip'] = $ip;
    }
    $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5]);
    $raw = curl_exec($ch);
    $res = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($res) ? $res : ['success' => false, 'error-codes' => ['connection-failed']];
}

/** Adds site_settings.recaptcha_secret_key on databases created before it existed (safe to call repeatedly). */
function recaptcha_ensure_column(): void
{
    if (isset(db_columns('site_settings')['recaptcha_secret_key'])) {
        return;
    }
    try {
        db()->exec('ALTER TABLE site_settings ADD COLUMN recaptcha_secret_key VARCHAR(255) NULL AFTER recaptcha_site_key');
    } catch (Throwable $e) {
        // Already added by a concurrent request, or no ALTER permission — the migration file covers it.
    }
    db_columns('site_settings', true);
}
