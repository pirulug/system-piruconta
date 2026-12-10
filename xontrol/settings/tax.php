<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["SuperAdministrador"]);

$options = get_all_options();
$regimes = get_tax_regimes();

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO
// -----------------------------------------------------------------------------
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/settings/tax.php");
    exit();
  }

  $company_ruc                   = clean_input($_POST["company_ruc"] ?? "");
  $company_business_name         = clean_input($_POST["company_business_name"] ?? "");
  $company_trade_name            = clean_input($_POST["company_trade_name"] ?? "");
  $company_address               = clean_input($_POST["company_address"] ?? "");
  $company_tax_regime            = strtoupper(clean_input($_POST["company_tax_regime"] ?? "RMT"));
  $company_uit_value             = clean_input($_POST["company_uit_value"] ?? "5350.00");
  $company_igv_rate              = clean_input($_POST["company_igv_rate"] ?? "18.00");
  $company_renta_coefficient     = clean_input($_POST["company_renta_coefficient"] ?? "0.0000");
  $company_default_exchange_rate = clean_input($_POST["company_default_exchange_rate"] ?? "3.7500");
  $apiperu_url                   = clean_input($_POST["apiperu_url"] ?? "https://apiperu.piruhost.xyz/api/v1");
  $apiperu_token                 = clean_input($_POST["apiperu_token"] ?? "");

  if ($company_ruc !== "" && !preg_match("/^[0-9]{11}$/", $company_ruc)) {
    $errors["company_ruc"] = "El RUC debe contener exactamente 11 dígitos numéricos.";
  }

  if (empty($company_business_name)) {
    $errors["company_business_name"] = "La razón social o nombre del contribuyente es obligatoria.";
  }

  $valid_codes = [];
  foreach ($regimes as $reg) {
    $valid_codes[] = $reg->tax_regime_code;
  }

  if (!in_array($company_tax_regime, $valid_codes, true)) {
    $errors["company_tax_regime"] = "Selecciona un régimen tributario válido.";
  }

  if (!is_numeric($company_uit_value) || floatval($company_uit_value) <= 0) {
    $errors["company_uit_value"] = "El valor de la UIT debe ser un número mayor a cero.";
  }

  if (!is_numeric($company_igv_rate) || floatval($company_igv_rate) < 0 || floatval($company_igv_rate) > 100) {
    $errors["company_igv_rate"] = "La tasa de IGV debe estar entre 0 y 100.";
  }

  if (!is_numeric($company_renta_coefficient) || floatval($company_renta_coefficient) < 0) {
    $errors["company_renta_coefficient"] = "El coeficiente de renta debe ser un número mayor o igual a cero.";
  }

  if (!is_numeric($company_default_exchange_rate) || floatval($company_default_exchange_rate) <= 0) {
    $errors["company_default_exchange_rate"] = "El tipo de cambio por defecto debe ser mayor a cero.";
  }

  if (empty($errors)) {
    update_option("company_ruc", $company_ruc);
    update_option("company_business_name", $company_business_name);
    update_option("company_trade_name", $company_trade_name);
    update_option("company_address", $company_address);
    update_option("company_tax_regime", $company_tax_regime);
    update_option("company_uit_value", number_format(floatval($company_uit_value), 2, ".", ""));
    update_option("company_igv_rate", number_format(floatval($company_igv_rate), 2, ".", ""));
    update_option("company_renta_coefficient", number_format(floatval($company_renta_coefficient), 4, ".", ""));
    update_option("company_default_exchange_rate", number_format(floatval($company_default_exchange_rate), 4, ".", ""));
    update_option("apiperu_url", rtrim($apiperu_url, "/"));
    update_option("apiperu_token", $apiperu_token);

    Notifier::success("Configuración tributaria y régimen guardados exitosamente.");
    header("Location: " . XONTROL_URL . "/settings/tax.php");
    exit();
  }
}

$selected_regime_code = $_POST["company_tax_regime"] ?? ($options["company_tax_regime"] ?? "RMT");
$regimes_map          = [];
foreach ($regimes as $reg) {
  $regimes_map[$reg->tax_regime_code] = [
    "code"              => $reg->tax_regime_code,
    "name"              => $reg->tax_regime_name,
    "short_name"        => $reg->tax_regime_short_name,
    "description"       => $reg->tax_regime_description,
    "applies_igv"       => intval($reg->tax_regime_applies_igv) === 1,
    "igv_rate"          => floatval($reg->tax_regime_igv_rate),
    "renta_rate"        => floatval($reg->tax_regime_renta_rate),
    "renta_high_rate"   => $reg->tax_regime_renta_high_rate !== null ? floatval($reg->tax_regime_renta_high_rate) : null,
    "annual_uit_limit"  => $reg->tax_regime_annual_uit_limit !== null ? intval($reg->tax_regime_annual_uit_limit) : null,
    "annual_inc_limit"  => $reg->tax_regime_annual_income_limit !== null ? floatval($reg->tax_regime_annual_income_limit) : null,
    "requires_annual"   => intval($reg->tax_regime_requires_annual_dj) === 1,
    "allowed_vouchers"  => $reg->tax_regime_allowed_vouchers,
    "required_books"    => $reg->tax_regime_required_books,
  ];
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Empresa y Régimen Tributario - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Empresa y Régimen Tributario", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Configuración" => XONTROL_URL . "/settings/index.php",
  "Empresa y Régimen"
]);
?>

