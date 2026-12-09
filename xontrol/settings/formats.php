<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["SuperAdministrador"]);

$options = get_all_options();

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO
// -----------------------------------------------------------------------------
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/settings/formats.php");
    exit();
  }

  $site_timezone   = clean_input($_POST["site_timezone"] ?? "America/Lima");
  $currency_symbol = clean_input($_POST["currency_symbol"] ?? "S/");
  $date_format     = clean_input($_POST["date_format"] ?? "d/m/Y");
  $time_format     = clean_input($_POST["time_format"] ?? "h:i a");
  $datetime_format = clean_input($_POST["datetime_format"] ?? "d/m/Y h:i a");

  if (empty($currency_symbol)) {
    $errors["currency_symbol"] = "El símbolo de moneda es obligatorio.";
  }

  if (empty($date_format)) {
    $errors["date_format"] = "El formato de fecha es obligatorio.";
  }

  if (empty($time_format)) {
    $errors["time_format"] = "El formato de hora es obligatorio.";
  }

  if (empty($errors)) {
    update_option("site_timezone", $site_timezone);
    update_option("currency_symbol", $currency_symbol);
    update_option("date_format", $date_format);
    update_option("time_format", $time_format);
    update_option("datetime_format", $datetime_format);

    Notifier::success("Formatos y configuración regional guardados exitosamente.");

    header("Location: " . XONTROL_URL . "/settings/formats.php");
    exit();
  }
}

// Lista de zonas horarias comunes de Latinoamérica y globales
$timezones = [
  "América del Sur" => [
    "America/Lima"         => "(GMT-05:00) Lima, Perú",
    "America/Bogota"       => "(GMT-05:00) Bogotá, Colombia",
    "America/Guayaquil"    => "(GMT-05:00) Guayaquil, Ecuador",
    "America/Caracas"      => "(GMT-04:00) Caracas, Venezuela",
    "America/La_Paz"       => "(GMT-04:00) La Paz, Bolivia",
    "America/Santiago"     => "(GMT-03:00) Santiago, Chile",
    "America/Buenos_Aires" => "(GMT-03:00) Buenos Aires, Argentina",
    "America/Montevideo"   => "(GMT-03:00) Montevideo, Uruguay",
    "America/Asuncion"     => "(GMT-04:00) Asunción, Paraguay",
  ],
  "América del Norte y Central" => [
    "America/Mexico_City" => "(GMT-06:00) Ciudad de México",
    "America/Cancun"      => "(GMT-05:00) Cancún, México",
    "America/Guatemala"   => "(GMT-06:00) Guatemala",
    "America/Costa_Rica"  => "(GMT-06:00) Costa Rica",
    "America/Panama"      => "(GMT-05:00) Panamá",
    "America/New_York"    => "(GMT-05:00) Nueva York, EE.UU.",
    "America/Los_Angeles" => "(GMT-08:00) Los Ángeles, EE.UU.",
  ],
  "Europa" => [
    "Europe/Madrid" => "(GMT+01:00) Madrid, España",
    "Europe/London" => "(GMT+00:00) Londres, Reino Unido",
    "Europe/Paris"  => "(GMT+01:00) París, Francia",
  ],
];

// Opciones de formatos de fecha
$date_format_options = [
  "d/m/Y"     => date("d/m/Y") . " (d/m/Y)",
  "Y-m-d"     => date("Y-m-d") . " (Y-m-d)",
  "d-m-Y"     => date("d-m-Y") . " (d-m-Y)",
  "m/d/Y"     => date("m/d/Y") . " (m/d/Y)",
  "d M Y"     => date("d M Y") . " (d M Y)",
  "l d F, Y"  => date("l d F, Y") . " (l d F, Y)",
];

// Opciones de formatos de hora
$time_format_options = [
  "h:i a"   => date("h:i a") . " (12 horas - h:i a)",
  "h:i A"   => date("h:i A") . " (12 horas - h:i A)",
  "H:i"     => date("H:i") . " (24 horas - H:i)",
  "h:i:s a" => date("h:i:s a") . " (12 horas con seg - h:i:s a)",
  "H:i:s"   => date("H:i:s") . " (24 horas con seg - H:i:s)",
];

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Formatos y Región - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Formatos y Región", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Configuración",
  "Formatos y Región"
]);
?>

<?php require __DIR__ . "/_nav.php"; ?>

