<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador", "Usuario"]);

$raw_id  = $_GET["id"] ?? "";
$sale_id = decrypt_id($raw_id);

if ($sale_id === false || empty($sale_id)) {
  Notifier::danger("Identificador de venta inválido.");
  header("Location: " . XONTROL_URL . "/sales/index.php");
  exit();
}

$query = "SELECT * FROM sales WHERE sale_id = :id AND sale_deleted IS NULL LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $sale_id);
$stmt->execute();
$sale = $stmt->fetch(PDO::FETCH_OBJ);

if (!$sale) {
  Notifier::warning("La venta solicitada no existe o fue eliminada.");
  header("Location: " . XONTROL_URL . "/sales/index.php");
  exit();
}

$voucher_types = get_sunat_voucher_types("sale");
$currencies    = get_sunat_currencies();
$default_tc    = get_option("company_default_exchange_rate", "3.7500");

$query = "SELECT partner_id, partner_doc_number, partner_name FROM partners WHERE partner_deleted IS NULL AND partner_status = 1 AND partner_type IN ('customer', 'both') ORDER BY partner_name ASC";
$stmt  = $connect->prepare($query);
$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_OBJ);

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO
// -----------------------------------------------------------------------------
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/sales/edit.php?id=" . encrypt_id($sale_id));
    exit();
  }

  $partner_id          = clean_input($_POST["partner_id"] ?? "");
  $sale_period         = clean_input($_POST["sale_period"] ?? $sale->sale_period);
  $sale_issue_date     = clean_input($_POST["sale_issue_date"] ?? $sale->sale_issue_date);
  $sale_due_date       = clean_input($_POST["sale_due_date"] ?? "");
  $sale_voucher_type   = clean_input($_POST["sale_voucher_type"] ?? $sale->sale_voucher_type);
  $sale_series         = strtoupper(clean_input($_POST["sale_series"] ?? ""));
  $sale_number         = clean_input($_POST["sale_number"] ?? "");
  $sale_currency       = strtoupper(clean_input($_POST["sale_currency"] ?? "PEN"));
  $sale_exchange_rate  = clean_input($_POST["sale_exchange_rate"] ?? "1.0000");
  $sale_tax_type       = clean_input($_POST["sale_tax_type"] ?? "gravado");
  $sale_subtotal       = clean_input($_POST["sale_subtotal"] ?? "0.00");
  $sale_exonerated     = clean_input($_POST["sale_exonerated"] ?? "0.00");
  $sale_igv_rate       = clean_input($_POST["sale_igv_rate"] ?? "18.00");
  $sale_payment_status = clean_input($_POST["sale_payment_status"] ?? "paid");
  $sale_notes          = clean_textarea($_POST["sale_notes"] ?? "");
  $sale_status         = clean_input($_POST["sale_status"] ?? "1");

  if (!preg_match("/^[0-9]{6}$/", $sale_period)) {
    $errors["sale_period"] = "El periodo debe tener formato YYYYMM.";
  }

  if (empty($sale_issue_date)) {
    $errors["sale_issue_date"] = "La fecha de emisión es obligatoria.";
  }

  if (empty($sale_series)) {
    $errors["sale_series"] = "La serie es obligatoria.";
  }

  if (empty($sale_number)) {
    $errors["sale_number"] = "El número correlativo es obligatorio.";
  }

  $calc = calculate_voucher_amounts(
    $sale_subtotal,
    $sale_exonerated,
    $sale_igv_rate,
    $sale_tax_type,
    $sale_exchange_rate,
    $sale_currency
  );

  if ($calc["total"] <= 0) {
    $errors["sale_subtotal"] = "El importe total de la venta debe ser mayor a cero.";
  }

  $pdf_file = $sale->sale_pdf_file;
  $xml_file = $sale->sale_xml_file;

  if (empty($errors) && !empty($_FILES["sale_pdf_file"]["tmp_name"])) {
    $uploader = (new UploadFile())
      ->file($_FILES["sale_pdf_file"])
      ->dir(PATH_STORAGE . "/uploads/sales")
      ->allowedTypes(["pdf"])
      ->maxSize(10485760)
      ->prefix("venta_pdf_")
      ->unique();
    $res = $uploader->upload();
    if (!empty($res["success"])) {
      $pdf_file = $res["file_name"];
    } else {
      $errors["sale_pdf_file"] = $res["message"];
    }
  }

  if (empty($errors) && !empty($_FILES["sale_xml_file"]["tmp_name"])) {
    $uploader = (new UploadFile())
      ->file($_FILES["sale_xml_file"])
      ->dir(PATH_STORAGE . "/uploads/sales")
      ->allowedTypes(["xml"])
      ->maxSize(5242880)
      ->prefix("venta_xml_")
      ->unique();
    $res = $uploader->upload();
    if (!empty($res["success"])) {
      $xml_file = $res["file_name"];
    } else {
      $errors["sale_xml_file"] = $res["message"];
    }
  }

  if (empty($errors)) {
    $partner_val  = $partner_id !== "" ? $partner_id : null;
    $due_date_val = $sale_due_date !== "" ? $sale_due_date : null;

    $query = "UPDATE sales SET
        partner_id = :partner_id,
        sale_period = :period,
        sale_issue_date = :issue_date,
        sale_due_date = :due_date,
        sale_voucher_type = :voucher_type,
        sale_series = :series,
        sale_number = :number,
        sale_currency = :currency,
        sale_exchange_rate = :exchange_rate,
        sale_tax_type = :tax_type,
        sale_subtotal = :subtotal,
        sale_exonerated = :exonerated,
        sale_igv_rate = :igv_rate,
        sale_igv = :igv,
        sale_total = :total,
        sale_subtotal_pen = :subtotal_pen,
        sale_exonerated_pen = :exonerated_pen,
        sale_igv_pen = :igv_pen,
        sale_total_pen = :total_pen,
        sale_payment_status = :payment_status,
        sale_pdf_file = :pdf_file,
        sale_xml_file = :xml_file,
        sale_notes = :notes,
        sale_status = :status
      WHERE sale_id = :id";
    $stmt = $connect->prepare($query);
    $stmt->bindParam(":partner_id", $partner_val);
    $stmt->bindParam(":period", $sale_period);
    $stmt->bindParam(":issue_date", $sale_issue_date);
    $stmt->bindParam(":due_date", $due_date_val);
    $stmt->bindParam(":voucher_type", $sale_voucher_type);
    $stmt->bindParam(":series", $sale_series);
    $stmt->bindParam(":number", $sale_number);
    $stmt->bindParam(":currency", $sale_currency);
    $stmt->bindParam(":exchange_rate", $calc["exchange_rate"]);
    $stmt->bindParam(":tax_type", $sale_tax_type);
    $stmt->bindParam(":subtotal", $calc["subtotal"]);
    $stmt->bindParam(":exonerated", $calc["exonerated"]);
    $stmt->bindParam(":igv_rate", $calc["igv_rate"]);
    $stmt->bindParam(":igv", $calc["igv"]);
    $stmt->bindParam(":total", $calc["total"]);
    $stmt->bindParam(":subtotal_pen", $calc["subtotal_pen"]);
    $stmt->bindParam(":exonerated_pen", $calc["exonerated_pen"]);
    $stmt->bindParam(":igv_pen", $calc["igv_pen"]);
    $stmt->bindParam(":total_pen", $calc["total_pen"]);
    $stmt->bindParam(":payment_status", $sale_payment_status);
    $stmt->bindParam(":pdf_file", $pdf_file);
    $stmt->bindParam(":xml_file", $xml_file);
    $stmt->bindParam(":notes", $sale_notes);
    $stmt->bindParam(":status", $sale_status);
    $stmt->bindParam(":id", $sale_id);
    $stmt->execute();

    Notifier::success("Venta actualizada exitosamente.");
    header("Location: " . XONTROL_URL . "/sales/index.php?period=" . $sale_period);
    exit();
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Editar Venta - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Editar Venta", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Registro de Ventas" => XONTROL_URL . "/sales/index.php",
  "Editar"
]);
?>

