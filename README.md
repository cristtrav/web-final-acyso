# Examen Final — Arquitectura de Computadoras y Sistemas Operativos

**Servicio Nacional de Promoción Profesional (SNPP) — Instituto Tecnológico Superior**
Carrera: Técnico Superior en Programación de Aplicaciones Informáticas

Esta es la página web del examen final. La tarea consiste en **desplegarla en un servidor VPS con Ubuntu 24.04**, conectándose por **SSH**, usando el stack **Apache + PHP + MySQL**.

La página tiene dos pantallas:

- **Inicio (`index.html`)**: HTML puro con la información de la asignatura y los logotipos de la institución. Se ve siempre, aunque PHP o MySQL no funcionen. Mediante JavaScript consulta `alumno.php` para mostrar los datos del estudiante (nombres y apellidos, acerca de mí) y del servidor, e indica si la información está incompleta o **qué es lo que está fallando** (PHP, configuración, conexión a la Base de Datos, etc.).
- **Actualizar info (`actualizar.php`)**: formulario para guardar los datos del estudiante en la base de datos.

## Datos de acceso de cada alumno

Todos los alumnos usan la misma **IP pública: `24.152.40.30`**.

Cada alumno tiene asignados **su propio puerto SSH, su propio puerto HTTP, su usuario, su contraseña
y el nombre de dominio que debe crear en No-IP**.
Estos datos están en el siguiente documento:

**[Usuarios, contraseñas y puertos por alumno (Google Sheets)](https://docs.google.com/spreadsheets/d/13Ro8UWIsQmJkRaazsV0QGnt91H6dOeHlJsW9FzFtzu8/edit?usp=sharing)**

| Dato           | Dónde se usa                                   | Valor                         |
|----------------|------------------------------------------------|-------------------------------|
| IP pública     | SSH, `scp` y navegador                         | `24.152.40.30` (igual para todos) |
| `PUERTO_SSH`   | Conexión por SSH y copia con `scp`             | Según el documento            |
| `PUERTO_HTTP`  | Navegador, **solo** al entrar por la IP pública | Según el documento            |
| `usuario`      | Usuario del sistema para entrar por SSH        | Según el documento            |
| Contraseña     | Se escribe cuando SSH la pide                  | Según el documento            |
| `DOMINIO`      | Dominio a crear en No-IP (paso 12)             | Según el documento            |

> Los puertos de cada alumno se redirigen a los puertos estándar **dentro** de su servidor
> (22 para SSH y 80 para HTTP). Por eso, dentro del servidor, Apache sigue escuchando en el puerto 80
> y no hace falta cambiar su configuración.

> **La página se puede abrir de dos formas:**
> - Con la **IP pública**, indicando su puerto HTTP: `http://24.152.40.30:PUERTO_HTTP/` (ej.: `http://24.152.40.30:8001/`).
> - Con su **dominio** (paso 12), **sin puerto**, por HTTP o HTTPS: `http://DOMINIO/` o `https://DOMINIO/`
>   (ej.: `https://alumno01.ddns.net/`). Un proxy inverso recibe las peticiones a los dominios en los
>   puertos estándar (80 y 443) y las envía al servidor de cada alumno.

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
> Reemplace `usuario`, `PUERTO_SSH`, `PUERTO_HTTP` y `DOMINIO` por sus propios datos
> (ver [Datos de acceso de cada alumno](#datos-de-acceso-de-cada-alumno)).

### 1. Conectarse al servidor por SSH

Desde la computadora local, indicando su puerto SSH con `-p`:

```bash
ssh -p PUERTO_SSH usuario@24.152.40.30
```

Por ejemplo, si su puerto SSH es `2201` y su usuario es `alumno01`:

```bash
ssh -p 2201 alumno01@24.152.40.30
```

La primera vez, SSH pregunta si confía en el servidor (*Are you sure you want to continue connecting?*):
responder `yes`. Luego escribir la contraseña (no se ve mientras se escribe; es normal).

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

### 4. Revisar el firewall

Primero verificar si el firewall (`ufw`) está activo:

```bash
$ sudo ufw status
```

- Si responde **`Status: inactive`**: **dejarlo desactivado** por practicidad y pasar al paso 5.
  No hace falta abrir ningún puerto ni ejecutar `ufw enable`.
- Si responde **`Status: active`**: permitir SSH y HTTP para que el servidor siga accesible:

```bash
$ sudo ufw allow OpenSSH
$ sudo ufw allow 'Apache'
$ sudo ufw status
```

El perfil `OpenSSH` abre el puerto 22 y el perfil `Apache` el puerto 80, que son los puertos
**dentro** del servidor. No hace falta abrir en `ufw` su `PUERTO_SSH` ni su `PUERTO_HTTP`: esos se
usan solo desde afuera y se redirigen a 22 y 80.

### 5. Copiar el proyecto al servidor

**Opción A — con Git**:

```bash
$ cd ~
$ git clone https://github.com/cristtrav/web-final-acyso.git web-final-acyso
```

**Opción B — con `scp`** (desde la computadora local, no desde el servidor):

```bash
scp -P PUERTO_SSH -r web-final-acyso usuario@24.152.40.30:~/
```

(Atención: en `scp` el puerto se indica con **`-P` mayúscula**, a diferencia de `ssh`, que usa `-p` minúscula.)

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

(Dentro del servidor se usa `localhost` sin puerto, porque Apache escucha en el 80.)

Luego abrir en el navegador, desde la computadora local, con su puerto HTTP:

```
http://24.152.40.30:PUERTO_HTTP/
```

Por ejemplo, si su puerto HTTP es `8001`: `http://24.152.40.30:8001/`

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

### 12. Crear un dominio en No-IP y vincularlo a la IP pública

Para que la página se pueda abrir con un nombre en lugar de la IP, cada alumno crea un dominio
gratuito en [noip.com](https://www.noip.com/) que apunte a `24.152.40.30`.

> **Importante:** el **nombre de dominio exacto** que debe usar cada alumno está en el
> [documento de acceso](https://docs.google.com/spreadsheets/d/13Ro8UWIsQmJkRaazsV0QGnt91H6dOeHlJsW9FzFtzu8/edit?usp=sharing).
> Use ese nombre tal cual figura, sin cambiarlo. En los ejemplos se usa `DOMINIO`.

Este paso se hace **desde el navegador de la computadora local**, no en el servidor:

1. Entrar a [noip.com](https://www.noip.com/) y crear una cuenta gratuita (**Sign Up**).
   Confirmar la cuenta con el correo que envía No-IP.
2. Iniciar sesión e ir a **Dynamic DNS → No-IP Hostnames → Create Hostname**.
3. Completar el formulario:
   - **Hostname**: la primera parte del nombre de dominio del documento.
   - **Domain**: el dominio que figura en el documento (por ejemplo, `ddns.net`).
   - **Record Type**: `DNS Host (A)`.
   - **IPv4 Address**: `24.152.40.30`.
4. Presionar **Create Hostname**.

Verificar desde la computadora local que el dominio ya responde con la IP pública (puede tardar unos minutos):

```bash
nslookup DOMINIO
```

Debe mostrar `Address: 24.152.40.30`. Luego abrir en el navegador, **sin indicar puerto**:

```
http://DOMINIO/
https://DOMINIO/
```

Por ejemplo: `http://alumno01.ddns.net/` o `https://alumno01.ddns.net/`

> **¿Por qué con el dominio no se pone el puerto?** En la IP pública hay un **proxy inverso** que recibe
> las peticiones en los puertos estándar (80 para HTTP y 443 para HTTPS). Según el dominio pedido, el proxy
> envía la petición al servidor de cada alumno. Por eso el dominio debe ser **exactamente** el del
> documento: si el nombre es distinto, el proxy no sabe a qué servidor enviarla.

**Resumen de cómo acceder a la página:**

| Acceso          | Dirección                          | ¿Lleva puerto?            | Ejemplo                        |
|-----------------|------------------------------------|---------------------------|--------------------------------|
| Con el dominio  | `http://DOMINIO/` o `https://DOMINIO/` | **No** (puertos estándar) | `https://alumno01.ddns.net/`   |
| Con la IP pública | `http://24.152.40.30:PUERTO_HTTP/` | **Sí**, su `PUERTO_HTTP`  | `http://24.152.40.30:8001/`    |

> El proxy inverso solo atiende la página web. Para **SSH** el puerto sigue siendo obligatorio, aunque se
> use el dominio: `ssh -p PUERTO_SSH usuario@DOMINIO`.

> En la cuenta gratuita, No-IP envía cada 30 días un correo para **confirmar** el dominio.
> Si no se confirma, el dominio se desactiva.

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
| La página no abre desde afuera, pero `curl localhost` funciona | Revisar que la dirección incluya su `PUERTO_HTTP` (`http://24.152.40.30:PUERTO_HTTP/`) y, si `ufw` está activo, que el puerto 80 esté permitido (paso 4). |
| `nslookup DOMINIO` no devuelve `24.152.40.30` | Esperar unos minutos; si sigue igual, revisar en No-IP que el nombre coincida con el del documento y que la IP sea `24.152.40.30` (paso 12). |
| La página abre con la IP y el puerto, pero no con el dominio | Revisar que el dominio creado en No-IP sea **exactamente** el del documento (el proxy inverso no reconoce otros nombres) y que se acceda **sin puerto**: `http://DOMINIO/` (paso 12). |
| `ssh` responde *Connection refused* o *Connection timed out* | Falta `-p PUERTO_SSH` o el puerto es incorrecto: revisar el [documento de acceso](https://docs.google.com/spreadsheets/d/13Ro8UWIsQmJkRaazsV0QGnt91H6dOeHlJsW9FzFtzu8/edit?usp=sharing). |
| Se perdió la conexión SSH después de `ufw enable` | No se ejecutó `sudo ufw allow OpenSSH` antes de activar el firewall (paso 4). Avisar al docente. |
| `CREATE USER` falla con *Your password does not satisfy the current policy requirements* | MySQL tiene activada la validación de contraseñas: usar una más larga, con mayúsculas, minúsculas, números y símbolos. |
| `CREATE USER` falla con *Operation CREATE USER failed for 'web'@'localhost'* | El usuario ya existe. Para cambiarle la contraseña usar `ALTER USER` (paso 7). |
| `mysql -u web -p` responde *Access denied for user 'web'@'localhost'* | Contraseña incorrecta o el usuario no existe: revisar con `sudo mysql -e "SELECT user, host FROM mysql.user;"`. |

Ver los errores de Apache/PHP en tiempo real:

```bash
$ sudo tail -f /var/log/apache2/error.log
```

> El detalle técnico de cada falla de la Base de Datos queda registrado en ese log con el prefijo `[examen-acyso]`:
> `sudo grep examen-acyso /var/log/apache2/error.log`
