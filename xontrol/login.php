<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONFIGURACIÓN
// -----------------------------------------------------------------------------
require_once __DIR__ . "/../includes/core.php";

// Redirigir al dashboard si ya tiene sesion activa
if (!empty($_SESSION["user_id"])) {
  header("Location: " . XONTROL_URL . "/dashboard.php");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DE AUTENTICACIÓN
// -----------------------------------------------------------------------------
$user_login_val = "";

// Auto-login mediante cookie remember_token si existe
if (empty($_SESSION["user_id"]) && !empty($_COOKIE["remember_token"])) {
  $token_hash = hash("sha256", $_COOKIE["remember_token"]);
  $query      = "SELECT u.*, r.role_name FROM users u LEFT JOIN roles r ON u.role_id = r.role_id INNER JOIN usermeta um ON u.user_id = um.user_id WHERE um.usermeta_key = 'remember_token' AND um.usermeta_value = :token AND u.user_status = 1 AND u.user_deleted IS NULL LIMIT 1";
  $stmt       = $connect->prepare($query);
  $stmt->bindParam(":token", $token_hash);
  $stmt->execute();
  $auth_user = $stmt->fetch(PDO::FETCH_OBJ);

  if ($auth_user) {
    $last_query = "UPDATE users SET user_last_login = NOW() WHERE user_id = :id";
    $stmt       = $connect->prepare($last_query);
    $stmt->bindParam(":id", $auth_user->user_id);
    $stmt->execute();

    session_regenerate_id(true);
    $_SESSION["user_id"] = $auth_user->user_id;

    header("Location: " . XONTROL_URL . "/dashboard.php");
    exit();
  }
}

// Constantes de rate limiting (pueden sobreescribirse en config.php)
if (!defined("LOGIN_MAX_ATTEMPTS")) {
  define("LOGIN_MAX_ATTEMPTS", 5);
}
if (!defined("LOGIN_LOCKOUT_SECONDS")) {
  define("LOGIN_LOCKOUT_SECONDS", 900); // 15 minutos
}

// Procesar formulario POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $user_login_val = clean_input($_POST["user_login"] ?? "");
  $user_password  = $_POST["user_password"] ?? "";
  $remember_me    = !empty($_POST["remember_me"]);

  // Verificar token CSRF
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
  } elseif (login_is_locked_out()) {
    $mins = ceil(login_lockout_remaining() / 60);
    Notifier::danger("Demasiados intentos fallidos. Intenta nuevamente en {$mins} minuto(s).");
  } elseif (empty($user_login_val)) {
    Notifier::danger("Ingresa tu usuario o correo electrónico.");
  } elseif (empty($user_password)) {
    Notifier::danger("Ingresa tu contraseña.");
  } else {
    $query = "SELECT * FROM users WHERE (user_login = :login OR user_email = :email) AND user_deleted IS NULL LIMIT 1";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":login", $user_login_val);
    $stmt->bindParam(":email", $user_login_val);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_OBJ);

    if ($user) {
      if ($user->user_status != 1) {
        login_record_failed_attempt();
        Notifier::danger("Tu cuenta se encuentra desactivada.");
      } elseif (password_verify($user_password, $user->user_password)) {
        // Login exitoso: limpiar intentos y registrar acceso
        login_clear_attempts();

        $last_query = "UPDATE users SET user_last_login = NOW() WHERE user_id = :id";
        $stmt       = $connect->prepare($last_query);
        $stmt->bindParam(":id", $user->user_id);
        $stmt->execute();

        session_regenerate_id(true);
        $_SESSION["user_id"] = $user->user_id;

        if ($remember_me) {
          $raw_token  = bin2hex(random_bytes(32));
          $token_hash = hash("sha256", $raw_token);
          $is_https   = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off")
            || (!empty($_SERVER["SERVER_PORT"]) && $_SERVER["SERVER_PORT"] == 443);

          setcookie("remember_token", $raw_token, [
            "expires"  => time() + (30 * 24 * 60 * 60),
            "path"     => "/",
            "domain"   => "",
            "secure"   => $is_https,
            "httponly" => true,
            "samesite" => "Lax",
          ]);

          $token = $token_hash;
          $meta_query = "INSERT INTO usermeta (user_id, usermeta_key, usermeta_value) VALUES (:user_id, 'remember_token', :token) ON DUPLICATE KEY UPDATE usermeta_value = :token_update";
          $stmt       = $connect->prepare($meta_query);
          $stmt->bindParam(":user_id", $user->user_id);
          $stmt->bindParam(":token", $token);
          $stmt->bindParam(":token_update", $token);
          $stmt->execute();
        }

        if (must_change_password($user->user_id)) {
          header("Location: " . XONTROL_URL . "/change-password.php");
          exit();
        }

        header("Location: " . XONTROL_URL . "/dashboard.php");
        exit();
      } else {
        login_record_failed_attempt();

        $remaining_attempts = LOGIN_MAX_ATTEMPTS - login_failed_attempts();
        if ($remaining_attempts > 0) {
          Notifier::danger("Credenciales de acceso incorrectas. Te quedan {$remaining_attempts} intento(s).");
        } else {
          $mins = ceil(LOGIN_LOCKOUT_SECONDS / 60);
          Notifier::danger("Demasiados intentos fallidos. Intenta nuevamente en {$mins} minuto(s).");
        }
      }
    } else {
      login_record_failed_attempt();

      $remaining_attempts = LOGIN_MAX_ATTEMPTS - login_failed_attempts();
      if ($remaining_attempts > 0) {
        Notifier::danger("Credenciales de acceso incorrectas. Te quedan {$remaining_attempts} intento(s).");
      } else {
        $mins = ceil(LOGIN_LOCKOUT_SECONDS / 60);
        Notifier::danger("Demasiados intentos fallidos. Intenta nuevamente en {$mins} minuto(s).");
      }
    }
  }
}

