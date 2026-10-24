Proyecto: prototipo de sistema de gestión de adhesiones comunitarias (TFG de Análisis de Sistemas Informáticos, Encarnación, Paraguay). Una adhesión es una actividad comunitaria de recaudación (no una rifa). El sistema genera unidades numeradas de cada adhesión, el adherente las compra sin cuenta adjuntando comprobante de transferencia y recibe un QR para el retiro.

Stack: Laravel 12, PHP 8.2, MySQL, Blade, Bootstrap (con Vite) y JavaScript. Arquitectura monolítica MVC. Sin starter kits (no Breeze ni Jetstream). Idioma del código de dominio: español (tablas, modelos y variables de negocio en español); mensajes y vistas en español.

Roles del sistema (enum App\Enums\Rol): AdministradorPlataforma, AdministradorOrganizacion, Tesorero, EncargadoRetiro. El adherente no tiene cuenta.

Reglas de diseño:
- Multiorganización en una sola base de datos: las tablas de negocio llevan organizacion_id y se aíslan con un global scope (trait PerteneceAOrganizacion).
- Las tablas de negocio que pertenecen a una organización (adhesiones, unidades, compras, aportes, etc.) llevan organizacion_id, created_by, updated_by y softDeletes.
- Excepciones: la tabla organizaciones es la raíz del aislamiento y no lleva organizacion_id, created_by ni updated_by (solo timestamps y softDeletes). La auditoría de su aprobación o rechazo se agregará con campos propios al implementar el alta de organizaciones. La tabla users tampoco lleva estos campos.
- Los montos en guaraníes se guardan como enteros, sin decimales.
- Las rutas públicas no tienen usuario autenticado: deben filtrar explícitamente por adhesión.

Metodología: Extreme Programming. Trabajamos en iteraciones pequeñas, con pruebas automatizadas y commits frecuentes en Git, en español.

Regla importante: no inventes funcionalidades ni requisitos. Si algo no está definido, preguntame antes de implementarlo. Hay decisiones pendientes que no debés resolver por tu cuenta.