# CLAUDE.md

Este archivo da contexto a Claude Code para trabajar en este proyecto. Léelo antes de hacer cambios.

## Qué es esto

Ecommerce para una tienda de café, cacao, chocolates y bebidas probióticas (mercado peruano). Catálogo de productos, carrito, checkout que deriva el pedido a WhatsApp, libro de reclamaciones (obligatorio en Perú) y panel de administración.

## Stack

- **Backend:** Laravel 11, PHP 8.2
- **Frontend/UI reactiva:** Livewire 3 (componentes de carrito, checkout, detalle de producto)
- **Admin panel:** Filament 3.2
- **Auth API:** Laravel Sanctum (instalado, sin uso evidente todavía en el flujo público)
- **Build:** Vite 7 + Tailwind CSS 4
- **CSS de las vistas públicas:** OJO — las vistas Blade (`tienda.blade.php`, `product-detail.blade.php`, `matchmaker.blade.php`, etc.) usan clases de **Bootstrap** (`btn`, `d-flex`, `container`, etc.) aunque el proyecto tiene Tailwind instalado. Antes de escribir HTML/CSS nuevo, revisa qué convención sigue la vista que estás tocando — no asumas Tailwind en todo el frontend público.
- **Base de datos local:** SQLite (`database/database.sqlite`)
- **Testing:** PHPUnit — actualmente solo hay tests de ejemplo (`ExampleTest.php`), no hay cobertura real todavía.

## Modelo de dominio

| Modelo | Rol |
|---|---|
| `Product` | Producto del catálogo. Campos JSON: `images`, `features`, `variants`, `badges`. Tiene `brand`, `price` base, `is_active`. |
| `Category` | Categoría de producto (`slug`, `is_active`, `description`). |
| `Order` / `OrderItem` | Modelos de pedido con SoftDeletes, existen y se gestionan desde el panel Filament — **pero el flujo público de checkout NO los usa** (ver sección "Cosas no obvias" abajo). |
| `Reclamo` | Libro de reclamaciones (requisito legal en Perú: reclamo/queja, código de seguimiento `REC-YYYY-XXXX`). |
| `User` | Autenticación + acceso al panel Filament (`FilamentUser`, `canAccessPanel` retorna `true` para cualquier usuario autenticado — no hay control de roles todavía). |

### Sobre `variants` (JSON en `products`)
Es un array de objetos `{name, price}`. Se usa para variaciones de presentación (ej. tamaños/presentaciones distintas de un mismo producto — típico en café/cacao a granel). El precio mostrado y cobrado depende de la variante seleccionada, no solo del `price` base del producto.

## Cosas no obvias del flujo actual (importante para no romper nada)

1. **El carrito vive en la sesión (`session('cart')`), no en base de datos.** La clave de cada ítem es `"{product_id}-{nombreVarianteSinEspacios}"` (o solo `product_id` si no hay variante). Tres componentes Livewire leen/escriben esa misma sesión: `ProductDetail` (dispara evento `addToCart`), `CartCounter` (escucha `addToCart`/`removeFromCart` y escribe la sesión), `CartComponent` (pantalla `/carrito`). Si tocas la lógica de carrito, hay que mantener sincronizados los tres.

2. **El checkout NO crea un registro en `orders`.** `Checkout::procesarPedido()` arma un mensaje de texto y genera un link de WhatsApp (`api.whatsapp.com/send?phone=...`), limpia la sesión del carrito y muestra una pantalla de éxito con un número de orden **generado al vuelo** (`#H-XXXXX`, no persistido). Es decir: **el modelo `Order`/`OrderItem` y el `OrderResource` de Filament existen pero hoy están desconectados del flujo de compra real.** Si el negocio pide "guardar los pedidos en el sistema", ese es el gap a cerrar — no asumas que ya está conectado.

3. El número de WhatsApp de destino está **hardcodeado** en `Checkout.php` (`$numeroWhatsApp = '51993648437'`). Si cambia, hay que tocar código, no hay panel de configuración para esto.

4. La ruta `/tienda` referencia `orderBy('is_featured', ...)` como opción de orden "relevantes", pero **no existe columna `is_featured`** en la migración de `products` que revisé. Verificar si esto rompe al usarse esa opción de orden antes de tocarla.

5. `Product::variants`, `features`, `images` (JSON) **no están expuestos en el formulario de Filament** (`ProductForm.php` solo maneja `category_id`, `brand`, `name`, `slug`, `description`, `price`, `image` único, `is_active`, `badges`). Si el admin necesita editar variantes/galería de imágenes/características desde el panel, hay que agregarlas al `Schema` — hoy probablemente se cargan por seeder/tinker/directo en BD.

6. `Sanctum` está instalado pero no vi uso evidente (ni rutas API, ni tokens) — puede ser scaffolding sin usar todavía.

## Comandos

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite   # si no existe
php artisan migrate
php artisan db:seed              # crea un usuario de prueba (test@example.com)

npm run dev                      # Vite en desarrollo
php artisan serve                # servidor local

php artisan test                 # PHPUnit (solo tests de ejemplo por ahora)
```

Acceso al panel admin (Filament): cualquier usuario autenticado puede entrar (`canAccessPanel` siempre retorna `true`), no hay roles/permisos diferenciados todavía.

## Estructura relevante

```
app/
  Livewire/          → CartComponent, CartCounter, Checkout, ProductDetail
  Filament/
    Resources/        → CategoryResource, ProductResource, OrderResource
    Widgets/           → StatsOverview
  Models/             → Category, Product, Order, OrderItem, Reclamo, User
  Http/Controllers/  → ReclamoController (libro de reclamaciones)
