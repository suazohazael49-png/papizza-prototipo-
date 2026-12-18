<?php
declare(strict_types=1);

function page_head(string $title, string $assetPrefix, string $publicPath): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('X-Frame-Options: DENY');
    ?>
<!doctype html>
<html lang="es-HN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= h($title) ?> · Papizza</title>
<link rel="icon" href="<?= h($publicPath) ?>assets/symbol-red.png">
<link rel="stylesheet" href="<?= h($assetPrefix) ?>panel.css">
<script src="<?= h($assetPrefix) ?>panel.js?v=2" defer></script>
</head>
<body>
<header class="top"><div class="wrap top-inner"><a class="logo" href="<?= h($publicPath) ?>"><img src="<?= h($publicPath) ?>assets/brand-cream.png" alt="Papizza" width="130" height="58"></a><span><?= h($title) ?></span></div></header>
    <?php
}

function banner(string $error, string $notice = ''): void
{
    if ($error !== '') {
        echo '<p class="message error" role="alert">' . h($error) . '</p>';
    }
    if ($notice !== '') {
        echo '<p class="message" role="status">' . h($notice) . '</p>';
    }
}
