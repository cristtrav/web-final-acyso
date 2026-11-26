<?php
/*
 * Encabezado común a todas las páginas.
 * Antes de incluirlo, definir la variable $tituloPagina.
 */
$tituloPagina = $tituloPagina ?? 'Inicio';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($tituloPagina) ?> · Examen Final ACySO</title>
    <meta name="description" content="Examen final de Arquitectura de Computadoras y Sistemas Operativos — SNPP">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
<header class="institucional">
    <div class="contenedor institucional__fila">
        <img class="logo logo--snpp" src="logos/logo-snpp.jpg"
             alt="Logotipo del Servicio Nacional de Promoción Profesional (SNPP)">
        <div class="institucional__texto">
            <strong>Servicio Nacional de Promoción Profesional</strong>
            <span>Instituto Tecnológico Superior</span>
        </div>
        <img class="logo logo--its" src="logos/logo-its.png"
             alt="Logotipo del Instituto Tecnológico Superior (ITS)">
    </div>
    <div class="franja" aria-hidden="true"></div>
</header>
<main class="contenedor">
