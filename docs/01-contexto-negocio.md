# Contexto del negocio — BAFOLDANZ Digital

Sistema de **control de asistencia y pagos** para una academia de danza (BAFOLDANZ, "Ballet Folclórico de Danza"), pensado para un negocio pequeño o mediano. El equipo está formado por **dos directoras** que gestionan alumnos, cobran mensualidades y administran la caja de la academia.

## Alcance v1 y relación con el mockup

El MVP sigue siendo la **app interna** de las dos directoras: alumnos, tickets de clases, asistencia, pagos, finanzas, dashboard y login. El mockup de Stitch **“Plataforma Web Bafoldanz Academia”** aporta la **dirección visual y UX** , pero también explora módulos públicos que **no forman parte de v1**: landing, clase demostrativa, solicitudes/leads, danzas/elencos, salones y métricas académicas. Esos módulos quedan documentados como **v1.1** en `04-plan-migracion.md`.

El mockup **no redefine reglas de negocio, catálogos ni el modelo de datos**. Si hay conflicto entre un dato del mockup.

## Requisitos no funcionales

- **Diseño mobile-first**: la app se usa principalmente en el navegador de Safari, pero debe funcionar en Chrome y Brave. La identidad vigente es **«Ritmo Andino Glow»** (tema oscuro, acento magenta, Montserrat + Plus Jakarta Sans, tarjetas de vidrio, navegación inferior con `safe-area`). En escritorio se adapta con media queries. Los tokens y componentes están en `06-diseno-ui.md`.
- **Zona horaria y locale**: `APP_TIMEZONE=America/La_Paz` y `app.locale=es`. Un "mes" o un "día" siempre se calcula en hora de Bolivia, nunca en UTC.
- **Dos directoras**: el negocio funciona con exactamente dos directoras. Existen como usuarios del sistema (`users` con flag `is_director`) para identificar quién realizó una salida y para el reparto.
- **Acceso**: las directoras son las únicas que pueden realizar todas las funciones descritas (rol `admin` de spatie).

## Sucursales y grupos

- **Sucursales**: Centro y Norte (datos cargados por seeders en v1).
- **Tipos de grupo** (globales): Infantil, Juvenil Intermedio, Juvenil Avanzado.
- **Grupos**: combinan un tipo de grupo, una sucursal y un horario (hora de inicio y fin). Se cargan por seeders en v1.
  - Horarios v1 (iguales en Centro y Norte): Infantil 16:00–17:00, Juvenil Intermedio 17:00–18:00, Juvenil Avanzado 18:00–19:00.
- Cada alumno se inscribe en **un solo grupo** mediante `registrations`; su sucursal se deriva del grupo.
- El formulario de alumno puede filtrar los grupos por sucursal como ayuda visual. No hace falta una validación adicional de pertenencia: la relación grupo → sucursal ya la garantiza.
- No se modelan días de la semana: el grupo se identifica por sucursal, tipo y horario.

## Alumnos (bailarines)

En la interfaz se les llama "bailarines"; en el código, `Student` (glosario en `02-arquitectura.md`).

- Datos: nombre, grupo (la sucursal se deriva del grupo), mensualidad, **día de pago** (día del mes), promoción permanente.
- **Tarifa por defecto según la sucursal del grupo elegido**: Centro = Bs. 120, Norte = Bs. 60 (autocompleta el formulario; editable).
- Un alumno con **promoción permanente** paga una mensualidad personalizada (ej. Bs. 90 estando en la sucursal Centro).
- **Alta**: al registrar un alumno se crea también su inscripción al grupo y se guarda `enrolled_at` = fecha de alta. Considerar que a la hora de inscripcion tambien se da el proceso de registro del primer pago segun el monto ingresado, posterior a la creacion del ticket, se debe incluir el cobro.
- Al **retirar** un alumno (baja temporal/definitiva):
  - `active = false`, `is_promo = false`, se registra `retired_at`.
  - El retiro es lógico: los datos del alumno se conservan.
  - No se elimina el registro del alumno (borrado administrativo es otra cosa, ver modelo de datos).
  - Si existe una `J` pendiente, se cierra sin generar una `F` automática.
