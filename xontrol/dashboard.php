<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once __DIR__ . "/../includes/core.php";
include_once __DIR__ . "/_components/breadcrumb.php";

check_role_access(["Administrador", "Usuario"]);

$current_period = date("Ym");
$current_year   = date("Y");
$active_regime  = get_current_tax_regime();
$regime_code    = $active_regime ? $active_regime->tax_regime_code : "RMT";
$company_name   = get_option("company_business_name", "Mi Empresa S.A.C.");
$company_ruc    = get_option("company_ruc", "");
$tax_summary    = calculate_period_taxes($current_period);

// -----------------------------------------------------------------------------
// SECCIÓN: CONSULTA DE DATOS PARA GRÁFICO ANUAL (VENTAS VS COMPRAS)
// -----------------------------------------------------------------------------
$sales_by_month     = array_fill(1, 12, 0.0);
$purchases_by_month = array_fill(1, 12, 0.0);

$query = "SELECT
    SUBSTRING(sale_period, 5, 2) AS month_num,
    COALESCE(SUM(CASE WHEN sale_voucher_type = '07' THEN -sale_total_pen ELSE sale_total_pen END), 0) AS total
  FROM sales
  WHERE sale_deleted IS NULL AND sale_status = 1 AND LEFT(sale_period, 4) = :year
  GROUP BY SUBSTRING(sale_period, 5, 2)";
$stmt = $connect->prepare($query);
$stmt->bindParam(":year", $current_year);
$stmt->execute();
foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $row) {
  $m = intval($row->month_num);
  if ($m >= 1 && $m <= 12) {
    $sales_by_month[$m] = round(floatval($row->total), 2);
  }
}

$query = "SELECT
    SUBSTRING(purchase_period, 5, 2) AS month_num,
    COALESCE(SUM(CASE WHEN purchase_voucher_type = '07' THEN -purchase_total_pen ELSE purchase_total_pen END), 0) AS total
  FROM purchases
  WHERE purchase_deleted IS NULL AND purchase_status = 1 AND LEFT(purchase_period, 4) = :year
  GROUP BY SUBSTRING(purchase_period, 5, 2)";
$stmt = $connect->prepare($query);
$stmt->bindParam(":year", $current_year);
$stmt->execute();
foreach ($stmt->fetchAll(PDO::FETCH_OBJ) as $row) {
  $m = intval($row->month_num);
  if ($m >= 1 && $m <= 12) {
    $purchases_by_month[$m] = round(floatval($row->total), 2);
  }
}

// -----------------------------------------------------------------------------
// SECCIÓN: ÚLTIMOS COMPROBANTES REGISTRADOS
// -----------------------------------------------------------------------------
$query = "SELECT s.sale_id, s.sale_issue_date, s.sale_series, s.sale_number, s.sale_voucher_type, s.sale_total_pen, pr.partner_name
  FROM sales s
  LEFT JOIN partners pr ON s.partner_id = pr.partner_id
  WHERE s.sale_deleted IS NULL
  ORDER BY s.sale_issue_date DESC, s.sale_id DESC
  LIMIT 5";
$stmt = $connect->prepare($query);
$stmt->execute();
$recent_sales = $stmt->fetchAll(PDO::FETCH_OBJ);

$query = "SELECT p.purchase_id, p.purchase_issue_date, p.purchase_series, p.purchase_number, p.purchase_voucher_type, p.purchase_total_pen, pr.partner_name
  FROM purchases p
  LEFT JOIN partners pr ON p.partner_id = pr.partner_id
  WHERE p.purchase_deleted IS NULL
  ORDER BY p.purchase_issue_date DESC, p.purchase_id DESC
  LIMIT 5";
$stmt = $connect->prepare($query);
$stmt->execute();
$recent_purchases = $stmt->fetchAll(PDO::FETCH_OBJ);

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Dashboard - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php breadcrumb("Dashboard Contable"); ?>

