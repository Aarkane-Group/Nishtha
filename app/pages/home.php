<?php
function page_home(): void
{
$s = site();
$web = get_website_content();
$home = $web['home'] ?? [];
$cat = get_catalogue();
$title = "Industrial Valve Manufacturer & Supplier | {$s['name']}";
$description = 'Manufacturer and supplier of industrial valves, fittings and valve automation packages. Ball, gate, globe, check & butterfly valves for projects worldwide.';

$defaults = [
    ['image' => '/images/12.jpg', 'eyebrow' => 'Valves · Fittings · Automation', 'title' => 'Industrial flow control, engineered around your process', 'text' => 'Reliable valve selection, project supply and documentation for demanding process industries.'],
    ['image' => '/images/5.jpg', 'eyebrow' => 'In-house automation', 'title' => 'Complete actuated valve packages, assembled and tested', 'text' => 'Pneumatic and electric actuator sizing, mounting, accessories and functional testing from one team.'],
    ['image' => '/images/Nishtha-Engg-12-scaled.jpg', 'eyebrow' => 'Project & maintenance supply', 'title' => 'Responsive support from enquiry to commissioning', 'text' => 'Genuine products, clear delivery commitments and practical application support for projects worldwide.'],
];
$slides = !empty($web['slides']) && is_array($web['slides']) ? $web['slides'] : $defaults;
$head = page_head($title, $description, '/', null, $slides[0]['image'] ?? null);

$capabilities = [
    ['package-check', 'Industrial valves', 'Ball, gate, globe, check, butterfly and control valves in carbon steel, stainless steel and exotic alloys, from ½ inch to large bore.'],
    ['wrench', 'Pipe & tubing fittings', 'Instrumentation tube fittings, compression fittings, forged and butt-weld fittings, manifolds and needle valves for process lines.'],
    ['gauge', 'Application engineering', 'Material and trim selection against media, pressure class and temperature, with datasheets and dimensional drawings on request.'],
    ['shield-check', 'Quality documentation', 'Test certificates, MTCs, hydro and seat-leakage reports, and third-party inspection support for project supplies.'],
    ['circle-check', 'Spares & after-sales', 'Repair kits, seat and seal replacement, actuator overhaul and retrofit of existing manual valves to automated operation.'],
    ['globe', 'Worldwide project supply', 'Export packing, documentation and delivery coordination for EPC contractors and plant owners in every region.'],
];

// Category cards: own image, else the first product image in that category.
$catImage = function (array $c) use ($cat): ?string {
    if (!empty($c['image_url'])) {
        return $c['image_url'];
    }
    foreach ($cat['types'] as $t) {
        if ($t['category_id'] === $c['id'] && !empty($t['image_url'])) {
            return $t['image_url'];
        }
    }
    return null;
};
$typeCount = count($cat['types']);
$stats = [
    [(string) count($cat['categories']), 'Valve categories'],
    [$typeCount . '+', 'Product types'],
    [(string) $s['foundedYear'], 'Supplying since'],
    ['In-house', 'Automation & testing'],
];
$industries = ['Oil & gas', 'Refineries', 'Petrochemical', 'Chemical', 'Power & steam', 'Water & effluent', 'Pharmaceutical', 'OEM skids'];
$steps = [
    ['01', 'Share your requirement', 'Send a datasheet, BOM or line specification: size, class, media and quantity.'],
    ['02', 'Engineered selection', 'We match valve design, materials, trim and automation to your process conditions.'],
    ['03', 'Build, test & document', 'Assembly, pressure and functional testing, certificates and inspection records.'],
    ['04', 'Deliver & support', 'Packed and shipped to site, with commissioning help and spares when you need them.'],
];

ob_start(); ?>
<section class="surface-steel relative isolate overflow-hidden" aria-label="Featured services" data-hero>
  <?php foreach ($slides as $i => $slide): ?>
  <?= img_tag($slide['image'], !empty($slide['alt']) ? $slide['alt'] : ($slide['title'] . ' — ' . $s['legalName']), 'absolute inset-0 -z-20 h-full w-full object-cover transition-opacity duration-1000 motion-reduce:transition-none ' . ($i === 0 ? 'opacity-100 animate-ken' : 'opacity-0'), $i > 0, ' data-hero-img' . ($i === 0 ? ' fetchpriority="high"' : '')) ?>
  <?php endforeach; ?>
  <div class="hero-overlay absolute inset-0 -z-10"></div>
  <div class="bg-grid absolute inset-0 -z-10 opacity-60"></div>
  <div class="glow-primary absolute -left-40 top-1/3 -z-10 size-[36rem] opacity-70"></div>

  <div class="mx-auto max-w-7xl px-4 pb-10 pt-20 sm:px-6 lg:pb-14 lg:pt-28">
    <div class="max-w-3xl">
      <?php /* One fixed H1 for search engines; the large headline below rotates with the slides, so it is not a heading. */ ?>
      <h1 class="eyebrow-dark">Industrial Valve Manufacturer &amp; Supplier</h1>
      <p data-hero-title class="mt-6 font-display text-4xl font-bold leading-[1.05] text-steel-foreground sm:text-6xl lg:text-7xl" style="letter-spacing:-0.035em;text-wrap:balance"><?= e($slides[0]['title']) ?></p>
      <p data-hero-text class="mt-7 max-w-2xl text-lg leading-relaxed text-steel-foreground/75 lg:text-xl"><?= e($slides[0]['text']) ?></p>
      <div class="mt-10 flex flex-wrap gap-3">
        <a href="<?= url('/contact') ?>" class="<?= BTN_PRIMARY_LG ?>">Request a quotation <?= icon('arrow-right') ?></a>
        <a href="<?= url('/products') ?>" class="<?= BTN_OUTLINE_HERO_LG ?>">Explore products</a>
      </div>
    </div>

    <div class="mt-14 flex items-center justify-between gap-4">
      <div class="flex gap-2">
        <?php foreach ($slides as $i => $slide): ?><button type="button" data-hero-dot="<?= $i ?>" aria-label="Show slide <?= $i + 1 ?>" class="h-1.5 rounded-full transition-all <?= $i === 0 ? 'w-10 bg-highlight' : 'w-5 bg-steel-foreground/50' ?>"></button><?php endforeach; ?>
      </div>
      <div class="flex gap-2">
        <button type="button" data-hero-prev aria-label="Previous slide" class="glass inline-flex size-11 items-center justify-center rounded-full text-steel-foreground transition-colors hover:bg-white/20"><?= icon('chevron-left', 'size-5') ?></button>
        <button type="button" data-hero-next aria-label="Next slide" class="glass inline-flex size-11 items-center justify-center rounded-full text-steel-foreground transition-colors hover:bg-white/20"><?= icon('chevron-right', 'size-5') ?></button>
      </div>
    </div>

    <dl class="glass mt-8 grid grid-cols-2 divide-white/10 overflow-hidden rounded-3xl lg:grid-cols-4 lg:divide-x">
      <?php foreach ($stats as [$k, $v]): ?>
      <div class="px-6 py-6 sm:px-8">
        <dt class="text-xs font-medium uppercase tracking-[0.14em] text-steel-foreground/60"><?= e($v) ?></dt>
        <dd class="mt-2 font-display text-3xl font-bold text-steel-foreground sm:text-4xl"><?= e($k) ?></dd>
      </div>
      <?php endforeach; ?>
    </dl>
  </div>
  <script type="application/json" data-hero-slides><?= json_encode(array_map(fn($x) => ['eyebrow' => $x['eyebrow'], 'title' => $x['title'], 'text' => $x['text']], $slides), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</section>

<div class="border-b border-border bg-card">
  <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-8 gap-y-3 px-4 py-6 sm:px-6">
    <p class="text-xs font-bold uppercase tracking-[0.16em] text-muted-foreground">Industries we serve</p>
    <ul class="flex flex-wrap gap-2">
      <?php foreach ($industries as $ind): ?><li><a href="<?= url('/industries') ?>" class="inline-flex rounded-full border border-border bg-background px-3.5 py-1.5 text-sm font-medium text-foreground/80 transition-colors hover:border-primary hover:text-primary"><?= e($ind) ?></a></li><?php endforeach; ?>
    </ul>
  </div>
</div>

<?= section(
    '<div class="flex flex-wrap items-end justify-between gap-6"><div class="max-w-2xl"><p class="eyebrow">Product range</p><h2 class="mt-5 text-3xl leading-tight sm:text-4xl lg:text-5xl">' . e($home['range_title'] ?? '' ?: 'Explore our valve range') . '</h2><p class="mt-4 text-lg text-muted-foreground">' . e($home['range_text'] ?? '' ?: 'Application-matched isolation, control and non-return valves for industrial duty.') . '</p></div>'
    . '<a href="' . url('/products') . '" class="' . BTN_OUTLINE_LG . '">View all products ' . icon('arrow-right') . '</a></div>'
    . '<div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">'
    . implode('', array_map(fn($c) => '<a href="' . url('/products/' . rawurlencode($c['slug'])) . '" class="card-modern group flex flex-col overflow-hidden">'
        . '<div class="img-stage relative aspect-[4/3] overflow-hidden">' . ($catImage($c) ? img_tag($catImage($c), $c['name'], 'zoom h-full w-full object-contain p-6') : '')
        . '<span class="absolute right-4 top-4 inline-flex size-9 items-center justify-center rounded-full bg-card text-foreground shadow-panel transition-colors group-hover:bg-primary group-hover:text-primary-foreground">' . icon('arrow-up-right', 'size-4') . '</span></div>'
        . '<div class="flex flex-1 flex-col p-6"><h3 class="text-lg group-hover:text-primary">' . e($c['name']) . '</h3><p class="mt-2 text-sm leading-relaxed text-muted-foreground">' . e($c['short_description'] ?? '') . '</p></div></a>', array_slice($cat['categories'], 0, 8)))
    . '</div>'
) ?>

<section class="relative bg-muted/50">
  <div class="bg-dots pointer-events-none absolute inset-0 opacity-60"></div>
  <?= section(
    '<div class="max-w-2xl"><p class="eyebrow">Capabilities</p><h2 class="mt-5 text-3xl leading-tight sm:text-4xl lg:text-5xl">' . e($home['support_title'] ?? '' ?: 'What we supply and support') . '</h2><p class="mt-4 text-lg text-muted-foreground">' . e($home['support_text'] ?? '' ?: 'One accountable partner for flow control — product selection, automation assembly, documentation and after-sales support.') . '</p></div>'
    . '<div class="mt-12 grid gap-5 lg:grid-cols-3">'
    . '<a href="' . url('/valve-automation') . '" class="card-modern group relative isolate flex min-h-[26rem] flex-col justify-end overflow-hidden p-8 text-steel-foreground lg:row-span-3">'
    . img_tag('/images/valve-automation.jpg', 'Pneumatic actuator mounted on a butterfly valve, assembled in-house', 'zoom absolute inset-0 -z-10 h-full w-full object-cover')
    . '<div class="absolute inset-0 -z-10 bg-gradient-to-t from-steel via-steel/70 to-transparent"></div>'
    . '<p class="eyebrow-dark w-fit">Valve automation house</p><h3 class="mt-4 text-2xl sm:text-3xl">Actuated valve packages, assembled and tested in-house</h3>'
    . '<p class="mt-3 text-sm leading-relaxed text-steel-foreground/75">Pneumatic and electric actuator sizing, mounting, limit switches, solenoid valves and positioners, with functional testing before dispatch.</p>'
    . '<span class="mt-6 inline-flex items-center gap-2 text-sm font-semibold text-highlight">Discover automation ' . icon('arrow-right', 'size-4 transition-transform group-hover:translate-x-1') . '</span></a>'
    . '<div class="grid gap-5 sm:grid-cols-2 lg:col-span-2 lg:row-span-3">'
    . implode('', array_map(fn($c) => '<article class="card-modern p-6"><span class="inline-flex size-12 items-center justify-center rounded-2xl bg-gradient-to-br from-primary to-primary/70 text-primary-foreground shadow-glow">' . icon($c[0], 'size-5') . '</span><h3 class="mt-5 text-lg">' . e($c[1]) . '</h3><p class="mt-2 text-sm leading-relaxed text-muted-foreground">' . e($c[2]) . '</p></article>', $capabilities))
    . '</div></div>'
  ) ?>
</section>

<?= section(
    '<div class="mx-auto max-w-2xl text-center"><p class="eyebrow">How we work</p><h2 class="mt-5 text-3xl leading-tight sm:text-4xl lg:text-5xl">From enquiry to commissioning</h2><p class="mt-4 text-lg text-muted-foreground">A clear, documented process, whether you need one replacement valve or a full project package.</p></div>'
    . '<ol class="relative mt-14 grid gap-6 md:grid-cols-2 lg:grid-cols-4">'
    . '<div class="absolute left-0 right-0 top-7 hidden h-px bg-gradient-to-r from-transparent via-border to-transparent lg:block" aria-hidden="true"></div>'
    . implode('', array_map(fn($x) => '<li class="relative"><span class="relative z-10 inline-flex size-14 items-center justify-center rounded-2xl border border-border bg-card font-display text-lg font-bold text-primary shadow-panel">' . $x[0] . '</span><h3 class="mt-5 text-lg">' . e($x[1]) . '</h3><p class="mt-2 text-sm leading-relaxed text-muted-foreground">' . e($x[2]) . '</p></li>', $steps))
    . '</ol>'
) ?>

<?php
$points = ['Quotations typically within one working day', 'Manufactured and tested products, supplied with full test certificates', 'Retrofit and automation of existing manual valves'];
echo '<section class="relative overflow-hidden bg-muted/50"><div class="bg-dots pointer-events-none absolute inset-0 opacity-50"></div><div class="relative">' . section(
    '<div class="grid items-start gap-12 lg:grid-cols-2 lg:gap-16"><div><p class="eyebrow">Talk to us</p><h2 class="mt-5 text-3xl leading-tight sm:text-4xl lg:text-5xl">' . e($home['contact_title'] ?? '' ?: 'Talk to an application engineer') . '</h2>'
    . '<p class="mt-5 text-lg text-muted-foreground">' . e($home['contact_text'] ?? '' ?: 'Send us your line specification and we will come back with the right valve, actuator and accessory package — including delivery schedule and documentation.') . '</p>'
    . '<ul class="mt-8 space-y-4">' . implode('', array_map(fn($p) => '<li class="flex items-start gap-3 text-foreground/85"><span class="mt-0.5 inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-success/15">' . icon('check', 'size-3.5 text-success') . '</span>' . e($p) . '</li>', $points)) . '</ul>'
    . '<div class="mt-10">' . contact_strip('home') . '</div></div>'
    . lead_form('home') . '</div>'
) . '</div></section>';
$content = ob_get_clean();
render_layout($head, $content);
}
