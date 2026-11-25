<?php
/** /services — value-added services that accompany valve and project supply. */

function value_added_services(): array
{
    return [
        [
            'id' => 'valve-automation-integration', 'no' => '01', 'name' => 'Valve Automation & Integration',
            'image' => '/images/valve-automation.jpg', 'alt' => 'Pneumatic actuator mounted on a butterfly valve, assembled for automated operation',
            'intro' => 'We turn manual valves into complete, ready-to-install automated packages for isolation, control and emergency shutdown duty. Every assembly is built to your datasheets and control philosophy, so it fits mechanically and talks to your plant control and safety systems from day one.',
            'scope' => [
                'Valve assembly with pneumatic, hydraulic and electric actuators or gearboxes',
                'On-off and modulating automation packages',
                'Control valves with smart positioners (HART and Foundation Fieldbus)',
                'Emergency shutdown (ESD) valves with partial stroke testing (PST)',
                'Fitting of solenoid valves, limit switch boxes and positioners',
                'Design and fabrication of mounting brackets and couplings',
                'Assembly and set-up of control panels and enclosures',
            ],
            'note' => 'Each package is supplied with wiring details, settings and test records.',
        ],
        [
            'id' => 'testing-validation', 'no' => '02', 'name' => 'Testing & Validation',
            'image' => '/images/hero-valves.jpg', 'alt' => 'Large-bore flanged industrial valves lined up for inspection and testing',
            'intro' => 'Every valve is checked before it leaves us. Tests are planned against your project specification, client requirements and the applicable international standards, so functional, mechanical and material requirements are confirmed before the valve reaches site.',
            'scope' => [
                'Hydrostatic shell and seat pressure testing',
                'Positive material identification (PMI) of body, trim and bolting',
                'Functional open/close and stroke testing of manual and actuated valves',
                'Pre-dispatch inspection and verification, including third-party witness',
                'Test certificates, inspection reports and complete documentation',
            ],
            'note' => 'Test scope follows your inspection and test plan (ITP) and approved procedures.',
        ],
        [
            'id' => 'valve-modification-machining', 'no' => '03', 'name' => 'Valve Modification & Machining',
            'image' => '/images/gallery3-1.png', 'alt' => 'Technician carrying out fabrication and machining work in the workshop',
            'intro' => 'When a standard valve does not quite fit the application, we modify it. Changes are made for service conditions, installation and dimensional compliance, with full traceability, inspection and documentation of every alteration.',
            'scope' => [
                'Trim changes and end-connection modifications',
                'Stem extensions for cryogenic, buried and elevated installations',
                'Fabrication of pup pieces and nipples',
                'Changes of packing and gasket material to suit the media',
                'Custom machining for face-to-face and dimensional compliance',
                'Fitting of stainless steel tag plates',
            ],
            'note' => 'Modified valves are re-tested before dispatch.',
        ],
        [
            'id' => 'surface-preparation-blasting', 'no' => '04', 'name' => 'Surface Preparation & Blasting',
            'image' => '/images/gallery5-1.png', 'alt' => 'Technician preparing steel surfaces in a fabrication bay before coating',
            'intro' => 'A coating only lasts as long as the surface beneath it. We blast and prepare pipes, valves and components to the cleanliness and profile your coating system specifies.',
            'scope' => [
                'Abrasive blasting of pipes, valves and components',
                'Removal of mill scale, rust, oil, grease and other contaminants',
                'Surface profile preparation for the specified coating system',
                'Work to ISO 8501, ISO 8502 and ISO 8503',
                'Work to SSPC / NACE (AMPP) preparation grades',
                'Work to project-specific coating specifications',
            ],
            'note' => 'Surface cleanliness and profile are recorded before coating begins.',
        ],
        [
            'id' => 'coating-painting', 'no' => '05', 'name' => 'Coating & Painting Protection',
            'image' => '/images/12.jpg', 'alt' => 'Painted process pipework and valves protected with industrial coatings',
            'intro' => 'Protective coatings that resist corrosion, weather and process conditions, extending the service life of valves and pipework in demanding environments.',
            'scope' => [
                'Protective painting of valves and equipment',
                'Fusion bonded epoxy (FBE) coating',
                'Cement mortar lining, where specified',
                'Hot-dip galvanizing',
                'Industrial anti-corrosion coating systems',
            ],
            'note' => 'Coating work is supplied with inspection and compliance records, including dry film thickness readings.',
        ],
        [
            'id' => 'fast-track-shutdown-support', 'no' => '06', 'name' => 'Fast-Track & Shutdown Support',
            'image' => '/images/gallery1-1.png', 'alt' => 'Site engineer in safety gear supporting a plant maintenance shutdown',
            'intro' => 'Shutdowns, turnarounds and line-stop breakdowns run on tight windows. Our Vadodara team prioritises urgent requirements and coordinates supply so your plant is back on line on schedule.',
            'scope' => [
                'Priority handling of urgent and breakdown requirements',
                'Expediting and delivery coordination to site',
                'Short lead times supported by ready stock',
                'Planned support for maintenance shutdowns and turnarounds',
            ],
            'note' => 'Share your shutdown list early and we will plan supply around your dates.',
        ],
    ];
}

