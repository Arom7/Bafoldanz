# Plan de migración — BAFOLDANZ Digital → Laravel MVC

El proyecto migra de un prototipo web estático (retirado del repositorio) a un proyecto Laravel MVC nuevo, y entrega un **primer MVP en producción**.

## Decisiones tomadas

Acordadas con el dueño del proyecto:

1. **Auth**: sesión web + Blade. Sanctum queda diferenciado para una futura app móvil.
2. **Roles v1**: solo las **2 directoras** (rol `admin`, acceso completo, flag `is_director`). spatie queda instalado para agregar asistentes después.
3. **Catálogos** (sucursales, tipos de grupo y grupos): datos cargados con **seeders en v1**; la UI de administración CRUD va en v1.1.
4. **Producción**: destino **aún no definido** (pendiente). El compose de producción se diseña genérico (VPS con Docker es el escenario asumido).
5. **Convenciones**: URLs, clases y métodos en **inglés**; interfaz en español. Zona horaria `America/La_Paz`, locale `es`, moneda Bs. Diseño mobile-first con el sistema **«Ritmo Andino Glow»** (tokens en `06-diseno-ui.md`).
6. **Retiro de alumnos y pendientes**: retiro con `active` + `retired_at`; **softDeletes solo para borrado administrativo**; se agrega `enrolled_at` (alta o última reactivación). Un mes es "pendiente" solo dentro de la ventana de cobro (`enrolled_at` → `retired_at`).
7. **Filtros de Finanzas**: rango de fechas único con atajos (hoy / semana / mes / rango personalizado), default mes actual; aplica a ingresos, salidas y saldo. El "Cierre del mes" usa el mes calendario actual.
8. **Grupos por sucursal**: un grupo combina un tipo de grupo, una sucursal y un horario. El alumno se inscribe en un solo grupo mediante `registrations`; su sucursal se deriva del grupo y el formulario puede filtrar por sucursal como ayuda visual.
9. **`payments.month`**: columna `DATE` con el primer día del mes; en la app se usa como `YYYY-MM`. Unicidad ticket+mes validada en el Service contra pagos no anulados.
10. **Ubicación del proyecto**: el proyecto Laravel se crea **en esta misma carpeta** (scaffold en un directorio temporal dentro de Docker y se mueve aquí, conservando `docs/` y `AGENTS.md`).
11. **Esquema reestructurado antes del MVP**: alumno con una sola inscripción, finanzas como salidas sin cuentas ni transferencias, y anulación con motivo. Como no hay datos reales, no se edita las migraciones ni se modifica la base de datos, solamente se puede hacer cambios de forma manual.
12. **Mockup como fuente visual (2026-11-23)**: se adopta el proyecto Stitch **“Plataforma Web Bafoldanz Academia”** («Ritmo Andino Glow») como referencia de diseño y UX. El rediseño se aplica al MVP interno; la landing pública, solicitudes/leads, danzas/elencos, salones y métricas académicas quedan **fuera de v1** y se planifican como v1.1. El mockup no redefine reglas de negocio ni el modelo de datos. Detalle en `06-diseno-ui.md`.
13. **Tickets y asistencia (2026-12)**: cada alumno tiene un ticket único que nace con 13 clases; saldo protegido, reserva de `J`, reposición `R`, cierre a las 21:00, renovación de 13 clases por pago y baja automática. Las reglas completas viven en `01-contexto-negocio.md`; el resumen del ciclo en `archive/07-separacion-tickets-asistencias.md`.

Del análisis funcional previo (independiente del mockup visual):

- Ingresos del dashboard son **históricos**; los totales de finanzas usan el filtro de rango (decisión 7). Reglas exactas en `01-contexto-negocio.md` (Cálculos operativos).
- El MVP incluye **editar alumno** y **anular pagos y movimientos** (con auditoría).
- Se agrega base de datos de **tests separada** (ver `05-despliegue.md`).

## Definición de MVP (criterio de aceptación)

El MVP está entregado cuando, en producción, con datos reales y backup diario verificado:

- [ ] Las 2 directoras inician sesión (y solo ellas pueden).
- [ ] Se registran, editan, retiran y reactivan alumnos (con grupo, mensualidad, día de pago y promo).
- [ ] Se cobran y **anulan** mensualidades; un solo pago vigente por alumno y mes.
- [ ] El dashboard muestra pagados/pendientes del mes seleccionado y alertas de pendientes.
- [ ] Se registra asistencia sobre un ticket con 13 clases, saldo protegido, correcciones auditables, reposiciones y vencimiento automático de faltas justificadas; la renovación por pago y la baja automática funcionan a las 21:00 de La Paz.
- [ ] Se registran **salidas de caja** (concepto, monto, fecha y directora opcional) y se **anulan** con auditoría y motivo.
- [ ] Finanzas muestra ingresos/salidas/saldo con filtro de rango y la simulación de reparto 50/50 con reserva.
- [ ] La app es usable en navegadores como Chrome, Safari y Brave (mobile-first, tema oscuro «Ritmo Andino Glow», navegación inferior).
- [ ] `make test` y `make pint-test` en verde; README con rutas.