- Al **reactivar**: la tarifa y la promoción se renegocian manualmente (el formulario exige mensualidad), `active = true`, `enrolled_at` pasa a ser la fecha de reactivación y `retired_at` se limpia. Se actualiza el grupo de su inscripción y se registra el pago de renovación en la misma acción, que carga 13 clases nuevas al ticket. No se recupera automáticamente la promoción.
- **Edición**: se puede editar un alumno (nombre, grupo, mensualidad, día de pago, promo). Cambiar de grupo actualiza su inscripción; no se guarda historial de grupos.
- La baja y el alta definen la ventana de cobro: un mes solo es "pendiente" para un alumno si cae entre `enrolled_at` y (si retiró) `retired_at`. Los meses anteriores al alta o posteriores al retiro no generan deuda.

## Tickets

- Cada alumno tiene un **único ticket de control** con su saldo de clases y su historial de asistencias.
- El ticket se crea en la misma transacción que el alta del alumno (`student` + `registration` + `ticket`) y **inicia con 13 clases**.
- `credits_balance` es el saldo persistido y la **fuente de verdad** del ticket. El saldo nunca es negativo; con saldo 0 no se pueden registrar marcas que consumen (`P`, `F`, `R`, `H`) ni una `J`, hasta renovar. `P`, `F` y `H` requieren una clase **no reservada**; `R` consume la clase reservada por la `J` que repone. `S` puede registrarse con saldo 0 porque no consume ni reserva.
- La clase reservada por una falta justificada (`J`) permanece dentro de `credits_balance` y solo la consumen la `R` o la `F` de seguimiento que resuelven esa `J`; mientras esté pendiente, no puede usarse por otra marca.
- Las asistencias son el historial de marcas del ticket y sus correcciones. El saldo debe cuadrar con las operaciones que lo modifican (clases iniciales, renovaciones, marcas con descuento y ajustes de baja).
- Al **dar de baja** se conserva el ticket y su historial, pero el saldo queda en **0**. Al **reactivar** se conserva el mismo ticket y se cargan **13 clases nuevas**. La separación del historial por reincorporación queda para una versión posterior.
- La **baja automática** se registra con `active = false`, `is_promo = false` y `retired_at` igual a la fecha en que se ejecuta. El saldo también queda en 0 y una `J` pendiente se cancela sin generar `F`.
- El plazo de baja se reinicia con cualquier marca de clase (`session`) o con una renovación. Si no ocurre ninguna de las dos en **15 días calendario** desde la última marca, renovación o —si aún no hay ninguna— desde `enrolled_at`, el alumno pasa a baja automática. Las `F` de seguimiento generadas por el vencimiento de una `J` **no** cuentan como una marca nueva para este plazo.

## Asistencia

- Las asistencias se registran como historial con el tipo de marca:
  - `P` — Presente (-1 clase)
  - `F` — Falta injustificada (-1 clase)
  - `J` — Falta justificada (0 clases; reserva 1 mientras está pendiente)
  - `R` — Reposición (-1)
  - `H` — Feriado (-1 clase)
  - `S` — Suspendida por academia (0 clases)
