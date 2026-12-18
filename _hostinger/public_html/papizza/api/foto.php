<?php
declare(strict_types=1);

require dirname(__DIR__, 3) . '/papizza-private/bootstrap.php';
header('X-Content-Type-Options: nosniff');
try {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $photo = $id ? query('SELECT photo_mime, photo_data FROM menu_items WHERE id = ?', [$id])->fetch() : false;
    if (!$photo || !$photo['photo_data'] || !in_array($photo['photo_mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $photo['photo_mime']);
    header('Cache-Control: no-cache');
    echo $photo['photo_data'];
} catch (Throwable $error) {
    request_error_text($error);
    http_response_code(503);
}