<?php include_once __DIR__ . "/_nav.php"; ?>

<form method="POST" autocomplete="off">
  <?= csrf_field() ?>

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-building me-2"></i>
            Datos del Contribuyente
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-5">
              <label for="company_ruc" class="form-label">RUC</label>
              <div class="input-group">
                <input
                  type="text"
                  class="form-control <?= isset($errors["company_ruc"]) ? "is-invalid" : "" ?>"
                  id="company_ruc"
                  name="company_ruc"
                  maxlength="11"
                  placeholder="20XXXXXXXXX"
                  value="<?= $_POST["company_ruc"] ?? ($options["company_ruc"] ?? "") ?>"
                >
                <button type="button" class="btn btn-outline-primary text-uppercase small fw-bold text-nowrap" data-apiperu-lookup="company-ruc">
                  <i class="bi bi-search me-1"></i>
                  SUNAT
                </button>
                <?php if (isset($errors["company_ruc"])): ?>
                  <div class="invalid-feedback"><?= $errors["company_ruc"] ?></div>
                <?php endif; ?>
              </div>
              <div id="company_ruc_feedback" class="small mt-1 d-none"></div>
            </div>

            <div class="col-md-7">
              <label for="company_business_name" class="form-label">Razón Social / Nombre <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= isset($errors["company_business_name"]) ? "is-invalid" : "" ?>"
                id="company_business_name"
                name="company_business_name"
                required
                value="<?= $_POST["company_business_name"] ?? ($options["company_business_name"] ?? "") ?>"
              >
              <?php if (isset($errors["company_business_name"])): ?>
                <div class="invalid-feedback"><?= $errors["company_business_name"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-6">
              <label for="company_trade_name" class="form-label">Nombre Comercial</label>
              <input
                type="text"
                class="form-control"
                id="company_trade_name"
                name="company_trade_name"
                value="<?= $_POST["company_trade_name"] ?? ($options["company_trade_name"] ?? "") ?>"
              >
            </div>

            <div class="col-md-6">
              <label for="company_address" class="form-label">Dirección Fiscal</label>
              <input
                type="text"
                class="form-control"
                id="company_address"
                name="company_address"
                value="<?= $_POST["company_address"] ?? ($options["company_address"] ?? "") ?>"
              >
            </div>
          </div>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-bank me-2"></i>
            Régimen Tributario y Parámetros SUNAT
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-12">
              <label for="company_tax_regime" class="form-label">Régimen Tributario Activo <span class="text-danger">*</span></label>
              <select
                class="form-select <?= isset($errors["company_tax_regime"]) ? "is-invalid" : "" ?>"
                id="company_tax_regime"
                name="company_tax_regime"
                required
              >
                <option value="">-- Seleccionar --</option>
                <?php foreach ($regimes as $reg): ?>
                  <option value="<?= $reg->tax_regime_code ?>" <?= $selected_regime_code === $reg->tax_regime_code ? "selected" : "" ?>>
                    <?= $reg->tax_regime_code ?> - <?= $reg->tax_regime_name ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors["company_tax_regime"])): ?>
                <div class="invalid-feedback"><?= $errors["company_tax_regime"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-3">
              <label for="company_uit_value" class="form-label">Valor UIT (S/) <span class="text-danger">*</span></label>
              <input
                type="number"
                step="0.01"
                min="1"
                class="form-control <?= isset($errors["company_uit_value"]) ? "is-invalid" : "" ?>"
                id="company_uit_value"
                name="company_uit_value"
                required
                value="<?= $_POST["company_uit_value"] ?? ($options["company_uit_value"] ?? "5350.00") ?>"
              >
              <?php if (isset($errors["company_uit_value"])): ?>
                <div class="invalid-feedback"><?= $errors["company_uit_value"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-3">
              <label for="company_igv_rate" class="form-label">Tasa IGV (%) <span class="text-danger">*</span></label>
              <input
                type="number"
                step="0.01"
                min="0"
                max="100"
                class="form-control <?= isset($errors["company_igv_rate"]) ? "is-invalid" : "" ?>"
                id="company_igv_rate"
                name="company_igv_rate"
                required
                value="<?= $_POST["company_igv_rate"] ?? ($options["company_igv_rate"] ?? "18.00") ?>"
              >
              <?php if (isset($errors["company_igv_rate"])): ?>
                <div class="invalid-feedback"><?= $errors["company_igv_rate"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-3">
              <label for="company_renta_coefficient" class="form-label">Coeficiente Renta (%)</label>
              <input
                type="number"
                step="0.0001"
                min="0"
                class="form-control <?= isset($errors["company_renta_coefficient"]) ? "is-invalid" : "" ?>"
                id="company_renta_coefficient"
                name="company_renta_coefficient"
                value="<?= $_POST["company_renta_coefficient"] ?? ($options["company_renta_coefficient"] ?? "0.0000") ?>"
              >
              <?php if (isset($errors["company_renta_coefficient"])): ?>
                <div class="invalid-feedback"><?= $errors["company_renta_coefficient"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-3">
              <label for="company_default_exchange_rate" class="form-label">T.C. USD por Defecto <span class="text-danger">*</span></label>
              <div class="input-group">
                <input
                  type="number"
                  step="0.0001"
                  min="0.0001"
                  class="form-control <?= isset($errors["company_default_exchange_rate"]) ? "is-invalid" : "" ?>"
                  id="company_default_exchange_rate"
                  name="company_default_exchange_rate"
                  required
                  value="<?= $_POST["company_default_exchange_rate"] ?? ($options["company_default_exchange_rate"] ?? "3.7500") ?>"
                >
                <button
                  type="button"
                  class="btn btn-outline-primary text-uppercase small fw-bold text-nowrap"
                  data-apiperu-lookup="tc"
                  data-tc-target="company_default_exchange_rate"
                  data-tc-feedback="company_tc_feedback"
                >
                  <i class="bi bi-arrow-repeat"></i>
                </button>
                <?php if (isset($errors["company_default_exchange_rate"])): ?>
                  <div class="invalid-feedback"><?= $errors["company_default_exchange_rate"] ?></div>
                <?php endif; ?>
              </div>
              <div id="company_tc_feedback" class="small mt-1 d-none"></div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-cloud-arrow-down me-2"></i>
            Integración ApiPeru (DNI, RUC y Tipo de Cambio)
          </h5>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label for="apiperu_url" class="form-label">URL Base API</label>
              <input
                type="text"
                class="form-control"
                id="apiperu_url"
                name="apiperu_url"
                placeholder="https://apiperu.piruhost.xyz/api/v1"
                value="<?= $_POST["apiperu_url"] ?? ($options["apiperu_url"] ?? "https://apiperu.piruhost.xyz/api/v1") ?>"
              >
            </div>

            <div class="col-md-6">
              <label for="apiperu_token" class="form-label">Token de Acceso</label>
              <input
                type="password"
                class="form-control"
                id="apiperu_token"
                name="apiperu_token"
                placeholder="Ingresar token ApiPeru"
                data-pr-toggle-password
                value="<?= $_POST["apiperu_token"] ?? ($options["apiperu_token"] ?? "") ?>"
              >
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-info-circle me-2"></i>
            Reglas del Régimen Seleccionado
          </h5>
        </div>
        <div class="card-body">
          <div class="mb-3">
            <span id="regime_badge" class="badge bg-primary mb-2"><?= $selected_regime_code ?></span>
            <h5 id="regime_name" class="mb-1"></h5>
            <p id="regime_description" class="small text-body-secondary mb-0"></p>
          </div>

          <ul class="list-group list-group-flush small">
            <li class="list-group-item d-flex justify-content-between px-0">
              <span class="text-body-secondary">Aplica IGV:</span>
              <span id="regime_igv" class="fw-bold"></span>
            </li>
            <li class="list-group-item d-flex justify-content-between px-0">
              <span class="text-body-secondary">Renta Mensual:</span>
              <span id="regime_renta" class="fw-bold"></span>
            </li>
            <li class="list-group-item d-flex justify-content-between px-0">
              <span class="text-body-secondary">DJ Anual:</span>
              <span id="regime_annual" class="fw-bold"></span>
            </li>
            <li class="list-group-item d-flex justify-content-between px-0">
              <span class="text-body-secondary">Comprobantes Venta:</span>
              <span id="regime_vouchers" class="fw-bold"></span>
            </li>
          </ul>

          <div class="mt-3 p-2 bg-body-tertiary rounded small">
            <div class="fw-bold mb-1">Libros Contables Obligatorios</div>
            <div id="regime_books" class="text-body-secondary"></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/dashboard.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
      <i class="bi bi-x-lg me-2"></i>
      <span>Cancelar</span>
    </a>
    <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Configuración</span>
    </button>
  </div>
</form>

<?php script_start(); ?>
<script>
  window.TAX_REGIMES_DATA = {
    regimes: <?= json_encode($regimes_map) ?>,
  };
  window.APIPERU_CONFIG = {
    endpoint: <?= json_encode(XONTROL_URL . "/api/apiperu.php") ?>,
  };
</script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/settings/tax.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/accounting/apiperu-lookup.js"></script>
<?php script_end(); ?>

<?php render_partial("xontrol/footer"); ?>
