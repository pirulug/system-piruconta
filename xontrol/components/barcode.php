<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: PARÁMETROS Y GENERACIÓN
// -----------------------------------------------------------------------------
$data_text = clean_input($_GET["data"] ?? "PRD-2026-001");
$symbology = clean_input($_GET["symbology"] ?? "code128");
$format    = clean_input($_GET["format"] ?? "svg");
$scale     = floatval($_GET["scale"] ?? 2);
$bg_color  = clean_input($_GET["bg_color"] ?? "FFFFFF");
$txt_color = clean_input($_GET["txt_color"] ?? "000000");
$padding   = intval($_GET["padding"] ?? 10);

$barcode_output = "";
$barcode_error  = "";

try {
  $barcode = new BarcCode();
  $options = [
    "sf" => $scale,
    "bc" => $bg_color,
    "cm" => $txt_color,
    "tc" => $txt_color,
    "p"  => $padding
  ];

  if ($format === "svg") {
    $barcode_output = $barcode->render_svg($symbology, $data_text, $options);
  } else {
    $image = $barcode->render_image($symbology, $data_text, $options);
    ob_start();
    imagepng($image);
    $img_bytes = ob_get_clean();
    $barcode_output = "data:image/png;base64," . base64_encode($img_bytes);
  }
} catch (Throwable $e) {
  $barcode_error = "Error al generar código: " . $e->getMessage();
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Código de Barras - Componentes - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php
breadcrumb("Demostración de Componentes", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Componentes",
  "Código de Barras"
]);
?>

<div class="row g-3">
  <!-- Columna Formulario -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Configuración del Código de Barras</h5>
      </div>
      <div class="card-body">
        <form method="GET" action="" autocomplete="off">
          <div class="mb-3">
            <label for="data" class="form-label">Contenido / Datos <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="data" name="data" value="<?= $data_text ?>" required />
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="symbology" class="form-label">Simbología</label>
              <select class="form-select" id="symbology" name="symbology">
                <option value="code128" <?= $symbology === "code128" ? "selected" : "" ?>>Code 128 (Estándar)</option>
                <option value="code128a" <?= $symbology === "code128a" ? "selected" : "" ?>>Code 128-A</option>
                <option value="code128b" <?= $symbology === "code128b" ? "selected" : "" ?>>Code 128-B</option>
                <option value="code128c" <?= $symbology === "code128c" ? "selected" : "" ?>>Code 128-C (Numérico)</option>
                <option value="ean13" <?= $symbology === "ean13" ? "selected" : "" ?>>EAN-13</option>
                <option value="ean8" <?= $symbology === "ean8" ? "selected" : "" ?>>EAN-8</option>
                <option value="upca" <?= $symbology === "upca" ? "selected" : "" ?>>UPC-A</option>
                <option value="code39" <?= $symbology === "code39" ? "selected" : "" ?>>Code 39</option>
                <option value="code93" <?= $symbology === "code93" ? "selected" : "" ?>>Code 93</option>
                <option value="itf" <?= $symbology === "itf" ? "selected" : "" ?>>ITF / ITF-14</option>
                <option value="codabar" <?= $symbology === "codabar" ? "selected" : "" ?>>Codabar</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="format" class="form-label">Formato de Salida</label>
              <select class="form-select" id="format" name="format">
                <option value="svg" <?= $format === "svg" ? "selected" : "" ?>>Vectorial SVG (Recomendado)</option>
                <option value="png" <?= $format === "png" ? "selected" : "" ?>>Imagen Rasterizada PNG</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label for="scale" class="form-label">Factor de Escala</label>
              <select class="form-select" id="scale" name="scale">
                <option value="1" <?= $scale == 1 ? "selected" : "" ?>>1x (Compacto)</option>
                <option value="1.5" <?= $scale == 1.5 ? "selected" : "" ?>>1.5x</option>
                <option value="2" <?= $scale == 2 ? "selected" : "" ?>>2x (Normal)</option>
                <option value="3" <?= $scale == 3 ? "selected" : "" ?>>3x (Grande)</option>
              </select>
            </div>
            <div class="col-md-4">
              <label for="bg_color" class="form-label">Color de Fondo</label>
              <input type="text" class="form-control" id="bg_color" name="bg_color" value="<?= $bg_color ?>" placeholder="FFFFFF" />
            </div>
            <div class="col-md-4">
              <label for="txt_color" class="form-label">Color de Texto/Barras</label>
              <input type="text" class="form-control" id="txt_color" name="txt_color" value="<?= $txt_color ?>" placeholder="000000" />
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-arrow-repeat me-1"></i>
              Generar Código
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Columna Previsualización -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Previsualización en Tiempo Real</h5>
      </div>
      <div class="card-body d-flex flex-column align-items-center justify-content-center text-center p-3">
        <?php if (!empty($barcode_error)): ?>
          <div class="alert alert-danger mb-0 w-100" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i>
            <?= $barcode_error ?>
          </div>
        <?php elseif ($format === "svg"): ?>
          <div class="p-3 bg-body-tertiary rounded border w-100 d-flex align-items-center justify-content-center overflow-auto mb-3" style="min-height: 180px;">
            <?= $barcode_output ?>
          </div>
          <p class="text-body-secondary small mb-0">Formato SVG vectorial renderizado directamente en el DOM.</p>
        <?php else: ?>
          <div class="p-3 bg-body-tertiary rounded border w-100 d-flex align-items-center justify-content-center overflow-auto mb-3" style="min-height: 180px;">
            <img src="<?= $barcode_output ?>" alt="Código de Barras" class="img-fluid" />
          </div>
          <p class="text-body-secondary small mb-0">Formato PNG generado mediante extensión GD (Data URI Base64).</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-header">
    <h5 class="card-title mb-0">
      <i class="bi bi-code-slash me-2"></i>
      Ejemplo de Uso en PHP (BarcCode)
    </h5>
  </div>
  <div class="card-body">
    <pre class="mb-0"><code class="language-php">&lt;?php
$barcode = new BarcCode();

$options = [
  "sf" => 2,
  "bc" => "FFFFFF",
  "cm" => "000000",
  "tc" => "000000",
  "p"  => 10,
];

// Renderizar SVG vectorial directo
$svg = $barcode->render_svg("code128", "PRD-2026-001", $options);

// Renderizar Data URI Base64 (png, webp, svg)
$data_uri = $barcode->render_base64("code128", "PRD-2026-001", $options, "png");

// Guardar archivo en disco
$barcode->save(PATH_STORAGE . "/uploads/demo/barcode.webp", "code128", "PRD-2026-001", $options, "webp");</code></pre>
  </div>
</div>

<?php
script_start();
?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.js"></script>
<?php
script_end();

render_partial("xontrol/footer");
?>
