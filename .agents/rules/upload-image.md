# Procesamiento de Imágenes (UploadImage)

Este documento define el estándar obligatorio para la carga, conversión a WebP y optimización de imágenes en el backend.

## 1. Obligatoriedad de Uso de `UploadImage`
Para todo procesamiento de imágenes subidas en formularios (`$_FILES`) o URLs remotas, es **estrictamente obligatorio** utilizar la clase `UploadImage` ubicada en `libs/UploadImage.php`.

Está **prohibido** usar `move_uploaded_file()` de forma directa sin pasar por `UploadImage`.

## 2. Configuración Estándar

### A. Carga Básica con Conversión a WebP
```php
if (!empty($_FILES["modulo_image"]["tmp_name"])) {
  $uploader = (new UploadImage())
    ->file($_FILES["modulo_image"])
    ->dir(PATH_STORAGE . "/uploads/modulo")
    ->convertTo("webp")
    ->prefix("mod_");

  $res = $uploader->upload();
  if (!empty($res["success"])) {
    $modulo_image = $res["file_name"];
  } else {
    $errors["modulo_image"] = $res["message"] ?? "Error al procesar la imagen.";
  }
}
```

### B. Carga con Redimensionamiento Principal
```php
$uploader = (new UploadImage())
  ->file($_FILES["avatar"])
  ->dir(PATH_STORAGE . "/uploads/user")
  ->convertTo("webp")
  ->width(300)
  ->height(300)
  ->prefix("user_");
$res = $uploader->upload();
```

### C. Carga con Variantes de Redimensionamiento (Thumbnails / Portadas)
```php
$uploader = (new UploadImage())
  ->file($_FILES["product_image"])
  ->dir(PATH_STORAGE . "/uploads/products")
  ->convertTo("webp")
  ->prefix("prod_")
  ->resize("thumb", 150, 150)
  ->resize("medium", 600, 600);
$res = $uploader->upload();
```

## 3. Retorno del Método `upload()`
El método `upload()` retorna un arreglo asociativo con la siguiente estructura:
- `success` (bool): `true` si el procesamiento fue exitoso, `false` en caso de error.
- `message` (string): Mensaje explicativo del resultado.
- `file_name` (string): Nombre final del archivo generado en disco (ej. `mod_64a123bc.webp`).
- `variants` (array, opcional): Arreglo asociativo con los nombres y rutas de las variantes generadas.
