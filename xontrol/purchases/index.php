<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";
include_once dirname(__DIR__) . "/_components/pagination.php";

check_role_access(["Administrador", "Usuario"]);

$voucher_types = get_sunat_voucher_types("purchase");
$currencies    = get_sunat_currencies();

// -----------------------------------------------------------------------------
// SECCIÓN: PARÁMETROS DE BÚSQUEDA Y FILTRADO
// -----------------------------------------------------------------------------
$search          = clean_input($_GET["search"] ?? "");
$filter_period   = isset($_GET["period"]) ? clean_input($_GET["period"]) : date("Ym");
$filter_voucher  = isset($_GET["voucher_type"]) && $_GET["voucher_type"] !== "" ? clean_input($_GET["voucher_type"]) : null;
$filter_currency = isset($_GET["currency"]) && $_GET["currency"] !== "" ? clean_input($_GET["currency"]) : null;
$filter_status   = isset($_GET["status"]) && $_GET["status"] !== "" ? clean_input($_GET["status"]) : null;

$where_clauses = ["p.purchase_deleted IS NULL"];
$params        = [];

if ($filter_period !== "" && $filter_period !== "all") {
  $where_clauses[]   = "p.purchase_period = :period";
  $params[":period"] = $filter_period;
}

if ($search !== "") {
  $where_clauses[]   = "(p.purchase_series LIKE :search OR p.purchase_number LIKE :search OR pr.partner_name LIKE :search OR pr.partner_doc_number LIKE :search)";
  $params[":search"] = "%" . $search . "%";
}

if ($filter_voucher !== null) {
  $where_clauses[]         = "p.purchase_voucher_type = :voucher_type";
  $params[":voucher_type"] = $filter_voucher;
}

if ($filter_currency !== null) {
  $where_clauses[]     = "p.purchase_currency = :currency";
  $params[":currency"] = $filter_currency;
}

if ($filter_status !== null) {
  $where_clauses[]   = "p.purchase_status = :status";
  $params[":status"] = $filter_status;
}

$where_sql = implode(" AND ", $where_clauses);

// -----------------------------------------------------------------------------
// SECCIÓN: RESUMEN Y PAGINACIÓN
// -----------------------------------------------------------------------------
$query = "SELECT
    COUNT(*) AS total,
    COALESCE(SUM(CASE WHEN p.purchase_status = 1 THEN (CASE WHEN p.purchase_voucher_type = '07' THEN -(p.purchase_subtotal_pen + p.purchase_exonerated_pen) ELSE (p.purchase_subtotal_pen + p.purchase_exonerated_pen) END) ELSE 0 END), 0) AS sum_base_pen,
    COALESCE(SUM(CASE WHEN p.purchase_status = 1 THEN (CASE WHEN p.purchase_voucher_type = '07' THEN -p.purchase_igv_pen ELSE p.purchase_igv_pen END) ELSE 0 END), 0) AS sum_igv_pen,
    COALESCE(SUM(CASE WHEN p.purchase_status = 1 THEN (CASE WHEN p.purchase_voucher_type = '07' THEN -p.purchase_total_pen ELSE p.purchase_total_pen END) ELSE 0 END), 0) AS sum_total_pen
  FROM purchases p
  LEFT JOIN partners pr ON p.partner_id = pr.partner_id
  WHERE " . $where_sql;
$stmt = $connect->prepare($query);
foreach ($params as $key => $val) {
  $stmt->bindValue($key, $val);
}
$stmt->execute();
$summary = $stmt->fetch(PDO::FETCH_OBJ);

$total_records = intval($summary->total ?? 0);
$per_page      = 15;
$current_page  = max(1, intval($_GET["page"] ?? 1));
$total_pages   = max(1, ceil($total_records / $per_page));

if ($current_page > $total_pages) {
  $current_page = $total_pages;
}

$offset = ($current_page - 1) * $per_page;

$query = "SELECT p.*, pr.partner_doc_type, pr.partner_doc_number, pr.partner_name
  FROM purchases p
  LEFT JOIN partners pr ON p.partner_id = pr.partner_id
  WHERE " . $where_sql . "
  ORDER BY p.purchase_issue_date DESC, p.purchase_id DESC
  LIMIT :limit OFFSET :offset";
$stmt = $connect->prepare($query);
foreach ($params as $key => $val) {
  $stmt->bindValue($key, $val);
}
$stmt->bindValue(":limit", $per_page, PDO::PARAM_INT);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$stmt->execute();
$purchases = $stmt->fetchAll(PDO::FETCH_OBJ);

// Periodos disponibles para el filtro
$query = "SELECT DISTINCT purchase_period FROM purchases WHERE purchase_deleted IS NULL ORDER BY purchase_period DESC";
$stmt  = $connect->prepare($query);
$stmt->execute();
$db_periods = $stmt->fetchAll(PDO::FETCH_OBJ);

