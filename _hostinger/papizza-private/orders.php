<?php
declare(strict_types=1);

function extra_cents(string $category, string $option): int
{
    if ($category !== 'pizzas') {
        return 0;
    }
    return match ($option) {
        'Mediana' => 5000,
        'Gigante' => 10000,
        default => 0,
    };
}

function request_lines(mixed $items): array
{
    if (!is_array($items) || !array_is_list($items) || count($items) < 1 || count($items) > 60) {
        throw new RequestError('Agregá entre 1 y 60 selecciones al carrito.', 422);
    }
    $lines = [];
    foreach ($items as $item) {
        if (!is_array($item) || !is_int($item['qty'] ?? null) || $item['qty'] < 1 || $item['qty'] > 99
            || !is_bool($item['cheese'] ?? null) || !is_bool($item['topping'] ?? null)
            || !is_int($item['unit_cents'] ?? null) || $item['unit_cents'] < 1) {
            throw new RequestError('Revisá los productos y cantidades del pedido.', 422);
        }
        $lines[] = [
            'id' => input_text($item['id'] ?? null, 96, 'producto', true),
            'option' => input_text($item['option'] ?? null, 48, 'opción', true),
            'qty' => $item['qty'],
            'cheese' => $item['cheese'],
            'topping' => $item['topping'],
            'note' => $item['topping'] ? input_text($item['note'] ?? '', 80, 'topping') : '',
            'unit_cents' => $item['unit_cents'],
        ];
    }
    return $lines;
}

function save_order(array $input): array
{
    $branch = input_text($input['branch'] ?? null, 12, 'sucursal', true);
    $key = input_text($input['request_key'] ?? null, 36, 'referencia', true);
    if (!preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/', $key)) {
        throw new RequestError('Volvé a abrir el carrito para generar el pedido.', 422);
    }
    $customer = input_text($input['customer'] ?? '', 80, 'nombre');
    $fulfillment = $input['fulfillment'] ?? null;
    if (!in_array($fulfillment, ['pickup', 'delivery', 'dine_in'], true)) {
        throw new RequestError('Elegí recogida o envío a domicilio.', 422);
    }
    $table = $input['table_number'] ?? null;
    $phone = $digits = $address = $notes = '';
    if ($fulfillment === 'dine_in') {
        if (!is_int($table) || $table < 1 || $table > 5) {
            throw new RequestError('Volvé a escanear el QR de una mesa del 1 al 5.', 422);
        }
    } else {
        if ($table !== null) {
            throw new RequestError('Elegí un pedido de mesa para usar ese QR.', 422);
        }
        $phone = input_text($input['phone'] ?? null, 25, 'teléfono', true);
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (!preg_match('/\A\+?[0-9\s().-]+\z/', $phone) || strlen($digits) < 8 || strlen($digits) > 15) {
            throw new RequestError('Ingresá un número de teléfono válido.', 422);
        }
        $digits = strlen($digits) === 8 ? '504' . $digits : $digits;
        $address = $fulfillment === 'delivery' ? input_text($input['address'] ?? null, 400, 'dirección', true) : '';
        $notes = input_text($input['notes'] ?? '', 300, 'notas');
    }
    $lines = request_lines($input['items'] ?? null);
    $hashFields = [$branch, $customer, $phone, $fulfillment, $address, $notes, $lines];
    if ($table !== null) {
        $hashFields[] = $table;
    }
    $hash = hash('sha256', json_encode($hashFields, JSON_THROW_ON_ERROR));

    return in_transaction(function () use ($branch, $key, $hash, $customer, $phone, $digits, $fulfillment, $address, $notes, $lines, $table) {
        // Este bloqueo también serializa la asignación del número diario por sucursal.
        $info = branch_info($branch, true);
        $existing = query('SELECT id, request_hash, daily_number FROM orders WHERE request_key = ?', [$key])->fetch();
        if ($existing) {
            if (!hash_equals($existing['request_hash'], $hash)) {
                throw new RequestError('El pedido cambió. Revisá el carrito y probá nuevamente.', 409);
            }
            return ['id' => (int) $existing['id'], 'number' => (int) ($existing['daily_number'] ?? $existing['id']), 'branch' => $info];
        }
        $menu = query(
            'SELECT m.slug, m.name, m.category, m.available, o.label, o.price_cents
             FROM menu_items m JOIN menu_options o ON o.item_id = m.id WHERE m.branch_code = ?',
            [$branch],
        );
        $byOption = [];
        foreach ($menu as $entry) {
            $byOption[$entry['slug']][$entry['label']] = $entry;
        }
        $snapshots = [];
        $subtotal = 0;
        foreach ($lines as $line) {
            $entry = $byOption[$line['id']][$line['option']] ?? null;
            if (!$entry || !$entry['available']) {
                throw new RequestError('Algún producto u opción ya no está disponible en esta sucursal. Revisá el carrito.', 409);
            }
            $extra = extra_cents($entry['category'], $entry['label']);
            if (!$extra && ($line['cheese'] || $line['topping'])) {
                throw new RequestError('Una opción de extras cambió. Revisá el carrito.', 409);
            }
            $unit = (int) $entry['price_cents'] + $extra * ((int) $line['cheese'] + (int) $line['topping']);
            if ($unit !== $line['unit_cents']) {
                throw new RequestError('Un precio cambió. Revisá el total actualizado antes de continuar.', 409);
            }
            $subtotal += $unit * $line['qty'];
            $snapshots[] = [$entry['name'], $entry['label'], (int) $line['cheese'], (int) $line['topping'], $line['note'], $line['qty'], $unit];
        }
        $shipping = $fulfillment === 'delivery' ? DELIVERY_CENTS : 0;
        if ($subtotal + $shipping > 100_000_000) {
            throw new RequestError('El total excede el máximo para una consulta web.', 422);
        }
        $createdAt = date('Y-m-d H:i:s');
        $day = substr($createdAt, 0, 10);
        $number = 1 + (int) query(
            'SELECT MAX(daily_number) FROM orders WHERE branch_code = ? AND business_date = ?',
            [$branch, $day],
        )->fetchColumn();
        query(
            'INSERT INTO orders (branch_code, request_key, request_hash, customer, phone, phone_digits, fulfillment, address, notes,
                subtotal_cents, delivery_cents, table_number, business_date, daily_number, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$branch, $key, $hash, $customer, $phone, $digits, $fulfillment, $address, $notes, $subtotal, $shipping,
                $table, $day, $number, $createdAt],
        );
        $id = (int) db()->lastInsertId();
        foreach ($snapshots as $line) {
            query(
                'INSERT INTO order_lines (order_id, product_name, option_label, extra_cheese, extra_topping, topping_note, quantity, unit_cents)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$id, ...$line],
            );
        }
        return ['id' => $id, 'number' => $number, 'branch' => $info];
    });
}
