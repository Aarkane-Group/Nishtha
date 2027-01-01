<?php
/** Admin shell and UI helpers: sidebar layout, cards, tables, badges, icon actions and form fields. */

const A_INPUT = 'mt-1.5 w-full rounded-xl border border-input bg-background px-3.5 py-2.5 text-sm shadow-sm outline-none transition placeholder:text-muted-foreground/70 focus:border-primary focus:ring-4 focus:ring-primary/10';
const A_BTN = 'inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-glow transition-all hover:-translate-y-px hover:bg-primary/90 disabled:opacity-60 [&_svg]:size-4';
const A_BTN_OUT = 'inline-flex items-center justify-center gap-2 rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold text-foreground shadow-sm transition-colors hover:border-primary/40 hover:text-primary [&_svg]:size-4';
const A_BTN_DANGER = 'inline-flex items-center justify-center gap-2 rounded-xl border border-destructive/30 bg-destructive/5 px-4 py-2.5 text-sm font-semibold text-destructive transition-colors hover:bg-destructive hover:text-white [&_svg]:size-4';

function admin_nav(): array
{
    return [
        ['Overview', [['Dashboard', '/admin', 'layout-dashboard']]],
        ['Content', [['Blog Posts', '/admin/blog', 'file-text'], ['Media Library', '/admin/s/media', 'image']]],
        ['Products', [['All Products', '/admin/products', 'package'], ['Product Categories', '/admin/products?view=categories', 'folder'], ['Mega Menu', '/admin/s/mega-menu', 'list']]],
        ['Sales', [['Enquiries', '/admin/enquiries', 'inbox', 'new-leads'], ['Leads & Conversions', '/admin/leads', 'trending-up']]],
        ['SEO & Marketing', [['SEO Overview', '/admin/seo-overview', 'file-check'], ['SEO Overrides', '/admin/seo', 'search'], ['Integrations', '/admin/integrations', 'chart-column'], ['Structured Data', '/admin/s/structured-data', 'code'], ['Sitemap & llms.txt', '/admin/site-files', 'list']]],
        ['Website', [['Homepage Sections', '/admin/s/homepage', 'house'], ['Global Settings', '/admin/s/global-settings', 'globe']]],
        ['System', [['Admin Users', '/admin/s/users', 'users'], ['General Settings', '/admin/s/general', 'sliders']]],
    ];
}

/** Which nav entry is active for the current request. */
function admin_nav_active(string $to): bool
{
    $path = request_path();
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    if (str_contains($to, '?')) {
        [$p, $q] = explode('?', $to, 2);
        return $path === $p && str_contains($qs, $q);
    }
    if ($to === '/admin/products' && str_contains($qs, 'view=categories')) {
        return false;
    }
    if ($to === '/admin/products' && $path === '/admin/products' && str_contains($qs, 'category')) {
        return !str_contains($qs, 'edit=category') && !str_contains($qs, 'new=category');
    }
    return $path === $to;
}

function admin_initials(string $email): string
{
    $name = preg_replace('/@.*/', '', $email);
    $parts = preg_split('/[._-]+/', $name) ?: [$name];
    return strtoupper(substr($parts[0], 0, 1) . substr($parts[1] ?? ($parts[0][1] ?? ''), 0, 1));
}

/** Stylesheets for the admin: the site's utility classes, then the admin look on top. */
function admin_styles(): string
{
    $css = '';
    foreach (['app', 'admin'] as $f) {
        $css .= '<link rel="stylesheet" href="' . url("/assets/css/$f.css") . '?v=' . @filemtime(dirname(__DIR__, 2) . "/assets/css/$f.css") . '">';
    }
    return $css;
}

function admin_brand(): string
{
    return '<span class="adm-mark"><img src="' . url('/images/icon-192.png') . '" alt="" width="36" height="36"></span><span class="adm-brand-t">' . e(site()['name']) . '<small>Website admin</small></span>';
}

