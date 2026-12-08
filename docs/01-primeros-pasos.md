# 01 → Primeros pasos

## Lo que necesitas instalado

| Herramienta                | Versión        | Cómo comprobarlo                     |
| -------------------------- | -------------- | ------------------------------------ |
| PHP                        | 8.3 o superior | `php -v`                             |
| Composer                   | 2.x            | `composer -V`                        |
| Node.js                    | 22 o superior  | `node -v`                            |
| Una clave de Google Gemini | —              | <https://aistudio.google.com/apikey> |

> El servidor es **Octane + FrankenPHP**. La primera vez que arranques `composer dev`, Octane
> descarga el binario `frankenphp` en la raíz del proyecto (ya está en `.gitignore`).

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

| Proceso       | Qué hace                                                         |
| ------------- | ---------------------------------------------------------------- |
| Servidor      | Sirve la app en <http://localhost:8000> con Octane + FrankenPHP. |
| Vite          | Recompila el frontend al guardar cambios (hot reload).           |
| Cola          | Ejecuta trabajos en segundo plano.                               |
| Logs (`pail`) | Muestra los logs de Laravel en la terminal, en vivo.             |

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
| `OCTANE_SERVER`         | No          | Servidor de Octane. Ya vale `frankenphp`.                 |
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

| Síntoma                                   | Causa habitual                                                 | Solución                                                    |
| ----------------------------------------- | -------------------------------------------------------------- | ----------------------------------------------------------- |
| "Vite manifest not found"                 | No has compilado, o no está Vite corriendo.                    | `npm run build`, o usa `composer dev`.                      |
| Gemini devuelve error 401 o 403           | Falta `GEMINI_API_KEY` o es incorrecta.                        | Revisa el `.env` y ejecuta `php artisan config:clear`.      |
| La página se queda en blanco              | Error de JavaScript.                                           | Mira la consola del navegador y `storage/logs/laravel.log`. |
| Los emails no llegan                      | En local `MAIL_MAILER=log`.                                    | Busca el enlace en `storage/logs/laravel.log`.              |
| "No application encryption key"           | Falta `APP_KEY`.                                               | `php artisan key:generate`.                                 |
| Los chats no aparecen en la barra         | No has iniciado sesión o no has enviado aún el primer mensaje. | Los chats solo se guardan al enviar el primer mensaje.      |
| El chat responde pero el título no cambia | La cola no está corriendo.                                     | `composer dev` o `docker compose logs worker`.              |
| `docker compose` pide `POSTGRES_PASSWORD` | Falta esa variable en `.env`.                                  | Añádela a `.env` (solo para Docker).                        |

## Con Docker (opcional)

`Dockerfile` y `compose.yaml` levantan la app con Octane/FrankenPHP, Postgres y Redis, sin
instalar PHP ni Node en tu equipo.

```bash
cp .env.example .env
# Completa APP_KEY, GEMINI_API_KEY y POSTGRES_PASSWORD en .env

docker compose up -d --build

# La primera vez, crea las tablas
docker compose exec app php artisan migrate --force
```

Entra en <http://localhost:8000>. El contenedor `worker` procesa la cola (los títulos de los
chats). Para ver qué pasa: `docker compose logs -f app worker`.

La imagen se construye con el código dentro: después de cambiar algo, vuelve a ejecutar
`docker compose up -d --build`.

### Exponer el entorno para pruebas

Para crear un Quick Tunnel temporal y ver la URL pública:

```bash
docker compose --profile tunnel up -d cloudflared
docker compose logs -f cloudflared
```

La URL `trycloudflare.com` aparece en los logs y cambia al recrear el túnel. Cualquier persona
con la URL puede llegar a la aplicación y registrarse; comparte solo datos y cuentas de prueba.
Detén la exposición sin apagar la app con:

```bash
docker compose --profile tunnel stop cloudflared
```

Quick Tunnels son para pruebas, no tienen garantía de disponibilidad y añaden la latencia de
Cloudflare y de la conexión de tu equipo. Para una URL estable o acceso restringido, usa un
Named Tunnel con Cloudflare Access. Consulta la [documentación de Quick Tunnels](https://developers.cloudflare.com/tunnel/get-started/quick-tunnels/).

## Cómo desplegar (resumen)

1. `composer install --no-dev --optimize-autoloader`
2. `APP_ENV=production`, `APP_DEBUG=false`, `GEMINI_API_KEY=...` en el `.env` del servidor.
3. `php artisan migrate --force`
4. `npm ci && npm run build`
5. `php artisan optimize`
6. Mantén dos procesos: el servidor (`php artisan octane:start --server=frankenphp
   --host=0.0.0.0 --port=8000`) y la cola (`php artisan queue:work --tries=3`).

En producción la aplicación además **bloquea comandos destructivos** (como `migrate:fresh`)
y exige contraseñas fuertes. Esa es la misma regla que en tu equipo: no hay sorpresas al
desplegar.
