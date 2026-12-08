# Claudio

Chat con IA que se siente como una app de verdad: cuentas, historial privado y un asistente que
te conoce.

## ¿Qué hace?

- Responde cualquier pregunta en Markdown, mientras escribe (streaming).
- Guarda tus conversaciones. Solo tú las ves.
- Dos modos: **Fast** (rápido y económico) y **Smart** (más potente).
- Consulta el clima real gracias a una herramienta de Open-Meteo.
- Recuerda lo que le cuentes sobre ti, si escribes tus instrucciones en
  **Settings → Personalization**.

## Empezar en tres pasos

```bash
# 1. Instala dependencias, crea el .env, genera la clave y migra la base de datos
composer setup

# 2. Rellena tu clave de Gemini en .env (es la única credencial que hace falta)
GEMINI_API_KEY=tu-clave

# 3. Levanta todo: servidor, Vite, cola de trabajos y logs
composer dev
```

Abre <http://localhost:8000> y entra con la cuenta de prueba:

| Email              | Contraseña            |
| ------------------ | --------------------- |
| `test@example.com` | `Claudio-Local-2026!` |

> Esa cuenta solo existe si cargaste los datos de ejemplo: `php artisan db:seed`.
> No la uses nunca fuera de tu equipo.

> ¿Prefieres Docker? Hay `Dockerfile` y `compose.yaml`; las instrucciones están en
> [docs/01 → Primeros pasos](docs/01-primeros-pasos.md#con-docker-opcional).

## ¿Cómo funciona?

- **Guía rápida y conceptos:** [docs/README.md](docs/README.md)
- **Instalación y problemas típicos:** [docs/01-primeros-pasos.md](docs/01-primeros-pasos.md)
- **Qué le pasa a un mensaje, paso a paso:** [docs/02-como-funciona-el-chat.md](docs/02-como-funciona-el-chat.md)

## Comandos que más usarás

| Comando             | Para qué                                                    |
| ------------------- | ----------------------------------------------------------- |
| `composer dev`      | Todo en uno para desarrollo.                                |
| `composer test`     | Formato, análisis estático y pruebas.                       |
| `composer ci:check` | Lo mismo que ejecuta GitHub en cada push.                   |
| `npm run build`     | Compila el frontend. Necesario antes de subir a producción. |

## ¿Dónde está cada cosa?

| Quiero…                       | Mira en                                                         |
| ----------------------------- | --------------------------------------------------------------- |
| Cambiar cómo responde Claudio | `app/Ai/Agents/Assistant.php`                                   |
| Añadir una herramienta nueva  | `app/Ai/Tools/` y `Assistant::tools()`                          |
| Cambiar los modelos de IA     | `.env` (`GEMINI_MODEL`, `GEMINI_SMARTEST_MODEL`)                |
| Tocar la pantalla del chat    | `resources/js/pages/chat.tsx` y `resources/js/components/chat/` |
| Añadir una ruta o una página  | `routes/web.php` y `resources/js/pages/`                        |

## Licencia

MIT.