function admin_render(string $title, string $body): void
{
    $a = admin_auth();
    $email = (string) ($a['email'] ?? '');
    $role = is_admin_user() ? 'Administrator' : 'Read only';
    $nav = '';
    $titleIcon = 'file-text';
    $section = null;
    $new = db_count('leads', 'status=eq.new');
    $newBadge = '<b data-new-leads' . ($new ? '' : ' class="hidden"') . '>' . $new . '</b>';
    foreach (admin_nav() as [$group, $items]) {
        $nav .= '<p>' . e($group) . '</p>';
        foreach ($items as $item) {
            [$label, $to, $ic] = $item;
            $active = admin_nav_active($to);
            if ($active) {
                $titleIcon = $ic;
                $section = [$label, $to];
            }
            $nav .= '<a href="' . url($to) . '" title="' . e($label) . '"' . ($active ? ' aria-current="page"' : '') . '>' . icon($ic) . '<span>' . e($label) . '</span>' . (($item[3] ?? '') === 'new-leads' ? $newBadge : '') . '</a>';
        }
    }
    $crumb = request_path() === '/admin' ? '' : '<nav class="adm-crumb" aria-label="Breadcrumb"><a href="' . url('/admin') . '">Home</a>' . ($section && $section[0] !== $title ? '<i>/</i><a href="' . url($section[1]) . '">' . e($section[0]) . '</a>' : '') . '<i>/</i><span>' . e($title) . '</span></nav>';
    $f = flash();
    $flash = $f ? '<div data-flash class="mb-6 flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-sm shadow-panel transition-opacity duration-500 '
        . ($f[1] === 'ok' ? 'border-success/30 bg-card' : 'border-destructive/30 bg-destructive/5 text-destructive') . '" role="status">'
        . '<span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full ' . ($f[1] === 'ok' ? 'bg-success/15 text-success' : 'bg-destructive/15 text-destructive') . '">' . icon($f[1] === 'ok' ? 'check' : 'alert-triangle', 'size-3.5') . '</span>'
        . '<p class="flex-1 pt-0.5 font-medium">' . e($f[0]) . '</p><button type="button" data-flash-close class="text-muted-foreground hover:text-foreground" aria-label="Dismiss">' . icon('x', 'size-4') . '</button></div>' : '';
    $warn = is_admin_user() ? '' : '<div class="mb-6 flex items-start gap-3 rounded-2xl border border-highlight/40 bg-highlight/10 px-4 py-3.5 text-sm">' . icon('lock', 'mt-0.5 size-4 shrink-0 text-highlight-foreground') . '<p>Your account does not have the <strong>admin</strong> role, so changes will not be saved. Ask an administrator to grant access.</p></div>';
    $who = '<span class="adm-av" aria-hidden="true">' . e(admin_initials($email ?: 'admin')) . '</span><span class="adm-who-t">' . e(ucfirst(strtok($email ?: 'admin', '@'))) . '<small>' . e($role) . '</small></span>';
    $signOut = '<form method="post" action="' . url('/auth/logout') . '"><input type="hidden" name="_csrf" value="' . e(csrf_token()) . '"><button title="Sign out">' . icon('log-out') . '<span>Sign out</span></button></form>';
    ?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | Admin | Nishtha Global</title><meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= url('/favicon.ico') ?>" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="<?= url('/images/favicon-32x32.png') ?>"><link rel="icon" type="image/png" sizes="192x192" href="<?= url('/images/icon-192.png') ?>"><link rel="apple-touch-icon" href="<?= url('/images/apple-touch-icon.png') ?>">
<?= admin_styles() ?>
</head><body class="adm<?= ($_COOKIE['ng_nav'] ?? '') === '1' ? ' is-mini' : '' ?>">
<aside data-admin-sidebar id="adm-side">
  <a class="adm-brand" href="<?= url('/admin') ?>"><?= admin_brand() ?></a>
  <nav aria-label="Admin"><?= $nav ?></nav>
  <div class="adm-side-f"><div class="adm-who" title="<?= e($email) ?>"><?= $who ?></div><?= $signOut ?></div>
</aside>
<div data-admin-overlay class="adm-veil"></div>
<div class="adm-body">
  <header>
    <button type="button" data-admin-toggle class="adm-tb" aria-controls="adm-side" aria-label="Open or collapse the menu"><?= icon('menu') ?></button>
    <span class="adm-t-ic"><?= icon($titleIcon) ?></span><p class="adm-t"><?= e($title) ?></p>
    <div class="adm-tools">
      <a class="adm-tb" href="<?= url('/') ?>" target="_blank" rel="noopener" title="View website" aria-label="View website"><?= icon('external-link') ?></a>
      <a class="adm-tb" href="<?= url('/admin/enquiries?status=new') ?>" title="New enquiries" aria-label="New enquiries"><?= icon('bell') . $newBadge ?></a>
      <details class="adm-pm"><summary aria-label="Profile menu"><?= $who . icon('chevron-down') ?></summary><div>
        <p><?= e($email) ?></p><a href="<?= url('/admin/s/users') ?>"><?= icon('users') ?>Admin users</a><a href="<?= url('/admin/s/general') ?>"><?= icon('sliders') ?>General settings</a><?= $signOut ?>
      </div></details>
    </div>
  </header>
  <main><?= $crumb . $flash . $warn . $body ?></main>
  <footer>&copy; <?= date('Y') ?> <?= e(site()['legalName']) ?> &middot; Website admin</footer>
</div>
<script>
(function () {
  document.addEventListener('submit', function (e) { var m = e.target.getAttribute('data-confirm'); if (m && !confirm(m)) e.preventDefault(); });
  // Sidebar: collapses on desktop (remembered), slides in on phones and tablets.
  var root = document.body, wide = window.matchMedia('(min-width: 1024px)'), pm = document.querySelector('.adm-pm');
  document.querySelector('[data-admin-toggle]').addEventListener('click', function () {
    if (!wide.matches) { root.classList.toggle('is-open'); return; }
    document.cookie = 'ng_nav=' + (root.classList.toggle('is-mini') ? 1 : 0) + ';path=/;max-age=31536000;samesite=strict';
  });
  document.querySelector('[data-admin-overlay]').addEventListener('click', function () { root.classList.remove('is-open'); });
  document.addEventListener('click', function (e) { if (!pm.contains(e.target)) pm.open = false; });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { pm.open = false; root.classList.remove('is-open'); } });
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-copy]');
    if (c) {
      var text = c.getAttribute('data-copy'), label = c.querySelector('[data-copy-label]');
      var done = function () { if (label) { var t = label.textContent; label.textContent = 'Copied'; setTimeout(function () { label.textContent = t; }, 1400); } };
      if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, done); else done();
    }
    var x = e.target.closest('[data-flash-close]');
    if (x) x.closest('[data-flash]').remove();
  });
  // Live new-enquiry counter: sidebar badge, tab title and a toast when a new one arrives.
  var badges = document.querySelectorAll('[data-new-leads]'), badge = badges[0], baseTitle = document.title;
  var last = badge ? parseInt(badge.textContent, 10) || 0 : 0;
  function showCount(n) {
    if (!badge) return;
    badges.forEach(function (b) { b.textContent = n; b.classList.toggle('hidden', !n); });
    document.title = (n ? '(' + n + ') ' : '') + baseTitle;
  }
  function toast(n) {
    var t = document.createElement('a');
    t.href = '<?= url('/admin/enquiries?status=new') ?>';
    t.className = 'fixed bottom-5 right-5 z-[60] flex items-center gap-3 rounded-2xl border border-border bg-card px-4 py-3.5 text-sm font-semibold shadow-lift';
    t.innerHTML = '<span class="inline-flex size-9 items-center justify-center rounded-full bg-highlight text-steel"><?= str_replace("'", "\\'", icon('inbox', 'size-4')) ?></span><span>New enquiry received<span class="block text-xs font-normal text-muted-foreground">' + n + ' waiting · click to view</span></span>';
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 12000);
  }
  function poll() {
    if (!badge || document.hidden) return;
    fetch('<?= url('/admin/lead-poll') ?>', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (!d || typeof d.new !== 'number') return; if (d.new > last) toast(d.new); last = d.new; showCount(d.new); })
      .catch(function () {});
  }
  showCount(last);
  setInterval(poll, 45000);
  document.addEventListener('visibilitychange', poll);
  var fl = document.querySelector('[data-flash]');
  if (fl) setTimeout(function () { fl.style.opacity = '0'; setTimeout(function () { fl.remove(); }, 500); }, 6000);
})();
</script>
</body></html>
<?php
    exit;
}

