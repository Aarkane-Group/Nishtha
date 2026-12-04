<?php
declare(strict_types=1);
/** Public page routing, shared by index.php and the admin SEO overview (which renders pages in capture mode). */

function route_public(string $path): void
{
    $seg = $path === '/' ? [] : explode('/', trim($path, '/'));
    $n = count($seg);
    // Static pages
    $static = [
        '/'                        => 'page_home',
        '/about'                   => 'page_about',
        '/contact'                 => 'page_contact',
        '/industries'              => 'page_industries',
        '/valve-automation'        => 'page_valve_automation',
        '/services'                => 'page_services',
        '/products'                => 'page_products_index',
        '/blog'                    => 'page_blog_index',
        '/fire-fighting-services'  => fn() => page_service('fire-fighting-services'),
        '/insulation-services'     => fn() => page_service('insulation-services'),
        '/enquiry'                 => 'handle_enquiry',
        '/track'                   => 'handle_track',
        '/sitemap.xml'             => 'handle_sitemap',
        '/robots.txt'              => 'handle_robots',
        '/llms.txt'                => 'handle_llms',
    ];
    // Media library files: /api/public/media/{id} serves the local upload, or 404s.
    if ($n === 4 && $seg[0] === 'api' && $seg[1] === 'public' && $seg[2] === 'media') {
        serve_media($seg[3]);
    }

    if (isset($static[$path])) {
        $static[$path]();
        exit;
    }

    // Catalogue: /products/{category}[/{type}[/{variant}]]
    if ($seg[0] === 'products' && $n >= 2 && $n <= 4) {
        $data = get_catalogue_detail($seg[1], $seg[2] ?? null, $seg[3] ?? null);
        if (!$data && $n <= 3) {
            $target = get_legacy_redirect($path);
            if ($target) {
                redirect($target['new_path'], (int) ($target['status_code'] ?: 301));
            }
        }
        render_catalogue($data, $path);
        exit;
    }

    if ($seg[0] === 'blog' && $n === 2) {
        page_blog_post($seg[1]);
        exit;
    }

    // Legacy short URLs: /{category} and /{category}/{product} permanently redirect to canonical paths.
    if ($n <= 2) {
        $cg = get_catalogue();
        $category = find_by($cg['categories'], fn($c) => $c['slug'] === $seg[0]);
        if ($category && $n === 1) {
            redirect('/products/' . rawurlencode($category['slug']));
        }
        if ($category && $n === 2 && find_by($cg['types'], fn($t) => $t['category_id'] === $category['id'] && $t['slug'] === $seg[1])) {
            redirect('/products/' . rawurlencode($category['slug']) . '/' . rawurlencode($seg[1]));
        }
    }

    page_not_found();
}
