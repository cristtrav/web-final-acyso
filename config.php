<?php
/*
 * Configuración de la conexión a MySQL.
 *
 * La página lee estos valores directamente de este archivo (no usa variables
 * de entorno). Se conecta con el usuario "web" de MySQL, que debe crearse
 * manualmente (ver README.md, paso 7).
 *
 * No escriba la contraseña en esta copia del proyecto. En el servidor, este
 * archivo se copia a /var/www/config.php y es ESA copia la que se edita
 * (sudo nano /var/www/config.php), reemplazando el valor de 'clave' por la
 * contraseña del usuario "web" (ver README.md, pasos 8 y 9).
 */
return [
    'host'     => 'localhost',
    'puerto'   => 3306,
    'base'     => 'examen_acyso',
    'usuario'  => 'web',
    'clave'    => 'ESCRIBA_AQUI_LA_CONTRASEÑA',
];