/** Page heading with optional icon chip and action buttons. */
function a_title(string $title, string $intro = '', string $action = '', string $ic = ''): string
{
    return '<div class="adm-title mb-8 flex flex-wrap items-center justify-between gap-4"><div class="flex items-center gap-4">'
        . ($ic ? '<span class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary to-primary/70 text-primary-foreground shadow-glow">' . icon($ic, 'size-5') . '</span>' : '')
        . '<div><h1 class="text-2xl leading-tight sm:text-3xl">' . e($title) . '</h1>' . ($intro ? '<p class="mt-1 text-sm text-muted-foreground">' . e($intro) . '</p>' : '') . '</div></div>'
        . ($action ? '<div class="flex flex-wrap items-center gap-2">' . $action . '</div>' : '') . '</div>';
}

/** Card with optional title, icon and header action. */
function a_card(string $title, string $body, string $action = '', string $ic = ''): string
{
    return '<section class="rounded-2xl border border-border bg-card shadow-panel">'
        . ($title ? '<div class="flex items-center justify-between gap-3 border-b border-border px-5 py-4 sm:px-6"><h2 class="flex items-center gap-2.5 text-base">'
            . ($ic ? '<span class="inline-flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">' . icon($ic, 'size-4') . '</span>' : '') . e($title) . '</h2>' . $action . '</div>' : '')
        . '<div class="p-5 sm:p-6">' . $body . '</div></section>';
}