## Fase 0 — Docker mínimo + scaffold

> Docker va **antes** del scaffold porque no hay PHP/Composer en el host: el proyecto Laravel se crea dentro de un contenedor.

> **Nota (Fase 0):** el stack quedó en **PHP 8.4 + Laravel 13**: los documentos decían PHP 8.3, pero Laravel 13 depende de Symfony 8, que exige PHP ≥ 8.4.1. Decisión del dueño: mantener Laravel 13 y subir la versión de PHP.

- [x] `docker/Dockerfile` (stage `dev`, php:8.4-fpm-alpine — Laravel 13 exige PHP ≥ 8.4 vía Symfony 8, decisión del dueño —, usuario `app` uid=1000/gid=1000) + `docker-compose.yml` local (app + mysql:8.0) + `.env.example` + Makefile básico.
- [x] `composer create-project laravel/laravel` ejecutado **dentro de un contenedor temporal** (imagen `composer:2` corriendo como uid 1000) en un directorio temporal, y luego **se mueve todo a esta carpeta**, conservando `docs/` y `AGENTS.md` en la raíz.
- [x] `git init` en esta carpeta y `.gitignore` que ignore el scaffold temporal.
- [x] Verificación: `make setup && make up` y la ruta de bienvenida de Laravel sirviendo desde el contenedor como uid 1000.

## Fase 1 — Dominio (migraciones, modelos, seeders)

- [x] Migraciones y modelos según `03-modelo-datos.md`. *Nota: el esquema se reestructuró antes del MVP (alumno con una inscripción a grupo, `group_types`, salidas de caja sin cuentas). Como no hay datos reales, el dueño autorizó editar las migraciones existentes; el esquema final está en `03-modelo-datos.md`.*
- [x] Modelos con relaciones, casts y scopes (`scopeActive`, `scopePendingForMonth`, ...).
- [x] Seeders según la estrategia de `03-modelo-datos.md`: `CatalogSeeder` (siempre), `DirectorSeeder` (credenciales por `.env`) y `DemoStudentsSeeder` (solo dev); `DatabaseSeeder` llama al catálogo **y a DirectorSeeder** (decisión del dueño).
- [x] `AttendanceTypeSeeder` (siempre) e inclusión en `DatabaseSeeder` (dependencia del módulo de asistencia).
- [x] Factories para tests.
- [x] **Base de datos de tests separada** (`.env.testing`, `phpunit.xml`) — ver `05-despliegue.md`. *(BD `bafoldanz_test` creada con `make test-db`; valores de conexión en `phpunit.xml`, `.env.testing` no se versiona).*
- [x] Configuración regional: `APP_TIMEZONE=America/La_Paz`, locale `es`. *(Ya presente en `.env.example`; verificado vía `artisan about`).*

## Fase 2 — Módulos core

Cada módulo = FormRequest(s) + `app/Services/…` + Controller + rutas web + vistas Blade + tests.
El detalle de reglas vive en `01-contexto-negocio.md`; aquí solo se registra el avance.

### F2a — Alumnos (`StudentService`) ✅

- [x] `GET /students` con filtros backend (`search`, `status`, `branch_id`, `group_id`), paginación fija en 10 y orden `name ASC`.
- [x] Alta `GET/POST /students`: alumno + inscripción + ticket en una transacción.
- [x] Edición `GET/PUT /students/{id}`: actualiza datos y el grupo sin duplicar la inscripción.
- [x] Retiro y reactivación `PATCH /students/{id}/toggle` + `GET /students/{id}/reactivate`.
- [x] Tests Feature por endpoint (`Student*Test.php`) y filtros/paginación server-side.

### F2b — Tickets y asistencia (`TicketService` + `AttendanceService`) ✅

- [x] Esquema `tickets`, `attendance_types` y `attendances` con `ticket_id`, `record_kind`, `expired_at`, `makeup_status` y `makeup_attendance_id`.
- [x] Alta de alumno crea su ticket con 13 clases; `AttendanceTypeSeeder` carga `P`, `F`, `J`, `R`, `H`, `S`.
- [x] Marcas `P`, `F`, `J`, `R`, `H`, `S` con saldo protegido y una marca de clase por ticket y día.
- [x] `J` con pago previo, una por pago y una pendiente; vence a los 15 días.
- [x] `R` antes de las 21:00 de `expired_at`; sin `R`, el corte genera la `F` de seguimiento.
- [x] Pase de lista con filtros y saldo; detalle de ticket con historial.
- [x] Scheduler diario a las 21:00: cierre de `J` vencidas y baja automática por inactividad.
- [x] Tests de ticket, deltas, saldo, reserva, vencimiento, reposición y baja automática.

### F2c — Pagos (`PaymentService`) — parcial

