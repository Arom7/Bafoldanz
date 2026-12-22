# Arquitectura — BAFOLDANZ Digital (Laravel MVC)

## Stack

- **Backend y frontend**: PHP 8.4 + Laravel 13 (MVC clásico con Blade). Sin SPA. (Nota: Laravel 13 requiere PHP ≥ 8.4 vía Symfony 8.)
- **Base de datos**: MySQL con Eloquent ORM.
- **Autenticación**: sesión web de Laravel (login/logout con Blade). Sanctum queda diferenciado para una futura app móvil.
- **Roles y permisos**: `spatie/laravel-permission` (en v1 solo existe el rol `admin` para las directoras).
- **PDF (v1.1)**: `barryvdh/laravel-dompdf`.
- **Assets**: Vite solo para CSS/JS básicos (**autocompletar la mensualidad al elegir el grupo según su sucursal** — Centro 120 / Norte 60 — y mantener la selección en los selects al recargar). No hay framework de frontend SPA.
- **Diseño mobile-first**: la UI sigue el sistema **«Ritmo Andino Glow»** del mockup Stitch (tema oscuro, acento magenta, Montserrat + Plus Jakarta Sans, tarjetas de vidrio, `safe-area`, nav inferior), pensada para iPhone y adaptable a escritorio. Los tokens, componentes y copys están en `06-diseno-ui.md`.
- **Tests**: PHPUnit. **Estilo de código**: Laravel Pint (PSR-12).

## Arquitectura frontend (normativa v1)

Para este MVP se adopta una arquitectura **server-first** con Blade:

- **Renderizado en servidor**: vistas HTML desde controladores Laravel.
- **Sin SPA en v1**: no Vue/React/Inertia para los módulos operativos del MVP.
- **JS mínimo y modular por pantalla**: solo para UX puntual (autocompletar mensualidad, mejoras de formulario, toasts, confirmaciones).
- **Sin lógica de negocio en frontend**: reglas de negocio, cálculos y consultas en Services/backend.

### Identidad visual y assets

- **Fuente de verdad:** `06-diseno-ui.md`. No se copian valores sueltos del HTML del mockup.
- **Tipografías:** Montserrat (titulares) y Plus Jakarta Sans (cuerpo), más **Material Symbols Outlined** para íconos. Se cargan con `preconnect`/`display=swap` o se autoalojan en producción.
- **Blade/Tailwind:** Blade + Tailwind v4, variables CSS en `resources/css/app.css`; el mockup usa Tailwind por CDN como prototipo, aquí se usa el paquete ya instalado.
- **Tema:** solo oscuro en v1; no se implementa selector claro/oscuro.

### Regla obligatoria: filtros y paginación en backend

- **Todos los filtros, búsqueda, orden y paginación se resuelven en backend**.
- Frontend **no** filtra ni pagina colecciones en memoria del navegador.
- Patrón obligatorio en listados:
  - Formulario de filtros por `GET`.
  - `FormRequest` para validar query params.
  - `Service` para construir la query.
  - `paginate(...)` + `withQueryString()` para conservar filtros entre páginas.

Contrato de query params para listados (v1):

- `search` (string, búsqueda por nombre)
- `status` (`active|retired` en alumnos; `paid|pending` en pagos)
- `month` (`YYYY-MM`, solo pagos: actual o anterior, nunca futuro)
- `branch_id` (int)
- `group_id` (int)
- `page` (int, del paginador)

Componente compartido de filtros:

- `resources/views/components/filters/panel.blade.php` (`<x-filters.panel>`).
- `resources/js/ui/filters.js` (`initFilters()`), inicializado una vez en `app.js`.
- Asistencia y estudiantes comparten pills de sede/estado, tarjetas de grupo/horario y búsqueda; los campos propios entran por slot.
- Todos los cambios de filtro envían un `GET` y el estado se recalcula en backend.

Reglas v1:

- **`per_page` fijo en 10** (no editable desde la UI en v1).
- Orden por defecto: **`name ASC`**.
- Los filtros y la página se conservan entre navegaciones (`withQueryString()`).

## Patrón MVC aplicado

