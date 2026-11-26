# Examen Final — Arquitectura de Computadoras y Sistemas Operativos

**Servicio Nacional de Promoción Profesional (SNPP) — Instituto Tecnológico Superior**
Carrera: Técnico Superior en Programación de Aplicaciones Informáticas

Esta es la página web del examen final. La tarea consiste en **desplegarla en un servidor VPS con Ubuntu 24.04**, conectándose por **SSH**, usando el stack **Apache + PHP + MySQL**.

La página tiene dos pantallas:

- **Inicio (`index.html`)**: HTML puro con la información de la asignatura y los logotipos de la institución. Se ve siempre, aunque PHP o MySQL no funcionen. Mediante JavaScript consulta `alumno.php` para mostrar los datos del estudiante (nombres y apellidos, acerca de mí) y del servidor, e indica si la información está incompleta o **qué es lo que está fallando** (PHP, configuración, conexión a la Base de Datos, etc.).
- **Actualizar info (`actualizar.php`)**: formulario para guardar los datos del estudiante en la base de datos.

## Estructura del proyecto

```
web-final-acyso/
├── config.php           Configuración de MySQL (usuario "web" y su contraseña)
├── configurar-bd.sql    Script que crea la base de datos y la tabla
├── README.md            Este archivo
└── public/              Archivos que se publican en Apache (/var/www/html)
    ├── index.html       Página de inicio (HTML puro)
    ├── js/inicio.js     Consulta alumno.php y muestra los datos o la falla
    ├── alumno.php       Devuelve los datos del alumno y del servidor en JSON
    ├── actualizar.php   Formulario para actualizar los datos del estudiante
    ├── inc/
    │   ├── bd.php       Funciones de acceso a la base de datos
    │   ├── encabezado.php
    │   └── pie.php
    ├── css/estilos.css
    └── logos/           Logotipos SNPP e ITS
```

`config.php` está **fuera** de `public/` a propósito: en el servidor se copia a `/var/www/config.php`, fuera de la carpeta pública, para que la contraseña de MySQL nunca se pueda descargar desde el navegador (ni siquiera si PHP no funciona).

Base de datos: `examen_acyso`, con una sola tabla:

| Tabla `alumno`    | Tipo                          |
|-------------------|-------------------------------|
| `id`              | INT UNSIGNED, AUTO_INCREMENT, PK |
| `nombre_apellido` | VARCHAR(150)                  |
| `acerca_de_mi`    | TEXT                          |

---

## Pasos para levantar la página en Ubuntu 24.04

> Los comandos marcados con `$` se ejecutan **en el servidor**, después de conectarse por SSH.
> Reemplace `usuario` e `IP_DEL_SERVIDOR` por los datos de su VPS.

### 1. Conectarse al servidor por SSH

Desde la computadora local:

```bash
ssh usuario@IP_DEL_SERVIDOR
```

Si el proveedor entrega una clave privada (archivo `.pem` o similar):

```bash
chmod 600 ruta/a/la/clave.pem
ssh -i ruta/a/la/clave.pem usuario@IP_DEL_SERVIDOR
```

(`ssh` rechaza la clave si otros usuarios pueden leerla; por eso el `chmod 600`.)

### 2. Actualizar el sistema

```bash
$ sudo apt update
$ sudo apt upgrade -y
```

> Si durante la actualización aparece una pantalla preguntando qué servicios reiniciar, aceptar con `Enter`.
> Si se actualizó el kernel, conviene reiniciar con `sudo reboot` y volver a conectarse por SSH.

### 3. Instalar Apache, MySQL, PHP y Git

```bash
$ sudo apt install -y apache2 mysql-server php libapache2-mod-php php-mysql git
```

Verificar que los servicios estén activos:

```bash
$ systemctl status apache2 --no-pager
$ systemctl status mysql --no-pager
$ php -v
```

Si alguno no está activo: `sudo systemctl enable --now apache2` (o `mysql`).

### 4. Abrir el puerto HTTP en el firewall

> **Importante:** permita SSH **antes** de activar el firewall, o perderá la conexión con el servidor.

```bash
$ sudo ufw allow OpenSSH
$ sudo ufw allow 'Apache'
$ sudo ufw enable
$ sudo ufw status
```

`ufw enable` advierte que puede cortar las conexiones SSH: responder `y` (SSH ya quedó permitido).
El perfil `OpenSSH` abre el puerto 22; si su VPS usa SSH en otro puerto, permitirlo antes con
`sudo ufw allow PUERTO/tcp`.

Si el proveedor del VPS tiene su propio firewall (grupos de seguridad, reglas de red, etc.), habilite allí también el puerto **80/TCP**.

