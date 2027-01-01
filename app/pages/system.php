<?php
/** 404, enquiry submission, sitemap and robots. */

function page_not_found(): void
{
    $content = '<div class="flex min-h-[70vh] items-center justify-center bg-background px-4"><div class="max-w-md text-center"><h1 class="text-7xl font-bold text-foreground">404</h1>'
        . '<h2 class="mt-4 text-xl font-semibold text-foreground">Page not found</h2><p class="mt-2 text-sm text-muted-foreground">The page you\'re looking for doesn\'t exist or has been moved.</p>'
        . '<div class="mt-6"><a href="' . url('/') . '" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90">Go home</a></div></div></div>';
    render_layout(['title' => 'Page not found | Nishtha Global', 'robots' => 'noindex', 'og' => [], 'jsonld' => []], $content, 404);
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/** POST /track — anonymous engagement events (call clicks, WhatsApp clicks…) stored in tracked_events. */
function handle_track(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        json_out(['ok' => false], 405);
    }
    $in = json_decode((string) file_get_contents('php://input'), true) ?: [];
    $type = preg_replace('/[^a-z0-9_]/i', '', (string) ($in['event_type'] ?? ''));
    if ($type === '') {
        json_out(['ok' => false], 422);
    }
    $cut = fn($k, $n) => isset($in[$k]) && $in[$k] !== null ? mb_substr((string) $in[$k], 0, $n) : null;
    db_exec('POST', 'tracked_events', ['event_type' => mb_substr($type, 0, 60), 'label' => $cut('label', 500), 'page_path' => $cut('page_path', 500), 'referrer' => $cut('referrer', 500)]);
    json_out(['ok' => true]);
}

/** POST /enquiry — same validation and abuse protections as submitEnquiry (enquiry.functions.ts). */
function handle_enquiry(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        json_out(['ok' => false, 'error' => 'Method not allowed.'], 405);
    }
    $in = fn(string $k, int $max) => mb_substr(trim((string) ($_POST[$k] ?? '')), 0, $max);
    if ($in('website', 100) !== '') {
        json_out(['ok' => false, 'error' => 'Unable to send enquiry.'], 400);
    }
    $d = [
        'name' => $in('name', 100), 'phone' => $in('phone', 40), 'email' => $in('email', 255), 'company' => $in('company', 500),
        'product_interest' => $in('product_interest', 500), 'message' => $in('message', 10000), 'source_page' => $in('source_page', 500),
        'referrer' => $in('referrer', 500), 'utm_source' => $in('utm_source', 500), 'utm_medium' => $in('utm_medium', 500), 'utm_campaign' => $in('utm_campaign', 500),
    ];
    if ($d['name'] === '' || mb_strlen($d['phone']) < 5) {
        json_out(['ok' => false, 'error' => 'Please enter your name and a valid phone number.'], 422);
    }
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        json_out(['ok' => false, 'error' => 'Please enter a valid email address.'], 422);
    }

    $settings = get_public_settings();
    if (!empty($settings['recaptcha_enabled']) && !empty($settings['recaptcha_site_key'])) {
        $secret = recaptcha_secret();
        $token = (string) ($_POST['g-recaptcha-response'] ?? '');
        if ($secret === '') {
            json_out(['ok' => false, 'error' => 'Form protection is not configured. Please contact us by phone.'], 503);
        }
        if ($token === '') {
            json_out(['ok' => false, 'error' => 'Please tick "I\'m not a robot" before sending.'], 422);
        }
        $res = recaptcha_verify($secret, $token, $_SERVER['REMOTE_ADDR'] ?? null);
        $codes = $res['error-codes'] ?? [];
        if (empty($res['success']) && array_intersect($codes, ['invalid-input-secret', 'missing-input-secret', 'connection-failed'])) {
            // Our side is misconfigured or Google is unreachable: keep the enquiry rather than lose a customer.
            error_log('reCAPTCHA could not verify an enquiry (' . implode(', ', $codes) . '); accepted without verification. Check the keys in Admin → Integrations.');
        } elseif (empty($res['success'])) {
            json_out(['ok' => false, 'error' => 'Security check failed or expired. Please tick "I\'m not a robot" again.'], 422);
        }
    }

    try {
        $recent = db()->prepare('SELECT COUNT(*) FROM leads WHERE phone = ? AND created_at >= ?');
        $recent->execute([$d['phone'], gmdate('Y-m-d H:i:s', time() - 600)]);
        if ((int) $recent->fetchColumn() >= 3) {
            json_out(['ok' => false, 'error' => 'Please wait before sending another enquiry.'], 429);
        }
        $row = array_map(fn($v) => $v === '' ? null : $v, $d);
        $row['ip'] = $_SERVER['REMOTE_ADDR'] ?? null;
        [$st, $res] = db_exec('POST', 'leads', $row);
        if ($st >= 300) {
            throw new RuntimeException($res['message'] ?? 'insert failed');
        }
        $leadId = (string) ($res[0]['id'] ?? '');
    } catch (Throwable $ex) {
        json_out(['ok' => false, 'error' => 'Unable to send enquiry. Please call us instead.'], 500);
    }

    if (cfg('enquiry_email')) {
        $body = "New enquiry from the website\n\n";
        foreach ($d as $k => $v) {
            if ($v !== '') {
                $body .= ucfirst(str_replace('_', ' ', $k)) . ': ' . $v . "\n";
            }
        }
        if ($leadId !== '') {
            $body .= "\nOpen in admin (update status, add notes):\n" . site()['url'] . '/admin/enquiries?view=' . $leadId . "\n";
        }
        $headers = 'From: ' . site()['email'] . "\r\nContent-Type: text/plain; charset=UTF-8";
        if ($d['email'] !== '' && !preg_match('/[\r\n]/', $d['email'])) {
            $headers .= "\r\nReply-To: " . $d['email'];
        }
        $subject = 'New enquiry: ' . ($d['product_interest'] !== '' ? $d['product_interest'] . ' – ' : '') . $d['name'];
        @mail(cfg('enquiry_email'), '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
    }
    json_out(['ok' => true]);
}

