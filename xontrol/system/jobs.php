<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";

check_role_access(["SuperAdministrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: ACCIONES POST SOBRE LA COLA DE JOBS
// -----------------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  if (!csrf_verify()) {
    Notifier::danger("Tu sesión expiró o la solicitud no es válida. Intenta nuevamente.");
    header("Location: " . XONTROL_URL . "/system/jobs.php");
    exit();
  }

  $post_action = clean_input($_POST["post_action"] ?? "");

  if ($post_action === "retry_one") {
    $job_id = intval($_POST["job_id"] ?? 0);
    if ($job_id > 0) {
      $count = Jobs::retry_failed($job_id, null, $connect);
      if ($count > 0) {
        Notifier::success("Trabajo #" . $job_id . " reencolado para reintento.");
      } else {
        Notifier::warning("El trabajo #" . $job_id . " no se encuentra en estado fallido.");
      }
    }
  } elseif ($post_action === "retry_all") {
    $count = Jobs::retry_failed(null, null, $connect);
    Notifier::success("Se reencolaron " . $count . " trabajo(s) fallido(s).");
  } elseif ($post_action === "recover_stuck") {
    $count = Jobs::recover_stuck(15, 3, $connect);
    Notifier::info("Verificación completada: " . $count . " trabajo(s) atascado(s) recuperado(s).");
  } elseif ($post_action === "clean_old") {
    $days = max(0, intval($_POST["days"] ?? 7));
    $count = Jobs::clean($days, $connect);
    Notifier::success("Depuración completada: " . $count . " trabajo(s) eliminado(s).");
  } elseif ($post_action === "delete_one") {
    $job_id = intval($_POST["job_id"] ?? 0);
    if ($job_id > 0) {
      $query = "DELETE FROM jobs WHERE job_id = :id";
      $stmt  = $connect->prepare($query);
      $stmt->bindParam(":id", $job_id);
      $stmt->execute();
      Notifier::success("Trabajo #" . $job_id . " eliminado de la cola.");
    }
  } elseif ($post_action === "dispatch_test") {
    $target_email = clean_email($_POST["test_email"] ?? ($_SESSION["user_email"] ?? ""));
    if ($target_email === "" || !filter_var($target_email, FILTER_VALIDATE_EMAIL)) {
      Notifier::danger("Ingresa un correo válido para encolar el trabajo de prueba.");
    } else {
      MailTemplate::send(
        $target_email,
        "Trabajo de Prueba en Cola - " . APP_NAME,
        "alert",
        [
          "alert_badge"   => "Monitor de Jobs",
          "heading"       => "Trabajo de Prueba Encolado",
          "intro"         => "Este correo fue despachado desde el Monitor de Jobs del panel " . APP_NAME . " para verificar el funcionamiento de la cola y el cron.",
          "alert_details" => "Destinatario: " . $target_email . " | Cola: default",
          "timestamp"     => date("d/m/Y H:i:s"),
          "action_url"    => XONTROL_URL . "/system/jobs.php",
          "button_label"  => "Ver Monitor de Jobs"
        ]
      );
      Notifier::success("Trabajo de prueba encolado correctamente para " . $target_email . ".");
    }
  }

  header("Location: " . XONTROL_URL . "/system/jobs.php");
  exit();
}

// -----------------------------------------------------------------------------
// SECCIÓN: MÉTRICAS, FILTROS Y LISTADO PAGINADO
// -----------------------------------------------------------------------------
$stats  = Jobs::stats(null, $connect);
$counts = $stats["counts"];

$filter_status = clean_input($_GET["status"] ?? "");
$search        = clean_input($_GET["search"] ?? "");
$current_page  = max(1, intval($_GET["page"] ?? 1));
$per_page      = 15;

$where  = [];
$params = [];

if (in_array($filter_status, ["pending", "running", "completed", "failed"], true)) {
  $where[] = "job_status = :status";
  $params[":status"] = $filter_status;
} else {
  $filter_status = "";
}

