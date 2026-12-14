# Plan operativo — Separación Tickets y Asistencias

> Estado: **En ejecución** (Fase 2 completada)  
> Objetivo: separar Tickets y Asistencias en slices pequeños para avance ágil, revisión dinámica y trazabilidad de cambios.

## Decisiones cerradas

- Migración directa a `ticket_id` (sin capa de compatibilidad con `student_id`).
- Estrategia de ejecución: **Vertical Slice**.
- Dejar rutas nuevas preparadas desde el inicio para consumo incremental.
- Todo endpoint nuevo debe incluir su **Feature Test**.

---

## Fase 1 — Base de dominio + rutas listas

### F1-01 · Esquema Ticket + Asistencia (directo a `ticket_id`)
- [x] **Estado:** Hecho (2026-12-05)
- **Objetivo:** crear la base de datos objetivo de Tickets/Asistencia sin legacy.
- **Incluye:**
  - Migración `tickets`.
  - Migración `attendance_types`.
  - Ajustes de `attendances` para usar `ticket_id` y campos de reposición/vencimiento.
  - Índices y unicidades según reglas de negocio.
- **Aceptación:**
  - Estructura alineada al alcance F2b.
  - Sin dependencia funcional de `student_id` en asistencias.
  - Feature Test de sanidad de esquema/relaciones.
- **Tamaño estimado:** M
- **Dependencias:** ninguna

### F1-02 · Student slice: alta crea ticket (13 créditos)
- [x] **Estado:** Hecho (2026-12-05)
- **Objetivo:** alta de alumno crea ticket en la misma transacción.
- **Incluye:**
  - Ajuste de `StudentService::create`.
  - Relación `Student <-> Ticket`.
  - Factories/seeders mínimos necesarios para el nuevo contrato.
- **Aceptación:**
  - `POST /students` crea `student + registration + ticket(credits_balance=13)`.
  - Si falla una parte, rollback total.
  - Feature Test del endpoint.
- **Tamaño estimado:** S-M
- **Dependencias:** F1-01

### F1-03 · Rutas nuevas preparadas (skeleton vertical)
- [x] **Estado:** Hecho (2026-12-05)
- **Objetivo:** dejar `/attendance` y `/tickets` listas para consumo incremental.
- **Incluye:**
  - Rutas base.
  - Controllers mínimos.
  - FormRequests base.
  - Placeholders mínimos en vista (si aplica).
- **Aceptación:**
  - Rutas responden correctamente con validación base.
  - Feature Test por endpoint nuevo inicial.
- **Tamaño estimado:** S
- **Dependencias:** F1-01

---

## Fase 2 — Slices funcionales Tickets + Asistencia

### F2-01 · Slice Asistencia: `POST /attendance` (tipos básicos + saldo)
- [x] **Estado:** Hecho (2026-12-05)
- **Objetivo:** registrar marca por ticket y día con control de saldo.
- **Incluye:** reglas iniciales de `P/F/H/S` + unicidad por ticket/día/kind.
- **Aceptación:**
  - Registra correctamente por tipo.
  - Bloquea consumos inválidos por saldo.
  - Feature Test completo del endpoint.
- **Tamaño estimado:** M
- **Dependencias:** F1-02, F1-03

### F2-02 · Slice Justificada: regla `J` (reserva + vencimiento)
- [x] **Estado:** Hecho (2026-12-05)
- **Objetivo:** implementar `J` pendiente con reserva y `expired_at`.
- **Aceptación:**
  - `J` válida reserva clase según reglas.
  - No permite `J` inválida.
  - Feature Test de casos `J` en `POST /attendance`.
- **Tamaño estimado:** M
- **Dependencias:** F2-01

### F2-03 · Slice Reposición: regla `R` vinculada a `J`
- [x] **Estado:** Hecho (2026-12-06)
- **Objetivo:** resolver `J` con `R` dentro de ventana válida.
- **Aceptación:**
  - `R` referencia `J` válida y consume reserva.
  - `J` cambia a completada.
  - Feature Test del flujo `J -> R`.
- **Reglas implementadas:**
  - La `R` exige `makeup_attendance_id` y solo acepta una `J` pendiente del mismo ticket.
  - La fecha de la `R` no puede superar `expired_at`; el plazo cierra a las 21:00 (America/La_Paz) del día de vencimiento.
  - La `R` descuenta 1 clase del saldo y deja la `J` en `completed`; una `J` ya resuelta no admite otra `R`.
- **Tamaño estimado:** M
- **Dependencias:** F2-02

### F2-04 · Slice Corrección: `PATCH /attendance/{id}/correct`
- [x] **Estado:** Hecho (2026-12-07)
- **Objetivo:** corregir la marca vigente y recalcular el saldo.
- **Aceptación:**
  - Se actualiza la marca vigente.
  - El saldo se recalcula en la misma transacción.
  - Feature Test del endpoint.
