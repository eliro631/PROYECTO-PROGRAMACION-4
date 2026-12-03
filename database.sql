CREATE DATABASE IF NOT EXISTS cineplex
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cineplex;

CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) NOT NULL,
  cedula VARCHAR(30) NOT NULL,
  fecha_nacimiento DATE NOT NULL,
  email VARCHAR(150) NOT NULL,
  password VARCHAR(255) NOT NULL,
  rol ENUM('usuario', 'admin') NOT NULL DEFAULT 'usuario',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_usuarios_email (email),
  UNIQUE KEY uq_usuarios_cedula (cedula)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS peliculas (
  slug VARCHAR(80) PRIMARY KEY,
  nombre VARCHAR(180) NOT NULL,
  genero VARCHAR(180) NOT NULL DEFAULT '',
  duracion VARCHAR(40) NOT NULL DEFAULT '',
  clasificacion VARCHAR(20) NOT NULL DEFAULT '',
  sinopsis TEXT NOT NULL,
  imagen_url VARCHAR(500) NOT NULL DEFAULT '',
  trailer_id VARCHAR(40) NOT NULL DEFAULT '',
  estado ENUM('activa', 'inactiva') NOT NULL DEFAULT 'activa',
  precio_normal DECIMAL(10,2) NOT NULL DEFAULT 7.00,
  precio_vip DECIMAL(10,2) NOT NULL DEFAULT 10.00,
  precio_4d DECIMAL(10,2) NOT NULL DEFAULT 12.50,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cartelera (
  pelicula_slug VARCHAR(80) PRIMARY KEY,
  estado ENUM('activa', 'inactiva') NOT NULL DEFAULT 'activa',
  fecha_publicacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cartelera_pelicula FOREIGN KEY (pelicula_slug)
    REFERENCES peliculas(slug) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS funciones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pelicula_slug VARCHAR(80) NOT NULL,
  fecha DATE NOT NULL,
  hora TIME NOT NULL,
  tipo ENUM('normal', 'vip', '4d') NOT NULL,
  sala VARCHAR(100) NOT NULL,
  estado ENUM('activa', 'cancelada') NOT NULL DEFAULT 'activa',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_funcion (pelicula_slug, fecha, hora, tipo, sala),
  KEY idx_funciones_fecha (fecha, estado),
  CONSTRAINT fk_funciones_pelicula FOREIGN KEY (pelicula_slug)
    REFERENCES peliculas(slug) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS salas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  tipo ENUM('normal', 'vip', '4d') NOT NULL DEFAULT 'normal',
  filas TINYINT UNSIGNED NOT NULL DEFAULT 4,
  asientos_por_fila TINYINT UNSIGNED NOT NULL DEFAULT 10,
  estado ENUM('activa', 'inactiva', 'mantenimiento') NOT NULL DEFAULT 'activa',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_salas_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS asientos_sala (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sala_id INT UNSIGNED NOT NULL,
  codigo VARCHAR(10) NOT NULL,
  estado ENUM('disponible', 'mantenimiento', 'deshabilitado') NOT NULL DEFAULT 'disponible',
  UNIQUE KEY uq_asiento_sala_codigo (sala_id, codigo),
  CONSTRAINT fk_asiento_sala_sala FOREIGN KEY (sala_id)
    REFERENCES salas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS snacks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(40) NOT NULL,
  nombre VARCHAR(180) NOT NULL,
  categoria VARCHAR(40) NOT NULL DEFAULT 'snacks',
  subcategoria VARCHAR(60) NOT NULL DEFAULT 'otros',
  precio DECIMAL(10,2) NOT NULL,
  descripcion TEXT NOT NULL,
  imagen_url VARCHAR(500) NOT NULL DEFAULT '',
  stock INT UNSIGNED NOT NULL DEFAULT 100,
  stock_minimo INT UNSIGNED NOT NULL DEFAULT 5,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_snacks_codigo (codigo),
  KEY idx_snacks_categoria (categoria, activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS active_carts (
  session_hash CHAR(64) PRIMARY KEY,
  usuario_id INT NULL,
  expires_at DATETIME NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_active_carts_expires (expires_at),
  CONSTRAINT fk_active_carts_user FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS active_cart_items (
  session_hash CHAR(64) NOT NULL,
  snack_id INT UNSIGNED NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  PRIMARY KEY (session_hash, snack_id),
  KEY idx_active_cart_items_snack (snack_id),
  CONSTRAINT fk_active_cart_items_cart FOREIGN KEY (session_hash)
    REFERENCES active_carts(session_hash) ON DELETE CASCADE,
  CONSTRAINT fk_active_cart_items_snack FOREIGN KEY (snack_id)
    REFERENCES snacks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promociones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  codigo VARCHAR(40) NOT NULL,
  tipo ENUM('porcentaje', 'precio_fijo') NOT NULL DEFAULT 'porcentaje',
  valor DECIMAL(10,2) NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NOT NULL,
  estado ENUM('activa', 'pausada') NOT NULL DEFAULT 'activa',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_promociones_codigo (codigo),
  KEY idx_promociones_estado_fechas (estado, fecha_inicio, fecha_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pedidos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(64) NOT NULL,
  usuario_id INT NOT NULL,
  metodo_pago VARCHAR(30) NOT NULL,
  estado ENUM('demo', 'pagado', 'cancelado') NOT NULL DEFAULT 'demo',
  subtotal DECIMAL(10,2) NOT NULL,
  tarifa DECIMAL(10,2) NOT NULL DEFAULT 0.50,
  total DECIMAL(10,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pedidos_codigo (codigo),
  KEY idx_pedidos_usuario_fecha (usuario_id, created_at),
  CONSTRAINT fk_pedidos_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS info_pedidos_peliculas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT UNSIGNED NOT NULL,
  pelicula_slug VARCHAR(80) NOT NULL,
  nombre_pelicula VARCHAR(180) NOT NULL,
  funcion_id INT UNSIGNED NOT NULL,
  fecha_funcion DATE NOT NULL,
  hora_funcion TIME NOT NULL,
  tipo_funcion ENUM('normal', 'vip', '4d') NOT NULL,
  sala VARCHAR(100) NOT NULL,
  imagen_url VARCHAR(500) NOT NULL DEFAULT '',
  cantidad INT UNSIGNED NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_info_pedidos_peliculas_pedido FOREIGN KEY (pedido_id)
    REFERENCES pedidos(id) ON DELETE CASCADE,
  CONSTRAINT fk_info_pedidos_peliculas_pelicula FOREIGN KEY (pelicula_slug)
    REFERENCES peliculas(slug) ON DELETE RESTRICT,
  CONSTRAINT fk_info_pedidos_peliculas_funcion FOREIGN KEY (funcion_id)
    REFERENCES funciones(id) ON DELETE RESTRICT,
  KEY idx_info_pedidos_peliculas_pedido (pedido_id),
  KEY idx_info_pedidos_peliculas_funcion (funcion_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS info_pedidos_snaks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id INT UNSIGNED NOT NULL,
  snack_id INT UNSIGNED NOT NULL,
  nombre_snack VARCHAR(180) NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_info_pedidos_snaks_pedido FOREIGN KEY (pedido_id)
    REFERENCES pedidos(id) ON DELETE CASCADE,
  CONSTRAINT fk_info_pedidos_snaks_snack FOREIGN KEY (snack_id)
    REFERENCES snacks(id) ON DELETE RESTRICT,
  KEY idx_info_pedidos_snaks_pedido (pedido_id),
  KEY idx_info_pedidos_snaks_snack (snack_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS boletos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_pelicula_id INT UNSIGNED NOT NULL,
  funcion_id INT UNSIGNED NOT NULL,
  asiento VARCHAR(10) NOT NULL,
  codigo VARCHAR(80) NOT NULL,
  estado ENUM('activo', 'usado', 'cancelado') NOT NULL DEFAULT 'activo',
  pdf_url VARCHAR(255) NOT NULL DEFAULT '',
  UNIQUE KEY uq_boleto_codigo (codigo),
  KEY idx_boleto_asiento_estado (funcion_id, asiento, estado),
  KEY idx_boletos_pedido_pelicula (pedido_pelicula_id),
  KEY idx_boletos_funcion (funcion_id),
  CONSTRAINT fk_boletos_pelicula FOREIGN KEY (pedido_pelicula_id)
    REFERENCES info_pedidos_peliculas(id) ON DELETE CASCADE,
  CONSTRAINT fk_boletos_funcion FOREIGN KEY (funcion_id)
    REFERENCES funciones(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categoria_estado_reembolso (
  id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(24) NOT NULL,
  nombre VARCHAR(40) NOT NULL,
  orden TINYINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_categoria_estado_reembolso_codigo (codigo),
  UNIQUE KEY uq_categoria_estado_reembolso_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categoria_estado_reembolso (codigo, nombre, orden)
VALUES
  ('en_espera', 'En espera', 1),
  ('en_revision', 'En revision', 2),
  ('cancelado', 'Cancelado', 3),
  ('aceptado', 'Aceptado', 4);

CREATE TABLE IF NOT EXISTS solicitudes_reembolso (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(32) NOT NULL,
  usuario_id INT NOT NULL,
  motivo VARCHAR(40) NOT NULL,
  descripcion VARCHAR(1000) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_solicitudes_reembolso_codigo (codigo),
  KEY idx_solicitudes_reembolso_usuario_fecha (usuario_id, created_at),
  CONSTRAINT fk_solicitudes_reembolso_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS solicitudes_reembolso_boletos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  solicitud_id INT UNSIGNED NOT NULL,
  boleto_id INT UNSIGNED NOT NULL,
  monto_solicitado DECIMAL(10,2) NOT NULL,
  estado_id TINYINT UNSIGNED NOT NULL,
  revisado_por INT NULL,
  respuesta_admin VARCHAR(500) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_solicitud_reembolso_boleto (solicitud_id, boleto_id),
  KEY idx_solicitud_reembolso_boleto (boleto_id),
  KEY idx_solicitud_reembolso_estado (estado_id, created_at),
  CONSTRAINT fk_solicitud_reembolso_boleto_solicitud FOREIGN KEY (solicitud_id)
    REFERENCES solicitudes_reembolso(id) ON DELETE CASCADE,
  CONSTRAINT fk_solicitud_reembolso_boleto_boleto FOREIGN KEY (boleto_id)
    REFERENCES boletos(id) ON DELETE RESTRICT,
  CONSTRAINT fk_solicitud_reembolso_boleto_estado FOREIGN KEY (estado_id)
    REFERENCES categoria_estado_reembolso(id) ON DELETE RESTRICT,
  CONSTRAINT fk_solicitud_reembolso_boleto_admin FOREIGN KEY (revisado_por)
    REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movimientos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  pedido_id INT UNSIGNED NULL,
  tipo VARCHAR(40) NOT NULL,
  descripcion VARCHAR(255) NOT NULL,
  monto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_movimientos_usuario_fecha (usuario_id, created_at),
  CONSTRAINT fk_movimientos_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_movimientos_pedido FOREIGN KEY (pedido_id)
    REFERENCES pedidos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_reset_codes (
  usuario_id INT PRIMARY KEY,
  codigo_hash CHAR(64) NOT NULL,
  vence_en DATETIME NOT NULL,
  intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
  verificado_en DATETIME NULL,
  CONSTRAINT fk_reset_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ventas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  codigo_transaccion VARCHAR(64) NOT NULL,
  usuario_id INT NULL,
  metodo_pago VARCHAR(50) NOT NULL,
  total_usd DECIMAL(10,2) NOT NULL,
  detalle_compra TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ventas_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_audit_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NULL,
  accion VARCHAR(80) NOT NULL,
  entidad VARCHAR(60) NOT NULL,
  entidad_id VARCHAR(80) NOT NULL DEFAULT '',
  detalles TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_admin_audit_fecha (created_at),
  KEY idx_admin_audit_admin (admin_id, created_at),
  CONSTRAINT fk_admin_audit_admin FOREIGN KEY (admin_id)
    REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_settings (
  clave VARCHAR(80) PRIMARY KEY,
  valor TEXT NOT NULL,
  actualizado_por INT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_admin_settings_admin FOREIGN KEY (actualizado_por)
    REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS verificaciones_edad (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  estado ENUM('pendiente', 'verificada', 'rechazada') NOT NULL DEFAULT 'pendiente',
  nota_admin VARCHAR(500) NOT NULL DEFAULT '',
  revisado_por INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_verificacion_edad_usuario (usuario_id),
  CONSTRAINT fk_verificacion_edad_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE CASCADE,
  CONSTRAINT fk_verificacion_edad_admin FOREIGN KEY (revisado_por)
    REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chatbot_sessions (
  session_hash CHAR(64) PRIMARY KEY,
  usuario_id INT NULL,
  estado ENUM('abierta', 'revisada') NOT NULL DEFAULT 'abierta',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_chatbot_sesion_usuario (usuario_id),
  CONSTRAINT fk_chatbot_sesion_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chatbot_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_hash CHAR(64) NOT NULL,
  usuario_id INT NULL,
  role ENUM('user', 'assistant') NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_chatbot_session_fecha (session_hash, created_at),
  CONSTRAINT fk_chatbot_mensaje_sesion FOREIGN KEY (session_hash)
    REFERENCES chatbot_sessions(session_hash) ON DELETE CASCADE,
  CONSTRAINT fk_chatbot_usuario FOREIGN KEY (usuario_id)
    REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO peliculas
  (slug, nombre, genero, duracion, clasificacion, sinopsis, imagen_url, trailer_id, estado)
VALUES
  ('scary-movie', 'Scary Movie', 'Comedia / Parodia', '1h 28m', '+16', 'Una parodia de los grandes éxitos del cine de terror.', '../assets/img/peliculas/scary-movie.jpg', 'h24CFpQkWDU', 'activa'),
  ('papita-2', 'Papita, Maní y Tostón 2', 'Comedia / Romance', '1h 55m', 'ATP', 'Andrés y Julissa enfrentan el reto de criar a su hijo entre sus equipos de béisbol.', '../assets/img/peliculas/papita-2.jpg', 'lW49mJzYgM0', 'activa'),
  ('oppenheimer', 'Oppenheimer', 'Drama / Historia', '3h 00m', '+16', 'Historia del físico J. Robert Oppenheimer y el proyecto Manhattan.', '../assets/img/peliculas/oppenheimer.jpg', 'uYPbbksJxIg', 'activa'),
  ('proyecto-x', 'Proyecto X', 'Comedia / Fiesta', '1h 28m', '+18', 'Una fiesta de cumpleaños se descontrola durante una noche inolvidable.', '../assets/img/peliculas/proyecto-x.jpg', '15YpB34A0Xg', 'activa'),
  ('avengers-doomsday', 'Avengers: Doomsday', 'Acción / Ciencia ficción', '2h 35m', '+13', 'Los Vengadores se reúnen ante la amenaza del Doctor Doom.', '../assets/img/peliculas/avengers-doomsday.jpg', 'p_K8L52QeA0', 'activa'),
  ('dune-3', 'Dune: Parte 3', 'Ciencia ficción / Épico', '2h 45m', '+13', 'Paul Atreides enfrenta las consecuencias de su imperio en Arrakis.', '../assets/img/peliculas/dune-3.jpg', 'Way9Dexny3w', 'activa'),
  ('jumanji-4', 'Jumanji 4', 'Aventura / Comedia', '2h 05m', 'ATP', 'La pandilla regresa al juego para sobrevivir a nuevos desafíos.', '../assets/img/peliculas/jumanji-4.jpg', 'rBxcF-r9Ibs', 'activa'),
  ('noche-sin-paz-2', 'Noche sin paz 2', 'Acción / Comedia negra', '1h 52m', '+18', 'Santa Claus vuelve para enfrentarse a un sindicato criminal.', '../assets/img/peliculas/noche-sin-paz-2.jpg', 'a53e4HHnx_s', 'activa'),
  ('shrek-5', 'Shrek 5', 'Animación / Aventura', 'Próximamente', 'ATP', 'Próximamente en CinePleX.', '../assets/img/peliculas/shrek-5.jpg', '', 'inactiva'),
  ('frozen-3', 'Frozen III', 'Animación / Musical', 'Próximamente', 'ATP', 'Próximamente en CinePleX.', '../assets/img/peliculas/frozen-3.jpg', '', 'inactiva'),
  ('hunt-for-gollum', 'The Lord of the Rings: The Hunt for Gollum', 'Fantasía / Épico', 'Próximamente', '+13', 'Próximamente en CinePleX.', '../assets/img/peliculas/hunt-for-gollum.jpg', '', 'inactiva'),
  ('avengers-secret-wars', 'Avengers: Secret Wars', 'Acción / Ciencia ficción', 'Próximamente', '+13', 'Próximamente en CinePleX.', '../assets/img/peliculas/avengers-secret-wars.jpg', '', 'inactiva');

INSERT IGNORE INTO cartelera (pelicula_slug, estado)
SELECT slug, 'activa' FROM peliculas WHERE estado = 'activa';

INSERT IGNORE INTO funciones (pelicula_slug, fecha, hora, tipo, sala)
SELECT p.slug, DATE_ADD(CURDATE(), INTERVAL 1 DAY), horarios.hora, horarios.tipo, horarios.sala
FROM peliculas p
CROSS JOIN (
  SELECT '18:00:00' AS hora, 'normal' AS tipo, 'Sala 03 Estándar 2D' AS sala
  UNION ALL SELECT '20:00:00', 'vip', 'Sala 01 VIP Reclinable'
  UNION ALL SELECT '21:00:00', '4d', 'Sala 02 4D E-Motion'
) horarios
WHERE p.estado = 'activa';

INSERT IGNORE INTO snacks (codigo, nombre, categoria, subcategoria, precio, descripcion, imagen_url)
VALUES
  ('COMBO-TEMPORADA', 'Combo Temporada Siniestra', 'combos', 'populares', 19.99, 'Vasos coleccionables, dos cotufas grandes y dos bebidas.', 'https://images.unsplash.com/photo-1585647347483-22b66260dfff?auto=format&fit=crop&w=800&q=80'),
  ('COTUFA-AUTOR', 'Cotufa de Autor & Palomitas', 'palomitas', 'clasicas', 8.50, 'Palomitas con mantequilla artesanal.', 'https://images.unsplash.com/photo-1505686994434-e3cc5abf1330?auto=format&fit=crop&w=800&q=80'),
  ('COMBO-GLADIADOR', 'Combo Gladiador Neon', 'combos', 'coleccionables', 18.50, 'Vaso coleccionable, cotufa grande y dos bebidas.', 'https://images.unsplash.com/photo-1578849278619-e73505e9610f?auto=format&fit=crop&w=800&q=80'),
  ('COMBO-PAREJA', 'Combo Pareja Suprema', 'combos', 'parejas', 12.50, 'Cotufa grande, dos refrescos medianos y chocolate.', 'https://images.unsplash.com/photo-1512149177596-f817c7ef5d4c?auto=format&fit=crop&w=800&q=80'),
  ('NACHOS-QUESO', 'Nachos con Queso Extra', 'snacks', 'calientes', 6.99, 'Totopos crujientes con doble porción de queso cheddar.', 'https://images.unsplash.com/photo-1513456852971-30c0b8199d4d?auto=format&fit=crop&w=800&q=80'),
  ('BEBIDA-REFRESCO', 'Refresco Grande', 'bebidas', 'refrescos', 4.50, 'Refresco grande a elección.', 'https://images.unsplash.com/photo-1544145945-f90425340c7e?auto=format&fit=crop&w=800&q=80');

INSERT IGNORE INTO snacks (codigo, nombre, categoria, subcategoria, precio, descripcion, imagen_url)
VALUES
  ('PALOMITA-SALADA-GRANDE', 'Cotufas Saladas Grandes', 'palomitas', 'saladas', 7.50, 'Balde gigante familiar recién preparado con mantequilla artesanal y sal dorada.', 'https://images.unsplash.com/photo-1578849278619-e73505e9610f?auto=format&fit=crop&w=600&q=80'),
  ('PALOMITA-SALADA-MEDIANA', 'Cotufas Saladas Medianas', 'palomitas', 'saladas', 5.50, 'La porción perfecta para acompañar tu película con el clásico toque de mantequilla.', 'https://images.unsplash.com/photo-1505686994434-e3cc5abf1330?auto=format&fit=crop&w=600&q=80'),
  ('PALOMITA-SALADA-PEQUENA', 'Cotufas Saladas Pequeñas', 'palomitas', 'saladas', 3.50, 'Bolsa individual crocante y ligera, ideal para un antojo rápido en sala.', 'https://images.unsplash.com/photo-1585647347483-22b66260dfff?auto=format&fit=crop&w=600&q=80'),
  ('PALOMITA-DULCE-GRANDE', 'Cotufas Caramelizadas Grandes', 'palomitas', 'dulces', 8.50, 'Balde familiar con baño generoso de caramelo crujiente importado estilo gourmet.', 'https://images.unsplash.com/photo-1585647347483-22b66260dfff?auto=format&fit=crop&w=600&q=80'),
  ('PALOMITA-DULCE-MEDIANA', 'Cotufas Caramelizadas Medianas', 'palomitas', 'dulces', 6.50, 'El equilibrio irresistible entre el maíz crocante y dulce caramelo tostado.', 'https://images.unsplash.com/photo-1512149177596-f817c7ef5d4c?auto=format&fit=crop&w=600&q=80'),
  ('PALOMITA-DULCE-PEQUENA', 'Cotufas Caramelizadas Pequeñas', 'palomitas', 'dulces', 4.50, 'Porción personal dulce, dorada y crocante para disfrutar de principio a fin.', 'https://images.unsplash.com/photo-1578849278619-e73505e9610f?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-COCA-COLA', 'Coca-Cola Sabor Original (500ml)', 'bebidas', 'refrescos', 2.50, 'El sabor clásico refrescante que no puede faltar con tus cotufas.', 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-COCA-COLA-ZERO', 'Coca-Cola Sin Azúcar (500ml)', 'bebidas', 'refrescos', 2.50, 'Todo el sabor refrescante de Coca-Cola con cero calorías.', 'https://images.unsplash.com/photo-1554866585-cd94860890b7?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-CHINOTTO', 'Chinotto Limón-Lima (500ml)', 'bebidas', 'refrescos', 2.25, 'Refresco transparente con chispeante y refrescante sabor a limón.', 'https://images.unsplash.com/photo-1625772299848-391b6a87d7b3?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-FRESCOLITA', 'Frescolita Tradicional (500ml)', 'bebidas', 'refrescos', 2.25, 'El inconfundible sabor dulce tradicional de nuestra tierra.', 'https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-AGUA-MINERAL', 'Agua Mineral Minalba (600ml)', 'bebidas', 'agua', 1.50, 'Pura, cristalina y refrescante para hidratarte al máximo.', 'https://images.unsplash.com/photo-1559839914-17aae19cec71?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-AGUA-GAS', 'Agua Mineral con Gas (355ml)', 'bebidas', 'agua', 1.75, 'Agua mineral gasificada servida con rodaja de limón.', 'https://images.unsplash.com/photo-1559839914-17aae19cec71?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-NESTEA-LIMON', 'Nestea Helado de Limón (500ml)', 'bebidas', 'nestea', 2.50, 'Té negro frío con el inconfundible toque cítrico de limón y hielo.', 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-NESTEA-DURAZNO', 'Nestea Helado de Durazno (500ml)', 'bebidas', 'nestea', 2.50, 'Refrescante té helado con intenso y suave aroma a durazno maduro.', 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-FRAPPE-MOCA', 'Frappé Moca Caramel VIP', 'bebidas', 'frapes', 4.50, 'Café moca granizado con crema batida chantilly y espiral de caramelo.', 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-FRAPPE-OREO', 'Frappé Oreo Delight Cream', 'bebidas', 'frapes', 4.50, 'Cremoso batido helado con trozos crujientes de galletas Oreo.', 'https://images.unsplash.com/photo-1517256064527-09c73fc73e38?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-FRAPPE-FRESA', 'Frappé Fresa Silvestre', 'bebidas', 'frapes', 4.25, 'Frappé natural a base de fresas frescas con toque dulce de frambuesa.', 'https://images.unsplash.com/photo-1502741224143-90386d7f8c82?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-JUGO-NARANJA', 'Jugo Natural de Naranja (350ml)', 'bebidas', 'jugos', 3.00, 'Naranjas recién exprimidas, sin conservantes y cargado de vitamina C.', 'https://images.unsplash.com/photo-1613478223719-2ab802602423?auto=format&fit=crop&w=600&q=80'),
  ('BEBIDA-JUGO-MANZANA', 'Jugo de Manzana Selección (350ml)', 'bebidas', 'jugos', 2.75, 'Suave néctar de manzana dulce y refrescante listo para beber.', 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-PIRULIN', 'Pirulin Lata Tradicional (300g)', 'dulces', 'chocolates', 5.00, 'Crujientes barquillos de trigo rellenos de crema de chocolate y avellana.', 'https://images.unsplash.com/photo-1549007994-cb92caebd54b?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-TORONTO', 'Bombones Toronto Savoy (Pack x6)', 'dulces', 'chocolates', 3.50, 'Avellana entera tostada cubierta de chocolate con leche Savoy y toque de cacao.', 'https://images.unsplash.com/photo-1511381939415-e44015466834?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-SAVOY-LECHE', 'Barra Savoy Chocolate con Leche (130g)', 'dulces', 'chocolates', 2.80, 'El gran chocolate criollo por excelencia, cremoso y delicioso.', 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-MYMS-PEANUT', 'M&M''s Peanut Maní (90g)', 'dulces', 'chocolates', 3.00, 'Pastillas de chocolate con leche confitadas con centro de maní tostado.', 'https://images.unsplash.com/photo-1581798459219-318e76aecc7b?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-TROLLI-WORMS', 'Trolli Gusanos Ácidos Glow Worms (100g)', 'dulces', 'gomitas', 2.50, 'Gomitas frutales con divertida forma de gusano y recubrimiento ácido.', 'https://images.unsplash.com/photo-1582058091505-f87a2e55a40f?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-HARIBO-OSITOS', 'Haribo Ositos de Oro (100g)', 'dulces', 'gomitas', 2.80, 'Los ositos de gomita más famosos del mundo con jugosos sabores frutales.', 'https://images.unsplash.com/photo-1579294800821-694d95e86143?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-MORITAS', 'Gomitas Moritas Silvestres (90g)', 'dulces', 'gomitas', 2.00, 'Gomitas con textura granulada azucarada sabor a mora negra y roja.', 'https://images.unsplash.com/photo-1582058091505-f87a2e55a40f?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-BONBONBUM', 'Chupetas Bon Bon Bum Fresa (Pack x3)', 'dulces', 'chupetas', 1.50, 'Caramelo duro sabor fresa intensa relleno con chicle masticable.', 'https://images.unsplash.com/photo-1575224300306-1b8da36134ec?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-POP-CHOC', 'Chupeta Pop Choc con Chocolate (Pack x2)', 'dulces', 'chupetas', 1.25, 'Chupeta con cobertura crujiente de rico chocolate con leche.', 'https://images.unsplash.com/photo-1575224300306-1b8da36134ec?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-FLIPS-CHOCOLATE', 'Flips Chocolate Familiar (220g)', 'dulces', 'flips', 4.00, 'Almohadillas de cereal crujiente generosamente rellenas de chocolate.', 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-FLIPS-DULCEDELECHE', 'Flips Dulce de Leche (220g)', 'dulces', 'flips', 4.00, 'Cereal almohadilla inflado relleno de suave y delicioso dulce de leche.', 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-OREO', 'Galletas Oreo Clásicas (117g)', 'dulces', 'galletas', 2.20, 'Galletas de cacao oscuro con delicioso relleno de crema de vainilla.', 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-SUSY', 'Galletas Susy Savoy (Paquete)', 'dulces', 'galletas', 1.80, 'Oblea crocante con múltiples capas de crema de chocolate Savoy.', 'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=600&q=80'),
  ('DULCE-CHIPS-AHOY', 'Galletas Chips Ahoy con Chispas (128g)', 'dulces', 'galletas', 2.50, 'Galletas horneadas crujientes cargadas de chispas de chocolate real.', 'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=600&q=80'),
  ('SNACK-PRINGLES-ORIGINAL', 'Papas Pringles Original (124g)', 'snacks', 'papas', 4.50, 'Papas crujientes en su reconocido tubo protector con sal al punto.', 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=600&q=80'),
  ('SNACK-PRINGLES-CHEDDAR', 'Papas Pringles Cheddar Cheese (124g)', 'snacks', 'papas', 4.50, 'Sabor intenso a queso cheddar en cada una de sus hojuelas crocantes.', 'https://images.unsplash.com/photo-1527661591475-527312dd65f5?auto=format&fit=crop&w=600&q=80'),
  ('SNACK-RUFFLES', 'Papas Ruffles Mega Queso (115g)', 'snacks', 'papas', 3.20, 'Papas con ondas crujientes sazonadas con doble cubierta de queso cheddar.', 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=600&q=80'),
  ('SNACK-NACHOS-MEGA', 'Nachos Mega Fiesta con Jalapeños', 'snacks', 'nachos', 8.50, 'Doble ración de totopos con doble queso fundido y rodajas de jalapeños encurtidos.', 'https://images.unsplash.com/photo-1513456852971-30c0b8199d4d?auto=format&fit=crop&w=600&q=80'),
  ('SNACK-PLATANITOS-SAL', 'Platanitos Tostones con Sal Marina (100g)', 'snacks', 'platanitos', 2.20, 'Finas láminas de plátano verde fritas a la perfección con sal marina crujiente.', 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=600&q=80'),
  ('SNACK-PLATANITOS-AJO', 'Platanitos Sazonados con Ajo (100g)', 'snacks', 'platanitos', 2.50, 'Tostones artesanales con toque especial de ajo tostado y hierbas aromáticas.', 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=600&q=80'),
  ('SNACK-ISELITAS', 'Palitos Iselitas Salados Clásicos', 'snacks', 'iselitas', 2.00, 'Los clásicos palitos de trigo horneados y salados, ligeros y adictivos.', 'https://images.unsplash.com/photo-1586190848861-99aa4a171e90?auto=format&fit=crop&w=600&q=80'),
  ('SNACK-TEQUENOS', 'Tequeños Crujientes de Cine (Pack x5)', 'snacks', 'otro', 6.50, 'Masa fina dorada rellena de queso blanco semiduro derretido con salsa tártara.', 'https://images.unsplash.com/photo-1541592106381-b31e9677c0e5?auto=format&fit=crop&w=600&q=80'),
  ('SNACK-MANI-SALADO', 'Maní Salado Tostado de Cine (100g)', 'snacks', 'otro', 1.80, 'Cacahuates seleccionados, tostados lentamente al horno con punto exacto de sal.', 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?auto=format&fit=crop&w=600&q=80');
