<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["SuperAdministrador"]);

$catalog       = MailTemplate::catalog();
$template_keys = array_keys($catalog);

$selected_template = clean_input($_REQUEST["template"] ?? "welcome");
if (!in_array($selected_template, $template_keys, true)) {
  $selected_template = "welcome";
}

$current_meta = $catalog[$selected_template];

// -----------------------------------------------------------------------------
// SECCIÓN: PREVISUALIZACIÓN HTML EN IFRAME (GET)
// -----------------------------------------------------------------------------
$action = clean_input($_GET["action"] ?? "");

if ($action === "preview") {
  $preview_options = [];

  $live_branding = [];
  if (isset($_GET["accent_color"])) {
    $live_branding["accent_color"] = clean_input($_GET["accent_color"]);
  }
  if (isset($_GET["bg_color"])) {
    $live_branding["bg_color"] = clean_input($_GET["bg_color"]);
  }
  if (isset($_GET["header_text_color"])) {
    $live_branding["header_text_color"] = clean_input($_GET["header_text_color"]);
  }
  if (isset($_GET["footer_text"])) {
    $live_branding["footer_text"] = clean_textarea($_GET["footer_text"]);
  }
  if (isset($_GET["show_logo"])) {
    $live_branding["show_logo"] = $_GET["show_logo"] === "1" ? "1" : "0";
  }
  if (!empty($live_branding)) {
    $preview_options["branding"] = $live_branding;
  }

  $live_tpl = [];
  foreach (["subject", "preheader", "heading", "intro", "button_label", "closing", "tpl_accent_color"] as $field) {
    if (isset($_GET[$field])) {
      $target_key = $field === "tpl_accent_color" ? "accent_color" : $field;
      $live_tpl[$target_key] = clean_textarea($_GET[$field]);
    }
  }
  if (!empty($live_tpl)) {
    $preview_options["template_config"] = $live_tpl;
  }

  header("Content-Type: text/html; charset=UTF-8");
  echo MailTemplate::render($selected_template, [], $preview_options);
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DE FORMULARIOS (POST)
// -----------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/settings/mail-templates.php?template=" . urlencode($selected_template));
    exit();
  }

  $post_action = clean_input($_POST["post_action"] ?? "");

  if ($post_action === "save_branding") {
    MailTemplate::saveBranding([
      "accent_color"      => clean_input($_POST["accent_color"] ?? "#ff0055"),
      "bg_color"          => clean_input($_POST["bg_color"] ?? "#f4f6f8"),
      "header_text_color" => clean_input($_POST["header_text_color"] ?? "#ffffff"),
      "footer_text"       => clean_textarea($_POST["footer_text"] ?? ""),
      "show_logo"         => !empty($_POST["show_logo"]) ? "1" : "0"
    ]);

    Notifier::success("Diseño global de correos guardado exitosamente.");
    header("Location: " . XONTROL_URL . "/settings/mail-templates.php?template=" . urlencode($selected_template));
    exit();
  }

  if ($post_action === "save_template") {
    $use_custom_color = !empty($_POST["use_custom_color"]);
    $tpl_accent_color = $use_custom_color ? clean_input($_POST["tpl_accent_color"] ?? "") : "";

    MailTemplate::saveTemplateConfig($selected_template, [
      "subject"      => clean_input($_POST["subject"] ?? ""),
      "preheader"    => clean_input($_POST["preheader"] ?? ""),
      "heading"      => clean_input($_POST["heading"] ?? ""),
      "intro"        => clean_textarea($_POST["intro"] ?? ""),
      "button_label" => clean_input($_POST["button_label"] ?? ""),
      "closing"      => clean_textarea($_POST["closing"] ?? ""),
      "accent_color" => $tpl_accent_color
    ]);

    Notifier::success("Plantilla \"" . $current_meta["label"] . "\" guardada exitosamente.");
    header("Location: " . XONTROL_URL . "/settings/mail-templates.php?template=" . urlencode($selected_template));
    exit();
  }

  if ($post_action === "reset_template") {
    MailTemplate::resetTemplateConfig($selected_template);
    Notifier::success("Plantilla \"" . $current_meta["label"] . "\" restablecida a sus valores de fábrica.");
    header("Location: " . XONTROL_URL . "/settings/mail-templates.php?template=" . urlencode($selected_template));
    exit();
  }

  if ($post_action === "send_test") {
    $test_email = clean_email($_POST["test_email"] ?? "");

    if ($test_email === "" || !filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
      Notifier::danger("Ingresa un correo electrónico de destino válido para la prueba.");
    } else {
      try {
        MailTemplate::send($test_email, "", $selected_template);
        Notifier::success("Correo de prueba encolado para " . $test_email . ". Se enviará mediante la tarea cron.");
      } catch (Exception $e) {
        Notifier::danger($e->getMessage());
      }
    }

    header("Location: " . XONTROL_URL . "/settings/mail-templates.php?template=" . urlencode($selected_template));
    exit();
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: DATOS ACTUALES PARA LA VISTA
// -----------------------------------------------------------------------------
$branding        = MailTemplate::getBranding();
$tpl_config      = MailTemplate::getTemplateConfig($selected_template);
$has_custom_col  = trim($tpl_config["accent_color"] ?? "") !== "";
$tpl_color_value = $has_custom_col ? $tpl_config["accent_color"] : $branding["accent_color"];
$resolved_subj   = MailTemplate::getSubject($selected_template, $current_meta["sample_vars"]);
$test_email      = $_SESSION["user_email"] ?? "";
$preview_url     = XONTROL_URL . "/settings/mail-templates.php?action=preview&template=" . urlencode($selected_template);

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Plantillas de Correo - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Plantillas de Correo", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Configuración",
  "Plantillas de Correo"
]);
?>

