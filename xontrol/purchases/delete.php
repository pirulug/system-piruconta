<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";

check_role_access(["Administrador", "Usuario"]);

if (!csrf_verify()) {
  Notifier::danger("Token de seguridad inválido. Intenta nuevamente.");
  header("Location: " . XONTROL_URL . "/purchases/index.php");
  exit();
}

$raw_id      = $_GET["id"] ?? $_POST["id"] ?? "";
$purchase_id = decrypt_id($raw_id);

if ($purchase_id === false || empty($purchase_id)) {
  Notifier::danger("Identificador de compra inválido.");
  header("Location: " . XONTROL_URL . "/purchases/index.php");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: ELIMINACIÓN LÓGICA (SOFT-DELETE)
// -----------------------------------------------------------------------------
$query = "UPDATE purchases SET purchase_deleted = NOW(), purchase_status = 0 WHERE purchase_id = :id AND purchase_deleted IS NULL";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $purchase_id);
$stmt->execute();

if ($stmt->rowCount() > 0) {
  Notifier::success("Compra eliminada exitosamente.");
} else {
  Notifier::warning("La compra ya había sido eliminada o no existe.");
}

header("Location: " . XONTROL_URL . "/purchases/index.php");
exit();
