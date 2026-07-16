-- =====================================================================
-- SISTEMA DE REPORTE DE CIERRES TARDÍOS
-- Esquema de Base de Datos MySQL
-- =====================================================================

CREATE DATABASE IF NOT EXISTS cierres_tardios
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE cierres_tardios;

-- ---------------------------------------------------------------------
-- Tabla de usuarios (supervisores / administradores)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    usuario VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('ADMIN','SUPERVISOR') NOT NULL DEFAULT 'SUPERVISOR',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Usuario admin por defecto -> usuario: admin / password: admin123
-- (cambiar el hash generando uno nuevo con password_hash() en PHP)
INSERT INTO usuarios (nombre, usuario, password_hash, rol)
VALUES ('Administrador', 'admin', '$2b$12$r/9LhplZBlIxe7SCu6i5kODZ1j/Cn6PRidAwb51/sJeytUl2S0F.q', 'ADMIN')
ON DUPLICATE KEY UPDATE usuario = usuario;

-- Supervisores de ejemplo (opcional, puedes agregar más desde phpMyAdmin)
-- La contraseña de este ejemplo también es admin123, cámbiala en producción.
INSERT INTO usuarios (nombre, usuario, password_hash, rol)
VALUES ('Supervisor Demo', 'supervisor', '$2b$12$r/9LhplZBlIxe7SCu6i5kODZ1j/Cn6PRidAwb51/sJeytUl2S0F.q', 'SUPERVISOR')
ON DUPLICATE KEY UPDATE usuario = usuario;

-- ---------------------------------------------------------------------
-- Tabla de lotes de carga (cada vez que se sube un Excel)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS cargas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    archivo_nombre VARCHAR(255) NOT NULL,
    total_registros INT NOT NULL DEFAULT 0,
    total_ampliaciones INT NOT NULL DEFAULT 0,
    observaciones TEXT NULL,
    usuario_carga VARCHAR(150) NULL,
    fecha_carga TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tabla principal: registros de cierres tardíos
-- (mapea 1 a 1 las columnas de la hoja "REPORTE" del Excel)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS registros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    region VARCHAR(100) NULL,
    oficina VARCHAR(150) NULL,
    establecimiento VARCHAR(150) NULL,
    usuario_agencia VARCHAR(150) NULL,          -- columna USUARIO
    tipo_responsable VARCHAR(100) NULL,
    cargo VARCHAR(100) NULL,
    hora_cierre TIME NULL,
    tipo_registro VARCHAR(50) NULL,             -- CRÍTICO, etc.
    responsable VARCHAR(150) NULL,
    resumen_motivo VARCHAR(255) NULL,
    motivo TEXT NULL,
    autorizacion_ampliacion ENUM('SI','NO') NOT NULL DEFAULT 'NO',
    hora_ampliacion TIME NULL,
    particular_sabado VARCHAR(50) NULL,         -- día de la semana / particular / sábado
    cierre_tardio_diario_agencia TIME NULL,
    autorizacion_agencia TIME NULL,
    hora_cierre_tramo VARCHAR(50) NULL,
    tiempo_superado TIME NULL,
    hora_cierre_definido VARCHAR(50) NULL,
    mes VARCHAR(20) NULL,
    anio INT NULL,
    tipo_agencia VARCHAR(50) NULL,
    supervisor VARCHAR(150) NULL,

    -- Estado de sustento (se alimenta luego desde la pestaña de Registros)
    estado_sustento ENUM('SUSTENTADO','NO SUSTENTADO') NOT NULL DEFAULT 'NO SUSTENTADO',
    sustento_texto TEXT NULL,
    sustento_archivo VARCHAR(255) NULL,
    sustento_usuario VARCHAR(150) NULL,
    sustento_fecha DATETIME NULL,

    carga_id INT NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_registro_carga FOREIGN KEY (carga_id) REFERENCES cargas(id) ON DELETE SET NULL,

    -- evita duplicar el mismo cierre (misma fecha+oficina+usuario+hora)
    UNIQUE KEY uq_registro (fecha, oficina, usuario_agencia, hora_cierre)
) ENGINE=InnoDB;

CREATE INDEX idx_registros_fecha ON registros(fecha);
CREATE INDEX idx_registros_region ON registros(region);
CREATE INDEX idx_registros_oficina ON registros(oficina);
CREATE INDEX idx_registros_supervisor ON registros(supervisor);
CREATE INDEX idx_registros_estado ON registros(estado_sustento);
CREATE INDEX idx_registros_tipo_registro ON registros(tipo_registro);

-- ---------------------------------------------------------------------
-- Historial de cambios de sustento (auditoría)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sustentos_historial (
    id INT AUTO_INCREMENT PRIMARY KEY,
    registro_id INT NOT NULL,
    usuario VARCHAR(150) NULL,
    texto TEXT NULL,
    archivo VARCHAR(255) NULL,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hist_registro FOREIGN KEY (registro_id) REFERENCES registros(id) ON DELETE CASCADE
) ENGINE=InnoDB;
