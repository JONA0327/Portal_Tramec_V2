# Autenticación

El API usa un **token fijo tipo Bearer**, igual al que ya usaban las
integraciones de la v1 del portal. No es OAuth ni expira solo: vive hasta que
alguien lo revoca.

## Opción A — Login con usuario y contraseña

```http
POST /api/login
Content-Type: application/json

{"username": "correo@delcliente.com", "password": "********"}
```

`username` es el correo del usuario del portal que representa a ese cliente
o integración (define qué nivel de precios y qué permisos verá el API).

Respuesta exitosa (`200`):

```json
{"success": true, "data": {"token": "AbC123...", "level": 3}, "message": "User login successfully."}
```

Respuesta si las credenciales no son válidas o el usuario está inactivo
(`401`):

```json
{"success": false, "message": "No autorizado."}
```

> **Importante:** cada vez que se hace login, el token anterior obtenido por
> login (no los tokens fijos de la Opción B) se invalida — solo se guarda el
> más reciente. Si la integración corre varias instancias en paralelo, usa
> la Opción B en vez de repetir login.

Ruta equivalente para la app móvil de TMC: `POST /api/login_app_tmc` (mismo
comportamiento, solo para distinguir el origen en logs).

## Opción B — Token fijo de integración (recomendada)

Para una integración de sistema a sistema (como Shopify/Delta) se recomienda
un **token fijo**, dado de alta una sola vez por el equipo de TRAMEC, en vez
de hacer login con usuario/contraseña desde tu sistema.

El equipo de TRAMEC lo genera así (no lo hace el cliente):

```bash
php artisan api:token correo@delcliente.com "Nombre de la integración"
# Token (guárdalo, no se vuelve a mostrar): <token de 60 caracteres>
```

También se puede generar y revocar desde el portal, en la edición del
usuario (`/usuarios/{id}`), sección de tokens de API.

El token se muestra **una sola vez**: el portal solo guarda su hash, nunca el
valor en claro. Si se pierde, se genera uno nuevo (no se puede recuperar el
anterior).

## Cómo usar el token

En cada llamada, manda el token en el header `Authorization`:

```
Authorization: Bearer <token>
```

Si falta, está mal escrito, fue revocado, o el usuario dueño está inactivo,
todas las rutas protegidas devuelven `401`:

```json
{"success": false, "message": "No autorizado."}
```

## Buenas prácticas para quien integra

- **Nunca** hardcodees el token en código fuente que se vaya a un
  repositorio o a un cliente (navegador, app móvil). Dado que es
  sistema-a-sistema, guárdalo como variable de entorno / secreto en tu
  backend (Shopify app, servidor intermedio), no en el storefront.
- **Un token por integración**, no un token compartido entre varias. Así, si
  hay que revocar uno porque se filtró, no tumbas a las demás.
- **No reintentes login en cada request.** Usa un token fijo (Opción B) y
  guárdalo; solo vuelve a autenticarte si el token deja de servir (`401`).
- **Pide rotación periódica** si tu integración maneja datos sensibles de
  precio — el equipo de TRAMEC puede revocar el viejo y darte uno nuevo sin
  downtime si coordinas el cambio.
- Si tu integración deja de usarse (se da de baja el cliente, cambia de
  proveedor, etc.), pide que se **revoque el token**, no lo dejes vivo.
