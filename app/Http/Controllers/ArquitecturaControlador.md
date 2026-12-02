# Controladores

Los controladores reciben las peticiones HTTP, ejecutan la lógica de negocio y responden con una vista, una redirección o datos JSON.

Su trabajo general es:

- Recibir datos mediante `Request`.
- Validar la información.
- Consultar o modificar modelos y tablas.
- Aplicar reglas de permisos y relaciones.
- Devolver el resultado al usuario o a una aplicación cliente.

## Controladores del proyecto

| Controlador | Función |
|---|---|
| `ProductoController` | CRUD de productos e imágenes. |
| `CategoriaController` | CRUD de categorías y control de productos asociados. |
| `ComboController` | CRUD de combos. |
| `SeccionController` | CRUD de secciones del restaurante. |
| `MesasController` | Gestiona mesas, pedidos, pagos y modificaciones de pedidos. |
| `UsuariosController` | CRUD de usuarios y roles. |
| `LoginController` | Inicio y cierre de sesión web y para la aplicación móvil. |
| `ApiProductoController` | Devuelve productos y categorías en formato JSON. |
| `ApiCocinaController` | Lista pedidos de cocina y actualiza sus estados. |
| `VentasController` | Busca ventas, detalles, gastos y productos vendidos. |
| `HistorialCajaController` | Abre, consulta y cierra la caja. |
| `PendientesController` | Registra, modifica, elimina y busca cuentas pendientes. |
| `AdminPedidoController` | Consulta pedidos con sus detalles para administración. |

## Flujo de una petición

```text
Ruta -> Controlador -> Validación -> Modelo o DB -> Respuesta
```

## Ejemplo

```php
public function registroProducto(Request $request)
{
    $request->validate([
        'nombre' => 'required|string',
        'precio' => 'required|integer',
    ]);

    Producto::create([
        'nombre' => $request->nombre,
        'precio' => $request->precio,
    ]);

    return redirect()
        ->route('producto.index')
        ->with('status', 'Producto registrado correctamente.');
}
```

## Funciones preparadas de Laravel

### Peticiones y respuestas

- `Request::validate()` -> Valida los datos recibidos y devuelve un error si no cumplen las reglas.
- `Request::input()` -> Obtiene un dato enviado en la petición.
- `Request::only()` -> Obtiene solamente los campos indicados.
- `Request::merge()` -> Agrega o reemplaza datos dentro de la petición.
- `Request::has()` -> Indica si existe un campo o una opción.
- `Request::filled()` -> Indica si un campo tiene un valor no vacío.
- `Request::hasFile()` -> Indica si llegó un archivo en la petición.
- `Request::file()` -> Obtiene el archivo recibido.
- `Request::session()` -> Obtiene la sesión asociada a la petición.
- `view()` -> Devuelve una vista Blade.
- `redirect()` -> Crea una respuesta que redirige a otra ruta.
- `back()` -> Redirige a la página anterior.
- `response()->json()` -> Devuelve una respuesta JSON.
- `route()` -> Genera o busca una URL usando el nombre de una ruta.
- `with()` -> Agrega una variable temporal a la sesión, como un mensaje.
- `withInput()` -> Devuelve al formulario los datos ingresados.
- `compact()` -> Crea un arreglo con las variables indicadas para enviarlas a una vista.

### Consultas con Eloquent

- `all()` -> Obtiene todos los registros del modelo.
- `get()` -> Ejecuta una consulta y devuelve una colección.
- `first()` -> Devuelve el primer registro encontrado.
- `find()` -> Busca un registro por su llave primaria.
- `findOrFail()` -> Busca por llave primaria y muestra error 404 si no existe.
- `create()` -> Crea un registro con los datos indicados.
- `update()` -> Modifica un registro o varios registros.
- `save()` -> Guarda los cambios de una instancia del modelo.
- `delete()` -> Elimina un registro.
- `exists()` -> Indica si existe al menos un registro que cumple una condición.
- `where()` -> Agrega una condición a la consulta.
- `whereIn()` -> Busca registros cuyos valores estén dentro de una lista.
- `whereHas()` -> Filtra registros según una relación existente.
- `orderBy()` -> Ordena una consulta de forma ascendente.
- `orderByDesc()` -> Ordena una consulta de forma descendente.
- `with()` -> Carga relaciones y evita consultas adicionales innecesarias.
- `load()` -> Carga relaciones después de haber obtenido el modelo.
- `withErrors()` -> Envía errores de validación a la siguiente respuesta.

