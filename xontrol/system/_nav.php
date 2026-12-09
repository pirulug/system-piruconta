<?php
$current_page = basename($_SERVER["PHP_SELF"]);
?>
<div class="bg-body p-3 rounded mb-3">
  <ul class="nav nav-pills nav-justified">
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "jobs.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/system/jobs.php">
        <i class="bi bi-cpu me-1"></i>
        Monitor de Jobs
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "logs.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/system/logs.php">
        <i class="bi bi-journal-text me-1"></i>
        Visor de Logs
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link <?= $current_page === "backup.php" ? "active" : "" ?>" href="<?= XONTROL_URL ?>/system/backup.php">
        <i class="bi bi-database-down me-1"></i>
        Respaldo SQL
      </a>
    </li>
  </ul>
</div>
