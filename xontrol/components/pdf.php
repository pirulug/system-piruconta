<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: FUNCIONES AUXILIARES PARA FPDF
// -----------------------------------------------------------------------------

/**
 * Convierte texto UTF-8 a Windows-1252 para compatibilidad con fuentes base de FPDF.
 *
 * @param string $text Texto en UTF-8.
 * @return string Texto codificado para FPDF.
 */
function pdf_encode($text) {
  $converted = iconv("UTF-8", "windows-1252//TRANSLIT", $text);
  if ($converted === false) {
    return $text;
  }

  return $converted;
}

/**
 * Construye y entrega el documento PDF de demostración usando FPDF.
 *
 * @param array $params Parámetros sanitizados del documento.
 * @param string $mode Modo de salida de FPDF ("I" para vista en línea, "D" para descarga).
 * @return void
 */
function render_demo_pdf($params, $mode) {
  $pdf = new FPDF($params["orientation"], "mm", $params["size"]);
  $pdf->SetTitle(pdf_encode($params["title"]));
  $pdf->SetAuthor(pdf_encode(APP_NAME));
  $pdf->SetCreator("FPDF " . FPDF::VERSION);
  $pdf->AliasNbPages();
  $pdf->AddPage();

  $usable_width = $pdf->GetPageWidth() - 20;

  // Encabezado del documento
  $pdf->SetFillColor(33, 37, 41);
  $pdf->SetTextColor(255, 255, 255);
  $pdf->SetFont("Helvetica", "B", 16);
  $pdf->Cell($usable_width, 12, pdf_encode("  " . $params["title"]), 0, 1, "L", true);

  $pdf->SetFillColor(241, 243, 245);
  $pdf->SetTextColor(73, 80, 87);
  $pdf->SetFont("Helvetica", "", 10);
  $pdf->Cell($usable_width, 8, pdf_encode("  " . $params["subtitle"] . "  |  " . date("d/m/Y H:i")), 0, 1, "L", true);
  $pdf->Ln(6);

  // Cuerpo según plantilla seleccionada
  $pdf->SetTextColor(33, 37, 41);

  if ($params["template"] === "report") {
    $pdf->SetFont("Helvetica", "B", 11);
    $pdf->Cell($usable_width, 7, pdf_encode("Resumen Ejecutivo"), 0, 1, "L");
    $pdf->SetFont("Helvetica", "", 10);
    $pdf->MultiCell($usable_width, 6, pdf_encode($params["body"]));
    $pdf->Ln(5);

    $pdf->SetFont("Helvetica", "B", 11);
    $pdf->Cell($usable_width, 7, pdf_encode("Detalle de Registros de Ejemplo"), 0, 1, "L");
    $pdf->Ln(1);

    $w_code   = $usable_width * 0.16;
    $w_item   = $usable_width * 0.44;
    $w_qty    = $usable_width * 0.15;
    $w_amount = $usable_width * 0.25;

    $pdf->SetFillColor(33, 37, 41);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont("Helvetica", "B", 9);
    $pdf->Cell($w_code, 8, pdf_encode("CÓDIGO"), 1, 0, "C", true);
    $pdf->Cell($w_item, 8, pdf_encode("DESCRIPCIÓN"), 1, 0, "L", true);
    $pdf->Cell($w_qty, 8, pdf_encode("CANT."), 1, 0, "C", true);
    $pdf->Cell($w_amount, 8, pdf_encode("SUBTOTAL"), 1, 1, "R", true);

    $rows = [
      ["PRD-001", "Licencia base del sistema MeruStart", "1", "S/ 450.00"],
      ["PRD-002", "Módulo de reportes PDF con FPDF", "2", "S/ 280.00"],
      ["PRD-003", "Soporte técnico y mantenimiento mensual", "1", "S/ 150.00"],
      ["PRD-004", "Capacitación operativa del panel Xontrol", "3", "S/ 320.00"],
    ];

    $pdf->SetTextColor(33, 37, 41);
    $pdf->SetFont("Helvetica", "", 9);
    $fill = false;

    foreach ($rows as $row) {
      $pdf->SetFillColor(248, 249, 250);
      $pdf->Cell($w_code, 7, pdf_encode($row[0]), 1, 0, "C", $fill);
      $pdf->Cell($w_item, 7, pdf_encode($row[1]), 1, 0, "L", $fill);
      $pdf->Cell($w_qty, 7, pdf_encode($row[2]), 1, 0, "C", $fill);
      $pdf->Cell($w_amount, 7, pdf_encode($row[3]), 1, 1, "R", $fill);
      $fill = !$fill;
    }

    $pdf->SetFont("Helvetica", "B", 10);
    $pdf->SetFillColor(233, 236, 239);
    $pdf->Cell($w_code + $w_item + $w_qty, 8, pdf_encode("TOTAL GENERAL"), 1, 0, "R", true);
    $pdf->Cell($w_amount, 8, pdf_encode("S/ 1,200.00"), 1, 1, "R", true);
  } elseif ($params["template"] === "receipt") {
    $pdf->SetFont("Helvetica", "B", 12);
    $pdf->Cell($usable_width, 8, pdf_encode("COMPROBANTE INTERNO N.° 001-000245"), 0, 1, "C");
    $pdf->Ln(3);

    $pdf->SetFont("Helvetica", "", 10);
    $pdf->Cell($usable_width * 0.5, 7, pdf_encode("Emitido por: " . APP_NAME), 0, 0, "L");
    $pdf->Cell($usable_width * 0.5, 7, pdf_encode("Fecha: " . date("d/m/Y")), 0, 1, "R");
    $pdf->Cell($usable_width * 0.5, 7, pdf_encode("Cliente: Cliente de Prueba S.A.C."), 0, 0, "L");
    $pdf->Cell($usable_width * 0.5, 7, pdf_encode("Estado: Pagado"), 0, 1, "R");
    $pdf->Ln(4);

    $pdf->SetDrawColor(206, 212, 218);
    $pdf->Line(10, $pdf->GetY(), 10 + $usable_width, $pdf->GetY());
    $pdf->Ln(4);

    $pdf->SetFont("Helvetica", "B", 10);
    $pdf->Cell($usable_width, 7, pdf_encode("Observaciones:"), 0, 1, "L");
    $pdf->SetFont("Helvetica", "", 10);
    $pdf->MultiCell($usable_width, 6, pdf_encode($params["body"]));
    $pdf->Ln(8);

    $pdf->SetFillColor(241, 243, 245);
    $pdf->SetFont("Helvetica", "B", 11);
    $pdf->Cell($usable_width, 10, pdf_encode("IMPORTE TOTAL CANCELADO: S/ 1,200.00"), 1, 1, "C", true);
  } else {
    $pdf->SetFont("Helvetica", "B", 11);
    $pdf->Cell($usable_width, 8, pdf_encode("Contenido del Documento"), 0, 1, "L");
    $pdf->SetFont("Helvetica", "", 10);
    $pdf->MultiCell($usable_width, 6, pdf_encode($params["body"]));
  }

  // Pie de página informativo
  $pdf->Ln(10);
  $pdf->SetFont("Helvetica", "I", 8);
  $pdf->SetTextColor(108, 117, 125);
  $pdf->Cell($usable_width, 6, pdf_encode("Documento generado automáticamente por " . APP_NAME . " con FPDF " . FPDF::VERSION . " - Página " . $pdf->PageNo() . " de {nb}"), 0, 1, "C");

  $filename = "demo-fpdf-" . date("Ymd-His") . ".pdf";
  $pdf->Output($mode, $filename);
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: PARÁMETROS DE ENTRADA Y SALIDA PDF
// -----------------------------------------------------------------------------
$action      = clean_input($_GET["action"] ?? "");
$title       = clean_input($_GET["pdf_title"] ?? "Reporte de Demostración");
$subtitle    = clean_input($_GET["pdf_subtitle"] ?? "Generado con FPDF " . FPDF::VERSION . " en " . APP_NAME);
$orientation = clean_input($_GET["pdf_orientation"] ?? "P");
$size        = clean_input($_GET["pdf_size"] ?? "A4");
$template    = clean_input($_GET["pdf_template"] ?? "report");
$body        = clean_textarea($_GET["pdf_body"] ?? "Este documento demuestra la generación nativa de archivos PDF en PHP usando la librería FPDF, con soporte para encabezados, tablas estilizadas, saltos de línea automáticos y exportación directa.");

if (!in_array($orientation, ["P", "L"], true)) {
  $orientation = "P";
}

if (!in_array($size, ["A4", "Letter", "Legal"], true)) {
  $size = "A4";
}

if (!in_array($template, ["report", "receipt", "letter"], true)) {
  $template = "report";
}

$pdf_params = [
  "title"       => $title !== "" ? $title : "Reporte de Demostración",
  "subtitle"    => $subtitle,
  "orientation" => $orientation,
  "size"        => $size,
  "template"    => $template,
  "body"        => $body,
];

if ($action === "preview") {
  render_demo_pdf($pdf_params, "I");
}

if ($action === "download") {
  render_demo_pdf($pdf_params, "D");
}

$base_query = http_build_query([
  "pdf_title"       => $pdf_params["title"],
  "pdf_subtitle"    => $pdf_params["subtitle"],
  "pdf_orientation" => $pdf_params["orientation"],
  "pdf_size"        => $pdf_params["size"],
  "pdf_template"    => $pdf_params["template"],
  "pdf_body"        => $pdf_params["body"],
]);

$preview_url  = XONTROL_URL . "/components/pdf.php?action=preview&" . $base_query;
$download_url = XONTROL_URL . "/components/pdf.php?action=download&" . $base_query;

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Generador PDF (FPDF) - Componentes - " . APP_NAME;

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
  "Generador PDF (FPDF)"
]);
?>

