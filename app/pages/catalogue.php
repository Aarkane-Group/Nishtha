<?php
/** Category / product-type / variant pages (CataloguePage.tsx + ProductSections.tsx). */

function accordion(array $items): string
{
    $items = faq_normalize($items);
    if (!$items) {
        return '';
    }
    $html = '<div class="mt-8 max-w-4xl space-y-3" data-accordion>';
    foreach ($items as $i => [$q, $a]) {
        $html .= '<div class="rounded-2xl border border-border bg-card px-6 shadow-panel transition-colors hover:border-primary/30"><h3 class="flex"><button type="button" data-acc-trigger aria-expanded="false" class="flex flex-1 cursor-pointer items-center justify-between gap-4 py-5 text-left text-[0.95rem] font-semibold">' . e($q)
            . icon('chevron-down', 'h-5 w-5 shrink-0 rounded-full text-primary transition-transform duration-200') . '</button></h3>'
            . '<div data-acc-panel class="hidden overflow-hidden"><div class="pb-5 text-sm leading-relaxed text-muted-foreground">' . faq_answer_html($a) . '</div></div></div>';
    }
    return $html . '</div>';
}

function catalogue_head(?array $d, string $path): array
{
    $s = site();
    if (!$d) {
        return ['title' => 'Product unavailable | Nishtha Global', 'robots' => 'noindex', 'og' => [], 'jsonld' => []];
    }
    $rec = $d['variant'] ?? $d['type'] ?? $d['category'];
    $title = $rec['meta_title'] ?: seo_fit(["{$rec['name']} Manufacturer & Supplier | {$s['name']}", "{$rec['name']} Manufacturer | {$s['name']}", "{$rec['name']} Manufacturer", "{$rec['name']} | {$s['name']}", $rec['name']], 60);
    $desc = $rec['meta_description'] ?: ($rec['short_description']
        ? seo_fit([$rec['short_description'] . ' Manufactured and supplied worldwide by Nishtha Engineering Services. Request a quote.', $rec['short_description'] . ' Manufactured and supplied worldwide. Request a quote.', $rec['short_description'] . ' Manufacturer & supplier.', $rec['short_description']], 160)
        : 'Explore ' . strtolower($rec['name']) . ' from Nishtha Engineering Services, manufacturer and supplier to projects worldwide. Request a quotation.');
    $canonical = $rec['canonical_url'] ?: $s['url'] . $path;
    $og = [
        'og:title' => $rec['og_title'] ?: $title, 'og:description' => $rec['og_description'] ?: $desc, 'og:type' => 'website',
        'og:url' => $canonical, 'twitter:card' => 'summary_large_image',
    ];
    $image = catalogue_image($d);
    $ogImage = abs_url($rec['og_image'] ?? null) ?? abs_url($image);
    if ($ogImage) {
        $og['og:image'] = $ogImage;
        $og['og:image:alt'] = img_alt($rec['og_image'] ?? $image, $rec['name']);
        $og['twitter:image'] = $ogImage;
    }
    $crumbs = [['Home', $s['url']], ['Products', $s['url'] . '/products'], [$d['category']['name'], $s['url'] . '/products/' . $d['category']['slug']]];
    if ($d['type']) {
        $crumbs[] = [$d['type']['name'], $s['url'] . '/products/' . $d['category']['slug'] . '/' . $d['type']['slug']];
    }
    if ($d['variant']) {
        $crumbs[] = [$d['variant']['name'], $s['url'] . $path];
    }
    $type = $rec['schema_type'] ?: ($d['type'] ? 'Product' : 'CollectionPage');
    $main = ['@context' => 'https://schema.org', '@type' => $type, 'name' => $rec['name'], 'description' => $desc, 'url' => $canonical];
    $absImage = abs_url($image);
    if ($type === 'Product') {
        $images = array_values(array_unique(array_filter(array_map('abs_url', array_merge([$image], string_list($rec['gallery'] ?? []))))));
        $main += array_filter([
            '@id' => $canonical . '#product',
            'image' => $images ?: null,
            'sku' => $rec['slug'],
            'category' => $d['variant'] ? $d['type']['name'] : $d['category']['name'],
            'seller' => ['@id' => $s['url'] . '/#organization'],
        ]);
    } else {
        $main += ['@id' => $canonical . '#webpage', 'isPartOf' => ['@id' => $s['url'] . '/#website'], 'inLanguage' => 'en', 'about' => ['@id' => $s['url'] . '/#organization']];
        if ($absImage) {
            $main['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $absImage];
        }
        $children = catalogue_children($d);
        if ($children) {
            $main['mainEntity'] = ['@type' => 'ItemList', 'numberOfItems' => count($children), 'itemListElement' => array_map(fn($ch, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $ch[0]['name'], 'url' => abs_url($ch[1])], $children, array_keys($children))];
        }
    }
    $schemas = [breadcrumb_schema($crumbs), $main];
    if ($d['faqs']) {
        $schemas[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => faq_answer_text($f['answer'])]], $d['faqs'])];
    }
    return [
        'title' => $title, 'description' => $desc, 'canonical' => $canonical, 'og' => $og,
        'robots' => ($rec['robots_index'] ? 'index' : 'noindex') . ', ' . ($rec['robots_follow'] ? 'follow' : 'nofollow'),
        'jsonld' => ($rec['schema_type'] ?? '') === 'None' ? [] : $schemas,
    ];
}

