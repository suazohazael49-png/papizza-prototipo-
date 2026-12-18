<?php
declare(strict_types=1);

$private = dirname(__DIR__, 3) . '/papizza-private/';
require $private . 'bootstrap.php';
require $private . 'orders.php';
json_endpoint('POST', fn() => save_order(read_order_json()));
