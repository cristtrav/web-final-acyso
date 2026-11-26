<?php
/*
 * Funciones de acceso a la base de datos.
 *
 * Ninguna de estas funciones lanza excepciones: si algo falla devuelven
 * null/false y dejan en el parámetro $error un mensaje simple para mostrar
 * en la página. El detalle técnico se escribe en el log de Apache
 * (/var/log/apache2/error.log).
 */

/*
 * Ruta del archivo de configuración de MySQL.
 * Está FUERA de la carpeta pública para que nunca se pueda descargar:
 *   en el servidor:  /var/www/html/inc/bd.php  ->  /var/www/config.php
 *   en el proyecto:  public/inc/bd.php         ->  config.php
 */
const RUTA_CONFIG = __DIR__ . '/../../config.php';

/** Mensajes que se muestran en la página para cada falla. */
const MENSAJES_ERROR = [
    'config'   => 'No se encontró la configuración de la Base de Datos (config.php).',
    'mysqli'   => 'PHP no tiene instalado el soporte para MySQL (php-mysql).',
    'conexion' => 'La conexión a la Base de Datos no está funcionando.',
    'tabla'    => 'No se pudo leer la tabla "alumno" de la Base de Datos.',
    'guardar'  => 'No se pudieron guardar los datos en la Base de Datos.',
];

/** Escapa texto para mostrarlo de forma segura dentro del HTML. */
function e(?string $texto): string
{
    return htmlspecialchars($texto ?? '', ENT_QUOTES, 'UTF-8');
}

/** Cantidad de caracteres (no bytes) de un texto UTF-8, sin depender de mbstring. */
function largo(string $texto): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($texto, 'UTF-8');
    }
    return (int) preg_match_all('/./us', $texto);
}

/** Deja el mensaje simple en $error y el detalle técnico en el log de Apache. */
function registrar_error(string $codigo, string $detalle, ?string &$error): void
{
    $error = MENSAJES_ERROR[$codigo];
    error_log("[examen-acyso] $codigo: $detalle");
}

/** Carga la configuración de MySQL. Devuelve null si falta o es inválida. */
function cargar_config(?string &$error = null): ?array
{
    if (!is_readable(RUTA_CONFIG)) {
        registrar_error('config', 'no se puede leer ' . RUTA_CONFIG, $error);
        return null;
    }

    try {
        $config = require RUTA_CONFIG;
    } catch (Throwable $ex) {
        registrar_error('config', 'error en config.php: ' . $ex->getMessage(), $error);
        return null;
    }

    if (!is_array($config)) {
        registrar_error('config', 'config.php debe devolver un arreglo (return [...])', $error);
        return null;
    }
    foreach (['host', 'base', 'usuario', 'clave'] as $clave) {
        if (!isset($config[$clave]) || !is_string($config[$clave])) {
            registrar_error('config', "falta el valor '$clave' en config.php", $error);
            return null;
        }
    }
    $config['puerto'] = (int) ($config['puerto'] ?? 3306);

    return $config;
}

/** Abre la conexión a MySQL. Devuelve null si no es posible. */
function conectar_bd(?string &$error = null): ?mysqli
{
    if (!extension_loaded('mysqli')) {
        registrar_error('mysqli', 'extensión mysqli no cargada', $error);
        return null;
    }

    $config = cargar_config($error);
    if ($config === null) {
        return null;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conexion = mysqli_init();
        $conexion->options(MYSQLI_OPT_CONNECT_TIMEOUT, 3);
        $conexion->real_connect(
            $config['host'],
            $config['usuario'],
            $config['clave'],
            $config['base'],
            $config['puerto']
        );
        $conexion->set_charset('utf8mb4');
        return $conexion;
    } catch (Throwable $ex) {
        registrar_error('conexion', $ex->getMessage(), $error);
        return null;
    }
}

/**
 * Devuelve el registro del alumno (el primero de la tabla) o null si no hay
 * ninguno. Si ocurre un error, también devuelve null y completa $error.
 */
function obtener_alumno(mysqli $conexion, ?string &$error = null): ?array
{
    try {
        $resultado = $conexion->query(
            'SELECT id, nombre_apellido, acerca_de_mi FROM alumno ORDER BY id LIMIT 1'
        );
        $fila = $resultado->fetch_assoc();
        $resultado->free();
        return $fila ?: null;
    } catch (Throwable $ex) {
        registrar_error('tabla', $ex->getMessage(), $error);
        return null;
    }
}

/** Guarda los datos del alumno: actualiza el registro existente o crea uno. */
function guardar_alumno(mysqli $conexion, string $nombre, string $acerca, ?string &$error = null): bool
{
    try {
        $resultado = $conexion->query('SELECT id FROM alumno ORDER BY id LIMIT 1');
        $fila = $resultado->fetch_assoc();
        $resultado->free();

        if ($fila) {
            $id = (int) $fila['id'];
            $sentencia = $conexion->prepare(
                'UPDATE alumno SET nombre_apellido = ?, acerca_de_mi = ? WHERE id = ?'
            );
            $sentencia->bind_param('ssi', $nombre, $acerca, $id);
        } else {
            $sentencia = $conexion->prepare(
                'INSERT INTO alumno (nombre_apellido, acerca_de_mi) VALUES (?, ?)'
            );
            $sentencia->bind_param('ss', $nombre, $acerca);
        }

        $sentencia->execute();
        $sentencia->close();
        return true;
    } catch (Throwable $ex) {
        registrar_error('guardar', $ex->getMessage(), $error);
        return false;
    }
}
