<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador", "Usuario"]);

$user_id = $_SESSION["user_id"];

// -----------------------------------------------------------------------------
// SECCIÓN: OBTENER DATOS DEL USUARIO AUTENTICADO
// -----------------------------------------------------------------------------
$query = "SELECT u.*, r.role_name 
          FROM users u 
          LEFT JOIN roles r ON u.role_id = r.role_id 
          WHERE u.user_id = :id AND u.user_deleted IS NULL 
          LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_OBJ);

if (!$user) {
  header("Location: " . XONTROL_URL . "/login.php");
  exit();
}

// Obtener metadatos del usuario
$meta_query = "SELECT usermeta_key, usermeta_value FROM usermeta WHERE user_id = :id";
$meta_stmt  = $connect->prepare($meta_query);
$meta_stmt->bindParam(":id", $user_id);
$meta_stmt->execute();
$meta_rows = $meta_stmt->fetchAll(PDO::FETCH_OBJ);
$usermeta  = [];
foreach ($meta_rows as $row) {
  $usermeta[$row->usermeta_key] = $row->usermeta_value;
}

$errors            = [];
$user_login        = $user->user_login;
$user_email        = $user->user_email;
$user_display_name = $user->user_display_name ?? "";
$user_image        = $user->user_image ?: "default.webp";
$role_name         = $user->role_name ?: "Usuario";
$first_name        = $usermeta["first_name"] ?? "";
$last_name         = $usermeta["last_name"] ?? "";
$second_last_name  = $usermeta["second_last_name"] ?? "";
$phone             = $usermeta["phone"] ?? "";

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO POST
// -----------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/account/profile.php");
    exit();
  }

  $user_email        = clean_email($_POST["user_email"] ?? "");
  $user_display_name = clean_input($_POST["user_display_name"] ?? "");
  $first_name        = clean_input($_POST["first_name"] ?? "");
  $last_name         = clean_input($_POST["last_name"] ?? "");
  $second_last_name  = clean_input($_POST["second_last_name"] ?? "");
  $phone             = clean_input($_POST["phone"] ?? "");

  if (empty($user_email)) {
    $errors["user_email"] = "El correo electrónico es obligatorio.";
  } elseif (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
    $errors["user_email"] = "Ingresa un correo electrónico válido.";
  } else {
    // Validar disponibilidad de correo excluyendo al usuario actual
    $check_query = "SELECT user_id FROM users WHERE user_email = :email AND user_id != :id AND user_deleted IS NULL LIMIT 1";
    $stmt        = $connect->prepare($check_query);
    $stmt->bindParam(":email", $user_email);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();
    if ($stmt->fetch(PDO::FETCH_OBJ)) {
      $errors["user_email"] = "Este correo electrónico ya se encuentra registrado por otra cuenta.";
    }
  }

  if (!empty($errors)) {
    Notifier::danger("Por favor corrige los errores en el formulario.");
  } else {
    // Procesar nueva imagen de perfil si fue enviada
    if (!empty($_FILES["user_image"]["tmp_name"])) {
      $uploader = (new UploadImage())
        ->file($_FILES["user_image"])
        ->dir(PATH_STORAGE . "/uploads/user")
        ->convertTo("webp")
        ->width(300)
        ->height(300)
        ->prefix("user_");
      $res = $uploader->upload();
      if (!empty($res["success"])) {
        // Eliminar foto anterior si no es la predeterminada
        if (!empty($user->user_image) && $user->user_image !== "default.webp") {
          $old_path = PATH_STORAGE . "/uploads/user/" . $user->user_image;
          if (file_exists($old_path)) {
            @unlink($old_path);
          }
        }
        $user_image = $res["file_name"];
      } else {
        $errors["user_image"] = $res["message"] ?? "Error al procesar la imagen.";
      }
    }

    if (empty($errors)) {
      if (empty($user_display_name)) {
        $display_options   = get_display_name_options($user_login, $first_name, $last_name, $second_last_name);
        $user_display_name = $display_options[0] ?? $user_login;
      }

      $update_query = "UPDATE users SET 
                         user_email = :email, 
                         user_display_name = :display_name, 
                         user_image = :image 
                       WHERE user_id = :id";
      $stmt = $connect->prepare($update_query);
      $stmt->bindParam(":email", $user_email);
      $stmt->bindParam(":display_name", $user_display_name);
      $stmt->bindParam(":image", $user_image);
      $stmt->bindParam(":id", $user_id);
      $stmt->execute();

      // Guardar metadatos opcionales
      $metas = [
        "first_name"       => $first_name,
        "last_name"        => $last_name,
        "second_last_name" => $second_last_name,
        "phone"            => $phone,
      ];

      foreach ($metas as $meta_key => $meta_value) {
        $meta_query = "INSERT INTO usermeta (user_id, usermeta_key, usermeta_value) 
                       VALUES (:user_id, :key, :val) 
                       ON DUPLICATE KEY UPDATE usermeta_value = :val_update";
        $meta_stmt  = $connect->prepare($meta_query);
        $meta_stmt->bindParam(":user_id", $user_id);
        $meta_stmt->bindParam(":key", $meta_key);
        $meta_stmt->bindParam(":val", $meta_value);
        $meta_stmt->bindParam(":val_update", $meta_value);
        $meta_stmt->execute();
      }

      Notifier::success("Información de perfil actualizada exitosamente.");

      header("Location: " . XONTROL_URL . "/account/profile.php");
      exit();
    }
  }
}