/** Round icon link (view / edit / external). */
function a_icon_link(string $href, string $ic, string $label, bool $external = false, string $tone = 'default'): string
{
    $cls = $tone === 'primary' ? 'border-primary/20 bg-primary/10 text-primary hover:bg-primary hover:text-primary-foreground' : 'border-border bg-card text-muted-foreground hover:border-primary/40 hover:text-primary';
    return '<a href="' . e($href) . '"' . ($external ? ' target="_blank" rel="noopener"' : '') . ' title="' . e($label) . '" aria-label="' . e($label) . '" class="inline-flex size-9 items-center justify-center rounded-xl border transition-colors ' . $cls . '">' . icon($ic, 'size-4') . '</a>';
}

/** Round icon button that posts a small form (delete / toggle / duplicate). $fields are hidden inputs. */
function a_icon_form(array $fields, string $ic, string $label, string $tone = 'default', ?string $confirm = null): string
{
    $cls = match ($tone) {
        'danger' => 'border-destructive/20 bg-destructive/5 text-destructive hover:bg-destructive hover:text-white',
        'success' => 'border-success/25 bg-success/10 text-success hover:bg-success hover:text-white',
        default => 'border-border bg-card text-muted-foreground hover:border-primary/40 hover:text-primary',
    };
    $in = '';
    foreach ($fields as $k => $v) {
        $in .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return '<form method="post" class="inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . f_csrf() . $in
        . '<button title="' . e($label) . '" aria-label="' . e($label) . '" class="inline-flex size-9 items-center justify-center rounded-xl border transition-colors ' . $cls . '">' . icon($ic, 'size-4') . '</button></form>';
}

/** Group of row actions, right-aligned. */
function a_actions(string ...$items): string
{
    return '<div class="flex items-center justify-end gap-1.5">' . implode('', $items) . '</div>';
}

/** Status pill with a coloured dot. Tones: success, muted, warn, primary, danger. */
function a_badge(string $label, string $tone = 'muted'): string
{
    $map = [
        'success' => 'bg-success/10 text-success', 'muted' => 'bg-muted text-muted-foreground', 'warn' => 'bg-highlight/15 text-highlight-foreground',
        'primary' => 'bg-primary/10 text-primary', 'danger' => 'bg-destructive/10 text-destructive',
        'info' => 'bg-sky-500/10 text-sky-700', 'violet' => 'bg-violet-500/10 text-violet-700',
    ];
    return '<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ' . ($map[$tone] ?? $map['muted']) . '"><span class="size-1.5 rounded-full bg-current"></span>' . e($label) . '</span>';
}

/** Friendly empty state. */
function a_empty(string $ic, string $title, string $text = '', string $action = ''): string
{
    return '<div class="flex flex-col items-center justify-center px-6 py-14 text-center"><span class="inline-flex size-14 items-center justify-center rounded-2xl bg-muted text-muted-foreground">' . icon($ic, 'size-6') . '</span>'
        . '<p class="mt-4 font-display text-base font-semibold">' . e($title) . '</p>' . ($text ? '<p class="mt-1 max-w-sm text-sm text-muted-foreground">' . e($text) . '</p>' : '') . ($action ? '<div class="mt-5">' . $action . '</div>' : '') . '</div>';
}

/** Data table inside a card. $head = column labels (last may be '' for actions). */
function a_table(array $head, string $rows, string $empty = ''): string
{
    $th = '';
    foreach ($head as $i => $h) {
        $th .= '<th class="px-4 py-3 text-left text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground first:pl-6 last:pr-6' . ($i === count($head) - 1 && $h === '' ? ' text-right' : '') . '">' . $h . '</th>';
    }
    return '<div class="overflow-hidden rounded-2xl border border-border bg-card shadow-panel"><div class="overflow-x-auto"><table class="w-full text-sm"><thead class="border-b border-border bg-muted/50"><tr>' . $th . '</tr></thead>'
        . '<tbody class="divide-y divide-border [&_td]:px-4 [&_td]:py-3.5 [&_td:first-child]:pl-6 [&_td:last-child]:pr-6 [&_tr]:transition-colors [&_tr:hover]:bg-muted/30">' . ($rows !== '' ? $rows : '<tr><td colspan="' . count($head) . '">' . $empty . '</td></tr>') . '</tbody></table></div></div>';
}

/** Search box with icon; $hidden keeps other query params. */
function a_search(string $placeholder, array $hidden = []): string
{
    $h = '';
    foreach ($hidden as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return '<form class="relative w-full sm:max-w-xs">' . $h . '<span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-muted-foreground">' . icon('search', 'size-4') . '</span>'
        . '<input name="q" value="' . e($_GET['q'] ?? '') . '" placeholder="' . e($placeholder) . '" class="w-full rounded-xl border border-input bg-card py-2.5 pl-10 pr-3.5 text-sm shadow-sm outline-none transition focus:border-primary focus:ring-4 focus:ring-primary/10"></form>';
}

/** Segmented filter tabs: [[label, href, active, count|null], ...]. */
function a_tabs(array $tabs): string
{
    $out = '';
    foreach ($tabs as [$label, $href, $active, $count]) {
        $out .= '<a href="' . e($href) . '" class="inline-flex items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-sm font-semibold transition-colors ' . ($active ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground') . '">' . e($label)
            . ($count !== null ? '<span class="rounded-full px-1.5 text-xs ' . ($active ? 'bg-primary/10 text-primary' : 'bg-muted-foreground/10') . '">' . (int) $count . '</span>' : '') . '</a>';
    }
    return '<div class="inline-flex max-w-full overflow-x-auto rounded-xl bg-muted p-1">' . $out . '</div>';
}

/** Stat tile for the dashboard. */
function a_stat(string $label, $value, string $ic, string $tone = 'primary', string $href = ''): string
{
    $inner = '<span class="adm-stat-ic t-' . e($tone) . '">' . icon($ic) . '</span><span><strong>' . e((string) $value) . '</strong><small>' . e($label) . '</small></span>';
    return $href ? '<a href="' . url($href) . '" class="adm-stat">' . $inner . '</a>' : '<div class="adm-stat">' . $inner . '</div>';
}

function f_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function f_input(string $name, string $label, $value = '', string $extra = ''): string
{
    return '<label class="block text-sm font-semibold text-foreground/85">' . e($label) . '<input name="' . e($name) . '" value="' . e($value) . '" class="' . A_INPUT . ' font-normal" ' . $extra . '></label>';
}

function f_text(string $name, string $label, $value = '', int $rows = 4, string $hint = ''): string
{
    return '<label class="block text-sm font-semibold text-foreground/85">' . e($label) . ($hint ? ' <span class="font-normal text-muted-foreground">' . e($hint) . '</span>' : '') . '<textarea name="' . e($name) . '" rows="' . $rows . '" class="' . A_INPUT . ' font-normal">' . e($value) . '</textarea></label>';
}

/** Toggle switch (still a checkbox, so forms post 0/1 exactly as before). */
function f_check(string $name, string $label, bool $checked): string
{
    return '<label class="inline-flex cursor-pointer items-center gap-3 text-sm font-medium"><input type="hidden" name="' . e($name) . '" value="0">'
        . '<input type="checkbox" name="' . e($name) . '" value="1"' . ($checked ? ' checked' : '') . ' class="peer sr-only">'
        . '<span class="relative h-6 w-11 shrink-0 rounded-full bg-input transition-colors after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:bg-primary peer-checked:after:translate-x-5 peer-focus-visible:ring-4 peer-focus-visible:ring-primary/20"></span>'
        . e($label) . '</label>';
}

function f_select(string $name, string $label, array $options, $selected): string
{
    $o = '';
    foreach ($options as $val => $text) {
        $o .= '<option value="' . e($val) . '"' . ((string) $val === (string) $selected ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    return '<label class="block text-sm font-semibold text-foreground/85">' . e($label) . '<select name="' . e($name) . '" class="' . A_INPUT . ' font-normal">' . $o . '</select></label>';
}

function post(string $k, $default = ''): string
{
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function post_null(string $k): ?string
{
    $v = post($k);
    return $v === '' ? null : $v;
}

function post_bool(string $k): bool
{
    return ($_POST[$k] ?? '0') === '1';
}

/** Textarea lines -> list of non-empty strings. */
function lines(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), fn($l) => $l !== ''));
}

function seo_fields(array $r, string $prefix = ''): string
{
    $robots = fn($n, $l, $d) => f_check($n, $l, array_key_exists($n, $r) ? (bool) $r[$n] : $d);
    return '<div class="grid gap-5 sm:grid-cols-2">'
        . '<div class="sm:col-span-2">' . f_input('meta_title', 'Meta title', $r['meta_title'] ?? '', 'maxlength="120"') . '</div>'
        . '<div class="sm:col-span-2">' . f_text('meta_description', 'Meta description', $r['meta_description'] ?? '', 3) . '</div>'
        . f_input('canonical_url', 'Canonical URL', $r['canonical_url'] ?? '') . f_input('focus_keyword', 'Focus keyword', $r['focus_keyword'] ?? '')
        . f_input('og_title', 'Social title', $r['og_title'] ?? '') . f_input('og_image', 'Social image path or URL', $r['og_image'] ?? '')
        . '<div class="sm:col-span-2">' . f_text('og_description', 'Social description', $r['og_description'] ?? '', 2) . '</div>'
        . f_select('schema_type', 'Structured data type', array_combine(['Article', 'Product', 'CollectionPage', 'WebPage', 'None'], ['Article', 'Product', 'CollectionPage', 'WebPage', 'None (disabled)']), $r['schema_type'] ?? 'WebPage')
        . '<div class="flex flex-col justify-end gap-3">' . $robots('robots_index', 'Allow search engines to index', true) . $robots('robots_follow', 'Allow search engines to follow links', true) . '</div></div>';
}

function seo_payload(): array
{
    return [
        'meta_title' => post_null('meta_title'), 'meta_description' => post_null('meta_description'), 'canonical_url' => post_null('canonical_url'),
        'focus_keyword' => post_null('focus_keyword'), 'og_title' => post_null('og_title'), 'og_description' => post_null('og_description'),
        'og_image' => post_null('og_image'), 'schema_type' => post('schema_type', 'WebPage'),
        'robots_index' => post_bool('robots_index'), 'robots_follow' => post_bool('robots_follow'),
    ];
}

function fmt_dt(?string $iso): string
{
    $t = $iso ? strtotime($iso) : false;
    return $t ? date('j M Y, H:i', $t) : '';
}
