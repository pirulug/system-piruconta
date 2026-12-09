<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once __DIR__ . "/../includes/core.php";
include_once __DIR__ . "/_components/breadcrumb.php";

check_role_access(["Administrador", "Usuario"]);

// -----------------------------------------------------------------------------
// SECCIÓN: CONSULTA DE ESTADÍSTICAS DEL SISTEMA
// -----------------------------------------------------------------------------
// Total de usuarios registrados
$query = "SELECT COUNT(*) as total FROM users WHERE user_deleted IS NULL";
$stmt  = $connect->prepare($query);
$stmt->execute();
$total_users = $stmt->fetch(PDO::FETCH_OBJ)->total ?? 0;

// Total de usuarios activos
$query = "SELECT COUNT(*) as total FROM users WHERE user_deleted IS NULL AND user_status = 1";
$stmt  = $connect->prepare($query);
$stmt->execute();
$total_active_users = $stmt->fetch(PDO::FETCH_OBJ)->total ?? 0;

// Total de usuarios inactivos
$query = "SELECT COUNT(*) as total FROM users WHERE user_deleted IS NULL AND user_status = 0";
$stmt  = $connect->prepare($query);
$stmt->execute();
$total_inactive_users = $stmt->fetch(PDO::FETCH_OBJ)->total ?? 0;

// Total de roles configurados
$query = "SELECT COUNT(*) as total FROM roles";
$stmt  = $connect->prepare($query);
$stmt->execute();
$total_roles = $stmt->fetch(PDO::FETCH_OBJ)->total ?? 0;

// Total de usuarios registrados en el mes actual
$query = "SELECT COUNT(*) as total FROM users WHERE user_deleted IS NULL AND MONTH(user_created) = MONTH(CURRENT_DATE()) AND YEAR(user_created) = YEAR(CURRENT_DATE())";
$stmt  = $connect->prepare($query);
$stmt->execute();
$new_users_month = $stmt->fetch(PDO::FETCH_OBJ)->total ?? 0;

// Versión del sistema desde el archivo VERSION
$system_version = APP_VERSION;

// -----------------------------------------------------------------------------
// SECCIÓN: CONSULTA DE DATOS PARA GRÁFICOS
// -----------------------------------------------------------------------------
// Registros mensuales de usuarios (Año actual)
$current_year = date("Y");
$query        = "SELECT MONTH(user_created) as month_num, COUNT(*) as total
  FROM users
  WHERE user_deleted IS NULL AND YEAR(user_created) = :year
  GROUP BY MONTH(user_created)";
$stmt = $connect->prepare($query);
$stmt->bindParam(":year", $current_year);
$stmt->execute();
$monthly_records = $stmt->fetchAll(PDO::FETCH_OBJ);

$registrations_by_month = array_fill(1, 12, 0);
foreach ($monthly_records as $record) {
  $month_idx = $record->month_num;
  if ($month_idx >= 1 && $month_idx <= 12) {
    $registrations_by_month[$month_idx] = $record->total;
  }
}
$chart_monthly_data = array_values($registrations_by_month);

// Distribución de usuarios por rol
$query = "SELECT r.role_name, COUNT(u.user_id) as total
  FROM roles r
  LEFT JOIN users u ON r.role_id = u.role_id AND u.user_deleted IS NULL
  GROUP BY r.role_id, r.role_name
  ORDER BY r.role_id ASC";
$stmt = $connect->prepare($query);
$stmt->execute();
$role_records = $stmt->fetchAll(PDO::FETCH_OBJ);

$chart_role_labels = [];
$chart_role_data   = [];
foreach ($role_records as $role_record) {
  $chart_role_labels[] = $role_record->role_name;
  $chart_role_data[]   = $role_record->total;
}

// -----------------------------------------------------------------------------
// SECCIÓN: ÚLTIMOS USUARIOS REGISTRADOS
// -----------------------------------------------------------------------------
$recent_where = ["u.user_deleted IS NULL"];
if (!is_superadmin()) {
  $recent_where[] = "u.role_id != 1";
}

$query = "SELECT u.user_id, u.user_login, u.user_email, u.user_display_name, u.user_status, u.user_image, u.user_created, u.user_last_login, r.role_name
  FROM users u
  LEFT JOIN roles r ON u.role_id = r.role_id
  WHERE " . implode(" AND ", $recent_where) . "
  ORDER BY u.user_id DESC
  LIMIT 5";
$stmt = $connect->prepare($query);
$stmt->execute();
$recent_users = $stmt->fetchAll(PDO::FETCH_OBJ);

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Dashboard - " . APP_NAME;
render_partial("xontrol/header");
?>

<?php breadcrumb("Dashboard"); ?>