function services_faqs(): array
{
    return [
        ['Can you automate valves that are already installed in our plant?', 'Yes. Share the make, size, pressure class, operating torque or service conditions of the existing valve. We size the actuator, design the mounting bracket and coupling, and supply a complete retrofit package with solenoid, limit switches or positioner as required.'],
        ['Which tests are carried out before a valve is dispatched?', 'Typically hydrostatic shell and seat tests, functional open/close or stroke tests and visual and dimensional checks. PMI and third-party witness inspection are added when your specification or ITP requires them. Every test is recorded and certified.'],
        ['Do you supply test certificates and documentation?', 'Yes. Valves and packages ship with test certificates, material test certificates (MTCs), inspection reports and, for automated valves, wiring and setting details, so they are ready for your quality and handover records.'],
        ['What surface preparation and coating standards do you follow?', 'Surface preparation is carried out to ISO 8501, 8502 and 8503 and SSPC / NACE grades, and coatings follow your project coating specification. Cleanliness, profile and dry film thickness are recorded for each job.'],
        ['Can you support an urgent shutdown or breakdown?', 'Yes. Urgent and shutdown requirements are prioritised, ready stock shortens lead times, and we coordinate delivery to your site. Sending your shutdown list early helps us plan.'],
        ['Which industries do you serve?', 'Oil and gas, refineries, petrochemical and chemical plants, power and steam, water and effluent treatment, pharmaceuticals and OEM skid builders across India.'],
    ];
}

