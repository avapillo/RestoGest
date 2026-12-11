# Modelo y realaciones

En esta carpeta se crear los modelo, definiendo con que tabla se va a trabajro y con que campos al igual que la realización de las relaciones 

Las relaciones que se utizan son manytomany -> realación de uno a uno

## Relaciones utilizadas

Las relaciones representan las claves foraneas entre las tablas. Se utilizan principalmente `hasMany`, `belongsTo` y `belongsToMany`.

### Seccion a Mesas

Una seccion puede tener muchas mesas, pero cada mesa pertenece a una sola seccion.

```text
seccion 1 ---- * mesas
```

- `Seccion::mesas()` utiliza `hasMany`.
- `Mesas::seccion()` utiliza `belongsTo`.
- `mesas.fk_id_seccion` apunta a `seccion.id_seccion`.

### Mesas a Pedidos

Una mesa puede tener varios pedidos a lo largo del tiempo.

```text
mesas 1 ---- * pedidos
```

- `Mesas::pedidos()` utiliza `hasMany`.
- `Pedido::mesa()` utiliza `belongsTo`.
- `pedidos.fk_id_mesa` apunta a `mesas.id_mesa`.
- Los pedidos para llevar pueden no estar asociados a una mesa.

### Pedidos a DetallePedido

Un pedido contiene varias líneas de detalle.

```text
pedidos 1 ---- * detalle_pedido
```

- `Pedido::detalles()` utiliza `hasMany`.
- `DetallePedido::pedido()` utiliza `belongsTo`.
- `detalle_pedido.fk_id_pedido` apunta a `pedidos.id_pedido`.
- La eliminación de un pedido elimina en cascada sus detalles.

### DetallePedido a Producto

Cada detalle representa un producto.

```text
detalle_pedido * ---- 1 productos
```

- `DetallePedido::producto()` utiliza `belongsTo`.
- `detalle_pedido.fk_id_producto` apunta a `productos.id`.

### Categoria a Productos

Una categoria puede agrupar varios productos.

```text
categoria 1 ---- * productos
```

- `Producto::categoria()` utiliza `belongsTo`.
- `productos.fk_id_categoria` apunta a `categoria.id`.

### Estados a Pedidos

Un estado puede pertenecer a varios pedidos.

```text
estados 1 ---- * pedidos
```

- `Estado::pedidos()` utiliza `hasMany`.
- `Pedido::estado()` utiliza `belongsTo`.
- `pedidos.fk_id_estado` apunta a `estados.id`.

### Usuarios a Roles

Un usuario puede tener varios roles y un rol puede pertenecer a varios usuarios.

```text
usuarios * ---- usuario_roles ---- * rol_usuario
```

- `Usuarios::roles()` utiliza `belongsToMany`.
- `usuario_roles` es la tabla intermedia o pivote.
- `usuario_roles.fk_id_usuario` apunta a `usuarios.id`.
- `usuario_roles.fk_id_rol` apunta a `rol_usuario.id_rol`.

### Usuarios a HistorialCaja

Un usuario puede realizar varios cierres de caja.

```text
usuarios 1 ---- * historial_caja
```

- `HistorialCaja::usuario()` utiliza `belongsTo`.
- `historial_caja.id_usuario` apunta a `usuarios.id`.

### HistorialCaja a RegistroPago

Un cierre de caja puede agrupar varios registros de pago.

```text
historial_caja 1 ---- * registro_pago
```

- `Ventas::historialCaja()` utiliza `belongsTo`.
- `registro_pago.fk_id_historial` apunta a `historial_caja.id_historial`.

### Pedidos a RegistroPago

Un pedido puede tener un registro de pago asociado.

```text
pedidos 1 ---- 0..1 registro_pago
```

- `registro_pago.fk_id_pedido` apunta a `pedidos.id_pedido`.
- La llave es unica, por lo que un pedido puede tener como máximo un registro de pago.
- Se elimina en cascada si se elimina el pedido relacionado.

### TipoPago

Los pedidos y los registros de pago pueden usar un tipo de pago.

- `pedidos.fk_id_tipo_pago` apunta a `tipo_pago.id`.
- `registro_pago.fk_tipo_pago` apunta a `tipo_pago.id`.

### Clientes a Pendientes

Un cliente puede tener varias cuentas pendientes.

```text
clientes 1 ---- * pendientes
```

- `Cliente::pendientes()` utiliza `hasMany`.
- `Pendiente::cliente()` utiliza `belongsTo`.
- `pendientes.cliente_id` apunta a `clientes.id`.
- `Pendiente::mesa()` utiliza `belongsTo` para los saldos creados al cobrar una mesa a crédito.
- `pendientes.fk_id_pedido` y `pendientes.fk_id_mesa` identifican el origen del saldo y evitan su edición o eliminación manual.
- Al pasar un pedido a pendiente se registra `Cobro Pendiente` en `registro_pago` para cerrar el pedido sin sumar ese importe al efectivo; los cobros posteriores sí se registran como ingresos de caja.
