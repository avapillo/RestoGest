# Seeders

Un **seeder** es una clase de Laravel que carga datos iniciales o de prueba en la base de datos. Sirve, por ejemplo, para crear tipos de pago, estados de pedidos o usuarios predeterminados.

## Crear un seeder

En la terminal, desde la carpeta del proyecto:

```bash
php artisan make:seeder NombreSeeder
```

Laravel crea el archivo en `database/seeders`. Dentro del método `run()` se agregan los datos que se quieren guardar. Por ejemplo:

```php
use Illuminate\Support\Facades\DB;

public function run(): void
{
    DB::table('estados')->updateOrInsert(
        ['estado' => 'Listo'],
        ['estado' => 'Listo']
    );
}
```

`updateOrInsert` evita duplicar el registro si se ejecuta el seeder más de una vez.

## Ejecutar un seeder

Para ejecutar uno específico:

```bash
php artisan db:seed --class=NombreSeeder
```

Para ejecutar los seeders registrados en `DatabaseSeeder`:

```bash
php artisan db:seed
```

Para que un seeder se ejecute con `db:seed`, hay que agregar su clase a la lista de `call()` dentro de `database/seeders/DatabaseSeeder.php`.