/** Every indexable public page: path => [lastmod, [[image path, caption], ...]]. Used by the sitemap and the admin SEO overview. */
function sitemap_entries(): array
{
    $s = site();
    $entries = [];
    $static = [
        '/' => ['/images/12.jpg', '/images/5.jpg', '/images/Nishtha-Engg-12-scaled.jpg'],
        '/about' => [], '/contact' => [], '/industries' => ['/images/industries.jpg'], '/valve-automation' => ['/images/valve-automation.jpg'],
        '/services' => array_map(fn($sv) => [$sv['image'], $sv['alt']], value_added_services()),
        '/products' => [], '/blog' => [],
    ];
    foreach (services() as $sv) {
        $static['/' . $sv['slug']] = [[$sv['image'], $sv['alt']]];
    }
    foreach ($static as $p => $imgs) {
        $entries[$p] = [null, array_map(fn($i) => is_array($i) ? $i : [$i, $s['legalName']], $imgs)];
    }
    $cg = get_catalogue();
    $cats = [];
    $types = [];
    foreach ($cg['categories'] as $c) {
        $cats[$c['id']] = $c;
        if (!empty($c['robots_index'])) {
            $entries['/products/' . $c['slug']] = [$c['updated_at'] ?? null, !empty($c['image_url']) ? [[$c['image_url'], $c['name']]] : []];
        }
    }
    foreach ($cg['types'] as $t) {
        $c = $cats[$t['category_id']] ?? null;
        $types[$t['id']] = [$t, $c];
        if ($c && !empty($c['robots_index']) && !empty($t['robots_index'])) {
            $imgs = array_map(fn($i) => [$i, $t['name']], array_unique(array_filter(array_merge([$t['image_url'] ?? null], string_list($t['gallery'] ?? [])))));
            $entries['/products/' . $c['slug'] . '/' . $t['slug']] = [$t['updated_at'] ?? null, $imgs];
        }
    }
    foreach ($cg['variants'] as $v) {
        [$t, $c] = $types[$v['product_type_id']] ?? [null, null];
        if ($t && $c && !empty($c['robots_index']) && !empty($t['robots_index']) && ($v['robots_index'] ?? true)) {
            $imgs = !empty($v['main_image_url']) ? [[$v['main_image_url'], $v['name']]] : [];
            $entries['/products/' . $c['slug'] . '/' . $t['slug'] . '/' . $v['slug']] = [$v['updated_at'] ?? null, $imgs];
        }
    }
    foreach (get_published_posts() as $p) {
        if (!empty($p['robots_index'])) {
            $entries['/blog/' . $p['slug']] = [$p['updated_at'] ?? null, !empty($p['cover_image']) ? [[$p['cover_image'], $p['title']]] : []];
        }
    }
    return $entries;
}

/** Sitemap entries minus the pages set to noindex in SEO Overrides. */
function sitemap_public_entries(): array
{
    $overrides = [];
    foreach (db_get('page_seo?select=path,noindex&limit=1000') as $r) {
        $overrides[$r['path']] = !empty($r['noindex']);
    }
    return array_filter(sitemap_entries(), fn($path) => empty($overrides[$path]), ARRAY_FILTER_USE_KEY);
}

/** The sitemap.xml document (also shown in the admin). */
function sitemap_xml(array $entries): string
{
    $origin = site()['url'];
    $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach ($entries as $path => [$lastmod, $imgs]) {
        $out .= '<url><loc>' . e($origin . ($path === '/' ? '/' : $path)) . '</loc>';
        if ($lastmod && ($t = strtotime($lastmod))) {
            $out .= '<lastmod>' . date('Y-m-d', $t) . '</lastmod>';
        }
        foreach ($imgs as [$src, $caption]) {
            if ($abs = abs_url($src)) {
                $out .= '<image:image><image:loc>' . e($abs) . '</image:loc></image:image>';
            }
        }
        $out .= "</url>\n";
    }
    return $out . '</urlset>';
}

