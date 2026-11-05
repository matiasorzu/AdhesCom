Proyecto: prototipo de sistema de gestión de adhesiones comunitarias (TFG de Análisis de Sistemas Informáticos, Encarnación, Paraguay). Una adhesión es una actividad comunitaria de recaudación (no una rifa). El sistema genera unidades numeradas de cada adhesión, el adherente las compra sin cuenta adjuntando comprobante de transferencia y recibe un QR para el retiro.

Stack: Laravel 12, PHP 8.2, MySQL/MariaDB, Blade, Bootstrap (con Vite) y JavaScript. Arquitectura monolítica MVC. Sin starter kits (no Breeze ni Jetstream). Idioma del código de dominio: español (tablas, modelos y variables de negocio en español); mensajes y vistas en español.

Entorno de desarrollo: MariaDB 12.3.3 (LTS), instalada aparte como servicio de Windows en el puerto 3306; de XAMPP se usa solo PHP (C:\xampp\php) y su MySQL queda apagada. La conexión usa el driver mysql de Laravel con el usuario adhesiones (no root: el instalador lo configura con gssapi, que PHP no soporta), con permisos solo sobre las bases adhesiones (desarrollo) y adhesiones_test (pruebas, definida en phpunit.xml), ambas utf8mb4 / utf8mb4_unicode_ci. Los comandos para crear las bases y el usuario están en el README (Instalación, paso 1).

Roles del sistema (enum App\Enums\Rol): AdministradorPlataforma, AdministradorOrganizacion, Tesorero, EncargadoRetiro. El adherente no tiene cuenta.

Reglas de diseño:
- Multiorganización en una sola base de datos: las tablas de negocio llevan organizacion_id y se aíslan con un global scope (trait PerteneceAOrganizacion).
- Las tablas de negocio que pertenecen a una organización (adhesiones, unidades, compras, aportes, etc.) llevan organizacion_id, created_by, updated_by y softDeletes.
- Excepciones: la tabla organizaciones es la raíz del aislamiento y no lleva organizacion_id, created_by ni updated_by (solo timestamps y softDeletes). La auditoría de su aprobación o rechazo se registra en la tabla solicitudes_organizacion (revisada_por y revisada_en); organizaciones no lleva campos de auditoría propios. La tabla users tampoco lleva estos campos. La tabla compras no lleva created_by ni updated_by, porque la crea una persona sin cuenta; su organizacion_id se asigna siempre a mano desde la adhesión.
- Excepción adicional: la tabla solicitudes_organizacion es de plataforma, no pertenece a ninguna organización: no usa PerteneceAOrganizacion, no lleva organizacion_id, created_by ni updated_by (la crea una persona sin cuenta). Su auditoría es revisada_por y revisada_en. La organización creada al aprobar se vincula en organizacion_creada_id (nombre distinto a propósito, para no confundirlo con el campo de aislamiento).
- Excepción adicional: la tabla registro_operaciones (bitácora) no lleva created_by, updated_by, updated_at ni softDeletes; el autor se guarda en user_id (nulo si fue un adherente sin cuenta o el sistema). Su organizacion_id es nullable (nulo en eventos de plataforma).
- Los montos en guaraníes se guardan como enteros, sin decimales.
- Las rutas públicas no tienen usuario autenticado: deben filtrar explícitamente por adhesión. Los servicios del flujo público (reserva, compra, liberación de reservas) y la consulta pública no dependen de quién tenga sesión iniciada: usan withoutGlobalScope('organizacion') sobre Unidad y Compra (solo ese scope, para conservar el filtro de SoftDeletes) y filtran siempre por la adhesión indicada. Las adhesiones públicas se buscan con Adhesion::publicas(). withoutGlobalScopes() (todos los scopes) se usa solo para verificar la unicidad de codigo_qr y codigo_publico en toda la plataforma, incluidos los registros eliminados.
- El modelo User no usa el trait PerteneceAOrganizacion (ver la regla de usuarios más abajo).
- Las reglas de negocio se validan en los servicios y en los modelos, no solo en controladores ni vistas. Los controladores traducen las excepciones de dominio a respuestas HTTP, sin repetir la validación.

Metodología: Extreme Programming. Trabajamos en iteraciones pequeñas, con pruebas automatizadas y commits frecuentes en Git, en español.

Regla importante: no inventes funcionalidades ni requisitos. Si algo no está definido, preguntame antes de implementarlo. Hay decisiones pendientes que no debés resolver por tu cuenta.


Reglas de negocio y decisiones vigentes:

