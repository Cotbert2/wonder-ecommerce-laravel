# Nexo

Tienda de tecnología construida con Laravel 13, PostgreSQL 17 y Docker. Los clientes compran productos, el bodeguero mantiene el inventario y el administrador registra productos y sigue las ventas. El stock se actualiza en tiempo real en todos los navegadores abiertos mediante Laravel Reverb.

## Requisitos

- Docker Desktop con Docker Compose.
- Los puertos 8000, 8080 y 8027 libres. Si el 8027 está ocupado, se puede cambiar con la variable `MAILPIT_PORT`.

## Puesta en marcha

```bash
git clone https://github.com/Cotbert2/wonder-ecommerce-laravel.git
cd wonder-ecommerce-laravel
docker compose up -d
```

El primer arranque tarda alrededor de un minuto. El contenedor `app` crea el `.env` a partir de `.env.example`, instala las dependencias, genera las claves (aplicación, Reverb y JWT), ejecuta las migraciones y carga los usuarios y el catálogo. No hace falta ningún paso manual.

| Servicio | Dirección |
|---|---|
| Tienda | http://localhost:8000/tienda |
| Estado del servidor y de la base de datos | http://localhost:8000 |
| API | http://localhost:8000/api |
| Correo de desarrollo (Mailpit) | http://localhost:8027 |
| WebSockets (Reverb) | ws://localhost:8080 |

Para cargar una semana de compras y movimientos de ejemplo:

```bash
docker compose exec app php artisan tienda:reiniciar
```

## Usuarios de prueba

Todos usan la contraseña `secreto123`.

| Correo | Rol |
|---|---|
| admin@nexo.test | Administrador |
| bodega@nexo.test | Bodeguero |
| ana@nexo.test | Cliente |
| luis@nexo.test | Cliente |

Cada integrante del equipo tiene además una cuenta por rol en su correo institucional, con subaddressing (`usuario+rol@espe.edu.ec`) y la misma contraseña:

| Integrante | Cuentas |
|---|---|
| Luis Alejandro Montúfar Calvache | `lamontufar+administrador@espe.edu.ec`, `lamontufar+bodeguero@espe.edu.ec`, `lamontufar+cliente@espe.edu.ec` |
| Mateo Jaren Garcia Galarza | `mjgarcia14+administrador@espe.edu.ec`, `mjgarcia14+bodeguero@espe.edu.ec`, `mjgarcia14+cliente@espe.edu.ec` |
| Diana Carolina Guerra Coronel | `dcguerra2+administrador@espe.edu.ec`, `dcguerra2+bodeguero@espe.edu.ec`, `dcguerra2+cliente@espe.edu.ec` |
| Leonel Alejandro Tipan Quinto | `latipan10+administrador@espe.edu.ec`, `latipan10+bodeguero@espe.edu.ec`, `latipan10+cliente@espe.edu.ec` |

En desarrollo todos los correos llegan a Mailpit; ninguno sale a una bandeja real.

## Roles y permisos

| Acción | Cliente | Bodeguero | Administrador |
|---|:---:|:---:|:---:|
| Comprar con el carrito y ver sus propias compras | Sí | No | No |
| Reponer y retirar stock con un motivo | No | Sí | No |
| Consultar el historial de inventario y descargarlo en CSV | No | Sí | Sí |
| Registrar productos | No | No | Sí |
| Ver el resumen de ventas | No | No | Sí |

El rol se guarda en la base de datos y se valida en cada petición con Gates y una Policy. El token también lo incluye, pero solo para que la interfaz muestre los paneles que corresponden.

## Pantallas de la tienda

La tienda en `/tienda` muestra una pantalla a la vez y el menú solo ofrece las del rol con sesión iniciada. Cada pantalla tiene su ruta, así que se puede recargar o compartir el enlace.

| Pantalla | Ruta | Quién la ve |
|---|---|---|
| Catálogo | `#/catalogo` | Todos, también sin sesión |
| Producto (fotos, detalle y cantidad para el carrito) | `#/producto/{id}` | Todos; el personal no ve el botón del carrito |
| Carrito | `#/carrito` | Visitante y cliente; solo el cliente confirma el pedido |
| Iniciar sesión | `#/ingresar` | Quien no tiene sesión |
| Mis compras | `#/mis-compras` | Cliente |
| Inventario (ajuste de stock e historial) | `#/inventario` | Bodeguero; el administrador solo ve el historial |
| Ventas | `#/ventas` | Administrador |
| Registrar producto | `#/productos` | Administrador |

Después de iniciar sesión, el cliente llega al catálogo, el bodeguero a inventario y el administrador a ventas. Si alguien abre una ruta que no le corresponde, vuelve a su pantalla principal. Esa redirección es solo de la interfaz: la protección real está en la API.

El carrito se guarda en el navegador, uno por cuenta, y el visitante puede llenarlo antes de iniciar sesión: al entrar como cliente, sus productos pasan a su carrito. Al confirmar, la API registra todos los productos como un solo pedido dentro de una transacción. Si uno no tiene stock suficiente, no se guarda nada y el carrito queda como estaba. El precio y el stock que valen son los del servidor al momento de confirmar.

