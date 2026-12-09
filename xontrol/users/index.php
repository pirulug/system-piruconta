<?php

// -----------------------------------------------------------------------------
// SECCIÓN: INICIALIZACIÓN Y CONTROL DE ACCESO
// -----------------------------------------------------------------------------
require_once dirname(__DIR__, 2) . "/includes/core.php";
include_once dirname(__DIR__) . "/_components/breadcrumb.php";
include_once dirname(__DIR__) . "/_components/pagination.php";

check_role_access(["Administrador"]);

// -----------------------------------------------------------------------------
// SECCIÓN: PARÁMETROS DE BÚSQUEDA Y FILTRADO
// -----------------------------------------------------------------------------
$search        = trim($_GET["search"] ?? "");
$filter_role   = isset($_GET["role_id"]) && $_GET["role_id"] !== "" ? $_GET["role_id"] : null;
$filter_status = isset($_GET["status"]) && $_GET["status"] !== "" ? $_GET["status"] : null;

$current_user_id = $_SESSION["user_id"];
$where_clauses   = [
  "u.user_deleted IS NULL",
  "u.user_id != :current_user_id"
];
$params = [
  ":current_user_id" => $current_user_id
];

// Los administradores estándar solo pueden ver cuentas de usuarios comunes (no al Superadministrador ni a otros administradores)
if (!is_superadmin()) {
  $where_clauses[] = "u.role_id != 1";
}

if ($search !== "") {
  $where_clauses[]   = "(u.user_login LIKE :search OR u.user_email LIKE :search OR u.user_display_name LIKE :search)";
  $params[":search"] = "%" . $search . "%";
}

if ($filter_role !== null) {
  $where_clauses[]    = "u.role_id = :role_id";
  $params[":role_id"] = $filter_role;
}

if ($filter_status !== null) {
  $where_clauses[]   = "u.user_status = :status";
  $params[":status"] = $filter_status;
}

$where_sql = implode(" AND ", $where_clauses);

// -----------------------------------------------------------------------------
// SECCIÓN: PAGINACIÓN Y CONSULTA DE DATOS
// -----------------------------------------------------------------------------
$count_query = "SELECT COUNT(*) as total FROM users u WHERE " . $where_sql;
$stmt        = $connect->prepare($count_query);
foreach ($params as $key => $val) {
  $stmt->bindValue($key, $val);
}
$stmt->execute();
$total_records = $stmt->fetch(PDO::FETCH_OBJ)->total ?? 0;

$per_page     = 10;
$current_page = max(1, $_GET["page"] ?? 1);
$total_pages  = max(1, ceil($total_records / $per_page));

if ($current_page > $total_pages) {
  $current_page = $total_pages;
}

$offset = ($current_page - 1) * $per_page;

$query = "SELECT u.*, r.role_name
  FROM users u
  LEFT JOIN roles r ON u.role_id = r.role_id
  WHERE " . $where_sql . "
  ORDER BY u.user_id DESC
  LIMIT :limit OFFSET :offset";
$stmt = $connect->prepare($query);
foreach ($params as $key => $val) {
  $stmt->bindValue($key, $val);
}
$stmt->bindValue(":limit", $per_page, PDO::PARAM_INT);
$stmt->bindValue(":offset", $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_OBJ);

// Obtener roles para el filtro (un administrador regular solo puede filtrar por usuarios estándar)
if (is_superadmin()) {
  $roles_query = "SELECT * FROM roles ORDER BY role_name ASC";
} else {
  $roles_query = "SELECT * FROM roles WHERE role_id != 1 ORDER BY role_name ASC";
}
$stmt = $connect->prepare($roles_query);
$stmt->execute();
$roles = $stmt->fetchAll(PDO::FETCH_OBJ);

// -----------------------------------------------------------------------------
// SECCIÓN: VISTA
// -----------------------------------------------------------------------------
$page_title = "Lista de Usuarios - " . APP_NAME;

style_start();
?>
<link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/sweetalert2/sweetalert2.css" />
<?php
style_end();

render_partial("xontrol/header");
?>

<?php
breadcrumb("Usuarios", [
  "Dashboard" => XONTROL_URL . "/dashboard.php",
  "usuarios",
  "Lista de Usuarios"
]);
?>

<!-- Top Filters & Actions-->
<div class="bg-body p-3 rounded mb-3 text-end">
  <a href="<?= XONTROL_URL ?>/users/new.php" class="btn btn-primary text-uppercase fw-bold">
    <i class="bi bi-plus me-1"></i>
    <span>Nuevo Usuario</span>
  </a>
  <hr class="my-2" />

  <form method="GET" id="users_filter_form" autocomplete="off">
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
      <select name="role_id" class="form-select w-auto" aria-label="Todos los roles" data-auto-submit>
        <option value="">Todos los roles</option>
        <?php foreach ($roles as $role): ?>
          <option value="<?= $role->role_id ?>" <?= $filter_role == $role->role_id ? "selected" : "" ?>>
            <?= $role->role_name ?>
          </option>
        <?php endforeach; ?>
      </select>

      <select name="status" class="form-select w-auto" aria-label="Todos los estados" data-auto-submit>
        <option value="">Todos los estados</option>
        <option value="1" <?= $filter_status === 1 ? "selected" : "" ?>>Activos</option>
        <option value="0" <?= $filter_status === 0 ? "selected" : "" ?>>Inactivos</option>
      </select>

      <div class="input-group w-auto flex-grow-1" style="max-width: 450px;">
        <input
          type="text"
          id="users_search_input"
          name="search"
          class="form-control"
          placeholder="Buscar por usuario, correo o nombre... (pulsa /)"
          value="<?= $search ?>"
        />
        <?php if ($search !== "" || $filter_role !== null || $filter_status !== null): ?>
          <a href="<?= XONTROL_URL ?>/users/index.php" class="btn btn-outline-secondary px-3 text-uppercase small fw-bold text-nowrap">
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

