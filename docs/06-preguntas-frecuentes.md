# 06 → Preguntas frecuentes

**¿Dónde cambio cómo responde Claudio?**
En `app/Ai/Agents/Assistant.php`, en la variable `$rules`. Ahí están sus tres reglas fijas.

**¿Qué es el modo Smart y cuándo usarlo?**
Es un interruptor en la pantalla del chat que usa un modelo más potente (`GEMINI_SMARTEST_MODEL`).
Úsalo para preguntas que necesitan pensar más; para todo lo demás, Fast es más rápido y barato.
Si Fast y Smart usan el mismo modelo, la aplicación no lo nota... pero las pruebas sí.

**¿Puedo cambiar de proveedor de IA (OpenAI, Claude…)?**
Sí. Hoy solo está Gemini porque es lo que usa Claudio. Para añadir otro hay que:

1. Definir su proveedor en `config/ai.php`.
2. Añadirlo en el atributo `#[Provider([...])]` de `Assistant.php`.

**¿Qué datos se guardan?**
Tu cuenta (nombre, email, contraseña cifrada), tus instrucciones y tus chats con sus mensajes.
No se guarda el contenido de los archivos más allá del historial de la conversación.

**¿Por qué no veo los chats antiguos?**
Los ves todos: la barra lateral lista cada chat desde el más reciente. Si un chat no aparece,
es porque **aún no enviaste su primer mensaje**: un chat solo existe en la base de datos cuando
recibe su primer mensaje.

**¿Por qué me dice "You have sent a lot of messages"?**
Hay un límite de 10 mensajes por minuto y 100 al día por usuario. Es para controlar el coste de
la API. Espera un minuto y vuelve a intentarlo.

**¿Por qué no puedo subir una imagen HEIC o un Word?**
Hoy solo se aceptan JPG, PNG, GIF, WebP y PDF, hasta 5 MB cada uno y 5 archivos por mensaje.
El navegador lo comprueba en `resources/js/components/chat/composer.tsx` y el servidor lo
vuelve a validar en `ChatController@stream`.

**¿Puedo borrar mi cuenta?**
Sí, desde **Settings → Profile**. Se borra la cuenta **y todos tus chats con sus mensajes**.
Los chats no se pueden ver, abrir ni borrar desde ninguna otra cuenta.

**¿Cómo pongo una contraseña más sencilla?**
No se puede, y es a propósito. La regla es la misma en tu equipo y en producción: mínimo
12 caracteres, con mayúsculas, minúsculas, números y símbolos. Así no hay sorpresas al desplegar.

**Los emails no me llegan.**
En desarrollo, los emails no se envían: se escriben en `storage/logs/laravel.log`. Busca el
enlace de verificación en ese archivo.

**Cambié una variable del `.env` y no pasa nada.**
Laravel guarda la configuración en caché. Ejecuta `php artisan config:clear` y recarga.

**¿Dónde están las pruebas del chat?**
En `tests/Feature/`: `ChatTest.php` (streaming y modos), `ConversationTest.php` (guardar,
abrir, renombrar, borrar), `StartConversationTest.php`, `RateLimitTest.php`,
`PersonalizationTest.php` y `WeatherToolTest.php`.
