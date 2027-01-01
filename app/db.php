<?php
/**
 * MySQL data layer. Pages and the admin panel describe reads/writes with a small PostgREST-style
 * query string (table?select=a,b&col=eq.x&order=col.desc&limit=5); this file turns that into
 * prepared SQL against the `nishtha` database. Table and column names are checked against the
 * live schema, and every value is bound — never concatenated.
 */

/**
 * Settings from app/config.php, overridden by nishtha-config.php in the folder above the site, if present.
 * The live server keeps its database login there: outside git, so a deploy can never overwrite it.
 */
function cfg(string $key, $default = null)
{
    static $config;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
        $override = dirname(__DIR__, 2) . '/nishtha-config.php';
        if (@is_file($override)) {
            $config = array_replace_recursive($config, (array) require $override);
        }
    }
    return $config[$key] ?? $default;
}

function db(): PDO
{
    static $pdo;
    if ($pdo === null) {
        $c = cfg('db');
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'] ?? 3306, $c['name']),
            $c['user'],
            $c['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}

function db_uuid(): string
{
    $b = random_bytes(16);
    $b[6] = chr((ord($b[6]) & 0x0f) | 0x40);
    $b[8] = chr((ord($b[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

const DB_JSON_COLS = [
    'applications', 'benefits', 'features', 'industries', 'sections', 'draft_sections', 'gallery', 'materials', 'specifications',
    'standards', 'highlights', 'content_blocks', 'tags', 'payload', 'website_content', 'admin_preferences',
];
const DB_PK = ['page_seo' => ['path'], 'content_drafts' => ['owner_type', 'owner_id']];

/** column => bool|int|date|json|str for a table; [] if the table does not exist. */
function db_columns(string $table, bool $refresh = false): array
{
    static $cache = [];
    if ($refresh || !isset($cache[$table])) {
        $st = db()->prepare('SELECT COLUMN_NAME, COLUMN_TYPE, DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION');
        $st->execute([$table]);
        $cols = [];
        foreach ($st as $r) {
            $n = $r['COLUMN_NAME'];
            $cols[$n] = in_array($n, DB_JSON_COLS, true) ? 'json'
                : (strtolower($r['COLUMN_TYPE']) === 'tinyint(1)' ? 'bool'
                : (in_array($r['DATA_TYPE'], ['int', 'bigint', 'smallint', 'tinyint', 'mediumint'], true) ? 'int'
                : (in_array($r['DATA_TYPE'], ['datetime', 'timestamp'], true) ? 'date' : 'str')));
        }
        $cache[$table] = $cols;
    }
    return $cache[$table];
}

function db_date_in(string $v): string
{
    $t = strtotime($v);
    return $t === false ? $v : gmdate('Y-m-d H:i:s', $t);
}

function db_in(string $kind, $v)
{
    if ($v === null) {
        return null;
    }
    return match ($kind) {
        'bool' => ($v === true || $v === 1 || $v === '1' || $v === 'true') ? 1 : 0,
        'int' => (int) $v,
        'date' => db_date_in((string) $v),
        'json' => is_string($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        default => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v,
    };
}

function db_out(array $row, array $cols): array
{
    foreach ($row as $k => $v) {
        $kind = $cols[$k] ?? 'str';
        if ($v === null) {
            continue;
        }
        $row[$k] = match ($kind) {
            'bool' => (bool) $v,
            'int' => (int) $v,
            'date' => gmdate('Y-m-d\TH:i:s', strtotime($v . ' UTC')) . '+00:00',
            'json' => json_decode((string) $v, true) ?? $v,
            default => $v,
        };
    }
    return $row;
}

/** Parse "a=1&b=eq.x" without PHP's dot/underscore key mangling. */
function db_parse_query(string $qs): array
{
    $out = [];
    foreach (explode('&', $qs) as $part) {
        if ($part === '') {
            continue;
        }
        [$k, $v] = array_pad(explode('=', $part, 2), 2, '');
        $out[urldecode($k)] = urldecode($v);
    }
    return $out;
}

function db_cond(string $table, array $cols, string $col, string $op, string $val, array &$binds): string
{
    if (!isset($cols[$col])) {
        throw new InvalidArgumentException("Unknown column $col");
    }
    $q = '`' . $col . '`';
    if ($op === 'is') {
        return match (strtolower($val)) {
            'null' => "$q IS NULL", 'true' => "$q = 1", 'false' => "$q = 0", default => throw new InvalidArgumentException('Bad is value'),
        };
    }
    $sql = ['eq' => '=', 'neq' => '<>', 'gt' => '>', 'gte' => '>=', 'lt' => '<', 'lte' => '<='][$op] ?? null;
    if ($sql === null) {
        throw new InvalidArgumentException("Unknown operator $op");
    }
    $binds[] = db_in($cols[$col], $val);
    return "$q $sql ?";
}

function db_where(string $table, array $cols, array $params, array &$binds): string
{
    $parts = [];
    foreach ($params as $k => $v) {
        if (in_array($k, ['select', 'order', 'limit', 'offset', 'on_conflict'], true)) {
            continue;
        }
        if ($k === 'or') {
            $or = [];
            foreach (explode(',', trim($v, '()')) as $c) {
                [$col, $op, $val] = array_pad(explode('.', $c, 3), 3, '');
                $or[] = db_cond($table, $cols, $col, $op, $val, $binds);
            }
            $parts[] = '(' . implode(' OR ', $or) . ')';
            continue;
        }
        [$op, $val] = array_pad(explode('.', $v, 2), 2, '');
        $parts[] = db_cond($table, $cols, $k, $op, $val, $binds);
    }
    return $parts ? ' WHERE ' . implode(' AND ', $parts) : '';
}

function db_select_sql(string $table, array $cols, array $params, array &$binds): string
{
    $sel = $params['select'] ?? '*';
    if ($sel === '*' || $sel === '') {
        $list = '*';
    } else {
        $names = array_map('trim', explode(',', $sel));
        foreach ($names as $n) {
            if (!isset($cols[$n])) {
                throw new InvalidArgumentException("Unknown column $n");
            }
        }
        $list = '`' . implode('`,`', $names) . '`';
    }
    $sql = "SELECT $list FROM `$table`" . db_where($table, $cols, $params, $binds);
    if (!empty($params['order'])) {
        $o = [];
        foreach (explode(',', $params['order']) as $item) {
            [$c, $dir] = array_pad(explode('.', $item, 2), 2, 'asc');
            if (!isset($cols[$c])) {
                throw new InvalidArgumentException("Unknown column $c");
            }
            $o[] = '`' . $c . '` ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        }
        $sql .= ' ORDER BY ' . implode(', ', $o);
    }
    if (isset($params['limit'])) {
        $sql .= ' LIMIT ' . max(0, (int) $params['limit']);
        if (isset($params['offset'])) {
            $sql .= ' OFFSET ' . max(0, (int) $params['offset']);
        }
    }
    return $sql;
}

function db_fetch(string $table, string $sql, array $binds, array $cols): array
{
    $st = db()->prepare($sql);
    $st->execute($binds);
    return array_map(fn($r) => db_out($r, $cols), $st->fetchAll());
}

/** Bound INSERT values for a body, applying defaults for JSON columns and a generated id. */
function db_insert_values(string $table, array $cols, array $body): array
{
    foreach ($body as $k => $_) {
        if (!isset($cols[$k])) {
            throw new InvalidArgumentException("Unknown column $k");
        }
    }
    if (isset($cols['id']) && $cols['id'] === 'str' && !isset($body['id']) && $table !== 'site_settings') {
        $body['id'] = db_uuid();
    }
    foreach ($cols as $c => $kind) {
        if ($kind === 'json' && !array_key_exists($c, $body) && $c !== 'draft_sections') {
            $body[$c] = in_array($c, ['website_content', 'admin_preferences', 'payload'], true) ? '{}' : '[]';
        }
    }
    return $body;
}

/**
 * Run one request against MySQL. $method: GET|POST|PATCH|DELETE.
 * @return array{0:int,1:mixed} [HTTP-style status, rows]
 */
function db_exec(string $method, string $path, ?array $body = null, array $headers = []): array
{
    [$table, $qs] = array_pad(explode('?', $path, 2), 2, '');
    $cols = preg_match('/^[a-z_]+$/', $table) ? db_columns($table) : [];
    if (!$cols) {
        return [404, ['message' => "Unknown table $table"]];
    }
    $params = db_parse_query($qs);
    try {
        if ($method === 'GET') {
            $binds = [];
            return [200, db_fetch($table, db_select_sql($table, $cols, $params, $binds), $binds, $cols)];
        }
        $pk = DB_PK[$table] ?? ['id'];
        if ($method === 'POST') {
            $row = db_insert_values($table, $cols, $body ?? []);
            $names = array_keys($row);
            $binds = array_map(fn($k) => db_in($cols[$k], $row[$k]), $names);
            $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $names) . '`) VALUES (' . implode(',', array_fill(0, count($names), '?')) . ')';
            $upsert = isset($params['on_conflict']) && str_contains(implode(' ', $headers), 'merge-duplicates');
            if ($upsert) {
                $sets = array_map(fn($k) => "`$k` = VALUES(`$k`)", array_diff($names, array_map('trim', explode(',', $params['on_conflict'])), ['id']));
                $sql .= ' ON DUPLICATE KEY UPDATE ' . ($sets ? implode(', ', $sets) : '`' . $names[0] . '` = `' . $names[0] . '`');
            }
            db()->prepare($sql)->execute($binds);
            $keyCols = $upsert ? array_map('trim', explode(',', $params['on_conflict'])) : $pk;
            $b = [];
            $w = [];
            foreach ($keyCols as $k) {
                $w[] = "`$k` = ?";
                $b[] = db_in($cols[$k], $row[$k] ?? null);
            }
            if (in_array(null, $b, true)) {
                return [201, [$row]];
            }
            return [201, db_fetch($table, "SELECT * FROM `$table` WHERE " . implode(' AND ', $w), $b, $cols)];
        }
        // PATCH / DELETE: resolve the affected rows' keys first so the result survives the change.
        $binds = [];
        $where = db_where($table, $cols, $params, $binds);
        $keys = db()->prepare('SELECT `' . implode('`,`', $pk) . '` FROM `' . $table . '`' . $where);
        $keys->execute($binds);
        $keys = $keys->fetchAll();
        if (!$keys) {
            return [200, []];
        }
        $kw = '(' . implode(' AND ', array_map(fn($k) => "`$k` = ?", $pk)) . ')';
        $kwAll = implode(' OR ', array_fill(0, count($keys), $kw));
        $kb = [];
        foreach ($keys as $kr) {
            foreach ($pk as $k) {
                $kb[] = $kr[$k];
            }
        }
        if ($method === 'DELETE') {
            $rows = db_fetch($table, "SELECT * FROM `$table` WHERE $kwAll", $kb, $cols);
            db()->prepare("DELETE FROM `$table` WHERE $kwAll")->execute($kb);
            return [200, $rows];
        }
        if ($method === 'PATCH') {
            foreach ($body ?? [] as $k => $_) {
                if (!isset($cols[$k])) {
                    throw new InvalidArgumentException("Unknown column $k");
                }
            }
            if ($body) {
                $sets = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($body)));
                $vals = array_map(fn($k) => db_in($cols[$k], $body[$k]), array_keys($body));
                db()->prepare("UPDATE `$table` SET $sets WHERE $kwAll")->execute(array_merge($vals, $kb));
            }
            return [200, db_fetch($table, "SELECT * FROM `$table` WHERE $kwAll", $kb, $cols)];
        }
        return [405, ['message' => 'Method not allowed']];
    } catch (PDOException $e) {
        $dup = ($e->errorInfo[1] ?? 0) === 1062;
        return [$dup ? 409 : 400, ['message' => $dup ? 'That value already exists (duplicate slug or path).' : 'Database error: ' . $e->getMessage()]];
    } catch (InvalidArgumentException $e) {
        return [400, ['message' => $e->getMessage()]];
    }
}

/** Public read: db_get('product_types?select=*&published=eq.true&order=sort_order'). Returns [] on any failure. */
function db_get(string $query): array
{
    try {
        [$status, $rows] = db_exec('GET', $query);
    } catch (Throwable $e) {
        return [];
    }
    return $status === 200 && is_array($rows) ? $rows : [];
}

function db_count(string $table, string $filter = ''): int
{
    $cols = db_columns($table);
    if (!$cols) {
        return 0;
    }
    $binds = [];
    $where = db_where($table, $cols, db_parse_query($filter), $binds);
    $st = db()->prepare("SELECT COUNT(*) FROM `$table`" . $where);
    $st->execute($binds);
    return (int) $st->fetchColumn();
}