- [x] Registrar mensualidad, unicidad ticket+mes sobre pagos vigentes, estado Pagado/Pendiente por mes, historial y directora desde configuración provisional.
- [x] Cada pago vigente suma 13 clases al ticket una sola vez.
- [x] Anular pago con auditoría, saldo 0, `J` pendiente cancelada sin `F` y baja del alumno.
- [x] Listado mensual con filtros, paginación, totales e historial reciente; navegación y tests.
- [ ] La reactivación de alumno incluye el pago y las 13 clases en una sola operación.
- [ ] Dashboard: stats y alertas de pendientes del mes seleccionado.

### F2d — Finanzas (`FinanceService`)

- [ ] Registrar salidas de caja (concepto, monto, fecha y directora opcional).
- [ ] Anular movimiento con auditoría y motivo opcional.
- [ ] Totales de ingresos, salidas y saldo con filtro de rango + reparto 50/50 con reserva (simulación).

## Fase 3 — Auth y config base

- [ ] Login/logout con Blade (scaffolding manual; Breeze opcional). Sin registro público.
- [ ] Rol `admin` vía spatie + middleware en todas las rutas de gestión.
- [x] Layout Blade base mobile-first según `06-diseno-ui.md` (tema oscuro, header con logo/marca, nav inferior, tarjetas, pills, toasts). Login y protección de rutas pendientes.
- [x] Vite con el JS mínimo por pantalla (autocompletar mensualidad por sucursal, filtros, modal de anulación, toasts).

## Fase 4 — Verificación (endurecimiento)

> Checklist detallado de pruebas automáticas y manuales: `08-verificacion-flujo-mvp.md`.

- [ ] Repaso de cobertura: todo endpoint con su test Feature; Unit para `FinanceService`, `PaymentService`, `TicketService` y `AttendanceService` (reparto, unicidad, anulación, ventanas de cobro, saldo, reservas, vencimientos y baja automática).
- [ ] Pint (PSR-12) sin errores; `make test` verde **contra la BD de tests**.
- [x] README con rutas actualizado (revisar de nuevo al cerrar F2c/F2d y Fase 3).

## Fase 5 — Producción y puesta en marcha

- [ ] Completar la dockerización de producción (`docker-compose.prod.yml`, nginx **con assets de Vite**, entrypoint con `migrate --force` + caches) — detalle en `05-despliegue.md`.
- [ ] **Backups** de MySQL (dump programado, retención, procedimiento de restauración probado).
- [ ] Definir hosting de producción (pendiente) y TLS.
- [ ] Crear las **2 directoras reales** (comando/seeder con credenciales por `.env`; `DemoStudentsSeeder` no corre en producción).
- [ ] Cargar catálogos reales (sucursales, tipos de grupo, grupos y tipos de asistencia) y alumnos reales desde la UI.
- [ ] Verificar en producción el scheduler de las 21:00 (`America/La_Paz`) para vencimientos y bajas automáticas.
- [ ] Prueba de humo en iPhone + validación final con las directoras (criterios del MVP).

## Fase 6 (Puntos de mejora posteriores al primer MVP)

- [ ] PDFs con dompdf: recibo de pago, resumen mensual de pendientes, estado de caja.
- [ ] CRUD administrable de catálogos (`branches`, `group_types`, `groups`) con UI propia.
- [ ] Exportaciones (incluido respaldo JSON), historial de tarifas, configuración persistente del % de reparto y de la reserva.
- [ ] Segmentar el historial del ticket por reincorporación y definir reglas para pagos adelantados.
- [ ] **Landing pública** con danzas/elencos, propuesta de valor y formulario de clase de prueba (con consentimiento del tutor).
- [ ] **Solicitudes/leads**: bandeja, estados, contacto por WhatsApp y conversión a alumno.
- [ ] **Catálogo de danzas/elencos** y relación con grupos/sucursales.
- [ ] **Panel ampliado** del mockup: salones en vivo, aforo, asistencia semanal, avance curricular, becas y reportes docentes.
- [ ] Revisar el alcance y el modelo de datos antes de cualquiera de estos módulos; el mockup no es especificación funcional.

## Estimación orientativa

| Fase | Tamaño relativo |
|---|---|
| F0 Docker + scaffold | S |
| F1 Dominio | M |
| F2a.1 Listado server-side | S |
| F2a.2 Alta de alumno | S |
| F2a.3 Edición | S |
| F2a.4 Retiro y reactivación | S |
| F2a.5 Tests de la fase | S |
| F2b Tickets y asistencia | M |
| F2c Pagos + Dashboard | M |
| F2d Finanzas | M |
| F3 Auth + config | S–M |
| F4 Verificación | S |
| F5 Producción y puesta en marcha | M (depende del hosting pendiente) |

## Cómo empezar una sesión de trabajo

1. Leer `AGENTS.md` (reglas) y estos documentos (`docs/`). Para cualquier trabajo de interfaz, leer `06-diseno-ui.md`.
2. Consultar este archivo para saber en qué fase se está y marcar el avance.
3. Todo se ejecuta vía `make ...` (contenedores, uid 1000); nunca PHP/Composer en el host.
4. **Todo el código se entrega para revisión del usuario: nunca ejecutar `git commit` ni `git push`** (regla en `AGENTS.md`).