<!-- Tarjetas de Estadísticas Principales -->
<div class="row g-3 mb-3">
  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-auto">
            <div class="stat stat-primary">
              <i class="bi bi-people"></i>
            </div>
          </div>
          <div class="col text-end">
            <h6 class="card-title text-body-secondary mb-1">Usuarios Activos</h6>
            <h2 class="h3 fw-bold mb-0"><?= $total_active_users ?></h2>
            <div class="small text-body-secondary"><?= $total_users ?> registrados en total</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-auto">
            <div class="stat stat-warning">
              <i class="bi bi-person-x"></i>
            </div>
          </div>
          <div class="col text-end">
            <h6 class="card-title text-body-secondary mb-1">Usuarios Inactivos</h6>
            <h2 class="h3 fw-bold mb-0"><?= $total_inactive_users ?></h2>
            <div class="small text-body-secondary">Cuentas desactivadas</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-auto">
            <div class="stat stat-success">
              <i class="bi bi-shield-check"></i>
            </div>
          </div>
          <div class="col text-end">
            <h6 class="card-title text-body-secondary mb-1">Roles Configurados</h6>
            <h2 class="h3 fw-bold mb-0"><?= $total_roles ?></h2>
            <div class="small text-body-secondary">Niveles de acceso</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card h-100">
      <div class="card-body">
        <div class="row align-items-center">
          <div class="col-auto">
            <div class="stat stat-info">
              <i class="bi bi-person-plus"></i>
            </div>
          </div>
          <div class="col text-end">
            <h6 class="card-title text-body-secondary mb-1">Nuevos este Mes</h6>
            <h2 class="h3 fw-bold mb-0"><?= $new_users_month ?></h2>
            <div class="small text-body-secondary">Sistema v<?= $system_version ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Gráficos de Métricas -->
<div class="row g-3 mb-3">
  <div class="col-12 col-lg-7 d-flex">
    <div class="card flex-fill w-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Registros de Usuarios (<?= $current_year ?>)</h5>
      </div>
      <div class="card-body">
        <div style="position: relative; height: 280px">
          <canvas id="chartjs-dashboard-line"></canvas>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12 col-lg-5 d-flex">
    <div class="card flex-fill w-100">
      <div class="card-header">
        <h5 class="card-title mb-0">Distribución por Rol</h5>
      </div>
      <div class="card-body">
        <div style="position: relative; height: 280px">
          <canvas id="chartjs-dashboard-bar"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Últimos Usuarios Registrados -->
<div class="bg-body p-3 rounded mb-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0">Últimos Usuarios Registrados</h5>
    <a href="<?= XONTROL_URL ?>/users/index.php" class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap">
      <i class="bi bi-people me-1"></i>
      Ver Todos
    </a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle table-sm m-0">
      <thead>
        <tr>
          <th class="ps-2 text-uppercase fw-bold text-nowrap">Usuario</th>
          <th class="text-uppercase fw-bold text-nowrap">Rol</th>
          <th class="text-uppercase fw-bold text-nowrap">Estado</th>
          <th class="text-uppercase fw-bold text-nowrap">Último Acceso</th>
          <th class="text-uppercase fw-bold text-nowrap">Fecha de Registro</th>
          <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($recent_users)): ?>
        <?php foreach ($recent_users as $user): ?>
          <?php
          $avatar_url = APP_URL . "/storage/uploads/user/" . ($user->user_image ?: "default.webp");
          $is_active  = $user->user_status == 1;
          ?>
          <tr>
            <td class="ps-2">
              <div class="d-flex align-items-center">
                <img
                  src="<?= $avatar_url ?>"
                  alt="<?= $user->user_display_name ?: $user->user_login ?>"
                  class="rounded-circle me-2"
                  style="width: 34px; height: 34px; object-fit: cover;"
                />
                <div>
                  <div class="fw-bold text-body">
                    <?= $user->user_display_name ?: $user->user_login ?>
                  </div>
                  <div class="small text-body-secondary"><?= $user->user_email ?></div>
                </div>
              </div>
            </td>
            <td>
              <span class="badge bg-primary-subtle text-primary">
                <?= $user->role_name ?: "Sin rol" ?>
              </span>
            </td>
            <td>
              <?php if ($is_active): ?>
                <span class="badge bg-success">Activo</span>
              <?php else: ?>
                <span class="badge bg-danger">Inactivo</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($user->user_last_login)): ?>
              <?= date("d M Y, H:i", strtotime($user->user_last_login)) ?>
            <?php else: ?>
              <span class="text-body-secondary small">Sin accesos</span>
            <?php endif; ?>
          </td>
          <td>
            <?= date("d M Y", strtotime($user->user_created)) ?>
          </td>
          <td class="text-end pe-3 text-nowrap">
            <div class="d-flex justify-content-end gap-1">
              <a class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap" href="<?= XONTROL_URL ?>/users/edit.php?id=<?= $user->user_id ?>">
                <i class="bi bi-pencil me-1"></i>
                Editar
              </a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php else: ?>
        <tr>
          <td colspan="6" class="text-center py-4 text-body-secondary">
            No se encontraron usuarios registrados.
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php script_start(); ?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/chartjs/chartjs.js"></script>
<script>
  window.DASHBOARD_CHARTS = {
    monthlyData: <?= json_encode($chart_monthly_data) ?>,
    roleLabels: <?= json_encode($chart_role_labels) ?>,
    roleData: <?= json_encode($chart_role_data) ?>,
  };
</script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/dashboard.js"></script>
<?php script_end(); ?>

<?php
render_partial("xontrol/footer");