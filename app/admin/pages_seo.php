<?php
/**
 * SEO Overview: the real meta title and description of every public page, read by rendering each page
 * in capture mode (render_layout() throws SeoCapture instead of printing), with inline editing.
 */

const SEO_TITLE_MAX = 60;
const SEO_TITLE_MIN = 30;
const SEO_DESC_MAX = 160;
const SEO_DESC_MIN = 70;

/** Render one public path without output and return its final head. */
function seo_capture_page(string $path): array
{
    $saved = [$_SERVER['REQUEST_URI'] ?? '/', $_SERVER['QUERY_STRING'] ?? '', $_GET];
    $_SERVER['REQUEST_URI'] = base_path() . $path;
    $_SERVER['QUERY_STRING'] = '';
    $_GET = [];
    $GLOBALS['__seo_capture'] = true;
    $level = ob_get_level();
    ob_start();
    try {
        route_public($path);
        $r = ['error' => 'The page did not render.'];
    } catch (SeoCapture $c) {
        $r = $c->data;
    } catch (Throwable $e) {
        $r = ['error' => $e->getMessage()];
    } finally {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
        [$_SERVER['REQUEST_URI'], $_SERVER['QUERY_STRING'], $_GET] = $saved;
        unset($GLOBALS['__seo_capture']);
    }
    $s = site();
    $head = $r['head'] ?? [];
    $base = $r['base'] ?? [];
    return [
        'title' => isset($r['head']) ? (string) ($head['title'] ?? ($s['name'] . ' — ' . $s['tagline'])) : '',
        'description' => isset($r['head']) ? (string) ($head['description'] ?? $s['description']) : '',
        'base_title' => (string) ($base['title'] ?? ''),
        'base_description' => (string) ($base['description'] ?? ''),
        'robots' => (string) ($head['robots'] ?? 'index, follow'),
        'status' => (int) ($r['status'] ?? 0),
        'redirect' => $r['redirect'] ?? null,
        'error' => $r['error'] ?? null,
    ];
}

/** Where a path's title/description is stored: a catalogue or blog record, or a page override. */
function seo_source(string $path): array
{
    static $map;
    if ($map === null) {
        $map = [];
        $cg = get_catalogue();
        $cats = array_column($cg['categories'], null, 'id');
        $types = array_column($cg['types'], null, 'id');
        foreach ($cg['categories'] as $c) {
            $map['/products/' . $c['slug']] = ['kind' => 'category', 'table' => 'product_categories', 'rec' => $c, 'edit' => '/admin/products?edit=category:' . $c['id']];
        }
        foreach ($cg['types'] as $t) {
            if ($c = $cats[$t['category_id']] ?? null) {
                $map['/products/' . $c['slug'] . '/' . $t['slug']] = ['kind' => 'product', 'table' => 'product_types', 'rec' => $t, 'edit' => '/admin/products?edit=type:' . $t['id']];
            }
        }
        foreach ($cg['variants'] as $v) {
            $t = $types[$v['product_type_id']] ?? null;
            if ($t && ($c = $cats[$t['category_id']] ?? null)) {
                $map['/products/' . $c['slug'] . '/' . $t['slug'] . '/' . $v['slug']] = ['kind' => 'variant', 'table' => 'product_variants', 'rec' => $v, 'edit' => null];
            }
        }
        foreach (get_published_posts() as $p) {
            $map['/blog/' . $p['slug']] = ['kind' => 'blog', 'table' => 'blog_posts', 'rec' => $p, 'edit' => '/admin/blog?edit=' . $p['id']];
        }
    }
    return $map[$path] ?? ['kind' => 'page', 'table' => 'page_seo', 'rec' => null, 'edit' => '/admin/seo?path=' . rawurlencode($path)];
}

