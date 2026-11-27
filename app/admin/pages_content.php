<?php
/** Products & categories, mega menu, blog, SEO + redirects. */

function json_lines_specs(array $specs): string
{
    return implode("\n", array_map(fn($s) => $s['label'] . ' | ' . $s['value'], spec_list($specs)));
}

function parse_specs(string $text): array
{
    $out = [];
    foreach (lines($text) as $l) {
        [$label, $value] = array_pad(array_map('trim', explode('|', $l, 2)), 2, '');
        if ($label !== '') {
            $out[] = ['label' => $label, 'value' => $value];
        }
    }
    return $out;
}

function add_redirect(string $old, string $new): void
{
    if ($old !== $new) {
        dbu('POST', 'slug_redirects?on_conflict=old_path', ['old_path' => $old, 'new_path' => $new, 'active' => true, 'status_code' => 301], ['Prefer: resolution=merge-duplicates,return=minimal']);
    }
}

/* ---------------- Products ---------------- */

function admin_page_products(): void
{
    $cats = dbu_get('product_categories?select=*&order=sort_order');
    $catName = array_column($cats, 'name', 'id');
    $catSlug = array_column($cats, 'slug', 'id');

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $kind = post('kind') === 'category' ? 'category' : 'type';
        $table = $kind === 'category' ? 'product_categories' : 'product_types';
        $id = post('id');
        $action = post('action');
        $back = '/admin/products' . ($kind === 'category' ? '?view=categories' : '');
        if ($id !== '' && !preg_match('/^[0-9a-f-]{36}$/', $id)) {
            redirect($back, 303);
        }
        if ($action === 'delete' && $id) {
            [$st, $d] = dbu('DELETE', $table . '?id=eq.' . $id);
            write_result($st, $d === [] ? [['ok' => 1]] : $d, 'Deleted.');
            redirect($back, 303);
        }
        if ($action === 'toggle' && $id) {
            [$st, $d] = dbu('PATCH', $table . '?id=eq.' . $id, ['published' => post_bool('published')]);
            write_result($st, $d, 'Visibility updated.');
            redirect($back, 303);
        }
        if ($action === 'duplicate' && $id) {
            $src = dbu_get($table . '?select=*&id=eq.' . $id)[0] ?? null;
            if ($src) {
                unset($src['id'], $src['created_at'], $src['updated_at']);
                $src['name'] .= ' (copy)';
                $src['slug'] .= '-copy-' . substr(bin2hex(random_bytes(2)), 0, 4);
                $src['published'] = false;
                [$st, $d] = dbu('POST', $table, $src);
                if (write_result($st, $d, 'Duplicated as a hidden draft. Edit it and publish when ready.') && isset($d[0]['id'])) {
                    redirect($back . (str_contains($back, '?') ? '&' : '?') . 'edit=' . $kind . ':' . $d[0]['id'], 303);
                }
            }
            redirect($back, 303);
        }
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', post('slug') ?: post('name')), '-'));
        $sections = post('sections') === '' ? [] : json_decode(post('sections'), true);
        if (!is_array($sections) || post('name') === '' || $slug === '') {
            flash('Name and slug are required, and Sections must be a valid JSON list.', 'err');
            redirect($back . (str_contains($back, '?') ? '&' : '?') . ($id ? 'edit=' . $kind . ':' . $id : 'new=' . $kind), 303);
        }
        $row = [
            'name' => post('name'), 'slug' => $slug, 'short_description' => post_null('short_description'), 'description' => post_null('description'),
            'image_url' => post_null('image_url'), 'published' => post_bool('published'), 'sort_order' => (int) post('sort_order', '0'),
            'menu_label' => post_null('menu_label'), 'menu_href' => post_null('menu_href'), 'menu_visible' => post_bool('menu_visible'),
            'features' => lines(post('features')), 'applications' => lines(post('applications')), 'industries' => lines(post('industries')), 'benefits' => lines(post('benefits')),
            'sections' => $sections,
        ] + seo_payload();
        if ($kind === 'type') {
            $row += ['category_id' => post('category_id'), 'menu_group' => post_null('menu_group'), 'specifications' => parse_specs(post('specifications')), 'gallery' => lines(post('gallery'))];
        }
        if ($id) {
            $old = dbu_get($table . '?select=slug' . ($kind === 'type' ? ',category_id' : '') . '&id=eq.' . $id)[0] ?? null;
            [$st, $d] = dbu('PATCH', $table . '?id=eq.' . $id, $row);
            if (write_result($st, $d, 'Saved.') && $old && $old['slug'] !== $slug) {
                $oldPath = $kind === 'type' ? '/products/' . ($catSlug[$old['category_id']] ?? '') . '/' . $old['slug'] : '/products/' . $old['slug'];
                $newPath = $kind === 'type' ? '/products/' . ($catSlug[$row['category_id']] ?? '') . '/' . $slug : '/products/' . $slug;
                add_redirect($oldPath, $newPath);
            }
            redirect($back . (str_contains($back, '?') ? '&' : '?') . 'edit=' . $kind . ':' . $id, 303);
        }
        [$st, $d] = dbu('POST', $table, $row);
        write_result($st, $d, 'Created.');
        redirect($back, 303);
    }

    $edit = (string) ($_GET['edit'] ?? '');
    $new = (string) ($_GET['new'] ?? '');
    if ($edit !== '' || $new !== '') {
        [$kind, $id] = $edit !== '' ? array_pad(explode(':', $edit, 2), 2, '') : [$new, ''];
        $kind = $kind === 'category' ? 'category' : 'type';
        $table = $kind === 'category' ? 'product_categories' : 'product_types';
        $r = $id && preg_match('/^[0-9a-f-]{36}$/', $id) ? (dbu_get($table . '?select=*&id=eq.' . $id)[0] ?? null) : null;
        if ($id && !$r) {
            flash('Record not found.', 'err');
            redirect('/admin/products', 303);
        }
        $r ??= ['published' => true, 'menu_visible' => true, 'sort_order' => 0, 'robots_index' => true, 'robots_follow' => true, 'schema_type' => 'CollectionPage'];
        $j = fn($k) => implode("\n", string_list($r[$k] ?? []));
        $basics = '<div class="grid gap-5 sm:grid-cols-2">' . f_input('name', 'Name', $r['name'] ?? '', 'required') . f_input('slug', 'URL slug', $r['slug'] ?? '', 'placeholder="auto from name"')
            . ($kind === 'type' ? f_select('category_id', 'Category', $catName, $r['category_id'] ?? array_key_first($catName)) : '')
            . f_input('image_url', 'Main image path or URL', $r['image_url'] ?? '') . f_input('sort_order', 'Sort order', $r['sort_order'] ?? 0, 'type="number"')
            . '<div class="sm:col-span-2">' . f_input('short_description', 'Short description', $r['short_description'] ?? '') . '</div>'
            . '<div class="sm:col-span-2">' . f_text('description', 'Overview / description', $r['description'] ?? '', 6) . '</div>'
            . '<div class="flex flex-col gap-2 sm:col-span-2">' . f_check('published', 'Published (visible on website)', !empty($r['published'])) . '</div></div>';
        $lists = '<div class="grid gap-5 sm:grid-cols-2">' . f_text('features', 'Key features', $j('features'), 6, '(one per line)') . f_text('benefits', 'Benefits', $j('benefits'), 6, '(one per line)')
            . f_text('applications', 'Applications', $j('applications'), 5, '(one per line)') . f_text('industries', 'Industries served', $j('industries'), 5, '(one per line)')
            . ($kind === 'type' ? f_text('specifications', 'Technical specifications', json_lines_specs($r['specifications'] ?? []), 6, '(Label | Value, one per line)') . f_text('gallery', 'Gallery images', $j('gallery'), 6, '(one path or URL per line)') : '') . '</div>';
        $menu = '<div class="grid gap-5">' . f_input('menu_label', 'Menu label (blank = name)', $r['menu_label'] ?? '') . f_input('menu_href', 'Custom menu link (optional)', $r['menu_href'] ?? '')
            . ($kind === 'type' ? f_input('menu_group', 'Menu group heading', $r['menu_group'] ?? '') : '') . f_check('menu_visible', 'Show in mega menu', !empty($r['menu_visible'])) . '</div>';
        $sections = f_text('sections', 'Page sections (JSON list — advanced)', !empty($r['sections']) ? json_encode($r['sections'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '', 14, 'Controls the hero, text, lists, FAQs and enquiry blocks. Leave empty for the standard layout.');
        $public = !empty($r['slug']) ? ($kind === 'type' ? '/products/' . ($catSlug[$r['category_id']] ?? '') . '/' . $r['slug'] : '/products/' . $r['slug']) : '';
        $form = '<form method="post">' . f_csrf() . '<input type="hidden" name="kind" value="' . $kind . '"><input type="hidden" name="id" value="' . e($id) . '"><input type="hidden" name="action" value="save">'
            . a_title(($id ? 'Edit ' : 'New ') . ($kind === 'type' ? 'product' : 'category'), $r['name'] ?? '', '<a class="' . A_BTN_OUT . '" href="' . url('/admin/products' . ($kind === 'category' ? '?view=categories' : '')) . '">' . icon('arrow-left') . 'Back</a>' . ($public ? '<a target="_blank" rel="noopener" class="' . A_BTN_OUT . '" href="' . url($public) . '">' . icon('external-link') . 'View</a>' : '') . '<button class="' . A_BTN . '">' . icon('save') . 'Save</button>', $kind === 'type' ? 'package' : 'folder')
            . '<div class="grid gap-6 xl:grid-cols-[1fr_320px]"><div class="space-y-6">' . a_card('Basics', $basics, '', 'pencil') . a_card('Content lists', $lists, '', 'list') . a_card('Search engine (SEO)', seo_fields($r), '', 'search') . a_card('Page sections', $sections, '', 'code') . '</div>'
            . '<div class="space-y-6">' . (!empty($r['image_url']) ? a_card('Main image', '<div class="img-stage overflow-hidden rounded-xl p-4">' . img_tag($r['image_url'], $r['name'] ?? '', 'mx-auto aspect-square w-full object-contain') . '</div>', '', 'image') : '')
            . a_card('Mega menu', $menu, '', 'list') . '</div></div></form>'
            . ($id ? '<div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-destructive/20 bg-destructive/5 p-5"><div><p class="font-semibold">Danger zone</p><p class="text-sm text-muted-foreground">Duplicate this ' . ($kind === 'type' ? 'product' : 'category') . ' or delete it permanently.</p></div><div class="flex gap-2">'
                . '<form method="post">' . f_csrf() . '<input type="hidden" name="kind" value="' . $kind . '"><input type="hidden" name="id" value="' . e($id) . '"><input type="hidden" name="action" value="duplicate"><button class="' . A_BTN_OUT . '">' . icon('copy') . 'Duplicate</button></form>'
                . '<form method="post" data-confirm="Delete ' . e($r['name'] ?? '') . '? This cannot be undone.">' . f_csrf() . '<input type="hidden" name="kind" value="' . $kind . '"><input type="hidden" name="id" value="' . e($id) . '"><input type="hidden" name="action" value="delete"><button class="' . A_BTN_DANGER . '">' . icon('trash') . 'Delete</button></form></div></div>' : '');
        admin_render('Edit product', $form);
    }

    // List
    $view = ($_GET['view'] ?? '') === 'categories' ? 'categories' : 'types';
    $q = strtolower(trim((string) ($_GET['q'] ?? '')));
    $catFilter = preg_match('/^[0-9a-f-]{36}$/', (string) ($_GET['category'] ?? '')) ? $_GET['category'] : '';
    $types = dbu_get('product_types?select=id,name,slug,category_id,published,sort_order,updated_at,image_url&order=sort_order');
    $rows = $view === 'categories' ? $cats : $types;
    $kind = $view === 'categories' ? 'category' : 'type';
    $perCat = array_count_values(array_column($types, 'category_id'));
    $tr = '';
    $shown = 0;
    foreach ($rows as $r) {
        if ($q !== '' && !str_contains(strtolower($r['name'] . ' ' . $r['slug']), $q)) {
            continue;
        }
        if ($view === 'types' && $catFilter !== '' && $r['category_id'] !== $catFilter) {
            continue;
        }
        $shown++;
        $public = $view === 'types' ? '/products/' . ($catSlug[$r['category_id']] ?? '') . '/' . $r['slug'] : '/products/' . $r['slug'];
        $img = !empty($r['image_url']) ? '<span class="img-stage inline-flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border p-1">' . img_tag($r['image_url'], $r['name'], 'h-full w-full object-contain') . '</span>'
            : '<span class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-muted text-muted-foreground">' . icon($view === 'types' ? 'package' : 'folder', 'size-5') . '</span>';
        $editUrl = url('/admin/products?edit=' . $kind . ':' . $r['id']);
        $tr .= '<tr><td><a href="' . $editUrl . '" class="flex items-center gap-3">' . $img . '<span class="min-w-0"><span class="block font-semibold hover:text-primary">' . e($r['name']) . '</span><span class="block max-w-[18rem] truncate text-xs text-muted-foreground">' . e($public) . '</span></span></a></td>'
            . ($view === 'types' ? '<td><a href="' . url('/admin/products?category=' . $r['category_id']) . '" class="inline-flex whitespace-nowrap rounded-lg bg-muted px-2.5 py-1 text-xs font-semibold text-foreground/75 hover:bg-primary/10 hover:text-primary">' . e($catName[$r['category_id']] ?? '—') . '</a></td>' : '<td class="text-sm text-muted-foreground">' . (int) ($perCat[$r['id']] ?? 0) . ' products</td>')
            . '<td>' . ($r['published'] ? a_badge('Published', 'success') : a_badge('Hidden', 'muted')) . '</td>'
            . '<td>' . a_actions(
                a_icon_link(url($public), 'external-link', 'View on website', true),
                a_icon_link($editUrl, 'pencil', 'Edit', false, 'primary'),
                a_icon_form(['kind' => $kind, 'id' => $r['id'], 'action' => 'toggle', 'published' => $r['published'] ? '0' : '1'], $r['published'] ? 'eye-off' : 'eye', $r['published'] ? 'Hide from website' : 'Publish'),
                a_icon_form(['kind' => $kind, 'id' => $r['id'], 'action' => 'duplicate'], 'copy', 'Duplicate'),
                a_icon_form(['kind' => $kind, 'id' => $r['id'], 'action' => 'delete'], 'trash', 'Delete', 'danger', 'Delete ' . $r['name'] . '? This cannot be undone.')
            ) . '</td></tr>';
    }
    $tabs = a_tabs([['Products', url('/admin/products'), $view === 'types', count($types)], ['Categories', url('/admin/products?view=categories'), $view === 'categories', count($cats)]]);
    $catSelect = '';
    if ($view === 'types') {
        $o = '<option value="">All categories</option>';
        foreach ($cats as $c) {
            $o .= '<option value="' . e($c['id']) . '"' . ($c['id'] === $catFilter ? ' selected' : '') . '>' . e($c['name']) . ' (' . (int) ($perCat[$c['id']] ?? 0) . ')</option>';
        }
        $catSelect = '<form class="relative">' . ($q !== '' ? '<input type="hidden" name="q" value="' . e($_GET['q']) . '">' : '') . '<span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted-foreground">' . icon('filter', 'size-4') . '</span><select name="category" onchange="this.form.submit()" class="rounded-xl border border-input bg-card py-2.5 pl-10 pr-8 text-sm font-medium shadow-sm">' . $o . '</select></form>';
    }
    $hidden = array_filter(['view' => $view === 'categories' ? 'categories' : null, 'category' => $catFilter ?: null]);
    $body = a_title($view === 'categories' ? 'Product Categories' : 'All Products', 'Edit what appears on the product pages and menu.', '<a class="' . A_BTN . '" href="' . url('/admin/products?new=' . $kind) . '">' . icon('plus') . 'New ' . ($view === 'categories' ? 'category' : 'product') . '</a>', $view === 'categories' ? 'folder' : 'package')
        . '<div class="mb-5 flex flex-wrap items-center justify-between gap-3"><div class="flex flex-wrap items-center gap-3">' . $tabs . $catSelect . '</div>' . a_search('Search ' . ($view === 'categories' ? 'categories' : 'products') . '…', $hidden) . '</div>'
        . a_table(['Name', $view === 'types' ? 'Category' : 'Products', 'Status', ''], $tr, a_empty($view === 'types' ? 'package' : 'folder', 'Nothing found', 'Try a different search or category.'))
        . '<p class="mt-3 text-xs text-muted-foreground">Showing ' . $shown . ' of ' . count($rows) . '.</p>';
    admin_render('Products', $body);
}

/* ---------------- Mega menu ---------------- */

function admin_page_menu(): void
{
    $cats = dbu_get('product_categories?select=id,name,menu_label,menu_href,menu_visible,sort_order&order=sort_order');
    $types = dbu_get('product_types?select=id,name,category_id,menu_label,menu_group,menu_href,menu_visible,sort_order&order=sort_order');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $changed = 0;
        $fail = false;
        foreach ([['product_categories', $cats, 'c'], ['product_types', $types, 't']] as [$table, $rows, $p]) {
            foreach ($rows as $r) {
                $i = $r['id'];
                if (!isset($_POST[$p . '_label'][$i])) {
                    continue;
                }
                $new = ['menu_label' => trim($_POST[$p . '_label'][$i]) ?: null, 'menu_href' => trim($_POST[$p . '_href'][$i] ?? '') ?: null, 'menu_visible' => ($_POST[$p . '_vis'][$i] ?? '0') === '1', 'sort_order' => (int) ($_POST[$p . '_sort'][$i] ?? 0)];
                if ($p === 't') {
                    $new['menu_group'] = trim($_POST['t_group'][$i] ?? '') ?: null;
                }
                $diff = false;
                foreach ($new as $k => $v) {
                    if (($r[$k] ?? null) !== $v) {
                        $diff = true;
                    }
                }
                if ($diff) {
                    [$st, $d] = dbu('PATCH', $table . '?id=eq.' . $i, $new);
                    if ($st >= 300 || $d === []) {
                        $fail = true;
                    } else {
                        $changed++;
                    }
                }
            }
        }
        cache_clear();
        $fail ? flash('Some changes could not be saved — check your admin permission.', 'err') : flash($changed ? "Menu updated ($changed items)." : 'No changes to save.');
        redirect('/admin/s/mega-menu', 303);
    }
    $inp = fn($n, $v, $w = '') => '<input name="' . $n . '" value="' . e($v) . '" class="w-full rounded-lg border border-input bg-background px-2.5 py-1.5 text-sm outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 ' . $w . '">';
    $row = fn($p, $r, $extra = '') => '<tr><td class="font-semibold">' . e($r['name']) . '</td><td>' . $inp($p . '_label[' . $r['id'] . ']', $r['menu_label'] ?? '') . '</td>' . $extra
        . '<td>' . $inp($p . '_href[' . $r['id'] . ']', $r['menu_href'] ?? '') . '</td><td class="w-24">' . $inp($p . '_sort[' . $r['id'] . ']', $r['sort_order'], '') . '</td>'
        . '<td>' . f_check($p . '_vis[' . $r['id'] . ']', '', !empty($r['menu_visible'])) . '</td></tr>';
    $ct = '';
    foreach ($cats as $c) {
        $ct .= $row('c', $c);
    }
    $tt = '';
    foreach ($cats as $c) {
        $tt .= '<tr class="bg-muted/50"><td colspan="6" class="!py-2 text-xs font-bold uppercase tracking-[0.12em] text-primary">' . e($c['name']) . '</td></tr>';
        foreach ($types as $t) {
            if ($t['category_id'] === $c['id']) {
                $tt .= $row('t', $t, '<td class="pr-2">' . $inp('t_group[' . $t['id'] . ']', $t['menu_group'] ?? '') . '</td>');
            }
        }
    }
    $body = '<form method="post">' . f_csrf() . a_title('Mega Menu', 'Control the labels, order, grouping and visibility of the product menu.', '<a class="' . A_BTN_OUT . '" href="' . url('/products') . '" target="_blank" rel="noopener">' . icon('external-link') . 'Preview</a><button class="' . A_BTN . '">' . icon('save') . 'Save menu</button>', 'list')
        . '<div class="space-y-6"><div><h2 class="mb-3 flex items-center gap-2 text-base">' . icon('folder', 'size-4 text-primary') . 'Categories</h2>' . a_table(['Name', 'Menu label', 'Custom link', 'Order', 'Visible'], $ct) . '</div>'
        . '<div><h2 class="mb-3 flex items-center gap-2 text-base">' . icon('package', 'size-4 text-primary') . 'Products</h2>' . a_table(['Name', 'Menu label', 'Group heading', 'Custom link', 'Order', 'Visible'], $tt) . '</div></div></form>';
    admin_render('Mega Menu', $body);
}

