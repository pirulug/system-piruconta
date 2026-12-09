---
trigger: always_on
---

# Estándares de Desarrollo CRUD (PiruAdmin / MeruStart)

Este documento define las reglas obligatorias para la creación y mantenimiento de módulos CRUD (Create, Read, Update, Delete) en el panel administrativo, asegurando consistencia visual, seguridad y código limpio.

## 1. Estructura de Archivos del Módulo

Cada módulo dentro de `xontrol/` debe estructurarse mediante scripts independientes:

- `xontrol/{modulo}/index.php` (Listado, filtros, tabla y paginación)
- `xontrol/{modulo}/new.php` (Formulario de creación y procesamiento POST)
- `xontrol/{modulo}/edit.php` (Formulario de edición y procesamiento POST)
- `xontrol/{modulo}/delete.php` (Procesamiento de eliminación / soft delete)

## 2. Estructura de Breadcrumbs Obligatoria

Toda vista del módulo debe incluir el encabezado estandarizado con breadcrumb:

```html
<div class="mb-3">
  <div
    class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center"
  >
    <h1 class="h3 mb-2 mb-sm-0">Título de la Vista</h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="<?= XONTROL_URL ?>/dashboard.php">Dashboard</a></li>
        <li class="breadcrumb-item text-capitalize">nombre_modulo</li>
        <li class="breadcrumb-item active" aria-current="page">Acción Actual</li>
      </ol>
    </nav>
  </div>
</div>
```

## 3. Listados (`index.php`)

La vista de listado se divide estrictamente en 3 bloques independientes (`bg-body p-3 rounded mb-3`). Está prohibido usar `.card` para el contenedor general del listado.

### A. Bloque Superior: Acciones y Filtros
```html
<div class="bg-body p-3 rounded mb-3 text-end">
  <a href="<?= XONTROL_URL ?>/modulo/new.php" class="btn btn-primary text-uppercase fw-bold">
    <i class="bi bi-plus me-1"></i>
    <span>Nuevo Registro</span>
  </a>
  <hr class="my-2">

  <form method="GET" autocomplete="off">
    <div class="d-flex flex-wrap justify-content-end align-items-center gap-2">
      <select name="filtro_categoria" class="form-select w-auto" aria-label="Filtro">
        <option value="">Todas las opciones</option>
        <!-- Opciones dinámicas -->
      </select>

      <select name="status" class="form-select w-auto" aria-label="Todos los estados">
        <option value="">Todos los estados</option>
        <option value="1">Activos</option>
        <option value="0">Inactivos</option>
      </select>

      <div class="input-group w-auto flex-grow-1" style="max-width: 450px;">
        <input type="text" name="search" class="form-control" placeholder="Buscar..." value="<?= $search ?>">
        <?php if ($search !== "" || $filter_status !== null): ?>
          <a href="<?= XONTROL_URL ?>/modulo/index.php" class="btn btn-outline-secondary px-3 text-uppercase small fw-bold text-nowrap">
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
```

### B. Bloque Central: Tabla de Datos
- **Contenedor**: `<div class="bg-body p-3 rounded mb-3">`
- **Tabla Responsiva**: `<div class="table-responsive"><table class="table table-hover align-middle table-sm m-0">`
- **Encabezados**: `<th class="text-uppercase fw-bold text-nowrap">` (Sin colores de fondo en `thead`).
- **Columna de Acciones**: `<td class="text-end pe-3 text-nowrap">` con `<div class="d-flex justify-content-end gap-1">`.

