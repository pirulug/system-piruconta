<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: FUNCIONES AUXILIARES DE FORMATO
// -----------------------------------------------------------------------------

/**
 * Formatea un tamaño en bytes a una representación legible (B, KB, MB).
 *
 * @param int|float $bytes Cantidad de bytes a formatear.
 * @return string Tamaño legible con unidad.
 */
function format_demo_bytes($bytes) {
  if ($bytes >= 1048576) {
    return number_format($bytes / 1048576, 2) . " MB";
  }

  if ($bytes >= 1024) {
    return number_format($bytes / 1024, 2) . " KB";
  }

  return $bytes . " B";
}

/**
 * Calcula el porcentaje de variación entre el peso original y el peso convertido.
 *
 * @param int|float $original_size Peso original en bytes.
 * @param int|float $converted_size Peso final en bytes.
 * @return string Texto con porcentaje de ahorro o incremento.
 */
function format_size_diff($original_size, $converted_size) {
  if ($original_size <= 0) {
    return "0%";
  }

  $diff = (($original_size - $converted_size) / $original_size) * 100;
  if ($diff >= 0) {
    return "-" . number_format($diff, 1) . "%";
  }

  return "+" . number_format(abs($diff), 1) . "%";
}

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DE CARGA Y CONVERSIÓN DE PRUEBA
// -----------------------------------------------------------------------------
$available_formats = [
  "webp" => "WebP (Web moderno)",
  "avif" => "AVIF (Alta compresión)",
  "jpg"  => "JPG (Fotografía)",
  "png"  => "PNG (Sin pérdida / Transparencia)",
  "gif"  => "GIF (Clásico)",
  "bmp"  => "BMP (Mapa de bits)"
];

$upload_result      = null;
$multi_ext_results  = [];
$multi_ext_original = null;
$quick_results      = [];
$favicon_result     = null;
$file_result        = null;
$multiple_result    = null;