/** Feature bullets as a two-column grid of check cards. */
function feature_list(array $items): string
{
    return '<ul class="mt-8 grid gap-4 sm:grid-cols-2">' . implode('', array_map(fn($f) => '<li class="flex gap-4 rounded-2xl border border-border bg-card p-5 shadow-panel"><span class="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10">' . icon('check', 'size-4 text-primary') . '</span><span class="text-[0.95rem] leading-relaxed text-foreground/85">' . e($f) . '</span></li>', $items)) . '</ul>';
}

/** Label/value specification rows as a rounded table card. */
function spec_table(array $rows): string
{
    return '<div class="mt-8 max-w-4xl overflow-hidden rounded-3xl border border-border bg-card shadow-panel"><dl class="divide-y divide-border">'
        . implode('', array_map(fn($r) => '<div class="grid gap-1 px-6 py-4 transition-colors odd:bg-muted/40 hover:bg-primary/5 sm:grid-cols-[0.45fr_1fr] sm:gap-6"><dt class="text-sm font-semibold">' . e($r['label']) . '</dt><dd class="text-sm text-muted-foreground">' . e($r['value']) . '</dd></div>', $rows))
        . '</dl></div>';
}

/** Main image of a category / type / variant page. */
function catalogue_image(array $d): ?string
{
    $rec = $d['variant'] ?? $d['type'] ?? $d['category'];
    return ($rec['main_image_url'] ?? null) ?: (($rec['image_url'] ?? null) ?: (string_list($rec['gallery'] ?? [])[0] ?? null));
}

/** Child items listed on a page as [record, path]: types of a category, or variants of a type. */
function catalogue_children(array $d): array
{
    if ($d['variant']) {
        return [];
    }
    $c = $d['category'];
    $t = $d['type'];
    $out = [];
    if ($t) {
        foreach ($d['catalogue']['variants'] as $v) {
            if ($v['product_type_id'] === $t['id']) {
                $out[] = [$v, '/products/' . rawurlencode($c['slug']) . '/' . rawurlencode($t['slug']) . '/' . rawurlencode($v['slug'])];
            }
        }
    } else {
        foreach ($d['catalogue']['types'] as $x) {
            if ($x['category_id'] === $c['id']) {
                $out[] = [$x, '/products/' . rawurlencode($c['slug']) . '/' . rawurlencode($x['slug'])];
            }
        }
    }
    return $out;
}