<!-- Data Table-->
<div class="bg-body p-3 rounded mb-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle table-sm m-0">
      <thead>
        <tr>
          <th class="ps-2 text-uppercase fw-bold text-nowrap">Usuario</th>
          <th class="text-uppercase fw-bold text-nowrap">Rol</th>
          <th class="text-uppercase fw-bold text-nowrap">Estado</th>
          <th class="text-uppercase fw-bold text-nowrap">Fecha de Registro</th>
          <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($users)): ?>
          <?php foreach ($users as $user): ?>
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
                <?= date("d M Y", strtotime($user->user_created)) ?>
              </td>
              <td class="text-end pe-3 text-nowrap">
                <div class="d-flex justify-content-end gap-1">
                  <?php if ($user->user_id != $_SESSION["user_id"] && $is_active): ?>
                    <a
                      class="btn btn-sm btn-outline-warning text-uppercase fw-bold text-nowrap"
                      href="<?= XONTROL_URL ?>/users/send-access.php?id=<?= encrypt_id($user->user_id) ?>&csrf_token=<?= csrf_token() ?>"
                      sa-title="¿Enviar contraseña temporal?"
                      sa-text="Se generará una nueva contraseña temporal para <?= $user->user_display_name ?: $user->user_login ?> y se enviará a <?= $user->user_email ?>. Deberá cambiarla al iniciar sesión."
                      sa-icon="warning"
                      sa-confirm-btn-text="Sí, enviar acceso"
                      sa-cancel-btn-text="Cancelar"
                    >
                      <i class="bi bi-key me-1"></i>
                      Acceso
                    </a>
                  <?php endif; ?>
                  <a
                    class="btn btn-sm btn-outline-info text-uppercase fw-bold text-nowrap"
                    href="<?= XONTROL_URL ?>/users/login-as.php?id=<?= encrypt_id($user->user_id) ?>&csrf_token=<?= csrf_token() ?>"
                    sa-title="¿Ingresar como este usuario?"
                    sa-text="Se iniciará sesión con la cuenta de <?= $user->user_display_name ?: $user->user_login ?>."
                    sa-icon="question"
                    sa-confirm-btn-text="Sí, ingresar"
                    sa-cancel-btn-text="Cancelar"
                  >
                    <i class="bi bi-box-arrow-in-right me-1"></i>
                    Ingresar
                  </a>
                  <a class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap" href="<?= XONTROL_URL ?>/users/edit.php?id=<?= encrypt_id($user->user_id) ?>">
                    <i class="bi bi-pencil me-1"></i>
                    Editar
                  </a>
                  <?php if ($user->user_id != $_SESSION["user_id"]): ?>
                    <a
                      class="btn btn-sm btn-outline-danger text-uppercase fw-bold text-nowrap"
                      href="<?= XONTROL_URL ?>/users/delete.php?id=<?= encrypt_id($user->user_id) ?>&csrf_token=<?= csrf_token() ?>"
                      sa-title="¿Eliminar usuario?"
                      sa-text="Esta acción marcará al usuario como eliminado."
                      sa-icon="warning"
                      sa-confirm-btn-text="Sí, eliminar"
                      sa-cancel-btn-text="Cancelar"
                    >
                      <i class="bi bi-trash me-1"></i>
                      Eliminar
                    </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="5" class="text-center py-4 text-body-secondary">
              <div class="mb-2">No se encontraron usuarios registrados.</div>
              <?php if ($search !== "" || $filter_role !== null || $filter_status !== null): ?>
                <a href="<?= XONTROL_URL ?>/users/index.php" class="btn btn-sm btn-outline-secondary text-uppercase fw-bold text-nowrap">
                  <i class="bi bi-x-lg me-1"></i>
                  Limpiar filtros
                </a>
              <?php else: ?>
                <a href="<?= XONTROL_URL ?>/users/new.php" class="btn btn-sm btn-primary text-uppercase fw-bold text-nowrap">
                  <i class="bi bi-plus me-1"></i>
                  Crear primer usuario
                </a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pagination Component -->
<?php pagination($current_page, $total_pages, $total_records, $per_page, "usuarios"); ?>

<?php script_start(); ?>
<script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/sweetalert2/sweetalert2.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/PiruSA.js"></script>
<script src="<?= APP_URL ?>/xontrol/_static/scripts/users/index.js"></script>
<?php script_end(); ?>

<?php
render_partial("xontrol/footer");