if ($search !== "") {
  $where[] = "(job_name LIKE :search_name OR job_queue LIKE :search_queue OR job_error LIKE :search_err OR job_payload LIKE :search_payload)";
  $like = "%" . $search . "%";
  $params[":search_name"]    = $like;
  $params[":search_queue"]   = $like;
  $params[":search_err"]     = $like;
  $params[":search_payload"] = $like;
}

$where_sql = !empty($where) ? " WHERE " . implode(" AND ", $where) : "";

$query = "SELECT COUNT(*) as total FROM jobs" . $where_sql;
$stmt  = $connect->prepare($query);
foreach ($params as $key => $val) {
  $stmt->bindValue($key, $val);
}
$stmt->execute();
$total_records = intval($stmt->fetch(PDO::FETCH_OBJ)->total ?? 0);

$total_pages = max(1, intval(ceil($total_records / $per_page)));
if ($current_page > $total_pages) {
  $current_page = $total_pages;
}
$offset = ($current_page - 1) * $per_page;

$query = "SELECT * FROM jobs" . $where_sql . " ORDER BY job_id DESC LIMIT " . $per_page . " OFFSET " . $offset;
$stmt  = $connect->prepare($query);
foreach ($params as $key => $val) {
  $stmt->bindValue($key, $val);
}
$stmt->execute();
$jobs = $stmt->fetchAll(PDO::FETCH_OBJ);

$from_record = $total_records > 0 ? $offset + 1 : 0;
$to_record   = min($offset + $per_page, $total_records);

$status_badges = [
  "pending"   => ["label" => "Pendiente", "class" => "bg-warning-subtle text-warning"],
  "running"   => ["label" => "Ejecutando", "class" => "bg-info-subtle text-info"],
  "completed" => ["label" => "Completado", "class" => "bg-success-subtle text-success"],
  "failed"    => ["label" => "Fallido", "class" => "bg-danger-subtle text-danger"],
];

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Monitor de Jobs - Sistema - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php
breadcrumb("Monitor de Jobs y Cron", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "Sistema",
  "Monitor de Jobs"
]);
?>

<?php require __DIR__ . "/_nav.php"; ?>

<!-- Resumen de Estados -->
<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="text-body-secondary small text-uppercase fw-bold">Pendientes</div>
            <div class="fs-3 fw-bold"><?= $counts["pending"] ?></div>
          </div>
          <span class="badge bg-warning-subtle text-warning p-2">
            <i class="bi bi-hourglass-split fs-5"></i>
          </span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="text-body-secondary small text-uppercase fw-bold">En Ejecución</div>
            <div class="fs-3 fw-bold"><?= $counts["running"] ?></div>
          </div>
          <span class="badge bg-info-subtle text-info p-2">
            <i class="bi bi-arrow-repeat fs-5"></i>
          </span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="text-body-secondary small text-uppercase fw-bold">Completados</div>
            <div class="fs-3 fw-bold"><?= $counts["completed"] ?></div>
          </div>
          <span class="badge bg-success-subtle text-success p-2">
            <i class="bi bi-check-circle fs-5"></i>
          </span>
        </div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="text-body-secondary small text-uppercase fw-bold">Fallidos</div>
            <div class="fs-3 fw-bold"><?= $counts["failed"] ?></div>
          </div>
          <span class="badge bg-danger-subtle text-danger p-2">
            <i class="bi bi-exclamation-octagon fs-5"></i>
          </span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Bloque Superior: Acciones de Cola y Filtros -->
