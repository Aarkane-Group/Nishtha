<?php
/** Layout and shared UI components (ports of src/components/site/*). */

const BTN_BASE = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium cursor-pointer transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0';
const BTN_PRIMARY_LG = BTN_BASE . ' rounded-full bg-primary text-primary-foreground shadow-glow hover:bg-primary/90 hover:-translate-y-0.5 transition-all h-12 px-7 text-[0.95rem] font-semibold';
const BTN_OUTLINE_HERO_LG = BTN_BASE . ' rounded-full glass h-12 px-7 text-[0.95rem] font-semibold text-steel-foreground hover:bg-white/15 hover:text-steel-foreground';
const BTN_OUTLINE_LG = BTN_BASE . ' rounded-full border border-border bg-card h-12 px-7 text-[0.95rem] font-semibold text-foreground shadow-panel hover:border-primary hover:text-primary';

function nav_items(): array
{
    return [
        ['/', 'Home'], ['/about', 'About Us'], ['/products', 'Product'], ['/valve-automation', 'Valve Automation'], ['/services', 'Services'],
        ['/industries', 'Industries'], ['/blog', 'Blog'], ['/contact', 'Contact'],
    ];
}

/** Product types of a category grouped by menu_group, preserving order (menu_visible only). */
function menu_groups(array $catalogue, string $categoryId): array
{
    $groups = [];
    foreach ($catalogue['types'] as $t) {
        if ($t['category_id'] !== $categoryId || empty($t['menu_visible'])) {
            continue;
        }
        $name = $t['menu_group'] ?? null;
        $key = $name ?? "\0main";
        $groups[$key]['name'] = $name;
        $groups[$key]['items'][] = $t;
    }
    return array_values($groups);
}

function menu_categories(array $catalogue): array
{
    return array_values(array_filter($catalogue['categories'], fn($c) => !empty($c['menu_visible'])));
}

function category_href(array $c): string
{
    return !empty($c['menu_href']) ? href($c['menu_href']) : url('/products/' . rawurlencode($c['slug']));
}

function type_href(array $c, array $t): string
{
    return !empty($t['menu_href']) ? href($t['menu_href']) : url('/products/' . rawurlencode($c['slug']) . '/' . rawurlencode($t['slug']));
}

function mega_menu(array $catalogue): string
{
    $cats = menu_categories($catalogue);
    ob_start(); ?>
    <div class="group" data-megamenu>
      <a href="<?= url('/products') ?>" class="inline-flex items-center gap-1 rounded-full px-3.5 py-2 text-[0.9rem] font-medium transition-colors hover:bg-muted hover:text-foreground <?= str_starts_with(request_path(), '/products') ? 'bg-primary/10 text-primary' : 'text-foreground/70' ?>">Products <?= icon('chevron-down', 'h-3.5 w-3.5 transition-transform group-hover:rotate-180') ?></a>
      <?php if ($cats): ?>
      <div class="invisible absolute left-1/2 top-full z-50 w-[min(1100px,95vw)] -translate-x-1/2 translate-y-3 overflow-hidden rounded-2xl border border-border bg-popover opacity-0 shadow-lift transition-all duration-200 group-hover:visible group-hover:translate-y-1 group-hover:opacity-100 group-focus-within:visible group-focus-within:opacity-100">
        <div class="grid grid-cols-[260px_1fr]">
          <ul class="border-r border-border bg-muted/60 p-3">
            <?php foreach ($cats as $i => $c): ?>
            <li><a href="<?= e(category_href($c)) ?>" data-mega-tab="<?= $i ?>" class="flex items-center justify-between rounded-xl px-4 py-2.5 text-sm font-medium transition-colors <?= $i === 0 ? 'bg-background text-primary' : 'text-popover-foreground hover:bg-background' ?>"><?= e($c['menu_label'] ?: $c['name']) ?> <?= icon('chevron-right', 'size-4') ?></a></li>
            <?php endforeach; ?>
          </ul>
          <div class="max-h-[70vh] overflow-y-auto p-6">
            <?php foreach ($cats as $i => $c): ?>
            <div data-mega-panel="<?= $i ?>" class="<?= $i === 0 ? '' : 'hidden' ?>">
              <div class="flex items-start gap-6">
                <div class="columns-1 gap-8 sm:columns-2 lg:columns-3 flex-1">
                  <?php foreach (menu_groups($catalogue, $c['id']) as $g): ?>
                  <div class="mb-5 break-inside-avoid">
                    <?php if ($g['name']): ?><p class="mb-2 text-xs font-semibold uppercase text-primary"><?= e($g['name']) ?></p><?php endif; ?>
                    <ul class="space-y-1">
                      <?php foreach ($g['items'] as $t): ?>
                      <li><a href="<?= e(type_href($c, $t)) ?>" class="block py-1 text-sm text-popover-foreground hover:text-primary"><?= e($t['menu_label'] ?: $t['name']) ?></a></li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php if (!empty($c['image_url'])): ?><div class="img-stage hidden rounded-2xl p-4 lg:block"><?= img_tag($c['image_url'], $c['name'], 'h-36 w-36 object-contain') ?></div><?php endif; ?>
              </div>
              <a href="<?= url('/products/' . rawurlencode($c['slug'])) ?>" class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-4 py-2 text-sm font-semibold text-primary transition-colors hover:bg-primary hover:text-primary-foreground">View all <?= e($c['name']) ?> <?= icon('arrow-right', 'size-4') ?></a>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
    <?php return ob_get_clean();
}

