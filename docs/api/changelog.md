# Changelog del API

Historial de cambios que afectan el **contrato** del API de catálogo y
existencias (rutas, formato de respuesta, comportamiento observable por
quien integra). No es el changelog de todo el portal — solo lo que le
importa a un consumidor externo del API.

## 2026-12-28

- **Fix:** `GET /stocks_by_warehouse/3` (DELTA Schenker) y `GET /stocks`,
  `GET /stocks_by_id/{id}` para ese mismo almacén, regresaban siempre
  cantidad `0` o ninguna fila. Causa: la lógica de existencias del API solo
  leía el feed en vivo del ERP (CONTPAQi), y Schenker es el único almacén
  cuya cantidad se carga a mano desde un archivo Excel (CONTPAQi no lo
  rastrea). Se corrigió para que el API también incluya esas cantidades
  manuales, igual que ya hacía la vista de Existencias del portal.
  Sin cambios de contrato (mismas rutas, mismo formato de respuesta) — solo
  cambian los valores que se regresaban para ese almacén.
- Documentado el comportamiento de `id_warehouse` (no es el id del ERP) y
  la tabla de almacenes vigente en [`existencias.md`](./existencias.md).

## Primera versión documentada

- Rutas de catálogo: `products`, `product_by_id/{id}`,
  `product_by_name/{name}`, `products_by_brand/{brand}`,
  `product_list_price/{id}` (y sus equivalentes `_tmc` de uso interno).
- Rutas de existencias: `stocks`, `stocks_by_warehouse/{id}`,
  `stocks_by_id/{id}`.
- Autenticación por token Bearer, vía `POST /login` o token fijo generado
  por el equipo de TRAMEC (heredado de la API de la v1 del portal).
