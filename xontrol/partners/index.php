<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";
include_once dirname(__DIR__) . "/_components/pagination.php";

check_role_access(["Administrador", "Usuario"]);

$doc_types = get_sunat_doc_types();

// -----------------------------------------------------------------------------
// SECCIÓN: PARÁMETROS DE BÚSQUEDA Y FILTRADO
// -----------------------------------------------------------------------------
$search        = clean_input($_GET["search"] ?? "");
$filter_type   = isset($_GET["type"]) && $_GET["type"] !== "" ? clean_input($_GET["type"]) : null;
$filter_status = isset($_GET["status"]) && $_GET["status"] !== "" ? clean_input($_GET["status"]) : null;

$where_clauses = ["partner_deleted IS NULL"];
$params        = [];

if ($search !== "") {
  $where_clauses[]   = "(partner_doc_number LIKE :search OR partner_name LIKE :search OR partner_trade_name LIKE :search OR partner_email LIKE :search)";
  $params[":search"] = "%" . $search . "%";
}

if ($filter_type !== null) {
  $where_clauses[] = "partner_type = :type";
  $params[":type"] = $filter_type;
}

if ($filter_status !== null) {
  $where_clauses[]   = "partner_status = :status";
  $params[":status"] = $filter_status;
}

$where_sql = implode(" AND ", $where_clauses);

// -----------------------------------------------------------------------------
// SECCIÓN: PAGINACIÓN Y CONSULTA DE DATOS
// -----------------------------------------------------------------------------
$query = "SELECT COUNT(*) AS total FROM partners WHERE " . $where_sql;
$stmt  = $connect->prepare($query);
foreach ($params as $key => $val) {
  $stmt->bindValue($key, $val);
}
$stmt->execute();
$total_records = $stmt->fetch(PDO::FETCH_OBJ)->total ?? 0;

$per_page     = 15;
$current_page = max(1, intval($_GET["page"] ?? 1));
$total_pages  = max(1, ceil($total_records / $per_page));

if ($current_page > $total_pages) {
  $current_page = $total_pages;
}

$offset = ($current_page - 1) * $per_page;

$query = "SELECT * FROM partners
  WHERE " . $where_sql . "
  ORDER BY partner_id DESC
  LIMIT :limit OFFSET :offset";
$stmt = $connect->prepare($query);
foreach ($params as $key => $val) {
  $stmt->bindValue($key, $val);
}
$stmt->bindValue(":limit", $per_page, PDO::PARAM_INT);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$stmt->execute();
$partners = $stmt->fetchAll(PDO::FETCH_OBJ);

$has_filters = ($search !== "" || $filter_type !== null || $filter_status !== null);

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Clientes y Proveedores - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/sweetalert2/sweetalert2.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php
breadcrumb("Clientes y Proveedores", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Terceros",
  "Lista"
]);
?>

<div class="bg-body p-3 rounded mb-3 text-end">
  <a href="<?= XONTROL_URL ?>/partners/new.php" class="btn btn-primary text-uppercase fw-bold text-nowrap">
    <i class="bi bi-plus-lg me-1"></i>
    <span>Nuevo Tercero</span>
  </a>
  <hr class="my-2">

  <form method="GET" autocomplete="off">
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
      <select name="type" class="form-select w-auto" aria-label="Tipo de tercero">
        <option value="">Todos los tipos</option>
        <option value="customer" <?= $filter_type === "customer" ? "selected" : "" ?>>Solo Clientes</option>
        <option value="supplier" <?= $filter_type === "supplier" ? "selected" : "" ?>>Solo Proveedores</option>
        <option value="both" <?= $filter_type === "both" ? "selected" : "" ?>>Cliente / Proveedor</option>
      </select>

      <select name="status" class="form-select w-auto" aria-label="Todos los estados">
        <option value="">Todos los estados</option>
        <option value="1" <?= $filter_status === "1" ? "selected" : "" ?>>Activos</option>
        <option value="0" <?= $filter_status === "0" ? "selected" : "" ?>>Inactivos</option>
      </select>

      <div class="input-group w-auto flex-grow-1" style="max-width: 450px;">
        <input type="text" name="search" class="form-control" placeholder="Buscar por RUC, DNI o razón social..." value="<?= $search ?>">
        <?php if ($has_filters): ?>
          <a href="<?= XONTROL_URL ?>/partners/index.php" class="btn btn-outline-secondary px-3 text-uppercase small fw-bold text-nowrap">
            <i class="bi bi-x-lg me-1"></i>
            Limpiar
          </a>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary px-3 text-uppercase small fw-bold text-nowrap">
          <i class="bi bi-search me-1"></i>
          Filtrar
        </button>
      </div>
    </div>
  </form>
