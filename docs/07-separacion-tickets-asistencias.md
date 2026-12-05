# Plan operativo — Separación Tickets y Asistencias

> Estado: **Planificado**  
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
- [ ] **Estado:** Pendiente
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
- [ ] **Estado:** Pendiente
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
- [ ] **Estado:** Pendiente
- **Objetivo:** registrar marca por ticket y día con control de saldo.
- **Incluye:** reglas iniciales de `P/F/H/S` + unicidad por ticket/día/kind.
- **Aceptación:**
  - Registra correctamente por tipo.
  - Bloquea consumos inválidos por saldo.
  - Feature Test completo del endpoint.
- **Tamaño estimado:** M
- **Dependencias:** F1-02, F1-03

### F2-02 · Slice Justificada: regla `J` (reserva + vencimiento)
- [ ] **Estado:** Pendiente
- **Objetivo:** implementar `J` pendiente con reserva y `expired_at`.
- **Aceptación:**
  - `J` válida reserva clase según reglas.
  - No permite `J` inválida.
  - Feature Test de casos `J` en `POST /attendance`.
- **Tamaño estimado:** M
- **Dependencias:** F2-01

### F2-03 · Slice Reposición: regla `R` vinculada a `J`
- [ ] **Estado:** Pendiente
- **Objetivo:** resolver `J` con `R` dentro de ventana válida.
- **Aceptación:**
  - `R` referencia `J` válida y consume reserva.
  - `J` cambia a completada.
  - Feature Test del flujo `J -> R`.
- **Tamaño estimado:** M
- **Dependencias:** F2-02

### F2-04 · Slice Corrección: `PATCH /attendance/{id}/correct`
- [ ] **Estado:** Pendiente
- **Objetivo:** corregir la marca vigente y recalcular el saldo.
- **Aceptación:**
  - Se actualiza la marca vigente.
  - El saldo se recalcula en la misma transacción.
  - Feature Test del endpoint.
- **Nota:** sin historial append-only; `attendance_corrections` se descartó el 2026-12-05.
- **Tamaño estimado:** M
- **Dependencias:** F2-01

### F2-05 · Slice Consulta: `GET /attendance` (día + filtro grupo + saldo)
- [ ] **Estado:** Pendiente
- **Objetivo:** consulta operativa diaria para pase de lista.
- **Aceptación:**
  - Filtra por grupo.
  - Devuelve estado/saldo por ticket.
  - Feature Test del endpoint.
- **Tamaño estimado:** S-M
- **Dependencias:** F2-01

### F2-06 · Slice Tickets: `GET /tickets` y `GET /tickets/{id}`
- [ ] **Estado:** Pendiente
- **Objetivo:** exponer listado y detalle con historial.
- **Aceptación:**
  - Listado con saldo/estado.
  - Detalle con marcas y correcciones.
  - Feature Tests de ambos endpoints.
- **Tamaño estimado:** M
- **Dependencias:** F2-04, F2-05

### F2-07 · Slice Scheduler 21:00: cierre de `J` vencidas
- [ ] **Estado:** Pendiente
- **Objetivo:** generar seguimiento al expirar `J` sin reposición.
- **Aceptación:**
  - Proceso idempotente.
  - Crea `F` de seguimiento cuando corresponde.
  - Feature/Integration test del comando.
- **Tamaño estimado:** M
- **Dependencias:** F2-03

### F2-08 · Slice Scheduler 21:00: baja automática por inactividad
- [ ] **Estado:** Pendiente
- **Objetivo:** ejecutar baja automática por inactividad según reglas.
- **Aceptación:**
  - Actualiza estado del alumno y saldo según política.
  - No afecta casos no vencidos.
  - Feature/Integration test del comando.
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
| F1-02 | ⬜ Pendiente |  |  |  |  |  |
| F1-03 | ⬜ Pendiente |  |  |  |  |  |
| F2-01 | ⬜ Pendiente |  |  |  |  |  |
| F2-02 | ⬜ Pendiente |  |  |  |  |  |
| F2-03 | ⬜ Pendiente |  |  |  |  |  |
| F2-04 | ⬜ Pendiente |  |  |  |  |  |
| F2-05 | ⬜ Pendiente |  |  |  |  |  |
| F2-06 | ⬜ Pendiente |  |  |  |  |  |
| F2-07 | ⬜ Pendiente |  |  |  |  |  |
| F2-08 | ⬜ Pendiente |  |  |  |  |  |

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

