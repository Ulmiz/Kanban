-- Esquema SGAP — Módulos 1 y 2

CREATE DATABASE IF NOT EXISTS sgap_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sgap_db;

-- Módulo 1: Autenticación (Subtarea 1.1 / SISTEMADEG-2)
CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    correo VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('PROFESOR', 'ESTUDIANTE') NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuarios_correo UNIQUE (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Módulo 2: Gestión de cursos (Subtarea 4.1 / CUR-01)
CREATE TABLE IF NOT EXISTS cursos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    profesor_id INT UNSIGNED NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    codigo_inscripcion VARCHAR(16) NOT NULL,
    archivado TINYINT(1) NOT NULL DEFAULT 0,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_cursos_codigo UNIQUE (codigo_inscripcion),
    CONSTRAINT fk_cursos_profesor FOREIGN KEY (profesor_id)
        REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_cursos_profesor (profesor_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Módulo 2: Inscripciones de estudiantes a cursos (Subtarea 6.1 / CUR-04)
CREATE TABLE IF NOT EXISTS inscripciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curso_id INT UNSIGNED NOT NULL,
    estudiante_id INT UNSIGNED NOT NULL,
    inscrito_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_inscripciones_curso_estudiante UNIQUE (curso_id, estudiante_id),
    CONSTRAINT fk_inscripciones_curso FOREIGN KEY (curso_id)
        REFERENCES cursos(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_inscripciones_estudiante FOREIGN KEY (estudiante_id)
        REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_inscripciones_estudiante (estudiante_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Módulo 2 y 3: Sesiones de clase por curso y token QR (Subtareas 7.1, 8.1)
CREATE TABLE IF NOT EXISTS sesiones_clase (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curso_id INT UNSIGNED NOT NULL,
    fecha DATE NOT NULL,
    estado ENUM('ABIERTA', 'CERRADA') NOT NULL DEFAULT 'ABIERTA',
    qr_token VARCHAR(64) NULL DEFAULT NULL,
    qr_expira_en DATETIME NULL DEFAULT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cerrada_en TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT uq_sesiones_qr_token UNIQUE (qr_token),
    CONSTRAINT fk_sesiones_curso FOREIGN KEY (curso_id)
        REFERENCES cursos(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_sesiones_curso_fecha (curso_id, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Módulo 3: Asistencias por sesión y estudiante (Subtarea 9.1 / SISTEMADEG-40)
CREATE TABLE IF NOT EXISTS asistencias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sesion_id INT UNSIGNED NOT NULL,
    estudiante_id INT UNSIGNED NOT NULL,
    estado ENUM('PRESENTE', 'AUSENTE') NOT NULL,
    origen ENUM('QR', 'MANUAL', 'CIERRE_AUTO') NOT NULL,
    registrado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_asistencias_sesion_estudiante UNIQUE (sesion_id, estudiante_id),
    CONSTRAINT fk_asistencias_sesion FOREIGN KEY (sesion_id)
        REFERENCES sesiones_clase(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_asistencias_estudiante FOREIGN KEY (estudiante_id)
        REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_asistencias_estudiante (estudiante_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Módulo 4: Participaciones de estudiantes en sesiones (Subtarea 11.1 / SISTEMADEG-48)
CREATE TABLE IF NOT EXISTS participaciones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sesion_id INT UNSIGNED NOT NULL,
    estudiante_id INT UNSIGNED NOT NULL,
    registrado_por INT UNSIGNED NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_participaciones_sesion FOREIGN KEY (sesion_id)
        REFERENCES sesiones_clase(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_participaciones_estudiante FOREIGN KEY (estudiante_id)
        REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_participaciones_profesor FOREIGN KEY (registrado_por)
        REFERENCES usuarios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_participaciones_sesion_estudiante (sesion_id, estudiante_id, creado_en, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
