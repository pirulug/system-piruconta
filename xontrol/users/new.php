<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador"]);

// Obtener roles para el selector (solo el Superadministrador puede crear otros administradores)
if (is_superadmin()) {
  $roles_query = "SELECT role_id, role_name FROM roles ORDER BY role_id ASC";
} else {
  $roles_query = "SELECT role_id, role_name FROM roles WHERE role_id != 1 ORDER BY role_id ASC";
}
$stmt = $connect->prepare($roles_query);
$stmt->execute();
$roles = $stmt->fetchAll(PDO::FETCH_OBJ);

// Valor por defecto inteligente: preseleccionar rol estándar "Usuario" (role_id = 2) o el primero disponible
$default_role_id = "";
foreach ($roles as $role_item) {
  if ($role_item->role_id == 2) {
    $default_role_id = $role_item->role_id;
    break;
  }
}
if ($default_role_id === "" && !empty($roles)) {
  $default_role_id = $roles[0]->role_id;
}

// -----------------------------------------------------------------------------
// SECCIÓN: PROCESAMIENTO DEL FORMULARIO
// -----------------------------------------------------------------------------
$errors            = [];
$user_login        = "";
$user_email        = "";
$user_display_name = "";
$role_id           = $default_role_id;
$user_status       = 1;
$first_name        = "";
$last_name         = "";
$second_last_name  = "";
$phone             = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/users/new.php");
    exit();
  }

  $user_login        = clean_input($_POST["user_login"] ?? "");
  $user_email        = clean_email($_POST["user_email"] ?? "");
  $user_password     = $_POST["user_password"] ?? "";
  $user_display_name = clean_input($_POST["user_display_name"] ?? "");
  $role_id           = isset($_POST["role_id"]) && $_POST["role_id"] !== "" ? $_POST["role_id"] : "";
  $user_status       = isset($_POST["user_status"]) ? $_POST["user_status"] : 1;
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
    // Validar disponibilidad de usuario
    $query = "SELECT user_id FROM users WHERE user_login = :login AND user_deleted IS NULL LIMIT 1";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":login", $user_login);
    $stmt->execute();
    if ($stmt->fetch(PDO::FETCH_OBJ)) {
      $errors["user_login"] = "Este nombre de usuario ya se encuentra registrado.";
    }
  }

  if (empty($user_email)) {
    $errors["user_email"] = "El correo electrónico es obligatorio.";
  } elseif (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
    $errors["user_email"] = "Ingresa un correo electrónico válido.";
  } else {
    // Validar disponibilidad de correo
    $query = "SELECT user_id FROM users WHERE user_email = :email AND user_deleted IS NULL LIMIT 1";
    $stmt  = $connect->prepare($query);
    $stmt->bindParam(":email", $user_email);
    $stmt->execute();
    if ($stmt->fetch(PDO::FETCH_OBJ)) {
      $errors["user_email"] = "Este correo electrónico ya se encuentra registrado.";
    }
  }

  if (empty($user_password)) {
    $errors["user_password"] = "La contraseña es obligatoria.";
  } elseif (strlen($user_password) < 6) {
    $errors["user_password"] = "La contraseña debe tener al menos 6 caracteres.";
  }

  if ($role_id === "") {
    $errors["role_id"] = "Debes seleccionar un rol para el usuario.";
  } elseif (!is_superadmin() && $role_id == 1) {
    $errors["role_id"] = "Solo el Superadministrador puede crear usuarios con rol Administrador.";
  }

  if (!empty($errors)) {
    Notifier::danger("Por favor corrige los errores en el formulario.");
  } else {
    $user_image = "default.webp";

    // Procesar imagen si se envió archivo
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

      $password_hash = password_hash($user_password, PASSWORD_BCRYPT);

      $query = "INSERT INTO users (user_login, user_password, user_display_name, user_email, role_id, user_status, user_image) 
                VALUES (:login, :password, :display_name, :email, :role_id, :status, :image)";
      $stmt  = $connect->prepare($query);
      $stmt->bindParam(":login", $user_login);
      $stmt->bindParam(":password", $password_hash);
      $stmt->bindParam(":display_name", $user_display_name);
      $stmt->bindParam(":email", $user_email);
      $stmt->bindParam(":role_id", $role_id);
      $stmt->bindParam(":status", $user_status);
      $stmt->bindParam(":image", $user_image);
      $stmt->execute();
      $new_user_id = $connect->lastInsertId();

      // Guardar metadatos opcionales
      $metas = [
        "first_name"       => $first_name,
        "last_name"        => $last_name,
        "second_last_name" => $second_last_name,
        "phone"            => $phone,
      ];

      foreach ($metas as $meta_key => $meta_value) {
        if ($meta_value !== "") {
          $meta_query = "INSERT INTO usermeta (user_id, usermeta_key, usermeta_value) VALUES (:user_id, :key, :val)";
          $meta_stmt  = $connect->prepare($meta_query);
          $meta_stmt->bindParam(":user_id", $new_user_id);
          $meta_stmt->bindParam(":key", $meta_key);
          $meta_stmt->bindParam(":val", $meta_value);
          $meta_stmt->execute();
        }
      }

      Notifier::success("Usuario creado exitosamente.");

      if (!empty($_POST["save_and_new"])) {
        header("Location: " . XONTROL_URL . "/users/new.php");
        exit();
      }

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
$page_title = "Nuevo Usuario - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php 
breadcrumb("Nuevo Usuario", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "usuarios",
  "Nuevo Usuario"
]); 
?>

<form method="POST" action="" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="row">
    <!-- Columna Principal Izquierda (Datos) -->
    <div class="col-lg-8">
      <!-- Tarjeta 1: Datos de la Cuenta (Campos Obligatorios Primero) -->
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
                autofocus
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
              <label for="user_password" class="form-label">Contraseña <span class="text-danger">*</span></label>
              <input
                type="password"
                class="form-control <?= isset($errors['user_password']) ? 'is-invalid' : '' ?>"
                id="user_password"
                name="user_password"
                placeholder="Mínimo 6 caracteres"
                data-pr-toggle-password
                required
              />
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
            data-default="<?= APP_URL ?>/storage/uploads/user/default.webp"
            accept="image/*"
          />
        </div>
      </div>
    </div>
  </div>

  <!-- Botonera de Acción (Fuera de los cards y del row) -->
  <div class="bg-body p-3 rounded d-flex flex-wrap justify-content-end gap-2 sticky-bottom mt-3">
    <a href="<?= XONTROL_URL ?>/users/index.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold text-nowrap">
      <i class="bi bi-x-lg me-2"></i>
      <span>Cancelar</span>
    </a>
    <button type="submit" name="save_and_new" value="1" class="btn btn-outline-primary px-4 text-uppercase small fw-bold text-nowrap">
      <i class="bi bi-plus-circle me-2"></i>
      <span>Guardar y Crear Otro</span>
    </button>
    <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold text-nowrap">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Usuario</span>
    </button>
  </div>
</form>

<?php script_start(); ?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/users/display-name.js"></script>
<?php script_end(); ?>

<?php
render_partial("xontrol/footer");
