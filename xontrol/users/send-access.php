<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

/**
 * Genera una contraseña temporal criptográficamente segura sin caracteres ambiguos.
 *
 * @param int $length Longitud deseada de la contraseña temporal.
 * @return string Contraseña temporal legible.
 */
function generate_temp_password($length = 12) {
  $chars    = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789";
  $max_idx  = strlen($chars) - 1;
  $password = "";

  for ($i = 0; $i < $length; $i++) {
    $password .= $chars[random_int(0, $max_idx)];
  }

  return $password;
}

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DE GENERACIÓN DE ACCESO TEMPORAL
// -----------------------------------------------------------------------------
$is_sent = isset($_GET["sent"]) && $_GET["sent"] === "1";

if (!$is_sent) {
  if (!csrf_verify()) {
    Notifier::danger("Token de seguridad inválido. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/users/index.php");
    exit();
  }

  $raw_id = $_GET["id"] ?? $_POST["id"] ?? "";
  if (empty($raw_id)) {
    header("Location: " . XONTROL_URL . "/users/index.php");
    exit();
  }

  $user_id = decrypt_id($raw_id);
  if ($user_id === false || empty($user_id)) {
    Notifier::danger("Identificador de usuario inválido.");
    header("Location: " . XONTROL_URL . "/users/index.php");
    exit();
  }

  if ($user_id == $_SESSION["user_id"]) {
    Notifier::warning("Para cambiar tu propia contraseña utiliza la sección Mi Cuenta.");
    header("Location: " . XONTROL_URL . "/users/index.php");
    exit();
  }

  $query = "SELECT * FROM users WHERE user_id = :id AND user_deleted IS NULL LIMIT 1";
  $stmt  = $connect->prepare($query);
  $stmt->bindParam(":id", $user_id);
  $stmt->execute();
  $target_user = $stmt->fetch(PDO::FETCH_OBJ);

  if (!$target_user) {
    Notifier::danger("El usuario no existe o ha sido eliminado.");
    header("Location: " . XONTROL_URL . "/users/index.php");
    exit();
  }

  if ($target_user->user_status != 1) {
    Notifier::danger("No se puede enviar acceso a un usuario inactivo. Actívalo primero.");
    header("Location: " . XONTROL_URL . "/users/index.php");
    exit();
  }

  if (!is_superadmin() && $target_user->role_id == 1) {
    Notifier::danger("No tienes permisos para restablecer el acceso de otro administrador.");
    header("Location: " . XONTROL_URL . "/users/index.php");
    exit();
  }

  if (empty($target_user->user_email) || !filter_var($target_user->user_email, FILTER_VALIDATE_EMAIL)) {
    Notifier::danger("El usuario no tiene un correo electrónico válido registrado.");
    header("Location: " . XONTROL_URL . "/users/index.php");
    exit();
  }

  $temp_password = generate_temp_password(12);
  $password_hash = password_hash($temp_password, PASSWORD_BCRYPT);

  // Actualizar contraseña
  $update_query = "UPDATE users SET user_password = :password WHERE user_id = :id";
  $update_stmt  = $connect->prepare($update_query);
  $update_stmt->bindParam(":password", $password_hash);
  $update_stmt->bindParam(":id", $target_user->user_id);
  $update_stmt->execute();

  // Marcar cambio obligatorio de contraseña en el próximo ingreso
  $meta_query = "INSERT INTO usermeta (user_id, usermeta_key, usermeta_value)
                 VALUES (:user_id, 'force_password_change', '1')
                 ON DUPLICATE KEY UPDATE usermeta_value = '1'";
  $meta_stmt = $connect->prepare($meta_query);
  $meta_stmt->bindParam(":user_id", $target_user->user_id);
  $meta_stmt->execute();

  // Revocar token persistente de sesiones anteriores
  $revoke_query = "DELETE FROM usermeta WHERE user_id = :user_id AND usermeta_key = 'remember_token'";
  $revoke_stmt  = $connect->prepare($revoke_query);
  $revoke_stmt->bindParam(":user_id", $target_user->user_id);
  $revoke_stmt->execute();

  // Obtener teléfono del usuario si existe en usermeta
  $phone_query = "SELECT usermeta_value FROM usermeta WHERE user_id = :user_id AND usermeta_key = 'phone' LIMIT 1";
  $phone_stmt  = $connect->prepare($phone_query);
  $phone_stmt->bindParam(":user_id", $target_user->user_id);
  $phone_stmt->execute();
  $phone_row  = $phone_stmt->fetch(PDO::FETCH_OBJ);
  $user_phone = $phone_row ? preg_replace('/[^0-9]/', '', $phone_row->usermeta_value) : "";

  // Encolar correo de acceso temporal usando la plantilla configurada
  $site_name    = get_option("site_name", APP_NAME);
  $display_name = $target_user->user_display_name ?: $target_user->user_login;
  $login_url    = XONTROL_URL . "/login.php";

  MailTemplate::send(
    $target_user->user_email,
    "",
    "temp-access",
    [
      "user_name"     => $display_name,
      "user_login"    => $target_user->user_login,
      "user_email"    => $target_user->user_email,
      "temp_password" => $temp_password,
      "login_url"     => $login_url
    ]
  );

  // Preparar mensaje listo para copiar o enviar por WhatsApp
  $whatsapp_text = "Hola *" . $display_name . "*,\n\n"
    . "Se ha generado tu acceso temporal a *" . $site_name . "*:\n\n"
    . "*Enlace:* " . $login_url . "\n"
    . "*Usuario:* " . $target_user->user_login . "\n"
    . "*Correo:* " . $target_user->user_email . "\n"
    . "*Contraseña temporal:* " . $temp_password . "\n\n"
    . "Al iniciar sesión el sistema te pedirá definir una nueva contraseña personal.";

  $whatsapp_url = ($user_phone !== "" ? "https://wa.me/" . $user_phone : "https://wa.me/") . "?text=" . rawurlencode($whatsapp_text);

  $_SESSION["temp_access_data"] = [
    "display_name"  => $display_name,
    "user_login"    => $target_user->user_login,
    "user_email"    => $target_user->user_email,
    "user_phone"    => $user_phone,
    "temp_password" => $temp_password,
    "login_url"     => $login_url,
    "whatsapp_text" => $whatsapp_text,
    "whatsapp_url"  => $whatsapp_url,
  ];

  Notifier::success("Acceso temporal generado y correo encolado para " . $display_name . ".");

  header("Location: " . XONTROL_URL . "/users/send-access.php?sent=1");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA DE CREDENCIALES GENERADAS Y COPIADO PARA WHATSAPP
// -----------------------------------------------------------------------------
$temp_access_data = $_SESSION["temp_access_data"] ?? null;

if (empty($temp_access_data)) {
  header("Location: " . XONTROL_URL . "/users/index.php");
  exit();
}

$page_title = "Acceso Temporal - Usuarios - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Acceso Temporal", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Usuarios"  => XONTROL_URL . "/users/index.php",
  "Acceso Temporal"
]);
?>

