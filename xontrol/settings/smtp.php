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
    header("Location: " . XONTROL_URL . "/settings/smtp.php");
    exit();
  }

  $action = $_POST["action"] ?? "save_smtp";

  // Acción: Enviar Correo de Prueba (Se encola como Job asíncrono)
  if ($action === "test_smtp") {
    $test_email = clean_email($_POST["test_email"] ?? "");

    if (empty($test_email) || !filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
      Notifier::danger("Ingresa un correo electrónico de destino válido para la prueba.");
    } else {
      MailTemplate::send(
        $test_email,
        "Prueba de Configuración SMTP - " . APP_NAME,
        "alert",
        [
          "alert_badge"   => "Prueba SMTP",
          "heading"       => "Prueba de Conexión Exitosa",
          "intro"         => "Este es un correo de prueba enviado desde " . APP_NAME . " mediante la cola de tareas (Jobs) para validar los parámetros del servidor SMTP.",
          "alert_details" => "Destinatario: " . $test_email . " | Módulo: Configuración SMTP",
          "timestamp"     => date("d/m/Y H:i:s"),
          "action_url"    => XONTROL_URL . "/settings/smtp.php",
          "button_label"  => "Abrir Configuración SMTP"
        ]
      );

      Notifier::success("Correo de prueba encolado exitosamente. Se enviará en segundo plano mediante la tarea cron.");
    }

    header("Location: " . XONTROL_URL . "/settings/smtp.php");
    exit();
  }

  // Acción: Guardar Parámetros SMTP
  if ($action === "save_smtp") {
    $smtp_host       = clean_input($_POST["smtp_host"] ?? "");
    $smtp_port       = clean_input($_POST["smtp_port"] ?? "587");
    $smtp_encryption = clean_input($_POST["smtp_encryption"] ?? "tls");
    $smtp_email      = clean_email($_POST["smtp_email"] ?? "");
    $smtp_password   = $_POST["smtp_password"] ?? "";

    if (empty($smtp_host)) {
      $errors["smtp_host"] = "El servidor SMTP es obligatorio.";
    }

    if (empty($smtp_email)) {
      $errors["smtp_email"] = "El correo de remitente es obligatorio.";
    }

    if (empty($smtp_port)) {
      $errors["smtp_port"] = "El puerto SMTP es obligatorio.";
    }

    if (empty($errors)) {
      update_option("smtp_host", $smtp_host);
      update_option("smtp_port", $smtp_port);
      update_option("smtp_encryption", $smtp_encryption);
      update_option("smtp_email", $smtp_email);

      // Si se proporcionó una nueva contraseña, actualizarla
      if ($smtp_password !== "") {
        update_option("smtp_password", $smtp_password);
      }

      Notifier::success("Configuración SMTP guardada exitosamente.");

      header("Location: " . XONTROL_URL . "/settings/smtp.php");
      exit();
    }
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Configuración SMTP - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Configuración de Correo (SMTP)", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Configuración",
  "SMTP"
]);
?>

<?php require __DIR__ . "/_nav.php"; ?>