$period_options = [date("Ym")];
foreach ($db_periods as $dp) {
  if (!in_array($dp->purchase_period, $period_options, true)) {
    $period_options[] = $dp->purchase_period;
  }
}
rsort($period_options);

$has_filters    = ($search !== "" || $filter_voucher !== null || $filter_currency !== null || $filter_status !== null || $filter_period !== date("Ym"));
$export_period  = ($filter_period !== "" && $filter_period !== "all") ? $filter_period : date("Ym");

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Registro de Compras - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/sweetalert2/sweetalert2.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php
breadcrumb("Registro de Compras", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Compras",
  "Listado"
]);
?>

<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">Base Imponible + No Gravado (PEN)</div>
        <div class="fs-4 fw-bold text-body mt-1"><?= format_money($summary->sum_base_pen ?? 0) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">IGV Crédito Fiscal (PEN)</div>
        <div class="fs-4 fw-bold text-success mt-1"><?= format_money($summary->sum_igv_pen ?? 0) ?></div>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">Total Compras (PEN)</div>
        <div class="fs-4 fw-bold text-primary mt-1"><?= format_money($summary->sum_total_pen ?? 0) ?></div>
      </div>
    </div>
  </div>
</div>

<div class="bg-body p-3 rounded mb-3 text-end">
  <div class="d-flex flex-wrap justify-content-end gap-2">
    <a href="<?= XONTROL_URL ?>/taxes/export.php?book=purchases&format=xlsx&period=<?= $export_period ?>" class="btn btn-outline-success text-uppercase fw-bold text-nowrap">
      <i class="bi bi-file-earmark-excel me-1"></i>
      <span>Excel</span>
    </a>
    <a href="<?= XONTROL_URL ?>/taxes/export.php?book=purchases&format=sire&period=<?= $export_period ?>" class="btn btn-outline-secondary text-uppercase fw-bold text-nowrap">
      <i class="bi bi-filetype-txt me-1"></i>
      <span>SIRE / PLE</span>
    </a>
    <a href="<?= XONTROL_URL ?>/purchases/new.php" class="btn btn-primary text-uppercase fw-bold text-nowrap">
      <i class="bi bi-plus-lg me-1"></i>
      <span>Nueva Compra</span>
    </a>
  </div>
  <hr class="my-2">

  <form method="GET" autocomplete="off">
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
      <select name="period" class="form-select w-auto" aria-label="Periodo">
        <option value="all" <?= $filter_period === "all" ? "selected" : "" ?>>Todos los periodos</option>
        <?php foreach ($period_options as $p_code): ?>
          <option value="<?= $p_code ?>" <?= $filter_period === $p_code ? "selected" : "" ?>>
            <?= format_period_label($p_code) ?> (<?= $p_code ?>)
          </option>
        <?php endforeach; ?>
      </select>

      <select name="voucher_type" class="form-select w-auto" aria-label="Tipo de comprobante">
        <option value="">Todos los comprobantes</option>
        <?php foreach ($voucher_types as $code => $label): ?>
          <option value="<?= $code ?>" <?= $filter_voucher === $code ? "selected" : "" ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>

      <select name="currency" class="form-select w-auto" aria-label="Moneda">
        <option value="">Todas las monedas</option>
        <?php foreach ($currencies as $code => $label): ?>
          <option value="<?= $code ?>" <?= $filter_currency === $code ? "selected" : "" ?>><?= $code ?></option>
        <?php endforeach; ?>
      </select>

      <select name="status" class="form-select w-auto" aria-label="Estado">
        <option value="">Todos los estados</option>
        <option value="1" <?= $filter_status === "1" ? "selected" : "" ?>>Válidos</option>
        <option value="0" <?= $filter_status === "0" ? "selected" : "" ?>>Anulados</option>
      </select>

      <div class="input-group w-auto flex-grow-1" style="max-width: 420px;">
        <input type="text" name="search" class="form-control" placeholder="Serie, número, RUC o proveedor..." value="<?= $search ?>">
        <?php if ($has_filters): ?>
          <a href="<?= XONTROL_URL ?>/purchases/index.php" class="btn btn-outline-secondary px-3 text-uppercase small fw-bold text-nowrap">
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
          <th class="ps-2 text-uppercase fw-bold text-nowrap">Fecha / Periodo</th>
          <th class="text-uppercase fw-bold text-nowrap">Comprobante</th>
          <th class="text-uppercase fw-bold text-nowrap">Proveedor</th>
          <th class="text-end text-uppercase fw-bold text-nowrap">Base (PEN)</th>
          <th class="text-end text-uppercase fw-bold text-nowrap">IGV (PEN)</th>
          <th class="text-end text-uppercase fw-bold text-nowrap">Total</th>
          <th class="text-uppercase fw-bold text-nowrap">Adjuntos</th>
          <th class="text-uppercase fw-bold text-nowrap">Estado</th>
          <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($purchases)): ?>
          <tr>
            <td colspan="9" class="text-center py-4 text-body-secondary">
              <i class="bi bi-bag-x fs-3 d-block mb-2"></i>
              No se encontraron compras registradas para los filtros seleccionados.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($purchases as $item): ?>
            <?php
            $base_pen = floatval($item->purchase_subtotal_pen) + floatval($item->purchase_exonerated_pen);
            $is_nc    = $item->purchase_voucher_type === "07";
            ?>
            <tr>
              <td class="ps-2 text-nowrap">
                <div class="fw-bold text-body"><?= date("d/m/Y", strtotime($item->purchase_issue_date)) ?></div>
                <div class="small text-body-secondary"><?= $item->purchase_period ?></div>
              </td>
              <td class="text-nowrap">
                <div class="fw-bold text-body">
                  <?= $item->purchase_series ?>-<?= $item->purchase_number ?>
                </div>
                <div class="small text-body-secondary">
                  Tipo <?= $item->purchase_voucher_type ?>
                  <?php if ($is_nc): ?>
                    <span class="badge bg-warning-subtle text-warning ms-1">NC</span>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <div class="fw-bold text-body"><?= $item->partner_name ?: "Sin proveedor" ?></div>
                <div class="small text-body-secondary"><?= $item->partner_doc_number ?: "-" ?></div>
              </td>
              <td class="text-end text-nowrap"><?= format_money($base_pen) ?></td>
              <td class="text-end text-nowrap"><?= format_money($item->purchase_igv_pen) ?></td>
              <td class="text-end text-nowrap">
                <div class="fw-bold text-body"><?= format_money($item->purchase_total_pen) ?></div>
                <?php if ($item->purchase_currency === "USD"): ?>
                  <div class="small text-body-secondary">
                    <?= format_money($item->purchase_total, "USD") ?> (TC <?= number_format(floatval($item->purchase_exchange_rate), 3) ?>)
                  </div>
                <?php endif; ?>
              </td>
              <td class="text-nowrap">
                <?php if (!empty($item->purchase_pdf_file)): ?>
                  <a href="<?= APP_URL ?>/storage/uploads/purchases/<?= $item->purchase_pdf_file ?>" target="_blank" class="badge bg-danger-subtle text-danger text-decoration-none me-1">
                    <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                  </a>
                <?php endif; ?>
                <?php if (!empty($item->purchase_xml_file)): ?>
                  <a href="<?= APP_URL ?>/storage/uploads/purchases/<?= $item->purchase_xml_file ?>" target="_blank" class="badge bg-info-subtle text-info text-decoration-none me-1">
                    <i class="bi bi-filetype-xml me-1"></i>XML
                  </a>
                <?php endif; ?>
                <?php if (!empty($item->purchase_cdr_file)): ?>
                  <a href="<?= APP_URL ?>/storage/uploads/purchases/<?= $item->purchase_cdr_file ?>" target="_blank" class="badge bg-success-subtle text-success text-decoration-none">
                    <i class="bi bi-patch-check me-1"></i>CDR
                  </a>
                <?php endif; ?>
                <?php if (empty($item->purchase_pdf_file) && empty($item->purchase_xml_file) && empty($item->purchase_cdr_file)): ?>
                  <span class="small text-body-secondary">-</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (intval($item->purchase_status) === 1): ?>
                  <span class="badge bg-success">Válido</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Anulado</span>
                <?php endif; ?>
              </td>
              <td class="text-end pe-3 text-nowrap">
                <div class="d-flex justify-content-end gap-1">
                  <a class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap" href="<?= XONTROL_URL ?>/purchases/edit.php?id=<?= encrypt_id($item->purchase_id) ?>">
                    <i class="bi bi-pencil me-1"></i>
                    Editar
                  </a>
                  <a
                    class="btn btn-sm btn-outline-danger text-uppercase fw-bold text-nowrap"
                    href="<?= XONTROL_URL ?>/purchases/delete.php?id=<?= encrypt_id($item->purchase_id) ?>&csrf_token=<?= csrf_token() ?>"
                    sa-title="¿Eliminar compra?"
                    sa-text="El comprobante será removido del Registro de Compras."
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

<?php pagination($current_page, $total_pages, $total_records, $per_page, "compras"); ?>

<?php script_start(); ?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/sweetalert2/sweetalert2.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/PiruSA.js"></script>
<?php script_end(); ?>

<?php render_partial("xontrol/footer"); ?>
