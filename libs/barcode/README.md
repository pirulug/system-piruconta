# BarcCode - Generador de Códigos de Barras

Librería PHP ligera para la generación de códigos de barras 1D (lineales) en múltiples formatos gráficos como PNG, JPEG, GIF y SVG, sin dependencias externas complejas.

## Requisitos

* PHP 8.0 o superior.
* Extensión PHP GD (requerida para formatos de imagen rasterizada como PNG, JPEG y GIF).

## Instalación e Inclusión

Incluir el archivo de la clase en el script donde se vaya a utilizar:

```php
require_once __DIR__ . "/BarcCode.php";

$barcode = new BarcCode();
```

## Métodos Disponibles

### 1. `output_image`

Envía los encabezados HTTP correspondientes y transmite directamente la imagen generada al navegador.

```php
$barcode->output_image(string $format, string $symbology, string $data, array $options = []): void
```

* `$format`: Formato de salida (`"png"`, `"jpg"`, `"jpeg"`, `"gif"`, `"svg"`).
* `$symbology`: Tipo de código de barras a generar.
* `$data`: Cadena de datos o texto a codificar.
* `$options`: Arreglo asociativo con opciones de configuración visual y dimensional.

### 2. `render_image`

Genera y retorna un recurso o instancia de imagen GD (`\GdImage`) para procesamiento posterior o guardado en disco.

```php
$barcode->render_image(string $symbology, string $data, array $options = []): \GdImage
```

### 3. `render_svg`

Genera y retorna el código XML del gráfico en formato vectorial SVG (`string`).

```php
$barcode->render_svg(string $symbology, string $data, array $options = []): string
```

## Simbologías Compatibles

| Simbología | Identificador (`$symbology`) | Descripción |
| :--- | :--- | :--- |
| Code 128 Auto | `"code128"` | Codificación alfanumérica estándar automática |
| Code 128 A/B/C | `"code128a"`, `"code128b"`, `"code128c"` | Subconjuntos A, B o C específicos |
| GS1-128 / EAN-128 | `"ean128"`, `"ean128a"`, `"ean128b"`, `"ean128c"` | Estándar GS1 con identificadores de aplicación |
| EAN-13 | `"ean13"`, `"ean13pad"`, `"ean13nopad"` | Código comercial europeo de 13 dígitos |
| EAN-8 | `"ean8"` | Código comercial corto de 8 dígitos |
| UPC-A | `"upca"` | Código comercial universal estándar de 12 dígitos |
| UPC-E | `"upce"` | Versión reducida de UPC para envases pequeños |
| Code 39 | `"code39"` | Código alfanumérico estándar industrial |
| Code 39 Full ASCII | `"code39ascii"` | Soporte para todo el conjunto ASCII extendido |
| Code 93 | `"code93"`, `"code93ascii"` | Código de alta densidad y mayor seguridad |
| Codabar | `"codabar"` | Usado en bibliotecas, bancos de sangre y envíos |
| ITF / ITF-14 | `"itf"`, `"itf14"` | Interleaved 2 of 5 para empaques y logística |

## Opciones de Configuración

Las opciones se configuran mediante un arreglo asociativo:

| Opción | Tipo | Por Defecto | Descripción |
| :--- | :--- | :--- | :--- |
| `bc` | string | `"FFF"` (o `"white"`) | Color de fondo (hexadecimal de 3, 6 u 8 dígitos o nombre en SVG). |
| `tc` | string | `"000"` (o `"black"`) | Color del texto de la etiqueta inferior. |
| `ts` | int | `1` (GD) / `10` (SVG) | Tamaño de la fuente del texto. |
| `th` | int | `10` | Espacio o altura asignada al texto. |
| `tf` | string | `"monospace"` | Familia tipográfica para la salida SVG. |
| `sf` | float | `1` | Factor de escala general (ancho y alto). |
| `sx` | float | `1` | Escala horizontal independiente. |
| `sy` | float | `1` | Escala vertical independiente. |
| `p` | int | `10` | Padding general en píxeles. |
| `pv`, `ph` | int | `10` | Padding vertical / horizontal independiente. |
| `pt`, `pb`, `pl`, `pr` | int | `10` | Padding individual (arriba, abajo, izquierda, derecha). |
| `w` | int | Automático | Ancho total forzado de la imagen en píxeles. |
| `h` | int | Automático | Alto total forzado de la imagen en píxeles. |
| `wm` | int | `1` | Ancho del módulo o barra base. |
| `ww` | int | `3` | Ancho de barra ancha (en simbologías como Code 39 o ITF). |
| `wn` | int | `1` | Ancho de barra estrecha. |
| `wq` | int | `1` | Ancho de zona de silencio (quiet zone). |

## Ejemplos de Uso

### Ejemplo 1: Salida directa al navegador como PNG

```php
<?php
require_once __DIR__ . "/libs/barcode/BarcCode.php";

$barcode = new BarcCode();
$barcode->output_image("png", "code128", "PRODUCT-987654", [
  "sf" => 2,
  "bc" => "FFFFFF",
  "tc" => "000000"
]);
```

### Ejemplo 2: Guardar código de barras como archivo PNG en disco

```php
<?php
require_once __DIR__ . "/libs/barcode/BarcCode.php";

$barcode = new BarcCode();
$image   = $barcode->render_image("ean13", "7751234567890", [
  "sf" => 2,
  "p"  => 15
]);

$destination = __DIR__ . "/storage/uploads/barcode_7751234567890.png";
imagepng($image, $destination);
```

### Ejemplo 3: Incrustar SVG directamente en una vista HTML

```php
<?php
require_once __DIR__ . "/libs/barcode/BarcCode.php";

$barcode = new BarcCode();
$svg     = $barcode->render_svg("code128", "INV-2026-001", [
  "sf" => 1.5,
  "bc" => "transparent",
  "tc" => "#333333"
]);
?>
<div class="barcode-container">
  <?= $svg ?>
</div>
```
