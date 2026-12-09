<?php

// -----------------------------------------------------------------------------
// SECCIÓN: COMPONENTE PAGINACIÓN
// -----------------------------------------------------------------------------

if (!function_exists("pagination")) {
  /**
   * Renderiza el componente estandarizado de paginación para tablas y listados.
   *
   * @param int $current_page Página actual activa.
   * @param int $total_pages Total de páginas disponibles.
   * @param int $total_records Total de registros encontrados.
   * @param int $per_page Cantidad de registros por página.
   * @param string $item_name Nombre descriptivo de los registros (ej. 'usuarios', 'productos').
   * @return void
   */
  function pagination($current_page, $total_pages, $total_records, $per_page, $item_name = "registros") {
    if ($total_pages <= 1) {
      return;
    }

    $current_page  = max(1, $current_page);
    $total_pages   = max(1, $total_pages);
    $total_records = max(0, $total_records);
    $offset        = ($current_page - 1) * $per_page;
    $from_record   = $total_records > 0 ? ($offset + 1) : 0;
    $to_record     = min($offset + $per_page, $total_records);

    $start_loop = max(1, $current_page - 2);
    $end_loop   = min($total_pages, $current_page + 2);
?>
<div class="bg-body p-3 rounded d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 sticky-bottom">
  <div class="legend">
    <span class="fw-bold">
      Mostrando <?= $from_record ?> - <?= $to_record ?> de <?= $total_records ?> <?= $item_name ?>
    </span>
  </div>
  <div class="paginator">
    <nav aria-label="Paginación">
      <ul class="pagination justify-content-end mb-0">
        <!-- Primera Página -->
        <li class="page-item <?= $current_page <= 1 ? "disabled" : "" ?>">
          <a class="page-link text-uppercase small fw-bold" href="?<?= http_build_query(array_merge($_GET, ["page" => 1])) ?>" aria-label="Primera">
            <i class="bi bi-chevron-double-left small"></i>
          </a>
        </li>

        <!-- Anterior -->
        <li class="page-item <?= $current_page <= 1 ? "disabled" : "" ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ["page" => max(1, $current_page - 1)])) ?>" aria-label="Anterior">
            <i class="bi bi-chevron-left small"></i>
          </a>
        </li>

        <!-- Páginas Numéricas con Elipsis -->
        <?php
        if ($start_loop > 1) {
          echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ["page" => 1])) . '">1</a></li>';
          if ($start_loop > 2) {
            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
          }
        }

        for ($p = $start_loop; $p <= $end_loop; $p++) {
          $active_class = $p === $current_page ? "active" : "";
          echo '<li class="page-item ' . $active_class . '"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ["page" => $p])) . '">' . $p . '</a></li>';
        }

        if ($end_loop < $total_pages) {
          if ($end_loop < $total_pages - 1) {
            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
          }
          echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($_GET, ["page" => $total_pages])) . '">' . $total_pages . '</a></li>';
        }
        ?>

        <!-- Siguiente -->
        <li class="page-item <?= $current_page >= $total_pages ? "disabled" : "" ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ["page" => min($total_pages, $current_page + 1)])) ?>" aria-label="Siguiente">
            <i class="bi bi-chevron-right small"></i>
          </a>
        </li>

        <!-- Última Página -->
        <li class="page-item <?= $current_page >= $total_pages ? "disabled" : "" ?>">
          <a class="page-link text-uppercase small fw-bold" href="?<?= http_build_query(array_merge($_GET, ["page" => $total_pages])) ?>" aria-label="Última">
            <i class="bi bi-chevron-double-right small"></i>
          </a>
        </li>
      </ul>
    </nav>
  </div>
</div>
<?php
  }
}
