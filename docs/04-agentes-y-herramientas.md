# 04 → Agentes y herramientas

## Los dos conceptos

- **Agente**: un "personaje" con instrucciones claras. Claudio tiene dos: el asistente
  (`Assistant`) y el que pone títulos (`TitleWriter`).
- **Herramienta**: una capacidad extra que el agente puede pedir cuando la necesita. Hoy
  hay una: consultar el clima (`Weather`).

Un agente es una clase PHP. No hay base de datos de agentes ni panel de administración: se
cambia editando el archivo.

## Las instrucciones de Claudio

Las instrucciones son el "manual de personalidad". Están en `app/Ai/Agents/Assistant.php`:

```php
$rules = <<<'TEXT'
You are Claudio, a friendly and clear assistant.
Give direct answers first, then details if they help.
Use Markdown: short paragraphs, lists, and code blocks with a language.
TEXT;
```

Además, si la persona escribió algo en **Settings → Personalization**, se añade al final:

```
What the user told you about themselves:
<lo que escribió la persona>
```

Cambiar el tono es tan simple como editar esas líneas. Si cambias el nombre, ejecuta las
pruebas: hay una que comprueba que el asistente se llame Claudio.

## Los modelos

| Modo     | Variable                | Uso                               |
| -------- | ----------------------- | --------------------------------- |
| Fast     | `GEMINI_MODEL`          | Respuestas normales, más baratas. |
| Smart    | `GEMINI_SMARTEST_MODEL` | Respuestas más elaboradas.        |
| Respaldo | `GEMINI_BACKUP_MODEL`   | Solo si Gemini principal falla.   |

> Los dos primeros **deben ser distintos**. Si son iguales, el botón "Smart" no hace nada
> distinto y hay una prueba que lo detecta.

El atributo `#[Provider(['gemini', 'gemini-backup'])]` le dice al asistente qué proveedores
intentar y en qué orden. El `#[Timeout(30)]` corta una respuesta que tarde más de 30 segundos.

## Añadir una herramienta nueva

Una herramienta es una clase que implementa `Laravel\Ai\Contracts\Tool`. Mira
`app/Ai/Tools/Weather.php` como ejemplo. Tiene tres partes:

1. **`description()`**: una frase que el modelo lee para decidir cuándo usarla.
2. **`schema()`**: qué datos acepta (por ejemplo, `city`).
3. **`handle()`**: qué hace y qué devuelve (normalmente texto o JSON).

Después, regístrala en `Assistant::tools()`:

```php
public function tools(): iterable
{
    return [new Weather, new MiHerramienta];
}
```

Y pruébala sin llamar a internet de verdad, con `Http::fake()`:

```php
Http::fake(['mi-api.com/*' => Http::response(['ok' => true])]);

expect((new MiHerramienta)->handle(new Request([...])))->toContain('ok');
```

Tienes un ejemplo completo en `tests/Feature/WeatherToolTest.php`.

## Añadir un agente nuevo

Si necesitas otro "personaje" (por ejemplo, un traductor), crea una clase como
`TitleWriter`: instrucciones cortas y el atributo que corresponda. Para llamarlo:

```php
$respuesta = (new MiAgente)->prompt('texto de entrada');
$respuesta->text; // la respuesta del modelo
```

Si el agente debe mantener una conversación guardada, añade el trait
`RemembersConversations` (lo usa `Assistant.php`). Después puedes continuar un chat existente:

```php
(new MiAgente)->continue($conversationId, as: $user)->prompt('sigue...');
```

## Elegir el modelo

| Quiero…                             | Cómo                                                                           |
| ----------------------------------- | ------------------------------------------------------------------------------ |
| El más barato para una tarea simple | Atributo `#[UseCheapestModel]` (lo usa `TitleWriter`).                         |
| El más potente                      | Pasar el modelo más "inteligente" del proveedor.                               |
| Un modelo concreto                  | `config('ai.providers.gemini.models.text.default')` o una variable de entorno. |

## El flujo de una herramienta, en corto

1. El usuario pregunta algo que requiere datos ("¿qué tiempo hace en Lima?").
2. El modelo pide usar la herramienta `Weather` con `{ city: "Lima" }`.
3. Claudio ejecuta `handle()` y le devuelve el resultado.
4. El modelo usa ese resultado para responder.

En la pantalla aparece una pequeña etiqueta ("Checked the weather in Lima") para que la
persona vea que se usó una herramienta.
