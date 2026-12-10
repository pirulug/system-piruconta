<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["Administrador", "Usuario"]);

$regimes        = get_tax_regimes();
$active_regime  = get_current_tax_regime();
$default_regime = $active_regime ? $active_regime->tax_regime_code : "RMT";

$period_code = clean_input($_GET["period"] ?? date("Ym"));
if (!preg_match("/^[0-9]{6}$/", $period_code)) {
  $period_code = date("Ym");
}

$selected_regime = strtoupper(clean_input($_GET["regime"] ?? $default_regime));

// Buscar si el periodo ya tiene registro guardado en tax_periods
$query = "SELECT * FROM tax_periods WHERE tax_period_code = :code LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":code", $period_code);
$stmt->execute();
$saved_period = $stmt->fetch(PDO::FETCH_OBJ);

$custom_prev_credit = $saved_period ? floatval($saved_period->tax_period_prev_igv_credit) : null;
$calc               = calculate_period_taxes($period_code, $selected_regime, $custom_prev_credit);

// -----------------------------------------------------------------------------
// SECCIÓN: GUARDADO DE LIQUIDACIÓN / DECLARACIÓN MENSUAL
// -----------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/taxes/index.php?period=" . $period_code);
    exit();
  }

  $post_period     = clean_input($_POST["tax_period_code"] ?? $period_code);
  $post_regime     = strtoupper(clean_input($_POST["tax_period_regime"] ?? $default_regime));
  $post_prev_igv   = clean_input($_POST["tax_period_prev_igv_credit"] ?? "0.00");
  $post_status     = clean_input($_POST["tax_period_status"] ?? "open");
  $post_order_num  = clean_input($_POST["tax_period_order_number"] ?? "");
  $post_notes      = clean_textarea($_POST["tax_period_notes"] ?? "");

  if (!in_array($post_status, ["open", "declared", "paid"], true)) {
    $post_status = "open";
  }

  $recalc = calculate_period_taxes($post_period, $post_regime, floatval($post_prev_igv));

  $query = "INSERT INTO tax_periods (
      tax_period_code,
      tax_period_regime,
      tax_period_uit_value,
      tax_period_sales_base,
      tax_period_sales_igv,
      tax_period_purchases_base,
      tax_period_purchases_igv,
      tax_period_prev_igv_credit,
      tax_period_igv_payable,
      tax_period_next_igv_credit,
      tax_period_renta_rate,
      tax_period_renta_payable,
      tax_period_nrus_category,
      tax_period_total_tax,
      tax_period_status,
      tax_period_order_number,
      tax_period_notes
    ) VALUES (
      :code,
      :regime,
      :uit_value,
      :sales_base,
      :sales_igv,
      :purchases_base,
      :purchases_igv,
      :prev_igv,
      :igv_payable,
      :next_igv,
      :renta_rate,
      :renta_payable,
      :nrus_cat,
      :total_tax,
      :status,
      :order_num,
      :notes
    ) ON DUPLICATE KEY UPDATE
      tax_period_regime = VALUES(tax_period_regime),
      tax_period_uit_value = VALUES(tax_period_uit_value),
      tax_period_sales_base = VALUES(tax_period_sales_base),
      tax_period_sales_igv = VALUES(tax_period_sales_igv),
      tax_period_purchases_base = VALUES(tax_period_purchases_base),
      tax_period_purchases_igv = VALUES(tax_period_purchases_igv),
      tax_period_prev_igv_credit = VALUES(tax_period_prev_igv_credit),
      tax_period_igv_payable = VALUES(tax_period_igv_payable),
      tax_period_next_igv_credit = VALUES(tax_period_next_igv_credit),
      tax_period_renta_rate = VALUES(tax_period_renta_rate),
      tax_period_renta_payable = VALUES(tax_period_renta_payable),
      tax_period_nrus_category = VALUES(tax_period_nrus_category),
      tax_period_total_tax = VALUES(tax_period_total_tax),
      tax_period_status = VALUES(tax_period_status),
      tax_period_order_number = VALUES(tax_period_order_number),
      tax_period_notes = VALUES(tax_period_notes)";
  $stmt = $connect->prepare($query);
  $stmt->bindParam(":code", $post_period);
  $stmt->bindParam(":regime", $recalc["regime_code"]);
  $stmt->bindParam(":uit_value", $recalc["uit_value"]);
  $stmt->bindParam(":sales_base", $recalc["sales_base"]);
  $stmt->bindParam(":sales_igv", $recalc["sales_igv"]);
  $stmt->bindParam(":purchases_base", $recalc["purchases_base"]);
  $stmt->bindParam(":purchases_igv", $recalc["purchases_igv"]);
  $stmt->bindParam(":prev_igv", $recalc["prev_igv_credit"]);
  $stmt->bindParam(":igv_payable", $recalc["igv_payable"]);
  $stmt->bindParam(":next_igv", $recalc["next_igv_credit"]);
  $stmt->bindParam(":renta_rate", $recalc["renta_rate"]);
  $stmt->bindParam(":renta_payable", $recalc["renta_payable"]);
  $stmt->bindParam(":nrus_cat", $recalc["nrus_category"]);
  $stmt->bindParam(":total_tax", $recalc["total_tax"]);
  $stmt->bindParam(":status", $post_status);
  $stmt->bindParam(":order_num", $post_order_num);
  $stmt->bindParam(":notes", $post_notes);
  $stmt->execute();

  Notifier::success("Liquidación del periodo " . format_period_label($post_period) . " guardada exitosamente.");
  header("Location: " . XONTROL_URL . "/taxes/index.php?period=" . $post_period . "&regime=" . $recalc["regime_code"]);
  exit();
}