Cada producto puede tener hasta 8 fotos, guardadas como enlaces en la tabla `imagenes_producto`. La primera aparece en la tarjeta del catálogo y todas se recorren en la pantalla del producto con los botones, las miniaturas o las flechas del teclado. Los productos de demostración usan fotos de Pexels, así que necesitan internet; si una foto no carga, la tienda muestra la ilustración de siempre.

## API

Todas las rutas, salvo el inicio de sesión y el detalle de un producto, requieren el encabezado `Authorization: Bearer <token>`. Sin token se responde 401; con un rol que no tiene permiso, 403; con datos inválidos o una regla de negocio incumplida, 422 con el mensaje en español.

| Método | Ruta | Rol |
|---|---|---|
| POST | `/api/login` | Público (máximo 5 intentos por minuto) |
| GET | `/api/me` | Cualquiera con sesión |
| POST | `/api/logout` | Cualquiera con sesión |
| GET | `/api/productos/{producto}` | Público |
| POST | `/api/productos/{producto}/compras` | Cliente |
| POST | `/api/pedidos` | Cliente |
| GET | `/api/mis-compras` | Cliente |
| GET | `/api/compras/{compra}` | Dueño de la compra |
| POST | `/api/productos` | Administrador |
| POST | `/api/productos/{producto}/reposiciones` | Bodeguero |
| POST | `/api/productos/{producto}/retiros` | Bodeguero |
| GET | `/api/movimientos` | Bodeguero y administrador |
| GET | `/api/movimientos/exportar` | Bodeguero y administrador |
| GET | `/api/ventas/resumen` | Administrador |

Un pedido recibe `direccion` y `productos`, una lista de hasta 20 productos distintos con su `id` y su `cantidad`. Cada producto queda como una compra enlazada al pedido, y el cliente recibe un solo comprobante con todas las líneas.

Al registrar un producto se puede enviar `imagenes`, una lista de hasta 8 enlaces `http` o `https`; el primero es la foto principal. El producto y sus fotos se guardan en una sola transacción.

El archivo `api.http` tiene una petición lista para cada ruta. Se puede ejecutar con la extensión REST Client de VS Code.

## Comandos

| Comando | Para qué sirve |
|---|---|
| `php artisan productos:crear {nombre} {descripcion} {precio} {stock}` | Registra un producto desde la consola. |
| `php artisan comprar {producto} {email} {cantidad} {direccion}` | Registra una compra a nombre del usuario con ese correo. |
| `php artisan tienda:reiniciar` | Borra todo y carga usuarios, catálogo y una semana de demostración. Pide confirmación; `--force` la omite. |

Los comandos usan los mismos servicios que la API, así que aplican las mismas validaciones y transacciones. Se ejecutan dentro del contenedor:

```bash
docker compose exec app php artisan comprar 3 ana@nexo.test 1 "Av. Principal 100, Quito"
```

Pruebas automatizadas (usan SQLite en memoria y no tocan los datos de la tienda):

```bash
docker compose exec app php artisan test
```

Registro de operaciones de la tienda:

```bash
tail -F storage/logs/tienda.log
```

## Cómo está organizado

- **Rutas y middleware** (`routes/api.php`): `auth:api` verifica el token JWT y `can:` aplica el permiso del rol.
- **Controladores** (`app/Http/Controllers/Api`): validan el formato de los datos, toman el usuario del token y traducen el resultado a HTTP.
- **Servicios** (`app/Services`): contienen las reglas de negocio y las consultas del historial, de las compras del cliente y del resumen de ventas. Las operaciones con más de una escritura corren dentro de `DB::transaction` y bloquean la fila del producto con `lockForUpdate`, de modo que dos compras simultáneas no venden la misma unidad. Un pedido bloquea sus productos en orden de id, así dos carritos con los mismos productos se esperan en lugar de bloquearse entre sí.
- **Excepciones propias** (`app/Exceptions`): todas heredan de `TiendaException`. El controlador las convierte en un 422 con su mensaje; cualquier otro error llega como 500 genérico y su detalle queda en `storage/logs/laravel.log` (así se comporta con `APP_DEBUG=false`, el valor de `.env.example`).
- **Logs**: el canal `tienda` registra cada operación exitosa y cada rechazo. Cada petición lleva un identificador que también se devuelve en el encabezado `X-Request-Id`, para encontrar su rastro en los logs.
- **Tiempo real**: los eventos `CompraRealizada`, `StockAjustado` y `ProductoCreado` se transmiten por Reverb en el canal `tienda`.
- **Correo**: el comprobante de la compra o del pedido y la alerta de stock bajo se ponen en cola y los envía el contenedor `worker`. En desarrollo llegan a Mailpit.

## Solución de problemas

- **Un puerto está ocupado.** Detén el servicio que lo usa o cambia el puerto de Mailpit con `MAILPIT_PORT=8030 docker compose up -d`.
- **El stock no se actualiza en vivo.** Revisa que el contenedor `reverb` esté arriba con `docker compose ps`; si no lo está, `docker compose restart reverb`.
- **Quiero ver el detalle de un error en el navegador.** Cambia `APP_DEBUG=true` en `.env` y ejecuta `docker compose restart app`. Vuelve a `false` antes de entregar.
- **No llega el comprobante.** Revisa el contenedor `worker` con `docker compose logs worker` y la bandeja de Mailpit.