- **Reglas implementadas:**
  - Solo se corrigen marcas de clase (`session`); los seguimientos (`followup`) y las reposiciones (`R`) quedan fuera.
  - El tipo destino puede ser `P`, `F`, `H`, `S` o `J`; `R` no es un tipo destino válido.
  - El saldo se ajusta por la diferencia de costo (`oldCost - newCost`) y nunca queda negativo.
  - Cambiar una `J` pendiente a otro tipo cierra la reserva (`makeup_status` y `expired_at` nulos).
  - Convertir una marca a `J` exige pago vigente, una sola `J` pendiente y una por ciclo; la reserva se descuenta de las clases disponibles.
  - Una `J` ya resuelta no se corrige.
- **Nota:** sin historial append-only; `attendance_corrections` se descartó el 2026-12-05.
- **Tamaño estimado:** M
- **Dependencias:** F2-01

### F2-05 · Slice Consulta: `GET /attendance` (día + filtro grupo + saldo)
- [x] **Estado:** Hecho (2026-12-08)
- **Objetivo:** consulta operativa diaria para pase de lista.
- **Aceptación:**
  - Filtra por grupo.
  - Devuelve estado/saldo por ticket.
  - Feature Test del endpoint.
- **Reglas implementadas:**
  - El pase de lista muestra solo alumnos activos que tengan ticket, ordenados por nombre y paginados en 15.
  - La fecha por defecto es hoy; `date` permite consultar cualquier día.
  - `group_id` filtra por la inscripción actual y el selector solo ofrece grupos activos.
  - Cada fila muestra el grupo (tipo · sucursal · horario), el saldo del ticket y las clases disponibles (`saldo - justificaciones pendientes`).
  - Se muestra la marca de clase (`session`) de la fecha seleccionada y, si existe, el número de justificaciones pendientes.
  - La vista es de consulta; el alta de marcas sigue usando `POST /attendance`.
- **Tamaño estimado:** S-M
- **Dependencias:** F2-01

### F2-06 · Slice Tickets: `GET /tickets` y `GET /tickets/{id}`
- [x] **Estado:** Hecho (2026-12-08)
- **Objetivo:** exponer listado y detalle con historial.
- **Aceptación:**
  - Listado con saldo/estado.
  - Detalle con marcas y correcciones.
  - Feature Tests de ambos endpoints.
- **Reglas implementadas:**
  - `GET /tickets` lista tickets con búsqueda por nombre y filtro `status` (`active|retired`), orden por nombre y paginación fija en 10.
  - Cada fila muestra alumno, grupo, estado (`Activo`/`Retirado`), saldo, clases disponibles y justificaciones pendientes.
  - `GET /tickets/{ticket}` muestra alumno, grupo, resumen de saldo/disponibles/reservas y el historial completo de marcas.
  - El historial ordena de más reciente a más antigua e incluye tipo, fecha, `record_kind`, costo y estado de la `J` (`pending`, `completed`, `expired`, `cancelled`) con su vencimiento.
  - Las reposiciones `R` enlazan la falta que resuelven mediante `makeup_attendance_id`.
  - No hay historial de correcciones porque `attendance_corrections` se descartó en F2-04; el detalle refleja la marca vigente y el ciclo `J/R`.
- **Tamaño estimado:** M
- **Dependencias:** F2-04, F2-05

### F2-07 · Slice Scheduler 21:00: cierre de `J` vencidas
- [x] **Estado:** Hecho (2026-12-09)
- **Objetivo:** generar seguimiento al expirar `J` sin reposición.
- **Aceptación:**
  - Proceso idempotente.
  - Crea `F` de seguimiento cuando corresponde.
  - Feature/Integration test del comando.
- **Reglas implementadas:**
  - Comando `attendance:close-expired` (`CloseExpiredJustifications`), programado a las 21:00 de `America/La_Paz`.
  - `AttendanceService::closeExpiredJustifications` procesa `J` con `makeup_status = pending` cuyo `expired_at` ya cumplió las 21:00 (o quedó vencido de una corrida perdida).
  - Por cada `J` crea una `F` con `record_kind = followup`, fecha `expired_at`, `attendance_type_code = F` y `makeup_attendance_id` apuntando a la `J`.
  - La `J` pasa a `makeup_status = expired` y se descuenta la clase reservada del ticket (sin permitir saldo negativo).
  - Cada `J` se cierra en su propia transacción con `lockForUpdate`; si ya tiene resultado o ya está resuelta, se omite.
  - Es idempotente: correr el comando varias veces no duplica la `F` ni vuelve a descontar saldo.
- **Tamaño estimado:** M
- **Dependencias:** F2-03

### F2-08 · Slice Scheduler 21:00: baja automática por inactividad
- [x] **Estado:** Hecho (2026-12-09)
- **Objetivo:** ejecutar baja automática por inactividad según reglas.
- **Aceptación:**
  - Actualiza estado del alumno y saldo según política.
  - No afecta casos no vencidos.
  - Feature/Integration test del comando.
