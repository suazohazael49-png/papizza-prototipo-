<?php
declare(strict_types=1);

function panel_login(string $branch, string $username, string $password): void
{
    $scope = hash('sha256', $branch . ':' . ($_SERVER['REMOTE_ADDR'] ?? 'local'));
    $now = time();
    query('DELETE FROM login_limits WHERE expires_at <= ?', [$now]);
    query(
        'INSERT INTO login_limits (scope, attempts, expires_at) VALUES (?, 1, ?)
         ON DUPLICATE KEY UPDATE attempts = LEAST(attempts + 1, 100)',
        [$scope, $now + 900],
    );
    $attempts = (int) query('SELECT attempts FROM login_limits WHERE scope = ?', [$scope])->fetchColumn();
    if ($attempts > 8) {
        throw new RequestError('Demasiados intentos. Volvé a intentar en unos minutos.', 429);
    }
    $account = query('SELECT id, password_hash FROM admin_users WHERE branch_code = ? AND username = ?', [$branch, $username])->fetch();
    // Mantener la verificación de contraseña también para nombres desconocidos.
    $hash = $account['password_hash'] ?? '$2y$10$yBx54vFGqtdjAOJ3mm54HOsL0wAr1lVRpbMMzLs8W8Te3wZEo8eOy';
    if (!password_verify($password, $hash) || !$account) {
        throw new RequestError('Usuario o contraseña incorrectos para esta sucursal.', 401);
    }
    query('DELETE FROM login_limits WHERE scope = ?', [$scope]);
    session_regenerate_id(true);
    $_SESSION = ['user' => (int) $account['id'], 'branch' => $branch, 'touched' => $now];
}

function panel_orders(string $branch, string $state, string $find, int $page): array
{
    $filter = 'branch_code = ?';
    $params = [$branch];
    if ($state !== 'todos') {
        $filter .= ' AND status = ?';
        $params[] = $state;
    }
    if ($find !== '') {
        $needle = ltrim($find, '#');
        $filter .= ' AND (CAST(COALESCE(daily_number, id) AS CHAR) = ? OR LOCATE(?, customer) > 0 OR LOCATE(?, phone_digits) > 0 OR LOCATE(?, phone) > 0)';
        array_push($params, $needle, $find, $find, $find);
    }
    $size = 20;
    $total = (int) query('SELECT COUNT(*) FROM orders WHERE ' . $filter, $params)->fetchColumn();
    $pages = max(1, (int) ceil($total / $size));
    $page = min($pages, $page);
    $offset = ($page - 1) * $size;
    $orders = query("SELECT * FROM orders WHERE $filter ORDER BY id DESC LIMIT $size OFFSET $offset", $params)->fetchAll();
    $items = [];
    if ($orders) {
        $ids = array_column($orders, 'id');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        foreach (query("SELECT * FROM order_lines WHERE order_id IN ($placeholders) ORDER BY id", $ids) as $item) {
            $items[$item['order_id']][] = $item;
        }
    }
    return [$orders, $items, $page, $pages];
}

function set_status(string $branch, int $id, string $status): int
{
    if (!isset(ORDER_STATUS[$status])) {
        throw new RequestError('Seleccioná un estado válido.', 422);
    }
    $number = query('SELECT COALESCE(daily_number, id) FROM orders WHERE id = ? AND branch_code = ?', [$id, $branch])->fetchColumn();
    if ($number === false) {
        throw new RequestError('El pedido no corresponde a esta sucursal.', 404);
    }
    query('UPDATE orders SET status = ? WHERE id = ? AND branch_code = ?', [$status, $id, $branch]);
    return (int) $number;
}

function product_for_edit(string $branch, int $id): array
{
    $item = query('SELECT id, name, description, category, available FROM menu_items WHERE id = ? AND branch_code = ?', [$id, $branch])->fetch();
    if (!$item) {
        throw new RequestError('El producto no corresponde a esta sucursal.', 404);
    }
    $item['options'] = query('SELECT label, price_cents FROM menu_options WHERE item_id = ? ORDER BY position', [$id])->fetchAll();
    return $item;
}

function menu_options_input(): array
{
    $labels = $_POST['label'] ?? [];
    $prices = $_POST['price'] ?? [];
    if (!is_array($labels) || !is_array($prices) || !array_is_list($labels) || !array_is_list($prices)
        || count($labels) !== count($prices) || count($labels) > 8) {
        throw new RequestError('Ingresá hasta ocho tamaños u opciones.', 422);
    }
    $options = [];
    foreach ($labels as $i => $rawLabel) {
        $label = input_text($rawLabel, 48, 'tamaño u opción');
        $price = input_text($prices[$i], 9, 'precio');
        if ($label === '' && $price === '') {
            continue;
        }
        if ($label === '' || !preg_match('/\A\d{1,4}(?:[.,]\d{1,2})?\z/', $price)) {
            throw new RequestError('Cada opción necesita un nombre y un precio válido.', 422);
        }
        $cents = (int) round((float) str_replace(',', '.', $price) * 100);
        $identifier = strtolower($label);
        if ($cents < 1 || isset($options[$identifier])) {
            throw new RequestError('Usá precios mayores a cero y nombres de opción distintos.', 422);
        }
        $options[$identifier] = [$label, $cents];
    }
    if (!$options) {
        throw new RequestError('Agregá al menos una opción con precio.', 422);
    }
    return array_values($options);
}

