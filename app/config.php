<?php
/**
 * Central configuration. Company details are defaults, overridden at runtime by
 * site_settings.website_content.company from the database.
 */
return [
    'site' => [
        'name'         => 'Nishtha Global',
        'legalName'    => 'Nishtha Engineering Services',
        'tagline'      => 'Industrial Valve Manufacturer & Supplier',
        'logo'         => '/images/Logo-Small.png',
        'description'  => 'Nishtha Engineering Services is a manufacturer and supplier of industrial valves and a one-stop solution for flow control — ball, butterfly, plug, gate, globe, check, API 6D, severe service and steam engineering products for Oil & Gas, Petrochemical, Process, Steel and Power industries.',
        'foundedYear'  => 2022,
        'city'         => 'Vadodara',
        'state'        => 'Gujarat',
        'address'      => '307, Cascade Complex, Nizampura Rd, Near Chhani Jakat Naka Circle, Nizampura, Vadodara, Gujarat 390024',
        'phone'        => '+91 95588 98767',
        'whatsappHref' => 'https://wa.me/919558898767',
        'email'        => 'ketan@nishthaglobal.com',
        'linkedinHref' => 'https://in.linkedin.com/company/nishtha-global',
    ],

    // MySQL database (XAMPP defaults). Create it with: php database/install.php
    // Do NOT put the live login here: a deploy overwrites this file. Use app/config.local.php (see README).
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'nishtha',
        'user' => 'root',
        'pass' => '',
    ],

    // Public site URL used for canonical links, Open Graph URLs, structured data and the sitemap.
    // Empty = detect from the request.
    'site_url' => 'https://nishthaglobal.com',

    // SEO extras
    'seo' => [
        // Sharing image used when a page has no image of its own (path or absolute URL).
        'default_og_image' => '/images/12.jpg',
        'default_og_image_alt' => 'Industrial valves and flow-control equipment from Nishtha Engineering Services, manufacturer and supplier',
        'street_address'   => '307, Cascade Complex, Nizampura Rd, Near Chhani Jakat Naka Circle, Nizampura',
        'postal_code'      => '390024',
        // Optional: fill these in to strengthen local SEO (LocalBusiness structured data).
        'geo'              => null,   // e.g. ['lat' => 22.3352, 'lng' => 73.1717]
        'opening_hours'    => [],     // e.g. ['Mo-Fr 09:30-18:30', 'Sa 09:30-14:00']
        'same_as'          => [],     // more social / directory profile URLs (LinkedIn is added from site.linkedinHref), e.g. IndiaMART, Google Business Profile
        'area_served'      => 'Worldwide',
    ],

    // Enquiries are saved in the `leads` table. Set a recipient to also email each one
    // (needs a working mail()/SMTP setup in php.ini).
    'enquiry_email' => '',
];
