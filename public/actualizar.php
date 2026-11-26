<?php
require_once __DIR__ . '/inc/bd.php';

const MAX_NOMBRE = 150;
const MAX_ACERCA = 2000;

$errorBd  = null;
$errores  = [];
$nombre   = '';
$acerca   = '';
$conexion = conectar_bd($errorBd);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = is_string($_POST['nombre_apellido'] ?? null) ? trim($_POST['nombre_apellido']) : '';
    $acerca = is_string($_POST['acerca_de_mi'] ?? null) ? trim($_POST['acerca_de_mi']) : '';

    if ($nombre === '') {
        $errores[] = 'Ingrese sus nombres y apellidos.';
    } elseif (largo($nombre) > MAX_NOMBRE) {
        $errores[] = 'Los nombres y apellidos no pueden superar ' . MAX_NOMBRE . ' caracteres.';
    }
    if ($acerca === '') {
        $errores[] = 'Escriba algo en «Acerca de mí».';
    } elseif (largo($acerca) > MAX_ACERCA) {
        $errores[] = '«Acerca de mí» no puede superar ' . MAX_ACERCA . ' caracteres.';
    }

    if (!$errores && $conexion) {
        if (guardar_alumno($conexion, $nombre, $acerca, $errorBd)) {
            $conexion->close();
            header('Location: index.html?actualizado=1', true, 303);
            exit;
        }
    }
} elseif ($conexion) {
    $alumno = obtener_alumno($conexion, $errorBd);
    $nombre = (string) ($alumno['nombre_apellido'] ?? '');
    $acerca = (string) ($alumno['acerca_de_mi'] ?? '');
}

if ($conexion) {
    $conexion->close();
}

$tituloPagina = 'Actualizar información';
require __DIR__ . '/inc/encabezado.php';
?>

<p class="volver"><a href="index.html">&larr; Volver al inicio</a></p>

<section class="tarjeta formulario" aria-labelledby="titulo-form">
    <h2 id="titulo-form">Actualizar información del estudiante</h2>
    <p class="ayuda">Estos datos se guardan en la tabla <code>alumno</code> de la base de datos MySQL.</p>

    <?php if ($errorBd !== null): ?>
        <div class="aviso aviso--error" role="alert"><?= e($errorBd) ?></div>
    <?php endif; ?>

    <?php if ($errores): ?>
        <div class="aviso aviso--pendiente" role="alert">
            <ul>
                <?php foreach ($errores as $mensaje): ?>
                    <li><?= e($mensaje) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="actualizar.php">
        <div class="campo">
            <label for="nombre_apellido">Nombres y apellidos</label>
            <input type="text" id="nombre_apellido" name="nombre_apellido"
                   value="<?= e($nombre) ?>" maxlength="<?= MAX_NOMBRE ?>"
                   autocomplete="name" placeholder="Ej.: María José González Benítez" required>
        </div>

        <div class="campo">
            <label for="acerca_de_mi">Acerca de mí</label>
            <textarea id="acerca_de_mi" name="acerca_de_mi" rows="7"
                      maxlength="<?= MAX_ACERCA ?>"
                      placeholder="Ej.: Soy estudiante de programación, me interesa la administración de servidores Linux..."
                      required><?= e($acerca) ?></textarea>
            <small>Máximo <?= MAX_ACERCA ?> caracteres.</small>
        </div>

        <div class="acciones">
            <button type="submit" class="boton" <?= $conexion ? '' : 'disabled' ?>>Guardar cambios</button>
            <a class="boton boton--secundario" href="index.html">Cancelar</a>
        </div>
    </form>
</section>

<?php require __DIR__ . '/inc/pie.php'; ?>