<form method="POST" autocomplete="off">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save_smtp" />

  <div class="row g-3">
    <!-- Columna Principal: Parámetros SMTP -->
    <div class="col-lg-8">
      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">Servidor de Correo Saliente (SMTP)</h5>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-8 mb-3">
              <label for="smtp_host" class="form-label">Servidor SMTP <span class="text-danger">*</span>
              </label>
              <input
                type="text"
                class="form-control <?= isset($errors['smtp_host']) ? 'is-invalid' : '' ?>"
                id="smtp_host"
                name="smtp_host"
                placeholder="ej: mail.pirulug.pw o smtp.gmail.com"
                value="<?= $_POST['smtp_host'] ?? $options['smtp_host'] ?? '' ?>"
                required
              />
              <?php if (isset($errors["smtp_host"])): ?>
                <div class="invalid-feedback"><?= $errors["smtp_host"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-4 mb-3">
              <label for="smtp_port" class="form-label">Puerto SMTP <span class="text-danger">*</span>
              </label>
              <input
                type="number"
                class="form-control <?= isset($errors['smtp_port']) ? 'is-invalid' : '' ?>"
                id="smtp_port"
                name="smtp_port"
                placeholder="587"
                value="<?= $_POST['smtp_port'] ?? $options['smtp_port'] ?? '587' ?>"
                required
              />
              <?php if (isset($errors["smtp_port"])): ?>
                <div class="invalid-feedback"><?= $errors["smtp_port"] ?></div>
              <?php endif; ?>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="smtp_encryption" class="form-label">Tipo de Cifrado</label>
              <select class="form-select" id="smtp_encryption" name="smtp_encryption">
                <option value="tls" <?= ($_POST["smtp_encryption"] ?? $options["smtp_encryption"] ?? "tls") === "tls" ? "selected" : "" ?>>TLS (STARTTLS - Puerto 587)</option>
                <option value="ssl" <?= ($_POST["smtp_encryption"] ?? $options["smtp_encryption"] ?? "tls") === "ssl" ? "selected" : "" ?>>SSL (SSL/TLS - Puerto 465)</option>
                <option value="none" <?= ($_POST["smtp_encryption"] ?? $options["smtp_encryption"] ?? "tls") === "none" ? "selected" : "" ?>>Sin Cifrado (Puerto 25)</option>
              </select>
            </div>

            <div class="col-md-6 mb-3">
              <label for="smtp_email" class="form-label">Usuario / Correo Remitente <span class="text-danger">*</span>
              </label>
              <input
                type="email"
                class="form-control <?= isset($errors['smtp_email']) ? 'is-invalid' : '' ?>"
                id="smtp_email"
                name="smtp_email"
                placeholder="no-reply@tudominio.com"
                value="<?= $_POST['smtp_email'] ?? $options['smtp_email'] ?? '' ?>"
                required
              />
              <?php if (isset($errors["smtp_email"])): ?>
                <div class="invalid-feedback"><?= $errors["smtp_email"] ?></div>
              <?php endif; ?>
            </div>
          </div>

          <div>
            <label for="smtp_password" class="form-label">Contraseña SMTP</label>
            <input
              type="password"
              class="form-control"
              id="smtp_password"
              name="smtp_password"
              placeholder="Ingresar nueva contraseña (dejar en blanco para mantener actual)"
              value="<?= $_POST['smtp_password'] ?? $options['smtp_password'] ?? '' ?>"
              data-pr-toggle-password
            />
            <div class="small text-body-secondary mt-1">La contraseña se almacena de forma segura para las autenticaciones de correo.</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Columna Secundaria: Prueba y Recomendaciones -->
    <div class="col-lg-4">
      <!-- Card de Prueba SMTP -->
      <div class="card mb-3">
        <div class="card-header">
          <h5 class="card-title mb-0">Enviar Correo de Prueba</h5>
        </div>
        <div class="card-body">
          <div class="mb-3">
            <label for="test_email" class="form-label">Correo Destino</label>
            <?php $admin_user = current_user(); ?>
            <input
              type="email"
              class="form-control"
              id="test_email"
              name="test_email"
              value="<?= $_POST['test_email'] ?? ($admin_user->user_email ?? '') ?>"
              placeholder="tu-correo@ejemplo.com"
            />
          </div>
          <button
            type="submit"
            name="action"
            value="test_smtp"
            formnovalidate
            class="btn btn-outline-primary w-100 text-uppercase small fw-bold"
          >
            <i class="bi bi-send me-1"></i>
            Enviar Correo de Prueba
          </button>
          <div class="small text-body-secondary mt-2">
            <i class="bi bi-lightning-charge me-1"></i>
            El envío se encola en Jobs y se procesa en segundo plano por el cron sin demorar la página.
          </div>
        </div>
      </div>

      <!-- Card Informativa -->
      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">Recomendaciones SMTP</h5>
        </div>
        <div class="card-body small">
          <div class="mb-2">
            <strong>Puerto 587 (TLS):</strong>
            <p class="text-body-secondary mb-0">Recomendado para la mayoría de servidores modernos (STARTTLS).</p>
          </div>
          <div class="mb-2">
            <strong>Puerto 465 (SSL):</strong>
            <p class="text-body-secondary mb-0">Utilizado para conexiones con cifrado implícito seguro SSL/TLS.</p>
          </div>
          <div>
            <strong>Gmail / Outlook:</strong>
            <p class="text-body-secondary mb-0">Si usas autenticación en 2 pasos, recuerda generar y utilizar una <em>Contraseña de Aplicación</em>.</p>
          </div>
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
    <button type="submit" name="action" value="save_smtp" class="btn btn-primary px-5 text-uppercase small fw-bold">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Configuración</span>
    </button>
  </div>
</form>

<?php
render_partial("xontrol/footer");