- **Reglas implementadas:**
  - Comando `students:retire-inactive` (`RetireInactiveStudents`), programado a las 21:00 de `America/La_Paz` **después** de `attendance:close-expired`.
  - `StudentService::retireInactiveStudents` evalúa a los alumnos activos que tengan ticket.
  - La fecha de referencia es la más reciente entre la marca de clase (`session`), el pago vigente (`paid_at` con `voided_at` nulo) y `enrolled_at` (alta o reactivación).
  - Las `F` de seguimiento no reinician el plazo de inactividad.
  - El plazo vence a las 21:00 de la fecha de referencia + 15 días calendario; una corrida atrasada retira a los alumnos con el plazo ya cumplido.
  - Por cada alumno, en su propia transacción con `lockForUpdate`, se revalida el estado y se actualiza: `active = false`, `is_promo = false`, `retired_at = fecha de ejecución` y `credits_balance = 0`.
  - Si existe una `J` pendiente, se cierra con `makeup_status = cancelled` y no genera `F`.
  - Es idempotente: un alumno ya retirado no se vuelve a procesar.
- **Tamaño estimado:** M
- **Dependencias:** F2-07

---

## Reglas de revisión dinámica

- 1 ticket = 1 PR.
- PR ideal entre 150 y 300 líneas netas.
- Evitar mezclar en un mismo PR: migraciones + reglas complejas + UI (cuando no sea necesario).
- Cada PR debe incluir:
  - objetivo del slice,
  - reglas tocadas,
  - riesgos,
  - endpoints afectados,
  - evidencia de Feature Tests.

---

## Tablero de seguimiento (checklist rápido)

| Ticket | Estado | Responsable | PR | Fecha inicio | Fecha fin | Notas |
|---|---|---|---|---|---|---|
| F1-01 | ✅ Hecho |  |  | 2026-12-05 | 2026-12-05 | Esquema + modelos + factories + seeder + tests |
| F1-02 | ✅ Hecho |  |  | 2026-12-05 | 2026-12-05 | Alta crea alumno + inscripción + ticket(13) |
| F1-03 | ✅ Hecho |  |  | 2026-12-05 | 2026-12-05 | Rutas, controllers, FormRequests y vistas base |
| F2-01 | ✅ Hecho |  |  | 2026-12-05 | 2026-12-05 | `POST /attendance` con P/F/H/S y control de saldo |
| F2-02 | ✅ Hecho |  |  | 2026-12-05 | 2026-12-05 | `J` pendiente, vencimiento +15 y límite por pago |
| F2-03 | ✅ Hecho |  |  | 2026-12-06 | 2026-12-06 | `R` resuelve `J` pendiente, consume reserva y respeta vencimiento 21:00 |
| F2-04 | ✅ Hecho |  |  | 2026-12-07 | 2026-12-07 | `PATCH /attendance/{id}/correct`: actualiza tipo y recalcula saldo |
| F2-05 | ✅ Hecho |  |  | 2026-12-08 | 2026-12-08 | `GET /attendance`: pase de lista con filtro de grupo, saldo y marcas |
| F2-06 | ✅ Hecho |  |  | 2026-12-08 | 2026-12-08 | `GET /tickets` + detalle: saldo/estado e historial de marcas |
| F2-07 | ✅ Hecho |  |  | 2026-12-09 | 2026-12-09 | `attendance:close-expired`: cierra `J` vencidas con `F` de seguimiento |
| F2-08 | ✅ Hecho |  |  | 2026-12-09 | 2026-12-09 | `students:retire-inactive`: baja por 15 días sin marca ni renovación |

> Sugerencia de estados: ⬜ Pendiente · 🟨 En curso · 👀 En revisión · ✅ Hecho · ⛔ Bloqueado

---

## Bitácora de cambios por ticket

Usar esta sección para registrar qué se cambió exactamente en cada entrega.

### Plantilla

```md
### [TICKET_ID] Título corto
- Fecha:
- PR:
- Alcance implementado:
- Archivos tocados:
- Riesgos detectados:
- Decisiones tomadas:
- Pruebas ejecutadas:
- Resultado:
```

### Entradas

#### [F2-08] Baja automática por inactividad
- **Fecha:** 2026-12-09
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - Comando `students:retire-inactive` (`app/Console/Commands/RetireInactiveStudents.php`).
  - `StudentService::retireInactiveStudents` calcula la última actividad como el máximo entre la marca de clase más reciente, el pago vigente más reciente y `enrolled_at` (alta o reactivación).
  - Las `F` de seguimiento (`record_kind = followup`) quedan excluidas del cálculo.
  - El plazo se evalúa a las 21:00 de `America/La_Paz`: referencia + 15 días calendario.
  - Cada baja se ejecuta en su propia transacción con `lockForUpdate` sobre alumno y ticket, revalidando que siga activo y con el plazo vencido.
  - La baja deja `active = false`, `is_promo = false`, `retired_at = hoy` y `credits_balance = 0`.
  - Una `J` pendiente se cierra con `makeup_status = cancelled` y sin crear `F`.
  - Schedule registrado en `routes/console.php`, después del cierre de justificaciones.