### 5. Copiar el proyecto al servidor

**Opción A — con Git** (si el proyecto está publicado en un repositorio remoto):

```bash
$ cd ~
$ git clone URL_DEL_REPOSITORIO web-final-acyso
```

**Opción B — con `scp`** (desde la computadora local, no desde el servidor):

```bash
scp -r web-final-acyso usuario@IP_DEL_SERVIDOR:~/
```

(Si se conecta con una clave privada: `scp -i ruta/a/la/clave.pem -r web-final-acyso usuario@IP_DEL_SERVIDOR:~/`)

En ambos casos el proyecto queda en `~/web-final-acyso` dentro del servidor.

### 6. Crear la base de datos

```bash
$ cd ~/web-final-acyso
$ sudo mysql < configurar-bd.sql
```

El script crea la base `examen_acyso` y la tabla `alumno` con un registro vacío. **No crea usuarios.**
Verificar:

```bash
$ sudo mysql -e "SELECT * FROM examen_acyso.alumno;"
```

### 7. Crear el usuario de base de datos `web`

La página **no** se conecta con `root`, sino con un usuario propio llamado `web` que solo tiene
permisos sobre la base `examen_acyso`. Si alguien llegara a obtener su contraseña, no podría
administrar el resto del servidor MySQL.

> ¿Por qué no `root`? En Ubuntu, el `root` de MySQL usa autenticación `auth_socket`: solo puede
> entrar el usuario `root` del sistema operativo (`sudo mysql`). PHP corre como `www-data` y no
> podría conectarse; además, darle a la web todos los privilegios sería un riesgo.

Entrar a la consola de MySQL como administrador:

```bash
$ sudo mysql
```

Dentro de MySQL (el prompt cambia a `mysql>`), ejecutar lo siguiente, reemplazando
`UnaClaveSegura.2026` por una contraseña propia.

> Use en la contraseña solo **letras, números y los símbolos `.` `-` `_`**. Caracteres como `'`, `"`,
> `\` o `$` rompen el archivo `config.php` o los comandos de la terminal.

```sql
CREATE USER 'web'@'localhost' IDENTIFIED BY 'UnaClaveSegura.2026';
GRANT SELECT, INSERT, UPDATE ON examen_acyso.* TO 'web'@'localhost';
EXIT;
```

- `'web'@'localhost'`: el usuario solo puede conectarse desde el mismo servidor (que es donde corre PHP).
- `GRANT SELECT, INSERT, UPDATE`: puede leer y guardar datos en `examen_acyso`, pero no borrar tablas
  ni acceder a otras bases. Son los únicos permisos que necesita la página.

Verificar que el usuario funciona (pide la contraseña recién creada):

```bash
$ mysql -u web -p -e "SELECT * FROM examen_acyso.alumno;"
```

Debe mostrar la tabla con el registro `1`. Ver también los permisos asignados:

```bash
$ sudo mysql -e "SHOW GRANTS FOR 'web'@'localhost';"
```

> Si se equivocó con la contraseña, puede cambiarla con:
> `sudo mysql -e "ALTER USER 'web'@'localhost' IDENTIFIED BY 'NuevaClave';"`

### 8. Publicar la página en Apache

La carpeta pública de Apache es `/var/www/html`. Se copia ahí el **contenido** de `public/`
(el `index.html` del proyecto reemplaza la página de bienvenida de Apache), y `config.php`
se copia **un nivel más arriba**, en `/var/www/`, con permisos para que solo Apache (`www-data`)
pueda leerlo:

```bash
$ cd ~/web-final-acyso
$ sudo cp -r public/. /var/www/html/
$ sudo cp config.php /var/www/config.php
$ sudo chown root:www-data /var/www/config.php
$ sudo chmod 640 /var/www/config.php
```

- `chown root:www-data`: el dueño es `root` y el grupo es `www-data` (el usuario con el que corre Apache/PHP).
- `chmod 640`: `root` puede leer y escribir, el grupo `www-data` solo leer, y el resto de los usuarios
  del sistema no puede ver la contraseña.

Resultado en el servidor:

```
/var/www/
├── config.php        ← configuración de MySQL (no accesible desde el navegador)
└── html/             ← carpeta pública
    ├── index.html
    ├── alumno.php
    ├── actualizar.php
    └── ...
