# Modelo de datos — BAFOLDANZ Digital

Esquema de la base de datos (MySQL 8.0 + Eloquent). Complementa a `01-contexto-negocio.md` (reglas del negocio) y `02-arquitectura.md` (arquitectura).

> **Versión:** 2026-12-03 · Se incorporan tickets de clases, asistencias con reserva de reposición, correcciones auditables, baja automática y renovación de créditos vinculada a pagos. Esquema reestructurado antes del MVP: alumno con un solo grupo mediante `registrations`, finanzas como **salidas** (sin cuentas ni transferencias) y anulación con motivo.
>
> **Alcance:** este esquema corresponde al MVP interno. El mockup «Ritmo Andino Glow» explora entidades que **no** están modeladas aquí (solicitudes/leads, danzas/elencos, salones, aforo, becas, currículo); se reservan para v1.1 y no deben agregarse sin actualizar antes `01-contexto-negocio.md`, `04-plan-migracion.md` y este documento.

## Convenciones

- Todas las PK/FK son `bigint unsigned`.
- Fechas y horas en zona horaria `America/La_Paz`; moneda **Bs.** (formato `es-BO`).
- `timestamps` = `created_at` + `updated_at`; `softDeletes` = `deleted_at` cuando se indica.
- La lógica de negocio y los cálculos viven en Services; la base de datos garantiza integridad estructural.
- Los FK del dominio usan `restrict` delete / `cascade` update. Las tablas pivote de Spatie usan `cascade` delete.

## Tablas

### Infraestructura de Laravel

#### users
Usuarios del sistema (las dos directoras con rol `admin` en v1).

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| name | string | |
| email | string unique | |
| email_verified_at | timestamp nullable | scaffold de Laravel |
| password | string | hash bcrypt |
| is_director | boolean default false | distingue a las 2 directoras (salidas y reparto 50/50) |
| remember_token | string(100) nullable | scaffold de Laravel |
| timestamps | | |

- Relaciones: `payments.received_by` → users (quién cobró), `movements.director_id` → users (quién realizó una salida), `payments/movements.voided_by` → users (quién anuló).
- Roles vía spatie (`model_has_roles`): rol `admin` en v1.

#### password_reset_tokens
Tabla estándar de Laravel para restablecimiento de contraseña. Se conserva aunque en v1 el restablecimiento se hace con `make admin`.

| Columna | Tipo | Notas |
|---|---|---|
| email | string PK | |
| token | string | |
| created_at | timestamp nullable | |

#### sessions
Sesiones de Laravel (driver `database`).

| Columna | Tipo | Notas |
|---|---|---|
| id | string PK | |
| user_id | bigint unsigned nullable | **solo índice**, sin FK |
| ip_address | string(45) nullable | |
| user_agent | text nullable | |
| payload | longtext | |
| last_activity | int | índice |

#### cache
Caché de Laravel (driver `database`).

| Columna | Tipo | Notas |
|---|---|---|
| key | string PK | |
| value | mediumText | |
| expiration | bigint | índice |

#### cache_locks
Bloqueos de caché (driver `database`).

| Columna | Tipo | Notas |
|---|---|---|
| key | string PK | |
| owner | string | |
| expiration | bigint | índice |

#### jobs
Cola de trabajos (driver `database`).

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| queue | string | índice |
| payload | longtext | |
| attempts | unsignedSmallInteger | |
| reserved_at | unsignedInteger nullable | |
| available_at | unsignedInteger | |
| created_at | unsignedInteger | |

#### job_batches
Lotes de trabajos en cola.

| Columna | Tipo | Notas |
|---|---|---|
| id | string PK | |
| name | string | |
| total_jobs | int | |
| pending_jobs | int | |
| failed_jobs | int | |
| failed_job_ids | longtext | |
| options | mediumText nullable | |
| cancelled_at | int nullable | |
| created_at | int | |
| finished_at | int nullable | |

#### failed_jobs
Trabajos fallidos.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| uuid | string unique | |
| connection | string | |
| queue | string | |
| payload | longtext | |
| exception | longtext | |
| failed_at | timestamp | default `CURRENT_TIMESTAMP` |
| index | (connection, queue, failed_at) | |

### Roles y permisos (spatie)

Tablas estándar de `spatie/laravel-permission` (teams desactivado). En v1 solo el rol `admin`.

#### permissions
| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| name | string | |
| guard_name | string | |
| timestamps | | |
| unique | (name, guard_name) | |

#### roles
| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| name | string | |
| guard_name | string | |
| timestamps | | |
| unique | (name, guard_name) | |

