<?php
/** Data access mirroring src/lib/*.functions.ts, reading from the local MySQL database. */

function get_catalogue(): array
{
    static $c;
    return $c ??= [
        'categories' => db_get('product_categories?select=*&published=eq.true&order=sort_order'),
        'types'      => db_get('product_types?select=*&published=eq.true&order=sort_order'),
        'variants'   => db_get('product_variants?select=*&published=eq.true&order=sort_order'),
    ];
}

function find_by(array $rows, callable $fn): ?array
{
    foreach ($rows as $r) {
        if ($fn($r)) {
            return $r;
        }
    }
    return null;
}

function get_catalogue_detail(string $cat, ?string $type = null, ?string $variant = null): ?array
{
    $cg = get_catalogue();
    $category = find_by($cg['categories'], fn($r) => $r['slug'] === $cat);
    $t = $type !== null ? find_by($cg['types'], fn($r) => $r['category_id'] === ($category['id'] ?? null) && $r['slug'] === $type) : null;
    $v = $variant !== null ? find_by($cg['variants'], fn($r) => $r['product_type_id'] === ($t['id'] ?? null) && $r['slug'] === $variant) : null;
    if (!$category || ($type !== null && !$t) || ($variant !== null && !$v)) {
        return null;
    }
    $owner = $v ?? $t ?? $category;
    foreach ([&$category, &$t] as &$rec) {
        if (is_array($rec) && is_array($rec['sections'] ?? null)) {
            foreach ($rec['sections'] as &$s) {
                if (is_array($s) && isset($s['html']) && is_string($s['html'])) {
                    $s['html'] = clean_html($s['html']);
                }
            }
            unset($s);
        }
    }
    unset($rec);
    $owner = $v ?? $t ?? $category;
    $ownerType = $v ? 'product_variant' : ($t ? 'product_type' : 'category');
    $faqs = db_get('content_faqs?select=question,answer&owner_type=eq.' . $ownerType . '&owner_id=eq.' . rawurlencode($owner['id']) . '&published=eq.true&order=sort_order');
    // Section-based pages take their FAQs from the visible faq sections instead.
    if (is_array($owner['sections'] ?? null)) {
        $faqs = [];
        foreach ($owner['sections'] as $s) {
            if (is_array($s) && ($s['kind'] ?? '') === 'faq' && !empty($s['visible']) && is_array($s['rows'] ?? null)) {
                foreach (faq_normalize($s['rows']) as [$q, $a]) {
                    $faqs[] = ['question' => $q, 'answer' => $a];
                }
            }
        }
    } else {
        $faqs = array_map(fn($p) => ['question' => $p[0], 'answer' => $p[1]], faq_normalize(array_map(fn($f) => [$f['question'] ?? '', $f['answer'] ?? ''], $faqs)));
    }
    return ['catalogue' => $cg, 'category' => $category, 'type' => $t, 'variant' => $v, 'faqs' => $faqs];
}

/**
 * Rebuilds clean [question, answer] pairs from FAQ rows. Imported content was split line by line into
 * label/value pairs, so answer bullets ended up as "questions" and questions as "answers". This walks the
 * rows as one stream of lines: a line ending in "?" starts a new question, bullets and plain text belong
 * to the current answer, and a trailing "## Downloads" block (heading + links) is dropped. Rows that are
 * already well formed (label = question, value = answer) pass through unchanged.
 * Rows may be ['label' => .., 'value' => ..] or [question, answer]. Answers keep their lines ("\n").
 */
function faq_normalize(array $rows): array
{
    $out = [];
    $cur = null;
    $push = function () use (&$out, &$cur) {
        if ($cur && $cur[0] !== '' && trim($cur[1]) !== '') {
            $out[] = [$cur[0], trim($cur[1])];
        }
    };
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $label = (string) ($row['label'] ?? $row[0] ?? '');
        $value = (string) ($row['value'] ?? $row[1] ?? '');
        $lines = [];
        foreach (preg_split('/\R/u', $label) as $i => $l) {
            $lines[] = [trim($l), $i === 0];
        }
        foreach (preg_split('/\R/u', $value) as $l) {
            $lines[] = [trim($l), false];
        }
        foreach ($lines as [$line, $isLabel]) {
            if ($line === '') {
                continue;
            }
            if (preg_match('/^#{1,6}\s/u', $line)) {
                $push();
                $cur = null; // headings (e.g. "## Downloads") end the FAQ list; skip what follows until a new question
                continue;
            }
            if (preg_match('/^\[[^\]]*\]\([^)]*\)$/u', $line)) {
                continue; // stray "[Download](url)" lines
            }
            $bullet = (bool) preg_match('/^[-*•]\s+/u', $line);
            $endsQ = (bool) preg_match('/\?(\*\*)?\s*$/u', $line);
            $isQuestion = !$bullet && ($endsQ || ($isLabel && ($cur === null || trim($cur[1]) !== '')));
            if ($isQuestion) {
                $push();
                $q = preg_replace(['/^(?:Q\d*\s*[:.)]|[A-Z][.)]|\d{1,2}[.)])\s+/u', '/\*\*|__/u'], '', $line);
                $cur = [trim($q), ''];
            } elseif ($cur !== null) {
                $cur[1] .= ($cur[1] === '' ? '' : "\n") . $line;
            }
        }
    }
    $push();
    return $out;
}