<?php require __DIR__ . "/_nav.php"; ?>

<div class="row g-3">
  <!-- Columna Izquierda: Diseño Global + Editor de Plantilla -->
  <div class="col-lg-5">
    <!-- Tarjeta 1: Diseño Global -->
    <div class="card mb-3">
      <div class="card-header">
        <h5 class="card-title mb-0">Diseño Global de Correos</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="" id="brandingForm" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="post_action" value="save_branding" />
          <input type="hidden" name="template" value="<?= $selected_template ?>" />

          <div class="row g-3 mb-3">
            <div class="col-4">
              <label for="accent_color" class="form-label">Color Principal</label>
              <input type="color" class="form-control form-control-color w-100" id="accent_color" name="accent_color" value="<?= $branding["accent_color"] ?>" />
            </div>
            <div class="col-4">
              <label for="bg_color" class="form-label">Fondo Correo</label>
              <input type="color" class="form-control form-control-color w-100" id="bg_color" name="bg_color" value="<?= $branding["bg_color"] ?>" />
            </div>
            <div class="col-4">
              <label for="header_text_color" class="form-label">Texto Cabecera</label>
              <input type="color" class="form-control form-control-color w-100" id="header_text_color" name="header_text_color" value="<?= $branding["header_text_color"] ?>" />
            </div>
          </div>

          <div class="mb-3">
            <label for="footer_text" class="form-label">Texto de Pie de Página</label>
            <input type="text" class="form-control" id="footer_text" name="footer_text" value="<?= $branding["footer_text"] ?>" />
            <div class="form-text">Puedes usar <code>{{app_name}}</code> para insertar el nombre del sitio.</div>
          </div>

          <div class="mb-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" id="show_logo" name="show_logo" value="1" <?= $branding["show_logo"] === "1" ? "checked" : "" ?> />
              <label class="form-check-label" for="show_logo">Mostrar logotipo claro en la cabecera</label>
            </div>
          </div>

          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-floppy me-1"></i>
              Guardar Diseño
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Tarjeta 2: Editor de Plantilla -->
    <div class="card">
      <div class="card-header">
        <h5 class="card-title mb-0">Personalizar Plantilla</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="" id="templateForm" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="post_action" value="save_template" />

          <div class="mb-3">
            <label for="template" class="form-label">Plantilla a Editar</label>
            <select class="form-select" id="template" name="template">
              <?php foreach ($catalog as $key => $meta): ?>
                <option value="<?= $key ?>" <?= $selected_template === $key ? "selected" : "" ?>>
                  <?= $meta["label"] ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-text"><?= $current_meta["description"] ?></div>
          </div>

          <div class="mb-3">
            <div class="small text-body-secondary mb-1">Variables disponibles:</div>
            <div class="d-flex flex-wrap gap-1">
              <?php foreach ($current_meta["placeholders"] as $ph): ?>
                <span class="badge bg-body-secondary text-body font-monospace"><?= $ph ?></span>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="mb-3">
            <label for="subject" class="form-label">Asunto <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="subject" name="subject" value="<?= $tpl_config["subject"] ?>" required />
          </div>

          <div class="mb-3">
            <label for="preheader" class="form-label">Texto de Previsualización (Preheader)</label>
            <input type="text" class="form-control" id="preheader" name="preheader" value="<?= $tpl_config["preheader"] ?>" />
          </div>

          <div class="mb-3">
            <label for="heading" class="form-label">Título Principal <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="heading" name="heading" value="<?= $tpl_config["heading"] ?>" required />
          </div>

          <div class="mb-3">
            <label for="intro" class="form-label">Mensaje Principal <span class="text-danger">*</span></label>
            <textarea class="form-control" id="intro" name="intro" rows="3" required><?= $tpl_config["intro"] ?></textarea>
          </div>

          <div class="row g-3 mb-3 align-items-end">
            <div class="col-md-7">
              <label for="button_label" class="form-label">Texto del Botón</label>
              <input type="text" class="form-control" id="button_label" name="button_label" value="<?= $tpl_config["button_label"] ?>" />
            </div>
            <div class="col-md-5">
              <div class="form-check mb-1">
                <input class="form-check-input" type="checkbox" id="use_custom_color" name="use_custom_color" value="1" <?= $has_custom_col ? "checked" : "" ?> />
                <label class="form-check-label small" for="use_custom_color">Color propio</label>
              </div>
              <input type="color" class="form-control form-control-color w-100" id="tpl_accent_color" name="tpl_accent_color" value="<?= $tpl_color_value ?>" <?= $has_custom_col ? "" : "disabled" ?> />
            </div>
          </div>

          <div class="mb-3">
            <label for="closing" class="form-label">Nota de Cierre</label>
            <textarea class="form-control" id="closing" name="closing" rows="2"><?= $tpl_config["closing"] ?></textarea>
          </div>

          <div class="d-flex flex-wrap justify-content-between gap-2">
            <button type="submit" form="resetTemplateForm" class="btn btn-outline-secondary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-arrow-counterclockwise me-1"></i>
              Restablecer
            </button>
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-floppy me-1"></i>
              Guardar Plantilla
            </button>
          </div>
        </form>

        <form method="POST" action="" id="resetTemplateForm">
          <?= csrf_field() ?>
          <input type="hidden" name="post_action" value="reset_template" />
          <input type="hidden" name="template" value="<?= $selected_template ?>" />
        </form>
      </div>
    </div>
  </div>

  <!-- Columna Derecha: Previsualización en Vivo + Envío de Prueba -->
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h5 class="card-title mb-0">Vista Previa en Vivo</h5>
          <div class="small text-body-secondary">Asunto: <span id="previewSubjectText"><?= $resolved_subj ?></span></div>
        </div>
        <div class="d-flex flex-wrap gap-1">
          <button type="button" class="btn btn-sm btn-primary text-uppercase fw-bold text-nowrap" data-preview-mode="desktop">
            <i class="bi bi-laptop me-1"></i>
            Escritorio
          </button>
          <button type="button" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap" data-preview-mode="mobile">
            <i class="bi bi-phone me-1"></i>
            Móvil
          </button>
          <a href="<?= $preview_url ?>" target="_blank" id="openPreviewLink" class="btn btn-sm btn-outline-info text-uppercase fw-bold text-nowrap">
            <i class="bi bi-box-arrow-up-right me-1"></i>
            Abrir
          </a>
        </div>
      </div>
      <div class="card-body d-flex justify-content-center bg-body-tertiary">
        <iframe
          id="mailPreviewFrame"
          src="<?= $preview_url ?>"
          title="Vista Previa de Plantilla de Correo"
          class="border rounded bg-body"
          style="width: 100%; min-height: 600px; transition: width 0.2s ease;"
        ></iframe>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h5 class="card-title mb-0">Enviar Correo de Prueba</h5>
      </div>
      <div class="card-body">
        <p class="text-body-secondary small mb-3">
          Envía esta plantilla guardada usando la cola asíncrona de correos (<code>send_email_async</code>) para comprobar cómo llega a tu bandeja.
        </p>

        <form method="POST" action="" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="post_action" value="send_test" />
          <input type="hidden" name="template" value="<?= $selected_template ?>" />

          <div class="row g-3 align-items-end">
            <div class="col-md-7">
              <label for="test_email" class="form-label">Correo de Destino <span class="text-danger">*</span></label>
              <input type="email" class="form-control" id="test_email" name="test_email" value="<?= $test_email ?>" placeholder="destinatario@ejemplo.com" required />
            </div>
            <div class="col-md-5 d-grid">
              <button type="submit" class="btn btn-success text-uppercase fw-bold text-nowrap">
                <i class="bi bi-send me-1"></i>
                Encolar Prueba
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php
script_start();
?>
<script>
  window.SETTINGS_MAIL_TEMPLATES = {
    baseUrl: <?= json_encode(XONTROL_URL . "/settings/mail-templates.php") ?>,
    selectedTemplate: <?= json_encode($selected_template) ?>
  };
</script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/settings/mail-templates.js"></script>
<?php
script_end();

render_partial("xontrol/footer");
?>