$selected_format  = "webp";
$selected_quality = 8;
$generate_thumb   = true;
$selected_batch   = ["webp", "avif", "jpg", "png"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $upload_type = clean_input($_POST["upload_type"] ?? "image");
  $demo_dir    = PATH_STORAGE . "/uploads/demo";

  if (!is_dir($demo_dir)) {
    mkdir($demo_dir, 0777, true);
  }

  // Conversor flexible con selector de formato y calidad
  if ($upload_type === "image" && !empty($_FILES["demo_image"]["tmp_name"])) {
    $format_input    = strtolower(clean_input($_POST["target_format"] ?? "webp"));
    $selected_format = array_key_exists($format_input, $available_formats) ? $format_input : "webp";

    $quality_input    = clean_input($_POST["image_quality"] ?? "8");
    $selected_quality = is_numeric($quality_input) ? max(1, min(10, $quality_input + 0)) : 8;
    $generate_thumb   = isset($_POST["generate_thumb"]);

    $original_size = $_FILES["demo_image"]["size"] ?? 0;
    $original_ext  = strtolower(pathinfo($_FILES["demo_image"]["name"] ?? "", PATHINFO_EXTENSION));

    $uploader = new UploadImage();
    $uploader
      ->file($_FILES["demo_image"])
      ->dir($demo_dir)
      ->maxSize(10485760)
      ->convertTo($selected_format)
      ->optimize($selected_quality)
      ->prefix("demo_" . $selected_format . "_");

    if ($generate_thumb) {
      $uploader->resize("thumb", 150, 150);
    }

    $upload_result = $uploader->upload();

    if ($upload_result["success"]) {
      $upload_result["original_size"] = $original_size;
      $upload_result["original_ext"]  = $original_ext;
      $upload_result["target_format"] = $selected_format;
      $upload_result["final_size"]    = file_exists($upload_result["file_path"]) ? filesize($upload_result["file_path"]) : 0;
      Notifier::success("Imagen convertida a " . strtoupper($selected_format) . " correctamente.");
    } else {
      Notifier::danger($upload_result["message"] ?? "Error al procesar la imagen.");
    }
  } elseif ($upload_type === "multi_format" && !empty($_FILES["demo_multi_image"]["tmp_name"])) {
    // Conversión simultánea de una sola imagen a múltiples extensiones
    $requested_formats = clean_array($_POST["batch_formats"] ?? []);
    $valid_formats     = [];

    foreach ($requested_formats as $fmt) {
      $clean_fmt = strtolower($fmt);
      if (array_key_exists($clean_fmt, $available_formats)) {
        $valid_formats[] = $clean_fmt;
      }
    }

    if (empty($valid_formats)) {
      Notifier::warning("Selecciona al menos una extensión de salida para la conversión simultánea.");
    } else {
      $selected_batch = $valid_formats;
      $batch_quality_input = clean_input($_POST["batch_quality"] ?? "8");
      $batch_quality = is_numeric($batch_quality_input) ? max(1, min(10, $batch_quality_input + 0)) : 8;

      $source_name = $_FILES["demo_multi_image"]["name"] ?? "imagen";
      $source_ext  = strtolower(pathinfo($source_name, PATHINFO_EXTENSION));
      $source_size = $_FILES["demo_multi_image"]["size"] ?? 0;
      $shared_tmp  = $demo_dir . "/batch_src_" . uniqid() . "." . $source_ext;

      if (move_uploaded_file($_FILES["demo_multi_image"]["tmp_name"], $shared_tmp)) {
        $multi_ext_original = [
          "name" => $source_name,
          "ext"  => $source_ext,
          "size" => $source_size
        ];

        $virtual_file = [
          "name"     => $source_name,
          "type"     => $_FILES["demo_multi_image"]["type"] ?? "",
          "tmp_name" => $shared_tmp,
          "error"    => UPLOAD_ERR_OK,
          "size"     => $source_size
        ];

        foreach ($valid_formats as $fmt) {
          $uploader = new UploadImage();
          $res = $uploader
            ->file($virtual_file)
            ->dir($demo_dir)
            ->maxSize(10485760)
            ->convertTo($fmt)
            ->optimize($batch_quality)
            ->prefix("multi_" . $fmt . "_")
            ->upload();

          if ($res["success"]) {
            $res["format"]     = $fmt;
            $res["final_size"] = file_exists($res["file_path"]) ? filesize($res["file_path"]) : 0;
            $multi_ext_results[] = $res;
          } else {
            $multi_ext_results[] = [
              "success" => false,
              "format"  => $fmt,
              "message" => $res["message"] ?? "Error en conversión."
            ];
          }
        }

        @unlink($shared_tmp);

        if (!empty($multi_ext_results)) {
          Notifier::success("Imagen convertida simultáneamente a " . count($valid_formats) . " formatos.");
        }
      } else {
        Notifier::danger("No se pudo preparar la imagen temporal para la conversión múltiple.");
      }
    }
  } elseif (str_starts_with($upload_type, "quick_") && !empty($_FILES["quick_image"]["tmp_name"])) {
    // Demos rápidas dedicadas por extensión (JPG, PNG, AVIF, GIF)
    $quick_ext = strtolower(substr($upload_type, 6));

    if (array_key_exists($quick_ext, $available_formats)) {
      $original_size = $_FILES["quick_image"]["size"] ?? 0;
      $original_ext  = strtolower(pathinfo($_FILES["quick_image"]["name"] ?? "", PATHINFO_EXTENSION));

      $uploader = new UploadImage();
      $res = $uploader
        ->file($_FILES["quick_image"])
        ->dir($demo_dir)
        ->maxSize(10485760)
        ->convertTo($quick_ext)
        ->optimize(8)
        ->prefix("quick_" . $quick_ext . "_")
        ->upload();

      if ($res["success"]) {
        $res["original_size"] = $original_size;
        $res["original_ext"]  = $original_ext;
        $res["final_size"]    = file_exists($res["file_path"]) ? filesize($res["file_path"]) : 0;
        $quick_results[$quick_ext] = $res;
        Notifier::success("Conversión rápida a " . strtoupper($quick_ext) . " completada.");
      } else {
        Notifier::danger($res["message"] ?? "Error en conversión rápida.");
      }
    }
  } elseif ($upload_type === "favicon" && !empty($_FILES["demo_favicon"]["tmp_name"])) {
    // Generador multiplataforma de Favicons a partir de PNG
    $favicon_dir = $demo_dir . "/favicons";

    try {
      $generator = new FaviconGenerator($favicon_dir);
      $generated = $generator->generate($_FILES["demo_favicon"]["tmp_name"]);
      $favicon_items = [];

      foreach ($generated as $fav_key => $fav_file) {
        $fav_path = $favicon_dir . "/" . $fav_file;
        $favicon_items[] = [
          "key"      => $fav_key,
          "file"     => $fav_file,
          "size"     => file_exists($fav_path) ? filesize($fav_path) : 0,
          "is_image" => $fav_key !== "webmanifest"
        ];
      }

      $favicon_result = $favicon_items;
      Notifier::success("Set de favicons y webmanifest generado correctamente (" . count($favicon_items) . " archivos).");
    } catch (Exception $e) {
      Notifier::danger($e->getMessage());
    }
  } elseif ($upload_type === "file" && !empty($_FILES["demo_doc"]["tmp_name"])) {
    $file_uploader = new UploadFile();
    $file_result   = $file_uploader
      ->file($_FILES["demo_doc"])
      ->dir($demo_dir)
      ->allowedTypes(["pdf", "docx", "xlsx", "txt", "zip"])
      ->hash()
      ->upload();

    if ($file_result["success"]) {
      Notifier::success("Archivo validado y almacenado con hash SHA1 correctamente.");
    } else {
      Notifier::danger($file_result["message"] ?? "Error al subir el archivo.");
    }
  } elseif ($upload_type === "multiple" && !empty($_FILES["demo_docs"]["name"][0])) {
    $uploaded_multiple = [];
    $total_files = count($_FILES["demo_docs"]["name"]);

    for ($i = 0; $i < $total_files; $i++) {
      if ($_FILES["demo_docs"]["error"][$i] === UPLOAD_ERR_OK) {
        $single_file = [
          "name"     => $_FILES["demo_docs"]["name"][$i],
          "type"     => $_FILES["demo_docs"]["type"][$i],
          "tmp_name" => $_FILES["demo_docs"]["tmp_name"][$i],
          "error"    => $_FILES["demo_docs"]["error"][$i],
          "size"     => $_FILES["demo_docs"]["size"][$i]
        ];

        $file_uploader = new UploadFile();
        $res = $file_uploader
          ->file($single_file)
          ->dir($demo_dir)
          ->allowedTypes(["pdf", "docx", "xlsx", "txt", "zip"])
          ->hash()
          ->upload();

        if ($res["success"]) {
          $uploaded_multiple[] = $res["file_name"];
        }
      }
    }

    if (!empty($uploaded_multiple)) {
      $multiple_result = $uploaded_multiple;
      Notifier::success("Se subieron exitosamente " . count($uploaded_multiple) . " archivos mediante Dropzone múltiple.");
    }
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Carga de Medios - Componentes - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.css" />
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropzone.css" />
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php
breadcrumb("Demostración de Componentes", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Componentes",
  "Carga de Medios"
]);
?>

<div class="row g-3 mb-3">
  <!-- Demo 1: Conversor Flexible de Formatos -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Conversor Flexible de Imágenes (UploadImage)</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" autocomplete="off">
          <input type="hidden" name="upload_type" value="image" />

          <div class="mb-3">
            <label for="demo_image" class="form-label">Imagen de origen <span class="text-danger">*</span></label>
            <input
              type="file"
              id="demo_image"
              name="demo_image"
              data-dropimg
              data-width="150"
              data-height="150"
              data-aspect="square"
              accept="image/*"
              required
            />
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-7">
              <label for="target_format" class="form-label">Extensión de salida <span class="text-danger">*</span></label>
              <select class="form-select" id="target_format" name="target_format" required>
                <option value="">-- Seleccionar --</option>
                <?php foreach ($available_formats as $ext_key => $ext_label): ?>
                  <option value="<?= $ext_key ?>" <?= $selected_format === $ext_key ? "selected" : "" ?>>
                    <?= $ext_label ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-5">
              <label for="image_quality" class="form-label">Calidad (1 - 10)</label>
              <input
                type="number"
                class="form-control"
                id="image_quality"
                name="image_quality"
                min="1"
                max="10"
                value="<?= $selected_quality ?>"
              />
            </div>
          </div>

          <div class="form-check mb-3">
            <input
              class="form-check-input"
              type="checkbox"
              id="generate_thumb"
              name="generate_thumb"
              value="1"
              <?= $generate_thumb ? "checked" : "" ?>
            />
            <label class="form-label" for="generate_thumb">
              Generar miniatura recortada (150x150) en el mismo formato
            </label>
          </div>

          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-arrow-repeat me-1"></i>
              Convertir Imagen
            </button>
          </div>
        </form>

        <?php if ($upload_result && $upload_result["success"]): ?>
          <div class="alert alert-success mt-3 mb-0" role="alert">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <span class="fw-bold">
                <?= strtoupper($upload_result["original_ext"]) ?> a <?= strtoupper($upload_result["target_format"]) ?>
              </span>
              <span class="badge bg-primary">
                <?= format_demo_bytes($upload_result["original_size"]) ?> -> <?= format_demo_bytes($upload_result["final_size"]) ?>
                (<?= format_size_diff($upload_result["original_size"], $upload_result["final_size"]) ?>)
              </span>
            </div>
            <div class="small font-monospace text-break mb-2"><?= $upload_result["file_name"] ?></div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
              <img
                src="<?= APP_URL ?>/storage/uploads/demo/<?= $upload_result["file_name"] ?>"
                class="img-fluid rounded border"
                style="max-height: 100px;"
                alt="Imagen convertida"
              />
              <?php if (!empty($upload_result["resized"]["thumb"])): ?>
                <img
                  src="<?= APP_URL ?>/storage/uploads/demo/<?= $upload_result["resized"]["thumb"]["file"] ?>"
                  class="img-fluid rounded border"
                  style="max-height: 100px;"
                  alt="Miniatura convertida"
                />
              <?php endif; ?>
            </div>
            <a
              href="<?= APP_URL ?>/storage/uploads/demo/<?= $upload_result["file_name"] ?>"
              download
              class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap"
            >
              <i class="bi bi-download me-1"></i>
              Descargar <?= strtoupper($upload_result["target_format"]) ?>
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Demo 2: Conversión Simultánea a Múltiples Formatos -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Conversión Simultánea y Comparativa de Peso</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" autocomplete="off">
          <input type="hidden" name="upload_type" value="multi_format" />

          <div class="mb-3">
            <label for="demo_multi_image" class="form-label">Subir una imagen para convertir a varios formatos <span class="text-danger">*</span></label>
            <input
              type="file"
              id="demo_multi_image"
              name="demo_multi_image"
              data-dropimg
              data-width="150"
              data-height="150"
              data-aspect="square"
              accept="image/*"
              required
            />
          </div>

          <div class="mb-3">
            <label class="form-label">Formatos de salida a generar</label>
            <div class="d-flex flex-wrap gap-3">
              <?php foreach ($available_formats as $ext_key => $ext_label): ?>
                <div class="form-check">
                  <input
                    class="form-check-input"
                    type="checkbox"
                    id="batch_<?= $ext_key ?>"
                    name="batch_formats[]"
                    value="<?= $ext_key ?>"
                    <?= in_array($ext_key, $selected_batch, true) ? "checked" : "" ?>
                  />
                  <label class="form-label" for="batch_<?= $ext_key ?>">
                    .<?= strtoupper($ext_key) ?>
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="mb-3">
            <label for="batch_quality" class="form-label">Calidad compartida (1 - 10)</label>
            <input
              type="number"
              class="form-control"
              id="batch_quality"
              name="batch_quality"
              min="1"
              max="10"
              value="8"
            />
          </div>

          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-layers me-1"></i>
              Convertir a Todos
            </button>
          </div>
        </form>

        <?php if (!empty($multi_ext_results) && $multi_ext_original): ?>
          <div class="mt-3">
            <div class="small text-body-secondary mb-2">
              Original: <span class="fw-bold text-body"><?= $multi_ext_original["name"] ?></span>
              (<?= strtoupper($multi_ext_original["ext"]) ?> - <?= format_demo_bytes($multi_ext_original["size"]) ?>)
            </div>
            <div class="table-responsive">
              <table class="table table-hover align-middle table-sm m-0">
                <thead>
                  <tr>
                    <th class="text-uppercase fw-bold text-nowrap">Formato</th>
                    <th class="text-uppercase fw-bold text-nowrap">Peso Final</th>
                    <th class="text-uppercase fw-bold text-nowrap">Variación</th>
                    <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($multi_ext_results as $item): ?>
                    <tr>
                      <td><span class="badge bg-primary-subtle text-primary text-uppercase">.<?= $item["format"] ?></span></td>
                      <?php if ($item["success"]): ?>
                        <td><?= format_demo_bytes($item["final_size"]) ?></td>
                        <td>
                          <?php $is_smaller = $item["final_size"] <= $multi_ext_original["size"]; ?>
                          <span class="badge <?= $is_smaller ? "bg-success" : "bg-warning-subtle text-warning-emphasis" ?>">
                            <?= format_size_diff($multi_ext_original["size"], $item["final_size"]) ?>
                          </span>
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                          <div class="d-flex justify-content-end gap-1">
                            <a
                              href="<?= APP_URL ?>/storage/uploads/demo/<?= $item["file_name"] ?>"
                              target="_blank"
                              class="btn btn-sm btn-outline-info text-uppercase fw-bold text-nowrap"
                            >
                              <i class="bi bi-eye me-1"></i>
                              Ver
                            </a>
                            <a
                              href="<?= APP_URL ?>/storage/uploads/demo/<?= $item["file_name"] ?>"
                              download
                              class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap"
                            >
                              <i class="bi bi-download me-1"></i>
                              Descargar
                            </a>
                          </div>
                        </td>
                      <?php else: ?>
                        <td colspan="3" class="text-danger small"><?= $item["message"] ?></td>
                      <?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Demos Rápidas Dedicadas por Extensión -->
<?php
$quick_demos = [
  "jpg" => [
    "title" => "Convertir a JPG",
    "desc"  => "Ideal para fotografías con compresión controlada y alta compatibilidad.",
    "icon"  => "bi-file-earmark-image"
  ],
  "png" => [
    "title" => "Convertir a PNG",
    "desc"  => "Conserva calidad sin pérdida y soporte de canal alfa / transparencia.",
    "icon"  => "bi-image"
  ],
  "avif" => [
    "title" => "Convertir a AVIF",
    "desc"  => "Formato de nueva generación con máxima compresión para web.",
    "icon"  => "bi-lightning-charge"
  ],
  "gif" => [
    "title" => "Convertir a GIF",
    "desc"  => "Formato clásico liviano para gráficos simples y compatibilidad legacy.",
    "icon"  => "bi-filetype-gif"
  ]
];
?>

<div class="row g-3 mb-3">
  <?php foreach ($quick_demos as $q_ext => $q_meta): ?>
    <div class="col-md-6 col-xl-3">
      <div class="card h-100">
        <div class="card-header">
          <h6 class="card-title mb-0">
            <i class="bi <?= $q_meta["icon"] ?> me-1 text-primary"></i>
            <?= $q_meta["title"] ?>
          </h6>
        </div>
        <div class="card-body d-flex flex-column">
          <p class="small text-body-secondary mb-3"><?= $q_meta["desc"] ?></p>

          <form method="POST" action="" enctype="multipart/form-data" autocomplete="off" class="mt-auto">
            <input type="hidden" name="upload_type" value="quick_<?= $q_ext ?>" />

            <div class="mb-3">
              <label for="quick_image_<?= $q_ext ?>" class="form-label">Seleccionar imagen</label>
              <input
                type="file"
                class="form-control"
                id="quick_image_<?= $q_ext ?>"
                name="quick_image"
                accept="image/*"
                required
              />
            </div>

            <button type="submit" class="btn btn-outline-primary w-100 text-uppercase fw-bold text-nowrap">
              <i class="bi bi-arrow-right-circle me-1"></i>
              A .<?= strtoupper($q_ext) ?>
            </button>
          </form>

          <?php if (!empty($quick_results[$q_ext]) && $quick_results[$q_ext]["success"]): ?>
            <?php $q_res = $quick_results[$q_ext]; ?>
            <div class="alert alert-success mt-3 mb-0 p-2" role="alert">
              <div class="small fw-bold mb-1">
                <?= format_demo_bytes($q_res["original_size"]) ?> -> <?= format_demo_bytes($q_res["final_size"]) ?>
              </div>
              <div class="text-center mb-2">
                <img
                  src="<?= APP_URL ?>/storage/uploads/demo/<?= $q_res["file_name"] ?>"
                  class="img-fluid rounded border"
                  style="max-height: 80px;"
                  alt="Resultado <?= strtoupper($q_ext) ?>"
                />
              </div>
              <a
                href="<?= APP_URL ?>/storage/uploads/demo/<?= $q_res["file_name"] ?>"
                download
                class="btn btn-sm btn-primary w-100 text-uppercase fw-bold text-nowrap"
              >
                <i class="bi bi-download me-1"></i>
                Descargar
              </a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Demostración FaviconGenerator -->
<div class="row g-3 mb-3">
  <div class="col-12">
    <div class="card">
      <div class="card-header">
        <h5 class="card-title mb-0">Demostración FaviconGenerator (Set Multiplataforma desde PNG)</h5>
      </div>
      <div class="card-body">
        <div class="row g-3 align-items-start">
          <div class="col-lg-4">
            <form method="POST" action="" enctype="multipart/form-data" autocomplete="off">
              <input type="hidden" name="upload_type" value="favicon" />

              <div class="mb-3">
                <label for="demo_favicon" class="form-label">Imagen origen PNG <span class="text-danger">*</span></label>
                <input
                  type="file"
                  id="demo_favicon"
                  name="demo_favicon"
                  data-dropimg
                  data-width="150"
                  data-height="150"
                  data-aspect="square"
                  accept="image/png"
                  required
                />
              </div>

              <button type="submit" class="btn btn-primary w-100 text-uppercase fw-bold text-nowrap">
                <i class="bi bi-app-indicator me-1"></i>
                Generar Set de Favicons
              </button>
            </form>
          </div>

          <div class="col-lg-8">
            <?php if (!empty($favicon_result)): ?>
              <div class="table-responsive">
                <table class="table table-hover align-middle table-sm m-0">
                  <thead>
                    <tr>
                      <th class="text-uppercase fw-bold text-nowrap">Vista</th>
                      <th class="text-uppercase fw-bold text-nowrap">Tipo</th>
                      <th class="text-uppercase fw-bold text-nowrap">Archivo</th>
                      <th class="text-uppercase fw-bold text-nowrap">Peso</th>
                      <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($favicon_result as $fav): ?>
                      <tr>
                        <td>
                          <?php if ($fav["is_image"]): ?>
                            <img
                              src="<?= APP_URL ?>/storage/uploads/demo/favicons/<?= $fav["file"] ?>"
                              alt="<?= $fav["key"] ?>"
                              class="rounded border"
                              style="width: 32px; height: 32px; object-fit: contain;"
                            />
                          <?php else: ?>
                            <span class="d-inline-flex align-items-center justify-content-center rounded border text-primary" style="width: 32px; height: 32px;">
                              <i class="bi bi-filetype-json"></i>
                            </span>
                          <?php endif; ?>
                        </td>
                        <td><span class="badge bg-primary-subtle text-primary"><?= $fav["key"] ?></span></td>
                        <td class="small font-monospace text-break"><?= $fav["file"] ?></td>
                        <td class="text-nowrap"><?= format_demo_bytes($fav["size"]) ?></td>
                        <td class="text-end pe-3 text-nowrap">
                          <div class="d-flex justify-content-end gap-1">
                            <a
                              href="<?= APP_URL ?>/storage/uploads/demo/favicons/<?= $fav["file"] ?>"
                              target="_blank"
                              class="btn btn-sm btn-outline-info text-uppercase fw-bold text-nowrap"
                            >
                              <i class="bi bi-eye me-1"></i>
                              Ver
                            </a>
                            <a
                              href="<?= APP_URL ?>/storage/uploads/demo/favicons/<?= $fav["file"] ?>"
                              download
                              class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap"
                            >
                              <i class="bi bi-download me-1"></i>
                              Descargar
                            </a>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="p-3 rounded bg-body-tertiary text-body-secondary">
                <div class="fw-bold text-body mb-2">Archivos que genera automáticamente a partir de un PNG:</div>
                <ul class="mb-0 small">
                  <li><code>favicon-16x16.png</code> y <code>favicon-32x32.png</code> para pestañas de navegador.</li>
                  <li><code>apple-touch-icon.png</code> (180x180) para dispositivos iOS.</li>
                  <li><code>android-chrome-192x192.png</code> y <code>android-chrome-512x512.png</code> para Android y PWA.</li>
                  <li><code>favicon.ico</code> multi-tamaño (16, 32, 48, 64 y 128 px).</li>
                  <li><code>site.webmanifest</code> con la configuración de iconos PWA.</li>
                </ul>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <!-- Demostración UploadFile con Pirulug Dropzone -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Demostración UploadFile (Dropzone / SHA1)</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" autocomplete="off">
          <input type="hidden" name="upload_type" value="file" />

          <div class="mb-3">
            <label for="demo_doc" class="form-label">Subir Documento con Dropzone</label>
            <input
              type="file"
              id="demo_doc"
              name="demo_doc"
              data-dropzone
              data-pdz-accept="pdf,docx,xlsx,txt,zip"
              accept=".pdf,.docx,.xlsx,.txt,.zip"
              required
            />
          </div>

          <div class="d-flex justify-content-end mb-3">
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-file-earmark-arrow-up me-1"></i>
              Subir Documento
            </button>
          </div>
        </form>

        <?php if ($file_result && $file_result["success"]): ?>
          <div class="alert alert-success mt-3 mb-0" role="alert">
            <div class="fw-bold mb-1">Archivo guardado por Hash SHA1:</div>
            <div class="small font-monospace text-break"><?= $file_result["file_name"] ?></div>
            <div class="small text-body-secondary mt-1">Ruta física: <?= $file_result["file_path"] ?></div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Demostración Carga Múltiple con Pirulug Dropzone -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Demostración Carga Múltiple (Dropzone - Varios Archivos)</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="" enctype="multipart/form-data" autocomplete="off">
          <input type="hidden" name="upload_type" value="multiple" />

          <div class="mb-3">
            <label for="demo_docs" class="form-label">Subir Múltiples Archivos con Dropzone</label>
            <input
              type="file"
              id="demo_docs"
              name="demo_docs[]"
              multiple
              data-dropzone
              data-pdz-multiple="true"
              data-pdz-max="5"
              data-pdz-max-size="15"
              data-pdz-accept="pdf,docx,xlsx,txt,zip,png,jpg"
              accept=".pdf,.docx,.xlsx,.txt,.zip,.png,.jpg"
            />
          </div>

          <div class="d-flex justify-content-end mb-3">
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-cloud-arrow-up me-1"></i>
              Subir Archivos Múltiples
            </button>
          </div>
        </form>

        <?php if (!empty($multiple_result)): ?>
          <div class="alert alert-success mt-3 mb-0" role="alert">
            <div class="fw-bold mb-1">Archivos subidos exitosamente:</div>
            <ul class="mb-0 ps-3">
              <?php foreach ($multiple_result as $uploaded_name): ?>
                <li class="font-monospace small"><?= $uploaded_name ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-header">
    <h5 class="card-title mb-0">
      <i class="bi bi-code-slash me-2"></i>
      Ejemplo de Uso en PHP (UploadImage, FaviconGenerator y UploadFile)
    </h5>
  </div>
  <div class="card-body">
    <pre class="mb-0"><code class="language-php">&lt;?php
// Subida y conversión de imagen a WebP
$uploader = new UploadImage();
$result   = $uploader
  ->file($_FILES["imagen"])
  ->dir(PATH_STORAGE . "/uploads/demo")
  ->convertTo("webp")
  ->quality(8)
  ->resize(800, 600, "cover")
  ->upload();

// Generación automática de paquete de favicons
$fav = (new FaviconGenerator())
  ->file($_FILES["logo_png"])
  ->dir(PATH_STORAGE . "/uploads/site/favicons")
  ->generate();

// Subida de documentos genéricos
$doc = (new UploadFile())
  ->file($_FILES["documento"])
  ->dir(PATH_STORAGE . "/uploads/demo")
  ->upload();</code></pre>
  </div>
</div>

<?php
script_start();
?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropzone.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.js"></script>
<?php
script_end();

render_partial("xontrol/footer");
?>
