# Verificación del flujo del MVP — checklist de pruebas manuales

Checklist para revisar el MVP en navegador. Las reglas de negocio están en
`01-contexto-negocio.md`; este documento solo describe cómo verificarlas.

- **Última actualización:** 2026-12-21
- **Alcance verificado:** alumnos, tickets, asistencia, pagos y schedulers.
- **Fuera de alcance (no construido aún):** dashboard, finanzas, login/roles y despliegue a producción.

## 1. Estado real frente al MVP

| Criterio del MVP (`04-plan-migracion.md`) | Estado | ¿Se verifica ahora? |
|---|---|---|
| Alta, edición, retiro y reactivación de alumnos | Construido | Sí |
| Ticket de 13 clases, asistencia, correcciones y reposiciones | Construido | Sí |
| Vencimiento de `J` y baja automática a las 21:00 | Construido (2 comandos programados) | Sí |
| Cobrar, listar y anular pagos | Construido | Sí |
| Reactivación con pago integrado | Pendiente (F2c) | No |
| Dashboard de pendientes y Finanzas | No existe (`/finance` sin ruta) | No |
| Login de las 2 directoras | No existe: ninguna ruta tiene `auth` | No |
| Producción y backups | Pendiente (Fase 5) | No |

### Línea base técnica (2026-12-21)

- `make test`: **220 tests, 1069 asserts**, en verde.
- `make pint-test`: **PASS**, 120 archivos.
- Rutas: 16 (`/`, alumnos, asistencia, tickets y pagos).
- Tareas programadas: `attendance:close-expired` y `students:retire-inactive`, diarias a las 21:00 de `America/La_Paz`.
- `tests/Unit`: `PaymentServiceTest`. El resto de cobertura es `Feature`.

## 2. Brechas conocidas (no confundir con bugs)

| # | Brecha | Impacto en la verificación |
|---|---|---|
| B1 | La interfaz de asistencia solo registra `P`. El modal «Corregir» permite `P/F/J/H/S`, pero no hay botones para registrar `J`, `R`, `F`, `H` ni `S` desde cero. | El flujo `J → R → F de seguimiento` se prueba por backend/tests o sembrando datos. |
| B2 | La reactivación todavía no registra el pago ni suma 13 clases (pendiente F2c). | Un alumno reactivado desde la UI queda con saldo 0. |
| B3 | Todas las rutas son públicas y el usuario que cobra/anula es provisional (`config/payments.php`). | Esperado hasta la Fase 3; no es desplegable todavía. |
| B4 | `tests/Unit` solo cubre `PaymentService`. | Fase 4 pide Unit para `AttendanceService`, `TicketService` y `StudentService`. |
| B5 | Dashboard y Finanzas no existen. | Recorridos de caja y pendientes quedan para F2c/F2d. |

## 3. Fase A — Verificación automática

- [ ] `make test` → 220 tests, 1069 asserts, 0 fallos.
- [ ] `make pint-test` → PASS.
- [ ] `make routes` → 16 rutas, sin `tickets.index`.
- [ ] `docker compose exec app php artisan schedule:list` → 2 tareas a las 21:00.
- [ ] Confirmar que el scheduler **realmente corre**: existe `schedule:work` o un cron que ejecuta `schedule:run` en el contenedor.
- [ ] Revisar cobertura con Xdebug/PCOV; si no hay, usar la matriz de §5.

## 4. Fase C — Recorrido manual de punta a punta

### 4.1 Preparación del entorno

**Opción recomendada:** base de datos separada para no ensuciar la de desarrollo.

```sh
# Crear la base manual (idempotente)
docker compose exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "CREATE DATABASE IF NOT EXISTS bafoldanz_e2e CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"'

# Migrar y sembrar catálogos + tipos de asistencia
docker compose exec -e DB_DATABASE=bafoldanz_e2e app php artisan migrate --seed

# Alumnos de ejemplo (solo desarrollo)
docker compose exec -e DB_DATABASE=bafoldanz_e2e app php artisan db:seed --class=DemoStudentsSeeder
```

Para ejecutar la app contra esa base:

```sh
docker compose exec -e DB_DATABASE=bafoldanz_e2e app php artisan serve --host=0.0.0.0 --port=8000
```

> **No usar** `migrate:fresh`, `db:wipe` ni comandos destructivos (regla de `AGENTS.md`).