function page_services(): void
{
    $s = site();
    $list = value_added_services();
    $faqs = services_faqs();
    $head = page_head(
        "Valve Automation, Testing & Coating | {$s['name']}",
        'Valve automation, pressure testing, PMI, modification, blasting, coating and shutdown support from Nishtha Engineering Services, Vadodara.',
        '/services',
        'Services',
        '/images/valve-automation.jpg'
    );
    $org = ['@id' => $s['url'] . '/#organization'];
    $head['jsonld'][] = [
        '@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Value-added valve services',
        'itemListElement' => array_map(fn($sv, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'item' => [
            '@type' => 'Service', 'name' => $sv['name'], 'description' => $sv['intro'], 'url' => $s['url'] . '/services#' . $sv['id'],
            'image' => abs_url($sv['image']), 'provider' => $org, 'areaServed' => ['@type' => 'Country', 'name' => 'India'],
        ]], $list, array_keys($list)),
    ];
    $head['jsonld'][] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)];

    $chips = implode('', array_map(fn($sv) => '<li><a href="#' . $sv['id'] . '" class="inline-flex items-center gap-2 rounded-sm border border-border bg-card px-3 py-2 text-sm font-medium transition-colors hover:border-primary hover:text-primary"><span class="font-display text-xs font-bold text-primary">' . $sv['no'] . '</span>' . e($sv['name']) . '</a></li>', $list));

    $blocks = '';
    foreach ($list as $i => $sv) {
        $scope = implode('', array_map(fn($p) => '<li class="flex gap-3 border-b border-border py-3 text-sm">' . icon('check', 'size-5 shrink-0 text-primary') . '<span>' . e($p) . '</span></li>', $sv['scope']));
        $img = '<div class="' . ($i % 2 ? 'lg:order-2' : '') . '">' . img_tag($sv['image'], $sv['alt'], 'aspect-[4/3] w-full rounded-md border border-border object-cover shadow-panel', $i > 0) . '</div>';
        $text = '<div><p class="font-display text-sm font-bold text-primary">' . $sv['no'] . '</p><h2 class="mt-2 text-2xl sm:text-3xl">' . e($sv['name']) . '</h2>'
            . '<p class="mt-4 leading-relaxed text-muted-foreground">' . e($sv['intro']) . '</p>'
            . '<h3 class="mt-7 text-base">Scope of work</h3><ul class="mt-2">' . $scope . '</ul>'
            . '<p class="mt-5 text-sm font-medium">' . e($sv['note']) . '</p></div>';
        $blocks .= '<section id="' . $sv['id'] . '" class="scroll-mt-24 ' . ($i % 2 ? 'bg-muted/50' : '') . '"><div class="mx-auto grid max-w-7xl items-start gap-10 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:gap-16 lg:py-20">' . $img . $text . '</div></section>';
    }

    $steps = [
        ['01', 'Requirement review', 'We study your datasheets, specifications, control philosophy and site conditions, and confirm the scope.'],
        ['02', 'Planning & approval', 'Drawings, procedures and the inspection and test plan are shared for your approval before work starts.'],
        ['03', 'Execution & inspection', 'Assembly, modification, testing or coating is carried out with stage inspection and full traceability.'],
        ['04', 'Documentation & dispatch', 'Final inspection, certificates and reports, then packing and delivery coordinated to your site.'],
    ];
    $stepsHtml = implode('', array_map(fn($x) => '<li class="rounded-md border border-border bg-card p-6 shadow-panel"><span class="font-display text-sm font-bold text-primary">' . $x[0] . '</span><h3 class="mt-3 text-lg">' . e($x[1]) . '</h3><p class="mt-2 text-sm leading-relaxed text-muted-foreground">' . e($x[2]) . '</p></li>', $steps));

    $why = [
        ['shield-check', 'One accountable partner', 'Valves, automation, testing and coating from a single team, so nothing falls between suppliers.'],
        ['gauge', 'Built to your specification', 'Work follows your datasheets, ITP and coating specification, not a generic catalogue.'],
        ['package-check', 'Documented and traceable', 'Certificates, test reports and inspection records for every valve and package.'],
        ['wrench', 'Responsive Vadodara team', 'Quick quotations, fast-track handling and practical support through commissioning.'],
    ];
    $whyHtml = implode('', array_map(fn($w) => '<article class="rounded-md border border-border bg-card p-6 shadow-panel">' . icon($w[0], 'h-6 w-6 text-primary') . '<h3 class="mt-4 text-lg">' . e($w[1]) . '</h3><p class="mt-2 text-sm leading-relaxed text-muted-foreground">' . e($w[2]) . '</p></article>', $why));

    $related = [
        ['/valve-automation', 'Valve automation house', 'Actuator sizing, accessories and in-house assembly and testing of automated valve packages.'],
        ['/fire-fighting-services', 'Fire fighting services', 'Hydrant, sprinkler, deluge and foam systems with the right valves and fittings.'],
        ['/insulation-services', 'Insulation services', 'Hot, cold and cryogenic insulation for pipelines, valves, tanks and equipment.'],
        ['/products', 'Product range', 'Ball, gate, globe, check, butterfly, plug and API 6D valves with fittings and manifolds.'],
    ];
    $relHtml = implode('', array_map(fn($r) => '<a href="' . url($r[0]) . '" class="group rounded-md border border-border bg-card p-6 shadow-panel transition-shadow hover:shadow-lift"><h3 class="text-lg group-hover:text-primary">' . e($r[1]) . '</h3><p class="mt-2 text-sm text-muted-foreground">' . e($r[2]) . '</p><span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-primary">Learn more ' . icon('arrow-right') . '</span></a>', $related));

    $content = page_header('Services', 'Value-added valve services, from automation to dispatch', 'Alongside valve and fitting supply, we automate, test, modify and protect your valves so they arrive on site ready to install, fully documented and compliant with your project specification.', 'Services')
        . section('<div class="grid gap-10 lg:grid-cols-[1fr_0.9fr] lg:gap-16"><div class="space-y-4 text-muted-foreground"><div class="h-1 w-16 section-rule rounded-full"></div>'
            . '<h2 class="text-2xl text-foreground sm:text-3xl">Ready-to-install valves for projects, maintenance and shutdowns</h2>'
            . '<p>A valve that arrives needing work on site costs time. ' . e($s['legalName']) . ' adds the integration, inspection, testing, modification and documentation your project needs before dispatch, so supplied equipment meets your specifications, site requirements and the applicable international standards.</p>'
            . '<p>We support valves and flow-control systems for oil and gas, petrochemical, power, water and process industries across India, as part of complete, coordinated supply packages from our base in ' . e($s['city']) . ', ' . e($s['state']) . '.</p></div>'
            . '<div><h2 class="text-lg">Our services</h2><ul class="mt-4 flex flex-wrap gap-2">' . $chips . '</ul></div></div>')
        . $blocks
        . '<section class="surface-steel"><div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:py-20"><p class="text-xs font-semibold uppercase tracking-[0.22em] text-highlight">How we work</p><h2 class="mt-4 max-w-2xl text-2xl text-steel-foreground sm:text-3xl">A controlled process from enquiry to dispatch</h2>'
            . '<ol class="mt-10 grid gap-5 text-foreground md:grid-cols-2 lg:grid-cols-4">' . $stepsHtml . '</ol></div></section>'
        . section('<div class="max-w-2xl"><div class="h-1 w-16 section-rule rounded-full"></div><h2 class="mt-5 text-2xl sm:text-3xl">Why choose Nishtha for valve services</h2></div><div class="mt-10 grid gap-5 md:grid-cols-2 lg:grid-cols-4">' . $whyHtml . '</div>')
        . '<section class="bg-muted/60"><div class="mx-auto max-w-7xl px-4 py-16 sm:px-6"><h2 class="text-2xl sm:text-3xl">Related services and products</h2><div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-4">' . $relHtml . '</div></div></section>'
        . section('<h2 class="text-2xl sm:text-3xl">Frequently asked questions</h2>' . accordion($faqs))
        . '<section id="quotation" class="scroll-mt-24 border-t border-border bg-muted/50">' . section('<div class="grid gap-10 lg:grid-cols-2 lg:gap-16"><div><p class="text-xs font-semibold uppercase text-primary">Get a quote</p><h2 class="mt-4 text-2xl sm:text-3xl">Tell us what your valves need</h2>'
            . '<p class="mt-4 text-muted-foreground">Send your datasheet, valve list or shutdown scope. An application engineer will confirm the service scope, schedule and documentation, usually within one working day.</p><div class="mt-8">' . contact_strip('services') . '</div></div>'
            . lead_form('services', 'Spares & servicing') . '</div>') . '</section>';
    render_layout($head, $content);
}