#### model_has_permissions
| Columna | Tipo | Notas |
|---|---|---|
| permission_id | bigint unsigned FK → permissions | `cascade` delete |
| model_type | string | polimórfico (`App\Models\User`) |
| model_id | bigint unsigned | |
| primary | (permission_id, model_id, model_type) | |
| index | (model_id, model_type) | |

#### model_has_roles
| Columna | Tipo | Notas |
|---|---|---|
| role_id | bigint unsigned FK → roles | `cascade` delete |
| model_type | string | polimórfico (`App\Models\User`) |
| model_id | bigint unsigned | |
| primary | (role_id, model_id, model_type) | |
| index | (model_id, model_type) | |

#### role_has_permissions
| Columna | Tipo | Notas |
|---|---|---|
| permission_id | bigint unsigned FK → permissions | `cascade` delete |
| role_id | bigint unsigned FK → roles | `cascade` delete |
| primary | (permission_id, role_id) | |

### Dominio

#### branches
Sucursales de la academia. Datos por **seeders en v1**; CRUD administrable en v1.1.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| name | string unique | Centro, Norte (seeders) |
| default_fee | decimal(10,2) | tarifa regular de la sucursal (Centro 120, Norte 60) |
| timestamps | | |

#### group_types
Tipos de grupo (categorías). Son **globales**, no pertenecen a una sucursal; el grupo concreto es el que combina tipo, sucursal y horario. Datos por **seeders en v1**; CRUD en v1.1.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| name | string unique | Infantil, Juvenil Intermedio, Juvenil Avanzado (seeders) |
| timestamps | | |

#### groups
Grupo concreto: un tipo de grupo en una sucursal, con un horario. Datos por **seeders en v1**; CRUD en v1.1.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| branch_id | bigint unsigned FK → branches | `restrict` delete / `cascade` update |
| group_type_id | bigint unsigned FK → group_types | `restrict` delete / `cascade` update |
| hour_start | time | hora de inicio |
| hour_end | time | hora de fin |
| is_active | boolean default true | grupo activo/inactivo |
| unique | (branch_id, group_type_id, hour_start, hour_end) | evita duplicar el mismo grupo |
| timestamps | | |

- No se modelan días de la semana: el grupo se identifica por sucursal, tipo y horario.
- Horarios de v1 (idénticos en Centro y Norte):

| Tipo de grupo | Horario |
|---|---|
| Infantil | 16:00 – 17:00 |
| Juvenil Intermedio | 17:00 – 18:00 |
| Juvenil Avanzado | 18:00 – 19:00 |

#### students
Alumnos ("bailarines" en la UI). No guarda sucursal ni grupo: ambos se obtienen por su inscripción.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| name | string | nombre del alumno ("bailarín") |
| fee | decimal(10,2) | mensualidad vigente |
| payment_day | unsignedTinyInt | día del mes acordado para cobrar (1–28) |
| is_promo | boolean default false | promoción permanente (mensualidad personalizada) |
| active | boolean default true | retirado/reactivado |
| enrolled_at | date | fecha de alta o de la última reactivación; abre la ventana de cobro |
| retired_at | date nullable | fecha del último retiro; se limpia al reactivar |
| timestamps | | softDeletes |

- En código, `Student::registration()` y `Student::ticket()` son las relaciones; `$student->group` y `$student->branch` son accesores que atraviesan la inscripción.
- **Borrado administrativo** = softDeletes (`deleted_at`). Solo para eliminar un registro creado por error; no es lo mismo que retirar.
- Reglas de alta, retiro, reactivación y ventana de cobro: ver `01-contexto-negocio.md` (Alumnos).

#### registrations
Inscripción del alumno a un grupo. Un alumno tiene **una sola inscripción**; cambiar de grupo actualiza esta fila (sin historial).

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| student_id | bigint unsigned FK → students unique | una inscripción por alumno; `restrict` delete / `cascade` update |
| group_id | bigint unsigned FK → groups | grupo actual del alumno; `restrict` delete / `cascade` update |
| timestamps | | |

- La **sucursal del alumno** se deriva de `registration → group → branch`; no se guarda en `students`.
- Al cambiar de grupo se actualiza `group_id`; no se crea una fila nueva.
- Al retirar o dar de baja administrativa no se elimina la inscripción.