/** FAQ answer as HTML: "- " lines become a bullet list, **bold** and [text](url) are rendered, the rest escaped. */
function faq_answer_html(string $answer): string
{
    $inline = function (string $t): string {
        $t = e($t);
        $t = preg_replace('/\*\*(.+?)\*\*/u', '<strong class="font-semibold text-foreground">$1</strong>', $t);
        $t = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^)\s]+|\/[^)\s]*)\)/u', fn($m) => '<a class="text-primary underline" href="' . $m[2] . '">' . $m[1] . '</a>', $t);
        return str_replace('**', '', $t);
    };
    $html = '';
    $list = [];
    $flush = function () use (&$html, &$list) {
        if ($list) {
            $html .= '<ul class="mt-2 list-disc space-y-1.5 pl-5">' . implode('', array_map(fn($i) => '<li>' . $i . '</li>', $list)) . '</ul>';
            $list = [];
        }
    };
    foreach (preg_split('/\R/u', trim($answer)) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (preg_match('/^[-*•]\s+(.*)$/u', $line, $m)) {
            $list[] = $inline($m[1]);
        } else {
            $flush();
            $html .= '<p class="mt-2 first:mt-0">' . $inline($line) . '</p>';
        }
    }
    $flush();
    return $html;
}

/** FAQ answer as plain text (for JSON-LD): markdown markers removed, lines joined. */
function faq_answer_text(string $answer): string
{
    $t = preg_replace(['/^[-*•]\s+/mu', '/\*\*|__/u', '/\[([^\]]+)\]\([^)]*\)/u'], ['', '', '$1'], trim($answer));
    return trim(preg_replace('/\s*\R\s*/u', ' ', $t));
}

function get_legacy_redirect(string $path): ?array
{
    $rows = db_get('slug_redirects?select=new_path,status_code&active=eq.true&old_path=eq.' . rawurlencode(rtrim($path, '/')) . '&limit=1');
    return $rows[0] ?? null;
}

function get_website_content(): array
{
    static $w;
    if ($w === null) {
        $rows = db_get('site_settings?select=website_content&id=eq.1');
        $w = is_array($rows[0]['website_content'] ?? null) ? $rows[0]['website_content'] : [];
    }
    return $w;
}

function get_public_settings(): array
{
    static $s;
    return $s ??= (db_get('site_settings?select=ga_measurement_id,ga_enabled,clarity_project_id,clarity_enabled,gtm_container_id,gtm_enabled,google_site_verification,bing_site_verification,cookie_consent_enabled,recaptcha_enabled,recaptcha_site_key&id=eq.1')[0] ?? []);
}

function get_page_seo(string $path): ?array
{
    $rows = db_get('page_seo?select=path,meta_title,meta_description,keywords,og_image,canonical_url,noindex,og_title,og_description,robots_follow,focus_keyword,schema_type&path=eq.' . rawurlencode($path) . '&limit=1');
    return $rows[0] ?? null;
}

function published_filter(): string
{
    $now = rawurlencode(gmdate('Y-m-d\TH:i:s\Z'));
    return 'published=eq.true&published_at=lte.' . $now . '&or=(scheduled_at.is.null,scheduled_at.lte.' . $now . ')';
}

function get_published_posts(): array
{
    return db_get('blog_posts?select=*&' . published_filter() . '&order=published_at.desc');
}

function get_published_post(string $slug): ?array
{
    $rows = db_get('blog_posts?select=*&slug=eq.' . rawurlencode($slug) . '&' . published_filter() . '&limit=1');
    $p = $rows[0] ?? null;
    if ($p && ($p['content_format'] ?? '') === 'html') {
        $p['content'] = clean_html($p['content']);
    }
    return $p;
}

/** Static engineering-service pages (from src/data/catalogue.ts). */
function services(): array
{
    return [
        'fire-fighting-services' => [
            'slug' => 'fire-fighting-services', 'name' => 'Fire Fighting Services', 'image' => '/images/8-e1718791125460.jpg',
            'summary' => 'Design, supply, installation and maintenance of fire fighting systems — hydrant, sprinkler, deluge and foam systems with the right valves and fittings.',
            'points' => ['Fire hydrant & sprinkler systems', 'Deluge and foam systems', 'Fire-rated valves, landing valves and fittings', 'Annual maintenance contracts and testing'],
            'title' => 'Fire Fighting Services: Hydrant & Sprinkler', 'alt' => 'Industrial fire fighting system installation',
        ],
        'insulation-services' => [
            'slug' => 'insulation-services', 'name' => 'Insulation Services', 'image' => '/images/Nishtha-Engg-12-scaled.jpg',
            'summary' => 'Hot and cold insulation for pipelines, valves, tanks and equipment to save energy, protect personnel and control process temperatures.',
            'points' => ['Hot insulation for steam and process lines', 'Cold & cryogenic insulation', 'Removable valve insulation jackets', 'Aluminium / SS cladding'],
            'title' => 'Industrial Insulation Services: Hot & Cold', 'alt' => 'Industrial piping insulation work',
        ],
    ];
}
