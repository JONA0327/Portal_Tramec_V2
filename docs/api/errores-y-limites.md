# Errores, códigos HTTP y límites de tasa

## Formato de respuesta

Todas las respuestas del API, exitosas o no, siguen la misma forma (heredada
de la v1 del portal, para que las integraciones existentes no se rompan):

```json
{"success": true,  "data": ..., "message": "..."}
{"success": false, "message": "..."}
```

Revisa siempre `success` antes de leer `data` — no te bases solo en el
código HTTP (ver la nota de rate limiting abajo, que es la excepción).

## Códigos HTTP que usa el API

| Código | Cuándo pasa | `success` |
|---|---|---|
| `200` | Todo bien. Incluye búsquedas sin resultado para endpoints de lista (ej. `stocks_by_warehouse` con un id que no existe) — esos devuelven `data: []`, no error. | `true` |
| `401` | Token ausente, inválido, revocado, o el usuario dueño está inactivo. También: login con usuario/contraseña incorrectos. | `false` |
| `403` | Token válido, pero el usuario no tiene permiso para ese módulo (ej. no puede ver "productos" o "existencias"), o intentó usar un endpoint `_tmc` siendo un usuario "cliente". | `false` |
| `404` | Búsqueda puntual sin resultado (ej. `product_by_id`, `product_by_name` con un valor que no existe). | `false` |
| `429` | Se excedió el límite de peticiones por minuto (ver abajo). **Esta respuesta no viene en el formato `{success,...}`** — es la respuesta estándar de Laravel para "Too Many Attempts", normalmente texto plano o HTML según el `Accept` que mandes. | — |
| `422` | Body de la petición mal formado en rutas que validan entrada (ej. `login` sin `username`/`password`). | `false` |

## Límites de tasa (rate limiting)

| Ruta(s) | Límite |
|---|---|
| `POST /login`, `POST /login_app_tmc` | 10 peticiones por minuto, por IP |
| Todo lo demás (`products*`, `stocks*`) | 120 peticiones por minuto, por IP |

Si tu integración corre detrás de un proxy/NAT compartido con otros
procesos, estos límites se comparten entre todos ellos — tenlo en cuenta al
dimensionar tu frecuencia de sincronización.

**Al recibir `429`:** espera y reintenta con *backoff* (ej. 5s, 15s, 60s),
nunca reintentes inmediatamente en bucle. Si tu volumen normal de uso choca
seguido con este límite, pide al equipo de TRAMEC que lo revise antes de
construir un workaround (varios tokens, varias IPs, etc.) — probablemente
haga más sentido subir el límite que repartir la carga.

## Buenas prácticas generales para el consumidor del API

- **Idempotencia:** todos los endpoints de este API son `GET` de solo
  lectura — es seguro reintentarlos sin efectos secundarios.
- **Timeouts:** configura un timeout razonable (ej. 10–20s) en tu cliente
  HTTP; no asumas respuesta instantánea en `products`/`stocks` sin filtrar,
  que pueden traer el catálogo completo.
- **No reintentes infinito en `404`** — significa que ese id/nombre/marca no
  existe, no es un error transitorio.
- **Sí reintenta con backoff en `429` y en errores de red/`5xx`.**
- **Registra (log) el `message` de los errores** que te regrese el API en tu
  propio sistema, para poder diagnosticar más rápido si algo falla del lado
  de la integración.
- Si vas a automatizar sincronización periódica, documenta en tu propio
  sistema cada cuánto corre y qué endpoints llama, para que si el equipo de
  TRAMEC ve tráfico inesperado, pueda identificar la causa rápido en vez de
  investigarlo a ciegas.