#### payments
Mensualidades cobradas.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| ticket_id | bigint unsigned FK → tickets | `restrict` delete / `cascade` update; un pago pertenece al ticket del alumno |
| month | date | `DATE` con el primer día del mes; en la app se lee/escribe como `YYYY-MM` (incluye año) |
| amount | decimal(10,2) | al registrar = mensualidad vigente del alumno |
| method | enum(Efectivo, Pago por QR) | únicos en v1; tabla `payment_methods` en v1.1 |
| paid_at | date | fecha del cobro (hoy, en La Paz) |
| received_by | bigint unsigned FK → users | directora que cobró (**obligatorio**) |
| voided_at | datetime nullable | anulación del pago (auditoría); NULL = vigente |
| voided_by | bigint unsigned FK → users nullable | quién anuló |
| void_reason | string(255) nullable | motivo opcional de la anulación |
| timestamps | | |

- Índice `(ticket_id, month)` **sin unique**: la unicidad de "un pago vigente por ticket y mes" se valida en `PaymentService` contra pagos no anulados (`voided_at IS NULL`). El mismo mes de años distintos (p. ej. `2025-12` y `2026-12`) son meses diferentes.
- Reglas de rango, renovación y anulación: ver `01-contexto-negocio.md` (Renovación y Pagos).

#### tickets
Ticket de control de clases de un alumno. Es **uno por alumno** y se conserva durante toda su vida en la academia.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| student_id | bigint unsigned FK → students unique | una relación uno a uno; `restrict` delete / `cascade` update |
| credits_balance | unsigned int | saldo persistido de clases; **fuente de verdad** |
| timestamps | | |
| unique | (student_id) | un estudiante solo puede tener un ticket |

- **Alta:** el ticket se crea en la misma transacción que el alumno y su inscripción.
- **Retiro, reactivación y renovación:** se conserva el mismo ticket y su historial continuo; reglas en `01-contexto-negocio.md` (Tickets y Renovación).
- La separación del historial por reincorporación queda fuera de v1.

#### attendances
Marcas de asistencia y resultados de seguimiento de las justificaciones.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| ticket_id | bigint unsigned FK → tickets | `restrict` delete / `cascade` update |
| date | date | fecha de la clase o del seguimiento; índice |
| record_kind | enum(session, followup) default session | `session` = marca de clase; `followup` = resultado automático de una `J` |
| attendance_type_code | char(1) not null FK → attendance_types.code | `restrict` delete / `cascade` update |
| expired_at | date nullable | solo para `J`: fecha límite de reposición |
| makeup_status | enum(pending, completed, expired, cancelled) nullable | solo para `J`: estado de la reserva |
| makeup_attendance_id | bigint unsigned nullable unique FK → attendances | en `R` o en la `F` de seguimiento: `J` que resuelven |
| timestamps | | |
| unique | (ticket_id, date, record_kind) | una marca de clase y un seguimiento por día como máximo |

- **Marca de clase (`session`):** un alumno no puede tener más de una por día. Incluye `P`, `F`, `J`, `R`, `H` y `S`.
- **Seguimiento (`followup`):** solo se usa para la `F` generada al vencer una `J`. Su fecha es `expired_at`, puede compartir día con una marca de clase y no representa una segunda clase.
- `expired_at` y `makeup_status` solo aplican a `J`; `makeup_attendance_id` solo aplica a `R` o a la `F` de seguimiento. Para los demás tipos esos campos son `NULL`.
- La unicidad de `makeup_attendance_id` garantiza que cada `J` tenga como máximo un resultado vinculado (`R` o `F`).
- Reglas de `J`, `R`, vencimiento y anulación: ver `01-contexto-negocio.md` (Asistencia).

#### attendance_types
Catálogo de tipos de asistencia.

| Columna | Tipo | Notas |
|---|---|---|
| code | char(1) PK | `P`, `F`, `J`, `R`, `H`, `S` |
| name | string unique | presente, falta, justificada, reposición, feriado, suspendida por academia |
| credit_delta | int not null | `-1` para `P`, `F`, `R`, `H`; `0` para `J`, `S` |
| timestamps | | |

- `code` es la PK y el destino de la FK de `attendances`.
- La reserva de la `J` no modifica `credit_delta`; se controla con `makeup_status = pending`.
- Los valores se cargan con `AttendanceTypeSeeder`, que corre siempre.

#### movements
Movimientos de caja: **salidas** de dinero (por ejemplo, gastos o retiros de directoras). Todas restan del saldo.

| Columna | Tipo | Notas |
|---|---|---|
| id | bigint unsigned PK | |
| concept | string | descripción/justificación de la salida |
| amount | decimal(10,2) | monto de la salida |
| director_id | bigint unsigned FK → users nullable | informativo: quién realizó la salida, si aplica (normalmente una directora) |
| date | date | fecha de la salida; índice |
| created_by | bigint unsigned FK → users | quién registró el movimiento |
| voided_at | datetime nullable | anulación (auditoría); NULL = vigente |
| voided_by | bigint unsigned FK → users nullable | quién anuló |
| void_reason | string(255) nullable | motivo opcional de la anulación |
| timestamps | | |

