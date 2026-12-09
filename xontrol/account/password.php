<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador", "Usuario"]);

$user_id = $_SESSION["user_id"];

// -----------------------------------------------------------------------------
// SECCIÓN: OBTENER DATOS DEL USUARIO
// -----------------------------------------------------------------------------
$query = "SELECT user_id, user_password FROM users WHERE user_id = :id AND user_deleted IS NULL LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_OBJ);

if (!$user) {
  header("Location: " . XONTROL_URL . "/login.php");
  exit();
}

$errors                = [];
$force_password_change = must_change_password($user_id);

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL CAMBIO DE CONTRASEÑA
// -----------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/account/password.php");
    exit();
  }

  $current_password = $_POST["current_password"] ?? "";
  $new_password     = $_POST["new_password"] ?? "";
  $confirm_password = $_POST["confirm_password"] ?? "";

  if (empty($current_password)) {
    $errors["current_password"] = "Ingresa tu contraseña actual.";
  } elseif (!password_verify($current_password, $user->user_password)) {
    $errors["current_password"] = "La contraseña actual no es correcta.";
  }

  if (empty($new_password)) {
    $errors["new_password"] = "Ingresa la nueva contraseña.";
  } elseif (strlen($new_password) < 6) {
    $errors["new_password"] = "La nueva contraseña debe tener al menos 6 caracteres.";
  }

  if (empty($confirm_password)) {
    $errors["confirm_password"] = "Confirma tu nueva contraseña.";
  } elseif ($new_password !== $confirm_password) {
    $errors["confirm_password"] = "La nueva contraseña y la confirmación no coinciden.";
  }

  if (!empty($errors)) {
    Notifier::danger("Por favor corrige los errores en el formulario.");
  } else {
    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
    $update_query    = "UPDATE users SET user_password = :password WHERE user_id = :id";
    $stmt            = $connect->prepare($update_query);
    $stmt->bindParam(":password", $hashed_password);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();

    // Limpiar marca de contraseña temporal si existía
    $clear_query = "DELETE FROM usermeta WHERE user_id = :id AND usermeta_key = 'force_password_change'";
    $clear_stmt  = $connect->prepare($clear_query);
    $clear_stmt->bindParam(":id", $user_id);
    $clear_stmt->execute();

    Notifier::success("Contraseña actualizada exitosamente.");

    if ($force_password_change) {
      header("Location: " . XONTROL_URL . "/dashboard.php");
      exit();
    }

    header("Location: " . XONTROL_URL . "/account/password.php");
    exit();
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Cambiar Contraseña - " . APP_NAME;

render_partial("xontrol/header");
?>

<?php
breadcrumb("Mi Cuenta", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Cuenta",
  "Cambiar Contraseña"
]);
?>

<?php require __DIR__ . "/_nav.php"; ?>

<form action="" method="POST" autocomplete="off">
  <?= csrf_field() ?>
  <div class="row">
    <div class="col-lg-8">
      <div class="card mb-3 mb-lg-0">
        <div class="card-header">
          <h5 class="card-title mb-0">Seguridad de la Cuenta</h5>
        </div>
        <div class="card-body">
          <div class="mb-3">
            <label for="current_password" class="form-label">Contraseña Actual <span class="text-danger">*</span>
            </label>
            <input
              type="password"
              id="current_password"
              name="current_password"
              class="form-control <?= isset($errors['current_password']) ? 'is-invalid' : '' ?>"
              placeholder="Ingresa tu contraseña actual"
              data-pr-toggle-password
              autofocus
              required
            />
            <?php if (isset($errors["current_password"])): ?>
            <div class="invalid-feedback"><?= $errors["current_password"] ?></div>
            <?php endif; ?>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3 mb-md-0">
              <label for="new_password" class="form-label">Nueva Contraseña <span class="text-danger">*</span>
              </label>
              <input
                type="password"
                id="new_password"
                name="new_password"
                class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                placeholder="Mínimo 6 caracteres"
                data-pr-toggle-password
                required
              />
              <?php if (isset($errors["new_password"])): ?>
              <div class="invalid-feedback"><?= $errors["new_password"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-6">
              <label for="confirm_password" class="form-label">Confirmar Nueva Contraseña <span class="text-danger">*</span>
              </label>
              <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                placeholder="Repite la nueva contraseña"
                data-pr-toggle-password
                required
              />
              <?php if (isset($errors["confirm_password"])): ?>
              <div class="invalid-feedback"><?= $errors["confirm_password"] ?></div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Botonera de Acción (Fuera de los cards y del row) -->
  <div class="bg-body p-3 rounded d-flex justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/dashboard.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
      <i class="bi bi-x-lg me-2"></i>
      <span>Cancelar</span>
    </a>
    <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Cambios</span>
    </button>
  </div>
</form>

<?php
render_partial("xontrol/footer");