/* ---------------- Blog ---------------- */

function admin_page_blog(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $id = post('id');
        if ($id !== '' && !preg_match('/^[0-9a-f-]{36}$/', $id)) {
            redirect('/admin/blog', 303);
        }
        if (post('action') === 'delete' && $id) {
            [$st, $d] = dbu('DELETE', 'blog_posts?id=eq.' . $id);
            write_result($st, $d === [] ? [['ok' => 1]] : $d, 'Post deleted.');
            redirect('/admin/blog', 303);
        }
        if (post('action') === 'toggle' && $id) {
            [$st, $d] = dbu('PATCH', 'blog_posts?id=eq.' . $id, ['published' => post_bool('published')]);
            write_result($st, $d, post_bool('published') ? 'Post published.' : 'Post moved to drafts.');
            redirect('/admin/blog', 303);
        }
        if (post('action') === 'duplicate' && $id) {
            $src = dbu_get('blog_posts?select=*&id=eq.' . $id)[0] ?? null;
            if ($src) {
                unset($src['id'], $src['created_at'], $src['updated_at']);
                $src['title'] .= ' (copy)';
                $src['slug'] .= '-copy-' . substr(bin2hex(random_bytes(2)), 0, 4);
                $src['published'] = false;
                [$st, $d] = dbu('POST', 'blog_posts', $src);
                if (write_result($st, $d, 'Duplicated as a draft.') && isset($d[0]['id'])) {
                    redirect('/admin/blog?edit=' . $d[0]['id'], 303);
                }
            }
            redirect('/admin/blog', 303);
        }
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', post('slug') ?: post('title')), '-'));
        if (post('title') === '' || $slug === '') {
            flash('Title and slug are required.', 'err');
            redirect('/admin/blog?' . ($id ? 'edit=' . $id : 'new=1'), 303);
        }
        $format = post('content_format') === 'html' ? 'html' : 'text';
        $pub = post('published_at');
        $row = [
            'title' => post('title'), 'slug' => $slug, 'excerpt' => post_null('excerpt'), 'content' => $format === 'html' ? clean_html((string) ($_POST['content'] ?? '')) : (string) ($_POST['content'] ?? ''),
            'content_format' => $format, 'cover_image' => post_null('cover_image'), 'author_name' => post_null('author_name'), 'published' => post_bool('published'),
            'published_at' => $pub !== '' ? gmdate('Y-m-d\TH:i:s\Z', strtotime($pub)) : gmdate('Y-m-d\TH:i:s\Z'),
            'tags' => array_values(array_filter(array_map('trim', explode(',', post('tags'))))), 'gallery' => lines(post('gallery')),
        ] + seo_payload();
        if ($id) {
            $old = dbu_get('blog_posts?select=slug&id=eq.' . $id)[0] ?? null;
            [$st, $d] = dbu('PATCH', 'blog_posts?id=eq.' . $id, $row);
            if (write_result($st, $d, 'Post saved.') && $old && $old['slug'] !== $slug) {
                add_redirect('/blog/' . $old['slug'], '/blog/' . $slug);
            }
            redirect('/admin/blog?edit=' . $id, 303);
        }
        [$st, $d] = dbu('POST', 'blog_posts', $row);
        write_result($st, $d, 'Post created.');
        redirect(is_array($d) && isset($d[0]['id']) ? '/admin/blog?edit=' . $d[0]['id'] : '/admin/blog', 303);
    }

    $edit = (string) ($_GET['edit'] ?? '');
    if ($edit !== '' || isset($_GET['new'])) {
        $r = preg_match('/^[0-9a-f-]{36}$/', $edit) ? (dbu_get('blog_posts?select=*&id=eq.' . $edit)[0] ?? null) : null;
        if ($edit !== '' && !$r) {
            flash('Post not found.', 'err');
            redirect('/admin/blog', 303);
        }
        $r ??= ['published' => false, 'content_format' => 'html', 'robots_index' => true, 'robots_follow' => true, 'schema_type' => 'Article', 'published_at' => gmdate('c')];
        $dt = !empty($r['published_at']) ? date('Y-m-d\TH:i', strtotime($r['published_at'])) : '';
        $main = '<div class="grid gap-5 sm:grid-cols-2"><div class="sm:col-span-2">' . f_input('title', 'Title', $r['title'] ?? '', 'required') . '</div>' . f_input('slug', 'URL slug', $r['slug'] ?? '', 'placeholder="auto from title"')
            . f_input('author_name', 'Author', $r['author_name'] ?? '') . f_input('cover_image', 'Cover image path or URL', $r['cover_image'] ?? '') . f_input('published_at', 'Publish date', $dt, 'type="datetime-local"')
            . '<div class="sm:col-span-2">' . f_text('excerpt', 'Excerpt', $r['excerpt'] ?? '', 3) . '</div>'
            . f_select('content_format', 'Content format', ['html' => 'HTML (sanitised)', 'text' => 'Plain text'], $r['content_format'] ?? 'html')
            . '<div class="flex items-end">' . f_check('published', 'Published', !empty($r['published'])) . '</div>'
            . '<div class="sm:col-span-2">' . f_text('content', 'Content', $r['content'] ?? '', 18) . '</div>'
            . f_input('tags', 'Tags (comma separated)', implode(', ', string_list($r['tags'] ?? []))) . '<div>' . f_text('gallery', 'Gallery images (one per line)', implode("\n", string_list($r['gallery'] ?? [])), 3) . '</div></div>';
        $id = $r['id'] ?? '';
        $del = $id ? '<div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-destructive/20 bg-destructive/5 p-5"><div><p class="font-semibold">Danger zone</p><p class="text-sm text-muted-foreground">Duplicate this post or delete it permanently.</p></div><div class="flex gap-2">'
            . '<form method="post">' . f_csrf() . '<input type="hidden" name="id" value="' . e($id) . '"><input type="hidden" name="action" value="duplicate"><button class="' . A_BTN_OUT . '">' . icon('copy') . 'Duplicate</button></form>'
            . '<form method="post" data-confirm="Delete this post permanently?">' . f_csrf() . '<input type="hidden" name="id" value="' . e($id) . '"><input type="hidden" name="action" value="delete"><button class="' . A_BTN_DANGER . '">' . icon('trash') . 'Delete</button></form></div></div>' : '';
        $body = '<form method="post">' . f_csrf() . '<input type="hidden" name="id" value="' . e($id) . '">'
            . a_title($id ? 'Edit post' : 'New post', $r['title'] ?? '', '<a class="' . A_BTN_OUT . '" href="' . url('/admin/blog') . '">' . icon('arrow-left') . 'Back</a>' . ($id && !empty($r['slug']) ? '<a target="_blank" rel="noopener" class="' . A_BTN_OUT . '" href="' . url('/blog/' . rawurlencode($r['slug'])) . '">' . icon('external-link') . 'View</a>' : '') . '<button class="' . A_BTN . '">' . icon('save') . 'Save</button>', 'file-text')
            . '<div class="space-y-6">' . a_card('Article', $main, !empty($r['published']) ? a_badge('Published', 'success') : a_badge('Draft', 'muted'), 'pencil') . a_card('Search engine (SEO)', seo_fields($r), '', 'search') . '</div></form>' . $del;
        admin_render('Blog post', $body);
    }

    $posts = dbu_get('blog_posts?select=id,title,slug,published,published_at,updated_at,cover_image&order=published_at.desc');
    $q = strtolower(trim((string) ($_GET['q'] ?? '')));
    $filter = in_array($_GET['status'] ?? '', ['published', 'draft'], true) ? $_GET['status'] : '';
    $tr = '';
    foreach ($posts as $p) {
        if (($q !== '' && !str_contains(strtolower($p['title'] . ' ' . $p['slug']), $q)) || ($filter === 'published' && !$p['published']) || ($filter === 'draft' && $p['published'])) {
            continue;
        }
        $editUrl = url('/admin/blog?edit=' . $p['id']);
        $thumb = !empty($p['cover_image']) ? '<span class="inline-flex h-12 w-16 shrink-0 overflow-hidden rounded-xl border border-border">' . img_tag($p['cover_image'], $p['title'], 'h-full w-full object-cover') . '</span>' : '<span class="inline-flex h-12 w-16 shrink-0 items-center justify-center rounded-xl bg-muted text-muted-foreground">' . icon('file-text', 'size-5') . '</span>';
        $tr .= '<tr><td><a href="' . $editUrl . '" class="flex items-center gap-3">' . $thumb . '<span class="min-w-0"><span class="block font-semibold hover:text-primary">' . e($p['title']) . '</span><span class="block truncate text-xs text-muted-foreground">/blog/' . e($p['slug']) . '</span></span></a></td>'
            . '<td>' . ($p['published'] ? a_badge('Published', 'success') : a_badge('Draft', 'muted')) . '</td><td class="whitespace-nowrap text-xs text-muted-foreground">' . e(fmt_dt($p['published_at'])) . '</td>'
            . '<td>' . a_actions(
                $p['published'] ? a_icon_link(url('/blog/' . rawurlencode($p['slug'])), 'external-link', 'View on website', true) : '',
                a_icon_link($editUrl, 'pencil', 'Edit', false, 'primary'),
                a_icon_form(['id' => $p['id'], 'action' => 'toggle', 'published' => $p['published'] ? '0' : '1'], $p['published'] ? 'eye-off' : 'eye', $p['published'] ? 'Move to drafts' : 'Publish'),
                a_icon_form(['id' => $p['id'], 'action' => 'duplicate'], 'copy', 'Duplicate'),
                a_icon_form(['id' => $p['id'], 'action' => 'delete'], 'trash', 'Delete', 'danger', 'Delete this post permanently?')
            ) . '</td></tr>';
    }
    $pub = count(array_filter($posts, fn($p) => $p['published']));
    $link = fn($st) => url('/admin/blog' . ($st ? '?status=' . $st : ''));
    $tabs = a_tabs([['All', $link(''), $filter === '', count($posts)], ['Published', $link('published'), $filter === 'published', $pub], ['Drafts', $link('draft'), $filter === 'draft', count($posts) - $pub]]);
    $newBtn = '<a class="' . A_BTN . '" href="' . url('/admin/blog?new=1') . '">' . icon('plus') . 'New post</a>';
    admin_render('Blog', a_title('Blog Posts', 'Write and publish technical articles.', $newBtn, 'file-text')
        . '<div class="mb-5 flex flex-wrap items-center justify-between gap-3">' . $tabs . a_search('Search posts…', array_filter(['status' => $filter ?: null])) . '</div>'
        . a_table(['Post', 'Status', 'Date', ''], $tr, a_empty('file-text', $posts ? 'No matching posts' : 'No posts yet', $posts ? 'Try a different search or filter.' : 'Share valve selection guides and project stories to rank for more searches.', $posts ? '' : $newBtn)));
}