database/migrations/  → esquema incremental, revisar antes de asumir columnas
resources/views/
  livewire/           → vistas de los componentes Livewire
  admin/reclamos.blade.php → vista simple de reclamos (no Filament)
routes/web.php        → todas las rutas públicas + admin.reclamos
```

## Convenciones observadas

- Mensajes de validación y UI en **español** (Perú: soles "S/", DNI, distrito/provincia, Yape como método de pago).
- `$guarded = []` en la mayoría de modelos (mass assignment abierto) — excepto `Reclamo` y `User` que usan `$fillable`. Ten cuidado si agregas mass assignment nuevo: revisa qué patrón sigue el modelo que estés tocando.
- Zona de envío: diferencia costo Lima (S/10) vs Provincia (S/15), hardcodeado en `Checkout.php`.
- **Nunca usar un borde de acento en un solo lado** (ej. `border-left` de 3px en un color de marca para marcar un ítem activo/seleccionado), sin importar el color. Cuando un elemento necesite un borde de acento, debe ser un borde completo en los 4 lados (`border`, no `border-left`/`border-right`/`border-top`/`border-bottom` sueltos). Esto no aplica a bordes estructurales neutros (divisores, `hr`, separadores de columna) que no representan un acento/estado — esos sí pueden ser de un solo lado.

## Qué falta / deuda técnica visible

- Sin tests reales (solo ejemplos default de Laravel).
- Checkout no persiste pedidos en BD (ver punto 2 arriba) — el `OrderResource` de Filament hoy se llenaría solo manualmente.
- Sin control de roles en el panel Filament (todo usuario autenticado entra).
- Posible referencia rota a `is_featured` en filtro de orden de `/tienda`.
- README es el genérico de Laravel, no documenta el proyecto real (por eso este archivo).

**Style**
No debes tener codigo css dentro del html.

## Comentarios: usar la sintaxis del contexto en el que estás, nunca la de otro

Bug real, encontrado repetidas veces en este proyecto (rompe compilación/runtime en algunos casos, dispara falsos positivos de linter/IDE en otros). Blade, HTML y JS tienen 3 sintaxis de comentario distintas (`{{-- --}}`, `<!-- -->`, `//`/`/* */`) y **mezclarlas causa problemas reales**, no solo cosméticos:

1. **Nunca escribas texto con forma de directiva Blade (`@foreach(...)`, `@js(...)`, etc.) o de componente Blade (`<x-nombre-componente>`) dentro de un comentario `//` de JS, aunque sea dentro de un `<script>`.** El compilador de Blade hace matching por texto sobre TODO el archivo, sin saber que está "dentro de un comentario JS" — lo compila como si fuera código real. Ya pasó 3+ veces: `@foreach` en un comentario rompió la compilación ("Malformed @foreach statement"), `@js(...)` se compiló a `Js::from(...)->toHtml()` y tronó en runtime (PHP 8.1 interpretó `...` como first-class-callable), y `<x-toast-card />` en un comentario se expandió de verdad dentro de un atributo `x-data`, rompiéndolo. Si necesitás mencionar una de estas cosas en un comentario, reformulá para no escribir el patrón literal (ej. "el componente toast-card" en vez de `<x-toast-card />`).

2. **Nunca uses un comentario Blade `{{-- --}}` dentro del cuerpo de un `<script>`.** Blade lo compila y lo quita del HTML antes de llegar al navegador, así que en runtime no rompe nada -- pero cualquier herramienta consciente de JS (el propio editor, un linter) parsea el contenido de `<script>...</script>` como JavaScript real, y `{{-- texto --}}` no es sintaxis JS válida ahí -- dispara "Unexpected keyword or identifier" u otros errores marcados en rojo, de forma consistente, no intermitente. Dentro de un `<script>` (esté envuelto en `@script`/`@endscript` o no) usá siempre `//` o `/* */`.

3. **Un `"` (comilla doble) suelto dentro de un comentario `//` que vive DENTRO de un atributo HTML (`x-data="..."`, `x-on:evento="..."`, etc.) rompe el HTML**, aunque sea válido como comentario JS. El parser HTML del navegador no entiende comentarios JS, solo busca la siguiente comilla sin escapar para cerrar el atributo -- así que ese `"` corta el atributo ahí mismo y todo lo que sigue se renderiza como texto suelto en la página. Si necesitás una frase entre comillas dentro de un comentario que vive en uno de estos atributos, usá comillas simples (`'así'`), nunca dobles.

4. Los comentarios `{{-- --}}` (fuera de un `<script>`) y los comentarios `//`/`/* */` (dentro de uno) SÍ son seguros con cualquier contenido -- incluyendo `@directivas`, `<x-componentes>`, o comillas dobles -- porque cada uno vive en el contexto que sabe ignorarlo (Blade los stripea antes de compilar; el navegador nunca ve el contenido de `<script>` como HTML). El problema es siempre mezclar la sintaxis de un contexto dentro de otro.

**Antes de dar por "falso positivo del IDE" un error marcado en rojo sobre un comentario: revisá primero si ese comentario cae en alguno de los 3 casos de arriba** (especialmente el 2, que es el único de los tres que el propio IDE detecta de forma consistente en vez de intermitente) antes de asumir que es ruido del language server.

---
**Nota para Claude:** antes de asumir que un flujo está "completo" (especialmente pedidos/pagos), revisa el código real — varias piezas del dominio (Order, Sanctum, is_featured) están presentes pero no necesariamente conectadas al flujo público.