- **Archivos tocados:**
  - `app/Services/StudentService.php`
  - `app/Console/Commands/RetireInactiveStudents.php` (nuevo)
  - `routes/console.php`
  - `tests/Feature/RetireInactiveStudentsTest.php` (nuevo)
  - `docs/01-contexto-negocio.md`, `docs/02-arquitectura.md`, `docs/03-modelo-datos.md`, `docs/05-despliegue.md`
  - `docs/07-separacion-tickets-asistencias.md`
- **Riesgos detectados:**
  - El cálculo se hace en PHP por alumno; el volumen de la academia es bajo, pero podría optimizarse con subconsultas si crece.
  - Un alumno sin ticket queda fuera del proceso (`whereHas('ticket')`); se asume que todo alumno activo tiene ticket.
  - Si el scheduler no corre un día, la siguiente corrida retira a los alumnos atrasados con `retired_at` igual a la fecha de ejecución.
  - La baja automática no elimina la inscripción ni el historial del ticket.
- **Decisiones tomadas:**
  - Reutilizar el estado de retiro existente: se limpia `is_promo` porque la promoción solo aplica mientras el alumno está activo.
  - Cancelar una `J` pendiente al retirar, alineado con la regla de retiro manual.
  - Mantener una transacción por alumno para que un error puntual no bloquee el resto del lote.
- **Pruebas ejecutadas:**
  - `make test` → 122 passed, 573 assertions.
  - `make pint-test` → PASS (101 archivos).
  - `php artisan schedule:list` → `0 21 * * * php artisan attendance:close-expired` y `0 21 * * * php artisan students:retire-inactive`.
- **Resultado:** completado.

#### [F2-07] Cierre automático de faltas justificadas vencidas
- **Fecha:** 2026-12-09
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - Comando `attendance:close-expired` (`app/Console/Commands/CloseExpiredJustifications.php`).
  - `AttendanceService::closeExpiredJustifications` busca `J` pendientes con `expired_at <= hoy`, sin resultado vinculado.
  - Cada `J` se cierra en su propia transacción con `lockForUpdate` y revalidación de estado.
  - Se crea la `F` de seguimiento (`record_kind = followup`, fecha `expired_at`, `makeup_attendance_id = J`), la `J` pasa a `expired` y se descuenta la clase reservada.
  - Schedule registrado en `routes/console.php` con `dailyAt('21:00')->timezone('America/La_Paz')`.
- **Archivos tocados:**
  - `app/Services/AttendanceService.php`
  - `app/Console/Commands/CloseExpiredJustifications.php` (nuevo)
  - `routes/console.php`
  - `tests/Feature/CloseExpiredJustificationsTest.php` (nuevo)
  - `resources/views/tickets/show.blade.php` y `tests/Feature/TicketIndexTest.php` (visualización de la `F` de seguimiento)
  - `docs/07-separacion-tickets-asistencias.md`
- **Riesgos detectados:**
  - El corte se evalúa con `Carbon::now('America/La_Paz')`; la hora del servidor no afecta el cálculo.
  - Si el scheduler no corre un día, la siguiente corrida cierra las `J` atrasadas con fecha `expired_at`, no con la fecha de ejecución.
  - La `F` de seguimiento comparte fecha con la posible marca `session` del día, lo que el esquema permite por `record_kind`.
  - El comando depende de la unicidad de `makeup_attendance_id` para mantener un único resultado por `J`.
- **Decisiones tomadas:**
  - Una transacción por `J` para que un fallo puntual no bloquee el resto del lote.
  - Se revalida el estado dentro de la transacción (pendiente, sin resultado y plazo cumplido) para tolerar ejecuciones concurrentes.
  - Si el saldo llegara a 0 por datos inconsistentes, no se fuerza un saldo negativo.
  - La baja automática por inactividad queda para F2-08 y no reutiliza las `F` de seguimiento.
- **Pruebas ejecutadas:**
  - `make test` → 109 passed, 529 assertions.
  - `make pint-test` → PASS (99 archivos).
  - `php artisan schedule:list` → `0 21 * * * php artisan attendance:close-expired`.
- **Resultado:** completado.

