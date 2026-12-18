<?php
declare(strict_types=1);

require_once __DIR__ . '/TaxEngine.php';

$config = require __DIR__ . '/../config.php';

session_name('taxms');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

function db(): PDO
{
    static $pdo = null;
    global $config;
    if ($pdo === null) {
        $c = $config['db'];
        $pdo = new PDO("pgsql:host={$c['host']};port={$c['port']};dbname={$c['name']}", $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}
function one(string $sql, array $args = []): ?array { $r = q($sql, $args)->fetch(); return $r ?: null; }
function all(string $sql, array $args = []): array { return q($sql, $args)->fetchAll(); }

function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function money(mixed $v): string { return 'KES ' . number_format((float)$v, 2); }

function redirect(string $route, array $qs = []): never
{
    $qs = ['r' => $route] + $qs;
    header('Location: index.php?' . http_build_query($qs));
    exit;
}

function flash(?string $msg = null, string $type = 'ok'): array
{
    if ($msg !== null) { $_SESSION['flash'][] = [$type, $msg]; return []; }
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---- CSRF ----
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ok = isset($_POST['csrf']) && hash_equals(csrf_token(), (string)$_POST['csrf']);
        if (!$ok) { http_response_code(400); exit('Invalid CSRF token'); }
    }
}

// ---- Auth ----
function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid']) ? one('SELECT id,name,email,role FROM users WHERE id=?', [$_SESSION['uid']]) : null;
    }
    return $u;
}
function require_login(): array
{
    $u = user();
    if (!$u) redirect('login');
    return $u;
}
function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('Forbidden'); }
    return $u;
}
function is_staff(array $u): bool { return in_array($u['role'], ['officer', 'admin'], true); }

function log_action(string $action, ?string $entity = null, ?int $id = null, ?string $detail = null): void
{
    q('INSERT INTO audit_log (user_id,action,entity,entity_id,detail,ip) VALUES (?,?,?,?,?,?)',
        [user()['id'] ?? null, $action, $entity, $id, $detail, $_SERVER['REMOTE_ADDR'] ?? null]);
}

// ---- Taxpayer access ----
/** The logged-in non-staff user's own taxpayer profile. */
function my_taxpayer(): ?array
{
    $u = require_login();
    return one('SELECT * FROM taxpayers WHERE user_id=?', [$u['id']]);
}
/** Load a taxpayer the current user may access (own, or any if staff). */
function taxpayer_for(int $id): array
{
    $u = require_login();
    $t = one('SELECT * FROM taxpayers WHERE id=?', [$id]);
    if (!$t || (!is_staff($u) && (int)$t['user_id'] !== (int)$u['id'])) { http_response_code(404); exit('Not found'); }
    return $t;
}
/** Current taxpayer context for portal pages; redirects to profile setup if none. */
function current_taxpayer(): array
{
    $u = require_role('individual', 'business');
    $t = my_taxpayer();
    if (!$t) { flash('Complete your taxpayer profile first.', 'warn'); redirect('profile'); }
    return $t;
}

// ---- Tax parameters ----
function tax_params(?string $asOf = null): array
{
    $rows = all('SELECT DISTINCT ON (key) key, value FROM tax_parameters WHERE effective_from <= ?::date ORDER BY key, effective_from DESC',
        [$asOf ?? date('Y-m-d')]);
    $p = [];
    foreach ($rows as $r) { $p[$r['key']] = json_decode($r['value'], true); }
    return $p;
}
function engine(?string $asOf = null): TaxEngine { return new TaxEngine(tax_params($asOf)); }

// ---- Views ----
function render(string $view, array $vars = []): void
{
    extract($vars);
    $flashes = flash();
    $viewFile = __DIR__ . '/../views/' . $view . '.php';
    require __DIR__ . '/../views/layout.php';
    exit;
}

function post(string $k, string $default = ''): string { return trim((string)($_POST[$k] ?? $default)); }
function num(string $k): float { return max(0.0, (float)str_replace(',', '', (string)($_POST[$k] ?? 0))); }
