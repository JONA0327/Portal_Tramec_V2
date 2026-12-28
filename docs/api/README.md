# Manual de integración — API de Catálogo y Existencias TRAMEC

Este manual es para **equipos externos** (tiendas, ERPs, integraciones como
Shopify) que necesitan consultar el catálogo de productos y las existencias
por almacén del Portal TRAMEC desde su propio sistema.

- **Base URL:** `https://portal.tramec.mx/api`
- **Protocolo:** HTTPS, JSON sobre HTTP
- **Autenticación:** token Bearer (ver [`autenticacion.md`](./autenticacion.md))
- **Alcance:** solo lectura (`GET`). Este API no crea pedidos ni modifica
  nada del portal.
- **Código fuente:** `app/Http/Controllers/Api/ApiController.php` y
  `routes/api.php`. Si algo en este manual no coincide con el comportamiento
  real, el código es la fuente de verdad — y hay que corregir este manual.

## Índice

| Documento | Contenido |
|---|---|
| [`autenticacion.md`](./autenticacion.md) | Cómo obtener y usar el token, rotación, buenas prácticas de seguridad |
| [`productos.md`](./productos.md) | Catálogo: búsqueda por id, nombre/SKU, marca; precios |
| [`existencias.md`](./existencias.md) | Existencias por producto/almacén, tabla de almacenes vigentes, caso especial Schenker |
| [`errores-y-limites.md`](./errores-y-limites.md) | Formato de error, códigos HTTP, límites de tasa (rate limiting), reintentos |
| [`changelog.md`](./changelog.md) | Historial de cambios de contrato del API (no de la app completa) |

## Flujo rápido (quickstart)

Ejemplo completo: autenticarse, buscar un producto por su código y consultar
su existencia en todos los almacenes.

```bash
# 1) Login (una sola vez; el token se reutiliza en todas las llamadas siguientes)
curl -s -X POST https://portal.tramec.mx/api/login \
  -H "Content-Type: application/json" \
  -d '{"username":"correo@delcliente.com","password":"********"}'
# -> {"success":true,"data":{"token":"AbC123...","level":3},"message":"User login successfully."}

TOKEN="AbC123..."

# 2) Buscar el producto por su código/SKU
curl -s https://portal.tramec.mx/api/product_by_name/AH04AD-5A \
  -H "Authorization: Bearer $TOKEN"
# -> {"success":true,"data":{"id":6,"name":"AH04AD-5A", ...}}

# 3) Existencia de ese producto en todos los almacenes
curl -s https://portal.tramec.mx/api/stocks_by_id/6 \
  -H "Authorization: Bearer $TOKEN"
# -> {"success":true,"data":[{"id_warehouse":1,"id_product":6,"quantity":0},
#                            {"id_warehouse":3,"id_product":6,"quantity":1}]}
```

Para el detalle de cada paso, parámetros opcionales y todos los campos de
respuesta, ve a los documentos de la tabla de arriba.

## Convenciones de este manual

- Todas las rutas se muestran **relativas** a la base URL de arriba.
- Todo ejemplo de respuesta es JSON real, tomado de pruebas contra el
  ambiente del portal — no inventado.
- `{id}`, `{name}`, `{brand}` entre llaves son parámetros de la URL.
- Los endpoints con sufijo `_tmc` son **de uso interno de TRAMEC** (equipo de
  ventas), no para integraciones de clientes — ver
  [`productos.md`](./productos.md#endpoints-internos-tmc).
