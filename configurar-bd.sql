-- =========================================================
-- Examen Final — Arquitectura de Computadoras y Sistemas Operativos
-- Script de inicialización de la base de datos (MySQL 8)
--
-- Uso (en el servidor Ubuntu):
--     sudo mysql < configurar-bd.sql
--
-- Crea solo la base de datos y la tabla. El usuario "web" que usa la página
-- se crea manualmente (ver README.md).
--
-- Se puede ejecutar más de una vez: no borra datos ya cargados.
-- =========================================================

-- 1. Base de datos
CREATE DATABASE IF NOT EXISTS examen_acyso
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- 2. Tabla única del sistema
USE examen_acyso;

CREATE TABLE IF NOT EXISTS alumno (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre_apellido VARCHAR(150) NULL,
    acerca_de_mi    TEXT NULL,
    PRIMARY KEY (id)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_unicode_ci;

-- 3. Registro inicial vacío (la página mostrará "Información incompleta")
INSERT INTO alumno (id, nombre_apellido, acerca_de_mi)
VALUES (1, NULL, NULL)
ON DUPLICATE KEY UPDATE id = id;