/** The text a page would use with no custom title/description (shown as the placeholder in the editor). */
function seo_auto_text(array $src, string $path, array $cap): array
{
    $t = $cap['base_title'];
    $d = $cap['base_description'];
    if (in_array($src['kind'], ['category', 'product', 'variant'], true) && ($src['rec']['meta_title'] || $src['rec']['meta_description'])) {
        $p = explode('/', trim($path, '/'));
        if ($detail = get_catalogue_detail($p[1] ?? '', $p[2] ?? null, $p[3] ?? null)) {
            $key = $detail['variant'] ? 'variant' : ($detail['type'] ? 'type' : 'category');
            $detail[$key]['meta_title'] = '';
            $detail[$key]['meta_description'] = '';
            $h = catalogue_head($detail, $path);
            [$t, $d] = [$h['title'], $h['description']];
        }
    } elseif ($src['kind'] === 'blog') {
        // Same fallbacks as page_blog_post().
        $t = $src['rec']['title'] . ' | ' . site()['name'];
        $d = $src['rec']['excerpt'] ?: 'Industrial valve insight from Nishtha Engineering Services.';
    }
    return ['auto_title' => $t, 'auto_description' => $d];
}

const SEO_KIND_LABEL = ['page' => 'Page', 'category' => 'Category', 'product' => 'Product', 'variant' => 'Variant', 'blog' => 'Blog post'];

/** All public pages with their live title/description, source and issues. */
function seo_overview_rows(): array
{
    $overrides = array_column(dbu_get('page_seo?select=*&limit=1000'), null, 'path');
    $paths = array_keys(sitemap_entries());
    foreach (array_keys($overrides) as $p) {
        if (!in_array($p, $paths, true)) {
            $paths[] = $p;
        }
    }
    $rows = [];
    foreach ($paths as $path) {
        $cap = seo_capture_page($path);
        $src = seo_source($path);
        $ov = $overrides[$path] ?? null;
        $ovTitle = (string) ($ov['meta_title'] ?? '');
        $ovDesc = (string) ($ov['meta_description'] ?? '');
        $recTitle = (string) ($src['rec']['meta_title'] ?? '');
        $recDesc = (string) ($src['rec']['meta_description'] ?? '');
        $rows[] = $cap + [
            'path' => $path,
            'kind' => $src['kind'],
            'edit' => $src['edit'],
            'name' => $src['rec']['name'] ?? $src['rec']['title'] ?? null,
            // What is saved in the admin right now (shown in the editor) and whether it differs from the automatic text.
            'custom_title' => $ovTitle !== '' ? $ovTitle : $recTitle,
            'custom_description' => $ovDesc !== '' ? $ovDesc : $recDesc,
            'title_custom' => $ovTitle !== '' || $recTitle !== '',
            'desc_custom' => $ovDesc !== '' || $recDesc !== '',
            'has_override' => $ovTitle !== '' || $ovDesc !== '',
        ] + seo_auto_text($src, $path, $cap);
    }
    // Issues
    $titleCount = array_count_values(array_map(fn($r) => mb_strtolower($r['title']), array_filter($rows, fn($r) => $r['title'] !== '')));
    $descCount = array_count_values(array_map(fn($r) => mb_strtolower($r['description']), array_filter($rows, fn($r) => $r['description'] !== '')));
    foreach ($rows as &$r) {
        $i = [];
        $tl = mb_strlen($r['title']);
        $dl = mb_strlen($r['description']);
        if ($r['error'] || $r['redirect'] || ($r['status'] && $r['status'] !== 200)) {
            $i[] = ['error', 'page', $r['redirect'] ? 'Redirects to ' . $r['redirect'] : ($r['error'] ? 'Error: ' . $r['error'] : 'Returns HTTP ' . $r['status'])];
        }
        if ($tl === 0) {
            $i[] = ['error', 'title', 'Missing title'];
        } elseif ($tl > SEO_TITLE_MAX) {
            $i[] = ['warn', 'title', "Title is $tl characters; Google shows about " . SEO_TITLE_MAX];
        } elseif ($tl < SEO_TITLE_MIN) {
            $i[] = ['warn', 'title', "Title is short ($tl characters)"];
        }
        if ($dl === 0) {
            $i[] = ['error', 'desc', 'Missing description'];
        } elseif ($dl > SEO_DESC_MAX) {
            $i[] = ['warn', 'desc', "Description is $dl characters; Google shows about " . SEO_DESC_MAX];
        } elseif ($dl < SEO_DESC_MIN) {
            $i[] = ['warn', 'desc', "Description is short ($dl characters)"];
        }
        if ($tl && ($titleCount[mb_strtolower($r['title'])] ?? 0) > 1) {
            $i[] = ['warn', 'dup', 'Same title as ' . ($titleCount[mb_strtolower($r['title'])] - 1) . ' other page(s)'];
        }
        if ($dl && ($descCount[mb_strtolower($r['description'])] ?? 0) > 1) {
            $i[] = ['warn', 'dup', 'Same description as ' . ($descCount[mb_strtolower($r['description'])] - 1) . ' other page(s)'];
        }
        if (str_starts_with($r['robots'], 'noindex')) {
            $i[] = ['info', 'noindex', 'Hidden from Google (noindex)'];
        }
        $r['issues'] = $i;
        $r['level'] = in_array('error', array_column($i, 0), true) ? 'error' : (in_array('warn', array_column($i, 0), true) ? 'warn' : 'ok');
    }
    unset($r);
    return $rows;
}