function mobile_product_menu(array $catalogue): string
{
    ob_start(); ?>
    <div class="border-b border-border/60 py-2">
      <a href="<?= url('/products') ?>" class="block py-2 text-sm font-medium text-foreground">Product</a>
      <?php foreach (menu_categories($catalogue) as $c): ?>
      <div>
        <button type="button" data-mobile-cat aria-expanded="false" class="flex w-full items-center justify-between py-2 pl-3 text-sm text-muted-foreground">
          <?= e($c['menu_label'] ?: $c['name']) ?> <?= icon('chevron-down', 'size-4 transition-transform') ?>
        </button>
        <ul class="hidden pb-2 pl-6">
          <?php foreach ($catalogue['types'] as $t): if ($t['category_id'] !== $c['id'] || empty($t['menu_visible'])) continue; ?>
          <li><a href="<?= e(type_href($c, $t)) ?>" class="block py-1.5 text-sm text-foreground"><?= e($t['menu_label'] ?: $t['name']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </div>
    <?php return ob_get_clean();
}

function site_header(): string
{
    $s = site();
    $cat = get_catalogue();
    $path = request_path();
    ob_start(); ?>
    <div class="hidden bg-steel text-steel-foreground/75 lg:block">
      <div class="mx-auto flex h-9 max-w-7xl items-center justify-between px-4 text-xs sm:px-6">
        <p class="inline-flex items-center gap-2"><span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-success opacity-60"></span><span class="relative inline-flex size-2 rounded-full bg-success"></span></span>Industrial valves, automation &amp; project supply, delivered worldwide</p>
        <div class="flex items-center gap-6">
          <a href="<?= e($s['phoneHref']) ?>" data-track="call_click" data-label="topbar" class="inline-flex items-center gap-1.5 transition-colors hover:text-steel-foreground"><?= icon('phone', 'size-3.5') ?><?= e($s['phone']) ?></a>
          <a href="<?= e($s['emailHref']) ?>" data-track="email_click" data-label="topbar" class="inline-flex items-center gap-1.5 transition-colors hover:text-steel-foreground"><?= icon('mail', 'size-3.5') ?><?= e($s['email']) ?></a>
          <a href="<?= e($s['whatsappHref']) ?>" target="_blank" rel="noreferrer" data-track="whatsapp_click" data-label="topbar" class="inline-flex items-center gap-1.5 transition-colors hover:text-steel-foreground"><?= icon('message-circle', 'size-3.5') ?>WhatsApp</a>
          <a href="<?= e($s['linkedinHref']) ?>" target="_blank" rel="noopener noreferrer" data-track="linkedin_click" data-label="topbar" class="inline-flex items-center gap-1.5 transition-colors hover:text-steel-foreground"><?= icon('linkedin', 'size-3.5') ?>LinkedIn</a>
        </div>
      </div>
    </div>
    <header data-site-header class="glass-light sticky top-0 z-50 border-b border-border/70 transition-shadow duration-300">
      <div class="relative mx-auto flex h-[4.25rem] max-w-7xl items-center gap-3 px-4 sm:px-6">
        <a href="<?= url('/') ?>" class="flex shrink-0 items-center" aria-label="<?= e($s['name']) ?> home">
          <img src="<?= e(url($s['logo'])) ?>" alt="Nishtha Engineering Services" width="800" height="320" class="h-11 w-auto object-contain">
        </a>
        <nav class="ml-auto hidden items-center gap-0.5 lg:flex" aria-label="Main">
          <?php foreach (nav_items() as [$to, $label]):
              if ($to === '/products') { echo mega_menu($cat); continue; }
              $active = $to === '/' ? $path === '/' : ($path === $to || str_starts_with($path, $to . '/')); ?>
          <a href="<?= url($to) ?>"<?= $active ? ' aria-current="page"' : '' ?> class="rounded-full px-3.5 py-2 text-[0.9rem] font-medium transition-colors <?= $active ? 'bg-primary/10 text-primary' : 'text-foreground/70 hover:bg-muted hover:text-foreground' ?>"><?= e($label) ?></a>
          <?php endforeach; ?>
        </nav>
        <div class="ml-auto flex items-center gap-2 lg:ml-3">
          <a href="<?= e($s['phoneHref']) ?>" data-track="call_click" data-label="header" aria-label="Call <?= e($s['phone']) ?>" class="inline-flex size-10 items-center justify-center rounded-full border border-border bg-card text-foreground transition-colors hover:border-primary hover:text-primary lg:hidden xl:inline-flex"><?= icon('phone', 'size-4') ?></a>
          <a href="<?= url('/contact') ?>" class="hidden h-10 items-center gap-1.5 rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground shadow-glow transition-all hover:-translate-y-0.5 hover:bg-primary/90 sm:inline-flex">Get a quote <?= icon('arrow-right', 'size-4') ?></a>
          <button type="button" data-menu-toggle class="inline-flex size-10 items-center justify-center rounded-full border border-border bg-card text-foreground transition-colors hover:bg-muted lg:hidden" aria-label="Open menu" aria-expanded="false">
            <span data-menu-open><?= icon('menu', 'h-5 w-5') ?></span><span data-menu-close class="hidden"><?= icon('x', 'h-5 w-5') ?></span>
          </button>
        </div>
      </div>
      <nav data-mobile-nav class="hidden max-h-[calc(100vh-4.25rem)] overflow-y-auto border-t border-border bg-background px-4 pb-6 lg:hidden" aria-label="Mobile">
        <?php foreach (nav_items() as [$to, $label]):
            if ($to === '/products') { echo mobile_product_menu($cat); continue; } ?>
        <a href="<?= url($to) ?>" class="block border-b border-border/60 py-3.5 text-[0.95rem] font-medium text-foreground last:border-0"><?= e($label) ?></a>
        <?php endforeach; ?>
        <a href="<?= url('/contact') ?>" class="mt-4 flex h-12 items-center justify-center gap-2 rounded-full bg-primary text-sm font-semibold text-primary-foreground shadow-glow">Get a quote <?= icon('arrow-right', 'size-4') ?></a>
      </nav>
    </header>
    <?php return ob_get_clean();
}

function site_footer(): string
{
    $s = site();
    $band = !in_array(request_path(), ['/', '/contact'], true);
    ob_start(); ?>
    <?php if ($band): ?>
    <section class="mx-auto mt-24 max-w-7xl px-4 sm:px-6" data-reveal>
      <div class="surface-steel relative isolate overflow-hidden rounded-[2rem] px-6 py-14 sm:px-12 lg:flex lg:items-center lg:justify-between lg:gap-10 lg:py-16">
        <div class="bg-grid absolute inset-0 -z-10"></div>
        <div class="glow-primary absolute -right-24 -top-24 -z-10 size-96"></div>
        <div class="glow-amber absolute -bottom-32 left-10 -z-10 size-80"></div>
        <div class="max-w-2xl">
          <p class="eyebrow-dark">Start your project</p>
          <h2 class="mt-5 text-3xl leading-tight text-steel-foreground sm:text-4xl">Send us your valve list. We&rsquo;ll send back the right package.</h2>
          <p class="mt-4 text-steel-foreground/70">Datasheets, BOMs or a single line item: application engineers reply with options, lead time and documentation, usually within one working day.</p>
        </div>
        <div class="mt-8 flex flex-wrap gap-3 lg:mt-0 lg:shrink-0">
          <a href="<?= url('/contact') ?>" class="<?= BTN_PRIMARY_LG ?>">Request a quotation <?= icon('arrow-right') ?></a>
          <a href="<?= e($s['whatsappHref']) ?>" target="_blank" rel="noreferrer" data-track="whatsapp_click" data-label="cta-band" class="<?= BTN_OUTLINE_HERO_LG ?>"><?= icon('message-circle') ?> WhatsApp us</a>
        </div>
      </div>
    </section>
    <?php endif; ?>
    <footer class="surface-steel relative overflow-hidden <?= $band ? 'mt-20' : '' ?>">
      <div class="bg-grid pointer-events-none absolute inset-0 opacity-60"></div>
      <div class="relative mx-auto grid max-w-7xl gap-10 px-4 pb-12 pt-16 sm:px-6 md:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-4">
          <img src="<?= url('/images/NG-Logo_White_Small.png') ?>" alt="<?= e($s['legalName']) ?>"<?= img_size_attrs('/images/NG-Logo_White_Small.png') ?> class="h-14 w-auto" loading="lazy"><p class="mt-4 font-display text-xl font-bold text-steel-foreground"><?= e($s['legalName']) ?></p>
          <p class="mt-5 max-w-sm text-sm leading-relaxed text-steel-foreground/70"><?= e($s['description']) ?></p>
          <div class="mt-6 flex gap-2">
            <a href="<?= e($s['phoneHref']) ?>" data-track="call_click" data-label="footer-icon" aria-label="Call" class="glass inline-flex size-10 items-center justify-center rounded-full transition-colors hover:bg-white/15"><?= icon('phone', 'size-4') ?></a>
            <a href="<?= e($s['whatsappHref']) ?>" target="_blank" rel="noreferrer" data-track="whatsapp_click" data-label="footer-icon" aria-label="WhatsApp" class="glass inline-flex size-10 items-center justify-center rounded-full transition-colors hover:bg-white/15"><?= icon('message-circle', 'size-4') ?></a>
            <a href="<?= e($s['emailHref']) ?>" data-track="email_click" data-label="footer-icon" aria-label="Email" class="glass inline-flex size-10 items-center justify-center rounded-full transition-colors hover:bg-white/15"><?= icon('mail', 'size-4') ?></a>
            <a href="<?= e($s['linkedinHref']) ?>" target="_blank" rel="noopener noreferrer" data-track="linkedin_click" data-label="footer-icon" aria-label="LinkedIn" class="glass inline-flex size-10 items-center justify-center rounded-full transition-colors hover:bg-white/15"><?= icon('linkedin', 'size-4') ?></a>
          </div>
        </div>
        <div class="lg:col-span-2">
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-highlight">Explore</p>
          <ul class="mt-5 space-y-2.5 text-sm text-steel-foreground/70">
            <?php foreach ([['/products', 'Valves &amp; Fittings'], ['/valve-automation', 'Valve Automation'], ['/services', 'Valve Services'], ['/industries', 'Industries Served'], ['/about', 'About Us'], ['/blog', 'Blog'], ['/contact', 'Request a Quote']] as [$to, $label]): ?>
            <li><a href="<?= url($to) ?>" class="transition-colors hover:text-steel-foreground"><?= $label ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="lg:col-span-3">
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-highlight">Products &amp; services</p>
          <ul class="mt-5 space-y-2.5 text-sm text-steel-foreground/70">
            <?php foreach (get_catalogue()['categories'] as $c): ?>
            <li><a href="<?= url('/products/' . rawurlencode($c['slug'])) ?>" class="transition-colors hover:text-steel-foreground"><?= e($c['name']) ?></a></li>
            <?php endforeach; ?>
            <?php foreach (services() as $sv): ?>
            <li><a href="<?= url('/' . $sv['slug']) ?>" class="transition-colors hover:text-steel-foreground"><?= e($sv['name']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="lg:col-span-3">
          <p class="text-xs font-bold uppercase tracking-[0.18em] text-highlight">Get in touch</p>
          <ul class="mt-5 space-y-4 text-sm text-steel-foreground/75">
            <li><a href="<?= e($s['phoneHref']) ?>" data-track="call_click" data-label="footer" class="inline-flex items-center gap-2.5 transition-colors hover:text-steel-foreground"><?= icon('phone', 'size-4 text-highlight') ?> <?= e($s['phone']) ?></a></li>
            <li><a href="<?= e($s['whatsappHref']) ?>" target="_blank" rel="noreferrer" data-track="whatsapp_click" data-label="footer" class="inline-flex items-center gap-2.5 transition-colors hover:text-steel-foreground"><?= icon('message-circle', 'size-4 text-highlight') ?> WhatsApp</a></li>
            <li><a href="<?= e($s['emailHref']) ?>" data-track="email_click" data-label="footer" class="inline-flex items-center gap-2.5 transition-colors hover:text-steel-foreground"><?= icon('mail', 'size-4 text-highlight') ?> <?= e($s['email']) ?></a></li>
            <li><a href="<?= e($s['linkedinHref']) ?>" target="_blank" rel="noopener noreferrer" data-track="linkedin_click" data-label="footer" class="inline-flex items-center gap-2.5 transition-colors hover:text-steel-foreground"><?= icon('linkedin', 'size-4 text-highlight') ?> LinkedIn</a></li>
            <li class="flex items-start gap-2.5"><?= icon('map-pin', 'mt-0.5 size-4 shrink-0 text-highlight') ?> <span><?= e($s['address']) ?></span></li>
          </ul>
        </div>
      </div>
      <div class="relative border-t border-steel-foreground/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-steel-foreground/55 sm:flex-row sm:items-center sm:justify-between sm:px-6">
          <p>&copy; <?= date('Y') ?> <?= e($s['legalName']) ?>. All rights reserved.</p>
          <p>Designed &amp; Developed by <a href="https://maitreyiinfotech.com/" target="_blank" rel="noopener" class="transition-colors hover:text-steel-foreground">Maitreyi Infotech</a></p>
          <a href="<?= url('/admin') ?>" data-no-ajax class="transition-colors hover:text-steel-foreground">Team dashboard</a>
        </div>
      </div>
    </footer>
    <?php return ob_get_clean();
}

/** Site-wide structured data: the business (Organization + LocalBusiness) and the WebSite. */
function site_schema(): array
{
    $s = site();
    $seo = cfg('seo', []);
    $base = $s['url'];
    $org = [
        '@context' => 'https://schema.org', '@type' => ['Organization', 'LocalBusiness'], '@id' => $base . '/#organization',
        'name' => $s['legalName'], 'alternateName' => $s['name'], 'url' => $base . '/', 'logo' => abs_url($s['logo']),
        'image' => abs_url($seo['default_og_image'] ?? $s['logo']), 'description' => $s['description'],
        'foundingDate' => (string) $s['foundedYear'], 'email' => $s['email'], 'telephone' => $s['phone'],
        'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $seo['street_address'] ?? null, 'addressLocality' => $s['city'],
            'addressRegion' => $s['state'], 'postalCode' => $seo['postal_code'] ?? null, 'addressCountry' => 'IN']),
        'areaServed' => $seo['area_served'] ?? 'Worldwide',
        'contactPoint' => [['@type' => 'ContactPoint', 'telephone' => $s['phone'], 'email' => $s['email'], 'contactType' => 'sales', 'availableLanguage' => ['English', 'Hindi', 'Gujarati']]],
    ];
    if (!empty($seo['geo']['lat']) && !empty($seo['geo']['lng'])) {
        $org['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $seo['geo']['lat'], 'longitude' => $seo['geo']['lng']];
    }
    if (!empty($seo['opening_hours'])) {
        $org['openingHours'] = array_values($seo['opening_hours']);
    }
    $sameAs = array_values(array_filter(array_unique([$s['linkedinHref'], ...($seo['same_as'] ?? [])]), fn($u) => is_string($u) && preg_match('#^https://#', $u)));
    if ($sameAs) {
        $org['sameAs'] = $sameAs;
    }
    $website = ['@context' => 'https://schema.org', '@type' => 'WebSite', '@id' => $base . '/#website', 'url' => $base . '/', 'name' => $s['name'],
        'alternateName' => $s['legalName'], 'inLanguage' => 'en', 'publisher' => ['@id' => $base . '/#organization']];
    return [$org, $website];
}

function render_head(array $head): string
{
    $s = site();
    $title = $head['title'] ?? ($s['name'] . ' — ' . $s['tagline']);
    $desc = $head['description'] ?? $s['description'];
    $out = '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    $out .= '<title>' . e($title) . '</title>';
    $out .= '<meta name="description" content="' . e($desc) . '">';
    $out .= '<meta name="author" content="' . e($s['legalName']) . '">';
    $out .= '<meta name="robots" content="' . e($head['robots'] ?? 'index, follow') . '">';
    if (!empty($head['keywords'])) {
        $out .= '<meta name="keywords" content="' . e($head['keywords']) . '">';
    }
    $seo = cfg('seo', []);
    $og = ['og:site_name' => $s['name'], 'og:type' => 'website', 'twitter:card' => 'summary_large_image'] + ($head['og'] ?? []);
    $og['og:title'] ??= $title;
    $og['og:description'] ??= $desc;
    if (!empty($head['canonical'])) {
        $og['og:url'] ??= $head['canonical'];
    }
    if (empty($og['og:image']) && ($img = abs_url($seo['default_og_image'] ?? null))) {
        $og['og:image'] = $img;
        $og['og:image:alt'] = $seo['default_og_image_alt'] ?? $s['name'];
    }
    $og['og:image:alt'] ??= isset($og['og:image']) ? $og['og:title'] : null;
    $og['twitter:title'] ??= $og['og:title'];
    $og['twitter:description'] ??= $og['og:description'];
    if (!empty($og['og:image'])) {
        $og['twitter:image'] ??= $og['og:image'];
    }
    foreach ($og as $k => $v) {
        if ($v === null || $v === '') {
            continue;
        }
        $out .= '<meta ' . (preg_match('/^(og|article):/', $k) ? 'property' : 'name') . '="' . e($k) . '" content="' . e($v) . '">';
    }
    if (!empty($head['canonical'])) {
        $out .= '<link rel="canonical" href="' . e($head['canonical']) . '">';
    }
    $settings = get_public_settings();
    if (!empty($settings['google_site_verification'])) {
        $out .= '<meta name="google-site-verification" content="' . e($settings['google_site_verification']) . '">';
    }
    if (!empty($settings['bing_site_verification'])) {
        $out .= '<meta name="msvalidate.01" content="' . e($settings['bing_site_verification']) . '">';
    }
    foreach (array_merge(site_schema(), $head['jsonld'] ?? []) as $schema) {
        $out .= '<script type="application/ld+json">' . str_replace('</', '<\/', json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '</script>';
    }
    return $out;
}

function render_layout(array $head, string $content, ?int $status = null): void
{
    $base = $head;
    $head = apply_seo($head, get_page_seo(request_path()));
    if (seo_capturing()) {
        throw new SeoCapture(['head' => $head, 'base' => $base, 'status' => $status ?? 200]);
    }
    if ($status) {
        http_response_code($status);
    }
    $settings = get_public_settings();
    $js = [
        'base' => base_path(),
        'consentRequired' => !empty($settings['cookie_consent_enabled']),
        'ga' => !empty($settings['ga_enabled']) ? ($settings['ga_measurement_id'] ?? null) : null,
        'clarity' => !empty($settings['clarity_enabled']) ? ($settings['clarity_project_id'] ?? null) : null,
        'gtm' => !empty($settings['gtm_enabled']) ? ($settings['gtm_container_id'] ?? null) : null,
        'recaptchaKey' => !empty($settings['recaptcha_enabled']) ? ($settings['recaptcha_site_key'] ?? null) : null,
    ];
    $v = @filemtime(__DIR__ . '/../assets/css/app.css') ?: 1;
    ?><!DOCTYPE html>
<html lang="en">
<head>
<?= render_head($head) ?>

<link rel="icon" href="<?= url('/favicon.ico') ?>" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="<?= url('/images/favicon-32x32.png') ?>"><link rel="icon" type="image/png" sizes="192x192" href="<?= url('/images/icon-192.png') ?>"><link rel="apple-touch-icon" href="<?= url('/images/apple-touch-icon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@500;600;700;800&amp;family=Barlow:wght@400;500;600;700&amp;display=swap">
<link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>?v=<?= $v ?>">
</head>
<body>
<div id="app" class="flex min-h-screen flex-col">
<?= site_header() ?>
<main class="flex-1"><?= $content ?></main>
<?= site_footer() ?>
</div>
<div id="cookie-consent" class="fixed inset-x-0 bottom-0 z-50 hidden border-t border-border bg-card px-6 py-5 shadow-panel">
  <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4">
    <p class="max-w-2xl text-sm">We use optional analytics cookies to understand visits and improve our website.</p>
    <div class="flex gap-2">
      <button type="button" data-consent="declined" class="<?= BTN_BASE ?> border border-input bg-background shadow-sm hover:bg-accent hover:text-accent-foreground h-9 px-4 py-2">Decline</button>
      <button type="button" data-consent="accepted" class="<?= BTN_BASE ?> bg-primary text-primary-foreground shadow hover:bg-primary/90 h-9 px-4 py-2">Accept analytics</button>
    </div>
  </div>
</div>
<script>window.NG = <?= json_encode($js, JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= url('/assets/js/app.js') ?>?v=<?= @filemtime(__DIR__ . '/../assets/js/app.js') ?: 1 ?>" defer></script>
</body>
</html>
<?php
}

/* ---------- Layout building blocks (SiteLayout.tsx) ---------- */

function page_header(string $eyebrow, string $title, string $intro, ?string $crumb = null): string
{
    $path = request_path();
    $trail = $path !== '/' ? breadcrumb_nav([['Home', '/'], [$crumb ?? $eyebrow, null]], 'dark') : '';
    return '<section class="surface-steel relative isolate overflow-hidden">'
        . '<div class="bg-grid absolute inset-0 -z-10"></div><div class="glow-primary absolute -right-32 -top-40 -z-10 size-[34rem]"></div><div class="glow-amber absolute -bottom-40 left-1/4 -z-10 size-96 opacity-60"></div>'
        . $trail
        . '<div class="mx-auto max-w-7xl px-4 pb-20 pt-10 sm:px-6 lg:pb-24 lg:pt-14">'
        . '<p class="eyebrow-dark" data-reveal>' . e($eyebrow) . '</p>'
        . '<h1 class="mt-5 max-w-4xl text-4xl leading-[1.08] sm:text-5xl lg:text-6xl" data-reveal>' . e($title) . '</h1>'
        . '<p class="mt-6 max-w-2xl text-base leading-relaxed text-steel-foreground/70 lg:text-lg" data-reveal>' . e($intro) . '</p></div></section>';
}

function section(string $inner, string $class = ''): string
{
    return '<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-24 ' . $class . '" data-reveal>' . $inner . '</section>';
}

function contact_strip(string $source): string
{
    $s = site();
    ob_start(); ?>
    <div class="grid gap-3 sm:grid-cols-2">
      <a href="<?= e($s['phoneHref']) ?>" data-track="call_click" data-label="<?= e($source) ?>" class="card-modern flex items-center gap-3 p-4">
        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10"><?= icon('phone', 'h-5 w-5 text-primary') ?></span>
        <span><span class="block text-xs uppercase tracking-wider text-muted-foreground">Call</span><span class="block text-sm font-semibold"><?= e($s['phone']) ?></span></span>
      </a>
      <a href="<?= e($s['whatsappHref']) ?>" target="_blank" rel="noreferrer" data-track="whatsapp_click" data-label="<?= e($source) ?>" class="card-modern flex items-center gap-3 p-4">
        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-success/10"><?= icon('message-circle', 'h-5 w-5 text-success') ?></span>
        <span><span class="block text-xs uppercase tracking-wider text-muted-foreground">WhatsApp</span><span class="block text-sm font-semibold">Chat with sales</span></span>
      </a>
      <a href="<?= e($s['emailHref']) ?>" data-track="email_click" data-label="<?= e($source) ?>" class="card-modern flex min-w-0 items-center gap-3 p-4 sm:col-span-2">
        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-highlight/15"><?= icon('mail', 'h-5 w-5 text-highlight') ?></span>
        <span class="min-w-0"><span class="block text-xs uppercase tracking-wider text-muted-foreground">Email</span><span class="block text-sm font-semibold break-all"><?= e($s['email']) ?></span></span>
      </a>
      <?php if ($source === 'contact'): ?>
      <a href="<?= e($s['linkedinHref']) ?>" target="_blank" rel="noopener noreferrer" data-track="linkedin_click" data-label="contact" class="card-modern flex items-center gap-3 p-4 sm:col-span-2">
        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10"><?= icon('linkedin', 'h-5 w-5 text-primary') ?></span>
        <span><span class="block text-xs uppercase tracking-wider text-muted-foreground">LinkedIn</span><span class="block text-sm font-semibold">Follow <?= e($s['name']) ?></span></span>
      </a>
      <?php endif; ?>
    </div>
    <?php return ob_get_clean();
}

function lead_form(string $sourcePage, ?string $productName = null): string
{
    $interests = ['Industrial valves', 'Pipe & tubing fittings', 'Valve automation', 'Spares & servicing', 'Other'];
    $options = ($productName && !in_array($productName, $interests, true)) ? array_merge([$productName], $interests) : $interests;
    $selected = $productName ?? $interests[0];
    $field = 'mt-1.5 w-full border text-sm';
    ob_start(); ?>
    <div data-lead-wrap>
      <div data-lead-done class="hidden rounded-3xl border border-success/40 bg-card p-10 text-center shadow-lift">
        <h3 class="text-xl">Thank you — enquiry received</h3>
        <p class="mt-3 text-sm text-muted-foreground">An application engineer will review your requirement and reply within one working day.</p>
        <button type="button" data-lead-again class="mt-6 rounded-sm border border-input px-4 py-2 text-sm font-medium transition-colors hover:bg-accent">Send another enquiry</button>
      </div>
      <form data-lead-form action="<?= url('/enquiry') ?>" method="post" class="relative rounded-3xl border border-border bg-card p-6 shadow-lift sm:p-9">
        <input type="hidden" name="source_page" value="<?= e($sourcePage) ?>">
        <p class="eyebrow">Free quotation</p>
        <h3 class="mt-4 text-2xl">Request a quotation</h3>
        <p class="mt-2 text-sm text-muted-foreground">Share your specification — size, class, media and quantity — and we will revert with availability and pricing.</p>
        <p data-lead-error class="mt-4 hidden rounded-sm border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive"></p>
        <div class="mt-6 grid gap-4 sm:grid-cols-2">
          <label class="block text-sm font-medium">Name*<input name="name" required maxlength="100" autocomplete="name" class="<?= $field ?>"></label>
          <label class="block text-sm font-medium">Company<input name="company" maxlength="500" autocomplete="organization" class="<?= $field ?>"></label>
          <label class="block text-sm font-medium">Phone*<input name="phone" required minlength="5" maxlength="40" type="tel" autocomplete="tel" class="<?= $field ?>"></label>
          <label class="block text-sm font-medium">Email<input name="email" type="email" maxlength="255" autocomplete="email" class="<?= $field ?>"></label>
          <label class="block text-sm font-medium sm:col-span-2">Requirement
            <select name="product_interest" class="<?= $field ?>">
              <?php foreach ($options as $o): ?><option value="<?= e($o) ?>"<?= $o === $selected ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="block text-sm font-medium sm:col-span-2">Specification / message
            <textarea name="message" rows="4" maxlength="10000" placeholder="e.g. 6 inch ball valve, Class 300, SS316, flanged, qty 12" class="<?= $field ?>"></textarea>
          </label>
        </div>
        <label class="hidden" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
        <input type="hidden" name="referrer" value="">
        <input type="hidden" name="utm_source" value=""><input type="hidden" name="utm_medium" value=""><input type="hidden" name="utm_campaign" value="">
        <div data-recaptcha class="mt-4 overflow-x-auto"></div>
        <button type="submit" class="mt-7 h-12 w-full rounded-full bg-primary px-5 text-sm font-semibold text-primary-foreground shadow-glow transition-all hover:-translate-y-0.5 hover:bg-primary/90 disabled:opacity-60">Send enquiry</button>
        <p class="mt-3 text-center text-xs text-muted-foreground">We reply within one working day. Your details are never shared.</p>
      </form>
    </div>
    <?php return ob_get_clean();
}

function breadcrumb_chevron(): string
{
    return icon('chevron-right', 'size-3');
}