<div class="bg-body p-3 rounded mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form method="POST" action="" class="d-flex flex-wrap align-items-center gap-2" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="post_action" value="dispatch_test" />
      <input type="email" name="test_email" class="form-control w-auto" value="<?= $_SESSION["user_email"] ?? "" ?>" placeholder="correo@ejemplo.com" required />
      <button type="submit" class="btn btn-primary text-uppercase fw-bold text-nowrap">
        <i class="bi bi-plus-lg me-1"></i>
        Encolar Prueba
      </button>
    </form>

    <div class="d-flex flex-wrap gap-2">
      <?php if ($counts["failed"] > 0): ?>
        <form method="POST" action="">
          <?= csrf_field() ?>
          <input type="hidden" name="post_action" value="retry_all" />
          <button type="submit" class="btn btn-outline-warning text-uppercase fw-bold text-nowrap">
            <i class="bi bi-arrow-clockwise me-1"></i>
            Reintentar Fallidos
          </button>
        </form>
      <?php endif; ?>

      <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="post_action" value="recover_stuck" />
        <button type="submit" class="btn btn-outline-info text-uppercase fw-bold text-nowrap">
          <i class="bi bi-life-preserver me-1"></i>
          Recuperar Atascados
        </button>
      </form>

      <form method="POST" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="post_action" value="clean_old" />
        <input type="hidden" name="days" value="7" />
        <button type="submit" class="btn btn-outline-secondary text-uppercase fw-bold text-nowrap">
          <i class="bi bi-broom me-1"></i>
          Limpiar +7 Días
        </button>
      </form>
    </div>
  </div>

  <hr class="my-2" />

  <form method="GET" autocomplete="off">
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
      <select name="status" class="form-select w-auto" aria-label="Todos los estados">
        <option value="">Todos los estados</option>
        <option value="pending" <?= $filter_status === "pending" ? "selected" : "" ?>>Pendientes</option>
        <option value="running" <?= $filter_status === "running" ? "selected" : "" ?>>En Ejecución</option>
        <option value="completed" <?= $filter_status === "completed" ? "selected" : "" ?>>Completados</option>
        <option value="failed" <?= $filter_status === "failed" ? "selected" : "" ?>>Fallidos</option>
      </select>

      <div class="input-group w-auto flex-grow-1" style="max-width: 450px;">
        <input type="text" name="search" class="form-control" placeholder="Buscar por nombre, cola, error o payload..." value="<?= $search ?>" />
        <?php if ($search !== "" || $filter_status !== ""): ?>
          <a href="<?= XONTROL_URL ?>/system/jobs.php" class="btn btn-outline-secondary px-3 text-uppercase small fw-bold text-nowrap">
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

