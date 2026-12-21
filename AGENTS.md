# AGENTS.md — guía de trabajo para agentes

Punto de entrada para cualquier sesión (humana o agente) que trabaje en BAFOLDANZ Digital.
Antes de editar código o documentación, leer lo indicado aquí.

## Stack

- PHP 8.4 + Laravel 13 (MVC clásico con Blade), MySQL 8.0 + Eloquent.
- Blade + Tailwind v4. Vite solo para CSS/JS básicos; sin SPA ni framework de frontend.
- PHPUnit para tests y Laravel Pint (PSR-12) para estilo.
- Zona horaria `America/La_Paz`, locale `es`, moneda Bs. (`es-BO`).
- Diseño mobile-first, tema oscuro «Ritmo Andino Glow» (`docs/06-diseno-ui.md`).

## Comandos (siempre dentro de Docker)

No hay PHP/Composer en el host. Usar solo estos atajos:

```bash
make up          # levantar el stack
make test        # PHPUnit contra bafoldanz_test
make pint-test   # verificar estilo sin modificar
make pint        # corregir estilo
make routes      # listar rutas
make shell       # shell dentro del contenedor app
```

Nunca ejecutar `php`, `composer` ni `./vendor/bin/pint` en el host.

## Prohibiciones

- **No ejecutar `git commit` ni `git push`**: todo queda para revisión del usuario.
- **No leer ni modificar `.env`** (usar `.env.example`).
- **No instalar dependencias** (`composer install/require`, `npm install`) sin pedirlo.
- **No ejecutar comandos destructivos** contra la base de datos (`migrate:fresh`, `db:wipe`).
- No añadir lógica de negocio en Blade, controladores, Form Requests ni JS.
- No filtrar, ordenar ni paginar en el frontend.

## Estructura del código

| Carpeta | Responsabilidad |
|---|---|
| `app/Http/Controllers` | Controladores delgados: validan vía Form Request, delegan en Services, redirigen o devuelven vista |
| `app/Http/Requests` | Validación y `authorize()` (hoy `true`; auth en Fase 3) |
| `app/Services` | Toda la lógica de negocio y consultas Eloquent |
| `app/Models` | Relaciones, casts, scopes reutilizables y constantes de dominio |
| `app/Support` | Utilidades transversales sin estado (`LocalTime`) |
| `app/Exceptions` | Excepciones de dominio con factories estáticos |
| `resources/views` | Blade: `layouts/`, `components/ui`, `components/filters`, vistas por módulo |
| `resources/js` | `ui/` compartido (filtros, modal) y `pages/` un archivo por pantalla |
| `config/bafoldanz.php` | Reglas numéricas centralizadas (días, hora de corte, paginación) |
| `tests/Feature` | Un test por endpoint y flujo (nombres `*Test.php`) |
| `tests/Unit` | Servicios y reglas de dominio |

## Convenciones

- URLs, clases, métodos y variables en **inglés**; interfaz y mensajes en **español**.
- Un caso de uso = una acción de controlador + un método de Service.
- Operaciones que tocan ticket, pagos, asistencias o baja del alumno van en
  `DB::transaction` con `lockForUpdate` y nunca dejan saldo negativo.
- Un endpoint nuevo o modificado debe tener su test Feature; los Services, Unit.
- Actualizar `README.md` si cambian rutas y `docs/` si cambian reglas.
- Comentarios y docblocks explican **el porqué**; las reglas viven en `docs/01-contexto-negocio.md`.

## Dónde vive cada cosa

| Tema | Fuente única |
|---|---|
| Reglas de negocio (alumnos, tickets, asistencia, pagos, finanzas) | `docs/01-contexto-negocio.md` |
| Esquema de tablas, relaciones, índices y seeders | `docs/03-modelo-datos.md` |
| Arquitectura, rutas, patrón MVC y glosario | `docs/02-arquitectura.md` |
| Plan, fases y estado actual | `docs/04-plan-migracion.md` |
| Diseño visual y componentes UI | `docs/06-diseno-ui.md` |
| Despliegue, scheduler, backups y Makefile | `docs/05-despliegue.md` |
| Checklist manual y matriz regla → test | `docs/08-verificacion-flujo-mvp.md` |
| Planes cerrados de ciclos anteriores | `docs/archive/` |

Si una regla no está en `01`, no la dupliques en otros documentos: añádela allí y
enlázala desde el resto.

## Regla de mantenimiento

- Una regla nueva se escribe en `01-contexto-negocio.md`.
- Un cambio de tabla o índice, en `03-modelo-datos.md`.
- Una ruta o patrón nuevo, en `02-arquitectura.md` y en el `README.md` raíz.
- El avance de fases, solo en `04-plan-migracion.md`.
- No duplicar reglas entre documentos: enlazar a la fuente.

## Antes de cerrar un cambio

1. `make pint-test` en verde.
2. `make test` en verde (no modificar tests existentes para ocultar fallos).
3. Revisar que `README.md`, `AGENTS.md` y `docs/02-arquitectura.md` sigan coincidiendo con `routes/web.php`.
4. No hacer commit ni push.
