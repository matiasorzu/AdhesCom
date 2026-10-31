# AdhesCom

Prototipo de gestión de adhesiones comunitarias: Laravel 12, Blade, Bootstrap y Vite, con base MySQL/MariaDB.

## Instalación en Windows con XAMPP

### Requisitos

Versiones con las que se desarrolló y probó el proyecto:

| Herramienta | Versión probada | Exigida por el proyecto |
|---|---|---|
| PHP (el de XAMPP) | 8.2.35 | `^8.2` (composer.json) |
| Composer | 2.10.2 | — |
| Node.js / npm | 24.22.1 / 11.19.1 | — |
| MariaDB (instalada aparte, LTS) | 12.3.3 | MySQL o MariaDB con InnoDB |
| Laravel | 12.70.0 | `^12.0` |

De XAMPP se usa solo PHP (`C:\xampp\php\php.exe`, con su `php.ini`), del que dependen `php artisan` y Composer. La MariaDB que trae XAMPP (10.4) ya no tiene soporte: se instala MariaDB por separado, como servicio de Windows, con el instalador MSI de mariadb.org, y la MySQL de XAMPP queda apagada (las dos usan el puerto 3306).

| Parte de XAMPP | Uso en el proyecto |
|---|---|
| PHP | Sí: ejecuta `php artisan serve`, `php artisan test` y Composer. |
| MySQL/MariaDB | No: la reemplaza el servicio MariaDB. Debe quedar apagada. |
| Apache | No: el servidor de desarrollo es `php artisan serve`. |
| Panel de control | No hace falta abrirlo: el servicio MariaDB arranca con Windows. |
| phpMyAdmin | Opcional (necesita Apache); HeidiSQL lo reemplaza. |

No desinstalar XAMPP: se perdería el PHP que usa el proyecto.

Extensiones de PHP que usa el proyecto y vienen activas en XAMPP: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` y `curl`. No hace falta `gd`: los QR se generan en SVG.

### Pasos

1. Con el servicio **MariaDB** en ejecución, crear las dos bases y un usuario propio para la aplicación (por ejemplo, desde HeidiSQL, que viene con el instalador). No usar `root`: el instalador lo configura con autenticación de Windows (`gssapi`), que PHP no soporta.
   ```sql
   CREATE DATABASE adhesiones CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE adhesiones_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'adhesiones'@'localhost' IDENTIFIED BY 'una-contrasena';
   CREATE USER 'adhesiones'@'127.0.0.1' IDENTIFIED BY 'una-contrasena';
   GRANT ALL PRIVILEGES ON adhesiones.* TO 'adhesiones'@'localhost', 'adhesiones'@'127.0.0.1';
   GRANT ALL PRIVILEGES ON adhesiones_test.* TO 'adhesiones'@'localhost', 'adhesiones'@'127.0.0.1';
   ```
   `adhesiones` es la base de desarrollo y `adhesiones_test` la de las pruebas.
2. Clonar el repositorio:
   ```
   git clone https://github.com/matiasorzu/AdhesCom.git
   cd AdhesCom
   ```
3. Instalar las dependencias:
   ```
   composer install
   npm install
   ```
4. Crear el `.env` a partir del ejemplo y generar la clave:
   ```
   copy .env.example .env
   php artisan key:generate
   ```
5. Completar en el `.env` la conexión (con el usuario del paso 1) y la contraseña de los usuarios de ejemplo:
   ```
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=adhesiones
   DB_USERNAME=adhesiones
   DB_PASSWORD=una-contrasena
   SEED_PASSWORD=una-contrasena-para-los-usuarios-de-ejemplo
   ```
   Los correos no se envían: con `MAIL_MAILER=log` se escriben en `storage/logs/laravel.log` (ahí aparecen las contraseñas provisorias).
6. Crear las tablas y los usuarios de ejemplo:
   ```
   php artisan migrate --seed
   ```
7. Compilar los recursos y levantar el servidor:
   ```
   npm run build
   php artisan serve
   ```
   El sistema queda en http://localhost:8000. Mientras se modifica el código, `npm run dev` reemplaza a `npm run build`.

No hace falta `php artisan storage:link`: los comprobantes se guardan en el disco privado `local` (con `'serve' => false`), que no se publica, y el tesorero los abre por una ruta autenticada. Ninguna parte del sistema usa el disco `public`.

### Usuarios de ejemplo

Los crea `DesarrolloSeeder` (incluido en `migrate --seed`, solo en los entornos `local` y `testing`). Todos usan la contraseña definida en `SEED_PASSWORD`.

| Correo | Rol | Organización |
|---|---|---|
| `admin@example.test` | Administrador de plataforma | — |
| `admin.a@example.test` | Administrador de organización | Organización de ejemplo A |
| `tesorero.a@example.test` | Tesorero | Organización de ejemplo A |
| `retiro.a@example.test` | Encargado de retiro | Organización de ejemplo A |
| `admin.b@example.test` | Administrador de organización | Organización de ejemplo B |

La Organización de ejemplo B sirve para comprobar el aislamiento entre organizaciones.

### Pruebas automatizadas

Las pruebas usan la base `adhesiones_test` (definida en `phpunit.xml`) con las credenciales del `.env`, así que el servicio MariaDB tiene que estar en ejecución. Cada prueba recrea las tablas; la base de desarrollo no se toca.

```
php artisan test
```

Para correr un solo archivo o una sola prueba: `php artisan test --filter=TesoreriaTest`.

### Liberación de reservas vencidas

Las unidades elegidas quedan reservadas 10 minutos (RN-11). El comando `adhesiones:liberar-reservas` las devuelve a `disponible`, y está programado cada minuto en `routes/console.php`. Para que el programador corra, dejar abierta otra consola con:

```
php artisan schedule:work
```

También se puede ejecutar una vez a mano: `php artisan adhesiones:liberar-reservas`. Aunque el programador no corra, una reserva vencida ya cuenta como disponible en las consultas y en una nueva reserva; el comando limpia la base.

### Cámara para escanear el QR de retiro

El encargado de retiro escanea el QR en `/retiro`. Los navegadores solo dan acceso a la cámara en **HTTPS** o en **localhost**:

- En la misma PC, entrar por http://localhost:8000 (no por la IP de la red).
- Desde un celular, usar un túnel HTTPS que corra en la misma PC y apunte a `http://localhost:8000`. La aplicación confía en los encabezados del proxy solo si llegan desde `127.0.0.1` o `::1` (`trustProxies` en `bootstrap/app.php`), así que genera las URLs con el dominio HTTPS del túnel.

