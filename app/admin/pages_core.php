<?php
/** Sign-in, dashboard, enquiries, integrations. */

function admin_page_login(): void
{
    admin_session();
    $error = null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $error = admin_login(post('email'), (string) ($_POST['password'] ?? ''));
        if (!$error) {
            redirect('/admin', 303);
        }
    }
    if (admin_auth()) {
        redirect('/admin', 302);
    }
    $s = site();
    ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Team sign in | Nishtha Global</title><meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= url('/favicon.ico') ?>" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="<?= url('/images/favicon-32x32.png') ?>"><link rel="icon" type="image/png" sizes="192x192" href="<?= url('/images/icon-192.png') ?>"><link rel="apple-touch-icon" href="<?= url('/images/apple-touch-icon.png') ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&amp;family=Barlow:wght@400;500;600;700&amp;display=swap">
<link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>?v=<?= @filemtime(dirname(__DIR__, 2) . '/assets/css/app.css') ?>"></head>
<body class="bg-background">
<div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">
  <div class="surface-steel relative isolate hidden overflow-hidden lg:flex lg:flex-col lg:justify-between lg:p-14">
    <img src="<?= url('/images/12.jpg') ?>" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover opacity-30">
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-steel via-steel/90 to-steel/60"></div>
    <div class="bg-grid absolute inset-0 -z-10"></div>
    <div class="glow-primary absolute -left-20 bottom-0 -z-10 size-[30rem]"></div>
    <a href="<?= url('/') ?>" class="flex items-center gap-3"><img src="<?= url('/images/NG-Logo_White_Small.png') ?>" alt="" class="h-12 w-auto"><span class="font-display text-xl font-bold text-white"><?= e($s['name']) ?></span></a>
    <div class="max-w-md">
      <p class="eyebrow-dark">Admin panel</p>
      <h2 class="mt-5 text-4xl leading-tight text-white">Manage products, enquiries and SEO in one place.</h2>
      <ul class="mt-8 space-y-3 text-steel-foreground/75">
        <?php foreach ([['package', 'Products, categories and mega menu'], ['inbox', 'Quote requests and contact enquiries'], ['search', 'SEO, redirects and analytics']] as [$ic, $t]): ?>
        <li class="flex items-center gap-3"><span class="glass inline-flex size-9 items-center justify-center rounded-xl"><?= icon($ic, 'size-4 text-highlight') ?></span><?= e($t) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <p class="text-xs text-steel-foreground/50">&copy; <?= date('Y') ?> <?= e($s['legalName']) ?></p>
  </div>
  <div class="flex items-center justify-center px-5 py-12">
    <form method="post" class="w-full max-w-sm">
      <a href="<?= url('/') ?>" class="lg:hidden"><img src="<?= e(url($s['logo'])) ?>" alt="<?= e($s['name']) ?>" class="h-11 w-auto"></a>
      <span class="mt-8 hidden size-12 items-center justify-center rounded-2xl bg-gradient-to-br from-primary to-primary/70 text-white shadow-glow lg:inline-flex"><?= icon('lock', 'size-5') ?></span>
      <h1 class="mt-6 text-3xl">Welcome back</h1>
      <p class="mt-2 text-sm text-muted-foreground">Sign in to the <?= e($s['name']) ?> team dashboard.</p>
      <?php if ($error): ?><p class="mt-6 flex items-center gap-2 rounded-xl border border-destructive/30 bg-destructive/5 px-4 py-3 text-sm font-medium text-destructive" role="alert"><?= icon('alert-triangle', 'size-4 shrink-0') ?><?= e($error) ?></p><?php endif; ?>
      <label class="mt-8 block text-sm font-semibold">Email<input name="email" type="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@company.com" class="<?= A_INPUT ?> font-normal"></label>
      <label class="mt-5 block text-sm font-semibold">Password<input name="password" type="password" required minlength="8" autocomplete="current-password" placeholder="••••••••" class="<?= A_INPUT ?> font-normal"></label>
      <button class="<?= A_BTN ?> mt-8 h-12 w-full">Sign in <?= icon('arrow-right') ?></button>
      <p class="mt-6 text-center text-xs text-muted-foreground">Team accounts are created by an administrator under Admin Users.</p>
      <a href="<?= url('/') ?>" class="mt-8 flex items-center justify-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-primary"><?= icon('arrow-left', 'size-4') ?> Back to website</a>
    </form>
  </div>
