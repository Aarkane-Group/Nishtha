<?php
/**
 * Admin authentication against the local `admin_users` table (bcrypt hashes) with PHP sessions.
 * Access level comes from `user_roles`: only `admin` may change content.
 */

function admin_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('ng_admin');
        session_set_cookie_params(['path' => base_path() ?: '/', 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }
}

function admin_login(string $email, string $password): ?string
{
    admin_session();
    $st = db()->prepare('SELECT id, email, password_hash FROM admin_users WHERE email = ?');
    $st->execute([strtolower(trim($email))]);
    $u = $st->fetch();
    // Always run a hash check so unknown emails take as long as wrong passwords.
    $ok = password_verify($password, $u['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
    if (!$u || !$ok) {
        return 'Invalid email or password.';
    }
    session_regenerate_id(true);
    $_SESSION['auth'] = ['uid' => $u['id'], 'email' => $u['email'], 'expires' => time() + 8 * 3600];
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return null;
}

function admin_logout(): void
{
    admin_session();
    $_SESSION = [];
    session_destroy();
}

/** Current auth array, or null when signed out / expired. */
function admin_auth(): ?array
{
    admin_session();
    $a = $_SESSION['auth'] ?? null;
    if (!$a) {
        return null;
    }
    if ($a['expires'] <= time()) {
        admin_logout();
        return null;
    }
    $_SESSION['auth']['expires'] = time() + 8 * 3600;
    return $a;
}

function csrf_token(): string
{
    admin_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_check(): void
{
    admin_session();
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['_csrf'] ?? ''))) {
        http_response_code(400);
        exit('Invalid or expired form. Go back, refresh the page and try again.');
    }
}

/**
 * Signed-in database call. Reads are open to any signed-in account; writes need the admin role and
 * otherwise return an empty result, which write_result() reports as "no permission".
 * Returns [status, decoded-rows].
 */
function dbu(string $method, string $path, ?array $body = null, array $headers = []): array
{
    if (!admin_auth()) {
        return [401, ['message' => 'Signed out']];
    }
    if ($method !== 'GET' && !is_admin_user()) {
        return [200, []];
    }
    return db_exec($method, $path, $body, $headers);
}

function dbu_get(string $query): array
{
    [$status, $data] = dbu('GET', $query);
    return $status >= 200 && $status < 300 && is_array($data) ? $data : [];
}

function dbu_count(string $table, string $filter = ''): int
{
    return db_count($table, $filter);
}

function is_admin_user(): bool
{
    static $r;
    if ($r !== null) {
        return $r;
    }
    $a = admin_auth();
    if (!$a) {
        return $r = false;
    }
    $st = db()->prepare("SELECT 1 FROM user_roles WHERE user_id = ? AND role = 'admin'");
    $st->execute([$a['uid']]);
    return $r = (bool) $st->fetchColumn();
}

/** Kept for compatibility with the editing screens: data is read live from MySQL, so nothing is cached. */
function cache_clear(): void
{
}
function flash(?string $msg = null, string $type = 'ok'): ?array
{
    admin_session();
    if ($msg !== null) {
        $_SESSION['flash'] = [$msg, $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Turn a PostgREST write result into a flash message. Empty result array = row-level security refused. */
function write_result(int $status, $data, string $ok): bool
{
    if ($status >= 200 && $status < 300 && (is_array($data) && ($data !== [] || $status === 204))) {
        flash($ok);
        cache_clear();
        return true;
    }
    if ($status >= 200 && $status < 300) {
        flash('Nothing was saved — your account may not have admin permission.', 'err');
    } else {
        flash(is_array($data) ? ($data['message'] ?? 'Save failed.') : 'Save failed.', 'err');
    }
    return false;
}
