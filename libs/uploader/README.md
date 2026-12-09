# Librerías de Carga y Procesamiento de Medios (Upload Suite)

Conjunto de clases en PHP para la gestión, validación, redimensionamiento, conversión y optimización de imágenes y archivos, así como la generación automatizada de sets de favicons multiplataforma.

## Estructura del Módulo

* `UploadImage.php`: Carga y procesamiento avanzado de imágenes (redimensionamiento, variantes, optimización, conversión a WebP y descarga por URL).
* `UploadFile.php`: Carga genérica y segura de archivos y documentos (PDF, DOCX, XLSX, ZIP, etc.).
* `FaviconGenerator.php`: Generador de favicons y manifiestos para navegadores modernos, iOS, Android y Windows con sistema de control de caché por hash.

## Requisitos del Sistema

* PHP 8.0 o superior.
* Extensión PHP GD habilitada.
* Extensión PHP Imagick (opcional, recomendada para redimensionamiento de alta calidad y generación de archivos `.ico` multi-resolución).

## 1. UploadImage

Clase con interfaz fluida (Fluent API) para gestionar la subida de imágenes desde formularios o URLs remotas.

### Métodos de Configuración

| Método | Tipo Parámetro | Descripción |
| :--- | :--- | :--- |
| `file(array $file)` | `$_FILES["campo"]` | Asigna el archivo enviado desde un formulario. |
| `url(string $url)` | string | Asigna una URL remota para descargar la imagen directamente. |
| `dir(string $dir)` | string | Ruta del directorio donde se guardará la imagen. |
| `supported(array $types)` | array | Extensiones válidas (por defecto: `["jpg", "jpeg", "png", "webp"]`). |
| `maxSize(int $bytes)` | int | Tamaño máximo permitido en bytes (por defecto: 2 MB / `2097152`). |
| `convertTo(?string $ext)` | string | Formato final de conversión (ej: `"webp"`, `"jpg"`, `"png"`). |
| `optimize(int $value)` | int | Nivel de calidad entre 0 (menor calidad/peso) y 10 (máxima calidad). |
| `fileName(string $name)` | string | Nombre personalizado sin extensión. |
| `prefix(string $prefix)` | string | Prefijo para nombres automáticos (por defecto: `"img_"`). |
| `width(int $width)` | int | Ancho principal para la imagen original. |
| `height(int $height)` | int | Alto principal para la imagen original. |
| `resize(string $key, int $w, int $h)` | string, int, int | Registra una variante secundaria (ej: `"thumb"`, 150, 150). |
| `upload()` | ninguno | Procesa y guarda la imagen retornando un arreglo de respuesta. |

### Respuesta de `upload()`

```php
[
  "success"   => true,
  "message"   => "Imagen procesada correctamente.",
  "file_name" => "img_6500abc123.webp",
  "file_path" => "/ruta/completa/img_6500abc123.webp",
  "resized"   => [
    "thumb" => [
      "file" => "thumb_img_6500abc123.webp",
      "path" => "/ruta/completa/thumb_img_6500abc123.webp"
    ]
  ]
]
```

### Ejemplos de Uso - UploadImage

#### A. Carga, conversión a WebP y creación de miniatura

```php
<?php
require_once __DIR__ . "/libs/upload-image/UploadImage.php";

$uploader = new UploadImage();
$result   = $uploader
  ->file($_FILES["user_avatar"])
  ->dir(__DIR__ . "/storage/uploads/avatars")
  ->convertTo("webp")
  ->optimize(8)
  ->resize("thumb", 150, 150)
  ->resize("cover", 800, 400)
  ->upload();

if ($result["success"]) {
  $main_image  = $result["file_name"];
  $thumb_image = $result["resized"]["thumb"]["file"];
} else {
  $error_message = $result["message"];
}
```

#### B. Descargar y procesar imagen desde URL remota

```php
<?php
require_once __DIR__ . "/libs/upload-image/UploadImage.php";

$uploader = new UploadImage();
$result   = $uploader
  ->url("https://ejemplo.com/imagenes/foto.jpg")
  ->dir(__DIR__ . "/storage/uploads/products")
  ->convertTo("webp")
  ->prefix("prod_")
  ->optimize(7)
  ->upload();
```

## 2. UploadFile

Clase orientada a la carga segura de archivos y documentos (PDF, hojas de cálculo, archivos comprimidos, etc.).

### Métodos de Configuración

| Método | Tipo Parámetro | Descripción |
| :--- | :--- | :--- |
| `file(array $file)` | `$_FILES["campo"]` | Archivo recibido por `$_FILES`. |
| `dir(string $dir)` | string | Directorio de almacenamiento. |
| `allowedTypes(array $types)` | array | Extensiones autorizadas (por defecto: `["pdf", "docx", "xlsx", "txt"]`). |
| `maxSize(int $bytes)` | int | Límite de peso en bytes (por defecto: 5 MB / `5242880`). |
| `name(string $name)` | string | Nombre personalizado deseado. |
| `prefix(string $prefix)` | string | Prefijo adjunto al nombre de archivo. |
| `unique()` | ninguno | Genera un nombre único con prefijo `file_` mediante `uniqid()`. |
| `hash()` | ninguno | Nombra el archivo utilizando el hash SHA1 de su contenido binario. |
| `upload()` | ninguno | Ejecuta la validación y movimiento del archivo. |

### Ejemplo de Uso - UploadFile

```php
<?php
require_once __DIR__ . "/libs/upload-image/UploadFile.php";

$fileUploader = new UploadFile();
$response     = $fileUploader
  ->file($_FILES["contract_doc"])
  ->dir(__DIR__ . "/storage/uploads/contracts")
  ->allowedTypes(["pdf", "docx"])
  ->maxSize(10485760) // 10 MB
  ->hash()
  ->upload();

if ($response["success"]) {
  $uploaded_name = $response["file_name"];
  $full_path     = $response["file_path"];
}
```

## 3. FaviconGenerator

Genera el paquete completo de iconos de aplicación a partir de un archivo PNG cuadrado de alta resolución (preferiblemente 512x512 px o superior).

### Archivos Generados

1. `android-chrome-192x192-{hash}.png` (Dispositivos Android)
2. `android-chrome-512x512-{hash}.png` (Pantallas de inicio y splash screens)
3. `apple-touch-icon-{hash}.png` (Dispositivos iOS / Apple de 180x180 px)
4. `favicon-16x16-{hash}.png` (Icono estándar de pestaña de navegador)
5. `favicon-32x32-{hash}.png` (Icono estándar de navegador en alta densidad)
6. `favicon-{hash}.ico` (Archivo ICO multicapa con resoluciones 16, 32, 48, 64 y 128 px)
7. `site-{hash}.webmanifest` (Manifiesto web JSON para PWA)

### Ejemplo de Uso - FaviconGenerator

```php
<?php
require_once __DIR__ . "/libs/upload-image/FaviconGenerator.php";

try {
  $generator      = new FaviconGenerator(__DIR__ . "/storage/uploads/site_icons");
  $generatedIcons = $generator->generate(__DIR__ . "/storage/temp/logo_512.png");

  // Acceso a los nombres generados
  $ico_file  = $generatedIcons["favicon.ico"];
  $icon_16   = $generatedIcons["favicon-16x16"];
  $icon_32   = $generatedIcons["favicon-32x32"];
  $apple_icon = $generatedIcons["apple-touch-icon"];
  $manifest  = $generatedIcons["webmanifest"];
} catch (Exception $e) {
  echo "Error: " . $e->getMessage();
}
```