// Historial de periodos guardados
$query = "SELECT * FROM tax_periods ORDER BY tax_period_code DESC LIMIT 24";
$stmt  = $connect->prepare($query);
$stmt->execute();
$history_periods = $stmt->fetchAll(PDO::FETCH_OBJ);

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Liquidación Mensual de Impuestos - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Liquidación de Impuestos (PDT 621 / NRUS)", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Impuestos",
  "Liquidación Mensual"
]);
?>

<div class="bg-body p-3 rounded mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div>
      <span class="small text-body-secondary text-uppercase fw-bold me-2">Régimen de la Empresa:</span>
      <span class="badge bg-primary"><?= $default_regime ?></span>
      <span class="fw-bold ms-1"><?= $active_regime ? $active_regime->tax_regime_name : "Régimen MYPE Tributario" ?></span>
      <?php if (is_superadmin()): ?>
        <a href="<?= XONTROL_URL ?>/settings/tax.php" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap ms-2">
          <i class="bi bi-gear me-1"></i>
          Cambiar Régimen
        </a>
      <?php endif; ?>
    </div>

    <form method="GET" class="d-flex flex-wrap align-items-center gap-2" autocomplete="off">
      <input
        type="text"
        name="period"
        class="form-control w-auto"
        maxlength="6"
        style="max-width: 120px;"
        placeholder="YYYYMM"
        value="<?= $period_code ?>"
      >

      <select name="regime" class="form-select w-auto" aria-label="Simular o calcular con régimen">
        <?php foreach ($regimes as $reg): ?>
          <option value="<?= $reg->tax_regime_code ?>" <?= $selected_regime === $reg->tax_regime_code ? "selected" : "" ?>>
            <?= $reg->tax_regime_code ?> - <?= $reg->tax_regime_short_name ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button type="submit" class="btn btn-primary text-uppercase small fw-bold text-nowrap">
        <i class="bi bi-calculator me-1"></i>
        Calcular Periodo
      </button>
    </form>
  </div>
</div>

<?php if ($selected_regime !== $default_regime): ?>
  <div class="alert alert-warning mb-3" role="alert">
    <i class="bi bi-exclamation-triangle me-2"></i>
    Estás simulando el cálculo con el régimen <strong><?= $selected_regime ?></strong>. El régimen configurado para tu empresa es <strong><?= $default_regime ?></strong>.
  </div>
<?php endif; ?>