function product_photo(): ?array
{
    $upload = $_FILES['photo'] ?? [];
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null)
        || !is_uploaded_file($upload['tmp_name']) || ($upload['size'] ?? 0) > 2_000_000) {
        throw new RequestError('Subí una imagen de hasta 2 MB.', 422);
    }
    $info = @getimagesize($upload['tmp_name']);
    if (!$info || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)
        || $info[0] > 6000 || $info[1] > 6000) {
        throw new RequestError('Usá una foto JPG, PNG o WebP de hasta 6000 × 6000 px.', 422);
    }
    return [$info['mime'], file_get_contents($upload['tmp_name'])];
}

function save_product(string $branch, int $id): void
{
    $name = input_text($_POST['name'] ?? null, 100, 'nombre', true);
    $description = input_text($_POST['description'] ?? '', 350, 'descripción');
    $category = input_text($_POST['category'] ?? null, 15, 'categoría', true);
    if (!isset(MENU_CATEGORIES[$category])) {
        throw new RequestError('Elegí una categoría válida.', 422);
    }
    $options = menu_options_input();
    $photo = product_photo();
    $available = isset($_POST['available']) ? 1 : 0;
    in_transaction(function () use ($branch, $id, $name, $description, $category, $options, $photo, $available) {
        branch_info($branch, true);
        if ($id) {
            product_for_edit($branch, $id);
            query('UPDATE menu_items SET name = ?, description = ?, category = ?, available = ? WHERE branch_code = ? AND id = ?',
                [$name, $description, $category, $available, $branch, $id]);
            query('DELETE FROM menu_options WHERE item_id = ?', [$id]);
        } else {
            query('INSERT INTO menu_items (branch_code, slug, name, description, category, available) VALUES (?, ?, ?, ?, ?, ?)',
                [$branch, 'producto-' . bin2hex(random_bytes(10)), $name, $description, $category, $available]);
            $id = (int) db()->lastInsertId();
        }
        if ($photo) {
            query('UPDATE menu_items SET photo_mime = ?, photo_data = ? WHERE branch_code = ? AND id = ?', [...$photo, $branch, $id]);
        }
        foreach ($options as $position => [$label, $price]) {
            query('INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (?, ?, ?, ?)', [$id, $label, $price, $position]);
        }
    });
}

function set_availability(string $branch, int $id, int $available): void
{
    in_transaction(function () use ($branch, $id, $available) {
        branch_info($branch, true);
        product_for_edit($branch, $id);
        query('UPDATE menu_items SET available = ? WHERE branch_code = ? AND id = ?', [$available, $branch, $id]);
    });
}

function reply_text(array $order, string $branch, array $items): string
{
    $delivery = $order['fulfillment'] === 'delivery';
    $lines = [
        'Papizza · ' . $branch,
        'Detalle del pedido #' . ($order['daily_number'] ?? $order['id']),
        'Fecha: ' . date('d/m/Y · g:i a', strtotime($order['created_at'])),
        'Estado: ' . ORDER_STATUS[$order['status']],
        'Cliente: ' . ($order['customer'] ?: 'Sin nombre'),
        'Teléfono: ' . $order['phone'],
        'Modalidad: ' . ($delivery ? 'Envío a domicilio' : 'Recogida en sucursal'),
    ];
    if ($delivery && $order['address'] !== '') {
        $lines[] = 'Dirección de entrega: ' . $order['address'];
    }

    $lines[] = '';
    $lines[] = 'Productos';
    foreach ($items as $item) {
        $details = [$item['option_label']];
        if ($item['extra_cheese']) {
            $details[] = 'Orilla de queso extra';
        }
        if ($item['extra_topping']) {
            $details[] = 'Topping extra' . ($item['topping_note'] !== '' ? ' (' . $item['topping_note'] . ')' : '');
        }
        $unit = (int) $item['unit_cents'];
        $lines[] = $item['quantity'] . ' × ' . $item['product_name'] . ' (' . implode(' · ', $details) . ')'
            . ' — ' . money($unit) . ' c/u = ' . money($item['quantity'] * $unit);
    }

    $subtotal = (int) $order['subtotal_cents'];
    $shipping = (int) $order['delivery_cents'];
    $lines[] = '';
    $lines[] = 'Subtotal: ' . money($subtotal);
    $lines[] = ($delivery ? 'Envío estimado: ' : 'Envío: ') . money($shipping);
    $lines[] = ($delivery ? 'Total estimado: ' : 'Total: ') . money($subtotal + $shipping);
    if ($order['notes'] !== '') {
        $lines[] = 'Notas: ' . $order['notes'];
    }
    return implode("\n", $lines);
}
