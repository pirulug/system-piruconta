<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador", "Usuario"]);

$raw_id     = $_GET["id"] ?? "";
$partner_id = decrypt_id($raw_id);

if ($partner_id === false || empty($partner_id)) {
  Notifier::danger("Identificador de registro inválido.");
  header("Location: " . XONTROL_URL . "/partners/index.php");
  exit();
}

$query = "SELECT * FROM partners WHERE partner_id = :id AND partner_deleted IS NULL LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $partner_id);
$stmt->execute();
$partner = $stmt->fetch(PDO::FETCH_OBJ);

if (!$partner) {
  Notifier::warning("El registro solicitado no existe o fue eliminado.");
  header("Location: " . XONTROL_URL . "/partners/index.php");
  exit();
}

$doc_types = get_sunat_doc_types();

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO
// -----------------------------------------------------------------------------
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/partners/edit.php?id=" . encrypt_id($partner_id));
    exit();
  }

  $partner_type       = clean_input($_POST["partner_type"] ?? "both");
  $partner_doc_type   = clean_input($_POST["partner_doc_type"] ?? "6");
  $partner_doc_number = clean_input($_POST["partner_doc_number"] ?? "");
  $partner_name       = clean_input($_POST["partner_name"] ?? "");
  $partner_trade_name = clean_input($_POST["partner_trade_name"] ?? "");
  $partner_address    = clean_input($_POST["partner_address"] ?? "");
  $partner_email      = clean_email($_POST["partner_email"] ?? "");
  $partner_phone      = clean_input($_POST["partner_phone"] ?? "");
  $partner_notes      = clean_textarea($_POST["partner_notes"] ?? "");
  $partner_status     = clean_input($_POST["partner_status"] ?? "1");

  if (!in_array($partner_type, ["customer", "supplier", "both"], true)) {
    $errors["partner_type"] = "Selecciona un tipo válido.";
  }

  if (!array_key_exists($partner_doc_type, $doc_types)) {
    $errors["partner_doc_type"] = "Selecciona un tipo de documento válido.";
  }

  if (empty($partner_doc_number)) {
    $errors["partner_doc_number"] = "El número de documento es obligatorio.";
  } elseif ($partner_doc_type === "6" && !preg_match("/^[0-9]{11}$/", $partner_doc_number)) {
    $errors["partner_doc_number"] = "El RUC debe tener exactamente 11 dígitos numéricos.";
  } elseif ($partner_doc_type === "1" && !preg_match("/^[0-9]{8}$/", $partner_doc_number)) {
    $errors["partner_doc_number"] = "El DNI debe tener exactamente 8 dígitos numéricos.";
  }

  if (empty($partner_name)) {
    $errors["partner_name"] = "La razón social o nombre es obligatorio.";
  }

  if (empty($errors)) {
    $query = "SELECT partner_id FROM partners WHERE partner_doc_type = :doc_type AND partner_doc_number = :doc_num AND partner_id != :id AND partner_deleted IS NULL LIMIT 1";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":doc_type", $partner_doc_type);
    $stmt->bindParam(":doc_num", $partner_doc_number);
    $stmt->bindParam(":id", $partner_id);
    $stmt->execute();

    if ($stmt->fetch(PDO::FETCH_OBJ)) {
      $errors["partner_doc_number"] = "Ya existe otro registro con este número de documento.";
    }
  }

  if (empty($errors)) {
    $query = "UPDATE partners SET
        partner_type = :type,
        partner_doc_type = :doc_type,
        partner_doc_number = :doc_num,
        partner_name = :name,
        partner_trade_name = :trade_name,
        partner_address = :address,
        partner_email = :email,
        partner_phone = :phone,
        partner_notes = :notes,
        partner_status = :status
      WHERE partner_id = :id";
    $stmt = $connect->prepare($query);
    $stmt->bindParam(":type", $partner_type);
    $stmt->bindParam(":doc_type", $partner_doc_type);
    $stmt->bindParam(":doc_num", $partner_doc_number);
    $stmt->bindParam(":name", $partner_name);
    $stmt->bindParam(":trade_name", $partner_trade_name);
    $stmt->bindParam(":address", $partner_address);
    $stmt->bindParam(":email", $partner_email);
    $stmt->bindParam(":phone", $partner_phone);
    $stmt->bindParam(":notes", $partner_notes);
    $stmt->bindParam(":status", $partner_status);
    $stmt->bindParam(":id", $partner_id);
    $stmt->execute();

    Notifier::success("Datos del tercero actualizados exitosamente.");
    header("Location: " . XONTROL_URL . "/partners/index.php");
    exit();
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Editar Cliente / Proveedor - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Editar Cliente / Proveedor", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Clientes y Proveedores" => XONTROL_URL . "/partners/index.php",
  "Editar"
]);
?>

