-- Papizza. Importar en una base vacía creada en hPanel.
SET NAMES utf8mb4;

CREATE TABLE branches (
  code VARCHAR(12) CHARACTER SET ascii PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  whatsapp VARCHAR(15) CHARACTER SET ascii NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_code VARCHAR(12) CHARACTER SET ascii NOT NULL,
  username VARCHAR(50) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  UNIQUE KEY branch_username (branch_code, username),
  FOREIGN KEY (branch_code) REFERENCES branches (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_limits (
  scope CHAR(64) CHARACTER SET ascii PRIMARY KEY,
  attempts SMALLINT UNSIGNED NOT NULL,
  expires_at INT UNSIGNED NOT NULL,
  INDEX expires (expires_at)
) ENGINE=InnoDB;

CREATE TABLE menu_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_code VARCHAR(12) CHARACTER SET ascii NOT NULL,
  slug VARCHAR(96) CHARACTER SET ascii NOT NULL,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(350) NOT NULL,
  category ENUM('pizzas','complementos','combos') NOT NULL,
  available TINYINT(1) NOT NULL DEFAULT 1,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  asset VARCHAR(96) CHARACTER SET ascii DEFAULT NULL,
  photo_mime VARCHAR(32) CHARACTER SET ascii DEFAULT NULL,
  photo_data MEDIUMBLOB DEFAULT NULL,
  UNIQUE KEY branch_slug (branch_code, slug),
  INDEX branch_display (branch_code, position, id),
  FOREIGN KEY (branch_code) REFERENCES branches (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE menu_options (
  item_id INT UNSIGNED NOT NULL,
  label VARCHAR(48) NOT NULL,
  price_cents INT UNSIGNED NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (item_id, label),
  FOREIGN KEY (item_id) REFERENCES menu_items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  branch_code VARCHAR(12) CHARACTER SET ascii NOT NULL,
  request_key CHAR(36) CHARACTER SET ascii NOT NULL UNIQUE,
  request_hash CHAR(64) CHARACTER SET ascii NOT NULL,
  customer VARCHAR(80) NOT NULL,
  phone VARCHAR(25) NOT NULL,
  phone_digits VARCHAR(15) CHARACTER SET ascii NOT NULL,
  fulfillment ENUM('pickup','delivery','dine_in') NOT NULL,
  table_number TINYINT UNSIGNED DEFAULT NULL,
  business_date DATE DEFAULT NULL,
  daily_number INT UNSIGNED DEFAULT NULL,
  address VARCHAR(400) NOT NULL,
  notes VARCHAR(300) NOT NULL,
  subtotal_cents INT UNSIGNED NOT NULL,
  delivery_cents INT UNSIGNED NOT NULL,
  status ENUM('pendiente','confirmado','preparacion','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX branch_recency (branch_code, id),
  INDEX branch_status (branch_code, status, id),
  UNIQUE KEY branch_daily_number (branch_code, business_date, daily_number),
  FOREIGN KEY (branch_code) REFERENCES branches (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_lines (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_name VARCHAR(100) NOT NULL,
  option_label VARCHAR(48) NOT NULL,
  extra_cheese TINYINT(1) NOT NULL,
  extra_topping TINYINT(1) NOT NULL,
  topping_note VARCHAR(80) NOT NULL,
  quantity TINYINT UNSIGNED NOT NULL,
  unit_cents INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO branches (code, name, whatsapp) VALUES
('centro', 'Centro', '50498844211'),
('picota', 'La Picota', '50487688118');

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'pepperoni', 'Pepperoni', 'Queso mozzarella y pepperoni.', 'pizzas', '1', 'pepperoni.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Personal', 8900, 0), (@item, 'Mediana', 14900, 1), (@item, 'Gigante', 29900, 2);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'deluxe', 'Pizza Deluxe', 'Mozzarella, pepperoni, chorizo italiano, jamón, aceitunas negras, champiñones y cebolla.', 'pizzas', '2', 'deluxe.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Personal', 11900, 0), (@item, 'Mediana', 28900, 1), (@item, 'Gigante', 38900, 2);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'papizza', 'Papizza', 'Mozzarella, chorizo cervecero, tocino, champiñones y cebolla.', 'pizzas', '3', 'papizza.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 29900, 0), (@item, 'Gigante', 35900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'tres-carnes', 'Tres carnes', 'Mozzarella, pepperoni, jamón y chorizo italiano.', 'pizzas', '4', 'tres-carnes.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Personal', 10900, 0), (@item, 'Mediana', 20900, 1), (@item, 'Gigante', 34900, 2);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'hawaiana', 'Hawaiana', 'Mozzarella, piña y jamón.', 'pizzas', '5', 'hawaiana.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Personal', 9900, 0), (@item, 'Mediana', 18900, 1), (@item, 'Gigante', 34900, 2);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'vegetariana', 'Vegetariana', 'Mozzarella, aceitunas negras, cebolla, chile, tomate y champiñones.', 'pizzas', '6', 'vegetariana.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 21900, 0), (@item, 'Gigante', 35900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'full-cheese', 'Full Cheese', 'Mozzarella y jamón, según la descripción del menú original.', 'pizzas', '7', 'full-cheese.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 29900, 0), (@item, 'Gigante', 37900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'mega', 'Mega Pizza', 'Mozzarella, pecorino y cheddar, según la descripción del menú original.', 'pizzas', '8', 'mega.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 29900, 0), (@item, 'Gigante', 39900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'jalapena', 'Jalapeña', 'Jalapeño, jamón, chorizo italiano y pepperoni.', 'pizzas', '9', 'jalapena.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 24900, 0), (@item, 'Gigante', 34900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'champinones', 'Champiñones', 'Mozzarella, pepperoni y champiñones.', 'pizzas', '10', 'champinones.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 21900, 0), (@item, 'Gigante', 35900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'mixta', 'Pizza mixta', 'Mitad pepperoni y mitad jamón.', 'pizzas', '11', 'mixta.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 14900, 0), (@item, 'Gigante', 29900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'alitas', 'Alitas', 'La orden de 6 unidades incluye papas wedge.', 'complementos', '12', 'alitas.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '6 unidades', 18900, 0), (@item, '12 unidades', 27900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'pechurricas', 'Pechurricas', 'Con papas wedge en la orden de 6 unidades y salsa ranch según el menú.', 'complementos', '13', 'pechurricas.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '6 unidades', 18900, 0), (@item, '12 unidades', 27900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'chicken', 'Chicken Fingers', 'Con papas wedge en la orden de 6 unidades y salsa ranch según el menú.', 'complementos', '14', 'chicken.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '6 unidades', 18900, 0), (@item, '12 unidades', 27900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'mozzarella', 'Mozzarella sticks', 'Palitos de queso acompañados de salsa ranch.', 'complementos', '15', 'mozzarella.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '6 unidades', 11900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'wedge', 'Papas wedge', 'Papas en gajo sazonadas con especias.', 'complementos', '16', 'wedge.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '1 orden', 8900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'pan', 'Pan de ajo', 'Pan de ajo crujiente.', 'complementos', '17', 'pan.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '3 unidades', 5900, 0), (@item, '6 unidades', 9900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'ranch', 'Salsa ranch', 'Salsa ranch para acompañar.', 'complementos', '18', 'ranch.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '1 porción', 2000, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'combo-personal', 'Combo personal', '1 pizza de pepperoni, 3 panes de ajo y 1 refresco portátil.', 'combos', '19', 'combo-personal.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 15900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'combo-especial-personal', 'Especial personal', '1 pizza personal Deluxe, 3 panes de ajo y 1 refresco portátil.', 'combos', '20', 'combo-especial-personal.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 18500, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'combo-clasico-mediano', 'Clásico mediano', '1 pizza mediana de pepperoni o jamón, 3 panes de ajo y 2 refrescos portátiles.', 'combos', '21', 'combo-clasico-mediano.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 24900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'combo-especial-mediano', 'Especial mediano', '1 mediana Deluxe, 6 alitas y 1 refresco de 2 litros.', 'combos', '22', 'combo-especial-mediano.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 50900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'combo-familiar', 'Familiar clásico', '1 pizza de pepperoni, 6 panes de ajo y 1 refresco de 2 litros.', 'combos', '23', 'combo-familiar.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 42900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('centro', 'combo-especial-familiar', 'Especial familiar', '1 gigante Deluxe, 12 pechurricas, 6 panes de ajo y 1 refresco de 2 litros.', 'combos', '24', 'combo-especial-familiar.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 73900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'pepperoni', 'Pepperoni', 'Queso mozzarella y pepperoni.', 'pizzas', '1', 'pepperoni.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Personal', 8900, 0), (@item, 'Mediana', 14900, 1), (@item, 'Gigante', 29900, 2);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'deluxe', 'Pizza Deluxe', 'Mozzarella, pepperoni, chorizo italiano, jamón, aceitunas negras, champiñones y cebolla.', 'pizzas', '2', 'deluxe.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Personal', 11900, 0), (@item, 'Mediana', 28900, 1), (@item, 'Gigante', 38900, 2);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'papizza', 'Papizza', 'Mozzarella, chorizo cervecero, tocino, champiñones y cebolla.', 'pizzas', '3', 'papizza.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 29900, 0), (@item, 'Gigante', 35900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'tres-carnes', 'Tres carnes', 'Mozzarella, pepperoni, jamón y chorizo italiano.', 'pizzas', '4', 'tres-carnes.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Personal', 10900, 0), (@item, 'Mediana', 20900, 1), (@item, 'Gigante', 34900, 2);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'hawaiana', 'Hawaiana', 'Mozzarella, piña y jamón.', 'pizzas', '5', 'hawaiana.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Personal', 9900, 0), (@item, 'Mediana', 18900, 1), (@item, 'Gigante', 34900, 2);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'vegetariana', 'Vegetariana', 'Mozzarella, aceitunas negras, cebolla, chile, tomate y champiñones.', 'pizzas', '6', 'vegetariana.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 21900, 0), (@item, 'Gigante', 35900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'full-cheese', 'Full Cheese', 'Mozzarella y jamón, según la descripción del menú original.', 'pizzas', '7', 'full-cheese.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 29900, 0), (@item, 'Gigante', 37900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'mega', 'Mega Pizza', 'Mozzarella, pecorino y cheddar, según la descripción del menú original.', 'pizzas', '8', 'mega.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 29900, 0), (@item, 'Gigante', 39900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'jalapena', 'Jalapeña', 'Jalapeño, jamón, chorizo italiano y pepperoni.', 'pizzas', '9', 'jalapena.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 24900, 0), (@item, 'Gigante', 34900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'champinones', 'Champiñones', 'Mozzarella, pepperoni y champiñones.', 'pizzas', '10', 'champinones.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 21900, 0), (@item, 'Gigante', 35900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'mixta', 'Pizza mixta', 'Mitad pepperoni y mitad jamón.', 'pizzas', '11', 'mixta.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Mediana', 14900, 0), (@item, 'Gigante', 29900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'alitas', 'Alitas', 'La orden de 6 unidades incluye papas wedge.', 'complementos', '12', 'alitas.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '6 unidades', 18900, 0), (@item, '12 unidades', 27900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'pechurricas', 'Pechurricas', 'Con papas wedge en la orden de 6 unidades y salsa ranch según el menú.', 'complementos', '13', 'pechurricas.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '6 unidades', 18900, 0), (@item, '12 unidades', 27900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'chicken', 'Chicken Fingers', 'Con papas wedge en la orden de 6 unidades y salsa ranch según el menú.', 'complementos', '14', 'chicken.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '6 unidades', 18900, 0), (@item, '12 unidades', 27900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'mozzarella', 'Mozzarella sticks', 'Palitos de queso acompañados de salsa ranch.', 'complementos', '15', 'mozzarella.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '6 unidades', 11900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'wedge', 'Papas wedge', 'Papas en gajo sazonadas con especias.', 'complementos', '16', 'wedge.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '1 orden', 8900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'pan', 'Pan de ajo', 'Pan de ajo crujiente.', 'complementos', '17', 'pan.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '3 unidades', 5900, 0), (@item, '6 unidades', 9900, 1);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'ranch', 'Salsa ranch', 'Salsa ranch para acompañar.', 'complementos', '18', 'ranch.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, '1 porción', 2000, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'combo-personal', 'Combo personal', '1 pizza de pepperoni, 3 panes de ajo y 1 refresco portátil.', 'combos', '19', 'combo-personal.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 15900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'combo-especial-personal', 'Especial personal', '1 pizza personal Deluxe, 3 panes de ajo y 1 refresco portátil.', 'combos', '20', 'combo-especial-personal.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 18500, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'combo-clasico-mediano', 'Clásico mediano', '1 pizza mediana de pepperoni o jamón, 3 panes de ajo y 2 refrescos portátiles.', 'combos', '21', 'combo-clasico-mediano.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 24900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'combo-especial-mediano', 'Especial mediano', '1 mediana Deluxe, 6 alitas y 1 refresco de 2 litros.', 'combos', '22', 'combo-especial-mediano.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 50900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'combo-familiar', 'Familiar clásico', '1 pizza de pepperoni, 6 panes de ajo y 1 refresco de 2 litros.', 'combos', '23', 'combo-familiar.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 42900, 0);

INSERT INTO menu_items (branch_code, slug, name, description, category, position, asset) VALUES ('picota', 'combo-especial-familiar', 'Especial familiar', '1 gigante Deluxe, 12 pechurricas, 6 panes de ajo y 1 refresco de 2 litros.', 'combos', '24', 'combo-especial-familiar.webp');
SET @item = LAST_INSERT_ID();
INSERT INTO menu_options (item_id, label, price_cents, position) VALUES (@item, 'Combo', 73900, 0);
