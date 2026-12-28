# Existencias (stock) por producto y almacén

Todos los endpoints de esta sección requieren
`Authorization: Bearer <token>` y que el usuario dueño del token tenga
permiso de ver "existencias" en el portal (`403` si no lo tiene).

## Conceptos clave antes de integrar

- **`id_product`** es el mismo `id` que regresan los endpoints de
  [productos](./productos.md) — el id interno del portal, no el SKU ni el id
  del ERP.
- **`id_warehouse`** es el id interno del portal para cada almacén físico.
  **No es el id del ERP (CONTPAQi)** — ver la tabla de abajo para la
  equivalencia vigente.
- `quantity` es un número (puede traer decimales), nunca negativo.
- Un producto que no tiene existencia en un almacén **no aparece** en la
  respuesta para ese almacén — ausencia de fila = cero, no se listan ceros
  explícitos en todos los casos (aunque algunos sí aparecen en `0`, según
  cómo se cargó ese almacén; no asumas que "no aparece" y "aparece en 0"
  significan algo distinto).
- No hay paginación: la respuesta puede traer miles de filas si pides
  `/stocks` sin filtrar.

## Tabla de almacenes vigente

> ⚠️ Estos `id_warehouse` son los del portal **al día de esta versión del
> manual** (ver fecha en [`changelog.md`](./changelog.md)). El API no expone
> hoy un endpoint para consultarlos en vivo. Si una integración lleva mucho
> tiempo sin usarse, **confírmalos con el equipo de TRAMEC** antes de asumir
> que siguen igual — un almacén nuevo o renombrado en CONTPAQi puede
> cambiar esta tabla.

| `id_warehouse` | Nombre | Empresa | Origen de la cantidad |
|---:|---|---|---|
| 1 | QRO | TRAMEC | ERP (CONTPAQi), en vivo |
| 2 | SLP | TRAMEC | ERP (CONTPAQi), en vivo |
| 3 | DELTA Schenker | TRAMEC | **Manual, por archivo Excel** — ver abajo |
| 4 | MTY | TRAMEC | ERP (CONTPAQi), en vivo |
| 5 | GDL FI | TRAMEC | ERP (CONTPAQi), en vivo |
| 6 | GDL JG | TRAMEC | ERP (CONTPAQi), en vivo |
| 8 | OMEC FABRICA | OMEC | ERP (CONTPAQi), en vivo |
| 10 | OMEC QRO | OMEC | ERP (CONTPAQi), en vivo |
| 11 | OMEC GDL | OMEC | ERP (CONTPAQi), en vivo |

Para la integración de Shopify/Delta, los almacenes relevantes son
normalmente **QRO (`1`)** y **DELTA Schenker (`3`)**.

### Caso especial: almacén DELTA Schenker (`id_warehouse = 3`)

Schenker es un almacén externo (3PL) que **CONTPAQi no rastrea**. A
diferencia de los demás almacenes, su existencia no llega por sincronización
automática con el ERP: el equipo de TRAMEC la carga a mano, periódicamente,
desde un archivo Excel. Esto tiene dos consecuencias prácticas para quien
integra:

1. **La frescura de este almacén depende de cuándo se subió el último
   Excel**, no es en vivo como los demás. Si necesitas saber qué tan
   reciente es, pregúntale al equipo de TRAMEC la fecha de la última carga.
2. Hasta la versión indicada en el [`changelog.md`](./changelog.md), el
   endpoint `stocks_by_warehouse/3` **devolvía siempre un arreglo vacío**
   por un bug — la lógica del API leía únicamente el feed del ERP y nunca
   cargaba las cantidades del Excel de Schenker. Ya está corregido; si tu
   integración tiene código defensivo que asumía "Schenker siempre da 0",
   revísalo.

## `GET /stocks`

Regresa la existencia de **todos los productos en todos los almacenes**. Sin
filtro, sin paginación — puede ser una respuesta grande. Pensado para una
sincronización completa (ej. una vez al día), no para consultarlo por cada
visita de un usuario a tu tienda.

```bash
curl -s https://portal.tramec.mx/api/stocks -H "Authorization: Bearer $TOKEN"
```

```json
{"success":true,"data":[
  {"id_warehouse":1,"id_product":6,"quantity":0},
  {"id_warehouse":3,"id_product":6,"quantity":1}
], "message":"Stocks retrieved successfully."}
```

## `GET /stocks_by_warehouse/{id}`

Existencia de **todos los productos en un solo almacén** (`id` = el
`id_warehouse` de la tabla de arriba).

```bash
curl -s https://portal.tramec.mx/api/stocks_by_warehouse/3 \
  -H "Authorization: Bearer $TOKEN"
```

Un `id` de almacén que no existe no es error: responde `200` con un arreglo
vacío.

## `GET /stocks_by_id/{id}`

Existencia de **un solo producto en todos los almacenes donde tiene algo**
(`id` = el `id_product`, el mismo de
[`product_by_id`](./productos.md#get-product_by_idid)).

```bash
curl -s https://portal.tramec.mx/api/stocks_by_id/6 \
  -H "Authorization: Bearer $TOKEN"
```

```json
{"success":true,"data":[
  {"id_warehouse":1,"id_product":6,"quantity":0},
  {"id_warehouse":3,"id_product":6,"quantity":1}
], "message":"Stocks retrieved successfully."}
```

## Flujo recomendado para "¿hay existencia de este SKU?"

1. `GET /product_by_name/{sku}` → obtiene `id_product`.
2. `GET /stocks_by_id/{id_product}` → existencia en todos los almacenes.
3. Suma o filtra por el/los `id_warehouse` que te interesen (ej. `1` y `3`
   para disponibilidad total hacia Shopify).

Si vas a mostrar disponibilidad en tu tienda para **muchos** productos a la
vez (ej. todo el catálogo), es más eficiente sincronizar con `GET /stocks`
una sola vez y filtrar/unir contra tu copia local del catálogo, en vez de
hacer un `stocks_by_id` por producto.
