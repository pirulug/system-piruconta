<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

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

// -----------------------------------------------------------------------------
// SECCIÓN: OBTENER DATOS DEL USUARIO
// -----------------------------------------------------------------------------
$query = "SELECT * FROM users WHERE user_id = :id AND user_deleted IS NULL LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_OBJ);

if (!$user) {
  Notifier::danger("Usuario no encontrado.");
  header("Location: " . XONTROL_URL . "/users/index.php");
  exit();
}

// Restricción: un administrador regular no puede editar datos de otros administradores
if (!is_superadmin() && $user->role_id == 1) {
  Notifier::danger("No tienes permisos para editar datos de otro administrador.");
  header("Location: " . XONTROL_URL . "/users/index.php");
  exit();
}

// Obtener metadatos del usuario
$meta_query = "SELECT usermeta_key, usermeta_value FROM usermeta WHERE user_id = :id";
$meta_stmt  = $connect->prepare($meta_query);
$meta_stmt->bindParam(":id", $user_id);
$meta_stmt->execute();
$usermeta_rows = $meta_stmt->fetchAll(PDO::FETCH_OBJ);
$usermeta      = [];
foreach ($usermeta_rows as $row) {
  $usermeta[$row->usermeta_key] = $row->usermeta_value;
}

// Obtener roles para el selector (solo el Superadministrador puede asignar el rol Administrador)
if (is_superadmin()) {
  $query = "SELECT role_id, role_name FROM roles ORDER BY role_id ASC";
} else {
  $query = "SELECT role_id, role_name FROM roles WHERE role_id != 1 ORDER BY role_id ASC";
}
$stmt  = $connect->prepare($query);
$stmt->execute();
$roles = $stmt->fetchAll(PDO::FETCH_OBJ);

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO
// -----------------------------------------------------------------------------
$errors            = [];
$user_login        = $user->user_login;
$user_email        = $user->user_email;
$user_display_name = $user->user_display_name ?? "";
$role_id           = $user->role_id;
$user_status       = $user->user_status;
$first_name        = $usermeta["first_name"] ?? "";
$last_name         = $usermeta["last_name"] ?? "";
$second_last_name  = $usermeta["second_last_name"] ?? "";
$phone             = $usermeta["phone"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/users/edit.php?id=" . urlencode($raw_id));
    exit();
  }

  $user_login        = clean_input($_POST["user_login"] ?? "");
  $user_email        = clean_email($_POST["user_email"] ?? "");
  $user_password     = $_POST["user_password"] ?? "";
  $user_display_name = clean_input($_POST["user_display_name"] ?? "");
  $role_id           = $_POST["role_id"] ?? "";
  $user_status       = $_POST["user_status"] ?? 1;
  $first_name        = clean_input($_POST["first_name"] ?? "");
  $last_name         = clean_input($_POST["last_name"] ?? "");
  $second_last_name  = clean_input($_POST["second_last_name"] ?? "");
  $phone             = clean_input($_POST["phone"] ?? "");

  // Validaciones
  if (empty($user_login)) {
    $errors["user_login"] = "El nombre de usuario es obligatorio.";
  } elseif (!preg_match('/^[a-zA-Z0-9_.-]+$/', $user_login)) {
    $errors["user_login"] = "El usuario solo puede contener letras, números y guiones.";
  } else {
    // Validar disponibilidad de usuario excluyendo el actual
    $query = "SELECT user_id FROM users WHERE user_login = :login AND user_id != :id AND user_deleted IS NULL LIMIT 1";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":login", $user_login);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();
    if ($stmt->fetch(PDO::FETCH_OBJ)) {
      $errors["user_login"] = "Este nombre de usuario ya se encuentra registrado por otro usuario.";
    }
  }

  if (empty($user_email)) {
    $errors["user_email"] = "El correo electrónico es obligatorio.";
  } elseif (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
    $errors["user_email"] = "Ingresa un correo electrónico válido.";
  } else {
    // Validar disponibilidad de correo excluyendo el actual
    $query = "SELECT user_id FROM users WHERE user_email = :email AND user_id != :id AND user_deleted IS NULL LIMIT 1";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":email", $user_email);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();
    if ($stmt->fetch(PDO::FETCH_OBJ)) {
      $errors["user_email"] = "Este correo electrónico ya se encuentra registrado por otro usuario.";
    }
  }

  if (!empty($user_password) && strlen($user_password) < 6) {
    $errors["user_password"] = "La nueva contraseña debe tener al menos 6 caracteres.";
  }

  if ($role_id === "") {
    $errors["role_id"] = "Debes seleccionar un rol para el usuario.";
  } elseif (!is_superadmin() && $role_id == 1) {
    $errors["role_id"] = "Solo el Superadministrador puede asignar el rol Administrador.";
  }

  if (!empty($errors)) {
    Notifier::danger("Por favor corrige los errores en el formulario.");
  } else {
    $user_image = $user->user_image ?: "default.webp";

    // Procesar nueva imagen si se envió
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
        // Eliminar imagen anterior si existe y no es la predeterminada
        if (!empty($user->user_image) && $user->user_image !== "default.webp") {
          $old_image_path = PATH_STORAGE . "/uploads/user/" . $user->user_image;
          if (file_exists($old_image_path)) {
            @unlink($old_image_path);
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

      if (!empty($user_password)) {
        $password_hash = password_hash($user_password, PASSWORD_BCRYPT);
        $update_query  = "UPDATE users SET 
                            user_login = :login, 
                            user_email = :email, 
                            user_password = :password,
                            user_display_name = :display_name, 
                            role_id = :role_id, 
                            user_status = :status, 
                            user_image = :image 
                          WHERE user_id = :id";
        $stmt = $connect->prepare($update_query);
        $stmt->bindParam(":password", $password_hash);
      } else {
        $update_query = "UPDATE users SET 
                           user_login = :login, 
                           user_email = :email, 
                           user_display_name = :display_name, 
                           role_id = :role_id, 
                           user_status = :status, 
                           user_image = :image 
                         WHERE user_id = :id";
        $stmt = $connect->prepare($update_query);
      }

      // El Superadministrador único (ID 1) conserva siempre su rol de Administrador y estado activo
      if ($user_id == 1) {
        $role_id     = 1;
        $user_status = 1;
      }

      $stmt->bindParam(":login", $user_login);
      $stmt->bindParam(":email", $user_email);
      $stmt->bindParam(":display_name", $user_display_name);
      $stmt->bindParam(":role_id", $role_id);
      $stmt->bindParam(":status", $user_status);
      $stmt->bindParam(":image", $user_image);
      $stmt->bindParam(":id", $user_id);
      $stmt->execute();

      // Actualizar metadatos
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

      Notifier::success("Usuario actualizado exitosamente.");

      header("Location: " . XONTROL_URL . "/users/index.php");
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
$page_title = "Editar Usuario - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php 
breadcrumb("Editar Usuario", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "usuarios",
  "Editar Usuario"
]); 
?>

<form method="POST" action="" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row">
    <!-- Columna Principal Izquierda (Datos) -->
    <div class="col-lg-8">
      <!-- Tarjeta 1: Datos de la Cuenta (Campos Principales Primero) -->
      <div class="card mb-3">
        <div class="card-header">
          <h5 class="card-title mb-0">Datos de la Cuenta</h5>
        </div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="user_login" class="form-label">Nombre de Usuario <span class="text-danger">*</span></label>
              <input
                type="text"
                class="form-control <?= isset($errors['user_login']) ? 'is-invalid' : '' ?>"
                id="user_login"
                name="user_login"
                value="<?= $user_login ?>"
                placeholder="Ingresar usuario"
                required
              />
              <?php if (isset($errors["user_login"])): ?>
                <div class="invalid-feedback"><?= $errors["user_login"] ?></div>
              <?php endif; ?>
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
            <div class="col-md-4 mb-3 mb-md-0">
              <label for="user_password" class="form-label">Contraseña</label>
              <input
                type="password"
                class="form-control <?= isset($errors['user_password']) ? 'is-invalid' : '' ?>"
                id="user_password"
                name="user_password"
                placeholder="Sin cambios"
                data-pr-toggle-password
              />
              <div class="form-text">Déjalo vacío para mantener la actual.</div>
              <?php if (isset($errors["user_password"])): ?>
                <div class="invalid-feedback"><?= $errors["user_password"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-4 mb-3 mb-md-0">
              <label for="role_id" class="form-label">Rol del Usuario <span class="text-danger">*</span></label>
              <select class="form-select <?= isset($errors['role_id']) ? 'is-invalid' : '' ?>" id="role_id" name="role_id" required>
                <option value="">-- Seleccionar --</option>
                <?php foreach ($roles as $role): ?>
                  <option value="<?= $role->role_id ?>" <?= $role_id == $role->role_id ? "selected" : "" ?>>
                    <?= $role->role_name ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($errors["role_id"])): ?>
                <div class="invalid-feedback"><?= $errors["role_id"] ?></div>
              <?php endif; ?>
            </div>

            <div class="col-md-4">
              <label for="user_status" class="form-label">Estado <span class="text-danger">*</span></label>
              <select class="form-select" id="user_status" name="user_status">
                <option value="1" <?= $user_status == 1 ? "selected" : "" ?>>Activo</option>
                <option value="0" <?= $user_status == 0 ? "selected" : "" ?>>Inactivo</option>
              </select>
            </div>
          </div>
        </div>
      </div>

      <!-- Tarjeta 2: Información Personal (Opcional) -->
      <div class="card mb-3 mb-lg-0">
        <div class="card-header">
          <h5 class="card-title mb-0">Información Personal <span class="text-body-secondary small fw-normal">(Opcional)</span></h5>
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
              <label for="phone" class="form-label">Teléfono / Celular</label>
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
    <a href="<?= XONTROL_URL ?>/users/index.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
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
