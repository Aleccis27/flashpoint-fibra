-- FlashPoint Fibra - Esquema de la base de datos `flashpoint`
-- Ejecutar: mysql flashpoint < sql/schema.sql

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(30) NOT NULL UNIQUE,
    nombre VARCHAR(80) NOT NULL,
    rol ENUM('admin','tecnico') NOT NULL DEFAULT 'tecnico',
    password_hash VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_acceso DATETIME NULL,
    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accesos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    usuario VARCHAR(30) NOT NULL,
    evento ENUM('login_ok','login_fail','logout') NOT NULL,
    ip VARCHAR(45) NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_accesos_ip_fecha (ip, fecha),
    CONSTRAINT fk_accesos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS planes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(40) NOT NULL UNIQUE,
    bajada_mbps INT UNSIGNED NOT NULL,
    subida_mbps INT UNSIGNED NOT NULL,
    precio DECIMAL(8,2) NOT NULL,
    segmento ENUM('hogar','pyme','empresa') NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO planes (nombre, bajada_mbps, subida_mbps, precio, segmento) VALUES
('Hogar Chispa 300',   300,  150,  24.90, 'hogar'),
('Hogar Destello 600', 600,  300,  34.90, 'hogar'),
('Gamer Rayo 1000',   1000,  500,  44.90, 'hogar'),
('Pyme Pulso 500',     500,  500,  59.90, 'pyme'),
('Empresa Dedicado 1G',1000, 1000, 149.90, 'empresa');

CREATE TABLE IF NOT EXISTS abonados (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(12) NULL UNIQUE,
    identificacion VARCHAR(13) NOT NULL UNIQUE,
    nombres VARCHAR(100) NOT NULL,
    telefono VARCHAR(10) NOT NULL,
    email VARCHAR(120) NOT NULL,
    direccion VARCHAR(160) NOT NULL,
    sector VARCHAR(60) NOT NULL,
    plan_id INT UNSIGNED NOT NULL,
    nap VARCHAR(20) NOT NULL,
    puerto_nap TINYINT UNSIGNED NOT NULL,
    serial_ont VARCHAR(16) NULL UNIQUE,
    ip_asignada VARCHAR(15) NULL UNIQUE,
    estado ENUM('pendiente','instalado','activo','suspendido','retirado') NOT NULL DEFAULT 'pendiente',
    fecha_instalacion DATE NULL,
    observaciones TEXT NULL,
    creado_por INT UNSIGNED NULL,
    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_abonados_estado (estado),
    INDEX idx_abonados_nap (nap, puerto_nap),
    CONSTRAINT fk_abonados_plan FOREIGN KEY (plan_id) REFERENCES planes(id),
    CONSTRAINT fk_abonados_usuario FOREIGN KEY (creado_por) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS presupuestos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    abonado_id INT UNSIGNED NULL,
    descripcion VARCHAR(100) NOT NULL,
    potencia_tx DECIMAL(5,2) NOT NULL,
    longitud_onda SMALLINT UNSIGNED NOT NULL,
    distancia_km DECIMAL(6,3) NOT NULL,
    atenuacion_km DECIMAL(4,3) NOT NULL,
    empalmes SMALLINT UNSIGNED NOT NULL,
    perdida_empalme DECIMAL(4,2) NOT NULL,
    conectores SMALLINT UNSIGNED NOT NULL,
    perdida_conector DECIMAL(4,2) NOT NULL,
    splitter_1 VARCHAR(5) NOT NULL,
    splitter_2 VARCHAR(5) NOT NULL,
    perdida_splitters DECIMAL(5,2) NOT NULL,
    margen_seguridad DECIMAL(4,2) NOT NULL,
    sensibilidad_rx DECIMAL(5,2) NOT NULL,
    perdida_fibra DECIMAL(6,2) NOT NULL,
    perdida_total DECIMAL(6,2) NOT NULL,
    potencia_rx DECIMAL(6,2) NOT NULL,
    margen_resultante DECIMAL(6,2) NOT NULL,
    resultado ENUM('optimo','aceptable','no_apto','saturacion') NOT NULL,
    usuario_id INT UNSIGNED NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_presupuestos_abonado (abonado_id, fecha),
    CONSTRAINT fk_presupuestos_abonado FOREIGN KEY (abonado_id) REFERENCES abonados(id) ON DELETE SET NULL,
    CONSTRAINT fk_presupuestos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contactos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    telefono VARCHAR(15) NULL,
    sector VARCHAR(80) NULL,
    servicio VARCHAR(60) NOT NULL,
    mensaje TEXT NOT NULL,
    ip VARCHAR(45) NULL,
    estado ENUM('nuevo','en_gestion','atendido') NOT NULL DEFAULT 'nuevo',
    creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contactos_estado (estado, creado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