</div>

<div class="bg-body p-3 rounded mb-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle table-sm m-0">
      <thead>
        <tr>
          <th class="ps-2 text-uppercase fw-bold text-nowrap">Documento</th>
          <th class="text-uppercase fw-bold text-nowrap">Razón Social / Nombre</th>
          <th class="text-uppercase fw-bold text-nowrap">Tipo</th>
          <th class="text-uppercase fw-bold text-nowrap">Contacto</th>
          <th class="text-uppercase fw-bold text-nowrap">Estado</th>
          <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($partners)): ?>
          <tr>
            <td colspan="6" class="text-center py-4 text-body-secondary">
              <i class="bi bi-people fs-3 d-block mb-2"></i>
              No se encontraron clientes o proveedores registrados.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($partners as $partner): ?>
            <?php
            $doc_label = $doc_types[$partner->partner_doc_type] ?? $partner->partner_doc_type;
            $type_badge = "bg-primary-subtle text-primary";
            $type_text  = "Cliente / Proveedor";
            if ($partner->partner_type === "customer") {
              $type_badge = "bg-info-subtle text-info";
              $type_text  = "Cliente";
            } elseif ($partner->partner_type === "supplier") {
              $type_badge = "bg-warning-subtle text-warning";
              $type_text  = "Proveedor";
            }
            ?>
            <tr>
              <td class="ps-2 text-nowrap">
                <div class="fw-bold text-body"><?= $partner->partner_doc_number ?></div>
                <div class="small text-body-secondary"><?= $doc_label ?></div>
              </td>
              <td>
                <div class="fw-bold text-body"><?= $partner->partner_name ?></div>
                <?php if (!empty($partner->partner_trade_name)): ?>
                  <div class="small text-body-secondary"><?= $partner->partner_trade_name ?></div>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= $type_badge ?>"><?= $type_text ?></span>
              </td>
              <td>
                <div class="small text-body"><?= $partner->partner_email ?: "-" ?></div>
                <div class="small text-body-secondary"><?= $partner->partner_phone ?: "" ?></div>
              </td>
              <td>
                <?php if (intval($partner->partner_status) === 1): ?>
                  <span class="badge bg-success">Activo</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Inactivo</span>
                <?php endif; ?>
              </td>
              <td class="text-end pe-3 text-nowrap">
                <div class="d-flex justify-content-end gap-1">
                  <a class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap" href="<?= XONTROL_URL ?>/partners/edit.php?id=<?= encrypt_id($partner->partner_id) ?>">
                    <i class="bi bi-pencil me-1"></i>
                    Editar
                  </a>
                  <a
                    class="btn btn-sm btn-outline-danger text-uppercase fw-bold text-nowrap"
                    href="<?= XONTROL_URL ?>/partners/delete.php?id=<?= encrypt_id($partner->partner_id) ?>&csrf_token=<?= csrf_token() ?>"
                    sa-title="¿Eliminar registro?"
                    sa-text="El tercero se desactivará del listado."
                    sa-icon="warning"
                    sa-confirm-btn-text="Sí, eliminar"
                  >
                    <i class="bi bi-trash me-1"></i>
                    Eliminar
                  </a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php pagination($current_page, $total_pages, $total_records, $per_page, "terceros"); ?>

<?php script_start(); ?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/sweetalert2/sweetalert2.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/PiruSA.js"></script>
<?php script_end(); ?>

<?php render_partial("xontrol/footer"); ?>
