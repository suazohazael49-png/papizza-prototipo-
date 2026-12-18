<?php
declare(strict_types=1);

$private = dirname(__DIR__, 2) . '/papizza-private/';
require $private . 'bootstrap.php';
require $private . 'layout.php';
start_panel_session('papizza_setup');
$error = '';
$installed = false;
$ready = false;
try {
    $installed = (int) query('SELECT COUNT(DISTINCT branch_code) FROM admin_users')->fetchColumn() === 2;
    $setupKey = (string) settings()['setup_key'];
    $ready = strlen($setupKey) >= 24;
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed && $ready) {
        check_csrf();
        if (!hash_equals($setupKey, input_text($_POST['setup_key'] ?? null, 160, 'clave de instalación', true))) {
            throw new RequestError('La clave de instalación es incorrecta.', 403);
        }
        $accounts = [];
        foreach (BRANCH_PATHS as $code => $path) {
            $username = input_text($_POST[$code . '_user'] ?? null, 50, 'usuario', true);
            $pass = $_POST[$code . '_password'] ?? '';
            if (!preg_match('/\A[a-zA-Z0-9_.-]{3,50}\z/', $username) || !is_string($pass) || strlen($pass) < 12 || strlen($pass) > 72 || str_contains($pass, "\0")) {
                throw new RequestError('Usá un usuario de 3 a 50 caracteres sin espacios y una contraseña de 12 a 72 caracteres simples.', 422);
            }
            $accounts[$code] = [$username, password_hash($pass, PASSWORD_DEFAULT)];
        }
        in_transaction(function () use ($accounts) {
            branch_info('centro', true);
            branch_info('picota', true);
            if (query('SELECT id FROM admin_users LIMIT 1 FOR UPDATE')->fetch()) {
                throw new RequestError('Las cuentas de Papizza ya fueron creadas.', 409);
            }
            foreach ($accounts as $branch => [$username, $hash]) {
                query('INSERT INTO admin_users (branch_code, username, password_hash) VALUES (?, ?, ?)', [$branch, $username, $hash]);
            }
        });
        header('Location: instalar.php', true, 303);
        exit;
    }
} catch (Throwable $failure) {
    $error = request_error_text($failure);
}
page_head('Configurar accesos', 'admin/', './');
?>
<main class="wrap narrow">
 <section class="box">
  <h1>Accesos de Papizza</h1>
  <?php banner($error); ?>
  <?php if ($installed): ?>
   <p>Los dos paneles ya tienen sus cuentas. Guardá los enlaces de cada sucursal.</p>
   <div class="actions"><a class="btn" href="admin/centro/">Panel Centro</a><a class="btn outline" href="admin/la-picota/">Panel La Picota</a></div>
  <?php elseif ($ready): ?>
   <p>Creá una cuenta inicial para cada sucursal.</p>
   <form method="post" class="stack">
    <?= csrf_input() ?>
    <label>Clave de instalación<input name="setup_key" type="password" autocomplete="off" required maxlength="160"></label>
    <?php foreach (['centro'=>'Centro','picota'=>'La Picota'] as $code => $label): ?>
     <fieldset><legend><?= h($label) ?></legend>
      <label>Usuario de <?= h($label) ?><input name="<?= h($code) ?>_user" autocomplete="off" required minlength="3" maxlength="50" pattern="[a-zA-Z0-9_.\-]+"></label>
      <label>Contraseña de <?= h($label) ?><input name="<?= h($code) ?>_password" type="password" autocomplete="new-password" required minlength="12" maxlength="72"></label>
     </fieldset>
    <?php endforeach; ?>
    <button class="btn" type="submit">Crear accesos</button>
   </form>
  <?php else: ?>
   <p>Importá el SQL y completá <code>papizza-private/config.php</code> con los datos de la base y una clave de instalación de al menos 24 caracteres.</p>
  <?php endif; ?>
 </section>
</main></body></html>
