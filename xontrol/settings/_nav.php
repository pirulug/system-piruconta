<?php
$current_page = basename($_SERVER["PHP_SELF"]);
?>
<div class="bg-body p-3 rounded mb-3">
  <ul class="nav nav-pills nav-justified">
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "index.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/settings/index.php">
        <i class="bi bi-gear me-1"></i>
        General
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "tax.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/settings/tax.php">
        <i class="bi bi-bank me-1"></i>
        Empresa y Régimen
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "formats.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/settings/formats.php">
        <i class="bi bi-clock-history me-1"></i>
        Formatos y Región
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "smtp.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/settings/smtp.php">
        <i class="bi bi-envelope-at me-1"></i>
        SMTP / Correo
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "mail-templates.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/settings/mail-templates.php">
        <i class="bi bi-palette me-1"></i>
        Plantillas de Correo
      </a>
    </li>
  </ul>
</div>