- Un alumno no puede tener más de una marca de clase (`session`) registrada por día. Si se corrige una marca, se actualiza la marca vigente del día y se recalcula el saldo en la misma transacción; en v1 no se conserva historial append-only (decisión 2026-12-05). Las correcciones solo las realizan las directoras.
- Se corrigen marcas de clase entre `P`, `F`, `H`, `S` y `J`. Una `R` no se corrige (se gestiona desde el flujo de reposición) ni se usa como tipo destino. Una `J` ya resuelta (`completed`, `expired` o `cancelled`) no se corrige. Si una `J` cambia a otro tipo, la reserva se libera; si una marca pasa a `J`, debe cumplir las reglas de la falta justificada.
- El flujo de falta justificada es especial:
  - Para registrar una `J` se revisa el último pago vigente cuya `paid_at` sea anterior o igual a la fecha de la falta. Si no existe un pago elegible, no se permite la `J`.
  - No debe existir otra `J` desde ese pago hasta la fecha de la falta: se permite **una falta justificada por pago**. Además, solo puede haber **una `J` pendiente** por alumno.
  - La `J` requiere al menos una clase disponible (`credits_balance >= 1`) y que no exista otra `J` pendiente; no descuenta el saldo en ese momento.
  - La `J` vence a los **15 días calendario** contados desde la fecha de la falta. `expired_at` guarda esa fecha límite.
  - La reposición `R` se acepta hasta **antes de las 21:00** de `expired_at` (`R.date <= expired_at`). La `R` referencia la `J` que repone y consume la clase reservada.
  - Si no existe una `R` al ejecutarse el corte, el sistema registra una `F` de seguimiento con la fecha de `expired_at`, vinculada a la `J` original. Esa `F` descuenta la clase reservada y no cuenta como nueva marca para la baja automática.
  - Cada `J` admite como máximo un resultado vinculado: una `R` o una `F` de seguimiento, según corresponda.
- La anulación de un pago cierra cualquier `J` pendiente sin generar una `F` automática. Esa justificación queda cancelada y el historial conserva el cierre.
- El proceso de vencimiento se ejecuta diariamente a las **21:00 de `America/La_Paz`**; a esa misma hora se evalúan las bajas automáticas.

## Renovación

- La renovación se registra con un pago (`paid_at` = fecha del cobro, `amount` = mensualidad vigente del alumno). Al completarse, el ticket suma **13 clases nuevas** al saldo existente.
- Ejemplo: si el alumno tiene 2 clases y renueva, el ticket queda con 15 clases. Solo se suman los 13 créditos una vez por pago.
- La **reactivación incluye el pago** y la carga de 13 clases en una sola operación; no se debe sumar dos veces por separado.
- Al **anular un pago** por reembolso, el sistema deja el saldo del ticket en **0**, cierra la `J` pendiente si existe y da de baja al alumno. El importe del reembolso se calcula manualmente revisando las clases tomadas después del pago; el sistema no calcula el monto.
- Para volver a activar al alumno después de una anulación se debe usar la **reactivación**, que registra el nuevo pago y suma 13 clases.
- El tratamiento especial de **pagos adelantados** queda fuera del alcance de esta fase; se documentará y probará el flujo normal de una `J` por pago y una `J` pendiente como máximo.

## Pagos / mensualidades

- El pago corresponde a un **mes** (`YYYY-MM`) y a un alumno (a través de su ticket).
- Monto por defecto = mensualidad vigente del alumno (puede ser el de promoción).
- Medios de pago: **Efectivo** y **Pago por QR** (QR bancario; únicos en v1).
- **Un solo pago vigente por ticket y mes**. Un pago anulado no bloquea un cobro nuevo del mismo mes.
- Rango permitido: mes actual o anteriores dentro de la ventana de cobro; **nunca meses futuros**.
- Estado por mes: **Pagado / Pendiente**.
- Al cobrar se registran automáticamente la fecha del cobro y la **directora que cobró** (obligatoria). El alumno pasa al estado "Pagado" del mes correspondiente.
- **Anulación**: se puede anular un pago registrado por error, con registro de quién y cuándo anuló (y un motivo opcional). Tras anular, el mes deja de estar pagado; como la anulación da de baja al alumno, el nuevo cobro se hace mediante la reactivación. El mes anulado solo aparece como pendiente si queda dentro de la ventana de cobro.
- Nota del negocio: el campo `payment_day` (día de pago) aún no dispara alertas automáticas; en v1 alimenta la vista de alertas ("vence el día X").

## Finanzas / Caja

- **Una sola caja general.** No se modelan cuentas separadas ni transferencias entre cuentas.
- **Salidas**: cada movimiento de caja es una salida de dinero con `concept` (justificación), `amount` y `date`.
  - `director_id` es opcional e informativo: indica quién realizó la salida cuando corresponde (normalmente una directora). No altera ningún cálculo.