### 4.2 Datos que no se pueden crear desde la UI

**Pago previo para registrar una `J`** (también se puede cobrar desde `/payments/create`):

```sh
docker compose exec -e DB_DATABASE=bafoldanz_e2e app php artisan tinker
```

```php
$student = App\Models\Student::where('name', 'Valeria')->firstOrFail();
App\Models\Payment::factory()->for($student->ticket)->create([
    'month' => now()->startOfMonth()->toDateString(),
    'paid_at' => now()->subDays(30)->toDateString(),
]);
```

**Simular el paso del tiempo para los schedulers** (sin esperar a las 21:00):

```php
Illuminate\Support\Carbon::setTestNow(now()->addDays(16));
```

Alternativa: ajustar en la base la fecha de `expired_at` o `enrolled_at` de un registro de prueba y ejecutar el comando. No hacerlo sobre datos reales.

### 4.3 Checklist de recorridos

Marcar `OK`, `FALLA` o `N/A` y anotar el hallazgo en §7.

| ID | Recorrido | Precondición | Resultado esperado | Resultado | Notas |
|---|---|---|---|---|---|
| M-01 | Alta de alumno con grupo y promo | Catálogos sembrados | Aparece en Bailarines y Asistencia con ticket de 13 clases | [ ] | |
| M-02 | Tarifa automática según la sucursal del grupo | Grupo de Centro / Norte | Centro 120 / Norte 60, y el campo sigue siendo editable | [ ] | |
| M-03 | Editar alumno y cambiar de grupo | Alumno con inscripción | Una sola inscripción, sin duplicados | [ ] | |
| M-04 | Pase de lista con `P` | Alumno activo con saldo | Saldo 12, tarjeta en estado «asistió», modal de éxito | [ ] | |
| M-05 | Marcar dos veces el mismo día | Marca `P` ya registrada | Modal de error, sin cambio de saldo | [ ] | |
| M-06 | Corregir `P → F`, `P → S`, `F → P` | Marca existente | Saldo ajustado correctamente en cada caso | [ ] | |
| M-07 | Alumno con saldo 0 | Ticket con 0 clases | Muestra «Sin clases» y no ofrece marcar | [ ] | |
| M-08 | Filtros: sede, grupo, búsqueda, fecha, paginación | Varios alumnos | Contexto conservado; «Limpiar filtros» funciona | [ ] | |
| M-09 | Chip → detalle → Volver | Lista con filtros activos | Regresa al mismo contexto; abrir un segundo alumno funciona | [ ] | |
| M-10 | Contexto inválido en la URL del detalle | `?date=ayer` | Redirección a Asistencia con modal de error | [ ] | |
| M-11 | Retirar con confirmación | Alumno activo | Sale del pase de lista, saldo 0, «Retirado» en la lista | [ ] | |
| M-12 | Reactivar | Alumno retirado | Verificar B2: todavía no suma 13 clases | [ ] | |
| M-13 | `J` con pago previo | Pago preparado (§4.2) | Reserva 1 clase, `expired_at` +15 días, «1 reservada» | [ ] | |
| M-14 | Cierre de `J` vencida | `J` con `expired_at` pasado | `F` de seguimiento y saldo −1 | [ ] | |
| M-15 | Baja por inactividad | 15 días sin marca ni renovación | Alumno retirado y saldo 0 | [ ] | |
| M-16 | Registrar pago | Alumno activo | Pago en listado del mes, ticket +13, historial reciente | [ ] | |
| M-17 | Pago duplicado del mismo mes | Pago vigente ya registrado | Error de validación, sin duplicar pago ni clases | [ ] | |
| M-18 | Anular pago con motivo | Pago vigente | Pago anulado en historial, saldo 0, alumno retirado, `J` cancelada | [ ] | |
| M-19 | Re-anular pago | Pago ya anulado | Error en modal, sin cambios | [ ] | |
| M-20 | Panel de pagos | Filtros y mes | Totales, pills Pagado/Pendiente, paginación e historial correctos | [ ] | |

## 5. Matriz de reglas de negocio contra tests

Cada regla está definida en `01-contexto-negocio.md`. Si falta un test, anotarlo en §7.

