# Documentación de Claudio

Esta carpeta explica **qué es Claudio, cómo funciona y dónde tocar cada cosa**.
Está pensada para leerse en orden si eres nuevo, y como consulta si ya lo conoces.

## Qué es Claudio, en tres frases

Claudio es una aplicación web de chat con inteligencia artificial.
Cada persona tiene su cuenta, sus conversaciones privadas y puede contarle al asistente cómo
quiere que le hable.
El asistente usa los modelos Gemini, responde mientras escribe y además puede consultar el clima.

## Por dónde empezar según quién eres

| Eres…                           | Lee en este orden                                                                                                                         |
| ------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| **Algo nuevo en el equipo**     | [01 → Primeros pasos](01-primeros-pasos.md), luego [02 → El chat](02-como-funciona-el-chat.md) y [03 → Arquitectura](03-arquitectura.md). |
| **Vas a tocar el chat o la IA** | [02 → El chat](02-como-funciona-el-chat.md) y [04 → Agentes y herramientas](04-agentes-y-herramientas.md).                                |
| **Vas a añadir pantallas**      | [03 → Arquitectura](03-arquitectura.md) y [05 → Glosario](05-glosario.md).                                                                |
| **Buscas una respuesta rápida** | [06 → Preguntas frecuentes](06-preguntas-frecuentes.md).                                                                                  |

## Los documentos

| Documento                                                   | Qué responde                                                                   |
| ----------------------------------------------------------- | ------------------------------------------------------------------------------ |
| [01 → Primeros pasos](01-primeros-pasos.md)                 | ¿Cómo lo levanto? ¿Qué variables necesito? ¿Qué hago si algo falla?            |
| [02 → Cómo funciona el chat](02-como-funciona-el-chat.md)   | ¿Qué le pasa a un mensaje desde que lo escribo hasta que aparece la respuesta? |
| [03 → Arquitectura](03-arquitectura.md)                     | ¿Qué hay en cada carpeta? ¿Qué es nuestro y qué viene de la plantilla?         |
| [04 → Agentes y herramientas](04-agentes-y-herramientas.md) | ¿Cómo cambio las instrucciones de Claudio? ¿Cómo le doy una capacidad nueva?   |
| [05 → Glosario](05-glosario.md)                             | ¿Qué significa "agente", "streaming" o "modo Smart" aquí?                      |
| [06 → Preguntas frecuentes](06-preguntas-frecuentes.md)     | Dudas reales con respuestas cortas.                                            |

## El mapa completo en una imagen

```
Navegador                          Servidor (Laravel)                     Externo
────────────────────────────────────────────────────────────────────────────────────
chat.tsx (useChat)
   │ POST /chat/stream
   ▼
ChatController@stream
   ├─ límite: 10 mensajes/minuto y 100/día por usuario
   ├─ busca o crea la conversación (StartConversation)
   ├─ elige Fast o Smart → Assistant ──────► Gemini principal
   │                          │                  └─ si falla: Gemini de respaldo
   │                          └─ herramientas ──► Weather → Open-Meteo
   ├─ al terminar: encola GenerateConversationTitle ──► cola → TitleWriter ──► Gemini (barato)
   └─ responde en trocitos (streaming)
   ▼
chat.tsx pinta la respuesta y refresca la barra lateral
```

## Aviso

El código se parece a una plantilla de Laravel al principio: hay piezas que **vinieron con
la plantilla** y no forman parte del producto. El documento
[03 → Arquitectura](03-arquitectura.md) separa lo nuestro de lo heredado.
