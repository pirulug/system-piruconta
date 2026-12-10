<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador", "Usuario"]);

$raw_id      = $_GET["id"] ?? "";
$purchase_id = decrypt_id($raw_id);

if ($purchase_id === false || empty($purchase_id)) {
  Notifier::danger("Identificador de compra inválido.");
  header("Location: " . XONTROL_URL . "/purchases/index.php");
  exit();
}

$query = "SELECT * FROM purchases WHERE purchase_id = :id AND purchase_deleted IS NULL LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $purchase_id);
$stmt->execute();
$purchase = $stmt->fetch(PDO::FETCH_OBJ);

if (!$purchase) {
  Notifier::warning("La compra solicitada no existe o fue eliminada.");
  header("Location: " . XONTROL_URL . "/purchases/index.php");
  exit();
}

$voucher_types = get_sunat_voucher_types("purchase");
$currencies    = get_sunat_currencies();
$default_tc    = get_option("company_default_exchange_rate", "3.7500");

$query = "SELECT partner_id, partner_doc_number, partner_name FROM partners WHERE partner_deleted IS NULL AND partner_status = 1 AND partner_type IN ('supplier', 'both') ORDER BY partner_name ASC";
$stmt  = $connect->prepare($query);
$stmt->execute();
$suppliers = $stmt->fetchAll(PDO::FETCH_OBJ);

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO
// -----------------------------------------------------------------------------
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/purchases/edit.php?id=" . encrypt_id($purchase_id));
    exit();
  }

  $partner_id              = clean_input($_POST["partner_id"] ?? "");
  $purchase_period         = clean_input($_POST["purchase_period"] ?? $purchase->purchase_period);
  $purchase_issue_date     = clean_input($_POST["purchase_issue_date"] ?? $purchase->purchase_issue_date);
  $purchase_due_date       = clean_input($_POST["purchase_due_date"] ?? "");
  $purchase_voucher_type   = clean_input($_POST["purchase_voucher_type"] ?? $purchase->purchase_voucher_type);
  $purchase_series         = strtoupper(clean_input($_POST["purchase_series"] ?? ""));
  $purchase_number         = clean_input($_POST["purchase_number"] ?? "");
  $purchase_currency       = strtoupper(clean_input($_POST["purchase_currency"] ?? "PEN"));
  $purchase_exchange_rate  = clean_input($_POST["purchase_exchange_rate"] ?? "1.0000");
  $purchase_tax_type       = clean_input($_POST["purchase_tax_type"] ?? "gravado");
  $purchase_subtotal       = clean_input($_POST["purchase_subtotal"] ?? "0.00");
  $purchase_exonerated     = clean_input($_POST["purchase_exonerated"] ?? "0.00");
  $purchase_igv_rate       = clean_input($_POST["purchase_igv_rate"] ?? "18.00");
  $purchase_total_input    = clean_input($_POST["purchase_total_input"] ?? "");
  $purchase_calc_mode      = clean_input($_POST["purchase_calc_mode"] ?? "from_base");
  $purchase_detraction_num = clean_input($_POST["purchase_detraction_num"] ?? "");
  $purchase_detraction_dt  = clean_input($_POST["purchase_detraction_date"] ?? "");
  $purchase_payment_status = clean_input($_POST["purchase_payment_status"] ?? "paid");
  $purchase_notes          = clean_textarea($_POST["purchase_notes"] ?? "");
  $purchase_status         = clean_input($_POST["purchase_status"] ?? "1");

  if (!preg_match("/^[0-9]{6}$/", $purchase_period)) {
    $errors["purchase_period"] = "El periodo debe tener formato YYYYMM.";
  }

  if (empty($purchase_issue_date)) {
    $errors["purchase_issue_date"] = "La fecha de emisión es obligatoria.";
  }

  if (empty($purchase_series)) {
    $errors["purchase_series"] = "La serie es obligatoria.";
  }

  if (empty($purchase_number)) {
    $errors["purchase_number"] = "El número correlativo es obligatorio.";
  }

  $forced_total = ($purchase_calc_mode === "from_total" && $purchase_total_input !== "") ? $purchase_total_input : null;

  $calc = calculate_voucher_amounts(
    $purchase_subtotal,
    $purchase_exonerated,
    $purchase_igv_rate,
    $purchase_tax_type,
    $purchase_exchange_rate,
    $purchase_currency,
    $forced_total
  );

  if ($calc["total"] <= 0) {
    $errors["purchase_subtotal"] = "El importe total del comprobante debe ser mayor a cero.";
  }

  $pdf_file = $purchase->purchase_pdf_file;
  $xml_file = $purchase->purchase_xml_file;
  $cdr_file = $purchase->purchase_cdr_file;

  if (empty($errors) && !empty($_FILES["purchase_pdf_file"]["tmp_name"])) {
    $uploader = (new UploadFile())
      ->file($_FILES["purchase_pdf_file"])
      ->dir(PATH_STORAGE . "/uploads/purchases")
      ->allowedTypes(["pdf"])
      ->maxSize(10485760)
      ->prefix("compra_pdf_")
      ->unique();
    $res = $uploader->upload();
    if (!empty($res["success"])) {
      $pdf_file = $res["file_name"];
    } else {
      $errors["purchase_pdf_file"] = $res["message"];
    }
  }

  if (empty($errors) && !empty($_FILES["purchase_xml_file"]["tmp_name"])) {
    $uploader = (new UploadFile())
      ->file($_FILES["purchase_xml_file"])
      ->dir(PATH_STORAGE . "/uploads/purchases")
      ->allowedTypes(["xml"])
      ->maxSize(5242880)
      ->prefix("compra_xml_")
      ->unique();
    $res = $uploader->upload();
    if (!empty($res["success"])) {
      $xml_file = $res["file_name"];
    } else {
      $errors["purchase_xml_file"] = $res["message"];
    }
  }

  if (empty($errors) && !empty($_FILES["purchase_cdr_file"]["tmp_name"])) {
    $uploader = (new UploadFile())
      ->file($_FILES["purchase_cdr_file"])
      ->dir(PATH_STORAGE . "/uploads/purchases")
      ->allowedTypes(["xml", "zip"])
      ->maxSize(5242880)
      ->prefix("compra_cdr_")
      ->unique();
    $res = $uploader->upload();
    if (!empty($res["success"])) {
      $cdr_file = $res["file_name"];
    } else {
      $errors["purchase_cdr_file"] = $res["message"];
    }
  }

  if (empty($errors)) {
    $partner_val       = $partner_id !== "" ? $partner_id : null;
    $due_date_val      = $purchase_due_date !== "" ? $purchase_due_date : null;
    $detraction_dt_val = $purchase_detraction_dt !== "" ? $purchase_detraction_dt : null;

    $query = "UPDATE purchases SET
        partner_id = :partner_id,
        purchase_period = :period,
        purchase_issue_date = :issue_date,
        purchase_due_date = :due_date,
        purchase_voucher_type = :voucher_type,
        purchase_series = :series,
        purchase_number = :number,
        purchase_currency = :currency,
        purchase_exchange_rate = :exchange_rate,
        purchase_tax_type = :tax_type,
        purchase_subtotal = :subtotal,
        purchase_exonerated = :exonerated,
        purchase_igv_rate = :igv_rate,
        purchase_igv = :igv,
        purchase_total = :total,
        purchase_subtotal_pen = :subtotal_pen,
        purchase_exonerated_pen = :exonerated_pen,
        purchase_igv_pen = :igv_pen,
        purchase_total_pen = :total_pen,
        purchase_detraction_num = :detraction_num,
        purchase_detraction_date = :detraction_date,
        purchase_payment_status = :payment_status,
        purchase_pdf_file = :pdf_file,
        purchase_xml_file = :xml_file,
        purchase_cdr_file = :cdr_file,
        purchase_notes = :notes,
        purchase_status = :status
      WHERE purchase_id = :id";
    $stmt = $connect->prepare($query);
    $stmt->bindParam(":partner_id", $partner_val);
    $stmt->bindParam(":period", $purchase_period);
    $stmt->bindParam(":issue_date", $purchase_issue_date);
    $stmt->bindParam(":due_date", $due_date_val);
    $stmt->bindParam(":voucher_type", $purchase_voucher_type);
    $stmt->bindParam(":series", $purchase_series);
    $stmt->bindParam(":number", $purchase_number);
    $stmt->bindParam(":currency", $purchase_currency);
    $stmt->bindParam(":exchange_rate", $calc["exchange_rate"]);
    $stmt->bindParam(":tax_type", $purchase_tax_type);
    $stmt->bindParam(":subtotal", $calc["subtotal"]);
    $stmt->bindParam(":exonerated", $calc["exonerated"]);
    $stmt->bindParam(":igv_rate", $calc["igv_rate"]);
    $stmt->bindParam(":igv", $calc["igv"]);
    $stmt->bindParam(":total", $calc["total"]);
    $stmt->bindParam(":subtotal_pen", $calc["subtotal_pen"]);
    $stmt->bindParam(":exonerated_pen", $calc["exonerated_pen"]);
    $stmt->bindParam(":igv_pen", $calc["igv_pen"]);
    $stmt->bindParam(":total_pen", $calc["total_pen"]);
    $stmt->bindParam(":detraction_num", $purchase_detraction_num);
    $stmt->bindParam(":detraction_date", $detraction_dt_val);
    $stmt->bindParam(":payment_status", $purchase_payment_status);
    $stmt->bindParam(":pdf_file", $pdf_file);
    $stmt->bindParam(":xml_file", $xml_file);
    $stmt->bindParam(":cdr_file", $cdr_file);
    $stmt->bindParam(":notes", $purchase_notes);
    $stmt->bindParam(":status", $purchase_status);
    $stmt->bindParam(":id", $purchase_id);
    $stmt->execute();

    Notifier::success("Compra actualizada exitosamente.");
    header("Location: " . XONTROL_URL . "/purchases/index.php?period=" . $purchase_period);
    exit();
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Editar Compra - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Editar Compra", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Registro de Compras" => XONTROL_URL . "/purchases/index.php",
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
            <i class="bi bi-receipt me-2"></i>
            Datos del Comprobante de Compra
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-12">
              <label for="partner_id" class="form-label">Proveedor</label>
              <select class="form-select" id="partner_id" name="partner_id">
                <option value="">-- Seleccionar --</option>
                <?php foreach ($suppliers as $sup): ?>
                  <option value="<?= $sup->partner_id ?>" <?= strval($_POST["partner_id"] ?? $purchase->partner_id) === strval($sup->partner_id) ? "selected" : "" ?>>
                    <?= $sup->partner_doc_number ?> - <?= $sup->partner_name ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-4">
              <label for="purchase_period" class="form-label">Periodo (YYYYMM) <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= isset($errors["purchase_period"]) ? "is-invalid" : "" ?>"
                id="purchase_period"
                name="purchase_period"
                maxlength="6"
                required
                value="<?= $_POST["purchase_period"] ?? $purchase->purchase_period ?>"
              >
              <?php if (isset($errors["purchase_period"])): ?>
                <div class="invalid-feedback"><?= $errors["purchase_period"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label for="purchase_issue_date" class="form-label">Fecha de Emisión <span class="text-danger">*</span></label>
              <input
                type="date"
                class="form-control <?= isset($errors["purchase_issue_date"]) ? "is-invalid" : "" ?>"
                id="purchase_issue_date"
                name="purchase_issue_date"
                required
                value="<?= $_POST["purchase_issue_date"] ?? $purchase->purchase_issue_date ?>"
              >
              <?php if (isset($errors["purchase_issue_date"])): ?>
                <div class="invalid-feedback"><?= $errors["purchase_issue_date"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label for="purchase_due_date" class="form-label">Fecha de Vencimiento</label>
              <input
                type="date"
                class="form-control"
                id="purchase_due_date"
                name="purchase_due_date"
                value="<?= $_POST["purchase_due_date"] ?? $purchase->purchase_due_date ?>"
              >
            </div>

            <div class="col-md-6">
              <label for="purchase_voucher_type" class="form-label">Tipo de Comprobante <span class="text-danger">*</span></label>
              <select class="form-select" id="purchase_voucher_type" name="purchase_voucher_type" required>
                <option value="">-- Seleccionar --</option>
                <?php foreach ($voucher_types as $code => $label): ?>
                  <option value="<?= $code ?>" <?= ($_POST["purchase_voucher_type"] ?? $purchase->purchase_voucher_type) === $code ? "selected" : "" ?>>
                    <?= $label ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-3">
              <label for="purchase_series" class="form-label">Serie <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= isset($errors["purchase_series"]) ? "is-invalid" : "" ?>"
                id="purchase_series"
                name="purchase_series"
                required
                value="<?= $_POST["purchase_series"] ?? $purchase->purchase_series ?>"
              >
              <?php if (isset($errors["purchase_series"])): ?>
                <div class="invalid-feedback"><?= $errors["purchase_series"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-3">
              <label for="purchase_number" class="form-label">Número <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= isset($errors["purchase_number"]) ? "is-invalid" : "" ?>"
                id="purchase_number"
                name="purchase_number"
                required
                value="<?= $_POST["purchase_number"] ?? $purchase->purchase_number ?>"
              >
              <?php if (isset($errors["purchase_number"])): ?>
                <div class="invalid-feedback"><?= $errors["purchase_number"] ?></div>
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
          <input type="hidden" name="purchase_calc_mode" value="<?= $_POST["purchase_calc_mode"] ?? "from_total" ?>" data-voucher-calc-mode>
          <div class="row g-3">
            <div class="col-md-4">
              <label for="purchase_tax_type" class="form-label">Afectación Tributaria</label>
              <select class="form-select" id="purchase_tax_type" name="purchase_tax_type" data-voucher-tax-type>
                <option value="gravado" <?= ($_POST["purchase_tax_type"] ?? $purchase->purchase_tax_type) === "gravado" ? "selected" : "" ?>>Gravado (IGV)</option>
                <option value="exonerado" <?= ($_POST["purchase_tax_type"] ?? $purchase->purchase_tax_type) === "exonerado" ? "selected" : "" ?>>Exonerado</option>
                <option value="inafecto" <?= ($_POST["purchase_tax_type"] ?? $purchase->purchase_tax_type) === "inafecto" ? "selected" : "" ?>>Inafecto</option>
                <option value="mixto" <?= ($_POST["purchase_tax_type"] ?? $purchase->purchase_tax_type) === "mixto" ? "selected" : "" ?>>Mixto (Gravado + No Gravado)</option>
              </select>
            </div>

            <div class="col-md-4">
              <label for="purchase_total_input" class="form-label">Monto Final (Total con IGV) <span class="text-danger">*</span></label>
              <input
                type="number"
                step="0.01"
                min="0"
                class="form-control <?= isset($errors["purchase_subtotal"]) ? "is-invalid" : "" ?>"
                id="purchase_total_input"
                name="purchase_total_input"
                data-voucher-total-input
                value="<?= $_POST["purchase_total_input"] ?? $purchase->purchase_total ?>"
              >
              <?php if (isset($errors["purchase_subtotal"])): ?>
                <div class="invalid-feedback"><?= $errors["purchase_subtotal"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label for="purchase_subtotal" class="form-label">Base Gravada (Sin IGV)</label>
              <input
                type="number"
                step="0.01"
                min="0"
                class="form-control"
                id="purchase_subtotal"
                name="purchase_subtotal"
                data-voucher-subtotal
                value="<?= $_POST["purchase_subtotal"] ?? $purchase->purchase_subtotal ?>"
              >
            </div>

            <div class="col-md-4">
              <label for="purchase_exonerated" class="form-label">No Gravado / Exonerado</label>
              <input
                type="number"
                step="0.01"
                min="0"
                class="form-control"
                id="purchase_exonerated"
                name="purchase_exonerated"
                data-voucher-exonerated
                value="<?= $_POST["purchase_exonerated"] ?? $purchase->purchase_exonerated ?>"
              >
            </div>

            <div class="col-md-4">
              <label for="purchase_igv_rate" class="form-label">Tasa IGV (%)</label>
              <input
                type="number"
                step="0.01"
                min="0"
                max="100"
                class="form-control"
                id="purchase_igv_rate"
                name="purchase_igv_rate"
                data-voucher-igv-rate
                value="<?= $_POST["purchase_igv_rate"] ?? $purchase->purchase_igv_rate ?>"
              >
            </div>

            <div class="col-md-12">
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
            Detracción y Observaciones
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="purchase_detraction_num" class="form-label">Constancia de Detracción (N°)</label>
              <input
                type="text"
                class="form-control"
                id="purchase_detraction_num"
                name="purchase_detraction_num"
                value="<?= $_POST["purchase_detraction_num"] ?? $purchase->purchase_detraction_num ?>"
              >
            </div>

            <div class="col-md-6">
              <label for="purchase_detraction_date" class="form-label">Fecha de Detracción</label>
              <input
                type="date"
                class="form-control"
                id="purchase_detraction_date"
                name="purchase_detraction_date"
                value="<?= $_POST["purchase_detraction_date"] ?? $purchase->purchase_detraction_date ?>"
              >
            </div>

            <div class="col-md-12">
              <label for="purchase_notes" class="form-label">Glosa / Observaciones</label>
              <textarea class="form-control" id="purchase_notes" name="purchase_notes" rows="2"><?= $_POST["purchase_notes"] ?? $purchase->purchase_notes ?></textarea>
            </div>
          </div>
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
            <label for="purchase_currency" class="form-label">Moneda</label>
            <select class="form-select" id="purchase_currency" name="purchase_currency" data-voucher-currency>
              <?php foreach ($currencies as $code => $label): ?>
                <option value="<?= $code ?>" <?= ($_POST["purchase_currency"] ?? $purchase->purchase_currency) === $code ? "selected" : "" ?>>
                  <?= $label ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label for="purchase_exchange_rate" class="form-label">Tipo de Cambio SUNAT</label>
            <div class="input-group">
              <input
                type="number"
                step="0.0001"
                min="0.0001"
                class="form-control"
                id="purchase_exchange_rate"
                name="purchase_exchange_rate"
                data-voucher-exchange
                value="<?= $_POST["purchase_exchange_rate"] ?? $purchase->purchase_exchange_rate ?>"
              >
              <button
                type="button"
                class="btn btn-outline-primary text-uppercase small fw-bold text-nowrap"
                data-apiperu-lookup="tc"
                data-tc-target="purchase_exchange_rate"
                data-tc-date-source="purchase_issue_date"
                data-tc-feedback="purchase_tc_feedback"
              >
                <i class="bi bi-arrow-repeat me-1"></i>
                SUNAT
              </button>
            </div>
            <div id="purchase_tc_feedback" class="small mt-1 d-none"></div>
          </div>

          <div class="mb-3">
            <label for="purchase_payment_status" class="form-label">Condición de Pago</label>
            <select class="form-select" id="purchase_payment_status" name="purchase_payment_status">
              <option value="paid" <?= ($_POST["purchase_payment_status"] ?? $purchase->purchase_payment_status) === "paid" ? "selected" : "" ?>>Pagado</option>
              <option value="pending" <?= ($_POST["purchase_payment_status"] ?? $purchase->purchase_payment_status) === "pending" ? "selected" : "" ?>>Pendiente</option>
            </select>
          </div>

          <div class="mb-0">
            <label for="purchase_status" class="form-label">Estado del Comprobante</label>
            <select class="form-select" id="purchase_status" name="purchase_status">
              <option value="1" <?= strval($_POST["purchase_status"] ?? $purchase->purchase_status) === "1" ? "selected" : "" ?>>Válido</option>
              <option value="0" <?= strval($_POST["purchase_status"] ?? $purchase->purchase_status) === "0" ? "selected" : "" ?>>Anulado</option>
            </select>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-paperclip me-2"></i>
            Adjuntos (PDF / XML / CDR)
          </h5>
        </div>
        <div class="card-body">
          <div class="mb-3">
            <label for="purchase_pdf_file" class="form-label">Archivo PDF</label>
            <?php if (!empty($purchase->purchase_pdf_file)): ?>
              <div class="mb-2">
                <a href="<?= APP_URL ?>/storage/uploads/purchases/<?= $purchase->purchase_pdf_file ?>" target="_blank" class="btn btn-sm btn-outline-danger text-uppercase fw-bold text-nowrap">
                  <i class="bi bi-file-earmark-pdf me-1"></i>
                  Ver PDF Actual
                </a>
              </div>
            <?php endif; ?>
            <input
              type="file"
              class="form-control <?= isset($errors["purchase_pdf_file"]) ? "is-invalid" : "" ?>"
              id="purchase_pdf_file"
              name="purchase_pdf_file"
              accept=".pdf,application/pdf"
            >
            <?php if (isset($errors["purchase_pdf_file"])): ?>
              <div class="invalid-feedback"><?= $errors["purchase_pdf_file"] ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label for="purchase_xml_file" class="form-label">Archivo XML (SUNAT)</label>
            <?php if (!empty($purchase->purchase_xml_file)): ?>
              <div class="mb-2">
                <a href="<?= APP_URL ?>/storage/uploads/purchases/<?= $purchase->purchase_xml_file ?>" target="_blank" class="btn btn-sm btn-outline-info text-uppercase fw-bold text-nowrap">
                  <i class="bi bi-filetype-xml me-1"></i>
                  Ver XML Actual
                </a>
              </div>
            <?php endif; ?>
            <input
              type="file"
              class="form-control <?= isset($errors["purchase_xml_file"]) ? "is-invalid" : "" ?>"
              id="purchase_xml_file"
              name="purchase_xml_file"
              accept=".xml,application/xml,text/xml"
            >
            <?php if (isset($errors["purchase_xml_file"])): ?>
              <div class="invalid-feedback"><?= $errors["purchase_xml_file"] ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-0">
            <label for="purchase_cdr_file" class="form-label">Archivo CDR (Constancia XML / ZIP)</label>
            <?php if (!empty($purchase->purchase_cdr_file)): ?>
              <div class="mb-2">
                <a href="<?= APP_URL ?>/storage/uploads/purchases/<?= $purchase->purchase_cdr_file ?>" target="_blank" class="btn btn-sm btn-outline-success text-uppercase fw-bold text-nowrap">
                  <i class="bi bi-patch-check me-1"></i>
                  Ver CDR Actual
                </a>
              </div>
            <?php endif; ?>
            <input
              type="file"
              class="form-control <?= isset($errors["purchase_cdr_file"]) ? "is-invalid" : "" ?>"
              id="purchase_cdr_file"
              name="purchase_cdr_file"
              accept=".xml,.zip,application/xml,text/xml,application/zip"
            >
            <?php if (isset($errors["purchase_cdr_file"])): ?>
              <div class="invalid-feedback"><?= $errors["purchase_cdr_file"] ?></div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/purchases/index.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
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