<?php if (!empty($calc["alerts"])): ?>
  <?php foreach ($calc["alerts"] as $alert_msg): ?>
    <div class="alert alert-danger mb-3" role="alert">
      <i class="bi bi-exclamation-octagon me-2"></i>
      <?= $alert_msg ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">Ventas Netas (<?= $calc["sales_count"] ?> docs)</div>
        <div class="fs-4 fw-bold text-body mt-1"><?= format_money($calc["sales_base"]) ?></div>
        <div class="small text-body-secondary">IGV Ventas: <?= format_money($calc["sales_igv"]) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">Compras Netas (<?= $calc["purchases_count"] ?> docs)</div>
        <div class="fs-4 fw-bold text-body mt-1"><?= format_money($calc["purchases_base"]) ?></div>
        <div class="small text-body-secondary">IGV Compras: <?= format_money($calc["purchases_igv"]) ?></div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">
          <?= $calc["regime_code"] === "NRUS" ? "Cuota Fija NRUS" : "IGV Resultante" ?>
        </div>
        <div class="fs-4 fw-bold text-warning mt-1">
          <?= $calc["regime_code"] === "NRUS" ? format_money($calc["renta_payable"]) : format_money($calc["igv_payable"]) ?>
        </div>
        <div class="small text-body-secondary">
          <?php if ($calc["regime_code"] === "NRUS"): ?>
            Categoría <?= $calc["nrus_category"] ?>
          <?php else: ?>
            Saldo a favor sig. mes: <?= format_money($calc["next_igv_credit"]) ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="small text-body-secondary text-uppercase fw-bold">Total Impuesto a Pagar</div>
        <div class="fs-4 fw-bold text-primary mt-1"><?= format_money($calc["total_tax"]) ?></div>
        <div class="small text-body-secondary">
          <?php if ($calc["regime_code"] === "NRUS"): ?>
            Pago único mensual NRUS
          <?php else: ?>
            Renta (<?= number_format($calc["renta_rate"], 2) ?>%): <?= format_money($calc["renta_payable"]) ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<form method="POST" autocomplete="off">
  <?= csrf_field() ?>
  <input type="hidden" name="tax_period_code" value="<?= $period_code ?>">
  <input type="hidden" name="tax_period_regime" value="<?= $calc["regime_code"] ?>">

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0">
            <i class="bi bi-file-earmark-spreadsheet me-2"></i>
            Detalle de Liquidación: <?= $calc["period_label"] ?> (<?= $period_code ?>)
          </h5>
          <span class="badge bg-primary-subtle text-primary"><?= $calc["regime_code"] ?></span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle table-sm m-0">
              <thead>
                <tr>
                  <th class="text-uppercase fw-bold text-nowrap">Concepto Tributario</th>
                  <th class="text-end text-uppercase fw-bold text-nowrap">Base / Referencia</th>
                  <th class="text-end text-uppercase fw-bold text-nowrap">Impuesto (PEN)</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td>Ventas Gravadas del Periodo</td>
                  <td class="text-end"><?= format_money($calc["sales_gravado"]) ?></td>
                  <td class="text-end text-danger fw-bold"><?= format_money($calc["sales_igv"]) ?></td>
                </tr>
                <tr>
                  <td>Ventas Exoneradas / Inafectas / Exportación</td>
                  <td class="text-end"><?= format_money($calc["sales_exonerated"]) ?></td>
                  <td class="text-end">S/ 0.00</td>
                </tr>
                <tr>
                  <td>Compras Gravadas del Periodo (Crédito Fiscal)</td>
                  <td class="text-end"><?= format_money($calc["purchases_gravado"]) ?></td>
                  <td class="text-end text-success fw-bold">- <?= format_money($calc["purchases_igv"]) ?></td>
                </tr>
                <tr>
                  <td>Saldo a Favor de IGV del Periodo Anterior</td>
                  <td class="text-end">-</td>
                  <td class="text-end text-success fw-bold">- <?= format_money($calc["prev_igv_credit"]) ?></td>
                </tr>
                <?php if ($calc["regime_code"] !== "NRUS"): ?>
                  <tr>
                    <td class="fw-bold">IGV Resultante a Pagar</td>
                    <td class="text-end text-body-secondary">Saldo sig. mes: <?= format_money($calc["next_igv_credit"]) ?></td>
                    <td class="text-end fw-bold"><?= format_money($calc["igv_payable"]) ?></td>
                  </tr>
                  <tr>
                    <td class="fw-bold">Impuesto a la Renta Mensual (<?= number_format($calc["renta_rate"], 2) ?>%)</td>
                    <td class="text-end">Ingresos netos: <?= format_money($calc["sales_base"]) ?></td>
                    <td class="text-end fw-bold"><?= format_money($calc["renta_payable"]) ?></td>
                  </tr>
                <?php else: ?>
                  <tr>
                    <td class="fw-bold">Cuota Mensual NRUS (Categoría <?= $calc["nrus_category"] ?>)</td>
                    <td class="text-end">Tope máx: <?= $calc["nrus_category"] == 1 ? "S/ 5,000.00" : "S/ 8,000.00" ?></td>
                    <td class="text-end fw-bold"><?= format_money($calc["renta_payable"]) ?></td>
                  </tr>
                <?php endif; ?>
                <tr>
                  <td class="fw-bold text-primary">TOTAL TRIBUTO A PAGAR SUNAT</td>
                  <td class="text-end small text-body-secondary">Acumulado anual: <?= format_money($calc["annual_net_sales"]) ?></td>
                  <td class="text-end fw-bold fs-5 text-primary"><?= format_money($calc["total_tax"]) ?></td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-download me-2"></i>
            Exportación de Libros del Periodo <?= $period_code ?>
          </h5>
        </div>
        <div class="card-body">
          <div class="d-flex flex-wrap gap-2">
            <a href="<?= XONTROL_URL ?>/taxes/export.php?book=purchases&format=xlsx&period=<?= $period_code ?>" class="btn btn-sm btn-outline-success text-uppercase fw-bold text-nowrap">
              <i class="bi bi-file-earmark-excel me-1"></i>
              Compras Excel (.xlsx)
            </a>
            <a href="<?= XONTROL_URL ?>/taxes/export.php?book=purchases&format=csv&period=<?= $period_code ?>" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-filetype-csv me-1"></i>
              Compras CSV
            </a>
            <a href="<?= XONTROL_URL ?>/taxes/export.php?book=purchases&format=sire&period=<?= $period_code ?>" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-filetype-txt me-1"></i>
              Compras SIRE/PLE (.txt)
            </a>
            <a href="<?= XONTROL_URL ?>/taxes/export.php?book=sales&format=xlsx&period=<?= $period_code ?>" class="btn btn-sm btn-outline-success text-uppercase fw-bold text-nowrap">
              <i class="bi bi-file-earmark-excel me-1"></i>
              Ventas Excel (.xlsx)
            </a>
            <a href="<?= XONTROL_URL ?>/taxes/export.php?book=sales&format=csv&period=<?= $period_code ?>" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-filetype-csv me-1"></i>
              Ventas CSV
            </a>
            <a href="<?= XONTROL_URL ?>/taxes/export.php?book=sales&format=sire&period=<?= $period_code ?>" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
              <i class="bi bi-filetype-txt me-1"></i>
              Ventas SIRE/PLE (.txt)
            </a>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header">
          <h5 class="card-title mb-0">
            <i class="bi bi-check2-square me-2"></i>
            Control de Declaración
          </h5>
        </div>
        <div class="card-body">
          <div class="mb-3">
            <label for="tax_period_prev_igv_credit" class="form-label">Saldo a Favor IGV Mes Anterior (S/)</label>
            <input
              type="number"
              step="0.01"
              min="0"
              class="form-control"
              id="tax_period_prev_igv_credit"
              name="tax_period_prev_igv_credit"
              value="<?= number_format($calc["prev_igv_credit"], 2, ".", "") ?>"
            >
          </div>

          <div class="mb-3">
            <label for="tax_period_status" class="form-label">Estado del Periodo</label>
            <select class="form-select" id="tax_period_status" name="tax_period_status">
              <option value="open" <?= ($saved_period->tax_period_status ?? "open") === "open" ? "selected" : "" ?>>Abierto (En proceso)</option>
              <option value="declared" <?= ($saved_period->tax_period_status ?? "") === "declared" ? "selected" : "" ?>>Declarado en SUNAT</option>
              <option value="paid" <?= ($saved_period->tax_period_status ?? "") === "paid" ? "selected" : "" ?>>Declarado y Pagado</option>
            </select>
          </div>

          <div class="mb-3">
            <label for="tax_period_order_number" class="form-label">N° de Orden SUNAT</label>
            <input
              type="text"
              class="form-control"
              id="tax_period_order_number"
              name="tax_period_order_number"
              placeholder="Ej. 1045982311"
              value="<?= $saved_period->tax_period_order_number ?? "" ?>"
            >
          </div>

          <div class="mb-0">
            <label for="tax_period_notes" class="form-label">Notas de la Declaración</label>
            <textarea class="form-control" id="tax_period_notes" name="tax_period_notes" rows="3"><?= $saved_period->tax_period_notes ?? "" ?></textarea>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3 mb-3">
    <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold">
      <i class="bi bi-floppy me-2"></i>
      <span>Guardar Liquidación del Periodo</span>
    </button>
  </div>
