# Registro XP

| Fecha | Historia o tarea | Commit | Resultado de pruebas |
|---|---|---|---|
| 2026-10-24 | Fase 0: base técnica (MySQL, Bootstrap con Vite, layout, enum `Rol`, modelo `Organizacion`, trait `PerteneceAOrganizacion`) | `d3760d5`…`e9bd2a9` | 19 pruebas pasadas (34 aserciones) con `php artisan test` sobre MySQL (`adhesiones_test`) |
| 2026-10-25 | Fase 1: autenticación y roles (login y logout con límite de 5 intentos por minuto, rechazo de organizaciones no aprobadas RN-01, middleware `rol`, panel por rol con rutas de andamiaje, `DesarrolloSeeder`, prueba de aislamiento RN-05/RNF-02) | `6b2ba28`…`606484a` | 52 pruebas pasadas (130 aserciones) con `php artisan test` sobre MySQL (`adhesiones_test`) |
| 2026-10-25 | Fase 2: adhesiones y unidades (trait `RegistraAuditoria`, zona horaria `America/Asuncion` e idioma español, enum `EstadoUnidad`, modelos `Adhesion` y `Unidad`, `AdhesionService` con generación de unidades en una transacción RN-02/RF-04, bloqueo de edición y eliminación RN-09/RF-03, CRUD de adhesiones por rol con validación, listado paginado y adaptado a pantallas chicas, lista de categorías provisional `por_definir`) | `e05285d`…`dfb0f6e` | 96 pruebas pasadas (293 aserciones) con `php artisan test` sobre MySQL (`adhesiones_test`) |
