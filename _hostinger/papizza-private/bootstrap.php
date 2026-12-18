<?php
declare(strict_types=1);

date_default_timezone_set('America/Tegucigalpa');

const BRANCH_PATHS = ['centro' => 'centro', 'picota' => 'la-picota'];
const ORDER_STATUS = [
    'pendiente' => 'Pendiente',
    'confirmado' => 'Confirmado',
    'preparacion' => 'En preparación',
    'entregado' => 'Entregado',
    'cancelado' => 'Cancelado',
];
const MENU_CATEGORIES = ['pizzas' => 'Pizzas', 'complementos' => 'Complementos', 'combos' => 'Combos'];
const DELIVERY_CENTS = 3500;

final class RequestError extends RuntimeException {}

function settings(): array
{
    static $settings;
    return $settings ??= require __DIR__ . '/config.php';
}

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $config = settings();
    if ($config['db_name'] === '' || $config['db_user'] === '') {
        throw new RequestError('Papizza está pendiente de configurar en el hosting.', 503);
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['db_host'], $config['db_port'], $config['db_name']);
    $pdo = new PDO($dsn, $config['db_user'], $config['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '-06:00'");
    return $pdo;
}

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function in_transaction(callable $operation): mixed
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $operation();
        $pdo->commit();
        return $result;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function branch_info(string $branch, bool $lock = false): array
{
    if (!isset(BRANCH_PATHS[$branch])) {
        throw new RequestError('Seleccioná Centro o La Picota.', 422);
    }
    $sql = 'SELECT code, name, whatsapp FROM branches WHERE code = ?';
    $record = query($sql . ($lock ? ' FOR UPDATE' : ''), [$branch])->fetch();
    if (!$record) {
        throw new RequestError('La sucursal todavía no está configurada.', 503);
    }
    return $record;
}

function input_text(mixed $value, int $limit, string $label, bool $required = false): string
{
    if (!is_string($value)) {
        throw new RequestError('Revisá el campo ' . $label . '.', 422);
    }
    $value = trim($value);
    if (!preg_match('/\A.{0,' . $limit . '}\z/us', $value) || ($required && $value === '')) {
        throw new RequestError('Revisá el campo ' . $label . '.', 422);
    }
    return $value;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(int $cents): string
{
    return 'L ' . number_format($cents / 100, $cents % 100 ? 2 : 0, '.', ',');
}

function request_error_text(Throwable $error): string
{
    if ($error instanceof RequestError) {
        return $error->getMessage();
    }
    error_log('[Papizza] ' . get_class($error) . ': ' . $error->getMessage());
    return 'No se pudo conectar con Papizza. Intentá de nuevo en un momento.';
}

function no_cache(): void
{
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
}

function json_endpoint(string $method, callable $handler): never
{
    no_cache();
    header('Content-Type: application/json; charset=utf-8');
    try {
        if ($_SERVER['REQUEST_METHOD'] !== $method) {
            header('Allow: ' . $method);
            throw new RequestError('Método no permitido.', 405);
        }
        echo json_encode($handler(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    } catch (Throwable $error) {
        http_response_code($error instanceof RequestError ? $error->getCode() : 503);
        echo json_encode(['error' => request_error_text($error)], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

function read_order_json(): array
{
    if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0])) !== 'application/json') {
        throw new RequestError('El pedido debe enviarse desde el carrito.', 415);
    }
    $raw = file_get_contents('php://input', false, null, 0, 24001);
    if ($raw === false || strlen($raw) > 24000) {
        throw new RequestError('El pedido supera el tamaño permitido.', 413);
    }
    $data = json_decode($raw, true, 24);
    if (!is_array($data)) {
        throw new RequestError('No se pudo leer el pedido.', 400);
    }
    return $data;
}

function start_panel_session(string $name): void
{
    no_cache();
    session_name($name);
    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'cookie_path' => rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/',
    ]);
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function check_csrf(): void
{
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrf_token(), $_POST['csrf'])) {
        throw new RequestError('La sesión cambió. Volvé a cargar la página y probá de nuevo.', 403);
    }
}
