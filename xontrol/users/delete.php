<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";

check_role_access(["Administrador"]);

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

// Prevenir la eliminación del Superadministrador único (ID 1)
if ($user_id == 1) {
  Notifier::danger("El Superadministrador principal no puede ser eliminado.");
  header("Location: " . XONTROL_URL . "/users/index.php");
  exit();
}

// Prevenir que el usuario autenticado se elimine a si mismo
if ($user_id == $_SESSION["user_id"]) {
  Notifier::danger("No puedes eliminar tu propia cuenta de usuario.");
  header("Location: " . XONTROL_URL . "/users/index.php");
  exit();
}

// Obtener y validar el rol del usuario a eliminar
$target_query = "SELECT role_id FROM users WHERE user_id = :id AND user_deleted IS NULL LIMIT 1";
$target_stmt  = $connect->prepare($target_query);
$target_stmt->bindParam(":id", $user_id);
$target_stmt->execute();
$target_user  = $target_stmt->fetch(PDO::FETCH_OBJ);

if (!$target_user) {
  Notifier::warning("El usuario ya había sido eliminado o no existe.");
  header("Location: " . XONTROL_URL . "/users/index.php");
  exit();
}

// Restricción: solo el Superadministrador puede eliminar cuentas de administradores
if (!is_superadmin() && $target_user->role_id == 1) {
  Notifier::danger("No tienes permisos para eliminar a otro administrador.");
  header("Location: " . XONTROL_URL . "/users/index.php");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: ELIMINACIÓN LÓGICA (SOFT-DELETE)
// -----------------------------------------------------------------------------
$query = "UPDATE users SET user_deleted = NOW(), user_status = 0 WHERE user_id = :id AND user_deleted IS NULL";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $user_id);
$stmt->execute();

if ($stmt->rowCount() > 0) {
  Notifier::success("Usuario eliminado exitosamente.");
} else {
  Notifier::warning("El usuario ya había sido eliminado o no existe.");
}

header("Location: " . XONTROL_URL . "/users/index.php");
exit();