```html
<div class="bg-body p-3 rounded mb-3">
  <div class="table-responsive">
    <table class="table table-hover align-middle table-sm m-0">
      <thead>
        <tr>
          <th class="ps-2 text-uppercase fw-bold text-nowrap">Registro</th>
          <th class="text-uppercase fw-bold text-nowrap">Estado</th>
          <th class="text-uppercase fw-bold text-nowrap">Fecha</th>
          <th class="text-end pe-3 text-uppercase fw-bold text-nowrap">Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <tr>
            <td class="ps-2">
              <div class="d-flex align-items-center">
                <img src="<?= $item->img_url ?>" alt="" class="rounded-circle me-2" style="width: 34px; height: 34px; object-fit: cover;">
                <div>
                  <div class="fw-bold text-body"><?= $item->name ?></div>
                  <div class="small text-body-secondary"><?= $item->email ?></div>
                </div>
              </div>
            </td>
            <td><span class="badge bg-success">Activo</span></td>
            <td><?= date("d M Y", strtotime($item->created_at)) ?></td>
            <td class="text-end pe-3 text-nowrap">
              <div class="d-flex justify-content-end gap-1">
                <a class="btn btn-sm btn-outline-primary text-uppercase fw-bold text-nowrap" href="<?= XONTROL_URL ?>/modulo/edit.php?id=<?= $item->id ?>">
                  <i class="bi bi-pencil me-1"></i>
                  Editar
                </a>
                <a class="btn btn-sm btn-outline-danger text-uppercase fw-bold text-nowrap" href="<?= XONTROL_URL ?>/modulo/delete.php?id=<?= $item->id ?>" sa-title="¿Eliminar registro?" sa-text="Esta acción no se puede deshacer." sa-icon="warning" sa-confirm-btn-text="Sí, eliminar">
                  <i class="bi bi-trash me-1"></i>
                  Eliminar
                </a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
```

### C. Bloque Inferior: Paginación Artesanal
- **Contenedor**: `<div class="bg-body p-3 rounded d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 sticky-bottom">`
- **Elementos Obligatorios**: Primera (`<<`), Anterior (`<`), Páginas Numéricas con Elipsis (`...`), Siguiente (`>`), Última (`>>`).

```html
<div class="bg-body p-3 rounded d-flex flex-column flex-md-row align-items-center justify-content-between gap-2 sticky-bottom">
  <div class="legend">
    <span class="fw-bold">
      Mostrando <?= $from_record ?> - <?= $to_record ?> de <?= $total_records ?> registros
    </span>
  </div>
  <div class="paginator">
    <nav aria-label="Paginación">
      <ul class="pagination justify-content-end mb-0">
        <!-- Primera Página -->
        <li class="page-item <?= $current_page <= 1 ? 'disabled' : '' ?>">
          <a class="page-link text-uppercase small fw-bold" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" aria-label="Primera">
            <i class="bi bi-chevron-double-left small"></i>
          </a>
        </li>
        <!-- Anterior -->
        <li class="page-item <?= $current_page <= 1 ? 'disabled' : '' ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => max(1, $current_page - 1)])) ?>" aria-label="Anterior">
            <i class="bi bi-chevron-left small"></i>
          </a>
        </li>

        <!-- Páginas Numéricas -->
        <!-- Bucle de páginas con elipsis -->

        <!-- Siguiente -->
        <li class="page-item <?= $current_page >= $total_pages ? 'disabled' : '' ?>">
          <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => min($total_pages, $current_page + 1)])) ?>" aria-label="Siguiente">
            <i class="bi bi-chevron-right small"></i>
          </a>
        </li>
        <!-- Última Página -->
        <li class="page-item <?= $current_page >= $total_pages ? 'disabled' : '' ?>">
          <a class="page-link text-uppercase small fw-bold" href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" aria-label="Última">
            <i class="bi bi-chevron-double-right small"></i>
          </a>
        </li>
      </ul>
    </nav>
  </div>
</div>
```

## 4. Formularios (`new.php` y `edit.php`)

### A. Layout de Dos Columnas
- **Columna Principal Izquierda (`col-lg-8`)**: Tarjetas de datos principales (`.card .mb-3`) y botonera de acción al final.
- **Columna Secundaria Derecha (`col-lg-4`)**: Tarjeta de imagen / DropImg (`.card .mb-3`), selecciones de estado, roles o datos secundarios.
- **Cards**: Usar `.card .mb-3` sin clases adicionales de bordes o sombras.

