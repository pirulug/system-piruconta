# QRCode - Generador de Códigos QR

Librería PHP para la generación de códigos QR bidimensionales (Quick Response Code) en formato PNG utilizando la extensión GD.

## Requisitos

* PHP 8.0 o superior.
* Extensión PHP GD habilitada.

## Instalación e Inclusión

Incluir el archivo de la clase e instanciar el objeto pasando el contenido a codificar y las opciones deseadas:

```php
require_once __DIR__ . "/QRCode.php";

$qrcode = new QRCode("https://ejemplo.com", [
  "s"  => "qrm",
  "sf" => 4
]);
```

## Métodos Disponibles

### 1. `__construct`

Inicializa la instancia con los datos a codificar y el arreglo de configuración.

```php
public function __construct(string $data, array $options = [])
```

* `$data`: Texto, URL o contenido a codificar dentro del código QR.
* `$options`: Arreglo asociativo con opciones de corrección de error, tamaño, escala y colores.

### 2. `output_image`

Envía los encabezados HTTP correspondientes (`Content-Type: image/png`) y renderiza directamente la imagen PNG en el flujo de salida del navegador.

```php
public function output_image(): void
```

### 3. `render_image`

Genera y retorna un recurso o instancia de imagen GD (`\GdImage`) para manipulación avanzada, guardado en disco o conversión a Base64.

```php
public function render_image(): \GdImage
```

## Niveles de Corrección de Error (`s`)

El parámetro `s` define el nivel de tolerancia y recuperación de datos dañados o cubiertos del código QR:

| Valor | Nivel | Capacidad de Recuperación Aprox. |
| :--- | :--- | :--- |
| `"qrl"` | Low (L) | ~7% de daño recuperable (predeterminado) |
| `"qrm"` | Medium (M) | ~15% de daño recuperable |
| `"qrq"` | Quartile (Q) | ~25% de daño recuperable |
| `"qrh"` | High (H) | ~30% de daño recuperable |

## Opciones de Configuración

| Opción | Tipo | Por Defecto | Descripción |
| :--- | :--- | :--- | :--- |
| `s` | string | `"qrl"` | Nivel de corrección de error (`"qrl"`, `"qrm"`, `"qrq"`, `"qrh"`). |
| `bc` | string | `"FFFFFF"` | Color de fondo en formato hexadecimal (6 dígitos). |
| `fc` | string | `"000000"` | Color de los módulos (patrón QR) en formato hexadecimal (6 dígitos). |
| `sf` | float | `4` | Factor de escala o tamaño de zoom de los módulos. |
| `sx`, `sy` | float | `4` | Factor de escala horizontal / vertical independiente. |
| `p` | int | `0` | Margen o padding general exterior en píxeles. |
| `pv`, `ph` | int | `0` | Padding vertical / horizontal independiente. |
| `pt`, `pb`, `pl`, `pr` | int | `0` | Padding individual (arriba, abajo, izquierda, derecha). |
| `w`, `h` | int | Automático | Ancho y alto forzado total en píxeles. |
| `md` | float | `1` | Densidad del módulo (valor entre `0.1` y `1.0` para espaciado de puntos). |
| `wm` | int | `1` | Ancho base del módulo. |
| `wq` | int | `1` | Multiplicador de zona de silencio. |

## Ejemplos de Uso

### Ejemplo 1: Salida directa al navegador como imagen PNG

```php
<?php
require_once __DIR__ . "/libs/qrcode/QRCode.php";

$data   = "https://ejemplo.com/factura/12345";
$qrcode = new QRCode($data, [
  "s"  => "qrm",
  "sf" => 5,
  "p"  => 10
]);

$qrcode->output_image();
```

### Ejemplo 2: Guardar el código QR como archivo en disco

```php
<?php
require_once __DIR__ . "/libs/qrcode/QRCode.php";

$data   = "WIFI:S:MiRed;T:WPA;P:MiPasswordSegura;;";
$qrcode = new QRCode($data, [
  "s"  => "qrh",
  "sf" => 6,
  "p"  => 15
]);

$image = $qrcode->render_image();
$path  = __DIR__ . "/storage/uploads/qr_wifi.png";

imagepng($image, $path);
```

### Ejemplo 3: Generar Data URI en Base64 para incrustar en HTML

```php
<?php
require_once __DIR__ . "/libs/qrcode/QRCode.php";

$qrcode = new QRCode("https://ejemplo.com/perfil/usuario-42", [
  "s"  => "qrm",
  "sf" => 4,
  "fc" => "0055FF",
  "bc" => "FFFFFF",
  "p"  => 8
]);

$image = $qrcode->render_image();

ob_start();
imagepng($image);
$image_data = ob_get_clean();

$base64_qr = "data:image/png;base64," . base64_encode($image_data);
?>

<img src="<?= $base64_qr ?>" alt="Código QR" class="img-fluid rounded" />
```
