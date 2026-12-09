<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DE NOTIFICACIONES DE PRUEBA
// -----------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $action  = clean_input($_POST["action"] ?? "custom");
  $channel = clean_input($_POST["channel"] ?? "bootstrap");
  $type    = clean_input($_POST["type"] ?? "success");
  $msg     = clean_input($_POST["message"] ?? "Mensaje de prueba");

  if ($action === "clear") {
    Notifier::clear();
  } elseif ($action === "quick_bs_success") {
    Notifier::success("Operación realizada con éxito en Bootstrap.");
  } elseif ($action === "quick_bs_danger") {
    Notifier::danger("Ocurrió un error inesperado al procesar la solicitud.");
  } elseif ($action === "quick_swal_success") {
    Notifier::swal()->success("Los cambios han sido guardados correctamente en la base de datos.", "¡Éxito!");
  } elseif ($action === "quick_swal_warning") {
    Notifier::swal()->warning("Esta acción requiere confirmación previa del administrador.", "Atención");
  } elseif ($action === "quick_toast_info") {
    Notifier::toast()->info("Notificación flotante no intrusiva recibida.");
  } else {
    // Mensaje personalizado
    if ($channel === "sweetalert") {
      Notifier::swal()->$type($msg);
    } elseif ($channel === "toast") {
      Notifier::toast()->$type($msg);
    } else {
      Notifier::bootstrap()->$type($msg);
    }
  }

  header("Location: " . XONTROL_URL . "/components/notifier.php");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Notificaciones - Componentes - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/toastifyjs/toastifyjs.css" />
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/sweetalert2/sweetalert2.css" />
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php
breadcrumb("Demostración de Componentes", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Componentes",
  "Notificaciones"
]);
?>

<div class="row g-3 mb-3">
  <!-- Botones de Acción Rápida -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Disparadores Rápidos</h5>
      </div>
      <div class="card-body">
        <p class="text-body-secondary small mb-3">Haz clic en cualquier botón para encolar una notificación flash y observar su comportamiento.</p>

        <form method="POST" action="" class="d-flex flex-column gap-2 mb-3">
          <button type="submit" name="action" value="quick_bs_success" class="btn btn-outline-success text-uppercase fw-bold text-start">
            <i class="bi bi-check-circle me-2"></i>
            Bootstrap Alert (Éxito)
          </button>
          <button type="submit" name="action" value="quick_bs_danger" class="btn btn-outline-danger text-uppercase fw-bold text-start">
            <i class="bi bi-exclamation-octagon me-2"></i>
            Bootstrap Alert (Peligro)
          </button>
          <button type="submit" name="action" value="quick_swal_success" class="btn btn-outline-primary text-uppercase fw-bold text-start">
            <i class="bi bi-patch-check me-2"></i>
            SweetAlert2 Modal (Éxito)
          </button>
          <button type="submit" name="action" value="quick_swal_warning" class="btn btn-outline-warning text-uppercase fw-bold text-start">
            <i class="bi bi-exclamation-triangle me-2"></i>
            SweetAlert2 Modal (Alerta)
          </button>
          <button type="submit" name="action" value="quick_toast_info" class="btn btn-outline-info text-uppercase fw-bold text-start">
            <i class="bi bi-chat-left-dots me-2"></i>
            Toastify Flotante (Info)
          </button>
        </form>

        <form method="POST" action="">
          <button type="submit" name="action" value="clear" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold w-100">
            <i class="bi bi-trash me-1"></i>
            Limpiar Notificaciones Pendientes
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Generador de Notificación Personalizada -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Generador de Notificación Personalizada</h5>
      </div>
      <div class="card-body">
        <form method="POST" action="" autocomplete="off">
          <input type="hidden" name="action" value="custom" />

          <div class="mb-3">
            <label for="message" class="form-label">Mensaje de Notificación <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="message" name="message" value="Demostración de notificación flash en tiempo real." required />
          </div>

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label for="channel" class="form-label">Canal / Driver</label>
              <select class="form-select" id="channel" name="channel">
                <option value="bootstrap">Bootstrap 5 Alert (Inline)</option>
                <option value="sweetalert">SweetAlert2 (Diálogo Modal)</option>
                <option value="toast">Toastify (Notificación Flotante)</option>
              </select>
            </div>
            <div class="col-md-6">
              <label for="type" class="form-label">Tipo de Notificación</label>
              <select class="form-select" id="type" name="type">
                <option value="success">Success (Éxito)</option>
                <option value="danger">Danger (Error / Peligro)</option>
                <option value="warning">Warning (Advertencia)</option>
                <option value="info">Info (Información)</option>
              </select>
            </div>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-send me-1"></i>
              Disparar Notificación
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-header">
    <h5 class="card-title mb-0">
      <i class="bi bi-code-slash me-2"></i>
      Ejemplo de Uso en PHP (Notifier)
    </h5>
  </div>
  <div class="card-body">
    <pre class="mb-0"><code class="language-php">&lt;?php
// Atajo directo Bootstrap (se muestra automáticamente en header.php)
Notifier::success("Registro guardado exitosamente.");
Notifier::danger("Ocurrió un error al procesar la solicitud.");

// Por canal explícito
Notifier::bootstrap()->warning("Revisa los campos obligatorios.");
Notifier::swal()->success("Operación completada.", "¡Éxito!");
Notifier::toast()->info("Cambios sincronizados.");

// Helper global opcional
notify()->success("Guardado.");
notify("toast")->info("Sincronizado.");
notify("swal")->error("Error al eliminar.", "Error");

// Renderizado en vistas
Notifier::bootstrap()->show();
Notifier::swal()->show();
Notifier::toast()->show();</code></pre>
  </div>
</div>

<?php
script_start();
?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/toastifyjs/toastifyjs.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/sweetalert2/sweetalert2.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/PiruSA.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/prismjs/prismjs.js"></script>
<?php
script_end();

// Renderizado de Toasts y SweetAlerts si existen en la sesión
Notifier::swal()->show();
Notifier::toast()->show();

render_partial("xontrol/footer");
?>
