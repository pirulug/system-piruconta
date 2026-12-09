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

// -----------------------------------------------------------------------------
// SECCIÓN: VALIDACIÓN Y CAMBIO DE SESIÓN (IMPERSONACIÓN)
// -----------------------------------------------------------------------------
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
  Notifier::danger("No se puede ingresar con un usuario inactivo.");
  header("Location: " . XONTROL_URL . "/users/index.php");
  exit();
}

// Restricción: un administrador no puede ingresar como otro administrador
if (!is_superadmin() && $target_user->role_id == 1) {
  Notifier::danger("No tienes permisos para ingresar como otro administrador.");
  header("Location: " . XONTROL_URL . "/users/index.php");
  exit();
}

// Actualizar último inicio de sesión
$last_query = "UPDATE users SET user_last_login = NOW() WHERE user_id = :id";
$stmt_last  = $connect->prepare($last_query);
$stmt_last->bindParam(":id", $target_user->user_id);
$stmt_last->execute();

// Guardar el ID del usuario original (administrador) si no está ya impersonando
if (empty($_SESSION["impersonator_id"])) {
  $_SESSION["impersonator_id"] = $_SESSION["user_id"];
}

// Cambiar sesión activa al usuario seleccionado
session_regenerate_id(true);
$_SESSION["user_id"] = $target_user->user_id;

$display_name = $target_user->user_display_name ?: $target_user->user_login;
Notifier::success("Has iniciado sesión como {$display_name}.");

header("Location: " . XONTROL_URL . "/dashboard.php");
exit();
