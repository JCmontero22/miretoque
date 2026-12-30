-- Base de datos del sistema de citas para salones. La crea install.php; también se puede importar en phpMyAdmin.
-- Las horas se guardan como minutos desde medianoche (9:30 a. m. = 570), en la zona horaria del salón.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS salones_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL,
  slug VARCHAR(45) NOT NULL UNIQUE,
  ciudad VARCHAR(60) NOT NULL,
  direccion VARCHAR(120) NOT NULL DEFAULT '',
  telefono VARCHAR(25) NOT NULL DEFAULT '',
  descripcion VARCHAR(240) NOT NULL DEFAULT '',
  color CHAR(7) NOT NULL DEFAULT '#b8607c',
  logo VARCHAR(80) NOT NULL DEFAULT '',
  zona_horaria VARCHAR(64) NOT NULL DEFAULT 'America/Bogota',
  pagado_hasta DATE NOT NULL,
  ha_pagado TINYINT(1) NOT NULL DEFAULT 0,
  creada_en DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usuarios_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id INT UNSIGNED NOT NULL,
  correo VARCHAR(120) NOT NULL UNIQUE,
  clave VARCHAR(255) NOT NULL,
  FOREIGN KEY (salon_id) REFERENCES salones_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recuperaciones_miretoque (
  huella CHAR(64) PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  vence DATETIME NOT NULL,
  FOREIGN KEY (usuario_id) REFERENCES usuarios_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS servicios_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  descripcion VARCHAR(140) NOT NULL DEFAULT '',
  categoria VARCHAR(20) NOT NULL DEFAULT 'otros',
  precio INT UNSIGNED NOT NULL,
  precio_desde TINYINT(1) NOT NULL DEFAULT 0,
  duracion SMALLINT UNSIGNED NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (salon_id) REFERENCES salones_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profesionales_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  especialidad VARCHAR(100) NOT NULL DEFAULT '',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  todos_servicios TINYINT(1) NOT NULL DEFAULT 1,
  horario_propio TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (salon_id) REFERENCES salones_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profesional_servicio_miretoque (
  profesional_id INT UNSIGNED NOT NULL,
  servicio_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (profesional_id, servicio_id),
  FOREIGN KEY (profesional_id) REFERENCES profesionales_miretoque(id) ON DELETE CASCADE,
  FOREIGN KEY (servicio_id) REFERENCES servicios_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- profesional_id vacío: horario general del salón. dia: 0 = domingo ... 6 = sábado. Sin fila: ese día no abre.
CREATE TABLE IF NOT EXISTS horarios_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id INT UNSIGNED NOT NULL,
  profesional_id INT UNSIGNED NULL,
  dia TINYINT UNSIGNED NOT NULL,
  abre SMALLINT UNSIGNED NOT NULL,
  cierra SMALLINT UNSIGNED NOT NULL,
  descanso_inicio SMALLINT UNSIGNED NULL,
  descanso_fin SMALLINT UNSIGNED NULL,
  FOREIGN KEY (salon_id) REFERENCES salones_miretoque(id) ON DELETE CASCADE,
  FOREIGN KEY (profesional_id) REFERENCES profesionales_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- profesional_id vacío: ese día cierra todo el salón.
CREATE TABLE IF NOT EXISTS dias_libres_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id INT UNSIGNED NOT NULL,
  profesional_id INT UNSIGNED NULL,
  fecha DATE NOT NULL,
  FOREIGN KEY (salon_id) REFERENCES salones_miretoque(id) ON DELETE CASCADE,
  FOREIGN KEY (profesional_id) REFERENCES profesionales_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Una cita puede llevar varios servicios seguidos con la misma profesional: duracion y precio son los totales.
-- Guarda copia de los nombres y precios: si luego cambian o se borran, el historial no se altera.
CREATE TABLE IF NOT EXISTS citas_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token CHAR(32) NOT NULL UNIQUE,
  salon_id INT UNSIGNED NOT NULL,
  profesional_id INT UNSIGNED NOT NULL,
  fecha DATE NOT NULL,
  inicio SMALLINT UNSIGNED NOT NULL,
  duracion SMALLINT UNSIGNED NOT NULL,
  precio INT UNSIGNED NOT NULL,
  precio_desde TINYINT(1) NOT NULL DEFAULT 0,
  servicios VARCHAR(400) NOT NULL,
  profesional VARCHAR(60) NOT NULL,
  cliente VARCHAR(60) NOT NULL,
  telefono VARCHAR(25) NOT NULL,
  nota VARCHAR(200) NOT NULL DEFAULT '',
  estado ENUM('pendiente','atendida','no_asistio','cancelada') NOT NULL DEFAULT 'pendiente',
  creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY por_dia (salon_id, fecha),
  FOREIGN KEY (salon_id) REFERENCES salones_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cita_servicio_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cita_id INT UNSIGNED NOT NULL,
  servicio_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  precio INT UNSIGNED NOT NULL,
  precio_desde TINYINT(1) NOT NULL DEFAULT 0,
  duracion SMALLINT UNSIGNED NOT NULL,
  FOREIGN KEY (cita_id) REFERENCES citas_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pagos_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  salon_id INT UNSIGNED NOT NULL,
  fecha DATE NOT NULL,
  meses TINYINT UNSIGNED NOT NULL,
  valor INT UNSIGNED NOT NULL,
  nota VARCHAR(120) NOT NULL DEFAULT '',
  hasta DATE NOT NULL,
  antes_hasta DATE NOT NULL,
  antes_pagado TINYINT(1) NOT NULL,
  FOREIGN KEY (salon_id) REFERENCES salones_miretoque(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ajustes_miretoque (
  clave VARCHAR(30) PRIMARY KEY,
  valor VARCHAR(300) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO ajustes_miretoque VALUES ('precio', '50000'), ('como_pagar', ''), ('whatsapp', '');

CREATE TABLE IF NOT EXISTS intentos_miretoque (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  accion VARCHAR(20) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  momento INT UNSIGNED NOT NULL,
  KEY por_ip (accion, ip, momento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