</div></body></html>
<?php
    exit;
}


function admin_page_dashboard(): void
{
    $since = rawurlencode(gmdate('Y-m-d\TH:i:s\Z', time() - 30 * 86400));
    $events = dbu_get('tracked_events?select=event_type&created_at=gte.' . $since . '&limit=5000');
    $n = fn($t) => count(array_filter($events, fn($e) => $e['event_type'] === $t));
    $a = admin_auth();
    $hour = (int) date('G');
    $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $stats = '<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">'
        . a_stat('Published products', dbu_count('product_types', 'published=eq.true'), 'package', 'primary', '/admin/products')
        . a_stat('Product categories', dbu_count('product_categories', 'published=eq.true'), 'folder', 'steel', '/admin/products?view=categories')
        . a_stat('New enquiries', dbu_count('leads', 'status=eq.new'), 'inbox', 'warn', '/admin/enquiries?status=new')
        . a_stat('Converted · 30 days', count(array_filter(dbu_get('leads?select=status_changed_at&status=eq.converted&limit=5000'), fn($l) => $l['status_changed_at'] && strtotime($l['status_changed_at']) >= time() - 30 * 86400)), 'circle-check', 'success', '/admin/leads?tab=converted&range=30')
        . '</div>';
    $clicks = '<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">'
        . a_stat('Call clicks · 30 days', $n('call_click'), 'phone', 'primary')
        . a_stat('WhatsApp clicks · 30 days', $n('whatsapp_click'), 'message-circle', 'success')
        . a_stat('Email clicks · 30 days', $n('email_click'), 'mail', 'warn')
        . a_stat('Follow-ups due', count(array_filter(dbu_get('leads?select=status,follow_up_at&follow_up_at=lte.' . date('Y-m-d') . '&limit=5000'), fn($l) => in_array($l['status'], LEAD_OPEN, true))), 'calendar', 'steel', '/admin/leads?tab=followups')
        . '</div>';
    $leads = dbu_get('leads?select=id,name,company,product_interest,created_at,status&status=neq.spam&order=created_at.desc&limit=6');
    $posts = dbu_get('blog_posts?select=id,title,published_at&published=eq.true&order=published_at.desc&limit=5');
    $drafts = dbu_get('blog_posts?select=id,title,updated_at&published=eq.false&order=updated_at.desc&limit=5');
    $li = '';
    foreach ($leads as $l) {
        $li .= '<li><a href="' . url('/admin/enquiries?view=' . $l['id']) . '" class="flex items-center gap-3 rounded-xl px-2 py-2.5 transition-colors hover:bg-muted/60"><span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 font-display text-sm font-bold text-primary">' . e(strtoupper(substr($l['name'] ?: '?', 0, 1))) . '</span>'
            . '<span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold">' . e($l['name']) . ($l['company'] ? ' <span class="font-normal text-muted-foreground">· ' . e($l['company']) . '</span>' : '') . '</span><span class="block truncate text-xs text-muted-foreground">' . e($l['product_interest'] ?: 'General enquiry') . ' · ' . e(fmt_dt($l['created_at'])) . '</span></span>'
            . lead_badge($l['status']) . '</a></li>';
    }
    $postList = function (array $rows, string $empty, string $ic) {
        if (!$rows) {
            return '<p class="py-4 text-center text-sm text-muted-foreground">' . e($empty) . '</p>';
        }
        return '<ul class="space-y-1">' . implode('', array_map(fn($r) => '<li><a href="' . url('/admin/blog?edit=' . $r['id']) . '" class="flex items-center gap-3 rounded-xl px-2 py-2 text-sm transition-colors hover:bg-muted/60">' . icon($ic, 'size-4 shrink-0 text-muted-foreground') . '<span class="truncate">' . e($r['title']) . '</span></a></li>', $rows)) . '</ul>';
    };
    $actions = '';
    foreach ([['Write a blog post', '/admin/blog?new=1', 'file-text'], ['Add a product', '/admin/products?new=type', 'package'], ['Upload media', '/admin/s/media', 'upload'], ['Leads & conversions', '/admin/leads', 'trending-up'], ['Edit SEO', '/admin/seo', 'search'], ['Homepage content', '/admin/s/homepage', 'house']] as [$l, $to, $ic]) {
        $actions .= '<a href="' . url($to) . '" class="group flex items-center gap-3 rounded-xl border border-border p-3 text-sm font-semibold transition-colors hover:border-primary/40 hover:bg-primary/5"><span class="inline-flex size-9 items-center justify-center rounded-lg bg-muted text-muted-foreground transition-colors group-hover:bg-primary group-hover:text-primary-foreground">' . icon($ic, 'size-4') . '</span>' . e($l) . '</a>';
    }
    $ext = '';
    foreach ([['Google Analytics', 'https://analytics.google.com/', 'chart-column'], ['Microsoft Clarity', 'https://clarity.microsoft.com/', 'mouse-pointer-click'], ['Search Console', 'https://search.google.com/search-console', 'trending-up']] as [$l, $u, $ic]) {
        $ext .= '<a class="flex items-center justify-between gap-3 rounded-xl border border-border p-3 text-sm font-semibold transition-colors hover:border-primary/40 hover:text-primary" href="' . $u . '" target="_blank" rel="noreferrer"><span class="flex items-center gap-3">' . icon($ic, 'size-4 text-muted-foreground') . $l . '</span>' . icon('external-link', 'size-4 text-muted-foreground') . '</a>';
    }
    $hero = '<div class="surface-steel relative isolate mb-8 overflow-hidden rounded-3xl p-6 sm:p-8"><div class="bg-grid absolute inset-0 -z-10"></div><div class="glow-primary absolute -right-20 -top-20 -z-10 size-80"></div><div class="glow-amber absolute -bottom-24 left-1/3 -z-10 size-64 opacity-60"></div>'
        . '<div class="flex flex-wrap items-center justify-between gap-6"><div><p class="text-sm text-steel-foreground/60">' . e(date('l, j F Y')) . '</p><h1 class="mt-1 text-3xl text-white sm:text-4xl">' . $greet . '</h1><p class="mt-2 text-steel-foreground/70">Here is what is happening on ' . e(site()['name']) . ' today.</p></div>'
        . '<div class="flex flex-wrap gap-2"><a href="' . url('/admin/blog?new=1') . '" class="' . A_BTN . '">' . icon('plus') . 'New post</a><a href="' . url('/admin/products?new=type') . '" class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-white/20">' . icon('package', 'size-4') . 'New product</a></div></div></div>';
    $body = $hero . $stats . '<div class="mt-4">' . $clicks . '</div>'
        . '<div class="mt-8 grid items-start gap-6 lg:grid-cols-3"><div class="space-y-6 lg:col-span-2">'
        . a_card('Recent enquiries', $leads ? '<ul class="-mx-2 space-y-1">' . $li . '</ul>' : a_empty('inbox', 'No enquiries yet', 'Form submissions from the website will appear here.'), '<a href="' . url('/admin/enquiries') . '" class="inline-flex items-center gap-1 text-sm font-semibold text-primary">View all ' . icon('arrow-right', 'size-4') . '</a>', 'inbox')
        . '<div class="grid gap-6 sm:grid-cols-2">' . a_card('Recently published', $postList($posts, 'No published posts yet.', 'file-text'), '', 'file-text') . a_card('Drafts', $postList($drafts, 'No drafts.', 'pencil'), '', 'pencil') . '</div></div>'
        . '<div class="space-y-6">' . a_card('Quick actions', '<div class="grid gap-2">' . $actions . '</div>', '', 'layout-dashboard')
        . a_card('Traffic & recordings', '<div class="grid gap-2">' . $ext . '</div>', '', 'trending-up') . '</div></div>';
    admin_render('Dashboard', $body);
}

