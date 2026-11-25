<?php
/**
 * One-time setup:  php database/install.php [--reimport] [--admin-email=you@example.com --admin-password=secret]
 *  1. creates the `nishtha` MySQL database and all tables (database/schema.sql)
 *  2. copies the existing website content from the live site (products, blog, SEO, settings…)
 *  3. creates the first admin account
 * Safe to re-run: tables that already contain rows are left alone unless --reimport is given.
 */
if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}
require __DIR__ . '/../app/db.php';

$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $a, $m)) {
        $opts[$m[1]] = $m[2] ?? true;
    }
}

// 1. database + schema
$c = cfg('db');
$root = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port'] ?? 3306), $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach (array_filter(array_map('trim', explode(";\n", file_get_contents(__DIR__ . '/schema.sql')))) as $stmt) {
    $root->exec($stmt);
}
echo "Database `{$c['name']}` ready.\n";

// 2. import existing content
function remote(string $table, int $offset): array
{
    $ch = curl_init(rtrim(cfg('import_source'), '/') . "/rest/v1/$table?select=*&limit=1000&offset=$offset");
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['apikey: ' . cfg('import_key')], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => !(PHP_OS_FAMILY === 'Windows' && !ini_get('curl.cainfo') && !ini_get('openssl.cafile')),
    ]);
    $raw = curl_exec($ch);
    $ok = curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
    curl_close($ch);
    $rows = $ok ? json_decode((string) $raw, true) : null;
    return is_array($rows) ? $rows : [];
}

$order = ['site_settings', 'product_categories', 'product_types', 'product_variants', 'content_faqs', 'related_products', 'blog_categories', 'blog_tags',
    'blog_posts', 'page_seo', 'slug_redirects', 'media_library', 'product_media', 'product_documents'];
foreach ($order as $table) {
    if (db_count($table) > 0 && !isset($opts['reimport'])) {
        echo str_pad($table, 20) . "already has data — skipped\n";
        continue;
    }
    if (isset($opts['reimport'])) {
        db()->exec('SET FOREIGN_KEY_CHECKS=0');
        db()->exec("DELETE FROM `$table`");
        db()->exec('SET FOREIGN_KEY_CHECKS=1');
    }
    $cols = db_columns($table);
    $n = 0;
    for ($off = 0;; $off += 1000) {
        $rows = remote($table, $off);
        foreach ($rows as $row) {
            [$st, $res] = db_exec('POST', $table, array_intersect_key($row, $cols));
            if ($st >= 300) {
                echo "  ! $table: " . ($res['message'] ?? $st) . "\n";
            } else {
                $n++;
            }
        }
        if (count($rows) < 1000) {
            break;
        }
    }
    echo str_pad($table, 20) . "$n rows imported\n";
}
if (db_count('site_settings', 'id=eq.1') === 0) {
    db_exec('POST', 'site_settings', ['id' => 1]);
}

// 3. first admin
$email = strtolower((string) ($opts['admin-email'] ?? 'admin@nishtha.local'));
$pw = (string) ($opts['admin-password'] ?? '');
$exists = db()->prepare('SELECT id FROM admin_users WHERE email = ?');
$exists->execute([$email]);
$id = $exists->fetchColumn();
if (!$id || isset($opts['admin-password'])) {
    $generated = $pw === '';
    $pw = $generated ? substr(strtr(base64_encode(random_bytes(12)), '+/=', 'xyz'), 0, 14) : $pw;
    if ($id) {
        db()->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
    } else {
        $id = db_uuid();
        db()->prepare('INSERT INTO admin_users (id, email, password_hash) VALUES (?,?,?)')->execute([$id, $email, password_hash($pw, PASSWORD_DEFAULT)]);
    }
    db()->prepare("DELETE FROM user_roles WHERE user_id = ?")->execute([$id]);
    db_exec('POST', 'user_roles', ['user_id' => $id, 'role' => 'admin']);
    echo "\nAdmin account:  $email" . ($generated ? "\nPassword:       $pw   (change it under Admin Users)" : '') . "\n";
} else {
    echo "\nAdmin account $email already exists.\n";
}