<!-- Tabla de Jobs -->
<div class="bg-body p-3 rounded mb-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle table-sm m-0">
      <thead>
        <tr>
          <th class="ps-2 text-uppercase fw-bold text-nowrap">ID</th>
          <th class="text-uppercase fw-bold text-nowrap">Trabajo / Cola</th>
          <th class="text-uppercase fw-bold text-nowrap">Estado</th>
          <th class="text-uppercase fw-bold text-nowrap">Intentos</th>
          <th class="text-uppercase fw-bold text-nowrap">Detalle / Error</th>
          <th class="text-uppercase fw-bold text-nowrap">Actualizado</th>
          <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($jobs)): ?>
          <tr>
            <td colspan="7" class="text-center py-4 text-body-secondary">
              No hay trabajos registrados con los filtros seleccionados.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($jobs as $job): ?>
            <?php
            $badge = $status_badges[$job->job_status] ?? ["label" => $job->job_status, "class" => "bg-secondary-subtle text-secondary"];
            $payload_preview = mb_substr(clean_input($job->job_payload ?? ""), 0, 90, "UTF-8");
            $error_preview   = mb_substr(clean_input($job->job_error ?? ""), 0, 140, "UTF-8");
            ?>
            <tr>
              <td class="ps-2 fw-bold text-nowrap">#<?= $job->job_id ?></td>
              <td class="text-nowrap">
                <div class="fw-bold text-body"><?= clean_input($job->job_name) ?></div>
                <div class="small text-body-secondary">Cola: <?= clean_input($job->job_queue) ?></div>
              </td>
              <td class="text-nowrap">
                <span class="badge <?= $badge["class"] ?> text-uppercase"><?= $badge["label"] ?></span>
              </td>
              <td class="text-nowrap"><?= intval($job->job_attempts) ?></td>
              <td style="max-width: 340px;">
                <?php if ($error_preview !== ""): ?>
                  <div class="small text-danger text-break"><?= $error_preview ?></div>
                <?php else: ?>
                  <div class="small text-body-secondary font-monospace text-truncate" style="max-width: 320px;"><?= $payload_preview ?></div>
                <?php endif; ?>
              </td>
              <td class="text-nowrap small">
                <div><?= date("d M Y H:i", strtotime($job->job_updated)) ?></div>
                <?php if ($job->job_status === "pending"): ?>
                  <div class="text-body-secondary">Disp: <?= date("H:i:s", strtotime($job->job_available_at)) ?></div>
                <?php endif; ?>
              </td>
              <td class="text-end pe-3 text-nowrap">
                <div class="d-flex justify-content-end gap-1">
                  <?php if ($job->job_status === "failed"): ?>
                    <form method="POST" action="">
                      <?= csrf_field() ?>
                      <input type="hidden" name="post_action" value="retry_one" />
                      <input type="hidden" name="job_id" value="<?= $job->job_id ?>" />
                      <button type="submit" class="btn btn-sm btn-outline-warning text-uppercase fw-bold text-nowrap">
                        <i class="bi bi-arrow-clockwise me-1"></i>
                        Reintentar
                      </button>
                    </form>
                  <?php endif; ?>
                  <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_action" value="delete_one" />
                    <input type="hidden" name="job_id" value="<?= $job->job_id ?>" />
                    <button type="submit" class="btn btn-sm btn-outline-danger text-uppercase fw-bold text-nowrap">
                      <i class="bi bi-trash me-1"></i>
                      Eliminar
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($total_pages > 1): ?>
  <div class="bg-body p-3 rounded d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 sticky-bottom">
    <div class="legend">
      <span class="fw-bold">
        Mostrando <?= $from_record ?> - <?= $to_record ?> de <?= $total_records ?> trabajos
      </span>
    </div>
    <div class="paginator">
      <nav aria-label="Paginación">
        <ul class="pagination justify-content-end mb-0">
          <li class="page-item <?= $current_page <= 1 ? "disabled" : "" ?>">
            <a class="page-link text-uppercase small fw-bold" href="?<?= http_build_query(array_merge($_GET, ["page" => 1])) ?>" aria-label="Primera">
              <i class="bi bi-chevron-double-left small"></i>
            </a>
          </li>
          <li class="page-item <?= $current_page <= 1 ? "disabled" : "" ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ["page" => max(1, $current_page - 1)])) ?>" aria-label="Anterior">
              <i class="bi bi-chevron-left small"></i>
            </a>
          </li>

          <?php
          $start_p = max(1, $current_page - 2);
          $end_p   = min($total_pages, $current_page + 2);
          for ($p = $start_p; $p <= $end_p; $p++):
          ?>
            <li class="page-item <?= $p === $current_page ? "active" : "" ?>">
              <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ["page" => $p])) ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>

          <li class="page-item <?= $current_page >= $total_pages ? "disabled" : "" ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ["page" => min($total_pages, $current_page + 1)])) ?>" aria-label="Siguiente">
              <i class="bi bi-chevron-right small"></i>
            </a>
          </li>
          <li class="page-item <?= $current_page >= $total_pages ? "disabled" : "" ?>">
            <a class="page-link text-uppercase small fw-bold" href="?<?= http_build_query(array_merge($_GET, ["page" => $total_pages])) ?>" aria-label="Última">
              <i class="bi bi-chevron-double-right small"></i>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </div>
<?php endif; ?>

<?php render_partial("xontrol/footer"); ?>
