<?php
$current_page = basename($_SERVER["PHP_SELF"]);
?>
<div class="bg-body p-3 rounded mb-3">
  <ul class="nav nav-pills nav-justified">
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "profile.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/account/profile.php">
        <i class="bi bi-person me-1"></i>
        Información de Perfil
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "password.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/account/password.php">
        <i class="bi bi-key me-1"></i>
        Cambiar Contraseña
      </a>
    </li>
  </ul>
</div>
