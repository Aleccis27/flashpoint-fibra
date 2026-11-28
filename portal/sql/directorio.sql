-- FlashPoint Fibra - Directorio corporativo de telefonía IP
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS directorio (
    extension VARCHAR(10) PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    departamento VARCHAR(60) NOT NULL,
    responsable VARCHAR(80) NULL,
    sede ENUM('ambato','quito') NOT NULL,
    dispositivo VARCHAR(60) NULL,
    publico TINYINT(1) NOT NULL DEFAULT 1,
    actualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO directorio (extension, nombre, departamento, responsable, sede, dispositivo) VALUES
('1001', 'Ventas Ambato',          'Ventas y nuevas instalaciones', 'Andrés Cisneros', 'ambato', 'Linphone · laptop'),
('1002', 'Soporte Técnico Ambato', 'Soporte técnico / NOC',         'Andrés Cisneros', 'ambato', 'Linphone · celular'),
('2001', 'Ventas Quito',           'Ventas',                        'Alexis Campos',   'quito',  'Linphone · laptop'),
('2002', 'Instalaciones Quito',    'Instalaciones y cuadrilla',     'Alexis Campos',   'quito',  'Linphone · celular')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), departamento = VALUES(departamento);
