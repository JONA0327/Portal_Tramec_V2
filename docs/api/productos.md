# Catálogo de productos

Todos los endpoints de esta sección requieren el header
`Authorization: Bearer <token>` (ver [`autenticacion.md`](./autenticacion.md))
y que el usuario dueño del token tenga permiso de ver "productos" en el
portal. Si no lo tiene, responden `403`.

El **precio** (`list_price`) que regresa el API ya viene ajustado según las
reglas de precio asignadas al usuario dueño del token — dos integraciones
con tokens de usuarios distintos pueden ver precios distintos para el mismo
producto, a propósito.

## Campos que regresa cada producto

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int | Id interno del portal. Úsalo para pedir existencias (`stocks_by_id`). |
| `name` | string | Código / SKU del producto (ej. `AH04AD-5A`). |
| `description_supplier` | string\|null | Descripción del fabricante. |
| `brand` | string | Marca (ej. `DELTA`). |
| `kind_of_product` | string\|null | Categoría/familia. |
| `base_currency` | string | Moneda del precio (`USD` casi siempre). |
| `list_price` | string | Precio de lista, ya ajustado, como string con 2 decimales (ej. `"517.90"`). |

## `GET /product_by_id/{id}`

Busca por el `id` interno del portal.

```bash
curl -s https://portal.tramec.mx/api/product_by_id/6 \
  -H "Authorization: Bearer $TOKEN"
```

```json
{"success":true,"data":{"id":6,"name":"AH04AD-5A","description_supplier":"AH500 analog I/O module","brand":"DELTA","kind_of_product":"CONTROLADORES","base_currency":"USD","list_price":"517.90"},"message":"Product retrieved successfully."}
```

## `GET /product_by_name/{name}`

Busca por el código/SKU exacto (`name`). **Es coincidencia exacta**, no hace
búsqueda parcial ni insensible a mayúsculas — manda el código tal cual
aparece en el catálogo.

```bash
curl -s https://portal.tramec.mx/api/product_by_name/AH04AD-5A \
  -H "Authorization: Bearer $TOKEN"
```

Si no existe ese código, responde `404`:

```json
{"success":false,"message":"Product not found."}
```

> Si tu código trae espacios, `/` u otros caracteres especiales de URL,
> aplica *URL-encoding* al segmento `{name}` antes de armar la petición.

## `GET /products_by_brand/{brand}`

Regresa **todos** los productos de una marca (ej. `DELTA`). No es
coincidencia parcial: el valor de `brand` debe ser igual al que usa el
catálogo. Puede regresar cientos de filas — no hay paginación (ver
[notas de rendimiento](#notas-de-rendimiento-y-buenas-prácticas) abajo).

```bash
curl -s https://portal.tramec.mx/api/products_by_brand/DELTA \
  -H "Authorization: Bearer $TOKEN"
```

```json
{"success":true,"data":[
  {"id":1,"name":"ADP485-01","description_supplier":"RS-485 HUB (DB9 port, RJ12 port, 2 screw Terminal port)","brand":"DELTA","kind_of_product":"CONTROLADORES","base_currency":"USD","list_price":"43.30"},
  {"id":2,"name":"ADPCAB03A","description_supplier":"RS485 communication cable","brand":"DELTA","kind_of_product":"CONTROLADORES","base_currency":"USD","list_price":"16.20"}
], "message":"Productos devueltos exitosamente."}
```

## `GET /products`

Regresa **todo el catálogo**, sin filtro. Pensado para una sincronización
inicial o para refrescar un caché local completo — no para usarlo en cada
búsqueda de usuario final. Ver
[notas de rendimiento](#notas-de-rendimiento-y-buenas-prácticas).

## `GET /product_list_price/{id}`

Igual que `product_by_id`, pero solo regresa `id` y `list_price` — útil si
solo necesitas refrescar precio y no el resto de los datos del producto.

```json
{"success":true,"data":{"id":6,"list_price":"517.90"},"message":"Product retrieved successfully."}
```

## Notas de rendimiento y buenas prácticas

- **Cachea el catálogo de tu lado.** El catálogo cambia con baja frecuencia
  (altas/bajas de producto, cambios de precio); no tiene sentido llamar
  `products` o `products_by_brand` en cada vista de tu tienda. Sincroniza
  periódicamente (por ejemplo cada noche) y guarda una copia local.
- **Usa `product_by_name` solo para búsquedas puntuales** (ej. resolver el
  SKU que viene en un pedido). Para refrescar catálogo completo, usa
  `products` o `products_by_brand`.
- No hay endpoint de "productos modificados desde X fecha" — cualquier
  sincronización incremental debe hacerse comparando tu copia local contra
  la respuesta completa, o pidiéndole al equipo de TRAMEC que la agregue si
  tu volumen lo justifica.

## Endpoints internos (TMC)

Las rutas con sufijo `_tmc` (`products_tmc`, `product_by_id_tmc`,
`product_by_name_tmc`, `products_by_brand_tmc`) son **exclusivas del equipo
de ventas interno de TRAMEC**: regresan además los 5 niveles de precio
(`price2`..`price5`), nombre alterno y estado `active`. Si el token
pertenece a un usuario "cliente" (niveles 2 a 6), estas rutas responden
`403`. Una integración externa normal **no debe usarlas**.