#### [F2-06] Listado y detalle de tickets
- **Fecha:** 2026-12-08
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - `GET /tickets` (`tickets.index`) lista tickets con búsqueda por alumno, filtro `status` (`active|retired`) y paginación en 10.
  - Cada fila muestra alumno, grupo, estado, saldo, clases disponibles y `J` pendientes.
  - `GET /tickets/{ticket}` (`tickets.show`) muestra alumno, grupo, resumen y el historial completo de marcas.
  - `TicketService` centraliza las consultas: listado con join a `students` (respetando soft deletes) y detalle con marcas + tipo + falta resuelta.
  - El historial muestra tipo, fecha, `record_kind`, costo y estado de la `J` con su vencimiento; las `R` enlazan la falta que reponen.
- **Archivos tocados:**
  - `routes/web.php`
  - `app/Http/Controllers/TicketController.php`
  - `app/Http/Requests/IndexTicketRequest.php`
  - `app/Services/TicketService.php` (nuevo)
  - `resources/views/tickets/index.blade.php`
  - `resources/views/tickets/show.blade.php` (nueva)
  - `tests/Feature/TicketIndexTest.php`
  - `docs/07-separacion-tickets-asistencias.md`
- **Riesgos detectados:**
  - El listado usa un `join` a `students`; se filtra `students.deleted_at` para no exponer alumnos borrados lógicamente.
  - La aceptación original hablaba de "correcciones", pero `attendance_corrections` se descartó en F2-04: no hay historial que mostrar. El detalle refleja la marca vigente y el ciclo `J/R`.
  - El historial no está paginado: un ticket acumula pocas decenas de marcas por año, aceptable para v1.
- **Decisiones tomadas:**
  - `TicketService` sigue el patrón de `StudentService`/`AttendanceService`: controlador delgado y consultas en el servicio.
  - El filtro de estado aplica al alumno (`active`/`retired`), no al saldo del ticket.
  - El detalle ordena las marcas por fecha descendente y muestra el estado de la `J` con etiquetas de dominio.
  - Las clases disponibles se calculan igual que en asistencia: saldo menos `J` pendientes.
- **Pruebas ejecutadas:**
  - `make test` → 101 passed, 495 assertions.
  - `make pint-test` → PASS (97 archivos).
- **Resultado:** completado.

#### [F2-05] Pase de lista con saldo y filtro por grupo
- **Fecha:** 2026-12-08
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - `GET /attendance` (`attendance.index`) deja de ser un placeholder y muestra el pase de lista del día.
  - `AttendanceService::roster` lista alumnos activos con ticket, ordenados por nombre y paginados en 15.
  - `AttendanceService::rosterGroups` alimenta el selector con los grupos activos.
  - Filtros `date` (por defecto hoy) y `group_id` (por inscripción actual), validados en `IndexAttendanceRequest`.
  - Cada fila muestra grupo, saldo, clases disponibles (`saldo - J pendientes`), marca del día y justificaciones pendientes.
  - La consulta carga inscripción/grupo/sucursal, ticket, marcas de la fecha y el conteo de `J` pendientes para evitar N+1.
- **Archivos tocados:**
  - `app/Http/Controllers/AttendanceController.php`
  - `app/Services/AttendanceService.php`
  - `resources/views/attendance/index.blade.php`
  - `tests/Feature/AttendanceIndexTest.php`
  - `docs/07-separacion-tickets-asistencias.md`
- **Riesgos detectados:**
  - El pase de lista es de solo consulta; el registro sigue dependiendo de `POST /attendance`, que aún no tiene formulario en la vista.
  - Las marcas se filtran por `date` sin zona horaria explícita; el campo es fecha pura, consistente con el resto del módulo.
  - `withCount` sobre `Student::attendances()` (hasManyThrough) se apoya en el join tickets-attendances; los tests cubren el conteo de `J` pendientes.
- **Decisiones tomadas:**
  - Solo se listan alumnos activos con ticket; los retirados quedan fuera del pase de lista.
  - Las clases disponibles se calculan como saldo menos justificaciones pendientes, igual que en el registro.
  - El filtro de grupo usa la inscripción actual (una por alumno) y el selector solo muestra grupos activos.
  - El bloque de filtros se unificó después con estudiantes en `x-filters.panel`; ver `08-refactor-filtros-reutilizables.md`.
  - La marca mostrada es la de `record_kind = session` de la fecha; los seguimientos `followup` no se muestran en esta fase.
- **Pruebas ejecutadas:**
  - `make test` → 86 passed, 433 assertions.
  - `make pint-test` → PASS (95 archivos).
- **Resultado:** completado.

#### [F2-04] Corrección de una marca con recálculo de saldo
- **Fecha:** 2026-12-07
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - `PATCH /attendance/{attendance}/correct` (`attendance.correct`).
  - `CorrectAttendanceRequest` valida `attendance_type_code` en `P`, `F`, `J`, `H` y `S`; `R` queda fuera del destino.
  - `AttendanceService::correct` bloquea marca y ticket, actualiza el tipo y ajusta el saldo por `oldCost - newCost` en una transacción.
  - Solo se corrigen marcas `session`; `followup` y `R` se rechazan con `AttendanceNotCorrectableException`.
  - Cambiar una `J` pendiente cierra su reserva (`makeup_status` y `expired_at` nulos).
  - Convertir una marca a `J` reutiliza las reglas de la falta justificada: pago vigente, una pendiente y una por ciclo.
  - Una `J` resuelta no se corrige.
  - Se rechaza corregir al mismo tipo y usar `R` como destino.
