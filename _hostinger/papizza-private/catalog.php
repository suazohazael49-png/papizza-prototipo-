<?php
declare(strict_types=1);

function branch_menu(string $branch): array
{
    $info = branch_info($branch);
    $options = query(
        'SELECT o.item_id, o.label, o.price_cents FROM menu_options o
         JOIN menu_items m ON m.id = o.item_id WHERE m.branch_code = ? ORDER BY o.item_id, o.position',
        [$branch],
    );
    $prices = [];
    foreach ($options as $option) {
        $prices[$option['item_id']][] = [$option['label'], (int) $option['price_cents'] / 100];
    }
    $products = [];
    $items = query(
        'SELECT id, slug, name, description, category, available, asset, photo_data IS NOT NULL AS has_photo
         FROM menu_items WHERE branch_code = ? ORDER BY position, id',
        [$branch],
    );
    foreach ($items as $item) {
        if (empty($prices[$item['id']])) {
            continue;
        }
        $asset = $item['asset'];
        $image = $item['has_photo'] ? 'api/foto.php?id=' . $item['id'] : 'assets/brand-red.png';
        if (!$item['has_photo'] && is_string($asset) && preg_match('/\A[a-z0-9-]+\.webp\z/', $asset)) {
            $image = 'assets/' . $asset;
        }
        $products[] = [
            'id' => $item['slug'], 'name' => $item['name'], 'desc' => $item['description'],
            'cat' => $item['category'], 'available' => (bool) $item['available'],
            'image' => $image, 'options' => $prices[$item['id']],
        ];
    }
    return ['branch' => $info['name'], 'products' => $products];
}
