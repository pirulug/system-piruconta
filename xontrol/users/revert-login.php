<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y VALIDACIÓN DE IMPERSONACIÓN
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";

if (empty($_SESSION["impersonator_id"])) {
  header("Location: " . XONTROL_URL . "/dashboard.php");
  exit();
}

if (!csrf_verify()) {
  Notifier::danger("Token de seguridad inválido. Intenta nuevamente.");
  header("Location: " . XONTROL_URL . "/dashboard.php");
  exit();
}

$impersonator_id = $_SESSION["impersonator_id"];

// -----------------------------------------------------------------------------
// SECCIÓN: RESTAURACIÓN DE LA SESIÓN ORIGINAL
// -----------------------------------------------------------------------------
$query = "SELECT * FROM users WHERE user_id = :id AND user_deleted IS NULL LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $impersonator_id);
$stmt->execute();
$admin_user = $stmt->fetch(PDO::FETCH_OBJ);

if ($admin_user && $admin_user->user_status == 1) {
  session_regenerate_id(true);
  $_SESSION["user_id"] = $admin_user->user_id;
  unset($_SESSION["impersonator_id"]);

  $display_name = $admin_user->user_display_name ?: $admin_user->user_login;
  Notifier::success("Has regresado a tu cuenta de {$display_name}.");
} else {
  unset($_SESSION["impersonator_id"]);
  Notifier::danger("No se pudo restaurar la sesión original.");
}

header("Location: " . XONTROL_URL . "/users/index.php");
exit();