</form>

<div class="bg-body p-3 rounded mb-3">
  <h5 class="mb-3">
    <i class="bi bi-clock-history me-2"></i>
    Historial de Periodos Guardados
  </h5>
  <div class="table-responsive">
    <table class="table table-hover align-middle table-sm m-0">
      <thead>
        <tr>
          <th class="ps-2 text-uppercase fw-bold text-nowrap">Periodo</th>
          <th class="text-uppercase fw-bold text-nowrap">Régimen</th>
          <th class="text-end text-uppercase fw-bold text-nowrap">Ventas Base</th>
          <th class="text-end text-uppercase fw-bold text-nowrap">IGV a Pagar</th>
          <th class="text-end text-uppercase fw-bold text-nowrap">Renta / Cuota</th>
          <th class="text-end text-uppercase fw-bold text-nowrap">Total Impuesto</th>
          <th class="text-uppercase fw-bold text-nowrap">Estado</th>
          <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($history_periods)): ?>
          <tr>
            <td colspan="8" class="text-center py-4 text-body-secondary">
              Aún no hay liquidaciones guardadas. Guarda la liquidación del periodo actual para iniciar el historial.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($history_periods as $hp): ?>
            <?php
            $status_badge = "bg-secondary";
            $status_label = "Abierto";
            if ($hp->tax_period_status === "declared") {
              $status_badge = "bg-info";
              $status_label = "Declarado";
            } elseif ($hp->tax_period_status === "paid") {
              $status_badge = "bg-success";
              $status_label = "Pagado";
            }
            ?>
            <tr>
              <td class="ps-2 text-nowrap">
                <div class="fw-bold"><?= format_period_label($hp->tax_period_code) ?></div>
                <div class="small text-body-secondary"><?= $hp->tax_period_code ?></div>
              </td>
              <td><span class="badge bg-primary-subtle text-primary"><?= $hp->tax_period_regime ?></span></td>
              <td class="text-end text-nowrap"><?= format_money($hp->tax_period_sales_base) ?></td>
              <td class="text-end text-nowrap"><?= format_money($hp->tax_period_igv_payable) ?></td>
              <td class="text-end text-nowrap"><?= format_money($hp->tax_period_renta_payable) ?></td>
              <td class="text-end text-nowrap fw-bold"><?= format_money($hp->tax_period_total_tax) ?></td>
              <td><span class="badge <?= $status_badge ?>"><?= $status_label ?></span></td>
              <td class="text-end pe-3 text-nowrap">
                <div class="d-flex justify-content-end gap-1">
                  <a class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap" href="<?= XONTROL_URL ?>/taxes/index.php?period=<?= $hp->tax_period_code ?>&regime=<?= $hp->tax_period_regime ?>">
                    <i class="bi bi-eye me-1"></i>
                    Ver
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

<?php render_partial("xontrol/footer"); ?>
