<?php
/**
 * Front controller — plain PHP, no framework. Every request that is not a real file lands here
 * (see .htaccess) and is routed by path.
 */
declare(strict_types=1);

require __DIR__ . '/app/db.php';
require __DIR__ . '/app/helpers.php';
require __DIR__ . '/app/data.php';
require __DIR__ . '/app/icons.php';
require __DIR__ . '/app/layout.php';
require __DIR__ . '/app/router.php';
foreach (['home', 'static', 'catalogue', 'blog', 'system', 'services'] as $page) {
    require __DIR__ . "/app/pages/$page.php";
}
foreach (['auth', 'ui', 'pages_core', 'pages_content', 'pages_system', 'pages_leads', 'pages_seo'] as $f) {
    require __DIR__ . "/app/admin/$f.php";
}

$path = request_path();

// One URL per page: /about/ → /about (301), keeping any query string.
$rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($path !== '/' && str_ends_with($rawPath, '/') && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect($path . ($qs !== '' ? '?' . $qs : ''), 301);
}

$seg = $path === '/' ? [] : explode('/', trim($path, '/'));
$n = count($seg);

// Team dashboard
if ($path === '/auth') {
    admin_page_login();
    exit;
}
if ($path === '/auth/logout') {
    admin_session();
    csrf_check();
    admin_logout();
    redirect('/auth', 303);
}
if ($seg && $seg[0] === 'admin') {
    header('Cache-Control: no-store');
    if (!admin_auth()) {
        redirect('/auth', 302);
    }
    admin_dispatch($seg);
    exit;
}
route_public($path);
