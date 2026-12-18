# Papizza en Hostinger

Cada QR abre el catálogo de su sucursal e identifica una mesa del 1 al 5. El cliente puede dejar su nombre en blanco y enviar el pedido al panel de la sucursal. Los pedidos desde el menú general permiten recogida o envío a domicilio y continúan por WhatsApp.

Cada sucursal numera sus pedidos desde 1 en su primer pedido del día, según la hora de Honduras. El panel muestra la fecha junto al número. El historial anterior a la actualización conserva los números que ya tenía.

## Archivos y base de datos

1. Usá PHP 8.2 o superior con PDO MySQL. Copiá `public_html/papizza/` en la carpeta pública de tu dominio. Copiá la carpeta [assets](../assets) del repositorio dentro de `public_html/papizza/` para instalar las imágenes, el menú y el video.
2. Colocá `papizza-private/` junto a `public_html/`. En una instalación nueva, copiá `papizza-private/config.example.php` como `papizza-private/config.php` y completá la conexión a MySQL y la clave de instalación de al menos 24 caracteres en Hostinger.
3. Para una base nueva, importá [papizza.sql](base-de-datos/papizza.sql) y abrí `/papizza/instalar.php` para crear el acceso a cada sucursal. Para una base anterior a esta actualización, respaldala y aplicá [actualizar-mesas.sql](base-de-datos/actualizar-mesas.sql) una vez antes de publicar el PHP actualizado. Si la actualización de mesas ya está instalada, usá la configuración y la base de datos existentes.

## Enlaces

- [Centro, Mesa 1](https://skystudio.es/papizza/?sucursal=centro&mesa=1#menu) · [Panel Centro](https://skystudio.es/papizza/admin/centro/)
- [La Picota, Mesa 1](https://skystudio.es/papizza/?sucursal=picota&mesa=1#menu) · [Panel La Picota](https://skystudio.es/papizza/admin/la-picota/)

Cambiá `mesa=1` por el número de mesa correspondiente, del 1 al 5. Los pedidos de mesa aparecen en **Pendientes** en el panel.
