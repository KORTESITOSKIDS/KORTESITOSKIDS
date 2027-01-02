# RQ-08 — Bot de WhatsApp que responde preguntas

Ticket: KOR2004-16 (alcance aprobado). Rama `RQ-08-whatsapp-bot`. Codex lo programó hasta el 2026-12-30 y Claude lo continúa desde el 2026-12-31. Esta definición se escribe con el requerimiento en curso, para dejar por escrito lo hecho y lo que falta.

## 1. Qué es y para qué
Hoy, cuando una mamá escribe al WhatsApp del salón para preguntar cuánto cuesta un corte o si abren hoy, alguien del equipo tiene que dejar lo que está haciendo para contestar. Si nadie puede, la mamá espera.

Con el bot, la mamá recibe en segundos el precio vigente, la dirección o el horario, sacados de los datos publicados en la app. Si el equipo quiere atender ese chat en persona, el bot se aparta solo en ese chat y vuelve cuando el equipo lo indica.

## 2. Alcance: qué incluye y qué no

**Incluye**
- Responder el precio vigente de un servicio del catálogo público (RQ-04).
- Responder por categoría, ubicación y horario con los datos publicados (RQ-04, RQ-05 y RQ-06).
- La ubicación llega con el botón «Cómo llegar», que abre Google Maps con la ruta, en lugar de un enlace suelto.
- El enlace de reserva llega con el botón «Reservar»: abre la reserva con el servicio ya elegido si el cliente nombra uno, o la página de reservas desde el principio si no lo nombra o hay varios parecidos (decisión del usuario, 2027-01-01). La reserva la hace el RQ-09.
- Pedir una aclaración cuando falta un dato o la pregunta es ambigua.
- Responder con la verdad de la app: la descripción y la duración de cada servicio, y los datos del local (teléfono, redes y «sobre nosotros»). Si la app maneja el tema y no hay nada, como los descuentos, el bot dice «por ahora no tenemos». Si la app no guarda el dato, como el parqueadero, lo dice y ofrece hablar con una persona (decisión del usuario, 2027-01-01).
- Leer los últimos mensajes del chat (hasta 6, de los últimos 30 minutos) para entender preguntas como «¿desde qué edad lo realizan?».
- Un tono cálido y una bienvenida: Claude escribe el mensaje con sus palabras y Laravel lo revisa antes de enviarlo. Cada cifra debe salir de los datos de la app, no puede llevar enlaces ni decir que hay descuentos. Si no pasa la revisión, se envía el texto fijo.
- En el panel, el texto de ayuda de la descripción del servicio explica que el bot la usa para responder.
- Dos modos por chat, automático y manual, para clientes con o sin cuenta en la app.
- Pasar un chat a manual cuando el cliente pide hablar con alguien o cuando el equipo escribe desde WhatsApp Business. La pausa se aplica solo a ese chat.
- Descartar la respuesta automática que estaba en preparación cuando el chat pasa a manual.
- Reactivar el bot con el mensaje de cierre acordado, enviado por el equipo en ese mismo chat.
- Un límite mensual de gasto de IA, revisado antes de llamar a Claude, con una respuesta breve cuando se alcanza.
- Mientras dure el piloto, el bot solo contesta a los números de prueba de `WHATSAPP_TEST_RECIPIENT`, hasta 5.

**No incluye**
- Agendar citas dentro del chat y los recordatorios de las citas. Pasan al RQ-09, que los hace otro agente (decisión del usuario, 2026-12-31). El enlace de reserva volvió al RQ-08 el 2027-01-01.
- Códigos de verificación o reservas por teléfono.
- Abrir el bot a todos los números. Se hace al pasar a producción, con el número real del salón.
  - **Pendiente antes de abrirlo:** un límite de mensajes por número (por ejemplo, por minuto). Sin ese límite, una sola persona que envíe cientos de mensajes seguidos puede agotar el gasto mensual de IA, y desde ese momento todos los clientes reciben el aviso de límite alcanzado hasta el mes siguiente. En el piloto no pasa, porque solo contestan los números de prueba (revisado el 2026-12-31).

