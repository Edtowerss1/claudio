# 03 → Arquitectura

## Las piezas

Claudio tiene dos mitades que se hablan por Inertia:

| Mitad    | Tecnología                               | Carpeta                      |
| -------- | ---------------------------------------- | ---------------------------- |
| Servidor | Laravel 13 + PHP 8.3 o superior (Octane) | `app/`, `routes/`, `config/` |
| Pantalla | React 19 + TypeScript + Inertia          | `resources/js/`              |

Inertia es "el pegamento": tú navegas como en una app normal, pero cada página es un
componente de React que recibe datos del servidor. No hay que escribir una API para cada
pantalla.

| Pieza             | Para qué                                                                            |
| ----------------- | ----------------------------------------------------------------------------------- |
| `laravel/ai`      | Hablar con Gemini: agentes, herramientas, streaming.                                |
| `laravel/octane`  | Sirve la app con FrankenPHP (el servidor de `composer dev` y del Dockerfile).       |
| Laravel Fortify   | Registro, login, reseteo de contraseña, verificación de email.                      |
| Laravel Wayfinder | Genera `resources/js/routes/` para que el frontend llame a las rutas por su nombre. |
| Vercel AI SDK     | `useChat` en el navegador: envía mensajes y pinta la respuesta.                     |

## Mapa de carpetas

```
app/
├── Actions/
│   ├── Chat/StartConversation.php   ← encuentra o crea el chat de un mensaje
│   └── Fortify/                     ← registro y reseteo de contraseña
├── Ai/
│   ├── Agents/Assistant.php         ← "el asistente Claudio": instrucciones y herramientas
│   ├── Agents/TitleWriter.php       ← pone título a los chats nuevos
│   └── Tools/Weather.php            ← la herramienta del clima
├── Http/
│   ├── Controllers/ChatController.php
│   ├── Controllers/Settings/        ← perfil, seguridad, personalización
│   └── Middleware/                  ← modo oscuro y datos compartidos de Inertia
├── Jobs/GenerateConversationTitle.php ← pone título al chat nuevo, en la cola
├── Models/Conversation.php          ← un chat
├── Models/User.php                  ← una cuenta (incluye "instructions")
└── Providers/AppServiceProvider.php ← límites de mensajes y regla de contraseña

routes/
├── web.php                          ← la app: inicio y chat
└── settings.php                     ← ajustes de la cuenta

resources/js/
├── pages/chat.tsx                   ← la pantalla del chat
├── pages/settings/                  ← las pantallas de ajustes
├── components/chat/                 ← piezas del chat (composer, mensajes, markdown…)
├── components/ui/                   ← componentes base de shadcn/ui
├── layouts/                         ← armazón de las páginas
└── routes/ + actions/               ← generados por Wayfinder; no editar a mano

database/migrations/                 ← estructura de la base de datos
tests/Feature/                       ← pruebas (Pest)
```

## Qué es nuestro y qué viene de la plantilla

Al principio era el _starter kit_ de Laravel + React. Conviene saber qué heredamos:

| Pieza                                                                      | ¿Nuestro o plantilla?                                     |
| -------------------------------------------------------------------------- | --------------------------------------------------------- |
| Chat, agentes, herramientas, personalización                               | **Nuestro**.                                              |
| Perfil, seguridad, apariencia                                              | Plantilla, adaptada.                                      |
| `components/ui/*`, `hooks/*`, `layouts/*`                                  | Plantilla de shadcn/ui. Se modifican con cuidado.         |
| `resources/js/routes/`, `resources/js/actions/`, `resources/js/wayfinder/` | **Generados**. Nunca editar a mano.                       |
| Providers de IA en `config/ai.php`                                         | Solo `gemini` y `gemini-backup`. Los demás se quitaron.   |
| Página de bienvenida y dashboard                                           | **Se quitaron**: la app tiene una sola pantalla, el chat. |

## Cómo se protege lo de cada persona

| Regla                                     | Dónde se aplica                                                              |
| ----------------------------------------- | ---------------------------------------------------------------------------- |
| Solo se abre un chat propio               | `ChatController@show` (devuelve 404 si es ajeno).                            |
| Solo se continúa un chat propio           | `StartConversation` (devuelve 403 si es ajeno).                              |
| Solo se renombra o borra un chat propio   | `ChatController@update` y `destroy`.                                         |
| La barra lateral solo lista chats propios | `HandleInertiaRequests`.                                                     |
| Límite de mensajes                        | `RateLimiter::for('chat')` en `AppServiceProvider`.                          |
| Tipos y tamaño de adjuntos                | `ChatController@stream` (el navegador también los comprueba).                |
| Contraseñas fuertes                       | `Password::defaults()` en `AppServiceProvider`, igual en todos los entornos. |

## Las páginas y sus rutas

| Ruta web                    | Nombre                 | Pantalla                                        |
| --------------------------- | ---------------------- | ----------------------------------------------- |
| `/`                         | `home`                 | Redirige a `/chat` (y, sin sesión, a `/login`). |
| `/chat`                     | `chat.index`           | Chat nuevo.                                     |
| `/chat/{id}`                | `chat.show`            | Un chat guardado.                               |
| `/chat/stream`              | `chat.stream`          | Respuesta en streaming (POST).                  |
| `/settings/profile`         | `profile.edit`         | Perfil.                                         |
| `/settings/security`        | `security.edit`        | Contraseña.                                     |
| `/settings/personalization` | `personalization.edit` | Instrucciones para Claudio.                     |
| `/settings/appearance`      | `appearance.edit`      | Tema claro/oscuro.                              |
| `/login`, `/register`, …    | —                      | Las que aporta Fortify.                         |

Para verlas todas: `php artisan route:list`.

## La base de datos

| Tabla                         | Origen                              |
| ----------------------------- | ----------------------------------- |
| `users`                       | Plantilla + columna `instructions`. |
| `agent_conversations`         | Paquete `laravel/ai`.               |
| `agent_conversation_messages` | Paquete `laravel/ai`.               |
| `cache`, `jobs`, `sessions`   | Laravel.                            |

## Cómo se comprueba todo

| Herramienta            | Qué revisa                                                   |
| ---------------------- | ------------------------------------------------------------ |
| Pest (`tests/Feature`) | El comportamiento de verdad: login, chat, permisos, límites. |
| Pint                   | Formato del código PHP.                                      |
| PHPStan (nivel 7)      | Errores de tipos en el backend.                              |
| `vp check`             | Formato y lint del frontend.                                 |
| `tsc`                  | Tipos de TypeScript.                                         |

Todos juntos en `composer ci:check`, que es lo que corre GitHub en cada push.