/** Character counter pill, coloured against the recommended range. */
function seo_len(int $len, int $min, int $max): string
{
    $tone = $len === 0 ? 'text-destructive bg-destructive/10' : ($len > $max ? 'text-destructive bg-destructive/10' : ($len < $min ? 'text-highlight-foreground bg-highlight/15' : 'text-success bg-success/10'));
    return '<span class="inline-flex rounded-md px-1.5 py-0.5 text-[11px] font-bold tabular-nums ' . $tone . '">' . $len . '/' . $max . '</span>';
}

function admin_page_seo_overview(): void
{
    $self = '/admin/seo-overview';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $path = '/' . trim(post('path'), '/');
        $path = $path === '/' ? '/' : $path;
        $back = post('back');
        $back = str_starts_with($back, $self) ? $back : $self;
        $clean = fn(string $v, int $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', $v)), 0, $max);
        $reset = post('action') === 'reset';
        $title = $reset ? '' : $clean(post('meta_title'), 120);
        $desc = $reset ? '' : $clean(post('meta_description'), 320);
        $src = seo_source($path);
        $ok = true;
        if ($src['rec']) {
            [$st, $d] = dbu('PATCH', $src['table'] . '?id=eq.' . $src['rec']['id'], ['meta_title' => $title ?: null, 'meta_description' => $desc ?: null]);
            $ok = $st < 300 && $d !== [];
            // A page override would hide the record's text, so clear its title/description.
            if ($ok && dbu_get('page_seo?select=path&path=eq.' . rawurlencode($path))) {
                dbu('PATCH', 'page_seo?path=eq.' . rawurlencode($path), ['meta_title' => null, 'meta_description' => null]);
            }
        } else {
            [$st, $d] = dbu('POST', 'page_seo?on_conflict=path', ['path' => $path, 'meta_title' => $title ?: null, 'meta_description' => $desc ?: null], ['Prefer: resolution=merge-duplicates,return=representation']);
            $ok = $st < 300 && $d !== [];
            // Drop the override row once it no longer changes anything.
            $row = dbu_get('page_seo?select=*&path=eq.' . rawurlencode($path))[0] ?? null;
            if ($ok && $row && $title === '' && $desc === '' && empty($row['keywords']) && empty($row['og_title']) && empty($row['og_description']) && empty($row['og_image'])
                && empty($row['canonical_url']) && empty($row['focus_keyword']) && empty($row['noindex']) && !empty($row['robots_follow'])) {
                dbu('DELETE', 'page_seo?path=eq.' . rawurlencode($path));
            }
        }
        if (!$ok || !is_admin_user()) {
            flash('Your account cannot make changes.', 'err');
        } else {
            flash($reset ? 'Restored the automatic title and description for ' . $path . '.' : 'Saved the title and description for ' . $path . '.');
        }
        redirect($back . '#' . rawurlencode(seo_row_id($path)), 303);
    }

    $rows = seo_overview_rows();
    if (($_GET['export'] ?? '') === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="seo-overview-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['URL', 'Type', 'Meta title', 'Title length', 'Meta description', 'Description length', 'Source', 'Robots', 'Issues'], ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($out, [site()['url'] . ($r['path'] === '/' ? '/' : $r['path']), SEO_KIND_LABEL[$r['kind']], $r['title'], mb_strlen($r['title']), $r['description'], mb_strlen($r['description']),
                $r['title_custom'] || $r['desc_custom'] ? 'Custom' : 'Automatic', $r['robots'], implode('; ', array_column($r['issues'], 2))], ',', '"', '');
        }
        fclose($out);
        exit;
    }

    $filters = [
        'all' => ['All pages', fn($r) => true],
        'attention' => ['Needs attention', fn($r) => $r['level'] !== 'ok'],
        'title' => ['Title issues', fn($r) => in_array('title', array_column($r['issues'], 1), true)],
        'desc' => ['Description issues', fn($r) => in_array('desc', array_column($r['issues'], 1), true)],
        'dup' => ['Duplicates', fn($r) => in_array('dup', array_column($r['issues'], 1), true)],
        'custom' => ['Edited', fn($r) => $r['title_custom'] || $r['desc_custom']],
    ];
    $f = isset($filters[$_GET['filter'] ?? '']) ? $_GET['filter'] : 'all';
    $kind = isset(SEO_KIND_LABEL[$_GET['type'] ?? '']) ? $_GET['type'] : '';
    $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
    $shown = array_values(array_filter($rows, fn($r) => $filters[$f][1]($r) && ($kind === '' || $r['kind'] === $kind)
        && ($q === '' || str_contains(mb_strtolower($r['path'] . ' ' . $r['title'] . ' ' . $r['description']), $q))));
    $qs = fn(array $over) => url($self . '?' . http_build_query(array_filter(array_merge(['filter' => $f !== 'all' ? $f : null, 'type' => $kind ?: null, 'q' => $_GET['q'] ?? null], $over))));
    $tabs = a_tabs(array_map(fn($k) => [$filters[$k][0], $qs(['filter' => $k === 'all' ? null : $k]), $k === $f, count(array_filter($rows, $filters[$k][1]))], array_keys($filters)));
    $typeOpts = '<option value="">All types</option>';
    foreach (SEO_KIND_LABEL as $k => $label) {
        $n = count(array_filter($rows, fn($r) => $r['kind'] === $k));
        if ($n) {
            $typeOpts .= '<option value="' . $k . '"' . ($k === $kind ? ' selected' : '') . '>' . e(['page' => 'Pages', 'category' => 'Categories', 'product' => 'Products', 'variant' => 'Variants', 'blog' => 'Blog posts'][$k]) . ' (' . $n . ')</option>';
        }
    }
    $hidden = '';
    foreach (array_filter(['filter' => $f !== 'all' ? $f : null, 'q' => $_GET['q'] ?? null]) as $k => $v) {
        $hidden .= '<input type="hidden" name="' . $k . '" value="' . e($v) . '">';
    }
    $typeSelect = '<form class="relative">' . $hidden . '<span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted-foreground">' . icon('filter', 'size-4') . '</span><select name="type" onchange="this.form.submit()" class="rounded-xl border border-input bg-card py-2.5 pl-10 pr-8 text-sm font-medium shadow-sm">' . $typeOpts . '</select></form>';

    $count = fn($lvl) => count(array_filter($rows, fn($r) => $r['level'] === $lvl));
    $stats = '<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">'
        . a_stat('Pages checked', count($rows), 'file-text', 'primary')
        . a_stat('All good', $count('ok'), 'circle-check', 'success', '/admin/seo-overview')
        . a_stat('Need attention', $count('warn') + $count('error'), 'alert-triangle', 'warn', '/admin/seo-overview?filter=attention')
        . a_stat('Edited in admin', count(array_filter($rows, $filters['custom'][1])), 'pencil', 'steel', '/admin/seo-overview?filter=custom')
        . '</div>';

    $back = $self . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
    $origin = site()['url'];
    $tr = '';
    foreach ($shown as $r) {
        $id = seo_row_id($r['path']);
        $tl = mb_strlen($r['title']);
        $dl = mb_strlen($r['description']);
        $dot = ['ok' => 'bg-success', 'warn' => 'bg-highlight', 'error' => 'bg-destructive'][$r['level']];
        $issues = $r['issues'] ? '<ul class="mt-2 space-y-0.5">' . implode('', array_map(fn($i) => '<li class="flex items-start gap-1.5 text-[11px] ' . ($i[0] === 'error' ? 'text-destructive' : ($i[0] === 'warn' ? 'text-highlight-foreground' : 'text-muted-foreground')) . '">' . icon($i[0] === 'info' ? 'eye-off' : 'alert-triangle', 'mt-px size-3 shrink-0') . e($i[2]) . '</li>', $r['issues'])) . '</ul>' : '';
        $source = $r['title_custom'] || $r['desc_custom'] ? a_badge('Edited', 'primary') : a_badge('Automatic', 'muted');
        $tr .= '<tr id="' . e($id) . '" class="scroll-mt-24 align-top">'
            . '<td class="w-64"><div class="flex items-start gap-2.5"><span class="mt-1.5 size-2 shrink-0 rounded-full ' . $dot . '" title="' . e(ucfirst($r['level'])) . '"></span><div class="min-w-0">'
            . '<a href="' . url($r['path']) . '" target="_blank" rel="noopener" class="block break-all font-semibold hover:text-primary">' . e($r['path']) . '</a>'
            . '<div class="mt-1.5 flex flex-wrap gap-1.5"><span class="rounded-md bg-muted px-1.5 py-0.5 text-[11px] font-semibold text-muted-foreground">' . e(SEO_KIND_LABEL[$r['kind']]) . '</span>' . $source . '</div>' . $issues . '</div></div></td>'
            . '<td class="min-w-[16rem]"><p class="font-medium text-[#1a0dab] dark:text-primary">' . e($r['title'] ?: '—') . '</p><div class="mt-1.5">' . seo_len($tl, SEO_TITLE_MIN, SEO_TITLE_MAX) . '</div></td>'
            . '<td class="min-w-[20rem]"><p class="text-muted-foreground">' . e($r['description'] ?: '—') . '</p><div class="mt-1.5">' . seo_len($dl, SEO_DESC_MIN, SEO_DESC_MAX) . '</div></td>'
            . '<td class="w-px"><button type="button" data-seo-edit="' . e($id) . '" class="' . A_BTN_OUT . ' !px-3 !py-2">' . icon('pencil') . 'Edit</button></td></tr>';

        // Inline editor row
        $autoT = $r['auto_title'];
        $autoD = $r['auto_description'];
        $form = '<form method="post" class="grid gap-6 lg:grid-cols-[1fr_minmax(0,26rem)]" data-seo-form>' . f_csrf() . '<input type="hidden" name="path" value="' . e($r['path']) . '"><input type="hidden" name="back" value="' . e($back) . '">'
            . '<div class="space-y-4">'
            . '<label class="block text-sm font-semibold text-foreground/85"><span class="flex items-center justify-between gap-3">Meta title <span data-count="title" class="font-normal"></span></span><input name="meta_title" maxlength="120" value="' . e($r['custom_title']) . '" placeholder="' . e($autoT !== '' ? $autoT : 'Leave blank to use the automatic title') . '" data-live="title" data-auto="' . e($autoT) . '" class="' . A_INPUT . ' font-normal"></label>'
            . '<label class="block text-sm font-semibold text-foreground/85"><span class="flex items-center justify-between gap-3">Meta description <span data-count="desc" class="font-normal"></span></span><textarea name="meta_description" maxlength="320" rows="3" placeholder="' . e($autoD !== '' ? $autoD : 'Leave blank to use the automatic description') . '" data-live="desc" data-auto="' . e($autoD) . '" class="' . A_INPUT . ' font-normal">' . e($r['custom_description']) . '</textarea></label>'
            . '<p class="text-xs text-muted-foreground">Aim for ' . SEO_TITLE_MIN . '–' . SEO_TITLE_MAX . ' characters in the title and ' . SEO_DESC_MIN . '–' . SEO_DESC_MAX . ' in the description. Put the main keyword (e.g. “ball valve manufacturer”) near the start. Leave a box blank to use the automatic text.</p>'
            . '<div class="flex flex-wrap items-center gap-2"><button class="' . A_BTN . '">' . icon('save') . 'Save</button>'
            . ($r['title_custom'] || $r['desc_custom'] ? '<button name="action" value="reset" class="' . A_BTN_OUT . '" data-confirm-click="Remove the custom title and description and use the automatic text?">' . icon('corner-down-right') . 'Use automatic text</button>' : '')
            . '<button type="button" data-seo-close class="' . A_BTN_OUT . '">Cancel</button>'
            . ($r['edit'] && $r['kind'] !== 'page' ? '<a href="' . url($r['edit']) . '" class="ml-auto inline-flex items-center gap-1.5 text-sm font-semibold text-primary">' . icon('external-link', 'size-4') . 'Open full ' . strtolower(SEO_KIND_LABEL[$r['kind']]) . ' editor</a>' : ($r['kind'] === 'page' ? '<a href="' . url($r['edit']) . '" class="ml-auto inline-flex items-center gap-1.5 text-sm font-semibold text-primary">' . icon('sliders', 'size-4') . 'Advanced (keywords, social, noindex)</a>' : '')) . '</div></div>'
            . '<div><p class="mb-2 text-xs font-bold uppercase tracking-wider text-muted-foreground">Google preview</p><div class="rounded-2xl border border-border bg-card p-4 shadow-sm">'
            . '<p class="truncate text-xs text-[#202124] dark:text-foreground/80">' . e(preg_replace('#^https?://#', '', $origin) . ($r['path'] === '/' ? '' : ' › ' . implode(' › ', explode('/', trim($r['path'], '/'))))) . '</p>'
            . '<p data-preview="title" class="mt-1 line-clamp-1 text-lg leading-snug text-[#1a0dab] dark:text-primary"></p><p data-preview="desc" class="mt-1 line-clamp-2 text-sm text-[#4d5156] dark:text-muted-foreground"></p></div>'
            . '<p class="mt-2 text-[11px] text-muted-foreground">Google may shorten long text or rewrite it. Saved changes reach Google the next time it crawls the page.</p></div></form>';
        $tr .= '<tr data-seo-editor="' . e($id) . '" hidden class="!bg-primary/[0.03]"><td colspan="4" class="!py-6">' . $form . '</td></tr>';
    }

    $body = a_title('SEO Overview', 'The exact meta title and description Google sees for every page. Click Edit to change any of them.',
        '<a href="' . url($self . '?export=csv') . '" class="' . A_BTN_OUT . '">' . icon('download') . 'Export CSV</a><a href="' . url('/admin/seo') . '" class="' . A_BTN_OUT . '">' . icon('sliders') . 'Overrides & redirects</a>', 'search')
        . $stats
        . '<div class="mb-4">' . $tabs . '</div>'
        . '<div class="mb-5 flex flex-wrap items-center justify-between gap-3">' . $typeSelect . a_search('Search URL, title or description…', array_filter(['filter' => $f !== 'all' ? $f : null, 'type' => $kind ?: null])) . '</div>'
        . a_table(['Page', 'Meta title', 'Meta description', ''], $tr, a_empty('search', 'No pages match', 'Try another tab, type or search.'))
        . '<script>' . SEO_OVERVIEW_JS . '</script>';
    admin_render('SEO Overview', $body);
}