## 3. Cómo funciona
1. Meta avisa al webhook de Laravel cada mensaje que llega al número del salón. Laravel comprueba la firma de Meta.
2. `HandleWhatsAppEvent` revisa que el mensaje sea de la línea del salón y de un número de prueba. Los demás números se ignoran sin guardar nada.
3. `ReplyToPilotMessage` guarda el mensaje en el chat, deja una respuesta pendiente y la pone en la cola `whatsapp`.
4. El servicio `whatsapp-worker` de Railway toma la respuesta. `ReserveAiBudget` revisa el presupuesto, `ChatHistory` junta los mensajes anteriores del chat, `GenerateWhatsAppReply` le pregunta a Claude Haiku 5.5 y Claude pide los datos con las herramientas de `RunBotTool`. Laravel valida y ejecuta cada consulta.
5. `SendPilotReply` envía la respuesta por la API de Meta: como texto o con un botón: «Reservar» si incluye el enlace de reserva, o «Cómo llegar» si incluye la ubicación. Solo cabe un botón: si van los dos, gana «Reservar» y el enlace de Google Maps va dentro del texto.
6. Cuando el equipo escribe desde WhatsApp Business, Meta lo avisa (`smb_message_echoes`). `RecordStaffMessage` pasa el chat a manual y descarta la respuesta pendiente. Si el mensaje es el de cierre, el chat vuelve a automático.
7. Si el cliente pide hablar con una persona, `HandOffToStaff` pasa el chat a manual, descarta la respuesta pendiente y le envía el aviso «Listo, una persona del equipo te va a responder por este chat en cuanto pueda.». Las frases comunes las reconoce Laravel antes de llamar a Claude; otras formas de decirlo las reconoce Claude con la palabra `HANDOFF`. El cambio de modo lo hace `SwitchConversationMode`, el mismo que usa el mensaje del equipo.

## 4. Casos de uso
- Una mamá pregunta «¿cuánto vale el corte de niño?» y recibe el precio vigente del catálogo.
- Otra pregunta «¿abren hoy?» y recibe el horario de hoy en Bogotá.
- Una mamá escribe «quiero reservar un corte de flequillo» y recibe el precio con el botón «Reservar», que abre la reserva con ese servicio elegido.
- Una mamá escribe «quiero hablar con alguien». El bot deja de contestar en ese chat y el equipo la atiende.
- Mientras el equipo atiende ese chat, otra mamá pregunta un precio en otro chat y el bot le contesta.
- El equipo termina y envía el mensaje de cierre. El siguiente mensaje de esa mamá lo contesta el bot.

## 5. Casos reales y validaciones
- Si `WHATSAPP_TEST_RECIPIENT` está vacía, tiene un número inválido o más de 5, el webhook responde 503 y Meta reintenta.
- Un número que no está en la lista se ignora sin guardar el mensaje.
- Si Meta reenvía el mismo mensaje, no se responde dos veces.
- Un aviso del equipo más viejo que el último cambio de modo no cambia el chat.
- Al llegar al límite de gasto, Laravel no llama a Claude y envía la respuesta configurada.
- Las frases comunes para hablar con una persona funcionan sin Claude, aunque se haya acabado el gasto del mes.
- Se buscan frases completas: «¿tienen asesoría?» no pasa el chat a manual.
- Si el chat ya está en manual y el cliente vuelve a pedir una persona, el bot no repite el aviso.
- El aviso es lo único que el bot envía en un chat manual. Si Meta falla, el reintento también lo envía; si el equipo ya escribió o el chat volvió al bot, se descarta.
- Si el nombre coincide exacto con un servicio, el precio sale solo de ese («corte de flequillo» no trae el de bebé).
- Si varios servicios coinciden, se listan con su precio, hasta 5. Con 5 se agrega «Si no está el que buscas, dime su nombre.».
- Si no encuentra el servicio, muestra las categorías para que el cliente elija.
- Claude recibe como contexto hasta 6 mensajes del mismo chat, de los últimos 30 minutos. Las respuestas del bot que no se enviaron no entran.
- Si el cliente escribe el nombre completo de un servicio y Claude busca solo una parte, se usa el nombre completo («información del primer corte» no trae todos los cortes). Si el mensaje nombra dos servicios, se muestra la lista.
- Cuando la pregunta es sobre un solo servicio, Claude escribe la respuesta con el precio, la duración y la descripción del catálogo. Laravel la revisa antes de enviarla: no puede tener enlaces, más de 600 caracteres, cifras que no estén en el catálogo ni descuentos o algo «gratis» sin negarlo. Si no pasa, se envía «<servicio> cuesta <precio>.» con la descripción.
- Si el cliente pide un dato que la app no tiene (parqueadero, formas de pago, una edad que la descripción no dice), el bot responde que no lo tiene y cómo hablar con una persona. Nunca lo inventa.

