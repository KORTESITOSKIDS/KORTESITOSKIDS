# FIX-10 — Nadie se queda con una cuenta mientras se verifica el correo

Ticket: KOR2004-39. Alcance aprobado el 2026-12-29. La rama sale de `production`.

## 1. Qué es y para qué
Hoy, si alguien conoce el correo de una mamá, puede quedarse con su cuenta mientras ella se registra:

1. La mamá se registra y le llega el código.
2. Antes de que lo escriba, otra persona registra el mismo correo con su propia contraseña. El sistema cambia el nombre, el teléfono y la contraseña de la cuenta.
3. La mamá escribe su código y el correo queda verificado, pero la cuenta ya tiene la contraseña de la otra persona.
4. Esa persona entra y ve los datos, las citas y los avisos de la mamá. La mamá ya no puede entrar.

Con este arreglo, un segundo registro no cambia nada en la cuenta. Sus datos esperan en la sesión de quien se registró, y solo se aplican si esa misma sesión escribe el código. El código llega únicamente al correo del dueño, así que los datos de otra persona nunca se aplican.

## 2. Alcance: qué incluye y qué no

**Incluye**
- Un correo nuevo crea la cuenta como hoy.
- Si el correo ya tiene una cuenta de cliente sin verificar, el registro no la toca. El nombre, el teléfono, la contraseña (ya cifrada) y la aceptación de los términos esperan en la sesión.
- Con el código correcto se verifica el correo y se aplican esos datos, en la misma operación. Después se borran de la sesión.
- Las respuestas del registro no cambian.

**No incluye**
- Ocultar si un correo ya tiene cuenta. Hoy se nota por el mensaje «El correo ya está registrado» y por el tiempo para pedir otro código. Es un riesgo bajo: no da acceso a la cuenta.
- Que alguien gaste los 5 códigos del día de una cuenta (M4, pendiente de la decisión del CAPTCHA).
- Anular los códigos al repetir el registro.
- Los otros hallazgos del inicio de sesión (M5, B1, B3, B4 y B14).
- El frontend, `User.php`, las rutas, el registro con Google y las invitaciones.

## 3. Cómo funciona

| Momento | Hoy | Con el arreglo |
|---|---|---|
| Registro con un correo nuevo | Crea la cuenta | Igual |
| Registro con el correo de una cuenta de cliente sin verificar | Sobrescribe nombre, teléfono y contraseña | No toca la cuenta: los datos esperan en la sesión |
| Código correcto, en la sesión que se registró | Verifica el correo | Verifica el correo y aplica los datos de esa sesión, en la misma operación |
| Código correcto, en una sesión que entró por «Iniciar sesión» | Verifica el correo | Iniciar sesión con la contraseña correcta borra los datos que otro registro dejó en ese navegador. El código solo verifica el correo |

Los datos guardados duran lo mismo que la sesión: 120 minutos desde el último uso, el valor por defecto de `SESSION_LIFETIME`, que se puede cambiar. Cerrar el navegador no borra la sesión. Un código dura 15 minutos, así que con ese valor los datos nunca vencen antes que el código. Si vencieran antes, la mamá podría verificar tarde y la cuenta quedaría con la contraseña de la otra persona.

## 5. Casos reales y validaciones

| Caso | Qué pasa |
|---|---|
| La mamá se registra y minutos después otra persona registra su correo | La cuenta conserva los datos de la mamá. Al verificar, su contraseña funciona y la de la otra persona no |
| Otra persona registró el correo hace días y nunca lo verificó, y la mamá se registra hoy | Al escribir su código, la cuenta queda con los datos de la mamá y la contraseña de la otra persona deja de servir |
| La mamá se equivoca en el teléfono y se registra otra vez desde el mismo celular | Vale el último registro |
| El código vence y la mamá pide otro | Los datos siguen en la sesión y se aplican con el código nuevo |
| La mamá cierra el navegador y vuelve antes de 120 minutos | La sesión sigue con sus datos: escribe su código y se aplican |
| Pasan más de 120 minutos o se borran las cookies del navegador | La sesión se pierde con sus datos: vuelve a registrarse |
| Otra persona registra el correo en la tableta del salón y se va. Después la mamá inicia sesión en esa tableta con su contraseña | Al iniciar sesión se borran los datos de la otra persona. El código solo verifica el correo y la contraseña de la mamá sigue sirviendo |
| La mamá se equivoca de contraseña al iniciar sesión | Sus datos siguen esperando en la sesión |
| La mamá se registró en el celular, pero otra persona había registrado primero, y ella quiere escribir el código en el computador | No puede, porque sus datos están en la sesión del celular. Hoy tampoco puede: el código se escribe donde se hizo el registro |
| La otra persona intenta entrar con «Iniciar sesión» | Le pide el código, pero el código llega al correo de la mamá |
| Una cuenta de administrador o de trabajador sin verificar | No se puede registrar encima, como hoy |