/** GET /admin/site-files — read-only view of the generated sitemap.xml and llms.txt, exactly as served. */
function admin_page_site_files(): void
{
    $self = '/admin/site-files';
    $isLlms = ($_GET['file'] ?? '') === 'llms';
    $file = $isLlms ? '/llms.txt' : '/sitemap.xml';
    $entries = sitemap_public_entries();
    $content = $isLlms ? llms_txt() : sitemap_xml($entries);
    $origin = site()['url'];

    $tabs = a_tabs([
        ['sitemap.xml', url($self), !$isLlms, count($entries)],
        ['llms.txt', url($self . '?file=llms'), $isLlms, null],
    ]);
    $copy = '<button type="button" data-copy="' . e($content) . '" class="' . A_BTN_OUT . '">' . icon('copy') . '<span data-copy-label>Copy</span></button>';
    $raw = a_card('Full content of ' . ltrim($file, '/'),
        '<pre class="max-h-[70vh] overflow-y-auto whitespace-pre-wrap break-words rounded-xl bg-muted/60 p-4 text-xs leading-relaxed">' . e($content) . '</pre>', $copy, 'code');

    $table = '';
    if (!$isLlms) {
        $tr = '';
        foreach ($entries as $path => [$lastmod, $imgs]) {
            $t = $lastmod ? strtotime($lastmod) : false;
            $tr .= '<tr><td><a href="' . e(url($path)) . '" target="_blank" rel="noopener" class="break-all font-semibold hover:text-primary">' . e($origin . $path) . '</a></td>'
                . '<td class="whitespace-nowrap text-muted-foreground">' . ($t ? date('j M Y', $t) : '—') . '</td>'
                . '<td class="text-muted-foreground">' . count(array_filter($imgs, fn($i) => abs_url($i[0]))) . '</td></tr>';
        }
        $table = '<div class="mb-6">' . a_table(['Page', 'Last updated', 'Images'], $tr, a_empty('list', 'No pages in the sitemap')) . '</div>';
    }
    $note = $isLlms
        ? 'Read by AI assistants such as ChatGPT, Claude and Perplexity. Built automatically from your company details, products, services and blog posts.'
        : 'Read by Google and other search engines. Built automatically from your pages, products and blog posts; pages set to noindex are left out.';
    admin_render('Sitemap & llms.txt', a_title('Sitemap & llms.txt', 'What search engines and AI assistants see right now. Both files update themselves.',
        '<a href="' . url($file) . '" target="_blank" rel="noopener" class="' . A_BTN_OUT . '">' . icon('external-link') . 'Open ' . ltrim($file, '/') . '</a>', 'list')
        . '<div class="mb-4">' . $tabs . '</div><p class="mb-6 text-sm text-muted-foreground">' . $note . '</p>' . $table . $raw);
}