- **Archivos tocados:**
  - `routes/web.php`
  - `app/Http/Controllers/AttendanceController.php`
  - `app/Http/Requests/CorrectAttendanceRequest.php` (nuevo)
  - `app/Services/AttendanceService.php`
  - `app/Exceptions/AttendanceNotCorrectableException.php` (nuevo)
  - `tests/Feature/AttendanceCorrectTest.php` (nuevo)
  - `docs/01-contexto-negocio.md`, `docs/02-arquitectura.md`, `docs/03-modelo-datos.md`
- **Riesgos detectados:**
  - La corrección ajusta el saldo por diferencia de costo; no reconstruye el saldo desde pagos porque el ticket también refleja bajas y reactivaciones.
  - No se conserva historial: la marca anterior se pierde, según la decisión del 2026-12-05.
  - Corregir a `J` depende del pago vigente y del ciclo, igual que el alta de una `J`.
- **Decisiones tomadas:**
  - `R` no se corrige ni se usa como destino; su ciclo se gestiona desde el flujo de reposición.
  - Una `J` pendiente puede convertirse a otro tipo; una `J` resuelta queda bloqueada.
  - Una marca puede convertirse a `J` si cumple las reglas de justificación; la reserva se descuenta de las clases disponibles.
  - El saldo resultante nunca puede ser negativo.
- **Pruebas ejecutadas:**
  - `make test` → 80 passed, 403 assertions.
  - `make pint` / `make pint-test` → PASS (95 archivos).
- **Resultado:** completado.

#### [F2-03] Reposición (`R`) vinculada a una justificación pendiente
- **Fecha:** 2026-12-06
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - `POST /attendance` acepta `R` además de `P`, `F`, `H`, `S` y `J`.
  - `StoreAttendanceRequest` exige `makeup_attendance_id` cuando el tipo es `R`.
  - `R` solo resuelve una `J` con `makeup_status = pending` del mismo ticket.
  - La fecha de la `R` debe ser `<= expired_at`; además se rechaza si ya pasaron las 21:00 (America/La_Paz) del día de vencimiento.
  - Al registrar la `R`, se crea la marca `session`, se enlaza con `makeup_attendance_id`, la `J` pasa a `completed` y se descuenta 1 clase del saldo (la reserva ya estaba contemplada).
  - Una `J` resuelta (o de otro ticket) ya no admite otra reposición.
  - Nuevas excepciones: `JustificationNotPendingException` y `JustificationWindowException`.
- **Archivos tocados:**
  - `app/Services/AttendanceService.php`
  - `app/Http/Requests/StoreAttendanceRequest.php`
  - `app/Exceptions/JustificationNotPendingException.php`, `app/Exceptions/JustificationWindowException.php`
  - `app/Models/Payment.php`
  - `tests/Feature/AttendanceMakeupTest.php` (nuevo)
  - `tests/Feature/AttendanceJustificationTest.php`
  - `tests/Feature/AttendanceStoreTest.php`
- **Riesgos detectados:**
  - El scope `Payment::lastEligiblePaymentDate` devolvía el query builder cuando no había pago elegible (Eloquent convierte un retorno `null` del scope en `$this`). Se movió a un método estático que sí puede devolver `null`.
  - El plazo de las 21:00 usa `America/La_Paz`; si el servidor corre en otra zona, el cálculo ya fuerza la zona correcta.
  - La expiración automática de `J` vencidas (paso a seguimiento `F`) sigue pendiente en F2-07.
- **Decisiones tomadas:**
  - La `R` consume la clase reservada descontando 1 del saldo; no se vuelve a reservar.
  - Se valida la ventana temporal en el Service, dentro de la misma transacción que bloquea el ticket.
  - La referencia de la `J` se valida contra `attendances` en el FormRequest y se vuelve a verificar en el Service (ticket + estado pendiente).
- **Pruebas ejecutadas:**
  - `make test` → 64 passed, 335 assertions.
  - `make pint` → PASS (92 archivos).
- **Resultado:** completado.

#### [F1-01] Esquema Ticket + Asistencia
- **Fecha:** 2026-12-05
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - Tablas `tickets` y `attendance_types`.
  - `attendances` migrada directamente a `ticket_id` (sin `student_id` ni `code`).
  - Modelos `Ticket`, `AttendanceType` y ajuste de `Attendance`/`Student`.
  - Factories `TicketFactory` y `AttendanceFactory` actualizada.
  - `AttendanceTypeSeeder` con los seis códigos y sus deltas; incluido en `DatabaseSeeder`.
  - `DemoStudentsSeeder` crea el ticket de 13 clases por alumno demo.