// Opciones calculadas para el selector de Nombre a Mostrar
$display_options = get_display_name_options($user_login, $first_name, $last_name, $second_last_name);
if (!in_array($user_display_name, $display_options) && !empty($user_display_name)) {
  $display_options[] = $user_display_name;
}

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Mi Perfil - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php 
breadcrumb("Mi Cuenta", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Cuenta",
  "Perfil"
]); 
?>

<?php require __DIR__ . "/_nav.php"; ?>

<form method="POST" action="" enctype="multipart/form-data" autocomplete="off">
  <?= csrf_field() ?>
  <div class="row">
    <!-- Columna Principal Izquierda (Datos del Perfil) -->
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header">
          <h5 class="card-title mb-0">Datos Personales</h5>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-4 mb-3">
              <label for="first_name" class="form-label">Nombres</label>
              <input
                type="text"
                class="form-control"
                id="first_name"
                name="first_name"
                value="<?= $first_name ?>"
                placeholder="Ingresar nombres"
              />
            </div>

            <div class="col-md-4 mb-3">
              <label for="last_name" class="form-label">Primer Apellido</label>
              <input
                type="text"
                class="form-control"
                id="last_name"
                name="last_name"
                value="<?= $last_name ?>"
                placeholder="Primer apellido"
              />
            </div>

            <div class="col-md-4 mb-3">
              <label for="second_last_name" class="form-label">Segundo Apellido</label>
              <input
                type="text"
                class="form-control"
                id="second_last_name"
                name="second_last_name"
                value="<?= $second_last_name ?>"
                placeholder="Segundo apellido"
              />
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3 mb-md-0">
              <label for="user_display_name" class="form-label">Nombre a Mostrar</label>
              <select class="form-select" id="user_display_name" name="user_display_name">
                <?php foreach ($display_options as $option): ?>
                  <option value="<?= $option ?>" <?= $user_display_name === $option ? 'selected' : '' ?>>
                    <?= $option ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label for="phone" class="form-label">Teléfono</label>
              <input
                type="tel"
                class="form-control"
                id="phone"
                name="phone"
                value="<?= $phone ?>"
                placeholder="Ingresar teléfono"
              />
            </div>
          </div>
        </div>
      </div>

      <div class="card mb-3 mb-lg-0">
        <div class="card-header">
          <h5 class="card-title mb-0">Información de la Cuenta</h5>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="user_login" class="form-label">Nombre de Usuario</label>
              <input
                type="text"
                class="form-control"
                id="user_login"
                value="<?= $user_login ?>"
                readonly
              />
            </div>

            <div class="col-md-6 mb-3">
              <label for="user_email" class="form-label">Correo Electrónico <span class="text-danger">*</span></label>
              <input
                type="email"
                class="form-control <?= isset($errors['user_email']) ? 'is-invalid' : '' ?>"
                id="user_email"
                name="user_email"
                value="<?= $user_email ?>"
                placeholder="correo@ejemplo.com"
                required
              />
              <?php if (isset($errors["user_email"])): ?>
                <div class="invalid-feedback"><?= $errors["user_email"] ?></div>
              <?php endif; ?>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3 mb-md-0">
              <label class="form-label">Rol Asignado</label>
              <input
                type="text"
                class="form-control text-capitalize"
                value="<?= $role_name ?>"
                readonly
              />
            </div>

            <div class="col-md-6">
              <label class="form-label">Fecha de Registro</label>
              <input
                type="text"
                class="form-control"
                value="<?= date('d/m/Y, h:i a', strtotime($user->user_created)) ?>"
                readonly
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Columna Derecha (Solo Foto de Perfil) -->
    <div class="col-lg-4">
      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">Foto de Perfil</h5>
        </div>
        <div class="card-body text-center">
          <input
            type="file"
            id="user_image"
            name="user_image"
            data-dropimg
            data-width="150"
            data-height="150"
            data-aspect="circle"
            data-default="<?= APP_URL ?>/storage/uploads/user/<?= $user_image ?>"
            accept="image/*"
          />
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

<?php script_start(); ?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/users/display-name.js"></script>
<?php script_end(); ?>

<?php
render_partial("xontrol/footer");