<form method="POST" autocomplete="off">
  <?= csrf_field() ?>
  <!-- Zona Horaria y Moneda -->
  <div class="card mb-3">
    <div class="card-header">
      <h5 class="card-title mb-0">Zona Horaria y Moneda</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-7 mb-3 mb-md-0">
          <label for="site_timezone" class="form-label">Zona Horaria <span class="text-danger">*</span>
          </label>
          <?php $current_tz = $_POST["site_timezone"] ?? $options["site_timezone"] ?? "America/Lima"; ?>
          <select class="form-select" id="site_timezone" name="site_timezone">
            <?php foreach ($timezones as $group_name => $tz_group): ?>
              <optgroup label="<?= $group_name ?>">
                <?php foreach ($tz_group as $tz_value => $tz_label): ?>
                  <option value="<?= $tz_value ?>" <?= $current_tz === $tz_value ? "selected" : "" ?>>
                    <?= $tz_label ?>
                  </option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
          <div class="small text-body-secondary mt-1">
            Hora actual: <strong><?= date("H:i:s") ?></strong> (Zona activa: <?= date_default_timezone_get() ?>)
          </div>
        </div>

        <div class="col-md-5">
          <label for="currency_symbol" class="form-label">Símbolo de Moneda <span class="text-danger">*</span>
          </label>
          <input
            type="text"
            class="form-control <?= isset($errors['currency_symbol']) ? 'is-invalid' : '' ?>"
            id="currency_symbol"
            name="currency_symbol"
            placeholder="ej: S/, $, €"
            value="<?= $_POST['currency_symbol'] ?? $options['currency_symbol'] ?? 'S/' ?>"
            required
          />
          <?php if (isset($errors["currency_symbol"])): ?>
            <div class="invalid-feedback"><?= $errors["currency_symbol"] ?></div>
          <?php endif; ?>
          <div class="small text-body-secondary mt-1">
            Vista previa: <strong class="text-primary"><?= ($options["currency_symbol"] ?? "S/") . " 1,450.00" ?></strong>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Formatos de Fecha y Hora -->
  <div class="card">
    <div class="card-header">
      <h5 class="card-title mb-0">Formatos de Fecha y Hora</h5>
    </div>
    <div class="card-body">
      <div class="mb-3">
        <label for="date_format" class="form-label">Formato de Fecha <span class="text-danger">*</span>
        </label>
        <?php $current_df = $_POST["date_format"] ?? $options["date_format"] ?? "d/m/Y"; ?>
        <div class="row g-2">
          <div class="col-md-7">
            <select class="form-select" id="date_format_select" onchange="document.getElementById('date_format').value = this.value">
              <?php foreach ($date_format_options as $val => $label): ?>
                <option value="<?= $val ?>" <?= $current_df === $val ? "selected" : "" ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <input
              type="text"
              class="form-control <?= isset($errors['date_format']) ? 'is-invalid' : '' ?>"
              id="date_format"
              name="date_format"
              value="<?= $current_df ?>"
              required
            />
          </div>
        </div>
        <?php if (isset($errors["date_format"])): ?>
          <div class="invalid-feedback d-block"><?= $errors["date_format"] ?></div>
        <?php endif; ?>
        <div class="small text-body-secondary mt-1">
          Vista previa: <strong><?= date($options["date_format"] ?? "d/m/Y") ?></strong>
        </div>
      </div>

      <div class="mb-3">
        <label for="time_format" class="form-label">Formato de Hora <span class="text-danger">*</span>
        </label>
        <?php $current_tf = $_POST["time_format"] ?? $options["time_format"] ?? "h:i a"; ?>
        <div class="row g-2">
          <div class="col-md-7">
            <select class="form-select" id="time_format_select" onchange="document.getElementById('time_format').value = this.value">
              <?php foreach ($time_format_options as $val => $label): ?>
                <option value="<?= $val ?>" <?= $current_tf === $val ? "selected" : "" ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <input
              type="text"
              class="form-control <?= isset($errors['time_format']) ? 'is-invalid' : '' ?>"
              id="time_format"
              name="time_format"
              value="<?= $current_tf ?>"
              required
            />
          </div>
        </div>
        <?php if (isset($errors["time_format"])): ?>
          <div class="invalid-feedback d-block"><?= $errors["time_format"] ?></div>
        <?php endif; ?>
        <div class="small text-body-secondary mt-1">
          Vista previa: <strong><?= date($options["time_format"] ?? "h:i a") ?></strong>
        </div>
      </div>

      <div>
        <label for="datetime_format" class="form-label">Formato Combinado Fecha y Hora</label>
        <input
          type="text"
          class="form-control"
          id="datetime_format"
          name="datetime_format"
          value="<?= $_POST['datetime_format'] ?? $options['datetime_format'] ?? 'd/m/Y h:i a' ?>"
        />
        <div class="small text-body-secondary mt-1">
          Vista previa: <strong><?= date($options["datetime_format"] ?? "d/m/Y h:i a") ?></strong>
        </div>
      </div>
    </div>
  </div>

  <!-- Botonera Sticky fuera del row -->
  <div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/dashboard.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
      <i class="bi bi-x-lg me-2"></i>
      <span>Cancelar</span>
    </a>
    <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Formatos</span>
    </button>
  </div>
</form>

<?php
render_partial("xontrol/footer");
