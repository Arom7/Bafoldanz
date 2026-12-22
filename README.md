# BAFOLDANZ Digital

Aplicación web para el control de asistencia y pagos del **Ballet Folclórico de Danza BAFOLDANZ**.
Stack: PHP 8.4 + Laravel 13 + Blade + MySQL (Eloquent), diseño mobile-first con tema oscuro «Ritmo Andino Glow».

## Documentación

- Reglas de negocio: [`docs/01-contexto-negocio.md`](docs/01-contexto-negocio.md)
- Arquitectura, convenciones y filtros: [`docs/02-arquitectura.md`](docs/02-arquitectura.md)
- Modelo de datos: [`docs/03-modelo-datos.md`](docs/03-modelo-datos.md)
- Plan y estado del proyecto: [`docs/04-plan-migracion.md`](docs/04-plan-migracion.md)
- Despliegue: [`docs/05-despliegue.md`](docs/05-despliegue.md)
- Diseño UI: [`docs/06-diseno-ui.md`](docs/06-diseno-ui.md)
- Verificación manual: [`docs/08-verificacion-flujo-mvp.md`](docs/08-verificacion-flujo-mvp.md)
- Índice completo: [`docs/README.md`](docs/README.md)

Para trabajar en el código, empezar por [`AGENTS.md`](AGENTS.md).

## Entorno local

Todo PHP/Composer corre dentro de Docker (nunca en el host):

```bash
make setup   # primer arranque: .env, build, composer install, key, migrate --seed
make up      # levanta el stack
make test    # PHPUnit contra la BD de tests
make routes  # lista de rutas
make shell   # shell dentro del contenedor app
```

La aplicación queda en `http://localhost:8000`.

## Rutas implementadas (v1)

| Método | Ruta | Descripción |
|---|---|---|
| `GET` | `/` | Portada pública; el panel operativo sigue en `/students` |
| `GET` | `/students` | Listado de alumnos con filtros y paginación server-side |
| `GET` | `/students/create` | Formulario de alta de alumno |
| `POST` | `/students` | Crea el alumno, su inscripción, su ticket y su primer pago |
| `GET` | `/students/{id}/edit` | Formulario de edición del bailarín |
| `PUT` | `/students/{id}` | Actualiza datos y el grupo de la inscripción |
| `GET` | `/students/{id}/reactivate` | Formulario para renegociar la reactivación |
| `PATCH` | `/students/{id}/toggle` | Retira o reactiva al bailarín |
| `GET` | `/attendance` | Pase de lista del día con filtros y saldo |
| `POST` | `/attendance` | Registra una marca de asistencia por ticket y día |
| `PATCH` | `/attendance/{id}/correct` | Corrige una marca y recalcula el saldo |
| `GET` | `/tickets/{id}` | Detalle del ticket con su historial de marcas |
| `GET` | `/payments` | Listado de pagos del mes: estado, totales e historial reciente |
| `GET` | `/payments/create` | Formulario de registro de una mensualidad (`?student_id=`) |
| `POST` | `/payments` | Registra la mensualidad y suma 13 clases al ticket |
| `PATCH` | `/payments/{payment}/void` | Anula el pago, deja saldo 0 y da de baja al bailarín |

Filtros, query params y cuerpos de cada endpoint: [`docs/02-arquitectura.md`](docs/02-arquitectura.md#rutas).
Reglas de negocio: [`docs/01-contexto-negocio.md`](docs/01-contexto-negocio.md).

## Convenciones

- URLs, clases y métodos en inglés; interfaz en español.
- Filtros, búsqueda, orden y paginación **siempre en backend**.
- Lógica de negocio en `app/Services`; controladores delgados.
- El código se entrega para revisión: **no se ejecutan `git commit` ni `git push`**.