```
app/
├── Http/
│   ├── Controllers/     # Controladores delgados: reciben Request, delegan en Services, devuelven respuesta
│   │   ├── StudentController.php
│   │   ├── AttendanceController.php
│   │   ├── PaymentController.php
│   │   ├── TicketController.php
│   │   └── (planificados) Auth/SessionController, DashboardController, FinanceController
│   ├── Requests/        # Form Requests: validación de entrada
│   │   ├── IndexStudentRequest.php
│   │   ├── StudentRequest.php
│   │   ├── ToggleStudentRequest.php
│   │   ├── IndexAttendanceRequest.php
│   │   ├── StoreAttendanceRequest.php
│   │   ├── CorrectAttendanceRequest.php
│   │   ├── ShowTicketRequest.php
│   │   ├── IndexPaymentRequest.php
│   │   ├── StorePaymentRequest.php
│   │   ├── VoidPaymentRequest.php
│   │   └── Concerns/    # reglas compartidas de filtros y datos de alumno
│   └── Middleware/      # (planificado) auth de sesión y role de spatie
├── Models/              # Modelos Eloquent con relaciones, casts y scopes
│   ├── User.php
│   ├── Branch.php
│   ├── GroupType.php
│   ├── Group.php
│   ├── Student.php
│   ├── Registration.php
│   ├── Payment.php
│   ├── Attendance.php
│   ├── AttendanceType.php
│   ├── Ticket.php
│   └── Movement.php
├── Support/             # Utilidades transversales sin estado (LocalTime: ahora en America/La_Paz)
├── Services/            # LÓGICA DE NEGOCIO (aquí vive todo lo importante)
│   ├── StudentService.php
│   ├── AttendanceService.php
│   ├── PaymentService.php
│   ├── TicketService.php
│   ├── FilterOptionsService.php
│   └── (planificado) FinanceService.php
├── Exceptions/          # Excepciones de dominio con factories estáticos
├── Console/Commands/    # cierre de J y baja automática a las 21:00
└── ... (Providers, etc.)

config/bafoldanz.php     # Reglas numéricas centralizadas (días, hora de corte)

database/
├── migrations/          # Esquema de tablas
├── seeders/             # DatabaseSeeder (catálogos + directoras + tipos de asistencia) + DemoStudentsSeeder (solo dev)
└── factories/           # Datos de prueba para tests

resources/views/         # Vistas Blade
├── layouts/app.blade.php   # Layout base: fuentes, tokens CSS, header, nav inferior, toasts
├── components/filters/     # panel.blade.php (panel de filtros compartido)
├── components/ui/          # month-selector.blade.php, stat.blade.php
├── students/               # listado, alta, edición, reactivación
├── attendance/             # pase de lista
├── tickets/                # detalle del ticket
├── payments/               # listado, formulario de pago
├── welcome.blade.php       # portada pública
└── (planificados) auth/, dashboard/, finance/

routes/web.php           # Todas las rutas (web clásico, no API)

resources/js/
├── app.js                # Bootstrap global mínimo
├── pages/                # JS por pantalla (attendance, payments-form, payments-index, students-form, students-list)
└── ui/                   # filters.js y modal.js (sin reglas de negocio)
```

> La landing pública, el formulario de clase de prueba y las vistas de elencos **no se crean en v1**. Cuando se implementen (v1.1) se añadirán `resources/views/public/` y rutas propias, reutilizando el mismo layout y componentes.

## Reglas de la arquitectura