### B. Gestión de Imágenes con DropImg
Para campos de imagen se utiliza el plugin `DropImg`:
- Cargar estilos en el head:
  ```php
  <?php style_start(); ?>
  <link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.css" />
  <?php style_end(); ?>
  ```
- Elemento input:
  ```html
  <input
    type="file"
    id="modulo_image"
    name="modulo_image"
    data-dropimg
    data-width="150"
    data-height="150"
    data-aspect="circle"
    data-default="<?= APP_URL ?>/storage/uploads/modulo/<?= $item->image ?>"
    accept="image/*"
  />
  ```
- Cargar script en el footer:
  ```php
  <?php script_start(); ?>
  <script src="<?= APP_URL ?>/xontrol/_static/assets/plugins/dropzone/dropimg.js"></script>
  <?php script_end(); ?>
  ```

### C. Inputs, Labels y Campos de Contraseña
- **Labels**: Usar estrictamente `<label for="..." class="form-label">Nombre <span class="text-danger">*</span></label>`.
- **Inputs**: Usar `.form-control` y `.form-select`.
- **Prohibición de Input Group**: Prohibido envolver inputs normales en `.input-group` para añadir iconos prepend.
- **Toggle Password**: Usar el atributo booleano `data-pr-toggle-password` directamente en el input sin wrappers:
  ```html
  <input type="password" class="form-control" id="user_password" name="user_password" placeholder="Ingresar contraseña" data-pr-toggle-password />
  ```
- **Persistencia en Errores**:
  ```php
  value="<?= $_POST['campo'] ?? $item->campo ?? '' ?>"
  ```

### D. Botonera de Acción de Formularios (Sticky)
Debe ubicarse al final del formulario, **fuera de los cards y fuera del `.row`**.

> **Regla de espaciado:** El último card que antecede a la botonera no debe tener `mb-3` (usar `mb-3 mb-lg-0` o simplemente `.card`), ya que la botonera incluye `mt-3` para evitar separación vertical excesiva.

```html
<div class="bg-body p-3 rounded d-flex align-items-center justify-content-end gap-2 sticky-bottom mt-3">
  <a href="<?= XONTROL_URL ?>/modulo/index.php" class="btn btn-outline-secondary px-4 text-uppercase small fw-bold">
    <i class="bi bi-x-lg me-2"></i>
    <span>Cancelar</span>
  </a>
  <button type="submit" class="btn btn-primary px-5 text-uppercase small fw-bold">
    <i class="bi bi-floppy me-2"></i>
    <span>Guardar Registro</span>
  </button>
</div>
```

## 5. Procesamiento y Base de Datos (PHP / PDO)

* `$connect` se inicializa en `includes/core.php` y queda disponible para vistas y scripts.
* No redeclarar `$connect` ni crear conexiones redundantes si ya se incluye `core.php`.
* No usar `global $connect`; dentro de funciones, usar `DataBase::connect()` cuando se necesite una conexión.

Todas las consultas deben seguir la convención obligatoria:
```php
$query = "SELECT * FROM modulo WHERE modulo_id = :id AND modulo_deleted IS NULL LIMIT 1";
$stmt  = $connect->prepare($query);
$stmt->bindParam(":id", $id);
$stmt->execute();
$item  = $stmt->fetch(PDO::FETCH_OBJ);
```

### B. Notificaciones y Redirecciones
- Mensajes flash: `Notifier::success("Registro creado exitosamente.");`
- Redirección con `exit()` obligatorio:
  ```php
  header("Location: " . XONTROL_URL . "/modulo/index.php");
  exit();
  ```

## 6. Iconografía y Estilos Visuales
- **Iconos**: Uso **estrictamente obligatorio de Bootstrap Icons** (`bi bi-...`).
- **Botones**: Mayúsculas, negrita y texto visible (`text-uppercase fw-bold text-nowrap`).
- **Sin Sombras**: No usar `.shadow*`.
- **Tema Oscuro/Claro**: Usar variables del tema y clases temáticas (`bg-body`, `text-body`, `text-body-secondary`, `bg-primary-subtle`).