/** "Related products" internal links: other variants of the same type, then other types in the same category. */
function related_products_section(array $d): string
{
    $c = $d['category'];
    $t = $d['type'];
    if (!$t) {
        return '';
    }
    $cards = '';
    $n = 0;
    if ($d['variant']) {
        foreach ($d['catalogue']['variants'] as $v) {
            if ($n < 6 && $v['product_type_id'] === $t['id'] && $v['id'] !== $d['variant']['id']) {
                $n++;
                $cards .= product_card($v, url('/products/' . rawurlencode($c['slug']) . '/' . rawurlencode($t['slug']) . '/' . rawurlencode($v['slug'])), 'View design', $v['main_image_url'] ?? null);
            }
        }
    }
    foreach ($d['catalogue']['types'] as $x) {
        if ($n < 6 && $x['category_id'] === $c['id'] && $x['id'] !== $t['id']) {
            $n++;
            $cards .= product_card($x, url('/products/' . rawurlencode($c['slug']) . '/' . rawurlencode($x['slug'])), 'Explore type', $x['image_url'] ?? null);
        }
    }
    if ($cards === '') {
        return '';
    }
    return section('<div class="flex flex-wrap items-end justify-between gap-6"><div><p class="eyebrow">Related products</p><h2 class="mt-5 text-3xl leading-tight sm:text-4xl">More ' . e(strtolower($c['name'])) . '</h2></div>'
        . '<a href="' . url('/products/' . rawurlencode($c['slug'])) . '" class="' . BTN_OUTLINE_LG . '">View all ' . e($c['name']) . ' ' . icon('arrow-right') . '</a></div>'
        . '<div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">' . $cards . '</div>');
}

function breadcrumb(array $d, bool $withPadding): string
{
    $c = $d['category'];
    $t = $d['type'];
    $v = $d['variant'];
    $crumbs = [['Home', '/'], ['Products', '/products'], [$c['name'], ($t ? '/products/' . rawurlencode($c['slug']) : null)]];
    if ($t) {
        $crumbs[] = [$t['name'], $v ? '/products/' . rawurlencode($c['slug']) . '/' . rawurlencode($t['slug']) : null];
    }
    if ($v) {
        $crumbs[] = [$v['name'], null];
    }
    return '<div class="surface-steel">' . breadcrumb_nav($crumbs, 'dark') . '</div>';
}

function product_card(array $child, string $href, string $cta, ?string $image): string
{
    return '<a href="' . e($href) . '" class="card-modern group flex flex-col overflow-hidden">'
        . '<div class="img-stage relative aspect-[4/3] overflow-hidden">' . ($image ? img_tag($image, $child['name'], 'zoom h-full w-full object-contain p-6') : '')
        . '<span class="absolute right-4 top-4 inline-flex size-9 items-center justify-center rounded-full bg-card text-foreground shadow-panel transition-colors group-hover:bg-primary group-hover:text-primary-foreground">' . icon('arrow-up-right', 'size-4') . '</span></div>'
        . '<div class="flex flex-1 flex-col p-6"><h3 class="text-lg leading-snug group-hover:text-primary">' . e($child['name']) . '</h3>'
        . (!empty($child['short_description']) ? '<p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted-foreground">' . e($child['short_description']) . '</p>' : '')
        . '<span class="mt-auto inline-flex items-center gap-2 pt-5 text-sm font-semibold text-primary">' . e($cta) . ' ' . icon('arrow-right', 'size-4 transition-transform group-hover:translate-x-1') . '</span></div></a>';
}

function image_panel(array $images, string $alt, ?string $main = null): string
{
    $main ??= $images[0];
    $html = '<div data-gallery><div class="img-stage relative flex aspect-[4/3] items-center justify-center overflow-hidden rounded-[1.75rem] p-8 shadow-lift ring-1 ring-white/10">' . img_tag($main, $alt, 'h-full w-full object-contain', false, ' data-gallery-main fetchpriority="high"') . '</div>';
    if (count($images) > 1) {
        $html .= '<div class="mt-4 flex flex-wrap gap-3">';
        foreach ($images as $i => $src) {
            $html .= '<button type="button" data-gallery-thumb="' . e(url($src)) . '" aria-label="Show ' . e($alt) . ' image" class="img-stage size-20 overflow-hidden rounded-xl border-2 p-1.5 transition-colors ' . ($src === $main ? 'border-primary' : 'border-border') . '">' . img_tag($src, $alt . ' - view ' . ($i + 1), 'h-full w-full object-contain') . '</button>';
        }
        $html .= '</div>';
    }
    return $html . '</div>';
}