1. **Controladores delgados**: reciben la petición, validan con Form Requests, delegan la operación en un Service y responden (redirect + flash / vista). **Nada de lógica de negocio ni consultas Eloquent en controladores.**
2. **Services**: contienen las reglas de negocio y las consultas Eloquent (ej. `PaymentService::register()`, `PaymentService::paginate()`, `PaymentService::void()`, `FinanceService::summary()`).
3. **Modelos**: relaciones, casts, scopes de consulta reutilizables (`scopeActive`, `scopePendingForMonth`, ...). Sin lógica de casos de uso compleja.
4. **Validación**: siempre en Form Requests, nunca inline en el controlador.
5. **Un caso de uso = una acción de controlador + un método de service** (con nombre en inglés).
6. **Listados server-side**: filtros, búsqueda, orden y paginación siempre en backend.
7. **Frontend desacoplado por pantalla**: JS modular por vista; prohibido centralizar lógica de módulos en un único archivo gigante.
8. **Blade sin lógica de negocio**: Blade renderiza; Services deciden reglas y resultados.
9. **Operaciones de ticket atómicas**: alta de alumno + ticket, renovación, anulación, marcas y correcciones modifican el saldo en una transacción; nunca se permite un saldo negativo.
10. **Corrección de asistencia**: la corrección actualiza la marca vigente y recalcula el saldo en una transacción; no se conserva historial de marcas.

### Módulo Pagos (implementado)

- **Controlador:** `PaymentController` (`index`, `create`, `store`, `void`).
- **Form Requests:** `IndexPaymentRequest` valida `month`, `search`, `status`, `branch_id`, `group_id` y `page`; `StorePaymentRequest` valida `ticket_id`, `month` y `method`; `VoidPaymentRequest` valida `void_reason` opcional (máx. 255).
- **Service:** `PaymentService` expone `resolveMonth()`, `paginate()`, `monthSummary()`, `recentPayments()`, `registerableStudents()`, `register()` y `void()`. `StudentService::retireStudent()` concentra la baja del alumno y su ticket, compartida con el retiro manual y la baja automática. Los filtros comunes de alumnos se resuelven con el scope `Student::applyListingFilters()` y los selectores con `FilterOptionsService`.
- **Vistas y JS:** `payments/index.blade.php` + `resources/js/pages/payments-index.js` (modal de anulación), `payments/create.blade.php` + `resources/js/pages/payments-form.js` (monto de solo lectura); filtros con `resources/js/ui/filters.js`.
- **Rutas:** `GET /payments`, `GET /payments/create`, `POST /payments` y `PATCH /payments/{payment}/void`; `store` y `void` redirigen a `payments.index` en el mes afectado. La nav inferior muestra «Pagos» activo en `payments*`.

## Rutas

Convención decidida: **URLs, clases y métodos en inglés**. Verbos de acción estándar de Laravel: `create` (formulario), `toggle` (retirar/reactivar), `void` (anular). El "mes seleccionado" viaja como query param (`?month=YYYY-MM`), con el mes actual en hora de Bolivia como valor por defecto.

Implementadas:

```
GET    /                                  # portada pública; el panel operativo sigue en /students
GET    /students                          # listado (sede, grupo, estado, búsqueda)
GET    /students/create                   # formulario de alta
POST   /students                          # crear alumno + inscripción + ticket + primer pago
GET    /students/{id}/edit                # formulario de edición
PUT    /students/{id}                     # actualizar datos y grupo
PATCH  /students/{id}/toggle              # retirar / reactivar
GET    /students/{id}/reactivate          # formulario de reactivación
GET    /attendance                        # asistencia del día + filtros + saldo del ticket
POST   /attendance                        # registrar una marca de clase
PATCH  /attendance/{id}/correct           # corregir una marca y recalcular saldo
GET    /tickets/{id}                      # detalle: saldo, marcas y estado de J/R
GET    /payments                          # estado por mes (?month=) + listado + historial reciente
GET    /payments/create                   # formulario de registro (acepta ?student_id=)
POST   /payments                          # registrar mensualidad; suma 13 clases
PATCH  /payments/{payment}/void           # anular pago: saldo 0, cierra J pendiente y da de baja
```

Planificadas (no existen todavía):

```
GET    /login                             # sesión web (sin registro público)
POST   /login
POST   /logout
GET    /finance                           # totales por rango + reparto 50/50 + salidas
POST   /finance/movements                 # registrar salida
PATCH  /finance/movements/{id}/void       # anular movimiento
```

### Query params y cuerpos

