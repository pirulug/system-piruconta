<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once __DIR__ . "/../includes/core.php";

if (empty($_SESSION["user_id"])) {
  header("Location: " . XONTROL_URL . "/login.php");
  exit();
}

$user_id = $_SESSION["user_id"];

// Si no requiere cambio obligatorio de contraseña, redirigir al dashboard
if (!must_change_password($user_id)) {
  header("Location: " . XONTROL_URL . "/dashboard.php");
  exit();
}

$query = "SELECT user_id, user_login, user_display_name, user_password FROM users WHERE user_id = :id AND user_deleted IS NULL LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_OBJ);

if (!$user) {
  header("Location: " . XONTROL_URL . "/logout.php");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL CAMBIO DE CONTRASEÑA TEMPORAL
// -----------------------------------------------------------------------------
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/change-password.php");
    exit();
  }

  $new_password     = $_POST["new_password"] ?? "";
  $confirm_password = $_POST["confirm_password"] ?? "";

  if (empty($new_password)) {
    $errors["new_password"] = "Ingresa tu nueva contraseña.";
  } elseif (strlen($new_password) < 6) {
    $errors["new_password"] = "La nueva contraseña debe tener al menos 6 caracteres.";
  } elseif (password_verify($new_password, $user->user_password)) {
    $errors["new_password"] = "La nueva contraseña debe ser diferente a la contraseña temporal.";
  }

  if (empty($confirm_password)) {
    $errors["confirm_password"] = "Confirma tu nueva contraseña.";
  } elseif ($new_password !== $confirm_password) {
    $errors["confirm_password"] = "La nueva contraseña y la confirmación no coinciden.";
  }

  if (empty($errors)) {
    $hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
    $update_query    = "UPDATE users SET user_password = :password WHERE user_id = :id";
    $update_stmt     = $connect->prepare($update_query);
    $update_stmt->bindParam(":password", $hashed_password);
    $update_stmt->bindParam(":id", $user_id);
    $update_stmt->execute();

    $clear_query = "DELETE FROM usermeta WHERE user_id = :id AND usermeta_key = 'force_password_change'";
    $clear_stmt  = $connect->prepare($clear_query);
    $clear_stmt->bindParam(":id", $user_id);
    $clear_stmt->execute();

    session_regenerate_id(true);
    Notifier::success("Contraseña actualizada exitosamente. Bienvenido al panel.");

    header("Location: " . XONTROL_URL . "/dashboard.php");
    exit();
  }
}

$display_name = $user->user_display_name ?: $user->user_login;
?>
<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no" />
    <meta name="author" content="Pirulug" />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="theme-color" content="#ff0055" />
    <title>Cambiar Contraseña - <?= APP_NAME ?></title>

    <!-- Favicon-->
    <link
      rel="apple-touch-icon"
      sizes="180x180"
      href="<?= APP_URL ?>/xontrol/_static/assets/img/favicon/apple-touch-icon.png"
    />
    <link
      rel="icon"
      type="image/png"
      sizes="32x32"
      href="<?= APP_URL ?>/xontrol/_static/assets/img/favicon/favicon-32x32.png"
    />
    <link
      rel="icon"
      type="image/png"
      sizes="16x16"
      href="<?= APP_URL ?>/xontrol/_static/assets/img/favicon/favicon-16x16.png"
    />
    <link rel="manifest" href="<?= APP_URL ?>/xontrol/_static/assets/img/favicon/site.webmanifest" />

    <link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/bootstrapicons/bootstrapicons.css" />
    <link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/css/piruadmin-fonts.css" />
    <link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/css/piruadmin.css" />
    <script>
      (function () {
        const storedTheme = localStorage.getItem("theme");
        const prefersDarkScheme = window.matchMedia("(prefers-color-scheme: dark)").matches;
        const theme = storedTheme || (prefersDarkScheme ? "dark" : "light");
        document.documentElement.setAttribute("data-bs-theme", theme);
      })();
    </script>
  </head>
  <body>
    <main class="w-100">
      <div class="d-flex min-vh-100 align-items-center justify-content-center py-3">
        <div class="container">
          <div class="row justify-content-center">
            <div class="col-12 col-sm-9 col-md-7 col-lg-5 col-xl-4">
              <div class="text-center mb-3">
                <div
                  class="auth-logo-box d-inline-flex align-items-center justify-content-center text-primary mb-3"
                  style="width: 48px; height: 48px; font-size: 1.75rem;"
                >
                  <i class="bi bi-shield-lock"></i>
                </div>
                <h5 class="fw-bold mb-1">Actualizar Contraseña</h5>
                <p class="text-body-secondary small mb-0">
                  Hola <strong><?= $display_name ?></strong>, define una contraseña personal para continuar.
                </p>
              </div>
              <div class="card auth-card">
                <div class="card-body">
                  <?php Notifier::bootstrap()->show(); ?>

                  <form method="POST" action="" autocomplete="off">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                      <label class="form-label" for="new_password">
                        Nueva Contraseña <span class="text-danger">*</span>
                      </label>
                      <input
                        class="form-control <?= isset($errors['new_password']) ? 'is-invalid' : '' ?>"
                        id="new_password"
                        type="password"
                        name="new_password"
                        placeholder="Mínimo 6 caracteres"
                        data-pr-toggle-password
                        autofocus
                        required
                      />
                      <?php if (isset($errors["new_password"])): ?>
                        <div class="invalid-feedback"><?= $errors["new_password"] ?></div>
                      <?php endif; ?>
                    </div>

                    <div class="mb-3">
                      <label class="form-label" for="confirm_password">
                        Confirmar Nueva Contraseña <span class="text-danger">*</span>
                      </label>
                      <input
                        class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>"
                        id="confirm_password"
                        type="password"
                        name="confirm_password"
                        placeholder="Repite tu nueva contraseña"
                        data-pr-toggle-password
                        required
                      />
                      <?php if (isset($errors["confirm_password"])): ?>
                        <div class="invalid-feedback"><?= $errors["confirm_password"] ?></div>
                      <?php endif; ?>
                    </div>

                    <div class="d-grid mb-3">
                      <button class="btn btn-primary text-uppercase fw-bold" type="submit">
                        <i class="bi bi-check-lg me-2"></i>
                        Guardar Contraseña
                      </button>
                    </div>

                    <div class="text-center">
                      <a class="small text-body-secondary text-decoration-none" href="<?= XONTROL_URL ?>/logout.php">
                        <i class="bi bi-box-arrow-left me-1"></i>
                        Cerrar Sesión
                      </a>
                    </div>
                  </form>
                </div>
              </div>
              <div class="text-center mt-3 text-body-secondary small">
                &copy; <?= date("Y") ?> <?= APP_NAME ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
    <script src="<?= APP_URL ?>/xontrol/_static/assets/js/piruadmin.js"></script>
  </body>
</html>