<div class="row g-3">
  <!-- Columna Formulario -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Configuración del Documento PDF</h5>
      </div>
      <div class="card-body">
        <form method="GET" action="" autocomplete="off">
          <div class="mb-3">
            <label for="pdf_title" class="form-label">Título del Documento <span class="text-danger">*</span></label>
            <input
              type="text"
              class="form-control"
              id="pdf_title"
              name="pdf_title"
              value="<?= $pdf_params["title"] ?>"
              required
            />
          </div>

          <div class="mb-3">
            <label for="pdf_subtitle" class="form-label">Subtítulo</label>
            <input
              type="text"
              class="form-control"
              id="pdf_subtitle"
              name="pdf_subtitle"
              value="<?= $pdf_params["subtitle"] ?>"
            />
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="pdf_orientation" class="form-label">Orientación</label>
              <select class="form-select" id="pdf_orientation" name="pdf_orientation">
                <option value="P" <?= $pdf_params["orientation"] === "P" ? "selected" : "" ?>>Vertical (Portrait)</option>
                <option value="L" <?= $pdf_params["orientation"] === "L" ? "selected" : "" ?>>Horizontal (Landscape)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="pdf_size" class="form-label">Tamaño de Página</label>
              <select class="form-select" id="pdf_size" name="pdf_size">
                <option value="A4" <?= $pdf_params["size"] === "A4" ? "selected" : "" ?>>A4</option>
                <option value="Letter" <?= $pdf_params["size"] === "Letter" ? "selected" : "" ?>>Carta (Letter)</option>
                <option value="Legal" <?= $pdf_params["size"] === "Legal" ? "selected" : "" ?>>Oficio (Legal)</option>
              </select>
            </div>
          </div>

          <div class="mb-3">
            <label for="pdf_template" class="form-label">Plantilla de Ejemplo</label>
            <select class="form-select" id="pdf_template" name="pdf_template">
              <option value="report" <?= $pdf_params["template"] === "report" ? "selected" : "" ?>>Reporte con Tabla</option>
              <option value="receipt" <?= $pdf_params["template"] === "receipt" ? "selected" : "" ?>>Comprobante Interno</option>
              <option value="letter" <?= $pdf_params["template"] === "letter" ? "selected" : "" ?>>Documento de Texto Libre</option>
            </select>
          </div>

          <div class="mb-3">
            <label for="pdf_body" class="form-label">Contenido / Observaciones</label>
            <textarea class="form-control" id="pdf_body" name="pdf_body" rows="4"><?= $pdf_params["body"] ?></textarea>
          </div>

          <div class="d-flex flex-wrap justify-content-end gap-2">
            <a href="<?= $download_url ?>" class="btn btn-outline-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-download me-1"></i>
              Descargar PDF
            </a>
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-file-earmark-pdf me-1"></i>
              Actualizar Vista
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Columna Previsualización -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="card-title mb-0">Previsualización PDF (FPDF <?= FPDF::VERSION ?>)</h5>
        <div class="d-flex gap-1">
          <a href="<?= $preview_url ?>" target="_blank" class="btn btn-sm btn-outline-info text-uppercase fw-bold text-nowrap">
            <i class="bi bi-box-arrow-up-right me-1"></i>
            Abrir
          </a>
          <a href="<?= $download_url ?>" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
            <i class="bi bi-download me-1"></i>
            Descargar
          </a>
        </div>
      </div>
      <div class="card-body">
        <div class="ratio ratio-4x3 border rounded overflow-hidden bg-body-tertiary">
          <iframe src="<?= $preview_url ?>" title="Previsualización de documento PDF"></iframe>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-header">
    <h5 class="card-title mb-0">
      <i class="bi bi-code-slash me-2"></i>
      Ejemplo de Uso en PHP (FPDF)
    </h5>
  </div>
  <div class="card-body">
    <pre class="mb-0"><code class="language-php">&lt;?php
$pdf = new FPDF("P", "mm", "A4");
$pdf->SetTitle("Reporte de Ejemplo");
$pdf->AddPage();

$pdf->SetFont("Helvetica", "B", 16);
$pdf->Cell(0, 10, iconv("UTF-8", "windows-1252//TRANSLIT", "Reporte de Demostración"), 0, 1, "L");

$pdf->SetFont("Helvetica", "", 11);
$pdf->MultiCell(0, 6, iconv("UTF-8", "windows-1252//TRANSLIT", "Documento PDF generado con FPDF."));

// "I" muestra en navegador, "D" fuerza descarga, "F" guarda en disco
$pdf->Output("I", "reporte.pdf");
exit();</code></pre>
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