## 6. Opciones: cuál elegimos y por qué
- **Varios números de prueba:** usar la misma variable `WHATSAPP_TEST_RECIPIENT`, con los números separados por comas. Un solo número sigue funcionando igual, así que Railway no necesita cambios para seguir como hoy. El límite de 5 es el mismo que pone Meta al número de prueba.
- **Ubicación:** el botón «Cómo llegar» de Meta, en lugar del pin de ubicación de WhatsApp. Es igual al ejemplo que mostró el usuario y llega en un solo mensaje aunque la pregunta incluya otro dato; con el pin llegarían dos. El enlace se guarda con la respuesta (campo `button_url`, diagrama aprobado el 2026-12-31) para que un reintento no pierda el botón. Si el texto pasa de 1024 caracteres, el límite de Meta, el enlace va dentro del texto.
- **Categorías:** en cada mensaje Laravel le pasa a Claude la lista de categorías visibles, y Claude solo puede pedir una de esa lista. Así entiende «ninas» sin tilde o «los niños» sin búsquedas de texto, y Laravel rechaza cualquier otra. Las listas las escribe Laravel con los nombres y precios del catálogo, en el orden de la web, hasta 10 servicios por categoría (aprobado el 2026-12-31).
- **Reservar:** el botón «Reservar» de Meta, igual que «Cómo llegar». Laravel arma el enlace con la dirección de la web (`FRONTEND_URL`) y el servicio del catálogo (`/book?service=<slug>`), que la página de reservas ya sabe abrir con el servicio elegido. Si el nombre coincide exacto con un servicio, se usa ese; si hay varios parecidos, se muestran con su precio y el botón abre la página de reservas general, porque el bot solo lee el último mensaje. Cada respuesta guarda el texto de su botón (campo `button_label`, diagrama aprobado el 2027-01-01) para que un reintento salga igual. Si la dirección de la web no empieza por `https://`, no se envía el botón.
- **Hablar con una persona:** las frases comunes («hablar con alguien», «con una persona», «con un asesor», «atención humana») en Laravel, para que no gasten IA, y la palabra `HANDOFF` de Claude para el resto. El aviso se marca en su respuesta (campo `is_handoff`, diagrama aprobado el 2027-01-01) para que salga aunque el chat ya esté en manual. Para las pruebas, el comando `php artisan whatsapp:resume <número>` devuelve al bot un chat de la lista de prueba, porque el número de prueba de Meta no puede enviar el mensaje de cierre (aprobado el 2027-01-01).
- **Aclaraciones (paso 7):** se probaron 16 frases reales con Claude y el catálogo de testting (2027-01-01). Con los ajustes, «el corte» lista los cortes con su precio, «corte de niño» muestra la categoría Niños, una cita con día u hora envía el botón «Reservar», y las preguntas que el bot no cubre (parqueadero, duración de un servicio) reciben la ayuda general, que ahora menciona las reservas y cómo hablar con una persona. En ese paso el bot lee solo el último mensaje. El paso 9 agrega los mensajes anteriores y el paso 10, la duración y la descripción (decisión del usuario, 2027-01-01).
- **Nombre completo (paso 8):** en la prueba del usuario, «Quiero información del primer corte» trajo todos los cortes, porque Claude buscó solo «corte». Ahora las instrucciones piden el nombre completo y entender palabras mal escritas («uvicasion», «orarios»), y Laravel, si el mensaje trae el nombre completo de un servicio que contiene lo buscado, usa ese nombre. Se probaron 23 frases reales con Claude el 2027-01-01, todas con la respuesta esperada.
- **Mensajes anteriores (paso 9):** Laravel pasa a Claude los mensajes del cliente, del bot y del equipo como contexto dentro del mensaje del cliente, no como respuestas que Claude ya dio. En la primera prueba, Claude imitaba esas respuestas y contestaba con sus palabras, y Laravel las descartaba; así sigue respondiendo con consultas y palabras clave, y Laravel sigue escribiendo la respuesta. Se probaron 7 conversaciones reales el 2027-01-01: «sí, quiero reservarlo» abre la reserva con el servicio ya elegido, «el segundo» y «¿y la de boxeadora?» dan el precio, y «ok» recibe «¡Con gusto!».
- **Bienvenida (adelantada del paso 11, 2027-01-01):** cuando el mensaje es solo un saludo, Claude responde `GREETING` y Laravel envía una bienvenida fija con «buenos días», «buenas tardes» o «buenas noches» según la hora de Bogotá (antes de las 12 m., antes de las 6 p. m. o después). Si el cliente saluda y pregunta, el bot responde la pregunta. Si solo agradece o se despide («gracias», «chao»), Claude responde `THANKS` y Laravel envía «¡Con gusto! 😊 Si necesitas algo más, aquí estoy.». El saludo dentro de las demás respuestas llega con el paso 11.
- **Respuestas con la verdad de la app (pasos 10 y 11, 2027-01-01):** Claude escribe con sus palabras solo las respuestas sobre un servicio, con el precio, la duración y la descripción del catálogo, y Laravel revisa cada cifra antes de enviarla. El teléfono y las redes, «quiénes son», los descuentos, «¿es con cita?» y «ese dato no lo tengo» son textos fijos de Laravel con los datos del panel, porque ahí no hay nada que redactar. La ubicación y el horario siguen igual. Kortesitos Kids no tiene descuentos en la app, así que el bot responde que no los hay (pedido del usuario). Se probaron 28 preguntas reales con Claude y los datos de testting el 2027-01-01 (unos USD 0,015), incluidos intentos de inventar precios y descuentos: ninguno pasó.
- **Aviso al equipo:** cuando un chat pasa a manual, el equipo se entera por la notificación de WhatsApp Business: con la coexistencia, la app refleja todos los mensajes, y en la lista de chats el último mensaje es el aviso del bot. El aviso propio de la app («Un cliente pidió hablar con una persona») se propone para el RQ-20, Notificaciones push (decisión del usuario, 2027-01-01).