| # | Regla | Tests | Estado |
|---|---|---|---|
| R-01 | Deltas: `P/F/R/H = −1`, `J/S = 0` | `AttendanceStoreTest` | [ ] |
| R-02 | Saldo nunca negativo; con 0 se bloquean `P/F/R/H/J`; `S` se permite | `AttendanceStoreTest` | [ ] |
| R-03 | Con `J` pendiente, `P/F/H` exigen clase no reservada | `AttendanceStoreTest` | [ ] |
| R-04 | Una sola marca `session` por ticket y día | `TicketSchemaTest`, `AttendanceStoreTest` | [ ] |
| R-05 | Corrección: recalcula saldo, rechaza mismo tipo y `R` | `AttendanceCorrectTest` | [ ] |
| R-06 | `J`: pago previo, una por pago, una pendiente, vence a +15 días | `AttendanceJustificationTest` | [ ] |
| R-07 | `R` hasta las 21:00 de `expired_at`, vinculada a la `J` | `AttendanceMakeupTest` | [ ] |
| R-08 | Cierre a las 21:00: `F` de seguimiento que no reinicia el plazo de baja | `CloseExpiredJustificationsTest` | [ ] |
| R-09 | Baja automática a los 15 días; saldo 0 y `J` cancelada | `RetireInactiveStudentsTest` | [ ] |
| R-10 | Retiro manual: `J` cancelada y saldo 0 | `StudentToggleTest` | [ ] |
| R-11 | Invariante de saldo tras secuencia de operaciones | **Sin test** | [ ] |
| R-12 | Doble envío concurrente de la misma marca (`lockForUpdate`) | **Sin test** | [ ] |
| R-13 | Cifras derivadas del ticket (disponibles, usadas, total) | `TicketShowTest` | [ ] |
| R-14 | Pago: monto = mensualidad, +13 clases, unicidad ticket+mes | `PaymentStoreTest`, `PaymentServiceTest` | [ ] |
| R-15 | Anulación: auditoría, saldo 0, `J` cancelada sin `F`, baja y doble anulación | `PaymentVoidTest`, `PaymentServiceTest` | [ ] |
| R-16 | Listado de pagos: estado, filtros, totales, historial y mes en La Paz | `PaymentIndexTest`, `PaymentServiceTest` | [ ] |

## 6. Fase D — Navegadores, dispositivos y robustez

### 6.1 Navegadores y accesibilidad

- [ ] iPhone con Safari (uso principal).
- [ ] Chrome en escritorio.
- [ ] Brave en escritorio.
- [ ] Ancho 390 px: áreas táctiles de al menos 44 px, sin desbordes.
- [ ] Modal: cierre con Esc, foco dentro del diálogo y scroll de fondo bloqueado.
- [ ] Botón Atrás y recarga repetida sin perder filtros ni bloquear la página.
- [ ] Navegación con Tab y revisión básica con Lighthouse.

### 6.2 Robustez y seguridad básica

- [ ] Nombres con HTML (`<script>`) se muestran escapados.
- [ ] Búsqueda con `%` y `_` no rompe la consulta.
- [ ] Búsqueda de 101 caracteres, `page=0` e IDs inexistentes devuelven error controlado, no 500.
- [ ] CSRF presente en formularios de asistencia, retiro, pago y anulación.
- [ ] «Hoy», meses y las 21:00 usan `America/La_Paz`, no UTC.
- [ ] Sin autenticación: registrar como riesgo conocido, no corregir en esta fase.

## 7. Registro de hallazgos

| ID | Fecha | Severidad | Pantalla / URL | Pasos para reproducir | Esperado | Obtenido | Decisión |
|---|---|---|---|---|---|---|---|
| H-01 | | | | | | | |

Severidades: **Bloqueante** (impide el flujo), **Alto** (dato o saldo incorrecto), **Medio** (UX o accesibilidad), **Bajo** (cosmético).

## 8. Criterio de salida

- `make test` y `make pint-test` en verde.
- Recorridos M-01 a M-20 completados y documentados.
- Matriz R-01 a R-16 revisada.
- Cero hallazgos bloqueantes en el alcance construido.

## 9. Siguiente paso recomendado

Completar F2c (reactivación con pago y dashboard) y luego F2d (Finanzas). Antes de producción queda la Fase 3 (auth y roles).

## 10. Decisiones pendientes

- [ ] Entorno manual: base separada `bafoldanz_e2e` o base de desarrollo.
- [ ] Automatización de recorridos: Playwright o solo checklist manual.
- [ ] Brecha B1: añadir botones de `J/R/F/H/S` o mantener registro por backend.
