-- Esquema inicial SGAP — Módulo 1: Autenticación (Subtarea 1.1 / SISTEMADEG-2)

CREATE DATABASE IF NOT EXISTS sgap_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sgap_db;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    correo VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('PROFESOR', 'ESTUDIANTE') NOT NULL,
    creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_usuarios_correo UNIQUE (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
