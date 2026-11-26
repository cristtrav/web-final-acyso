<?php
/*
 * Devuelve en formato JSON los datos del alumno y del servidor.
 * Lo consulta index.html (js/inicio.js) para completar la página.
 *
 * Si PHP no está funcionando, Apache no ejecuta este archivo y el navegador
 * recibe otra cosa en lugar de JSON: así index.html detecta esa falla.
 */
require_once __DIR__ . '/inc/bd.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$error    = null;
$alumno   = null;
$conexion = conectar_bd($error);

if ($conexion) {
    $fila = obtener_alumno($conexion, $error);
    $conexion->close();
    if ($fila) {
        $alumno = [
            'nombre_apellido' => (string) ($fila['nombre_apellido'] ?? ''),
            'acerca_de_mi'    => (string) ($fila['acerca_de_mi'] ?? ''),
        ];
    }
}

$sistemaOperativo = php_uname('s') . ' ' . php_uname('r');
if (is_readable('/etc/os-release')) {
    $osRelease = @parse_ini_file('/etc/os-release');
    if (!empty($osRelease['PRETTY_NAME'])) {
        $sistemaOperativo = $osRelease['PRETTY_NAME'] . ' (kernel ' . php_uname('r') . ')';
    }
}

echo json_encode([
    'php'    => true,
    'error'  => $error,        // null si la Base de Datos funciona
    'alumno' => $alumno,       // null si no hay registro o hubo error
    'servidor' => [
        'hostname'     => gethostname() ?: 'desconocido',
        'so'           => $sistemaOperativo,
        'servidor_web' => $_SERVER['SERVER_SOFTWARE'] ?? 'desconocido',
        'php'          => PHP_VERSION,
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
