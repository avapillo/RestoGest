# Documentación JavaScript del proyecto

## JavaScript en la aplicación

Los scripts propios de la interfaz están en `public/js/`. JavaScript se ejecuta en el navegador y complementa al backend PHP/Laravel:

- **PHP/Laravel** recibe las solicitudes, consulta y modifica la base de datos, valida los datos y devuelve páginas o respuestas de API. Las reglas importantes deben validarse en el servidor aunque también haya una validación visual en el navegador.
- **JavaScript** reacciona a clics, cambios y envíos de formularios; abre modales, actualiza grillas, muestra u oculta opciones y solicita datos a la API sin tener que recargar toda la página.

No se usa JavaScript para reemplazar al backend. Se usa cuando la interacción debe ocurrir en la página, y PHP sigue siendo quien aplica los filtros y valida o guarda la información.

### Ejemplo: filtros por categoría

Hay más de un flujo relacionado con categorías:

1. En `public/js/producto.js`, cada botón `.btn-filtro` lee su `data-id` y navega a `/Producto?fk_id_categoria=...`. JavaScript conecta el botón con la navegación; después, el controlador PHP recibe el parámetro y filtra los productos en la consulta. Es una navegación normal y la página se vuelve a renderizar desde el servidor.
2. En `public/js/pedidos.js`, al cambiar `.selector-categoria`, JavaScript muestra y habilita en esa fila solo los productos con el mismo `data-categoria`. Esto da una respuesta inmediata al armar el pedido. El servidor aún debe comprobar que el producto pertenezca a la categoría enviada.
3. En `public/js/ventas.js`, los filtros de más vendidos se envían a la API con `fetch`. PHP consulta los resultados y JavaScript actualiza la grilla sin recargar la página.

Esta separación permite que los controles sean ágiles, mientras el backend conserva la responsabilidad sobre los datos y las reglas del sistema.

### Archivos JavaScript de `public/js`

| Archivo | Responsabilidad principal |
| --- | --- |
| `home.js` | Estado de caja, apertura y cierre, registro de gastos y grilla de cierres. |
| `mesas.js` | Navegación de los botones de filtro de sección de la vista de mesas. |
| `pedidos.js` | Estado de caja, modales de mesa y pedido, selección de productos, cobros y filtro de mesas. |
| `pedidos_seccion.js` | Edición y cobro de pedidos en la vista de pedidos por sección. |
| `pendientes.js` | Búsqueda y selección de clientes, grilla de resultados y modales para editar o cobrar pendientes. |
| `producto.js` | Modales de productos y categorías, listado de categorías y filtros de la grilla de productos. |
| `usuarios.js` | Modales de usuarios y roles, selectores de roles y botones para mostrar u ocultar contraseñas. |
| `ventas.js` | Grillas de ventas, productos más vendidos y gastos, filtros, paginación y detalle de ventas. |

### Métodos nativos y API del navegador utilizados

La lista siguiente se limita a métodos y APIs que aparecen en los archivos de `public/js/`. Algunos pertenecen al lenguaje JavaScript y otros son funciones del navegador (DOM, formularios, red o almacenamiento), disponibles desde JavaScript.

#### Buscar y modificar elementos HTML

| Método o propiedad | Qué hace y por qué se usa |
| --- | --- |
| `document.getElementById(id)` | Busca un elemento por su ID único; se usa para conectar el script con un formulario, botón, modal o grilla concreta. |
| `document.querySelector(selector)` | Devuelve el primer elemento que coincide con un selector CSS. Es útil cuando se espera un único formulario o contenedor. |
| `document.querySelectorAll(selector)` | Devuelve una colección estática de los elementos coincidentes. En el proyecto se usa para conectar eventos a grupos de botones, por ejemplo `.btn-filtro`, `.btn-modificar` y `.btn-cobrar-pendiente`. |
| `element.addEventListener(evento, funcion)` | Ejecuta una función cuando ocurre un evento (`click`, `change`, `submit`, `keydown` o `DOMContentLoaded`). Así se define qué acción activa un botón o control. |
| `element.closest(selector)` y `element.matches(selector)` | `closest` busca el ancestro más cercano que coincide; `matches` comprueba si el elemento cumple el selector. Se usan para identificar qué botón o fila originó un evento. |
| `getAttribute(nombre)` y `setAttribute(nombre, valor)` | Leen o cambian atributos HTML. Se usan, por ejemplo, con atributos `data-*` o para actualizar etiquetas accesibles. |
| `element.dataset` | Propiedad que permite leer atributos `data-*` como `data-id`, `data-url` o `data-categoria` sin procesar el HTML manualmente. |
| `document.createElement(tag)` | Crea una fila, celda, botón u otro nodo para construir grillas con datos recibidos. |
| `new Option(texto, valor)` | Crea una opción HTML para un `<select>`; se usa al actualizar la lista de productos según la categoría elegida. |
| `append`, `appendChild`, `after` y `cloneNode` | Agregan nodos al DOM o duplican una fila existente; se usan para dibujar resultados y añadir filas de productos o gastos. |
| `replaceChildren(...)` y `remove()` | Reemplazan el contenido de un contenedor o eliminan un nodo. Sirven para refrescar una grilla y quitar elementos obsoletos. |
| `element.textContent` e `innerHTML` | `textContent` muestra texto; `innerHTML` inserta marcado HTML. En general se prefiere `textContent` para texto de datos; `innerHTML` se usa donde el servidor devuelve un fragmento HTML para insertar en una lista. |
| `element.classList.add`, `remove` y `toggle` | Agregan, quitan o alternan clases CSS. Se usan para abrir/cerrar modales y marcar estados de error. |
| `element.hidden` y `element.focus()` | `hidden` muestra u oculta un elemento; `focus()` lleva el cursor al control que debe usarse a continuación. |
| `dialog.showModal()` y `dialog.close()` | Abren y cierran un elemento HTML `<dialog>`, como el detalle de una venta. |