<div class="bg-body p-3 rounded mb-3 d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2">
  <div>
    <div class="d-flex align-items-center gap-2">
      <span class="badge bg-primary"><?= $regime_code ?></span>
      <span class="fw-bold text-body"><?= $company_name ?></span>
      <?php if ($company_ruc !== ""): ?>
        <span class="small text-body-secondary">RUC <?= $company_ruc ?></span>
      <?php endif; ?>
    </div>
    <div class="small text-body-secondary mt-1">
      <?= $active_regime ? $active_regime->tax_regime_name : "Régimen MYPE Tributario" ?> · Periodo actual: <?= format_period_label($current_period) ?>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= XONTROL_URL ?>/sales/new.php" class="btn btn-sm btn-primary text-uppercase fw-bold text-nowrap">
      <i class="bi bi-plus-lg me-1"></i>
      Nueva Venta
    </a>
    <a href="<?= XONTROL_URL ?>/purchases/new.php" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
      <i class="bi bi-plus-lg me-1"></i>
      Nueva Compra
    </a>
    <a href="<?= XONTROL_URL ?>/taxes/index.php" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap">
      <i class="bi bi-calculator me-1"></i>
      Liquidar Mes
    </a>
    <?php if (is_superadmin()): ?>
      <a href="<?= XONTROL_URL ?>/settings/tax.php" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap">
        <i class="bi bi-gear me-1"></i>
        Cambiar Régimen
      </a>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($tax_summary["alerts"])): ?>
  <?php foreach ($tax_summary["alerts"] as $alert_msg): ?>
    <div class="alert alert-warning mb-3" role="alert">
      <i class="bi bi-exclamation-triangle me-2"></i>
      <?= $alert_msg ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">Ventas del Mes</div>
        <div class="fs-3 fw-bold text-body mt-1"><?= format_money($tax_summary["sales_total"]) ?></div>
        <div class="small text-body-secondary"><?= $tax_summary["sales_count"] ?> comprobantes · Base <?= format_money($tax_summary["sales_base"]) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">Compras del Mes</div>
        <div class="fs-3 fw-bold text-body mt-1"><?= format_money($tax_summary["purchases_total"]) ?></div>
        <div class="small text-body-secondary"><?= $tax_summary["purchases_count"] ?> comprobantes · IGV <?= format_money($tax_summary["purchases_igv"]) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">
          <?= $regime_code === "NRUS" ? "Cuota NRUS Estimada" : "IGV Resultante" ?>
        </div>
        <div class="fs-3 fw-bold text-warning mt-1">
          <?= $regime_code === "NRUS" ? format_money($tax_summary["renta_payable"]) : format_money($tax_summary["igv_payable"]) ?>
        </div>
        <div class="small text-body-secondary">
          <?php if ($regime_code === "NRUS"): ?>
            Categoría <?= $tax_summary["nrus_category"] ?>
          <?php else: ?>
            Saldo a favor sig. mes: <?= format_money($tax_summary["next_igv_credit"]) ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">Total Impuesto Mes</div>
        <div class="fs-3 fw-bold text-primary mt-1"><?= format_money($tax_summary["total_tax"]) ?></div>
        <div class="small text-body-secondary">
          <?php if ($regime_code === "NRUS"): ?>
            Pago único mensual
          <?php else: ?>
            Renta (<?= number_format($tax_summary["renta_rate"], 2) ?>%): <?= format_money($tax_summary["renta_payable"]) ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-8">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">
          <i class="bi bi-bar-chart me-2"></i>
          Ventas vs Compras Mensuales (<?= $current_year ?>)
        </h5>
      </div>
      <div class="card-body">
        <div style="height: 280px;">
          <canvas id="chartjs-dashboard-accounting"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card h-100">
      <div class="card-header">
        <h5 class="card-title mb-0">
          <i class="bi bi-shield-check me-2"></i>
          Resumen Anual <?= $current_year ?>
        </h5>
      </div>
      <div class="card-body">
        <div class="mb-3">
          <div class="small text-body-secondary">Ingresos Netos Acumulados</div>
          <div class="fs-4 fw-bold text-body"><?= format_money($tax_summary["annual_net_sales"]) ?></div>
        </div>

        <ul class="list-group list-group-flush small">
          <li class="list-group-item d-flex justify-content-between px-0">
            <span class="text-body-secondary">UIT Configurada:</span>
            <span class="fw-bold"><?= format_money($tax_summary["uit_value"]) ?></span>
          </li>
          <li class="list-group-item d-flex justify-content-between px-0">
            <span class="text-body-secondary">Tasa Renta Aplicada:</span>
            <span class="fw-bold">
              <?= $regime_code === "NRUS" ? "Cuota Fija" : number_format($tax_summary["renta_rate"], 2) . "%" ?>
            </span>
          </li>
          <li class="list-group-item d-flex justify-content-between px-0">
            <span class="text-body-secondary">DJ Anual:</span>
            <span class="fw-bold">
              <?= ($active_regime && intval($active_regime->tax_regime_requires_annual_dj) === 1) ? "Obligatoria" : "No aplica" ?>
            </span>
          </li>
        </ul>

        <?php if ($active_regime && !empty($active_regime->tax_regime_required_books)): ?>
          <div class="mt-3 p-2 bg-body-tertiary rounded small">
            <div class="fw-bold mb-1">Libros Obligatorios (<?= $regime_code ?>)</div>
            <div class="text-body-secondary"><?= $active_regime->tax_regime_required_books ?></div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Últimas Ventas</h5>
        <a href="<?= XONTROL_URL ?>/sales/index.php" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
          <i class="bi bi-arrow-right me-1"></i>
          Ver Todas
        </a>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle table-sm m-0">
            <thead>
              <tr>
                <th class="text-uppercase fw-bold text-nowrap">Fecha</th>
                <th class="text-uppercase fw-bold text-nowrap">Comprobante</th>
                <th class="text-uppercase fw-bold text-nowrap">Cliente</th>
                <th class="text-end text-uppercase fw-bold text-nowrap">Total (PEN)</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recent_sales)): ?>
                <tr>
                  <td colspan="4" class="text-center py-3 text-body-secondary">Sin ventas registradas.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($recent_sales as $rs): ?>
                  <tr>
                    <td class="text-nowrap"><?= date("d/m/Y", strtotime($rs->sale_issue_date)) ?></td>
                    <td class="text-nowrap fw-bold"><?= $rs->sale_series ?>-<?= $rs->sale_number ?></td>
                    <td><?= $rs->partner_name ?: "Clientes Varios" ?></td>
                    <td class="text-end text-nowrap fw-bold"><?= format_money($rs->sale_total_pen) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0">Últimas Compras</h5>
        <a href="<?= XONTROL_URL ?>/purchases/index.php" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
          <i class="bi bi-arrow-right me-1"></i>
          Ver Todas
        </a>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover align-middle table-sm m-0">
            <thead>
              <tr>
                <th class="text-uppercase fw-bold text-nowrap">Fecha</th>
                <th class="text-uppercase fw-bold text-nowrap">Comprobante</th>
                <th class="text-uppercase fw-bold text-nowrap">Proveedor</th>
                <th class="text-end text-uppercase fw-bold text-nowrap">Total (PEN)</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recent_purchases)): ?>
                <tr>
                  <td colspan="4" class="text-center py-3 text-body-secondary">Sin compras registradas.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($recent_purchases as $rp): ?>
                  <tr>
                    <td class="text-nowrap"><?= date("d/m/Y", strtotime($rp->purchase_issue_date)) ?></td>
                    <td class="text-nowrap fw-bold"><?= $rp->purchase_series ?>-<?= $rp->purchase_number ?></td>
                    <td><?= $rp->partner_name ?: "Sin proveedor" ?></td>
                    <td class="text-end text-nowrap fw-bold"><?= format_money($rp->purchase_total_pen) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<?php script_start(); ?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/chartjs/chartjs.js"></script>
<script>
  window.DASHBOARD_CHARTS = {
    salesMonthly: <?= json_encode(array_values($sales_by_month)) ?>,
    purchasesMonthly: <?= json_encode(array_values($purchases_by_month)) ?>,
  };
</script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/dashboard.js"></script>
<?php script_end(); ?>

<?php render_partial("xontrol/footer"); ?>
