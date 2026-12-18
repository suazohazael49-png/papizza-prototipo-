<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';
require __DIR__ . '/admin_lib.php';
start_panel_session('papizza_' . $branch);

$branchName = $branch === 'centro' ? 'Centro' : 'La Picota';
$section = ($_GET['seccion'] ?? '') === 'menu' ? 'menu' : 'orders';
$state = is_string($_GET['estado'] ?? null) ? $_GET['estado'] : 'pendiente';
if (!isset(ORDER_STATUS[$state]) && $state !== 'todos') {
    $state = 'pendiente';
}
$find = is_string($_GET['buscar'] ?? null) ? trim($_GET['buscar']) : '';
$find = preg_match('/\A.{0,80}\z/us', $find) ? $find : '';
$page = max(1, filter_input(INPUT_GET, 'pagina', FILTER_VALIDATE_INT) ?: 1);
$editId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$new = ($_GET['nuevo'] ?? '') === '1';
$notice = (string) ($_SESSION['notice'] ?? '');
unset($_SESSION['notice']);
$error = '';
$loggedIn = isset($_SESSION['user']) && ($_SESSION['branch'] ?? '') === $branch
    && time() - (int) ($_SESSION['touched'] ?? 0) < 8 * 3600;
if ($loggedIn) {
    $_SESSION['touched'] = time();
}
$orders = $items = $menu = [];
$pages = 1;
$editing = null;
$action = $_POST['action'] ?? '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        if ($action === 'login' && !$loggedIn) {
            $password = $_POST['password'] ?? '';
            if (!is_string($password) || strlen($password) < 1 || strlen($password) > 72 || str_contains($password, "\0")) {
                throw new RequestError('Revisá la contraseña.', 422);
            }
            panel_login($branch, input_text($_POST['username'] ?? '', 50, 'usuario', true), $password);
            header('Location: ./', true, 303);
            exit;
        }
        if (!$loggedIn) {
            throw new RequestError('Iniciá sesión para continuar.', 401);
        }
        if ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            header('Location: ./', true, 303);
            exit;
        }
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($id === false || $id === null) {
            throw new RequestError('Revisá el elemento seleccionado.', 422);
        }
        if ($action === 'status') {
            $status = input_text($_POST['status'] ?? '', 15, 'estado', true);
            $number = set_status($branch, $id, $status);
            $_SESSION['notice'] = 'Estado del pedido #' . $number . ' actualizado.';
            header('Location: ?' . http_build_query(['estado' => $state, 'buscar' => $find, 'pagina' => $page]), true, 303);
            exit;
        }
        if ($action === 'save-product') {
            save_product($branch, $id);
            $_SESSION['notice'] = 'Producto guardado para ' . $branchName . '.';
        } elseif ($action === 'availability' && in_array($_POST['available'] ?? '', ['0', '1'], true)) {
            set_availability($branch, $id, (int) $_POST['available']);
            $_SESSION['notice'] = 'Disponibilidad actualizada para ' . $branchName . '.';
        } else {
            throw new RequestError('Acción desconocida.', 400);
        }
        header('Location: ?seccion=menu', true, 303);
        exit;
    }
} catch (Throwable $failure) {
    $error = request_error_text($failure);
}

if ($loggedIn) {
    try {
        if ($section === 'menu') {
            $menu = query(
                'SELECT m.id, m.name, m.category, m.available, MIN(o.price_cents) AS price_cents
                 FROM menu_items m LEFT JOIN menu_options o ON o.item_id = m.id WHERE m.branch_code = ?
                 GROUP BY m.id, m.name, m.category, m.available, m.position ORDER BY m.position, m.id',
                [$branch],
            )->fetchAll();
            if ($editId) {
                $editing = product_for_edit($branch, $editId);
            } elseif ($new) {
                $editing = ['id' => 0, 'name' => '', 'description' => '', 'category' => 'pizzas', 'available' => true,
                    'options' => [['label' => 'Personal', 'price_cents' => null]]];
            }
            if ($error !== '' && $editing && $action === 'save-product') {
                foreach (['name', 'description', 'category'] as $key) {
                    if (is_string($_POST[$key] ?? null)) {
                        $editing[$key] = $_POST[$key];
                    }
                }
                $editing['available'] = isset($_POST['available']);
                if (is_array($_POST['label'] ?? null) && is_array($_POST['price'] ?? null)) {
                    $editing['options'] = [];
                    foreach (array_slice($_POST['label'], 0, 8, true) as $i => $label) {
                        $price = $_POST['price'][$i] ?? '';
                        if (is_string($label) && is_string($price)) {
                            $editing['options'][] = ['label' => $label, 'price' => $price];
                        }
                    }
                }
            }
        } else {
            [$orders, $items, $page, $pages] = panel_orders($branch, $state, $find, $page);
        }
    } catch (Throwable $failure) {
        $error = request_error_text($failure);
    }
}
require __DIR__ . '/panel_view.php';