## 7. Organización en `backend/`
- `config/services.php`: lee la lista de números de prueba.
- `app/Actions/WhatsApp/`: `HandleWhatsAppEvent`, `ReplyToPilotMessage`, `RecordStaffMessage`, `HandOffToStaff`, `SwitchConversationMode`, `ResolveConversation`, `ChatHistory`, `GenerateWhatsAppReply`, `BotPrompt` (las instrucciones de Claude), `BotReplies` (los textos fijos), `CheckBotAnswer` (revisa lo que escribe Claude), `RunBotTool`, `BusinessHours`, `ReserveAiBudget` y `SendPilotReply`.
- `app/Jobs/ReplyToWhatsAppMessage.php`: prepara y envía la respuesta en la cola `whatsapp`.
- `database/migrations/2026_12_31_220612_add_button_url_to_whatsapp_messages_table.php`, `database/migrations/2027_01_01_035005_add_button_label_to_whatsapp_messages_table.php` y `app/Models/WhatsAppMessage.php`: el enlace y el texto del botón de cada respuesta.
- `database/migrations/2027_01_01_230746_add_is_handoff_to_whatsapp_messages_table.php`: marca el aviso de que una persona del equipo va a atender.
- `app/Console/Commands/ResumeWhatsAppChat.php`: el comando `whatsapp:resume`.
- `app/Integrations/Anthropic/ClaudeClient.php` y `app/Integrations/WhatsApp/WhatsAppClient.php`: conexión con Claude y con Meta.
- `tests/Feature/Api/Webhooks/`: `WhatsAppWebhookTest`, `WhatsAppStaffWebhookTest`, `WhatsAppClaudePriceTest`, `WhatsAppTestRecipientsTest`, `WhatsAppLocationButtonTest`, `WhatsAppCategoryTest`, `WhatsAppBookingButtonTest`, `WhatsAppHandoffTest`, `WhatsAppClarifyTest`, `WhatsAppChatHistoryTest`, `WhatsAppAnswerCheckTest` y `WhatsAppServiceDetailsTest`.

