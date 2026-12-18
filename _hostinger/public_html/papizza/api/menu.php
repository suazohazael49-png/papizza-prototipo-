<?php
declare(strict_types=1);

$private = dirname(__DIR__, 3) . '/papizza-private/';
require $private . 'bootstrap.php';
require $private . 'catalog.php';
json_endpoint('GET', fn() => branch_menu(input_text($_GET['branch'] ?? 'picota', 12, 'sucursal', true)));