- **Filtro único de periodo** (decisión 2026-11): un selector de rango de fechas con atajos — hoy / semana / mes / rango personalizado — por defecto el **mes actual**. Se aplica a ingresos, salidas y saldo; el total mostrado siempre corresponde al rango seleccionado.
- Los totales (ingresos, salidas, saldo) se calculan **solo con registros vigentes** (no anulados).
- **Saldo** = ingresos − salidas del rango seleccionado.
- **Anulación**: se puede anular un movimiento registrado por error, con registro de quién anuló y un motivo opcional. Un movimiento anulado no suma en ningún total.
- **Cierre del mes** (cálculo informativo que **no registra salidas automáticamente**). Usa el **mes calendario actual**, no el rango seleccionado:
  - `disponible = pagos vigentes del mes calendario actual − salidas vigentes con fecha del mes calendario actual − reserva`
  - `reserva` = valor que la directora ingresa en la vista (por defecto 0; no se persiste en v1).
  - Cada directora recibe el 50 % del disponible. Si `disponible < 0`, no hay reparto.
  - La caja chica reservada es "dinero reservado", no una salida.
- **Los pagos no generan movimientos de caja** (los ingresos se calculan desde la tabla de pagos).

## Dashboard

- Indicadores: alumnos activos, mensualidades pagadas del mes seleccionado, pendientes ("por regularizar") del mes seleccionado, e **ingresos históricos** (todos los pagos vigentes, sin filtro de periodo).
- El **mes seleccionado** se elige con un selector (parámetro `?month=YYYY-MM` en la URL); por defecto el mes actual en hora de Bolivia. Es el mismo selector que usa la sección de pagos.
- Alertas: listado de alumnos activos con mensualidad pendiente en el mes seleccionado.

## Cálculos operativos

Estas fórmulas son la referencia para Services, tests y documentación de esquema.

- **Pendientes del mes seleccionado**: alumnos activos cuyo ticket no tiene pago vigente con `month` = mes seleccionado, siempre que el mes esté dentro de su ventana de cobro (`enrolled_at ≤ fin de mes` y, si existe `retired_at`, `retired_at ≥ inicio de mes`).
- **Ingresos**: suma de `payments.amount` vigentes dentro del rango, por `month` del pago. En el dashboard son históricos (sin filtro de periodo); en Finanzas usan el rango seleccionado.
- **Salidas**: suma de `movements.amount` vigentes dentro del rango, por `date` del movimiento.
- **Saldo de caja** = ingresos − salidas del rango seleccionado.
- **Cierre del mes (reparto 50/50)**: cálculo informativo que no registra salidas. Usa el mes calendario actual:
  `disponible = pagos vigentes del mes − salidas vigentes del mes − reserva`; cada directora recibe `disponible / 2` y, si `disponible < 0`, no hay reparto. La reserva la ingresa la directora en la vista (default 0, no persistida en v1).
- **Anulación**: pagos y movimientos con `voided_at` no nulo no suman en ningún total. Los pagos no generan movimientos de caja.
- Las fechas y los meses se calculan en `America/La_Paz`; `month` se deriva de la fecha local, nunca de UTC.

## Roles y usuarios (v1)

- Solo **directoras/admin** usan el sistema (acceso completo). Sin registro público.
- En v1 son exactamente **dos directoras**: se distinguen con el flag `is_director` de `users` (se usan para identificar salidas y en el reparto 50/50). El rol `admin` de spatie controla el acceso.
- Si una directora olvida su contraseña, se restablece con `make admin` (no hay recuperación por correo en v1).
- La estructura queda preparada para sumar **asistentes** en versiones futuras (con permisos limitados: registrar asistencia y pagos, sin ver el reparto).

## Utilidades

- Moneda: **Bs. (Bolivianos)**, formato `es-BO`.
- El respaldo/exportación en JSON queda para una versión futura (v1.1).
