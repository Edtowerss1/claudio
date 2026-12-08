# 02 → Cómo funciona el chat

## La idea en una frase

Un mensaje entra por `POST /chat/stream`, el asistente lo responde **en trocitos** que el
navegador pinta según llegan, y la conversación queda guardada con un título que pone otro
modelo más barato.

## El recorrido de un mensaje, paso a paso

### 1. El navegador ya tiene un identificador

Al abrir `/chat`, el servidor genera un **UUID** y lo manda a la página
(`ChatController@index`). Ese UUID será el id de la conversación. Aún no existe nada en la
base de datos.

### 2. Envías el mensaje

`resources/js/pages/chat.tsx` usa `useChat` (Vercel AI SDK) y hace `POST /chat/stream` con:

| Campo      | Para qué                                                                                     |
| ---------- | -------------------------------------------------------------------------------------------- |
| `id`       | El UUID de la conversación.                                                                  |
| `messages` | El historial completo tal como lo ve el navegador.                                           |
| `smart`    | `true` para el modo Smart.                                                                   |
| `trigger`  | Enviado con Start: `false` en el flujo normal, `"regenerate-message"` al pulsar "Try again". |

La primera vez, la página cambia la URL a `/chat/{id}` sin recargar.

### 3. El servidor valida los límites

Antes de llegar al controlador, el middleware `throttle:chat` cuenta los mensajes:

- **10 por minuto** y **100 por día**, por usuario.
- Si te pasas, recibes un `429` con un mensaje amable que la pantalla muestra tal cual.

Ese límite existe porque cada respuesta cuesta dinero en la API de Gemini.

### 4. Se busca o se crea la conversación

`App\Actions\Chat\StartConversation` hace dos cosas:

1. Si el `id` ya existe, comprueba que sea **tu** conversación. Si es de otra persona, responde `403`.
2. Si no existe, la crea con tu primer mensaje como título provisional.

### 5. Se elige el modo

`App\Ai\Agents\Assistant` recibe `isSmartest`:

| Modo                   | Modelo que usa          |
| ---------------------- | ----------------------- |
| **Fast** (por defecto) | `GEMINI_MODEL`          |
| **Smart**              | `GEMINI_SMARTEST_MODEL` |

Si el proveedor principal falla, el paquete pasa al proveedor **`gemini-backup`**.
Las instrucciones del asistente son tres reglas fijas, más lo que la persona haya escrito en
**Settings → Personalization**.

### 6. La respuesta se transmite mientras se genera

El paquete `laravel/ai` envía la respuesta con el **protocolo Vercel AI Data**, que `useChat`
entiende de forma nativa. Por eso el texto aparece palabra por palabra y, si hay herramientas,
ves una etiqueta como "Checked the weather in Arusha".

### 7. Al terminar, se encola el título

Solo el **primer** mensaje de un chat nuevo pone en marcha el título. Cuando la respuesta
termina de transmitirse, `ChatController@stream` encola
`App\Jobs\GenerateConversationTitle`; el proceso **Cola** (lo arranca `composer dev`, o el
contenedor `worker` con Docker) llama a `TitleWriter` (el modelo más barato), escribe un título
de 4 a 6 palabras y lo guarda. El chat no espera a ese trabajo: la respuesta ya se está
pintando.

Si el trabajo falla, se queda el título provisional (el primer mensaje). El título final nunca
pasa de 100 caracteres y la cola no pisa un título que hayas cambiado a mano.

### 8. La barra lateral se refresca

Cuando `useChat` termina sin error, React pide de nuevo solo la lista de conversaciones.
Así el chat nuevo aparece a la izquierda, en orden de "lo más reciente primero".

## ¿Qué pasa cuando algo sale mal?

| Situación                          | Qué ves                                                                |
| ---------------------------------- | ---------------------------------------------------------------------- |
| Gemini está caído o no responde    | Se intenta el proveedor de respaldo.                                   |
| Los dos fallan                     | Un aviso rojo con "Try again".                                         |
| Te pasas del límite                | "You have sent a lot of messages. Take a short break, then try again." |
| Sin conexión                       | "Check your connection, then try again."                               |
| Pulsas **Stop**                    | La respuesta se corta y queda lo que llegó.                            |
| Pulsas **Try again**               | La última respuesta se **borra** en el servidor y se genera otra.      |
| La conversación es de otra persona | `404` al abrirla, `403` al intentar continuarla.                       |

## Los archivos adjuntos

Puedes adjuntar hasta **5 archivos** por mensaje, de tipo **JPG, PNG, GIF, WebP o PDF**, de
**5 MB** como máximo cada uno. El navegador los comprueba en
`resources/js/components/chat/composer.tsx` para dar un aviso inmediato; el servidor vuelve a
validar tipo, tamaño y contenido en `ChatController@stream`.

> El contenido del archivo viaja al modelo **dentro del historial del navegador**. En cada
> respuesta se reenvía todo el historial, archivos incluidos. Por eso conviene usar archivos
> pequeños y no llenar un chat largo de imágenes.

## Dónde tocar cada cosa

| Quiero…                                 | Archivo                                                                    |
| --------------------------------------- | -------------------------------------------------------------------------- |
| Cambiar el tono o las reglas de Claudio | `app/Ai/Agents/Assistant.php`                                              |
| Cambiar la forma del título automático  | `app/Jobs/GenerateConversationTitle.php` y `app/Ai/Agents/TitleWriter.php` |
| Darle una capacidad nueva               | `app/Ai/Tools/` y `Assistant::tools()`                                     |
| Cambiar el límite de mensajes           | `app/Providers/AppServiceProvider.php`                                     |
| Cambiar los modelos                     | `.env`                                                                     |
| Cambiar la pantalla del chat            | `resources/js/pages/chat.tsx` y `resources/js/components/chat/`            |
| Cambiar cómo se guarda una conversación | `app/Models/Conversation.php`                                              |

## Las tablas que importan

| Tabla                         | Qué guarda                                            |
| ----------------------------- | ----------------------------------------------------- |
| `users`                       | Cuentas, con `instructions` (la personalización).     |
| `agent_conversations`         | Una fila por chat: `id`, `title` y a quién pertenece. |
| `agent_conversation_messages` | Una fila por mensaje (de la persona o de Claudio).    |

Las dos tablas `agent_*` las define el paquete `laravel/ai`. `App\Models\Conversation` solo
añade dos reglas:

- **Borrar un chat borra sus mensajes** (nunca quedan huérfanos).
- **`keepMessages()`** recorta el historial, y es lo que usa "Try again".