<div class="row g-3">
  <!-- Columna Credenciales -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">
          <i class="bi bi-key me-2 text-warning"></i>
          Credenciales Generadas
        </h5>
      </div>
      <div class="card-body">
        <div class="mb-3">
          <label class="form-label">Usuario</label>
          <input type="text" class="form-control" value="<?= $temp_access_data["display_name"] ?> (<?= $temp_access_data["user_login"] ?>)" readonly />
        </div>

        <div class="mb-3">
          <label class="form-label">Correo Electrónico</label>
          <input type="text" class="form-control" value="<?= $temp_access_data["user_email"] ?>" readonly />
        </div>

        <div class="mb-3">
          <label class="form-label">Contraseña Temporal</label>
          <div class="input-group">
            <input type="text" class="form-control font-monospace fw-bold" id="temp_password_field" value="<?= $temp_access_data["temp_password"] ?>" readonly />
            <button type="button" id="btn_copy_temp_pass" class="btn btn-outline-secondary text-uppercase small fw-bold text-nowrap">
              <i class="bi bi-clipboard me-1"></i>
              Copiar
            </button>
          </div>
          <div class="form-text">El usuario deberá cambiar esta contraseña al iniciar sesión.</div>
        </div>

        <div>
          <label class="form-label">Enlace de Acceso</label>
          <input type="text" class="form-control" value="<?= $temp_access_data["login_url"] ?>" readonly />
        </div>
      </div>
    </div>
  </div>

  <!-- Columna WhatsApp -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h5 class="card-title mb-0">
          <i class="bi bi-whatsapp me-2 text-success"></i>
          Mensaje para WhatsApp
        </h5>
        <div class="d-flex flex-wrap gap-1">
          <button type="button" id="btn_copy_whatsapp" class="btn btn-sm btn-success text-uppercase fw-bold text-nowrap">
            <i class="bi bi-clipboard me-1"></i>
            Copiar para WhatsApp
          </button>
          <a href="<?= $temp_access_data["whatsapp_url"] ?>" target="_blank" class="btn btn-sm btn-outline-success text-uppercase fw-bold text-nowrap">
            <i class="bi bi-box-arrow-up-right me-1"></i>
            Abrir WhatsApp
          </a>
        </div>
      </div>
      <div class="card-body">
        <pre class="p-3 bg-body-tertiary rounded border mb-0" style="white-space: pre-wrap;"><?= $temp_access_data["whatsapp_text"] ?></pre>
      </div>
    </div>
  </div>
</div>

<!-- Botonera Sticky -->
<div class="bg-body p-3 rounded d-flex justify-content-end gap-2 sticky-bottom mt-3">
  <a href="<?= XONTROL_URL ?>/users/index.php" class="btn btn-primary px-4 text-uppercase small fw-bold text-nowrap">
    <i class="bi bi-arrow-left me-2"></i>
    <span>Volver a Lista de Usuarios</span>
  </a>
</div>

<?php script_start(); ?>
<script>
  window.USERS_TEMP_ACCESS = {
    tempPassword: <?= json_encode($temp_access_data["temp_password"]) ?>,
    whatsappText: <?= json_encode($temp_access_data["whatsapp_text"]) ?>,
  };
</script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/users/send-access.js"></script>
<?php script_end(); ?>

<?php
render_partial("xontrol/footer");
