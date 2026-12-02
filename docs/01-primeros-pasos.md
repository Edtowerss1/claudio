# 01 → Primeros pasos

## Lo que necesitas instalado

| Herramienta                | Versión        | Cómo comprobarlo                     |
| -------------------------- | -------------- | ------------------------------------ |
| PHP                        | 8.3 o superior | `php -v`                             |
| Composer                   | 2.x            | `composer -V`                        |
| Node.js                    | 22 o superior  | `node -v`                            |
| Una clave de Google Gemini | —              | <https://aistudio.google.com/apikey> |

La base de datos por defecto es **SQLite**: no hay que instalar nada más, el archivo
`database/database.sqlite` se crea solo.

## Instalación, paso a paso

```bash
# 1. Dependencias, .env, clave de la app y migraciones
composer setup

# 2. Abre .env y pon tu clave. Es la única credencial obligatoria.
GEMINI_API_KEY=tu-clave

# 3. (Opcional) carga la cuenta de prueba
php artisan db:seed

# 4. Arranca todo
composer dev
```

`composer dev` levanta cuatro procesos a la vez:

| Proceso       | Qué hace                                               |
| ------------- | ------------------------------------------------------ |
| Servidor      | Sirve la app en <http://localhost:8000>.               |
| Vite          | Recompila el frontend al guardar cambios (hot reload). |
| Cola          | Ejecuta trabajos en segundo plano.                     |
| Logs (`pail`) | Muestra los logs de Laravel en la terminal, en vivo.   |

## Entrar por primera vez

- Si cargaste los datos de ejemplo: **`test@example.com` / `Claudio-Local-2026!`**.
- Si no, pulsa "Register" y crea tu cuenta. Tendrás que **verificar tu email**: en desarrollo,
  el email no se envía, se escribe en `storage/logs/laravel.log`. Busca el enlace
  "/email/verify" y ábrelo.

> Esa contraseña de demostración es pública porque está en el repositorio. La cuenta solo es
> para desarrollo local: nunca cargues estos datos de ejemplo en un servidor público.

## Variables de entorno importantes

| Variable                | Obligatoria | Para qué                                                  |
| ----------------------- | ----------- | --------------------------------------------------------- |
| `APP_NAME`              | No          | Nombre de la app. Ya vale `Claudio`.                      |
| `APP_URL`               | Sí          | Dirección pública. En local `http://localhost:8000`.      |
| `DB_CONNECTION`         | No          | `sqlite` por defecto. También sirve MySQL o Postgres.     |
| `GEMINI_API_KEY`        | **Sí**      | Sin ella, Claudio responde con error.                     |
| `GEMINI_MODEL`          | No          | Modelo del modo **Fast**.                                 |
| `GEMINI_SMARTEST_MODEL` | No          | Modelo del modo **Smart**. Debe ser distinto del de Fast. |
| `MAIL_MAILER`           | No          | En local es `log`: los emails van al archivo de logs.     |

El registro completo, con comentarios, está en `.env.example`.

## Comandos del día a día

| Comando                            | Qué hace                                                                           |
| ---------------------------------- | ---------------------------------------------------------------------------------- |
| `composer dev`                     | Todo en uno para desarrollar.                                                      |
| `composer test`                    | Formato + análisis estático + pruebas. Es lo que debes poder pasar antes de subir. |
| `npm run build`                    | Compila el frontend. Obligatorio antes de desplegar sin Vite.                      |
| `npm run check`                    | Revisa formato y lint del frontend.                                                |
| `php artisan migrate:fresh --seed` | Borra la base de datos y la vuelve a crear con datos de ejemplo.                   |

## Problemas típicos

| Síntoma                           | Causa habitual                                                 | Solución                                                    |
| --------------------------------- | -------------------------------------------------------------- | ----------------------------------------------------------- |
| "Vite manifest not found"         | No has compilado, o no está Vite corriendo.                    | `npm run build`, o usa `composer dev`.                      |
| Gemini devuelve error 401 o 403   | Falta `GEMINI_API_KEY` o es incorrecta.                        | Revisa el `.env` y ejecuta `php artisan config:clear`.      |
| La página se queda en blanco      | Error de JavaScript.                                           | Mira la consola del navegador y `storage/logs/laravel.log`. |
| Los emails no llegan              | En local `MAIL_MAILER=log`.                                    | Busca el enlace en `storage/logs/laravel.log`.              |
| "No application encryption key"   | Falta `APP_KEY`.                                               | `php artisan key:generate`.                                 |
| Los chats no aparecen en la barra | No has iniciado sesión o no has enviado aún el primer mensaje. | Los chats solo se guardan al enviar el primer mensaje.      |

## Cómo desplegar (resumen)

1. `composer install --no-dev --optimize-autoloader`
2. `APP_ENV=production`, `APP_DEBUG=false`, `GEMINI_API_KEY=...` en el `.env` del servidor.
3. `php artisan migrate --force`
4. `npm ci && npm run build`
5. `php artisan optimize`

En producción la aplicación además **bloquea comandos destructivos** (como `migrate:fresh`)
y exige contraseñas fuertes. Esa es la misma regla que en tu equipo: no hay sorpresas al
desplegar.