<form method="POST" autocomplete="off">
  <?= csrf_field() ?>

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-person-vcard me-2"></i>
            Identificación Tributaria
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label for="partner_doc_type" class="form-label">Tipo Documento <span class="text-danger">*</span></label>
              <select
                class="form-select <?= isset($errors["partner_doc_type"]) ? "is-invalid" : "" ?>"
                id="partner_doc_type"
                name="partner_doc_type"
                required
              >
                <option value="">-- Seleccionar --</option>
                <?php foreach ($doc_types as $code => $label): ?>
                  <option value="<?= $code ?>" <?= ($_POST["partner_doc_type"] ?? $partner->partner_doc_type) === $code ? "selected" : "" ?>>
                    <?= $code ?> - <?= $label ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors["partner_doc_type"])): ?>
                <div class="invalid-feedback"><?= $errors["partner_doc_type"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-8">
              <label for="partner_doc_number" class="form-label">Número de Documento (RUC / DNI) <span class="text-danger">*</span></label>
              <div class="input-group">
                <input
                  type="text"
                  class="form-control <?= isset($errors["partner_doc_number"]) ? "is-invalid" : "" ?>"
                  id="partner_doc_number"
                  name="partner_doc_number"
                  required
                  value="<?= $_POST["partner_doc_number"] ?? $partner->partner_doc_number ?>"
                >
                <button type="button" class="btn btn-outline-primary text-uppercase small fw-bold text-nowrap" data-apiperu-lookup="partner-doc">
                  <i class="bi bi-search me-1"></i>
                  Consultar
                </button>
                <?php if (isset($errors["partner_doc_number"])): ?>
                  <div class="invalid-feedback"><?= $errors["partner_doc_number"] ?></div>
                <?php endif; ?>
              </div>
              <div id="partner_doc_feedback" class="small mt-1 d-none"></div>
            </div>

            <div class="col-md-12">
              <label for="partner_name" class="form-label">Razón Social / Apellidos y Nombres <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= isset($errors["partner_name"]) ? "is-invalid" : "" ?>"
                id="partner_name"
                name="partner_name"
                required
                value="<?= $_POST["partner_name"] ?? $partner->partner_name ?>"
              >
              <?php if (isset($errors["partner_name"])): ?>
                <div class="invalid-feedback"><?= $errors["partner_name"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-6">
              <label for="partner_trade_name" class="form-label">Nombre Comercial</label>
              <input
                type="text"
                class="form-control"
                id="partner_trade_name"
                name="partner_trade_name"
                value="<?= $_POST["partner_trade_name"] ?? $partner->partner_trade_name ?>"
              >
            </div>

            <div class="col-md-6">
              <label for="partner_address" class="form-label">Dirección Fiscal</label>
              <input
                type="text"
                class="form-control"
                id="partner_address"
                name="partner_address"
                value="<?= $_POST["partner_address"] ?? $partner->partner_address ?>"
              >
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-telephone me-2"></i>
            Información de Contacto
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="partner_email" class="form-label">Correo Electrónico</label>
              <input
                type="email"
                class="form-control"
                id="partner_email"
                name="partner_email"
                value="<?= $_POST["partner_email"] ?? $partner->partner_email ?>"
              >
            </div>

            <div class="col-md-6">
              <label for="partner_phone" class="form-label">Teléfono</label>
              <input
                type="tel"
                class="form-control"
                id="partner_phone"
                name="partner_phone"
                value="<?= $_POST["partner_phone"] ?? $partner->partner_phone ?>"
              >
            </div>

            <div class="col-md-12">
              <label for="partner_notes" class="form-label">Observaciones</label>
              <textarea class="form-control" id="partner_notes" name="partner_notes" rows="3"><?= $_POST["partner_notes"] ?? $partner->partner_notes ?></textarea>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-sliders me-2"></i>
            Clasificación y Estado
          </h5>
        </div>
        <div class="card-body">
          <div class="mb-3">
            <label for="partner_type" class="form-label">Relación Comercial <span class="text-danger">*</span></label>
            <select
              class="form-select <?= isset($errors["partner_type"]) ? "is-invalid" : "" ?>"
              id="partner_type"
              name="partner_type"
              required
            >
              <option value="">-- Seleccionar --</option>
              <option value="both" <?= ($_POST["partner_type"] ?? $partner->partner_type) === "both" ? "selected" : "" ?>>Cliente y Proveedor</option>
              <option value="customer" <?= ($_POST["partner_type"] ?? $partner->partner_type) === "customer" ? "selected" : "" ?>>Solo Cliente</option>
              <option value="supplier" <?= ($_POST["partner_type"] ?? $partner->partner_type) === "supplier" ? "selected" : "" ?>>Solo Proveedor</option>
            </select>
            <?php if (isset($errors["partner_type"])): ?>
              <div class="invalid-feedback"><?= $errors["partner_type"] ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-0">
            <label for="partner_status" class="form-label">Estado</label>
            <select class="form-select" id="partner_status" name="partner_status">
              <option value="1" <?= strval($_POST["partner_status"] ?? $partner->partner_status) === "1" ? "selected" : "" ?>>Activo</option>
              <option value="0" <?= strval($_POST["partner_status"] ?? $partner->partner_status) === "0" ? "selected" : "" ?>>Inactivo</option>
            </select>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/partners/index.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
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
  window.APIPERU_CONFIG = {
    endpoint: <?= json_encode(XONTROL_URL . "/api/apiperu.php") ?>,
  };
</script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/accounting/apiperu-lookup.js"></script>
<?php script_end(); ?>

<?php render_partial("xontrol/footer"); ?>