## 6. Opciones: cuál elegimos y por qué
- **A. Los datos esperan en la sesión hasta verificar (elegida).** Solo quien recibe el código, que es el dueño del correo, puede aplicar sus datos. Es lo mismo que ya hace el registro con Google.
- **B. Anular los códigos cuando se repite el registro.** Descartada: la otra persona podría borrar el código de la mamá cada vez que ella lo pide.
- **C. No dejar registrar un correo que ya tiene una cuenta sin verificar.** Descartada: si la otra persona registra primero, la mamá nunca podría registrarse con su propio correo.

## 7. Organización en `backend/`

**Paso 1: arreglo y pruebas**
- `app/Actions/Auth/RegisterClient.php`: el correo nuevo crea la cuenta como hoy. Con una cuenta de cliente sin verificar, guarda los datos en la sesión en vez de escribirlos.
- `app/Actions/Auth/VerifyEmailCode.php` y `app/Http/Controllers/Api/Auth/EmailVerificationController.php`: con el código correcto, aplican los datos de la sesión en la misma transacción que verifica el correo, y después los borran.
- `tests/Feature/Api/Auth/RegisterTest.php`: cambia la prueba de las líneas 131-144 y agrega los casos de la sección 5.
- `app/Http/Controllers/Api/Auth/LoginController.php` (auditoría de Codex): iniciar sesión con la contraseña correcta de una cuenta sin verificar borra los datos que otro registro dejó en ese navegador.

No hay cambios en el frontend ni en la base de datos.

## 8. Preguntas abiertas
- Ninguna. Sí se prueba en testting antes de unirlo a `production` (decidido el 2026-12-30).

## 9. Checklist

**Preparación**
- [x] Alcance aprobado y ticket KOR2004-39 creado (2026-12-29)
- [x] Definición aprobada por el humano y la IA (2026-12-29)
- [x] Diagrama DBML: no aplica (sin tablas nuevas ni cambios en tablas)
- [x] Rama `FIX-10-registration-takeover` creada desde `production` en `../KortesitosKids-fix10`, y ticket en «En curso» (2026-12-29)
- [x] Revisar que no choca con otro agente (2026-12-29: RQ-05 y FIX-08 cambian `User.php`, las rutas y la cuenta, no estos archivos)

**Paso 1: arreglo y pruebas**
- [x] Un segundo registro no toca la cuenta y guarda sus datos en la sesión (2026-12-29)
- [x] El código correcto aplica los datos de esa sesión en la misma operación (2026-12-29)
- [x] Pruebas: la mamá primero, la otra persona primero, un segundo registro sin código, un código nuevo después de vencer y la entrada por «Iniciar sesión» (2026-12-29: 5 pruebas nuevas; con el código viejo fallan las 3 del robo)

**Paso 2: verificación**
- [x] `php -l`, `php artisan test` y Pint (2026-12-29: 66 pruebas pasan)
- [x] curl con los 5 pasos del hallazgo: antes del arreglo la toma de la cuenta funciona, y después no (2026-12-29)
- [x] Unido a una copia de `testting`, que ya tiene `main` y el RQ-05: sin choques, pasan las 116 pruebas de cuentas, y el ingreso con Google y la recuperación de la contraseña no aplican los datos guardados (2026-12-30)

**Paso 3: cierre**
- [x] Auditoría cruzada (Codex) (2026-12-30: 2 hallazgos corregidos. El inicio de sesión borra los datos de otro registro en el mismo navegador, y la definición dice cuánto dura la sesión. 68 pruebas pasan; con el código anterior falla la de la tableta. curl con 6 casos)
- [ ] Probado en testting por el usuario
- [ ] Ticket en «En revisión»
- [ ] Pull request a `production` y después a `main` (los une el usuario)
- [ ] Probado y aprobado por el usuario: ticket en «Listo»