- Una adhesión es una actividad de recaudación. Tiene precio unitario fijo (guaraníes, entero), cantidad de unidades de 1 a 300 inclusive, y fecha de inicio y fin.
- Al crear una adhesión se generan sus unidades numeradas desde 1, y la numeración es independiente en cada adhesión (RN-02). Todo en una transacción: no puede quedar una adhesión sin sus unidades.
- Estados de una unidad: disponible, reservada, vendida, retirada, extraordinaria.
- Una adhesión solo puede editarse o eliminarse si todas sus unidades están en 'disponible' (RN-09).
- Un adherente compra de 1 a 5 unidades por operación (RN-10). Las unidades elegidas quedan bloqueadas 10 minutos; si la compra no se confirma, vuelven a 'disponible' (RN-11).
- Un QR corresponde a una compra y agrupa sus unidades; es único en toda la plataforma y solo puede usarse una vez para el retiro, completo y sin retiro parcial (RN-03, RN-04).
- Ninguna organización opera sin ser aprobada por el Administrador de Plataforma (RN-01). Los usuarios solo operan dentro de su organización (RN-05).
- Solo se puede reservar y comprar en una adhesión abierta: su organización está aprobada (RN-01) y la fecha actual está entre fecha_inicio y fecha_fin. Las dos condiciones se comprueban por separado: la organización aprobada, al buscar la adhesión con Adhesion::publicas() en PublicoController (si no está aprobada, la ruta responde 404); el rango de fechas, con Adhesion::estaVigente(), que comprueban ReservaService::reservar() y CompraService::confirmar() (lanzan AdhesionFueraDePeriodoException). El rango de fechas es una decisión provisoria, pendiente de confirmar.
- El monto inicial (dinero de la comisión o donado) NO forma parte de las unidades: se informa aparte en el reporte final. Todavía no se implementa.
- Anulación de compra: solo el rol Tesorero puede anular una compra, con un motivo obligatorio (máximo 500 caracteres), y nunca una compra ya retirada. La compra no se borra: queda anulada (anulada_en, anulada_por, motivo_anulacion) y guarda los números de sus unidades. Sus unidades vuelven a 'disponible' y pierden el vínculo con la compra. El QR de una compra anulada ya no sirve para el retiro. El comprador no puede reemplazar el comprobante: debe volver a comprar. El comprador ve el motivo en la página pública de su compra; el envío por correo es una mejora futura.
- El sistema no verifica automáticamente la autenticidad de las transferencias; esa verificación es manual y externa. La anulación es el mecanismo para invalidar una compra cuyo comprobante resulta falso.
- Unidad extraordinaria (RN-07): la registra el tesorero de forma retroactiva, sin QR, en estado 'extraordinaria'. Su número es el mayor número existente de la adhesión + 1 (queda por encima de la cantidad original). No suma al total recaudado (decisión provisoria, pendiente).
- Total recaudado de una adhesión = unidades en estado 'vendida' o 'retirada' de compras no anuladas × precio unitario.
- Antes de confirmar una compra, el comprador ve una vista previa del comprobante y debe confirmar que es el correcto.
- Una persona sin cuenta solicita la creación de una organización con un formulario público (nombre de la organización; del solicitante: nombre, correo, teléfono; estos datos mínimos son provisorios). La solicitud queda 'pendiente'.
- La solicitud exige adjuntar una nota (foto JPG/PNG o PDF, hasta 5 MB), validada por un ente regulador. Se guarda en el disco local privado (notas-solicitudes/). El sistema no la verifica: el Administrador de Plataforma la revisa a mano en el detalle de la solicitud antes de aprobar (y por lo tanto antes de que se envíen las credenciales). Las solicitudes anteriores a este requisito tienen la nota nula.
- No puede haber más de una solicitud pendiente simultánea para el mismo solicitante (identificado por su correo) ni para la misma organización (nombre sin distinguir mayúsculas) (RN-08). Una solicitud rechazada no bloquea: el solicitante puede enviar una nueva con datos corregidos.
- El Administrador de Plataforma revisa las solicitudes. Al aprobar: se crea la organización en estado 'aprobada' y un usuario AdministradorOrganizacion con una contraseña provisoria aleatoria, que se envía por correo; la contraseña se guarda siempre hasheada. Al rechazar: se envía un correo automático que NO indica el motivo (RF-02).
- Los correos se envían después de confirmar la transacción. Si el envío falla, la aprobación se mantiene y el Administrador de Plataforma puede reenviar las credenciales (se genera una nueva contraseña provisoria).
- En desarrollo, MAIL_MAILER=log. No inventes credenciales SMTP.
- El AdministradorOrganizacion crea, lista, desactiva, reactiva y reenvía credenciales de usuarios de SU organización. Solo puede crear los roles Tesorero y EncargadoRetiro (nunca AdministradorOrganizacion ni AdministradorPlataforma). No se eliminan usuarios: se desactivan (columna activo). No se editan datos ni roles.
- El correo de un usuario es único en toda la plataforma (una persona = una cuenta = una organización).
- Un usuario nuevo recibe una contraseña provisoria aleatoria por correo, guardada hasheada; el envío se hace después de confirmar la transacción y, si falla, el usuario queda creado y se puede reenviar.
- El modelo User NO usa PerteneceAOrganizacion (provocaría recursión al autenticar). Toda consulta, creación o modificación de usuarios por un AdministradorOrganizacion debe filtrar explícitamente por su organizacion_id; la organizacion_id de un usuario nuevo se toma SIEMPRE del administrador autenticado, nunca del formulario. Un usuario de otra organización responde 404.
- Estado efectivo de una unidad: una unidad 'reservada' cuya reservada_hasta ya venció cuenta como 'disponible' en conteos, filtros y consultas, aunque el comando de liberación todavía no haya corrido.
- Consulta pública (RF-09): muestra, por adhesión, unidades vendidas ('vendida' + 'retirada'), disponibles (estado efectivo), unidades en proceso de compra (reservadas vigentes) y monto recaudado = vendidas × precio_unitario, con barra de progreso. No incluye unidades extraordinarias (pendiente 6) ni los aportes iniciales (reporte final, pendiente). No expone datos personales ni comprobantes.
- Página principal ("/"): es informativa y estática (qué es AdhesCom, qué busca, cómo funciona, solicitud de alta e ingreso); no lista ni busca adhesiones y no consulta la base de datos. Cada adhesión se accede solo por su enlace /a/{codigo}, que comparte la organización. Trabajo futuro, NO implementado: un portal opcional donde cada organización decida si publica su adhesión.
- El total de unidades de una adhesión, para la barra de progreso, excluye las extraordinarias.
- Las compras anuladas nunca cuentan como vendidas ni como aportes.
- Reporte por adherente (RF-11): agrupa las compras de la organización por nombre, teléfono y correo del comprador, normalizados (nombre y correo sin espacios sobrantes y en minúsculas; teléfono solo con dígitos). Es informativo: no impone ningún límite ni restricción a las compras.
- Pendiente de definir, no implementar sin consultarme: verificación automática del comprobante (marca "verificada"), envío de correos al comprador.