- **Archivos tocados:**
  - `database/migrations/2026_11_14_080006_create_attendances_table.php` (editada)
  - `database/migrations/2026_11_14_080004_1_create_tickets_table.php` (nueva)
  - `database/migrations/2026_11_14_080004_2_create_attendance_types_table.php` (nueva)
  - `app/Models/Ticket.php`, `app/Models/AttendanceType.php`
  - `app/Models/Attendance.php`, `app/Models/Student.php`
  - `database/factories/TicketFactory.php`, `database/factories/AttendanceFactory.php`
  - `database/seeders/AttendanceTypeSeeder.php`, `database/seeders/DatabaseSeeder.php`, `database/seeders/DemoStudentsSeeder.php`
  - `tests/Feature/DomainSmokeTest.php`, `tests/Feature/TicketSchemaTest.php` (nuevo)
- **Riesgos detectados:**
  - Se editó una migración ya existente (`attendances`). En bases locales ya migradas hay que recrear la BD; los tests usan `RefreshDatabase` y no se ven afectados.
  - FK auto-referente `makeup_attendance_id` con unicidad: válida en MySQL/InnoDB.
- **Decisiones tomadas:**
  - Migración directa a `ticket_id` sin capa de compatibilidad, según lo acordado.
  - `attendance_types` se carga con seeder (no factory), por ser catálogo.
  - **2026-12-05:** se descartó `attendance_corrections`. No se necesita historial append-only para v1; la corrección solo actualiza la marca vigente. Se eliminaron migración, modelo, factory y sus tests.
- **Pruebas ejecutadas:**
  - `make test` → 34 passed, 207 assertions.
  - `make pint` → PASS (74 archivos).
- **Resultado:** completado.

#### [F2-02] Falta justificada con reserva y vencimiento
- **Fecha:** 2026-12-05
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - `POST /attendance` acepta `J` además de `P`, `F`, `H` y `S`.
  - La `J` se crea con `makeup_status = pending` y `expired_at = fecha + 15 días calendario`.
  - No descuenta saldo, pero reserva una clase.
  - Se rechaza si el ticket no tiene saldo, si ya existe una `J` pendiente o si no hay un pago vigente con `paid_at <=` fecha de la falta.
  - Se permite una sola `J` por ciclo de pago (desde el último pago vigente hasta la falta).
  - Con una `J` pendiente, `P`, `F` y `H` solo usan las clases libres (`credits_balance - 1`); `S` sigue permitida.
  - Nuevas excepciones: `JustificationAlreadyPendingException`, `JustificationPaymentRequiredException`, `JustificationAlreadyInCycleException`.
- **Archivos tocados:**
  - `app/Services/AttendanceService.php`
  - `app/Http/Requests/StoreAttendanceRequest.php`
  - `app/Exceptions/JustificationAlreadyPendingException.php`, `app/Exceptions/JustificationPaymentRequiredException.php`, `app/Exceptions/JustificationAlreadyInCycleException.php`
  - `app/Exceptions/InsufficientCreditsException.php`
  - `tests/Feature/AttendanceJustificationTest.php` (nuevo)
  - `tests/Feature/AttendanceStoreTest.php`
- **Riesgos detectados:**
  - La reposición `R` todavía no existe; una `J` queda pendiente hasta F2-03.
  - El límite por pago usa `paid_at` (no `month`), tal como indica la regla de negocio.
  - Pagos adelantados quedan fuera de v1.
- **Decisiones tomadas:**
  - El ciclo de pago se calcula con el último pago vigente cuyo `paid_at <=` fecha de la falta.
  - `expired_at` se calcula con días calendario y se guarda como fecha.
  - La validación de clases libres se aplica en el Service, dentro de la transacción.
- **Pruebas ejecutadas:**
  - `make test` → 57 passed, 310 assertions.
  - `make pint` → PASS (89 archivos).
- **Resultado:** completado.

#### [F2-01] Registro de asistencia con tipos básicos
- **Fecha:** 2026-12-05
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - `POST /attendance` (`attendance.store`) para registrar `P`, `F`, `H` y `S`.
  - `StoreAttendanceRequest` valida `ticket_id`, `date` y `attendance_type_code`.
  - `AttendanceService::register` crea la marca y descuenta el saldo en una sola transacción, con `lockForUpdate` sobre el ticket.
  - El costo sale de `attendance_types.credit_delta` (`P`, `F`, `H` = 1; `S` = 0).
  - Se rechaza una segunda marca de clase del mismo ticket y día; la corrección llegará en F2-04.
  - `J` y `R` quedan fuera de este slice y se rechazan en la validación.
  - Excepciones de dominio en `app/Exceptions`: `AttendanceAlreadyMarkedException` e `InsufficientCreditsException`, para que el Service no construya los errores de validación.