- **Contexto de `GET /tickets/{id}`:** `date` (`Y-m-d`), `branch_id`, `group_id`, `search` (máx. 100) y `page` (≥ 1). Si algo es inválido se redirige a `GET /attendance` con error en modal.
- **Filtros `GET /students`:** `search`, `status` (`active|retired`), `branch_id`, `group_id`, `page`. `per_page` fijo en 10, orden `name ASC`, filtros persistentes.
- **Filtros `GET /payments`:** `month` (`YYYY-MM`, actual o anterior; nunca futuro; por defecto el actual en La Paz), `search`, `status` (`paid|pending`), `branch_id`, `group_id`, `page`. `per_page` fijo en 10, orden `name ASC`, historial reciente de los últimos 30 pagos vigentes.
- **`POST /students`:** `name`, `group_id`, `fee`, `payment_day`, `is_promo` y `method` (`Efectivo` | `Pago por QR`). El alta registra el primer pago del mes actual por el monto de la mensualidad. Redirige a `students.index`.
- **`POST /payments`:** `ticket_id`, `month` (`YYYY-MM`) y `method` (`Efectivo` | `Pago por QR`). Redirige a `payments.index?month=...`.
- **`PATCH /payments/{payment}/void`:** `void_reason` opcional (texto, máx. 255). Redirige a `payments.index?month=...`.
- **`POST /attendance`:** `ticket_id`, `date`, `attendance_type_code`, `makeup_attendance_id` (para `R`) y filtros de retorno.

(En v1 los catálogos `branches`, `group_types` y `groups` se cargan con **seeders**; su CRUD administrable va en v1.1 — ver `04-plan-migracion.md`.)

**Tareas programadas:** a las 21:00 de `America/La_Paz` se ejecutan, como operaciones idempotentes, el cierre de reposiciones vencidas (`attendance:close-expired` → `AttendanceService`) y la baja automática por inactividad (`students:retire-inactive` → `StudentService`). El cierre de vencimientos se procesa **antes** de las bajas para resolver cualquier `J` pendiente. Ambas viven en comandos de `app/Console/Commands` y se registran en el scheduler; no usan colas ni supervisor. La renovación de 13 clases forma parte de `PaymentService`/`TicketService` y no de la tarea de baja.

## Glosario (negocio ↔ código)

| En la UI (español) | En el código (inglés) |
|---|---|
| Bailarín / Bailarines | Student / Students |
| Mensualidad | Payment (fee = `amount`) |
| Tarifa promocional permanente | `is_promo` |
| Retirar / reactivar | toggle (`active`, `retired_at`, `enrolled_at`) |
| Anular | void (`voided_at`, `voided_by`) |
| Ticket de clases | Ticket (`credits_balance`) |
| Saldo de clases | `Ticket.credits_balance` (incluye la clase reservada por una `J`) |
| Marca de asistencia | attendance `attendance_type_code` |
| Falta justificada pendiente | attendance `J` con `makeup_status = pending` |
| Reposición | attendance `R` con `makeup_attendance_id` → `J` |
| Renovación | pago + 13 créditos vía `PaymentService`/`TicketService` |
| Baja automática | `active = false` + `retired_at` a los 15 días sin marca ni renovación |
| Inscripción | Registration |
| Sucursal | Branch |
| Tipo de grupo | GroupType |
| Grupo (tipo + sucursal + horario) | Group |
| Salida de caja | Movement |
| Caja | Finance |
| Cierre del mes | reparto 50/50 (simulación) |

## Convenciones de trabajo

Resumen en `AGENTS.md` (reglas del proyecto). Puntos clave:

- Tipado estricto en parámetros y retornos; PSR-12 vía Pint.
- Clases y URLs en inglés.
- Zona horaria del sistema: `America/La_Paz`; locale `es`; moneda Bs. (es-BO).
- Mobile-first: todo diseño de vista se prueba primero en móvil (390 px, nav inferior); tokens y componentes en `06-diseno-ui.md`. El tema es **solo oscuro** en v1.
- Tests en `tests/Feature` (endpoints) y `tests/Unit` (services), archivo `NombreTest.php`.
- Todo endpoint nuevo o modificado debe tener un test.
- No leer ni modificar `.env` (usar `.env.example`).
- Actualizar el README si cambian rutas.
- **El código se entrega para revisión: no se ejecutan `git commit` ni `git push`** (los decide el usuario tras revisar).