/* ---------------- SEO settings + redirects ---------------- */

function admin_page_seo(bool $withIntro = true): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $a = post('action');
        if ($a === 'seo_save') {
            $path = '/' . trim(post('path'), '/');
            $row = ['path' => $path, 'meta_title' => post_null('meta_title'), 'meta_description' => post_null('meta_description'), 'keywords' => post_null('keywords'), 'og_image' => post_null('og_image'),
                'canonical_url' => post_null('canonical_url'), 'noindex' => post_bool('noindex'), 'og_title' => post_null('og_title'), 'og_description' => post_null('og_description'),
                'robots_follow' => post_bool('robots_follow'), 'focus_keyword' => post_null('focus_keyword'), 'schema_type' => post('schema_type', 'WebPage')];
            [$st, $d] = dbu('POST', 'page_seo?on_conflict=path', $row, ['Prefer: resolution=merge-duplicates,return=representation']);
            write_result($st, $d, 'SEO saved for ' . $path . '.');
        } elseif ($a === 'seo_delete') {
            [$st, $d] = dbu('DELETE', 'page_seo?path=eq.' . rawurlencode(post('path')));
            write_result($st, $d === [] ? [['ok' => 1]] : $d, 'Override removed.');
        } elseif ($a === 'redirect_add') {
            $old = '/' . trim(post('old_path'), '/');
            $new = post('new_path');
            if ($old === '/' || $new === '') {
                flash('Enter both the old and new path.', 'err');
            } else {
                [$st, $d] = dbu('POST', 'slug_redirects?on_conflict=old_path', ['old_path' => $old, 'new_path' => $new, 'active' => true, 'status_code' => in_array((int) post('status_code'), [301, 302], true) ? (int) post('status_code') : 301], ['Prefer: resolution=merge-duplicates,return=representation']);
                write_result($st, $d, 'Redirect saved.');
            }
        } elseif ($a === 'redirect_toggle' && preg_match('/^[0-9a-f-]{36}$/', post('id'))) {
            [$st, $d] = dbu('PATCH', 'slug_redirects?id=eq.' . post('id'), ['active' => post_bool('active')]);
            write_result($st, $d, 'Redirect updated.');
        } elseif ($a === 'redirect_delete' && preg_match('/^[0-9a-f-]{36}$/', post('id'))) {
            [$st, $d] = dbu('DELETE', 'slug_redirects?id=eq.' . post('id'));
            write_result($st, $d === [] ? [['ok' => 1]] : $d, 'Redirect deleted.');
        }
        redirect(request_path(), 303);
    }
    $rows = dbu_get('page_seo?select=*&order=path');
    $edit = null;
    foreach ($rows as $r) {
        if (($r['path'] ?? '') === ($_GET['path'] ?? null)) {
            $edit = $r;
        }
    }
    $edit ??= ['path' => $_GET['path'] ?? '', 'schema_type' => 'WebPage', 'robots_follow' => true, 'noindex' => false];
    $list = '';
    foreach ($rows as $r) {
        $list .= '<tr><td class="font-semibold">' . e($r['path']) . ($r['noindex'] ? ' ' . a_badge('noindex', 'warn') : '') . '</td><td class="text-xs text-muted-foreground">' . e($r['meta_title']) . '</td><td>' . a_actions(
            a_icon_link(url($r['path']), 'external-link', 'View page', true),
            a_icon_link(url(request_path() . '?path=' . rawurlencode($r['path'])), 'pencil', 'Edit', false, 'primary'),
            a_icon_form(['action' => 'seo_delete', 'path' => $r['path']], 'trash', 'Remove override', 'danger', 'Remove this SEO override?')) . '</td></tr>';
    }
    $form = '<form method="post" class="space-y-5">' . f_csrf() . '<input type="hidden" name="action" value="seo_save">' . f_input('path', 'Page path (e.g. /about or /products/ball-valves)', $edit['path'], 'required placeholder="/about"')
        . '<div class="grid gap-5 sm:grid-cols-2"><div class="sm:col-span-2">' . f_input('meta_title', 'Meta title', $edit['meta_title'] ?? '') . '</div><div class="sm:col-span-2">' . f_text('meta_description', 'Meta description', $edit['meta_description'] ?? '', 3) . '</div>'
        . f_input('keywords', 'Keywords', $edit['keywords'] ?? '') . f_input('focus_keyword', 'Focus keyword', $edit['focus_keyword'] ?? '') . f_input('canonical_url', 'Canonical URL', $edit['canonical_url'] ?? '') . f_input('og_image', 'Social image URL (https://)', $edit['og_image'] ?? '')
        . f_input('og_title', 'Social title', $edit['og_title'] ?? '') . f_input('og_description', 'Social description', $edit['og_description'] ?? '')
        . f_select('schema_type', 'Structured data type', array_combine(['WebPage', 'Article', 'Product', 'CollectionPage', 'None'], ['WebPage', 'Article', 'Product', 'CollectionPage', 'None']), $edit['schema_type'] ?? 'WebPage')
        . '<div class="flex flex-col justify-end gap-2">' . f_check('noindex', 'Hide from search engines (noindex)', !empty($edit['noindex'])) . f_check('robots_follow', 'Allow link following', $edit['robots_follow'] ?? true) . '</div></div><div class="flex gap-2"><button class="' . A_BTN . '">' . icon('save') . 'Save SEO</button>' . (!empty($_GET['path']) ? '<a class="' . A_BTN_OUT . '" href="' . url(request_path()) . '">' . icon('plus') . 'New override</a>' : '') . '</div></form>';
    $reds = dbu_get('slug_redirects?select=*&order=created_at.desc');
    $rt = '';
    foreach ($reds as $r) {
        $rt .= '<tr><td class="font-medium">' . e($r['old_path']) . '</td><td><span class="inline-flex items-center gap-1.5 text-muted-foreground">' . icon('corner-down-right', 'size-4') . e($r['new_path']) . '</span></td><td>' . a_badge((string) (int) $r['status_code'], 'primary') . '</td><td>' . ($r['active'] ? a_badge('Active', 'success') : a_badge('Paused', 'muted')) . '</td><td>' . a_actions(
            a_icon_form(['action' => 'redirect_toggle', 'id' => $r['id'], 'active' => $r['active'] ? '0' : '1'], $r['active'] ? 'pause' : 'play', $r['active'] ? 'Pause redirect' : 'Activate redirect'),
            a_icon_form(['action' => 'redirect_delete', 'id' => $r['id']], 'trash', 'Delete redirect', 'danger', 'Delete this redirect?')) . '</td></tr>';
    }
    $redForm = '<form method="post" class="grid gap-3 sm:grid-cols-[1fr_1fr_110px_auto] sm:items-end">' . f_csrf() . '<input type="hidden" name="action" value="redirect_add">' . f_input('old_path', 'Old path', '', 'required placeholder="/products/old"') . f_input('new_path', 'New path', '', 'required placeholder="/products/new"')
        . f_select('status_code', 'Type', [301 => '301', 302 => '302'], 301) . '<button class="' . A_BTN . '">' . icon('plus') . 'Add</button></form>';
    admin_render('SEO', a_title('SEO Settings', 'Set the Google title, description, sharing image and indexing for any page.', '', 'search')
        . '<div class="grid gap-6 xl:grid-cols-2">' . a_card(!empty($_GET['path']) ? 'Edit override: ' . $_GET['path'] : 'New page override', $form, '', 'pencil')
        . '<div><h2 class="mb-3 flex items-center gap-2 text-base">' . icon('list', 'size-4 text-primary') . 'Pages with overrides</h2>' . a_table(['Path', 'Title', ''], $list, a_empty('search', 'No overrides yet', 'Pages use their built-in titles and descriptions until you add one.')) . '</div></div>'
        . '<div class="mt-8">' . a_card('URL redirects', $redForm, '', 'corner-down-right') . '<div class="mt-4">' . a_table(['From', 'To', 'Code', 'Status', ''], $rt, a_empty('corner-down-right', 'No redirects', 'Add one when you rename or remove a page.')) . '</div></div>');
}