```

### 9. Configurar la contraseña en `/var/www/config.php`

La página lee los datos de conexión de `/var/www/config.php`. La contraseña se escribe **solo en esa
copia publicada**, no en la del proyecto (`~/web-final-acyso/config.php`). Así la contraseña no queda en
la carpeta del repositorio, no se sube por error con Git y `git pull` no choca con el archivo modificado.

Como el archivo pertenece a `root`, se edita con `sudo`:

```bash
$ sudo nano /var/www/config.php
```

Reemplazar `ESCRIBA_AQUI_LA_CONTRASEÑA` por la contraseña del usuario `web` (paso 7):

```php
return [
    'host'     => 'localhost',
    'puerto'   => 3306,
    'base'     => 'examen_acyso',
    'usuario'  => 'web',
    'clave'    => 'UnaClaveSegura.2026',   // ← la contraseña del usuario web
];
```

Guardar con `Ctrl+O`, `Enter` y salir con `Ctrl+X`. Luego reiniciar Apache:

```bash
$ sudo systemctl restart apache2
```

Verificar que los permisos no cambiaron (debe verse `-rw-r----- 1 root www-data`):

```bash
$ ls -l /var/www/config.php
```

### 10. Probar

Desde el propio servidor:

```bash
$ curl -I http://localhost/
$ curl http://localhost/alumno.php
```

El primero debe responder `HTTP/1.1 200 OK` y el segundo un texto JSON que empieza con
`{"php":true,"error":null,...`. Si `error` no es `null`, ver la sección *Solución de problemas*.

Luego abrir en el navegador:

```
http://IP_DEL_SERVIDOR/
```

La página de inicio debe mostrar la insignia **"Información incompleta"**. Presionar **Actualizar info**,
completar el formulario y guardar: al volver al inicio debe aparecer **"Información completa"** con sus datos.

### 11. Actualizar la página después de hacer cambios

```bash
$ cd ~/web-final-acyso
$ git pull                       # solo si usó Git
$ sudo cp -r public/. /var/www/html/
```

> **No** vuelva a copiar `config.php` a `/var/www/`: reemplazaría el archivo configurado y se perdería la contraseña.
> Si necesita cambiar la contraseña del usuario `web`, edite directamente `sudo nano /var/www/config.php` (paso 9).

---

## Solución de problemas

La página de inicio indica en la tarjeta del estudiante qué es lo que está fallando:

| Mensaje en la página | Causa probable / solución |
|----------------------|---------------------------|
| **PHP no está funcionando en el servidor.** | Falta el módulo de PHP para Apache: `sudo apt install -y php libapache2-mod-php` y `sudo systemctl restart apache2`. |
| **PHP no tiene instalado el soporte para MySQL (php-mysql).** | `sudo apt install -y php-mysql` y `sudo systemctl restart apache2`. |
| **No se encontró la configuración de la Base de Datos (config.php).** | Falta copiar `config.php` a `/var/www/config.php` o sus permisos están mal (paso 8). |
| **La conexión a la Base de Datos no está funcionando.** | MySQL no está instalado o está detenido (`sudo systemctl start mysql`); no se creó el usuario `web` (paso 7); la contraseña de `/var/www/config.php` no coincide con la del usuario `web` o sigue el texto `ESCRIBA_AQUI_LA_CONTRASEÑA` (paso 9); falta el `GRANT` del paso 7; o no se ejecutó el paso 6. El motivo exacto queda en el log de Apache (ver abajo). |
| **No se pudo leer la tabla "alumno" de la Base de Datos.** | La base existe pero no la tabla: volver a ejecutar `configurar-bd.sql` (paso 6). |

Otros problemas:

| Síntoma | Causa probable / solución |
|---------|---------------------------|
| Se ve la página "Apache2 Ubuntu Default Page" | No se copió el contenido de `public/` a `/var/www/html` (paso 8). |
| La página no abre desde afuera, pero `curl localhost` funciona | Puerto 80 bloqueado por `ufw` o por el firewall del proveedor (paso 4). |
| `CREATE USER` falla con *Your password does not satisfy the current policy requirements* | MySQL tiene activada la validación de contraseñas: usar una más larga, con mayúsculas, minúsculas, números y símbolos. |
| `CREATE USER` falla con *Operation CREATE USER failed for 'web'@'localhost'* | El usuario ya existe. Para cambiarle la contraseña usar `ALTER USER` (paso 7). |
| `mysql -u web -p` responde *Access denied for user 'web'@'localhost'* | Contraseña incorrecta o el usuario no existe: revisar con `sudo mysql -e "SELECT user, host FROM mysql.user;"`. |

Ver los errores de Apache/PHP en tiempo real:

```bash
$ sudo tail -f /var/log/apache2/error.log
```

> El detalle técnico de cada falla de la Base de Datos queda registrado en ese log con el prefijo `[examen-acyso]`:
> `sudo grep examen-acyso /var/log/apache2/error.log`
