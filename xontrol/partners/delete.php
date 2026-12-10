<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";

check_role_access(["Administrador", "Usuario"]);

if (!csrf_verify()) {
  Notifier::danger("Token de seguridad inválido. Intenta nuevamente.");
  header("Location: " . XONTROL_URL . "/partners/index.php");
  exit();
}

$raw_id     = $_GET["id"] ?? $_POST["id"] ?? "";
$partner_id = decrypt_id($raw_id);

if ($partner_id === false || empty($partner_id)) {
  Notifier::danger("Identificador de registro inválido.");
  header("Location: " . XONTROL_URL . "/partners/index.php");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: ELIMINACIÓN LÓGICA (SOFT-DELETE)
// -----------------------------------------------------------------------------
$query = "UPDATE partners SET partner_deleted = NOW(), partner_status = 0 WHERE partner_id = :id AND partner_deleted IS NULL";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $partner_id);
$stmt->execute();

if ($stmt->rowCount() > 0) {
  Notifier::success("Tercero eliminado exitosamente.");
} else {
  Notifier::warning("El registro ya había sido eliminado o no existe.");
}

header("Location: " . XONTROL_URL . "/partners/index.php");
exit();