## 8. Preguntas abiertas
- Quién puede ver el historial de los chats y cuánto tiempo se guarda.
- Quién hace la auditoría cruzada: Codex o el otro agente de Claude. **Por confirmar.**
- El texto del mensaje de cierre que reactiva el bot (`WHATSAPP_RESUME_MESSAGE`). **Por confirmar.**
- Quién pone el envío de la confirmación y el recordatorio de las citas por WhatsApp: este documento lo deja en el RQ-09 y la definición del RQ-09 dice que lo pone el RQ-08. **Por confirmar.**

## 9. Checklist

**Hecho por Codex (hasta el 2026-12-30)**
- [x] Piloto en testting: webhook con firma de Meta y respuesta por la API de WhatsApp
- [x] Diagrama DBML de chats y mensajes aprobado (comentario 10273 de Jira)
- [x] Precio vigente del catálogo público
- [x] Ubicación y horario, con el horario del RQ-05
- [x] Límite mensual de IA (USD 5 en testting) con su respuesta configurada
- [x] Toma de control por mensaje del equipo, descarte de la respuesta pendiente y reactivación con el mensaje de cierre, probados con eventos simulados
- [x] Servicio `whatsapp-worker` en Railway testting
- [x] Llave permanente de Meta (usuario del sistema) en testting, el 2026-12-31

**Lo que falta**
- [ ] Paso 1. Definición y checklist aprobados por el usuario
- [x] Paso 2. Varios números de prueba (hasta 5) en `WHATSAPP_TEST_RECIPIENT`, con sus pruebas
- [x] Paso 3. La ubicación llega con el botón «Cómo llegar» en lugar de un enlace
- [x] Paso 4. Responder por categoría
- [x] Paso 5. «Quiero reservar» llega con el botón «Reservar», con el servicio elegido si el cliente lo nombra
- [x] Paso 6. «Quiero hablar con alguien» pasa el chat a manual
- [x] Paso 7. Pedir aclaración cuando falta un dato o la pregunta es ambigua: probar y ajustar
- [x] Paso 8. Usar el nombre completo que escribe el cliente («información del primer corte») y entender palabras mal escritas
- [x] Paso 9. Leer los últimos mensajes del chat (hasta 6, de los últimos 30 minutos)
- [x] Paso 10. Responder con la verdad de la app: descripción y duración del servicio, datos del local y descuentos, con la regla de los tres casos
- [x] Paso 11. Tono cálido y bienvenida: Claude escribe y Laravel revisa antes de enviar. **La bienvenida fija se adelantó el 2027-01-01.**
- [x] Paso 12. Texto de ayuda de la descripción en el editor de servicios del panel
- [ ] Paso 13. Pruebas reales en testting con dos celulares: precio cambiado en el panel, pregunta ambigua y fuera de tema, dos chats a la vez, reactivación y tope de gasto de prueba (`AI_MONTHLY_BUDGET_USD` bajo por un momento)
- [ ] Paso 14. Toma de control real desde WhatsApp Business, con un número que permita usar la app y la API a la vez

**Cierre**
- [ ] Pasar el arreglo de horarios de Codex (8c23c45, rama `RQ-08-whatsapp-hours`) a esta rama, después de que el RQ-05 entre a `main`
- [ ] Decidir quién ve el historial y cuánto se guarda
- [ ] Jira: anotar que el recordatorio pasa al RQ-09 y que el enlace de reserva queda en el RQ-08, y subir el diagrama con `button_url`, `button_label` e `is_handoff`
- [ ] Verificación mínima (AGENTS.md): `php -l`, `php artisan test`, Pint y curl
- [ ] Auditoría cruzada
- [ ] Probado en testting por el usuario
- [ ] Ticket en «En revisión»