function handle_sitemap(): void
{
    $xml = sitemap_xml(sitemap_public_entries());
    header('Content-Type: application/xml; charset=utf-8');
    echo $xml;
}

function handle_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nAllow: /\n"
        . "Disallow: /admin\nDisallow: /auth\nDisallow: /enquiry\nDisallow: /track\n"
        . "Disallow: /app/\nDisallow: /storage/\nDisallow: /database/\n"
        . "\nSitemap: " . site()['url'] . "/sitemap.xml\n";
}

/**
 * /llms.txt (https://llmstxt.org): a plain Markdown map of the site for AI assistants and answer engines.
 * Built live from the catalogue, services and blog so it never goes stale. Only indexable pages are listed.
 */
function llms_txt(): string
{
    $s = site();
    $base = $s['url'];
    $one = fn(?string $t) => trim(preg_replace('/\s+/u', ' ', strip_tags((string) $t)));
    $line = fn(string $name, string $path, ?string $desc) => '- [' . $name . '](' . $base . $path . ')' . ($one($desc) !== '' ? ': ' . $one($desc) : '');

    $out = '# ' . $s['legalName'] . ' (' . $s['name'] . ")\n\n";
    $out .= '> ' . $one($s['description']) . "\n\n";
    $out .= "Key facts:\n\n";
    $out .= '- Legal name: ' . $s['legalName'] . '; brand: ' . $s['name'] . "\n";
    $out .= '- Business: industrial valve manufacturer and supplier, valve automation, testing and project supply' . "\n";
    $out .= '- Founded: ' . $s['foundedYear'] . "\n";
    $out .= '- Location: ' . $one($s['address']) . ', India' . "\n";
    $out .= '- Serves: ' . (cfg('seo', [])['area_served'] ?? 'Worldwide') . "; Oil & Gas, Refineries, Petrochemical, Chemical, Power, Steel, Water and process industries\n";
    $out .= '- Phone / WhatsApp: ' . $s['phone'] . "\n";
    $out .= '- Email: ' . $s['email'] . "\n";
    $out .= '- LinkedIn: ' . $s['linkedinHref'] . "\n";
    $out .= '- Enquiries and quotations: ' . $base . "/contact\n\n";

    $cg = get_catalogue();
    $out .= "## Products\n\n";
    foreach ($cg['categories'] as $c) {
        if (empty($c['robots_index'])) {
            continue;
        }
        $out .= $line($c['name'], '/products/' . $c['slug'], $c['short_description'] ?: $c['description']) . "\n";
        foreach ($cg['types'] as $t) {
            if ($t['category_id'] === $c['id'] && !empty($t['robots_index'])) {
                $out .= '  ' . $line($t['name'], '/products/' . $c['slug'] . '/' . $t['slug'], $t['short_description']) . "\n";
            }
        }
    }

    $out .= "\n## Services\n\n";
    $out .= $line('Value-added services', '/services', 'Valve automation and integration, inspection and testing, modification, coating and documentation before dispatch') . "\n";
    $out .= $line('Valve automation', '/valve-automation', 'Pneumatic and electric actuator sizing, mounting, accessories and functional testing') . "\n";
    foreach (services() as $sv) {
        $out .= $line($sv['name'], '/' . $sv['slug'], $sv['summary']) . "\n";
    }

    $out .= "\n## Company\n\n";
    $out .= $line('About', '/about', 'Company background, capabilities and approach') . "\n";
    $out .= $line('Industries served', '/industries', null) . "\n";
    $out .= $line('Contact', '/contact', 'Address, phone, email and enquiry form') . "\n";

    $posts = array_filter(get_published_posts(), fn($p) => !empty($p['robots_index']));
    if ($posts) {
        $out .= "\n## Articles\n\n";
        foreach (array_slice($posts, 0, 30) as $p) {
            $out .= $line($p['title'], '/blog/' . $p['slug'], $p['excerpt'] ?? null) . "\n";
        }
    }

    $out .= "\n## Optional\n\n";
    $out .= '- [Sitemap](' . $base . "/sitemap.xml): every public page\n";

    return $out;
}

function handle_llms(): void
{
    $out = llms_txt();
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo $out;
}

function serve_media(string $id): never
{
    $row = preg_match('/^[0-9a-f-]{36}$/', $id) ? (db_get('media_library?select=storage_path,mime_type&id=eq.' . $id)[0] ?? null) : null;
    $file = $row ? dirname(__DIR__, 2) . '/uploads/' . $row['storage_path'] : null;
    if ($file && is_file($file) && !str_contains($row['storage_path'], '..')) {
        header('Content-Type: ' . $row['mime_type']);
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: public, max-age=86400');
        readfile($file);
        exit;
    }
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Not found');
}