/** Section-driven layout used when a category/type has editor-managed sections. */
function product_sections(array $sections, array $d): string
{
    $cat = $d['category'];
    $type = $d['type'];
    $rec = $type ?? $cat;
    $out = '';
    foreach ($sections as $s) {
        if (!is_array($s) || empty($s['visible'])) {
            continue;
        }
        $kind = $s['kind'] ?? '';
        $title = (string) ($s['title'] ?? '');
        $html = $s['html'] ?? null;
        $richOn = !empty($s['html_enabled']);

        if ($kind === 'hero') {
            $imgs = string_list($s['images'] ?? []);
            $btns = '';
            foreach ($s['buttons'] ?? [] as $b) {
                $btns .= '<a href="' . e(href($b['href'] ?? '#')) . '" class="' . ($btns === '' ? BTN_PRIMARY_LG : BTN_OUTLINE_HERO_LG) . '">' . e($b['label'] ?? '') . icon('arrow-right') . '</a>';
            }
            $body = $richOn ? '<div class="rich-content mt-6 text-steel-foreground/75">' . ($html ?? '') . '</div>'
                : (!empty($s['text']) ? '<p class="mt-6 max-w-2xl text-lg leading-relaxed text-steel-foreground/75">' . e($s['text']) . '</p>' : '');
            $out .= '<section class="surface-steel relative isolate overflow-hidden"><div class="bg-grid absolute inset-0 -z-10"></div><div class="glow-primary absolute -right-40 -top-24 -z-10 size-[36rem]"></div>'
                . '<div class="mx-auto grid max-w-7xl gap-12 px-4 pb-20 pt-10 sm:px-6 lg:pb-24 lg:pt-12 ' . ($imgs ? 'lg:grid-cols-[1.05fr_0.95fr] lg:items-center' : '') . '"><div>'
                . '<p class="eyebrow-dark">' . e($type ? $cat['name'] : 'Product range') . '</p>'
                . '<h1 class="mt-5 max-w-3xl text-4xl leading-[1.08] sm:text-5xl lg:text-6xl">' . e($title) . '</h1>' . $body
                . '<div class="mt-9 flex flex-wrap gap-3">' . $btns . '</div></div>'
                . ($imgs ? '<div>' . image_panel($imgs, $rec['name']) . '</div>' : '') . '</div></section>';
            continue;
        }
        if ($kind === 'enquiry') {
            $body = $richOn ? '<div class="rich-content mt-5 text-muted-foreground">' . ($html ?? '') . '</div>' : '<p class="mt-5 max-w-lg text-muted-foreground">' . e($s['text'] ?? '') . '</p>';
            $out .= '<section id="quotation" class="relative scroll-mt-24 overflow-hidden bg-muted/50"><div class="bg-dots pointer-events-none absolute inset-0 opacity-50"></div><div class="relative">' . section('<div class="grid items-start gap-12 lg:grid-cols-2 lg:gap-16"><div><p class="eyebrow">Application engineering</p><h2 class="mt-5 text-3xl leading-tight sm:text-4xl">' . e($title) . '</h2>' . $body . '<div class="mt-10">' . contact_strip('product') . '</div></div>'
                . lead_form('products/' . $cat['slug'] . '/' . ($type['slug'] ?? ''), $rec['name']) . '</div>') . '</div></section>';
            continue;
        }
        if ($kind === 'range') {
            $cards = '';
            foreach ($d['catalogue']['types'] as $t) {
                if ($t['category_id'] === $cat['id']) {
                    $cards .= product_card($t, url('/products/' . rawurlencode($cat['slug']) . '/' . rawurlencode($t['slug'])), 'Explore type', $t['image_url'] ?? null);
                }
            }
            $out .= section('<div id="range" class="scroll-mt-28"><p class="eyebrow">Product types</p><h2 class="mt-5 text-3xl leading-tight sm:text-4xl">' . e($title) . '</h2><div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">' . $cards . '</div></div>');
            continue;
        }
        if ($richOn && $html !== null && $kind !== 'html') {
            $out .= section('<h2 class="text-3xl leading-tight">' . e($title) . '</h2><div class="rich-content mt-6 max-w-4xl text-foreground/85">' . $html . '</div>');
            continue;
        }
        if (($kind === 'text' && empty($s['text'])) || ($kind === 'html' && empty($s['html'])) || ($kind === 'list' && empty($s['items'])) || (in_array($kind, ['table', 'faq'], true) && empty($s['rows']))) {
            continue;
        }
        $c = '<h2 class="text-3xl leading-tight">' . e($title) . '</h2>';
        switch ($kind) {
            case 'text':
                $c .= '<p class="mt-6 max-w-3xl whitespace-pre-line text-lg leading-relaxed text-muted-foreground">' . e($s['text']) . '</p>';
                break;
            case 'html':
                $c .= '<div class="rich-content mt-6">' . $s['html'] . '</div>';
                break;
            case 'list':
                $c .= feature_list($s['items']);
                break;
            case 'table':
                $c .= spec_table(array_map(fn($r) => ['label' => $r['label'] ?? '', 'value' => $r['value'] ?? ''], $s['rows']));
                break;
            case 'faq':
                $c .= accordion(array_map(fn($r) => [$r['label'] ?? '', $r['value'] ?? ''], $s['rows']));
                break;
            case 'gallery':
                $c .= '<div class="mt-8 grid gap-5 sm:grid-cols-3">' . implode('', array_map(fn($src, $i) => '<div class="img-stage overflow-hidden rounded-2xl border border-border p-4">' . img_tag($src, $rec['name'] . ' - image ' . ($i + 1), 'aspect-[4/3] w-full object-contain') . '</div>', string_list($s['images'] ?? []), array_keys(string_list($s['images'] ?? [])))) . '</div>';
                break;
            case 'documents':
            case 'related':
                $c .= '<ul class="mt-6 flex flex-wrap gap-3">' . implode('', array_map(fn($b) => '<li><a class="inline-flex items-center gap-2 rounded-full border border-border bg-card px-4 py-2 text-sm font-semibold text-foreground shadow-panel transition-colors hover:border-primary hover:text-primary" href="' . e(href($b['href'] ?? '#')) . '">' . e($b['label'] ?? '') . ' ' . icon('arrow-right', 'size-4') . '</a></li>', $s['buttons'] ?? [])) . '</ul>';
                break;
        }
        $out .= $kind === 'table' ? '<section class="bg-muted/50">' . section($c) . '</section>' : section($c);
    }
    return $out;
}