- **Archivos tocados:**
  - `routes/web.php`
  - `app/Http/Controllers/AttendanceController.php`
  - `app/Http/Requests/StoreAttendanceRequest.php`
  - `app/Services/AttendanceService.php`
  - `app/Exceptions/AttendanceAlreadyMarkedException.php`, `app/Exceptions/InsufficientCreditsException.php`
  - `resources/views/attendance/index.blade.php`
  - `tests/Feature/AttendanceStoreTest.php`
- **Riesgos detectados:**
  - El endpoint todavía no tiene UI de pase de lista; llega con F2-05.
  - La corrección de una marca existente (incluido el ajuste del saldo) se hará en F2-04.
  - No se valida que el alumno esté activo; la regla de negocio no lo exige en este slice.
- **Decisiones tomadas:**
  - Se usa `ticket_id` como identificador (no `student_id`), alineado al esquema.
  - El saldo se bloquea y valida dentro de la transacción para evitar carreras y saldos negativos.
  - `S` se permite con saldo 0; `P`, `F` y `H` requieren al menos una clase.
- **Pruebas ejecutadas:**
  - `make test` → 48 passed, 272 assertions.
  - `make pint` → PASS (85 archivos).
- **Resultado:** completado.

#### [F1-03] Rutas base de asistencia y tickets
- **Fecha:** 2026-12-05
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - Rutas `GET /attendance` (`attendance.index`) y `GET /tickets` (`tickets.index`).
  - `AttendanceController` y `TicketController` mínimos que solo renderizan su vista base.
  - `IndexAttendanceRequest` (`date`, `group_id`, `page`) e `IndexTicketRequest` (`search`, `page`).
  - Vistas placeholder `attendance/index` y `tickets/index`.
  - Pestañas de Asistencia y Tickets en la navegación inferior.
- **Archivos tocados:**
  - `routes/web.php`
  - `app/Http/Controllers/AttendanceController.php`, `app/Http/Controllers/TicketController.php`
  - `app/Http/Requests/IndexAttendanceRequest.php`, `app/Http/Requests/IndexTicketRequest.php`
  - `resources/views/attendance/index.blade.php`, `resources/views/tickets/index.blade.php`
  - `resources/views/layouts/app.blade.php`
  - `tests/Feature/AttendanceIndexTest.php`, `tests/Feature/TicketIndexTest.php`
- **Riesgos detectados:**
  - Las vistas son placeholders: no consultan datos ni aplican todavía los filtros.
  - `group_id` valida contra `groups`; si se quiere limitar a grupos activos, se ajustará en F2-05.
- **Decisiones tomadas:**
  - Solo se exponen rutas `GET` de listado en esta fase; el detalle y las acciones llegan en F2.
  - Los filtros se validan desde ya para fijar el contrato de los endpoints.
- **Pruebas ejecutadas:**
  - `make test` → 40 passed, 233 assertions.
  - `make pint` → PASS (80 archivos).
  - `php artisan route:list` → `attendance.index` y `tickets.index` presentes.
- **Resultado:** completado.

#### [F1-02] Alta de alumno crea su ticket
- **Fecha:** 2026-12-05
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - `StudentService::create` crea `student + registration + ticket` dentro de una sola transacción.
  - El ticket nace con `credits_balance = Ticket::INITIAL_CREDITS` (13).
- **Archivos tocados:**
  - `app/Services/StudentService.php`
  - `tests/Feature/StudentCreateTest.php`
- **Riesgos detectados:**
  - Retiro/reactivación todavía no ajustan `credits_balance` (corresponde a F2c/F2-08).
  - Los alumnos creados por factory no generan ticket automáticamente; los tests que lo necesiten deben crearlo explícitamente.
- **Decisiones tomadas:**
  - El ticket se crea por la relación `Student::ticket()` y toma el valor de la constante del modelo, sin números mágicos.
- **Pruebas ejecutadas:**
  - `make test` → 35 passed, 215 assertions.
  - `make pint` → PASS (74 archivos).
- **Resultado:** completado.

#### [F1-01-fix] Eliminación de `attendance_corrections`
- **Fecha:** 2026-12-05
- **PR:** pendiente de revisión
- **Alcance implementado:**
  - Se eliminó la migración `2026_11_14_080008_create_attendance_corrections_table.php`.
  - Se eliminaron `app/Models/AttendanceCorrection.php` y `database/factories/AttendanceCorrectionFactory.php`.
  - Se quitó la relación `Attendance::corrections()` y las referencias en `TicketSchemaTest`.
- **Motivo:** no se necesita historial append-only en v1; la corrección solo actualiza la marca vigente y recalcula el saldo.
- **Documentación ajustada:** `docs/02`, `docs/03`, `docs/04` y `docs/07`.
- **Pruebas ejecutadas:**
  - `make test` → 34 passed, 207 assertions.
  - `make pint` → PASS (74 archivos).
- **Resultado:** completado.