function seo_row_id(string $path): string
{
    return 'p-' . substr(md5($path), 0, 10);
}

const SEO_OVERVIEW_JS = <<<'JS'
(function () {
  var LIM = { title: [30, 60], desc: [70, 160] };
  function sync(form) {
    ['title', 'desc'].forEach(function (k) {
      var input = form.querySelector('[data-live="' + k + '"]');
      var text = input.value.trim() || input.getAttribute('data-auto') || '';
      var n = text.length, lo = LIM[k][0], hi = LIM[k][1];
      var c = form.querySelector('[data-count="' + k + '"]');
      c.textContent = n + ' / ' + hi + (input.value.trim() ? '' : ' (automatic)');
      c.className = 'font-semibold ' + (n === 0 || n > hi ? 'text-destructive' : n < lo ? 'text-highlight-foreground' : 'text-success');
      form.querySelector('[data-preview="' + k + '"]').textContent = text || '(empty)';
    });
  }
  document.querySelectorAll('[data-seo-form]').forEach(function (form) {
    form.addEventListener('input', function () { sync(form); });
    sync(form);
  });
  function open(id, focus) {
    var ed = document.querySelector('[data-seo-editor="' + id + '"]');
    if (!ed) return;
    document.querySelectorAll('[data-seo-editor]').forEach(function (o) { if (o !== ed) o.hidden = true; });
    ed.hidden = !ed.hidden;
    if (!ed.hidden && focus) ed.querySelector('[data-live="title"]').focus();
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-seo-edit]');
    if (b) open(b.getAttribute('data-seo-edit'), true);
    var c = e.target.closest('[data-seo-close]');
    if (c) c.closest('[data-seo-editor]').hidden = true;
    var r = e.target.closest('[data-confirm-click]');
    if (r && !confirm(r.getAttribute('data-confirm-click'))) e.preventDefault();
  });
  var h = decodeURIComponent(location.hash.slice(1));
  if (h.indexOf('edit-') === 0) { open(h.slice(5), false); var t = document.getElementById(h.slice(5)); if (t) t.scrollIntoView(); }
  else if (h) { var row = document.getElementById(h); if (row) row.classList.add('!bg-success/10'); }
})();
JS;
