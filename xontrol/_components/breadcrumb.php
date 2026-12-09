<?php

// -----------------------------------------------------------------------------
// SECCIÓN: COMPONENTE BREADCRUMB
// -----------------------------------------------------------------------------

if (!function_exists("breadcrumb")) {
  /**
   * Renderiza el componente estandarizado de encabezado y migas de pan (breadcrumb).
   *
   * @param string $title Título principal de la vista o sección.
   * @param array $items Elementos de navegación (etiqueta => url o lista de elementos).
   * @return void
   */
  function breadcrumb($title, $items = []) {
    if (empty($items)) {
      $items = [
        $title => null
      ];
    }

    $normalized_items = [];
    foreach ($items as $key => $value) {
      if (is_array($value)) {
        $normalized_items[] = [
          "label" => $value["label"] ?? $value["title"] ?? "",
          "url"   => $value["url"] ?? $value["href"] ?? null,
          "class" => $value["class"] ?? null
        ];
      } elseif (is_string($key)) {
        $normalized_items[] = [
          "label" => $key,
          "url"   => !empty($value) ? $value : null,
          "class" => null
        ];
      } else {
        $normalized_items[] = [
          "label" => strval($value),
          "url"   => null,
          "class" => null
        ];
      }
    }

    $total = count($normalized_items);
?>
<div class="mb-3">
  <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
    <h1 class="h3 mb-2 mb-sm-0"><?= $title ?></h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
<?php foreach ($normalized_items as $index => $item): ?>
<?php if ($index === $total - 1): ?>
        <li class="breadcrumb-item active" aria-current="page"><?= $item["label"] ?></li>
<?php elseif (!empty($item["url"])): ?>
        <li class="breadcrumb-item"><a href="<?= $item["url"] ?>"><?= $item["label"] ?></a></li>
<?php else: ?>
        <li class="breadcrumb-item <?= $item["class"] ?? "text-capitalize" ?>"><?= $item["label"] ?></li>
<?php endif; ?>
<?php endforeach; ?>
      </ol>
    </nav>
  </div>
</div>
<?php
  }
}