### Relaciones de Eloquent

- `hasMany()` -> Define que un modelo tiene varios registros relacionados.
- `belongsTo()` -> Define que un modelo pertenece a otro modelo.
- `belongsToMany()` -> Define una relación de muchos a muchos usando una tabla pivote.
- `detalles()` -> Ejemplo de relación creada por el proyecto para obtener los detalles de un pedido.
- `detalles()->create()` -> Crea un registro relacionado usando la llave del pedido.
- `detalles()->delete()` -> Elimina los registros relacionados.

### Base de datos

- `DB::table()` -> Permite consultar o modificar una tabla directamente.
- `DB::transaction()` -> Ejecuta varias operaciones como un único proceso seguro.
- `insert()` -> Inserta uno o varios registros.
- `insertGetId()` -> Inserta un registro y devuelve su llave primaria.
- `update()` -> Modifica registros directos en una tabla.
- `join()` -> Une dos tablas para realizar una consulta.
- `leftJoin()` -> Une tablas conservando los registros aunque no tengan coincidencia.
- `lockForUpdate()` -> Bloquea filas para evitar cambios simultáneos durante una operación.
- `max()` -> Obtiene el valor máximo de una columna.
- `value()` -> Obtiene el valor de una sola columna.
- `first()` -> Devuelve el primer resultado de una consulta.
- `get()` -> Devuelve todos los resultados de una consulta.
- `select()` -> Indica las columnas que deben devolverse.
- `toArray()` -> Convierte una colección o resultado en arreglo.

### Validación

- `required` -> El campo debe estar presente y no puede estar vacío.
- `nullable` -> Permite que el campo sea vacío o nulo.
- `string` -> Valida que el dato sea texto.
- `integer` -> Valida que el dato sea un número entero.
- `numeric` -> Valida que el dato sea numérico.
- `array` -> Valida que el dato sea una lista.
- `email` -> Valida que el dato tenga formato de correo.
- `exists:tabla,columna` -> Verifica que exista en la base de datos.
- `Rule::exists()` -> Versión preparada para construir la regla `exists`.
- `Rule::in()` -> Verifica que el valor esté dentro de una lista permitida.
- `Rule::required_without()` -> Requiere el campo si falta el campo indicado.
- `sometimes` -> Valida el campo solo si fue enviado.
- `min` / `max` -> Establecen valores o tamaños mínimos y máximos.
- `regex` -> Valida el formato mediante una expresión regular.

### Sesión

- `session()` -> Guarda o obtiene valores de la sesión.
- `session()->regenerate()` -> Regenera el identificador de sesión después del inicio de sesión.
- `session()->flush()` -> Elimina todos los datos de la sesión.
- `with('clave', 'valor')` -> Guarda un mensaje temporal que desaparece después de mostrarse.

### Archivos

- `Storage::disk('public')` -> Selecciona el disco público de Laravel.
- `store()` -> Guarda un archivo en una ubicación y devuelve su ruta.
- `delete()` -> Elimina un archivo.
- `exists()` -> Indica si existe un archivo.
- `response()->file()` -> Devuelve un archivo como respuesta HTTP.

### Seguridad y contraseñas

- `Hash::make()` -> Convierte una contraseña en texto cifrado irreversible.
- `Hash::check()` -> Comprueba una contraseña contra su cifrado.
- `hash_equals()` -> Compara cadenas de forma segura.
- `bcrypt()` -> Genera un hash mediante el algoritmo bcrypt.

### Colecciones

- `map()` -> Recorre y transforma cada elemento de una colección.
- `filter()` -> Conserva únicamente los elementos que cumplen una condición.
- `values()` -> Reinicia las posiciones numéricas de una colección.
- `pluck()` -> Obtiene los valores de una columna o propiedad.
- `contains()` -> Indica si una colección contiene un valor.
- `unique()` -> Elimina valores repetidos.
- `first()` -> Obtiene el primer elemento de una colección.
