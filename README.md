# Extraer los datos de una factura con OCR e IA en Laravel

La aplicación de Café Lontra, una cafetería inventada de Vigo, para registrar las facturas que le mandan sus proveedores. Subes el PDF o una foto de la factura, Claude la lee y devuelve sus datos con la forma exacta de un esquema JSON, y la aplicación los comprueba con código antes de dejarte guardarla:

- El NIF del emisor y del cliente, con su carácter de control, ya sea un DNI, un NIE o el NIF de una sociedad. Su composición está en los [artículos 19 y 20 del Real Decreto 1065/2007](https://www.boe.es/buscar/act.php?id=BOE-A-2007-15984#a19) y en la [Orden EHA/451/2008](https://www.boe.es/buscar/act.php?id=BOE-A-2008-3580).
- Que la factura vaya a nombre de la cafetería.
- Que cada línea sea la cantidad por el precio, que las líneas sumen la base imponible, que el IVA sea uno de los tipos vigentes ([artículos 90](https://www.boe.es/buscar/act.php?id=BOE-A-1992-28740#a90) y [91](https://www.boe.es/buscar/act.php?id=BOE-A-1992-28740#a91) de la Ley del IVA) y cuadre con la base, y que la base más el IVA sea el total.
- Que las fechas existan y no sean posteriores a hoy.
- Que no esté ya guardada otra factura con el mismo número del mismo emisor.

Lo que no cuadra sale en rojo en la pantalla de revisión, con el documento al lado, y el botón de guardar no se activa hasta que se corrige. El modelo lee y el código decide: el prompt le pide copiar cada dato tal como aparece, aunque esté mal, porque las cuentas las hace la aplicación.

Está hecho con Laravel 13 y Livewire 4, con las pantallas como componentes de un solo archivo y Tailwind para los estilos. La llamada a Claude va por el cliente HTTP de Laravel, sin SDK, y usa [salidas estructuradas](https://platform.claude.com/docs/en/build-with-claude/structured-outputs). La interfaz usa tres paquetes de [Edu Lázaro](https://github.com/edulazaro): [Wiretables](https://github.com/edulazaro/wiretables) para el listado, [Wiremodal](https://github.com/edulazaro/wiremodal) para confirmar al descartar y [Wiretoast](https://github.com/edulazaro/wiretoast) para los avisos.

El tutorial completo, paso a paso, está en Neoguias: [Cómo extraer los datos de una factura con OCR e IA en Laravel](https://www.neoguias.com/extraer-datos-facturas-ia-laravel/).

## Cómo arrancarlo

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
npm install && npm run build
php artisan serve
```

Pon tu clave de la API de Anthropic en `ANTHROPIC_API_KEY`, dentro de `.env`, y abre `http://localhost:8000`. El modelo es `claude-haiku-5-5`; puedes cambiarlo con `INVOICES_MODEL`.

Los tests no llaman a la API: simulan la respuesta de Claude con `Http::fake()`.

```bash
php artisan test
```

Requiere PHP 8.3 y Node 20 o superior.

## Facturas de ejemplo

En [`samples`](samples) hay cuatro facturas inventadas, igual que las empresas y las personas que aparecen en ellas. Tres son PDF y la cuarta es una foto con ruido, girada y con una arruga. La de Limpezas Ría lleva a propósito un NIF con el carácter de control equivocado, para ver cómo lo detecta la revisión.

Con esas cuatro facturas, Claude Haiku 5.5 leyó bien los 100 campos en dos pasadas seguidas. Cada PDF gastó unos 3.700 tokens de entrada y la foto unos 5.300, menos de una décima de céntimo de dólar por factura.

## Dónde está cada cosa

- [`app/Invoices/InvoiceExtractor.php`](app/Invoices/InvoiceExtractor.php): la llamada a Claude, con el PDF como documento o la foto como imagen, y el prompt.
- [`app/Invoices/InvoiceSchema.php`](app/Invoices/InvoiceSchema.php): el esquema JSON estricto de la respuesta.
- [`app/Invoices/InvoiceValidator.php`](app/Invoices/InvoiceValidator.php): las comprobaciones de los NIF, las fechas y las cuentas.
- [`app/Support/TaxId.php`](app/Support/TaxId.php) y [`app/Support/Amount.php`](app/Support/Amount.php): el carácter de control de los NIF y los importes escritos con coma decimal.
- [`app/Livewire/Forms/InvoiceForm.php`](app/Livewire/Forms/InvoiceForm.php): el formulario de revisión, que guarda la factura en céntimos y apunta qué campos corrigió una persona.
- [`resources/views/pages`](resources/views/pages): las pantallas, que son el listado, la subida y la revisión.
- [`config/invoices.php`](config/invoices.php): la empresa que recibe las facturas, los tipos de IVA, el modelo y su precio.
- [`tests`](tests): los NIF, los importes, las comprobaciones y la subida, revisión y guardado con Claude simulado.

## Aviso

Es un ejemplo para aprender. Solo admite facturas con un único tipo de IVA y NIF españoles, y no contempla retenciones de IRPF, recargo de equivalencia ni facturas rectificativas. Si el error está en la propia factura, lo que toca es pedir al proveedor una rectificativa ([artículo 15 del Real Decreto 1619/2012](https://www.boe.es/buscar/act.php?id=BOE-A-2012-14696#a15)).

## Autor

Creado por [Edu Lázaro](https://edulazaro.com) para [Neoguias](https://www.neoguias.com).

## Licencia

Este ejemplo es software libre con [licencia MIT](LICENSE).