function render_catalogue(?array $d, string $path): void
{
    if (!$d) {
        $head = catalogue_head(null, $path);
        render_layout($head, section('<h1 class="text-3xl">Product unavailable</h1><a href="' . url('/products') . '" class="' . BTN_BASE . ' mt-6 bg-primary text-primary-foreground shadow hover:bg-primary/90 h-9 px-4 py-2">Explore products</a>'), 404);
        return;
    }
    $cat = $d['category'];
    $type = $d['type'];
    $variant = $d['variant'];
    $head = catalogue_head($d, $path);
    $rec = $variant ?? $type ?? $cat;
    $image = $variant['main_image_url'] ?? ($type['image_url'] ?? (!$type ? ($cat['image_url'] ?? null) : null));
    $gallery = (!$variant && $type) ? string_list($type['gallery'] ?? []) : [];
    $children = $type
        ? array_values(array_filter($d['catalogue']['variants'], fn($v) => $v['product_type_id'] === $type['id']))
        : array_values(array_filter($d['catalogue']['types'], fn($t) => $t['category_id'] === $cat['id']));
    $features = string_list($rec['features'] ?? []);
    $specs = spec_list(($variant ?? $type)['specifications'] ?? null);
    $sections = is_array(($type ?? $cat)['sections'] ?? null) ? ($type ?? $cat)['sections'] : [];

    if (!$variant && $sections) {
        render_layout($head, breadcrumb($d, false) . product_sections($sections, $d) . related_products_section($d));
        return;
    }

    ob_start();
    echo breadcrumb($d, true);
    $eyebrow = $variant ? ($type['name'] ?? '') : ($type ? $cat['name'] : 'Product range');
    $images = $gallery && count($gallery) > 1 ? $gallery : ($image ? [$image] : []);
    ?>
    <section class="surface-steel relative isolate overflow-hidden"><div class="bg-grid absolute inset-0 -z-10"></div><div class="glow-primary absolute -right-40 -top-24 -z-10 size-[36rem]"></div>
      <div class="mx-auto grid max-w-7xl gap-12 px-4 pb-20 pt-10 sm:px-6 lg:pb-24 lg:pt-12 <?= $image ? 'lg:grid-cols-[1.05fr_0.95fr] lg:items-center' : '' ?>"><div>
      <p class="eyebrow-dark"><?= e($eyebrow) ?></p>
      <h1 class="mt-5 max-w-3xl text-4xl leading-[1.08] sm:text-5xl lg:text-6xl"><?= e($rec['name']) ?></h1>
      <?php if (!empty($rec['short_description'])): ?><p class="mt-6 max-w-2xl text-lg leading-relaxed text-steel-foreground/75"><?= e($rec['short_description']) ?></p><?php endif; ?>
      <div class="mt-9 flex flex-wrap gap-3">
        <a href="#quotation" class="<?= BTN_PRIMARY_LG ?>">Request a quotation <?= icon('arrow-right') ?></a>
        <?php if ($children && !$variant): ?><a href="#range" class="<?= BTN_OUTLINE_HERO_LG ?>"><?= $type ? 'Available designs' : 'Explore product types' ?></a><?php endif; ?>
      </div></div>
      <?php if ($image): ?><div><?= image_panel($images ?: [$image], $rec['name'], $image) ?></div><?php endif; ?>
    </div></section>
    <?php
    if (!empty($rec['description'])) {
        echo section('<div class="grid gap-8 lg:grid-cols-[0.45fr_1fr]"><div><p class="eyebrow">Overview</p><h2 class="mt-5 text-3xl leading-tight">About ' . e($rec['name']) . '</h2></div><p class="max-w-3xl whitespace-pre-line text-lg leading-relaxed text-muted-foreground">' . e($rec['description']) . '</p></div>');
    }
    if (!$variant && $children) {
        $cards = '';
        foreach ($children as $ch) {
            $img = $ch['main_image_url'] ?? $ch['image_url'] ?? null;
            $link = $type
                ? url('/products/' . rawurlencode($cat['slug']) . '/' . rawurlencode($type['slug']) . '/' . rawurlencode($ch['slug']))
                : url('/products/' . rawurlencode($cat['slug']) . '/' . rawurlencode($ch['slug']));
            $cards .= product_card($ch, $link, $type ? 'View design' : 'Explore type', $img);
        }
        echo section('<div id="range" class="scroll-mt-28"><p class="eyebrow">' . ($type ? 'Available designs' : 'Product types') . '</p><h2 class="mt-5 text-3xl leading-tight sm:text-4xl">' . e($type ? $type['name'] . ' designs' : 'Explore ' . strtolower($cat['name'])) . '</h2><div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">' . $cards . '</div></div>');
    }
    if ($features) {
        echo section('<p class="eyebrow">Highlights</p><h2 class="mt-5 text-3xl leading-tight">Key features</h2>' . feature_list($features));
    }
    if ($specs) {
        echo '<section class="bg-muted/50">' . section('<p class="eyebrow">Specifications</p><h2 class="mt-5 text-3xl leading-tight">Technical specifications</h2>' . spec_table($specs)) . '</section>';
    }
    foreach ([['Applications', 'applications'], ['Industries served', 'industries'], ['Benefits', 'benefits']] as [$label, $key]) {
        $items = string_list($rec[$key] ?? []);
        if ($items) {
            echo section('<h2 class="text-3xl leading-tight">' . $label . '</h2><ul class="mt-8 flex flex-wrap gap-3">' . implode('', array_map(fn($i) => '<li class="rounded-full border border-border bg-card px-4 py-2 text-sm font-medium text-foreground/85 shadow-panel">' . e($i) . '</li>', $items)) . '</ul>');
        }
    }
    if ($d['faqs']) {
        echo section('<p class="eyebrow">FAQ</p><h2 class="mt-5 text-3xl leading-tight">Frequently asked questions</h2>' . accordion(array_map(fn($f) => [$f['question'], $f['answer']], $d['faqs'])));
    }
    echo related_products_section($d);
    echo '<section id="quotation" class="relative scroll-mt-24 overflow-hidden bg-muted/50"><div class="bg-dots pointer-events-none absolute inset-0 opacity-50"></div><div class="relative">' . section('<div class="grid items-start gap-12 lg:grid-cols-2 lg:gap-16"><div><p class="eyebrow">Application engineering</p><h2 class="mt-5 text-3xl leading-tight sm:text-4xl">Specify your requirement</h2><p class="mt-5 max-w-lg text-lg text-muted-foreground">Share your process conditions, required configuration and quantity. Our team will confirm suitable options and available documentation.</p><div class="mt-10">' . contact_strip('product') . '</div></div>'
        . lead_form('products/' . $cat['slug'] . '/' . ($type['slug'] ?? '') . '/' . ($variant['slug'] ?? ''), $rec['name']) . '</div>') . '</div></section>';
    render_layout($head, ob_get_clean());
}
