# AdhesCom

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