- **No hay tipos** (`gasto`, `retiro`, `transferencia`): el detalle se explica en `concept`.
- **No hay cuentas**: una sola caja general; no se modelan transferencias entre cuentas.
- `director_id` es **solo informativo** y no altera ningún cálculo.
- Un movimiento anulado no suma en ningún total.

## Relaciones (resumen)

```
branches     1─n groups              (sucursal del grupo)
group_types  1─n groups              (tipo del grupo)
groups       1─n registrations       (alumnos inscritos al grupo)
students     1─1 registrations       (un alumno, un grupo; unique student_id)
students     1─1 tickets             (un alumno, un ticket; unique student_id)
tickets      1─n attendances         (unique: ticket_id + date + record_kind)
attendance_types 1─n attendances     (attendance_type_code)
attendances  0..1─1 attendances      (R/F de seguimiento → J; unique makeup_attendance_id)
branches     1─n groups 1─n registrations
tickets      1─n payments            (index: ticket_id + month; unicidad de pagos vigentes en el Service)
students     1─1 tickets 1─n payments (relación a través del ticket)
users        1─n payments            (received_by, voided_by)
users        1─n movements           (director_id, created_by, voided_by)
```

## Índices y constraints clave

- `groups`: unique `(branch_id, group_type_id, hour_start, hour_end)`.
- `registrations`: unique `student_id`; índice del FK `group_id`.
- `payments`: índice `(ticket_id, month)` **sin unique** — la unicidad de "un pago vigente por ticket y mes" se valida en el Service contra registros no anulados. Índice adicional por `month`.
- `tickets`: unique `student_id`.
- `attendances`: unique `(ticket_id, date, record_kind)`, unique `makeup_attendance_id`, índice por `date` e índice por `attendance_type_code`.
- `attendance_types`: PK `code`; `name` unique.
- `movements`: índice por `date`.
- `branches`, `group_types`: `name` unique.
- `users`: `email` unique.
- `cache`/`cache_locks`: `key` PK.
- `sessions`: índices por `user_id` y `last_activity`.
- `failed_jobs`: índice `(connection, queue, failed_at)`.

## Reglas de negocio

Las reglas de alumnos, tickets, asistencia, pagos y cálculos viven en
`01-contexto-negocio.md`. Este documento solo describe el esquema que las soporta:
no se duplican aquí para evitar que dos fuentes queden desactualizadas.

## Seeders (estrategia)

Cuatro seeders con responsabilidades separadas; `DatabaseSeeder` invoca catálogo + directoras + tipos de asistencia.

| Seeder | Qué crea | Dónde corre |
|---|---|---|
| `CatalogSeeder` | Sucursales (Centro fee 120, Norte fee 60), tipos de grupo (Infantil, Juvenil Intermedio, Juvenil Avanzado) y los grupos de cada sucursal con su horario real (16–17, 17–18 y 18–19). **No crea cuentas** | Siempre (dev y producción) |
| `DirectorSeeder` | Las 2 directoras (`is_director = true`, rol `admin`) con credenciales tomadas de `.env` (`DIRECTORA_1_EMAIL`, `DIRECTORA_1_PASSWORD`, ...) — sin valores por defecto en producción | Siempre, con credenciales por entorno |
| `AttendanceTypeSeeder` | Los seis tipos `P`, `F`, `J`, `R`, `H`, `S` con nombre y `credit_delta` (`-1` para `P`, `F`, `R`, `H`; `0` para `J`, `S`). Es dependencia de cualquier registro de asistencia | Siempre (dev y producción) |
| `DemoStudentsSeeder` | 3 alumnos de ejemplo (Valeria, Camila, Sofía), su **inscripción** a un grupo y su ticket con 13 clases; cada uno con su mensualidad, día de pago y promo | **Solo desarrollo** |

- Horarios de los grupos: los tres tipos se repiten en Centro y Norte con el mismo horario (Infantil 16:00–17:00, Juvenil Intermedio 17:00–18:00, Juvenil Avanzado 18:00–19:00). El seeder los deja explícitos y ajustables.
- `AttendanceTypeSeeder` no crea cuentas ni alumnos; debe ejecutarse antes de cualquier alta de asistencia.
- `DemoStudentsSeeder` **no corre en producción**; los alumnos reales se cargan desde la UI y reciben su ticket en el alta.
- `make setup` ejecuta `migrate --seed` en desarrollo; en producción se corre `migrate` y luego los seeders deseados de forma explícita.
