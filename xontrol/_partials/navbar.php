<!-- NavBar-->
<nav class="navtop">
  <a class="sidebar-toggle js-sidebar-toggle">
    <i class="hamburger align-self-center"></i>
  </a>
  <div class="navbar-collapse collapse">
    <ul class="navbar-nav navbar-align">
      <li class="nav-item">
        <a class="nav-icon" id="fullscreen-btn" href="#" title="Full Screen">
          <i class="bi bi-fullscreen"></i>
        </a>
      </li>
      <li class="nav-item dropdown">
        <a class="nav-icon dropdown-toggle" id="bd-theme" type="button" aria-expanded="false" data-bs-toggle="dropdown"
          aria-label="Toggle theme (auto)">
          <span class="theme-icon-active" id="bd-theme-icon"></span>
          <span class="visually-hidden" id="bd-theme-text">Toggle theme</span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="bd-theme-text">
          <li>
            <button class="dropdown-item d-flex align-items-center" type="button" data-bs-theme-value="light"
              aria-pressed="false">
              <span class="theme-icon-active opacity-50 me-2" data-icon="sun"></span>
              Light
            </button>
          </li>
          <li>
            <button class="dropdown-item d-flex align-items-center" type="button" data-bs-theme-value="dark"
              aria-pressed="false">
              <span class="theme-icon-active opacity-50 me-2" data-icon="moon"></span>
              Dark
            </button>
          </li>
          <li>
            <button class="dropdown-item d-flex align-items-center" type="button" data-bs-theme-value="auto"
              aria-pressed="true">
              <span class="theme-icon-active opacity-50 me-2" data-icon="auto"></span>
              Auto
            </button>
          </li>
        </ul>
      </li>
<?php
$nav_user        = current_user();
$nav_user_name   = "Usuario";
$nav_user_avatar = "/storage/uploads/user/default.webp";

if ($nav_user) {
  $nav_user_name   = $nav_user->user_display_name ?: $nav_user->user_login;
  $nav_user_avatar = "/storage/uploads/user/" . ($nav_user->user_image ?: "default.webp");
}
?>
<?php if (!empty($_SESSION["impersonator_id"])): ?>
      <li class="nav-item">
        <a class="nav-icon text-warning" href="<?= XONTROL_URL ?>/users/revert-login.php?csrf_token=<?= csrf_token() ?>" title="Volver al usuario administrador">
          <i class="bi bi-box-arrow-left"></i>
        </a>
      </li>
<?php endif; ?>
      <li class="nav-item nav-item-user dropdown">
        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
          <img class="avatar" src="<?= $nav_user_avatar ?>" alt="<?= $nav_user_name ?>" />
          <span class="d-none d-md-inline-block"><?= $nav_user_name ?></span>
        </a>
        <div class="dropdown-menu dropdown-menu-end">
<?php if (!empty($_SESSION["impersonator_id"])): ?>
          <a class="dropdown-item text-warning fw-bold" href="<?= XONTROL_URL ?>/users/revert-login.php?csrf_token=<?= csrf_token() ?>">
            <i class="bi bi-box-arrow-left me-2"></i>
            Volver a mi usuario
          </a>
          <div class="dropdown-divider"></div>
<?php endif; ?>
          <a class="dropdown-item" href="<?= XONTROL_URL ?>/account/profile.php">
            <i class="bi bi-person me-2"></i>
            Mi Perfil
          </a>
          <a class="dropdown-item" href="<?= XONTROL_URL ?>/account/password.php">
            <i class="bi bi-key me-2"></i>
            Cambiar Contraseña
          </a>
<?php if (is_role(["Administrador"])): ?>
          <div class="dropdown-divider"></div>
          <a class="dropdown-item" href="<?= XONTROL_URL ?>/settings/index.php">
            <i class="bi bi-gear me-2"></i>
            Configuración
          </a>
<?php endif; ?>
          <div class="dropdown-divider"></div>
          <a class="dropdown-item text-danger" href="<?= XONTROL_URL ?>/logout.php">
            <i class="bi bi-box-arrow-right me-2"></i>
            Cerrar Sesión
          </a>
        </div>
      </li>
    </ul>
  </div>
</nav>