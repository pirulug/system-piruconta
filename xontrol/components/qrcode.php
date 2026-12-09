<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: PARÁMETROS Y GENERACIÓN QR
// -----------------------------------------------------------------------------
$data_text = clean_input($_GET["data"] ?? "https://github.com/pirulug/meru-start");
$ecl       = clean_input($_GET["ecl"] ?? "qrm");
$scale     = floatval($_GET["scale"] ?? 5);
$density   = floatval($_GET["density"] ?? 1.0);
$fg_color  = clean_input($_GET["fg_color"] ?? "000000");
$bg_color  = clean_input($_GET["bg_color"] ?? "FFFFFF");
$padding   = intval($_GET["padding"] ?? 10);

$qr_base64 = "";
$qr_error  = "";

try {
  $options = [
    "s"  => $ecl,
    "sf" => $scale,
    "md" => $density,
    "fc" => $fg_color,
    "bc" => $bg_color,
    "p"  => $padding
  ];

  $qrcode = new QRCode($data_text, $options);
  $image  = $qrcode->render_image();

  ob_start();
  imagepng($image);
  $img_bytes = ob_get_clean();

  $qr_base64 = "data:image/png;base64," . base64_encode($img_bytes);
} catch (Throwable $e) {
  $qr_error = "Error al generar código QR: " . $e->getMessage();
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Código QR - Componentes - " . APP_NAME;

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
  "Código QR"
]);
?>

<div class="row g-3">
  <!-- Columna Formulario -->
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Configuración del Código QR</h5>
      </div>
      <div class="card-body">
        <form method="GET" action="" autocomplete="off">
          <div class="mb-3">
            <label for="data" class="form-label">Texto / URL / Contenido <span class="text-danger">*</span></label>
            <textarea class="form-control" id="data" name="data" rows="3" required><?= $data_text ?></textarea>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="ecl" class="form-label">Corrección de Error (ECL)</label>
              <select class="form-select" id="ecl" name="ecl">
                <option value="qrl" <?= $ecl === "qrl" ? "selected" : "" ?>>Nivel L (Bajo ~7% recuperación)</option>
                <option value="qrm" <?= $ecl === "qrm" ? "selected" : "" ?>>Nivel M (Medio ~15% recuperación)</option>
                <option value="qrq" <?= $ecl === "qrq" ? "selected" : "" ?>>Nivel Q (Cuartil ~25% recuperación)</option>
                <option value="qrh" <?= $ecl === "qrh" ? "selected" : "" ?>>Nivel H (Alto ~30% recuperación)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="scale" class="form-label">Escala / Tamaño</label>
              <select class="form-select" id="scale" name="scale">
                <option value="3" <?= $scale == 3 ? "selected" : "" ?>>Pequeño (3x)</option>
                <option value="5" <?= $scale == 5 ? "selected" : "" ?>>Medio (5x)</option>
                <option value="7" <?= $scale == 7 ? "selected" : "" ?>>Grande (7x)</option>
                <option value="10" <?= $scale == 10 ? "selected" : "" ?>>Muy Grande (10x)</option>
              </select>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-4">
              <label for="fg_color" class="form-label">Color Módulos (HEX)</label>
              <input type="text" class="form-control" id="fg_color" name="fg_color" value="<?= $fg_color ?>" placeholder="000000" />
            </div>
            <div class="col-md-4">
              <label for="bg_color" class="form-label">Color Fondo (HEX)</label>
              <input type="text" class="form-control" id="bg_color" name="bg_color" value="<?= $bg_color ?>" placeholder="FFFFFF" />
            </div>
            <div class="col-md-4">
              <label for="padding" class="form-label">Padding / Margen</label>
              <input type="number" class="form-control" id="padding" name="padding" value="<?= $padding ?>" min="0" max="50" />
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-qr-code me-1"></i>
              Generar QR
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
        <h5 class="card-title mb-0">Previsualización del Código QR</h5>
      </div>
      <div class="card-body d-flex flex-column align-items-center justify-content-center text-center p-3">
        <?php if (!empty($qr_error)): ?>
          <div class="alert alert-danger mb-0 w-100" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i>
            <?= $qr_error ?>
          </div>
        <?php else: ?>
          <div class="p-3 bg-body-tertiary rounded border mb-3 d-flex align-items-center justify-content-center" style="min-height: 220px;">
            <img src="<?= $qr_base64 ?>" alt="Código QR Generado" class="img-fluid rounded" />
          </div>
          <div class="d-flex gap-2">
            <a href="<?= $qr_base64 ?>" download="qrcode.png" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-download me-1"></i>
              Descargar PNG
            </a>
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
      Ejemplo de Uso en PHP (QRCode)
    </h5>
  </div>
  <div class="card-body">
    <pre class="mb-0"><code class="language-php">&lt;?php
$qrcode = new QRCode("https://github.com/pirulug/meru-start", [
  "s"  => "qrm",
  "sf" => 5,
  "fc" => "000000",
  "bc" => "FFFFFF",
  "p"  => 10,
]);

// Renderizar Data URI Base64 (png, webp, svg)
$qr_base64 = $qrcode->render_base64("png");

// Renderizar SVG vectorial
$qr_svg = $qrcode->render_svg();

// Guardar archivo en disco
$qrcode->save(PATH_STORAGE . "/uploads/demo/qrcode.webp", "webp");</code></pre>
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
