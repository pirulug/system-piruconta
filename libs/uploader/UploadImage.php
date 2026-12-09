<?php

/**
 * UploadImage
 *
 * Clase encargada de la carga, validación y procesamiento avanzado de imágenes.
 * Soporta conversión de formatos, optimización de calidad, redimensionamiento
 * (proporcional o recorte) y descarga desde URLs remotas.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class UploadImage {
  // --------------------------------------------------------------------------
  // PROPIEDADES DE ESTADO
  // --------------------------------------------------------------------------

  private ?array $file = null;
  private ?string $fileUrl = null;
  private string $uploadDir;
  private array $supported = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'avif'];
  private int $maxSize = 2097152;
  private ?string $convertTo = null;
  private int $quality = 7;
  private ?string $fileName = null;
  private string $prefix = 'img_';
  private array $resizeVariants = [];
  private ?int $mainWidth = null;
  private ?int $mainHeight = null;

  // --------------------------------------------------------------------------
  // SECCIÓN: CONFIGURACIÓN (FLUENT API)
  // --------------------------------------------------------------------------

  /**
   * Asigna el archivo proveniente de $_FILES.
   */
  public function file(array $file): self {
    $this->file = $file;
    return $this;
  }

  /**
   * Asigna una URL remota para descargar la imagen.
   */
  public function url(string $url): self {
    $this->fileUrl = $url;
    return $this;
  }

  /**
   * Define el directorio de destino.
   */
  public function dir(string $dir): self {
    $this->uploadDir = rtrim($dir, '/');
    return $this;
  }

  /**
   * Define las extensiones soportadas.
   */
  public function supported(array $types): self {
    $this->supported = $types;
    return $this;
  }

  /**
   * Define el tamaño máximo permitido.
   */
  public function maxSize(int $bytes): self {
    $this->maxSize = $bytes;
    return $this;
  }

  /**
   * Define el formato al que se debe convertir la imagen (ej: webp).
   */
  public function convertTo(?string $ext): self {
    $this->convertTo = $ext;
    return $this;
  }

  /**
   * Define el nivel de optimización/calidad (0-10).
   */
  public function optimize(int $value): self {
    $this->quality = max(0, min(10, $value));
    return $this;
  }

  /**
   * Define un nombre de archivo personalizado.
   */
  public function fileName(string $name): self {
    $this->fileName = $name;
    return $this;
  }

  /**
   * Define un prefijo para el nombre final.
   */
  public function prefix(string $prefix): self {
    $this->prefix = $prefix;
    return $this;
  }

  /**
   * Registra una variante de redimensionamiento (ej: thumbnail, cover).
   */
  public function resize(string $key, int $width, int $height): self {
    $this->resizeVariants[$key] = [$width, $height];
    return $this;
  }

  /**
   * Define el ancho principal para la imagen original.
   */
  public function width(int $width): self {
    $this->mainWidth = $width;
    return $this;
  }

  /**
   * Define el alto principal para la imagen original.
   */
  public function height(int $height): self {
    $this->mainHeight = $height;
    return $this;
  }

  // --------------------------------------------------------------------------
  // SECCIÓN: PROCESAMIENTO
  // --------------------------------------------------------------------------

  /**
   * Ejecuta el flujo completo de carga, descarga, redimensionamiento y guardado.
   *
   * @return array Resultado del proceso.
   */
  public function upload(): array {
    if (!$this->file && !$this->fileUrl) {
      return ['success' => false, 'message' => 'No se recibió archivo ni URL.'];
    }

    if (!is_dir($this->uploadDir)) {
      mkdir($this->uploadDir, 0777, true);
    }

    if ($this->fileUrl) {
      $temp = $this->downloadFromUrl($this->fileUrl);
      if (!$temp['success']) {
        return $temp;
      }
      $tempPath = $temp['tmp'];
      $ext      = $temp['ext'];
    } else {
      if ($this->file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error al subir el archivo.'];
      }

      if ($this->file['size'] > $this->maxSize) {
        return ['success' => false, 'message' => 'El archivo supera el máximo permitido.'];
      }

      $info = pathinfo($this->file['name']);
      $ext  = strtolower($info['extension'] ?? '');

      if (!in_array($ext, $this->supported, true)) {
        return ['success' => false, 'message' => "Extensión .$ext no permitida."];
      }

      $tempPath = $this->uploadDir . '/temp_' . uniqid() . '.' . $ext;
      if (is_uploaded_file($this->file['tmp_name'])) {
        move_uploaded_file($this->file['tmp_name'], $tempPath);
      } else {
        copy($this->file['tmp_name'], $tempPath);
      }
    }

    $finalExt  = $this->convertTo ?: $ext;
    $name      = $this->fileName ?: uniqid($this->prefix, true);
    $name      = preg_replace('/\./', '', $name) . '.' . $finalExt;
    $finalPath = $this->uploadDir . '/' . $name;

    if ($this->mainWidth || $this->mainHeight) {
      $this->resizeImage(
        $tempPath,
        $tempPath,
        $this->mainWidth ?? 0,
        $this->mainHeight ?? 0,
        $this->quality
      );
    }

    $main = $this->processImage($tempPath, $finalPath, $finalExt, $this->quality);

    if (!$main['success']) {
      @unlink($tempPath);
      return $main;
    }

    $variants = [];

    foreach ($this->resizeVariants as $key => [$w, $h]) {
      $variantPath = $this->uploadDir . '/' . $key . '_' . $name;
      $res         = $this->resizeImage($tempPath, $variantPath, $w, $h, $this->quality);

      if (!$res['success']) {
        @unlink($tempPath);
        return $res;
      }

      $variants[$key] = [
        'file' => $key . '_' . $name,
        'path' => $variantPath
      ];
    }

    @unlink($tempPath);

    return [
      'success'   => true,
      'message'   => 'Imagen procesada correctamente.',
      'file_name' => $name,
      'file_path' => $finalPath,
      'resized'   => $variants
    ];
  }

  // --------------------------------------------------------------------------
  // SECCIÓN: LÓGICA INTERNA (DESCARGA Y PROCESAMIENTO)
  // --------------------------------------------------------------------------

  /**
   * Descarga una imagen remota validando su tipo y tamaño.
   */
  private function downloadFromUrl(string $url): array {
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
      return ['success' => false, 'message' => 'URL no válida.'];
    }

    $context = stream_context_create([
      'http' => ['timeout' => 10]
    ]);

    $data = @file_get_contents($url, false, $context);

    if ($data === false) {
      return ['success' => false, 'message' => 'No se pudo descargar la imagen.'];
    }

    if (strlen($data) > $this->maxSize) {
      return ['success' => false, 'message' => 'La imagen remota supera el tamaño permitido.'];
    }

    $info = getimagesizefromstring($data);

    if (!$info) {
      return ['success' => false, 'message' => 'El recurso no es una imagen válida.'];
    }

    $mimeMap = [
      'image/jpeg' => 'jpg',
      'image/png'  => 'png',
      'image/webp' => 'webp',
      'image/gif'  => 'gif',
      'image/bmp'  => 'bmp',
      'image/avif' => 'avif'
    ];

    if (!isset($mimeMap[$info['mime']])) {
      return ['success' => false, 'message' => 'Formato no soportado.'];
    }

    $ext = $mimeMap[$info['mime']];

    if (!in_array($ext, $this->supported, true)) {
      return ['success' => false, 'message' => "Extensión .$ext no permitida."];
    }

    $tmp = $this->uploadDir . '/temp_url_' . uniqid() . '.' . $ext;
    file_put_contents($tmp, $data);

    return [
      'success' => true,
      'tmp'     => $tmp,
      'ext'     => $ext
    ];
  }

  /**
   * Procesa la imagen utilizando Imagick (si está disponible) o GD.
   */
  private function processImage(string $src, string $dest, string $ext, int $quality): array {
    if (class_exists('Imagick')) {
      try {
        $img = new Imagick($src);
        $img->setImageFormat($ext);
        $img->setImageCompressionQuality($quality * 10);
        $img->writeImage($dest);
        return ['success' => true];
      } catch (Exception $e) {
        return ['success' => false, 'message' => $e->getMessage()];
      }
    }

    return $this->convertImageGD($src, $dest, $ext, $quality);
  }

  /**
   * Fallback de procesamiento mediante la librería GD.
   */
  private function convertImageGD(string $src, string $dest, string $ext, int $quality): array {
    $data = @file_get_contents($src);
    if ($data === false) {
      return ['success' => false, 'message' => 'No se pudo leer la imagen.'];
    }

    $img = @imagecreatefromstring($data);
    if (!$img) {
      return ['success' => false, 'message' => 'GD no pudo crear la imagen.'];
    }

    $q = ($ext === 'png') ? 9 - round($quality) : $quality * 10;

    switch ($ext) {
      case 'jpg':
      case 'jpeg':
        imagejpeg($img, $dest, $q);
        break;
      case 'png':
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagepng($img, $dest, $q);
        break;
      case 'webp':
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagewebp($img, $dest, $q);
        break;
      case 'gif':
        imagegif($img, $dest);
        break;
      case 'bmp':
        if (function_exists('imagebmp')) {
          imagebmp($img, $dest);
        } else {
          return ['success' => false, 'message' => 'GD no soporta exportación a BMP.'];
        }
        break;
      case 'avif':
        if (function_exists('imageavif')) {
          imageavif($img, $dest, $q);
        } else {
          return ['success' => false, 'message' => 'GD no soporta exportación a AVIF.'];
        }
        break;
      default:
        return ['success' => false, 'message' => "Formato de salida .$ext no soportado por GD."];
    }

    return ['success' => true];
  }

  /**
   * Redimensiona una imagen utilizando Imagick. Soporta proporcionalidad o recorte.
   */
  private function resizeImage(string $src, string $dest, int $w, int $h, int $quality): array {
    if (!class_exists('Imagick')) {
      return ['success' => false, 'message' => 'Imagick no disponible para resize.'];
    }

    $img = new Imagick($src);

    if ($w > 0 && $h === 0) {
      $img->thumbnailImage($w, 0);
    } elseif ($h > 0 && $w === 0) {
      $img->thumbnailImage(0, $h);
    } else {
      $img->cropThumbnailImage($w, $h);
    }

    $destExt = strtolower(pathinfo($dest, PATHINFO_EXTENSION));
    if ($destExt !== '') {
      $img->setImageFormat($destExt);
    }

    $img->setImageCompressionQuality($quality * 10);
    $img->writeImage($dest);

    return ['success' => true];
  }
}