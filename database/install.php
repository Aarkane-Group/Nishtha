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
$dbName = '`' . str_replace('`', '``', $c['name']) . '`';
try {
    $root->exec("USE $dbName");
} catch (PDOException $e) {
    // Not there yet. On shared hosting, create it in the control panel first: the login may not create databases.
    $root->exec("CREATE DATABASE $dbName CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $root->exec("USE $dbName");
}
// Split on ";" at a line end, with Unix or Windows line endings.
foreach (array_filter(array_map('trim', preg_split('/;\r?\n/', file_get_contents(__DIR__ . '/schema.sql')))) as $stmt) {
    $root->exec($stmt);
}
echo "Database `{$c['name']}` ready.\n";

// 2. load the bundled content snapshot (database/content.sql) into an empty database
$seeded = ['site_settings', 'product_categories', 'product_types', 'content_faqs'];
if (isset($opts['reimport']) || db_count('product_categories') === 0) {
    db()->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($seeded as $table) {
        db()->exec("DELETE FROM `$table`");
    }
    db()->exec(file_get_contents(__DIR__ . '/content.sql'));
    db()->exec('SET FOREIGN_KEY_CHECKS=1');
    echo "Content imported from database/content.sql.\n";
} else {
    echo "Content already present — skipped (use --reimport to reload database/content.sql).\n";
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
