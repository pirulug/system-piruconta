<?php

// -----------------------------------------------------------------------------
// SECCIÓN: CONTROL DE ACCESO BASADO EN ROLES
// -----------------------------------------------------------------------------

/**
 * Obtiene el objeto con los datos actualizados del usuario autenticado en la base de datos.
 *
 * @return object|null Objeto de usuario con su rol o null si no está autenticado.
 */
function current_user() {
  static $cached_user = null;

  if (empty($_SESSION["user_id"])) {
    return null;
  }

  $user_id = $_SESSION["user_id"];

  if ($cached_user !== null && $cached_user->user_id == $user_id) {
    return $cached_user;
  }

  $connect = DataBase::connect();
  if (!$connect) {
    return null;
  }

  $query = "SELECT u.*, r.role_name
    FROM users u
    LEFT JOIN roles r ON u.role_id = r.role_id
    WHERE u.user_id = :id AND u.user_deleted IS NULL
    LIMIT 1";
  $stmt = $connect->prepare($query);
  $stmt->bindParam(":id", $user_id);
  $stmt->execute();
  $cached_user = $stmt->fetch(PDO::FETCH_OBJ);

  return $cached_user ?: null;
}

/**
 * Obtiene el nombre del rol del usuario autenticado actualmente desde la base de datos.
 *
 * @return string Nombre del rol (ej: "Administrador", "Usuario") o cadena vacía.
 */
function current_user_role() {
  $user = current_user();
  return ($user && !empty($user->role_name)) ? $user->role_name : "";
}

/**
 * Comprueba si el usuario autenticado posee un rol o alguno de los roles indicados.
 * El rol Administrador con user_id = 1 corresponde al SuperAdministrador único.
 *
 * @param array|string $roles Nombre del rol o lista de roles autorizados.
 * @return bool True si el usuario tiene el rol, false de lo contrario.
 */
function is_role($roles) {
  if (is_string($roles) || is_numeric($roles)) {
    $roles = [$roles];
  }

  $user = current_user();
  if (!$user) {
    return false;
  }

  $user_role = current_user_role();
  foreach ($roles as $role) {
    if (strcasecmp($role, "SuperAdministrador") === 0 && is_superadmin()) {
      return true;
    }
    if (is_numeric($role) && $user->role_id == $role) {
      return true;
    }
    if (is_string($role) && strcasecmp($user_role, $role) === 0) {
      return true;
    }
  }

  return false;
}

/**
 * Verifica si el usuario actual posee un rol específico.
 *
 * @param string|int $role Nombre o ID del rol a comprobar.
 * @return bool True si el usuario tiene el rol, false de lo contrario.
 */
function has_role($role) {
  return is_role($role);
}

/**
 * Comprueba si el usuario autenticado es el Superadministrador único (user_id = 1 con rol Administrador).
 *
 * @return bool True si es Superadministrador, false de lo contrario.
 */
function is_superadmin() {
  $user = current_user();
  return ($user && $user->user_id == 1 && is_admin());
}

/**
 * Comprueba si el usuario autenticado tiene rol de Administrador.
 *
 * @return bool True si es Administrador, false de lo contrario.
 */
function is_admin() {
  return is_role("Administrador");
}

/**
 * Comprueba si el usuario autenticado tiene rol de Usuario estándar.
 *
 * @return bool True si es Usuario, false de lo contrario.
 */
function is_user() {
  return is_role("Usuario");
}


/**
 * Comprueba si el usuario autenticado posee alguno de los roles permitidos.
 *
 * @param array|string $allowed_roles Roles autorizados a evaluar.
 * @return bool True si posee permiso, false en caso contrario.
 */
function can_access($allowed_roles) {
  return is_role($allowed_roles);
}

/**
 * Verifica si el usuario debe cambiar su contraseña temporal antes de navegar por el panel.
 *
 * @param int|string|null $user_id ID del usuario; si se omite usa el de la sesión actual.
 * @return bool True si tiene pendiente el cambio obligatorio de contraseña.
 */
function must_change_password($user_id = null) {
  $target_id = $user_id !== null ? $user_id : ($_SESSION["user_id"] ?? null);
  if (empty($target_id)) {
    return false;
  }

  $connect = DataBase::connect();
  if (!$connect) {
    return false;
  }

  $query = "SELECT usermeta_value FROM usermeta WHERE user_id = :id AND usermeta_key = 'force_password_change' LIMIT 1";
  $stmt  = $connect->prepare($query);
  $stmt->bindParam(":id", $target_id);
  $stmt->execute();
  $row = $stmt->fetch(PDO::FETCH_OBJ);

  return ($row && $row->usermeta_value === "1");
}

/**
 * Delimita el acceso a una vista o acción según los roles permitidos.
 * Administrador tiene acceso general; Usuario y otros roles tienen acceso restringido.
 * Si el usuario no tiene permisos suficientes, se redirige con un mensaje de alerta.
 *
 * @param array|string $allowed_roles Roles autorizados (ej: ["Administrador", "Usuario"] o "Administrador").
 * @param string|null $redirect_url URL de redirección en caso de acceso no autorizado.
 * @return bool Retorna true si el acceso es concedido; de lo contrario redirige y detiene la ejecución.
 */
function check_role_access($allowed_roles = ["Administrador", "Usuario"], $redirect_url = null) {
  if (empty($_SESSION["user_id"])) {
    header("Location: " . XONTROL_URL . "/login.php");
    exit();
  }

  if (!is_role($allowed_roles)) {
    Notifier::danger("No tienes permisos suficientes para acceder a este módulo.");

    $target = $redirect_url ?: (XONTROL_URL . "/dashboard.php");
    header("Location: " . $target);
    exit();
  }

  // Forzar cambio de contraseña temporal si corresponde (excepto en suplantación o en change-password/logout)
  if (empty($_SESSION["impersonator_id"])) {
    $current_script = str_replace("\\", "/", $_SERVER["SCRIPT_NAME"] ?? "");
    $is_allowed_page = str_ends_with($current_script, "/change-password.php")
      || str_ends_with($current_script, "/logout.php");

    if (!$is_allowed_page && must_change_password($_SESSION["user_id"])) {
      header("Location: " . XONTROL_URL . "/change-password.php");
      exit();
    }
  }

  return true;
}