?>
<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no" />
    <meta name="author" content="Pirulug" />
    <meta name="robots" content="index, follow" />
    <meta name="theme-color" content="#ff0055" />
    <title>Iniciar Sesion - <?= APP_NAME ?></title>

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
                  <i class="bi bi-layers"></i>
                </div>
                <h5 class="fw-bold mb-1"><?= APP_NAME ?></h5>
                <p class="text-body-secondary small">Ingresa tus credenciales para acceder al panel.</p>
              </div>
              <div class="card auth-card">
                <div class="card-body">
                  <?php Notifier::bootstrap()->show(); ?>

                  <form method="POST" action="">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                      <label class="form-label" for="user_login">
                        Usuario o Correo <span class="text-danger">*</span>
                      </label>
                      <input
                        class="form-control"
                        id="user_login"
                        type="text"
                        name="user_login"
                        value="<?= $user_login_val ?>"
                        placeholder="Ingresar usuario o correo"
                        required
                      />
                    </div>

                    <div class="mb-3">
                      <label class="form-label" for="user_password">
                        Contraseña <span class="text-danger">*</span>
                      </label>
                      <input
                        class="form-control"
                        id="user_password"
                        type="password"
                        name="user_password"
                        placeholder="Ingresar contraseña"
                        data-pr-toggle-password
                        required
                      />
                    </div>

                    <div class="mb-3">
                      <div class="form-check">
                        <input
                          class="form-check-input"
                          id="remember_me"
                          type="checkbox"
                          name="remember_me"
                          value="1"
                          <?= !empty($_POST["remember_me"]) || empty($_POST) ? "checked" : "" ?>
                        />
                        <label class="form-label form-check-label" for="remember_me">
                          Recordar mi sesion
                        </label>
                      </div>
                    </div>

                    <div class="d-grid mb-3">
                      <?php if (login_is_locked_out()): ?>
                        <button class="btn btn-primary text-uppercase fw-bold" type="submit" disabled>
                          <i class="bi bi-lock me-2"></i>
                          Bloqueado (<?= ceil(login_lockout_remaining() / 60) ?> min)
                        </button>
                      <?php else: ?>
                        <button class="btn btn-primary text-uppercase fw-bold" type="submit">
                          <i class="bi bi-box-arrow-in-right me-2"></i>
                          Iniciar Sesion
                        </button>
                      <?php endif; ?>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>

    <!-- Dark & Light-->
    <div class="dropdown position-fixed bottom-0 end-0 mb-3 me-3 bd-mode-toggle z-3">
      <button
        class="btn btn-primary py-2 dropdown-toggle d-flex align-items-center"
        id="bd-theme"
        type="button"
        aria-expanded="false"
        data-bs-toggle="dropdown"
        aria-label="Toggle theme (auto)"
      >
        <span class="theme-icon-active me-2" id="bd-theme-icon"></span>
        <span class="visually-hidden" id="bd-theme-text">Toggle theme</span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="bd-theme-text">
        <li>
          <button
            class="dropdown-item d-flex align-items-center"
            type="button"
            data-bs-theme-value="light"
            aria-pressed="false"
          >
            <span class="theme-icon-active opacity-50 me-2" data-icon="sun"></span>
            Light
            <span class="pr-check ms-auto d-none"></span>
          </button>
        </li>
        <li>
          <button
            class="dropdown-item d-flex align-items-center"
            type="button"
            data-bs-theme-value="dark"
            aria-pressed="false"
          >
            <span class="theme-icon-active opacity-50 me-2" data-icon="moon"></span>
            Dark
            <span class="pr-check ms-auto d-none"></span>
          </button>
        </li>
        <li>
          <button
            class="dropdown-item d-flex align-items-center"
            type="button"
            data-bs-theme-value="auto"
            aria-pressed="true"
          >
            <span class="theme-icon-active opacity-50 me-2" data-icon="auto"></span>
            Auto
            <span class="pr-check ms-auto d-none"></span>
          </button>
        </li>
      </ul>
    </div>

    <!-- Js Bootstrap-->
    <script src="<?= APP_URL ?>/xontrol/_static/assets/js/piruadmin.js"></script>
  </body>
</html>
