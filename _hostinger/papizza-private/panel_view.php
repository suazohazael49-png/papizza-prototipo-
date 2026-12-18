<?php page_head('Panel ' . $branchName, '../', '../../'); ?>
<?php if (!$loggedIn): ?>
<main class="wrap narrow">
 <section class="box login">
  <h1><?= h($branchName) ?></h1>
  <p>Ingresá a los pedidos y al catálogo de esta sucursal.</p>
  <?php banner($error); ?>
  <form method="post" class="stack">
   <?= csrf_input() ?>
   <input type="hidden" name="action" value="login">
   <label>Usuario<input name="username" autocomplete="username" required maxlength="50"></label>
   <label>Contraseña<input name="password" type="password" autocomplete="current-password" required maxlength="72"></label>
   <button class="btn" type="submit">Entrar</button>
  </form>
 </section>
</main>
<?php else: ?>
<main class="wrap dashboard">
 <nav class="navigation" aria-label="Panel de sucursal">
  <a href="./" <?= $section === 'orders' ? 'aria-current="page"' : '' ?>>Pedidos</a>
  <a href="?seccion=menu" <?= $section === 'menu' ? 'aria-current="page"' : '' ?>>Productos</a>
  <form method="post"><?= csrf_input() ?><button class="text-button" name="action" value="logout">Salir</button></form>
 </nav>
 <?php banner($error, $notice); ?>
 <?php if ($section === 'orders'): ?>
  <div class="heading"><div><h1>Pedidos de <?= h($branchName) ?></h1><p>La numeración de esta sucursal empieza en 1 cada día.</p></div><a class="btn outline" href="?<?= h(http_build_query(['estado'=>$state,'buscar'=>$find,'pagina'=>$page])) ?>">Actualizar</a></div>
  <div class="filters">
   <nav class="tabs" aria-label="Estado de los pedidos">
    <?php foreach (ORDER_STATUS + ['todos' => 'Todos'] as $code => $label): ?>
     <a href="?<?= h(http_build_query(['estado'=>$code,'buscar'=>$find])) ?>" <?= $code === $state ? 'aria-current="page"' : '' ?>><?= h($label) ?></a>
    <?php endforeach; ?>
   </nav>
   <form class="search" method="get">
    <input type="hidden" name="estado" value="<?= h($state) ?>"><label class="sr-only" for="buscar">Buscar pedidos</label>
    <input id="buscar" type="search" name="buscar" placeholder="Nombre, teléfono o #pedido" value="<?= h($find) ?>" maxlength="80">
    <button type="submit" class="btn outline">Buscar</button>
   </form>
  </div>
  <?php if (!$orders): ?><p class="box empty">No hay pedidos en esta vista.</p><?php endif; ?>
  <div class="order-grid">
  <?php foreach ($orders as $order): ?>
   <?php $tableOrder = $order['fulfillment'] === 'dine_in'; ?>
   <article class="box order">
    <div class="order-head"><div><h2>Pedido #<?= h($order['daily_number'] ?? $order['id']) ?><?php if ($tableOrder): ?> · Mesa <?= h($order['table_number']) ?><?php endif; ?></h2><time><?= h(date('d/m/Y · g:i a', strtotime($order['created_at']))) ?></time></div><span class="pill <?= h($order['status']) ?>"><?= h(ORDER_STATUS[$order['status']]) ?></span></div>
    <dl class="order-data">
     <div><dt>Cliente</dt><dd><?= h($order['customer'] ?: 'Sin nombre') ?></dd></div>
     <?php if (!$tableOrder): ?>
      <div><dt>Teléfono</dt><dd><?= h($order['phone']) ?></dd></div>
      <div><dt>Modalidad</dt><dd><?= $order['fulfillment'] === 'delivery' ? 'Envío a domicilio' : 'Recogida' ?></dd></div>
     <?php endif; ?>
    </dl>
    <?php if ($order['address'] !== ''): ?><p class="note"><strong>Dirección</strong> <?= h($order['address']) ?></p><?php endif; ?>
    <ul class="lines">
    <?php foreach ($items[$order['id']] ?? [] as $item): ?>
     <li><div><strong><?= h($item['quantity']) ?> × <?= h($item['product_name']) ?></strong><small><?= h($item['option_label']) ?><?= $item['extra_cheese'] ? ' · Orilla de queso extra' : '' ?><?= $item['extra_topping'] ? ' · Topping extra' : '' ?><?= $item['topping_note'] !== '' ? ' (' . h($item['topping_note']) . ')' : '' ?></small></div><span><?= h(money($item['quantity'] * $item['unit_cents'])) ?></span></li>
    <?php endforeach; ?>
    </ul>
    <?php if ($order['notes'] !== ''): ?><p class="note"><strong>Notas</strong> <?= h($order['notes']) ?></p><?php endif; ?>
    <div class="order-total"><?php if (!$tableOrder): ?><span>Envío estimado <?= h(money((int) $order['delivery_cents'])) ?></span><?php endif; ?><strong>Total <?= h(money($order['subtotal_cents'] + $order['delivery_cents'])) ?></strong></div>
    <form class="status-form" method="post">
     <?= csrf_input() ?><input type="hidden" name="id" value="<?= h($order['id']) ?>">
     <label>Estado <select name="status"><?php foreach (ORDER_STATUS as $code => $label): ?><option value="<?= h($code) ?>" <?= $order['status'] === $code ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
     <button type="submit" class="btn outline" name="action" value="status">Guardar estado</button>
    </form>
    <?php if (!$tableOrder): ?>
    <?php $message = reply_text($order, $branchName, $items[$order['id']] ?? []); ?>
    <details class="reply" open>
     <summary>Mensaje al cliente</summary>
     <label class="sr-only" for="reply-<?= h($order['id']) ?>">Respuesta del pedido <?= h($order['id']) ?></label>
     <textarea id="reply-<?= h($order['id']) ?>" rows="7"><?= h($message) ?></textarea>
     <div class="actions">
      <button class="btn outline" type="button" data-copy-reply hidden>Copiar detalle</button>
      <a class="btn" data-phone="<?= h($order['phone_digits']) ?>" target="_blank" rel="noopener noreferrer" href="<?= h('https://wa.me/' . $order['phone_digits'] . '?text=' . rawurlencode($message)) ?>">Responder por WhatsApp ↗</a>
     </div>
     <p class="note" data-reply-status role="status" hidden></p>
    </details>
    <?php endif; ?>
   </article>
  <?php endforeach; ?>
  </div>
  <?php if ($pages > 1): ?>
   <nav class="pagination" aria-label="Páginas de pedidos">
    <?php if ($page > 1): ?><a href="?<?= h(http_build_query(['estado'=>$state,'buscar'=>$find,'pagina'=>$page-1])) ?>">← Anterior</a><?php endif; ?>
    <span>Página <?= h($page) ?> de <?= h($pages) ?></span>
    <?php if ($page < $pages): ?><a href="?<?= h(http_build_query(['estado'=>$state,'buscar'=>$find,'pagina'=>$page+1])) ?>">Siguiente →</a><?php endif; ?>
   </nav>
  <?php endif; ?>
 <?php else: ?>
  <div class="heading"><div><h1>Menú de <?= h($branchName) ?></h1><p>Actualizá precios y disponibilidad de esta sucursal.</p></div><a class="btn" href="?seccion=menu&amp;nuevo=1#editor">Añadir producto</a></div>
  <?php if ($editing): ?>
   <section class="box editor" id="editor">
    <div class="heading"><h2><?= $editing['id'] ? 'Editar producto' : 'Nuevo producto' ?></h2><a href="?seccion=menu">Volver al menú</a></div>
    <form class="stack" method="post" enctype="multipart/form-data">
     <?= csrf_input() ?><input type="hidden" name="id" value="<?= h($editing['id']) ?>">
     <div class="form-grid"><label>Nombre <input name="name" value="<?= h($editing['name']) ?>" required maxlength="100"></label>
     <label>Categoría <select name="category"><?php foreach (MENU_CATEGORIES as $code => $label): ?><option value="<?= h($code) ?>" <?= $code === $editing['category'] ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label></div>
     <label>Descripción <textarea name="description" rows="2" maxlength="350"><?= h($editing['description']) ?></textarea></label>
     <fieldset><legend>Tamaños y precios</legend><div class="option-list">
      <?php foreach ($editing['options'] ?: [['label'=>'','price_cents'=>null]] as $option): ?>
       <div class="option-row"><label>Opción <input name="label[]" value="<?= h($option['label']) ?>" placeholder="Ej. Mediana" maxlength="48"></label>
       <label>Precio en L <input name="price[]" value="<?= h($option['price'] ?? ($option['price_cents'] !== null ? number_format($option['price_cents']/100, 2, '.', '') : '')) ?>" inputmode="decimal" maxlength="7" placeholder="Ej. 149"></label>
       <button type="button" class="btn outline remove-option">Quitar</button></div>
      <?php endforeach; ?>
     </div><button type="button" class="btn outline" id="add-option">Añadir opción</button></fieldset>
     <label>Foto <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG o WebP de hasta 2 MB.</small></label>
     <label class="check"><input type="checkbox" name="available" <?= $editing['available'] ? 'checked' : '' ?>> Disponible en <?= h($branchName) ?></label>
     <button class="btn" type="submit" name="action" value="save-product">Guardar producto</button>
    </form>
   </section>
  <?php endif; ?>
  <div class="box catalog">
   <?php foreach ($menu as $product): ?>
    <article class="catalog-line">
     <div><h2><?= h($product['name']) ?></h2><p><?= h(MENU_CATEGORIES[$product['category']]) ?> · Desde <?= h(money((int) $product['price_cents'])) ?></p></div>
     <div class="actions"><span class="pill <?= $product['available'] ? 'confirmado' : 'cancelado' ?>"><?= $product['available'] ? 'Disponible' : 'No disponible' ?></span>
      <a class="btn outline" href="?seccion=menu&amp;editar=<?= h($product['id']) ?>#editor">Editar</a>
      <form method="post" action="?seccion=menu"><?= csrf_input() ?><input type="hidden" name="id" value="<?= h($product['id']) ?>"><input type="hidden" name="available" value="<?= $product['available'] ? '0' : '1' ?>"><button class="btn outline" type="submit" name="action" value="availability"><?= $product['available'] ? 'Marcar agotado' : 'Volver a ofrecer' ?></button></form>
     </div>
    </article>
   <?php endforeach; ?>
  </div>
 <?php endif; ?>
</main>
<?php endif; ?>
</body></html>