Si la cámara no está disponible, la página lo avisa y el código se puede ingresar a mano.

## Datos de demostración

`DemostracionSeeder` carga datos para la defensa y las capturas. No se ejecuta con `php artisan db:seed` ni con `migrate --seed`: hay que pedirlo por su nombre. Solo corre en los entornos `local` y `testing`, y necesita `SEED_PASSWORD` en el `.env` (es la contraseña de los usuarios de ejemplo).

```
php artisan db:seed --class=DemostracionSeeder
```

Primero crea, si no existen, los usuarios de `DesarrolloSeeder` (`admin@example.test`, `admin.a@example.test`, `tesorero.a@example.test`, `retiro.a@example.test` y `admin.b@example.test`). Después carga, en la Organización de ejemplo A:

- **Demostración: almuerzo solidario** (abierta): cuatro compras: dos confirmadas, una anulada por el tesorero y una retirada por el encargado de retiro.
- **Demostración: venta de empanadas** (cerrada por fecha hace 20 días): dos compras confirmadas y una unidad extraordinaria.

Cada operación pasa por el servicio real, con el usuario que corresponde, así que la bitácora se genera sola. Los adherentes, correos (`@example.test`), teléfonos y comprobantes (PDF con la leyenda "Comprobante ficticio") son inventados.

Si los datos de demostración ya existen, el seeder avisa y no hace nada.

### Volver al estado limpio

`migrate:fresh` borra **todas** las tablas de la base del `.env`, incluidos los datos cargados a mano, y las vuelve a crear (los triggers de la bitácora también). Los comprobantes son archivos y hay que borrarlos aparte.

```
php artisan migrate:fresh --seed
```

Y en PowerShell, para borrar los comprobantes:

```
Remove-Item -Recurse -Force storage/app/private/comprobantes
```

Queda la base con los usuarios de `DesarrolloSeeder` y sin adhesiones. Para volver a cargar la demostración, ejecutá de nuevo el seeder.
