<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";

check_role_access(["Administrador", "Usuario"]);

if (!csrf_verify()) {
  Notifier::danger("Token de seguridad inválido. Intenta nuevamente.");
  header("Location: " . XONTROL_URL . "/sales/index.php");
  exit();
}

$raw_id  = $_GET["id"] ?? $_POST["id"] ?? "";
$sale_id = decrypt_id($raw_id);

if ($sale_id === false || empty($sale_id)) {
  Notifier::danger("Identificador de venta inválido.");
  header("Location: " . XONTROL_URL . "/sales/index.php");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: ELIMINACIÓN LÓGICA (SOFT-DELETE)
// -----------------------------------------------------------------------------
$query = "UPDATE sales SET sale_deleted = NOW(), sale_status = 0 WHERE sale_id = :id AND sale_deleted IS NULL";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $sale_id);
$stmt->execute();

if ($stmt->rowCount() > 0) {
  Notifier::success("Venta eliminada exitosamente.");
} else {
  Notifier::warning("La venta ya había sido eliminada o no existe.");
}

header("Location: " . XONTROL_URL . "/sales/index.php");
exit();