function admin_page_integrations(): void
{
    $fields = [
        ['ga_measurement_id', 'ga_enabled', 'Google Analytics 4', 'Measurement ID, e.g. G-XXXXXXXXXX', 'Analytics → Admin → Data streams → your website.', 'chart-column'],
        ['clarity_project_id', 'clarity_enabled', 'Microsoft Clarity', 'Project ID', 'clarity.microsoft.com → Settings → Overview.', 'mouse-pointer-click'],
        ['gtm_container_id', 'gtm_enabled', 'Google Tag Manager (optional)', 'GTM-XXXXXXX', 'Only needed if you manage tags in Tag Manager.', 'code'],
        ['google_site_verification', null, 'Google Search Console', 'Verification content value', 'Search Console → Add property → HTML tag method; paste only the content value.', 'search'],
        ['bing_site_verification', null, 'Bing Webmaster Tools', 'Verification content value', 'Bing Webmaster → Add site → HTML meta tag.', 'globe'],
    ];
    recaptcha_ensure_column();
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        csrf_check();
        $p = [];
        foreach ($fields as [$key, $toggle]) {
            $p[$key] = post_null($key);
            if ($toggle) {
                $p[$toggle] = post_bool($toggle);
            }
        }
        $p['recaptcha_site_key'] = post_null('recaptcha_site_key');
        $p['recaptcha_enabled'] = post_bool('recaptcha_enabled');
        $p['cookie_consent_enabled'] = post_bool('cookie_consent_enabled');
        // Secret key: blank keeps the saved one, the "remove" box clears it.
        $newSecret = trim((string) ($_POST['recaptcha_secret_key'] ?? ''));
        if (!empty($_POST['recaptcha_secret_clear'])) {
            $p['recaptcha_secret_key'] = null;
        } elseif ($newSecret !== '') {
            $p['recaptcha_secret_key'] = $newSecret;
        }
        $secret = array_key_exists('recaptcha_secret_key', $p) ? (string) $p['recaptcha_secret_key'] : recaptcha_secret();
        $keyOk = fn($k) => (bool) preg_match('/^[A-Za-z0-9_-]{20,100}$/', (string) $k);
        $err = null;
        if ($p['ga_enabled'] && !preg_match('/^G-[A-Z0-9]+$/', (string) $p['ga_measurement_id'])) {
            $err = 'Enter a valid GA4 measurement ID.';
        } elseif ($p['clarity_enabled'] && !preg_match('/^[a-zA-Z0-9]+$/', (string) $p['clarity_project_id'])) {
            $err = 'Enter a valid Clarity project ID.';
        } elseif ($p['recaptcha_site_key'] !== null && !$keyOk($p['recaptcha_site_key'])) {
            $err = 'The reCAPTCHA site key looks wrong. Copy it again from the Google reCAPTCHA admin console.';
        } elseif ($newSecret !== '' && !$keyOk($newSecret)) {
            $err = 'The reCAPTCHA secret key looks wrong. Copy it again from the Google reCAPTCHA admin console.';
        } elseif ($p['recaptcha_enabled'] && ($p['recaptcha_site_key'] === null || $secret === '')) {
            $err = 'To turn on reCAPTCHA, enter both the site key and the secret key.';
        }
        // Optional live test: the admin ticked the test checkbox rendered with the saved site key.
        $test = '';
        $token = (string) ($_POST['g-recaptcha-response'] ?? '');
        $savedSite = (string) (dbu_get('site_settings?select=recaptcha_site_key&id=eq.1')[0]['recaptcha_site_key'] ?? '');
        if (!$err && $token !== '' && $secret !== '' && $savedSite !== '' && $savedSite === (string) $p['recaptcha_site_key']) {
            $res = recaptcha_verify($secret, $token, $_SERVER['REMOTE_ADDR'] ?? null);
            if (!empty($res['success'])) {
                $test = ' reCAPTCHA test passed: the site key and secret key work together.';
            } else {
                $codes = implode(', ', $res['error-codes'] ?? ['unknown']);
                $err = in_array('invalid-input-secret', $res['error-codes'] ?? [], true)
                    ? 'reCAPTCHA test failed: Google rejected the secret key. Make sure you pasted the secret key (not the site key) from the same reCAPTCHA site.'
                    : 'reCAPTCHA test failed (' . $codes . '). Tick the box again, then save within two minutes.';
            }
        }
        if ($err) {
            flash($err, 'err');
        } else {
            [$st, $d] = dbu('PATCH', 'site_settings?id=eq.1', $p);
            write_result($st, $d, 'Saved. Changes apply to visitors from their next page load.' . $test);
        }
        redirect('/admin/integrations', 303);
    }
    $s = dbu_get('site_settings?select=*&id=eq.1')[0] ?? [];
    $cards = '';
    foreach ($fields as [$key, $toggle, $label, $hint, $help, $ic]) {
        $val = (string) ($s[$key] ?? '');
        $on = $toggle ? !empty($s[$toggle]) : true;
        $badge = $val && $on ? a_badge('Connected', 'success') : a_badge('Not configured', 'muted');
        $cards .= a_card($label, '<input name="' . $key . '" value="' . e($val) . '" placeholder="' . e($hint) . '" class="' . A_INPUT . ' !mt-0"><p class="mt-2 text-xs text-muted-foreground">' . e($help) . '</p>' . ($toggle ? '<div class="mt-4">' . f_check($toggle, 'Enabled', $on) . '</div>' : ''), $badge, $ic);
    }
    $savedSecret = (string) ($s['recaptcha_secret_key'] ?? '');
    $envSecret = $savedSecret === '' && getenv('RECAPTCHA_SECRET_KEY');
    $secretNote = $savedSecret !== ''
        ? '<span class="inline-flex items-center gap-1.5 font-medium text-success">' . icon('check', 'size-3.5') . 'Secret key saved (ending …' . e(substr($savedSecret, -4)) . '). Leave blank to keep it.</span>'
        : ($envSecret ? 'Using the secret key from the server environment variable. Enter one here to override it.' : 'Not saved yet.');
    $rcOn = !empty($s['recaptcha_enabled']) && !empty($s['recaptcha_site_key']) && ($savedSecret !== '' || $envSecret);
    $rcBody = '<p class="text-sm text-muted-foreground">Adds the “I\'m not a robot” checkbox to every enquiry and quotation form (home, contact, services and all product pages). Enquiries are rejected unless Google confirms the visitor is human.</p>'
        . '<div class="mt-4 space-y-4">' . f_input('recaptcha_site_key', 'Site key (public)', $s['recaptcha_site_key'] ?? '', 'placeholder="6Lc…" autocomplete="off" spellcheck="false"')
        . '<label class="block text-sm font-semibold text-foreground/85">Secret key (private)<input name="recaptcha_secret_key" type="password" value="" autocomplete="new-password" spellcheck="false" placeholder="' . ($savedSecret !== '' ? '•••••••••••••••• (saved)' : '6Lc…') . '" class="' . A_INPUT . ' font-normal"></label>'
        . '<p class="-mt-2 text-xs text-muted-foreground">' . $secretNote . '</p>'
        . ($savedSecret !== '' ? '<label class="flex items-center gap-2 text-xs text-muted-foreground"><input type="checkbox" name="recaptcha_secret_clear" value="1" class="size-4 rounded border-input"> Remove the saved secret key</label>' : '')
        . f_check('recaptcha_enabled', 'Protect forms with reCAPTCHA', !empty($s['recaptcha_enabled'])) . '</div>'
        . (!empty($s['recaptcha_site_key']) && ($savedSecret !== '' || $envSecret)
            ? '<div class="mt-5 rounded-xl border border-dashed border-border p-4"><p class="text-sm font-semibold">Test your keys</p><p class="mt-1 text-xs text-muted-foreground">Tick the box below, then press <strong>Save settings</strong>. We will ask Google to confirm the keys work before visitors see the check.</p><div class="mt-3 overflow-x-auto"><div class="g-recaptcha" data-sitekey="' . e($s['recaptcha_site_key']) . '"></div></div><script src="https://www.google.com/recaptcha/api.js" async defer></script></div>'
            : '')
        . '<div class="mt-4 rounded-xl bg-muted/60 p-3.5 text-xs leading-relaxed text-muted-foreground"><strong class="text-foreground">Get your keys:</strong> open <a class="font-semibold text-primary underline" href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener">google.com/recaptcha/admin</a>, choose <strong>reCAPTCHA v2 → “I\'m not a robot” Checkbox</strong>, add the domain <strong>' . e(parse_url(site()['url'], PHP_URL_HOST) ?: 'your domain') . '</strong>, then paste both keys here. The secret key is stored on the server only and never shown on the website.</div>';
    $cards .= a_card('Google reCAPTCHA v2', $rcBody, $rcOn ? a_badge('Protecting forms', 'success') : (!empty($s['recaptcha_enabled']) ? a_badge('Keys missing', 'warn') : a_badge('Off', 'muted')), 'lock');
    $cards .= a_card('Cookie consent', f_check('cookie_consent_enabled', 'Ask permission before loading analytics', !empty($s['cookie_consent_enabled'])), '', 'eye');
    admin_render('Integrations', '<form method="post">' . f_csrf() . a_title('Integrations', 'Connect Google Analytics, Microsoft Clarity, search engine verification and reCAPTCHA form protection.', '<button class="' . A_BTN . '">' . icon('save') . 'Save settings</button>', 'chart-column') . '<div class="grid gap-6 lg:grid-cols-2">' . $cards . '</div></form>');
}
