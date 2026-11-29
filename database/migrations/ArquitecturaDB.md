# Migraciones y arquitectura de la base de datos

## ¿Qué se guarda en esta carpeta?

`database/migrations/` contiene archivos PHP que describen cambios versionados en la base de datos: crear o eliminar tablas, agregar o modificar columnas, definir índices y relaciones, y en algunos casos insertar datos iniciales o adaptar datos existentes.

Las migraciones **no son donde se guardan los datos operativos** (usuarios, pedidos, pagos, etc.). Esos datos se almacenan en la base de datos configurada para la aplicación. Laravel registra cuáles migraciones ya se ejecutaron en la tabla `migrations`.

Cada migración implementa:

- `up()`: aplica el cambio al avanzar la base de datos.
- `down()`: revierte ese cambio cuando se hace rollback, siempre que sea posible.

El nombre de cada archivo comienza normalmente con una fecha y hora. Laravel usa ese orden para ejecutar las migraciones pendientes y mantener un historial reproducible de la evolución del esquema.

## ¿Para qué sirve?

- Crear una base de datos nueva con la estructura que necesita la aplicación.
- Aplicar cambios de esquema de forma ordenada en desarrollo, pruebas y producción.
- Mantener esos cambios en el control de versiones para que el equipo use la misma estructura.
- Revisar el historial de cambios y, cuando la migración lo permite, revertir el último lote.

## Áreas de datos definidas por las migraciones actuales

Las migraciones de este proyecto crean y modifican tablas relacionadas con:

- **Usuarios y acceso:** `usuarios`, `rol_usuario`, `usuario_roles` y `personal_access_tokens`.
- **Catálogo y atención:** `categoria`, `productos`, `combos`, `seccion` y `mesas`.
- **Pedidos:** `pedidos`, `detalle_pedido`, `estados` y `tipo_pago`.
- **Caja y finanzas:** `caja_estado`, `historial_caja`, `registro_pago` y `registro_gasto`.
- **Clientes y pendientes:** `clientes` y `pendientes`.
- **Auditoría administrativa:** `admin_activity_logs`.
- **Soporte de Laravel:** `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches` y `failed_jobs`.

Las migraciones posteriores también agregan campos para relacionar pedidos con quien los creó, completar información de pagos y cierres de caja, y habilitar borrado lógico en algunas tablas de administración.

## Cambios de datos

Aunque la función principal de las migraciones es definir el esquema, algunas también modifican datos de forma deliberada. Por ejemplo, se insertan estados iniciales para pedidos y se asignan clientes a pendientes ya existentes. Estos cambios deben revisarse con cuidado: al ejecutar una migración en una base con información, afectan esa información según lo que indique su `up()` y su `down()`.

## Comandos habituales

Desde la raíz del proyecto:

```bash
php artisan migrate
php artisan migrate:status
php artisan migrate:rollback
```

`migrate` aplica las migraciones pendientes; `migrate:status` muestra cuáles se ejecutaron; `migrate:rollback` revierte el último lote. Antes de ejecutar cambios o reversiones en una base con datos importantes, confirma el entorno y realiza un respaldo.

## Al agregar una migración

1. Créala con `php artisan make:migration nombre_del_cambio`.
2. Haz un cambio acotado y define tanto `up()` como `down()` cuando sea viable.
3. Considera las claves foráneas y el orden de creación o eliminación de tablas.
4. Si necesitas ajustar datos existentes, documenta el motivo y evita eliminar información que la aplicación todavía utiliza.
5. Ejecuta y verifica la migración en un entorno de desarrollo antes de aplicarla en producción.

No edites una migración que ya se ejecutó en entornos compartidos para cambiar el historial: agrega una nueva migración que aplique el ajuste.