- Pendiente de definir, no implementar sin consultarme: categorías de adhesión, estado de cierre de la adhesión, reporte final, verificación del comprobante.

Bitácora de operaciones:

1. La trazabilidad usa una tabla propia (registro_operaciones) y un servicio BitacoraService. Se registra de forma explícita desde los servicios de dominio; no usar observers, eventos de modelo ni paquetes externos.
2. Los controladores nunca escriben en la bitácora. Solo lo hacen los servicios, dentro de la misma transacción de la operación, para que si la operación falla no quede registro.
3. La bitácora es de solo-agregar: no se edita ni se borra. El modelo RegistroOperacion lanza excepción en updating y deleting, y dos triggers de MySQL (BEFORE UPDATE y BEFORE DELETE sobre registro_operaciones) bloquean además los update() o delete() masivos, DB::table() y el SQL crudo. Los triggers son registro_operaciones_sin_update y registro_operaciones_sin_delete (migración 2026_10_28_000001); responden con SIGNAL SQLSTATE '45000'. Limitación: en MySQL las acciones en cascada de las claves foráneas no activan triggers, así que borrar un usuario pone en nulo el user_id de sus registros (nullOnDelete) sin que los triggers lo impidan.
4. No se guardan datos personales ni secretos. BitacoraService elimina, a cualquier profundidad, las claves: nombre, telefono, correo, email, password, contraseña, comprobante. Tampoco se guarda la IP.
5. Se registran solo las acciones del enum AccionBitacora. No se registran inicios de sesión, reservas ni consultas públicas.
6. Siempre se pasa organizacion_id de forma explícita. Los eventos de plataforma (solicitudes, aprobación o rechazo) llevan organizacion_id nulo. Por eso BitacoraService guarda con saveQuietly(): el evento creating de PerteneceAOrganizacion completaría el nulo con el organizacion_id del usuario autenticado. Salvedad: saveQuietly() omite todos los eventos del modelo, así que cualquier evento creating que se agregue en el futuro a RegistroOperacion no se ejecutaría.
7. Visibilidad: GET /bitacora solo para AdministradorOrganizacion y muestra únicamente su organización. GET /plataforma/bitacora solo para AdministradorPlataforma y muestra únicamente los eventos con organizacion_id nulo. Tesorero y EncargadoRetiro reciben 403. No existe historial público.
8. Los eventos de un adherente sin cuenta (user_id nulo) se muestran como "Adherente (sin cuenta)".
9. Las fechas se muestran en la zona America/Asuncion.