<form method="POST" enctype="multipart/form-data" autocomplete="off">
  <?= csrf_field() ?>

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-receipt-cutoff me-2"></i>
            Datos del Comprobante de Venta
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-12">
              <label for="partner_id" class="form-label">Cliente</label>
              <select class="form-select" id="partner_id" name="partner_id">
                <option value="">-- Seleccionar --</option>
                <?php foreach ($customers as $cust): ?>
                  <option value="<?= $cust->partner_id ?>" <?= strval($_POST["partner_id"] ?? $sale->partner_id) === strval($cust->partner_id) ? "selected" : "" ?>>
                    <?= $cust->partner_doc_number ?> - <?= $cust->partner_name ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-4">
              <label for="sale_period" class="form-label">Periodo (YYYYMM) <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= isset($errors["sale_period"]) ? "is-invalid" : "" ?>"
                id="sale_period"
                name="sale_period"
                maxlength="6"
                required
                value="<?= $_POST["sale_period"] ?? $sale->sale_period ?>"
              >
              <?php if (isset($errors["sale_period"])): ?>
                <div class="invalid-feedback"><?= $errors["sale_period"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label for="sale_issue_date" class="form-label">Fecha de Emisión <span class="text-danger">*</span></label>
              <input
                type="date"
                class="form-control <?= isset($errors["sale_issue_date"]) ? "is-invalid" : "" ?>"
                id="sale_issue_date"
                name="sale_issue_date"
                required
                value="<?= $_POST["sale_issue_date"] ?? $sale->sale_issue_date ?>"
              >
              <?php if (isset($errors["sale_issue_date"])): ?>
                <div class="invalid-feedback"><?= $errors["sale_issue_date"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label for="sale_due_date" class="form-label">Fecha de Vencimiento</label>
              <input
                type="date"
                class="form-control"
                id="sale_due_date"
                name="sale_due_date"
                value="<?= $_POST["sale_due_date"] ?? $sale->sale_due_date ?>"
              >
            </div>

            <div class="col-md-6">
              <label for="sale_voucher_type" class="form-label">Tipo de Comprobante <span class="text-danger">*</span></label>
              <select class="form-select" id="sale_voucher_type" name="sale_voucher_type" required>
                <option value="">-- Seleccionar --</option>
                <?php foreach ($voucher_types as $code => $label): ?>
                  <option value="<?= $code ?>" <?= ($_POST["sale_voucher_type"] ?? $sale->sale_voucher_type) === $code ? "selected" : "" ?>>
                    <?= $label ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-3">
              <label for="sale_series" class="form-label">Serie <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= isset($errors["sale_series"]) ? "is-invalid" : "" ?>"
                id="sale_series"
                name="sale_series"
                required
                value="<?= $_POST["sale_series"] ?? $sale->sale_series ?>"
              >
              <?php if (isset($errors["sale_series"])): ?>
                <div class="invalid-feedback"><?= $errors["sale_series"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-3">
              <label for="sale_number" class="form-label">Número <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= isset($errors["sale_number"]) ? "is-invalid" : "" ?>"
                id="sale_number"
                name="sale_number"
                required
                value="<?= $_POST["sale_number"] ?? $sale->sale_number ?>"
              >
              <?php if (isset($errors["sale_number"])): ?>
                <div class="invalid-feedback"><?= $errors["sale_number"] ?></div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-calculator me-2"></i>
            Importes e Impuestos
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label for="sale_tax_type" class="form-label">Afectación Tributaria</label>
              <select class="form-select" id="sale_tax_type" name="sale_tax_type" data-voucher-tax-type>
                <option value="gravado" <?= ($_POST["sale_tax_type"] ?? $sale->sale_tax_type) === "gravado" ? "selected" : "" ?>>Gravado (IGV)</option>
                <option value="exonerado" <?= ($_POST["sale_tax_type"] ?? $sale->sale_tax_type) === "exonerado" ? "selected" : "" ?>>Exonerado</option>
                <option value="inafecto" <?= ($_POST["sale_tax_type"] ?? $sale->sale_tax_type) === "inafecto" ? "selected" : "" ?>>Inafecto</option>
                <option value="exportacion" <?= ($_POST["sale_tax_type"] ?? $sale->sale_tax_type) === "exportacion" ? "selected" : "" ?>>Exportación</option>
              </select>
            </div>

            <div class="col-md-4">
              <label for="sale_subtotal" class="form-label">Base Gravada <span class="text-danger">*</span></label>
              <input
                type="number"
                step="0.01"
                min="0"
                class="form-control <?= isset($errors["sale_subtotal"]) ? "is-invalid" : "" ?>"
                id="sale_subtotal"
                name="sale_subtotal"
                data-voucher-subtotal
                value="<?= $_POST["sale_subtotal"] ?? $sale->sale_subtotal ?>"
              >
              <?php if (isset($errors["sale_subtotal"])): ?>
                <div class="invalid-feedback"><?= $errors["sale_subtotal"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label for="sale_exonerated" class="form-label">Exonerado / Inafecto / Exp.</label>
              <input
                type="number"
                step="0.01"
                min="0"
                class="form-control"
                id="sale_exonerated"
                name="sale_exonerated"
                data-voucher-exonerated
                value="<?= $_POST["sale_exonerated"] ?? $sale->sale_exonerated ?>"
              >
            </div>

            <div class="col-md-4">
              <label for="sale_igv_rate" class="form-label">Tasa IGV (%)</label>
              <input
                type="number"
                step="0.01"
                min="0"
                max="100"
                class="form-control"
                id="sale_igv_rate"
                name="sale_igv_rate"
                data-voucher-igv-rate
                value="<?= $_POST["sale_igv_rate"] ?? $sale->sale_igv_rate ?>"
              >
            </div>

            <div class="col-md-8">
              <div class="bg-body-tertiary p-3 rounded d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                  <div class="small text-body-secondary">IGV Calculado</div>
                  <div class="fw-bold fs-5" data-voucher-igv-preview>S/ 0.00</div>
                </div>
                <div>
                  <div class="small text-body-secondary">Total Comprobante</div>
                  <div class="fw-bold fs-5 text-primary" data-voucher-total-preview>S/ 0.00</div>
                </div>
                <div class="d-none" data-voucher-pen-box>
                  <div class="small text-body-secondary">Equivalente Soles</div>
                  <div class="fw-bold fs-5 text-success" data-voucher-pen-preview>S/ 0.00</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-card-text me-2"></i>
            Observaciones
          </h5>
        </div>
        <div class="card-body">
          <label for="sale_notes" class="form-label">Glosa / Observaciones</label>
          <textarea class="form-control" id="sale_notes" name="sale_notes" rows="2"><?= $_POST["sale_notes"] ?? $sale->sale_notes ?></textarea>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card mb-3">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-currency-exchange me-2"></i>
            Moneda y Estado
          </h5>
        </div>
        <div class="card-body">
          <div class="mb-3">
            <label for="sale_currency" class="form-label">Moneda</label>
            <select class="form-select" id="sale_currency" name="sale_currency" data-voucher-currency>
              <?php foreach ($currencies as $code => $label): ?>
                <option value="<?= $code ?>" <?= ($_POST["sale_currency"] ?? $sale->sale_currency) === $code ? "selected" : "" ?>>
                  <?= $label ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label for="sale_exchange_rate" class="form-label">Tipo de Cambio SUNAT</label>
            <div class="input-group">
              <input
                type="number"
                step="0.0001"
                min="0.0001"
                class="form-control"
                id="sale_exchange_rate"
                name="sale_exchange_rate"
                data-voucher-exchange
                value="<?= $_POST["sale_exchange_rate"] ?? $sale->sale_exchange_rate ?>"
              >
              <button
                type="button"
                class="btn btn-outline-primary text-uppercase small fw-bold text-nowrap"
                data-apiperu-lookup="tc"
                data-tc-target="sale_exchange_rate"
                data-tc-date-source="sale_issue_date"
                data-tc-feedback="sale_tc_feedback"
              >
                <i class="bi bi-arrow-repeat me-1"></i>
                SUNAT
              </button>
            </div>
            <div id="sale_tc_feedback" class="small mt-1 d-none"></div>
          </div>

          <div class="mb-3">
            <label for="sale_payment_status" class="form-label">Estado de Cobro</label>
            <select class="form-select" id="sale_payment_status" name="sale_payment_status">
              <option value="paid" <?= ($_POST["sale_payment_status"] ?? $sale->sale_payment_status) === "paid" ? "selected" : "" ?>>Cobrado</option>
              <option value="pending" <?= ($_POST["sale_payment_status"] ?? $sale->sale_payment_status) === "pending" ? "selected" : "" ?>>Pendiente</option>
            </select>
          </div>

          <div class="mb-0">
            <label for="sale_status" class="form-label">Estado del Comprobante</label>
            <select class="form-select" id="sale_status" name="sale_status">
              <option value="1" <?= strval($_POST["sale_status"] ?? $sale->sale_status) === "1" ? "selected" : "" ?>>Válido</option>
              <option value="0" <?= strval($_POST["sale_status"] ?? $sale->sale_status) === "0" ? "selected" : "" ?>>Anulado</option>
            </select>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-paperclip me-2"></i>
            Adjuntos (PDF / XML)
          </h5>
        </div>
        <div class="card-body">
          <div class="mb-3">
            <label for="sale_pdf_file" class="form-label">Archivo PDF</label>
            <?php if (!empty($sale->sale_pdf_file)): ?>
              <div class="mb-2">
                <a href="<?= APP_URL ?>/storage/uploads/sales/<?= $sale->sale_pdf_file ?>" target="_blank" class="btn btn-sm btn-outline-danger text-uppercase fw-bold text-nowrap">
                  <i class="bi bi-file-earmark-pdf me-1"></i>
                  Ver PDF Actual
                </a>
              </div>
            <?php endif; ?>
            <input
              type="file"
              class="form-control <?= isset($errors["sale_pdf_file"]) ? "is-invalid" : "" ?>"
              id="sale_pdf_file"
              name="sale_pdf_file"
              accept=".pdf,application/pdf"
            >
            <?php if (isset($errors["sale_pdf_file"])): ?>
              <div class="invalid-feedback"><?= $errors["sale_pdf_file"] ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-0">
            <label for="sale_xml_file" class="form-label">Archivo XML (SUNAT)</label>
            <?php if (!empty($sale->sale_xml_file)): ?>
              <div class="mb-2">
                <a href="<?= APP_URL ?>/storage/uploads/sales/<?= $sale->sale_xml_file ?>" target="_blank" class="btn btn-sm btn-outline-info text-uppercase fw-bold text-nowrap">
                  <i class="bi bi-filetype-xml me-1"></i>
                  Ver XML Actual
                </a>
              </div>
            <?php endif; ?>
            <input
              type="file"
              class="form-control <?= isset($errors["sale_xml_file"]) ? "is-invalid" : "" ?>"
              id="sale_xml_file"
              name="sale_xml_file"
              accept=".xml,application/xml,text/xml"
            >
            <?php if (isset($errors["sale_xml_file"])): ?>
              <div class="invalid-feedback"><?= $errors["sale_xml_file"] ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/sales/index.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
      <i class="bi bi-x-lg me-2"></i>
      <span>Cancelar</span>
    </a>
    <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Cambios</span>
    </button>
  </div>
</form>

<?php script_start(); ?>
<script>
  window.VOUCHER_CALC_CONFIG = {
    defaultExchangeRate: <?= json_encode(floatval($default_tc)) ?>,
  };
  window.APIPERU_CONFIG = {
    endpoint: <?= json_encode(XONTROL_URL . "/api/apiperu.php") ?>,
  };
</script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/accounting/voucher-calc.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/accounting/apiperu-lookup.js"></script>
<?php script_end(); ?>

<?php render_partial("xontrol/footer"); ?>
