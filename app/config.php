<?php
/**
 * Central configuration. Company details mirror src/config/site.ts and are
 * overridden at runtime by site_settings.website_content.company from the live database.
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
    ],

    // MySQL database (XAMPP defaults). Create it with: php database/install.php
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'nishtha',
        'user' => 'root',
        'pass' => '',
    ],

    // Live site used only by database/install.php to import the original content once,
    // and as a fallback for old /api/public/media/{id} URLs whose file was not imported.
    'import_source' => 'https://wsqvkvcownnfmcxxggax.supabase.co',
    'import_key'    => 'sb_publishable_wlJozViUvTihd57RgjS-Qg_ZlAr8Nsh',
    'legacy_media_base' => 'https://nishthaglobal1.lovable.app',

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
        'same_as'          => [],     // social / directory profile URLs, e.g. LinkedIn, IndiaMART, Google Business Profile
        'area_served'      => 'Worldwide',
    ],

    // Enquiries are saved in the `leads` table. Set a recipient to also email each one
    // (needs a working mail()/SMTP setup in php.ini).
    'enquiry_email' => '',
];