#### Formularios y eventos de la interfaz

| Método o propiedad | Qué hace y por qué se usa |
| --- | --- |
| `event.preventDefault()` | Evita la acción automática del navegador. Se usa para validar un formulario o enviar una búsqueda con `fetch` sin recargar la página. |
| `form.reset()` y `form.requestSubmit()` | `reset()` restaura los campos; `requestSubmit()` envía el formulario respetando su validación y eventos normales. |
| `setCustomValidity(mensaje)` y `reportValidity()` | Muestran mensajes de validación propios y solicitan al navegador que presente el resultado al usuario. |
| `window.location.href` | Cambia la URL y navega a otra página. Los filtros de productos y mesas lo usan para enviar la selección al backend como parámetro GET. |
| `window.setTimeout(funcion, tiempo)` | Ejecuta una función después del tiempo indicado. Se usa después de restablecer filtros para esperar que el navegador actualice el formulario antes de volver a consultar. |
| `new Event(tipo)` y `dispatchEvent(evento)` | Crean y envían un evento desde JavaScript; se usan para actualizar controles relacionados como si el usuario los hubiera cambiado. |
| `mostrarMensajeCaja(mensaje, tipo)` y los diálogos de confirmación propios | Muestran avisos con el estilo del sistema o solicitan confirmación antes de cerrar la caja y eliminar registros. |

#### Listas, texto y datos

| Método | Qué hace y por qué se usa |
| --- | --- |
| `forEach(funcion)` | Recorre una lista para ejecutar una acción por elemento, por ejemplo agregar eventos a los botones o filas a una grilla. |
| `map(funcion)` | Convierte cada elemento de una lista en otro valor; se usa para preparar datos antes de enviarlos o mostrarlos. |
| `filter(funcion)` | Devuelve solo los elementos que cumplen una condición; se usa para restringir productos por categoría y validar gastos. |
| `find(funcion)` | Devuelve el primer elemento que cumple una condición, como encontrar la opción de un rol seleccionado. |
| `some(funcion)` | Comprueba si al menos un elemento cumple una condición; se usa para validar grupos de filas antes de guardar. |
| `reduce(funcion, inicial)` | Acumula los elementos en un resultado, por ejemplo para sumar los gastos. |
| `slice(inicio, fin)` | Obtiene una parte de una lista o texto sin modificar el original; se usa al rehacer filas de formularios. |
| `flat()` | Aplana listas anidadas; se usa para combinar mensajes de error devueltos por la API. |
| `Array.from(iterable)` y `Array.isArray(valor)` | `Array.from` convierte una colección del DOM en una lista normal; `Array.isArray` comprueba que un dato sea una lista antes de procesarlo. |
| `Object.values(objeto)` | Obtiene los valores de un objeto; se usa para reunir errores de validación recibidos del servidor. |
| `trim`, `split`, `replace`, `toLowerCase`, `includes`, `startsWith`, `join` y `toString` | Métodos de texto usados para limpiar entradas, separar fechas, normalizar comparaciones, filtrar nombres, formar mensajes y construir identificadores. |
| `RegExp.prototype.test(texto)` | Comprueba si una cadena cumple un patrón, por ejemplo la validación del nombre de un gasto. |

#### Solicitudes, almacenamiento y formato

| Método o API | Qué hace y por qué se usa |
| --- | --- |
| `fetch(url, opciones)` | Realiza una solicitud HTTP desde el navegador. Se usa para consultar caja, categorías, roles, ventas, gastos y clientes. |
| `response.json()` y `response.text()` | Interpretan la respuesta HTTP como JSON o texto HTML, según el formato que devuelve el endpoint. |
| `Promise.then()` y `Promise.catch()` | Procesan el resultado o el error de una operación asíncrona; en otros archivos se usa la sintaxis equivalente `async/await` con `try/catch`. |
| `new Error(mensaje)` | Crea un error con un mensaje para que el flujo asíncrono lo capture y muestre o registre como fallo. |
| `AbortController.abort()` | Cancela una consulta anterior cuando se inicia otra, evitando que una respuesta vieja reemplace resultados más recientes. |
| `new FormData(form).entries()` | Lee los campos de un formulario para construir los parámetros de las búsquedas. |
| `new URL(...)`, `URLSearchParams.set()` y `.toString()` | Construyen URLs y parámetros GET sin concatenar manualmente cada campo. |
| `localStorage.getItem()` y `setItem()` | Leen y guardan en el navegador los gastos que se enviarán al cierre de caja. |
| `JSON.parse()` y `JSON.stringify()` | Convierten texto JSON a datos JavaScript y viceversa, por ejemplo al guardar gastos en `localStorage`. |
| `Number`, `parseFloat`, `Number.isFinite` e `isNaN` | Convierten y verifican importes antes de operar con ellos. |
| `Number.prototype.toFixed()` | Presenta un número con una cantidad fija de decimales, especialmente importes. |
| `Intl.NumberFormat`, `Intl.DateTimeFormat` y sus métodos `.format()` | Formatean importes y fechas según la configuración regional, sin construir el formato manualmente. |
| `toLocaleString`, `toLocaleDateString` y `toLocaleTimeString` | Presentan números, fechas y horas con el formato regional configurado. |
| `new Date()`, `Date.now()` y `Math.random()` | Representan fechas y generan identificadores de gastos temporales en el navegador. |
| `console.error()` | Escribe errores y detalles técnicos en la consola, útil para diagnóstico sin reemplazar el mensaje visible al usuario. |

Las funciones propias que usan estos métodos y las acciones de sus botones están comentadas en los mismos archivos JavaScript.
