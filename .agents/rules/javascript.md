---
trigger: always_on
---

# Reglas de JavaScript y Scripts de Vistas

## 1. Organización de Archivos JS

- **Prohibición de Lógica Inline**: No escribir lógica JavaScript inline dentro de archivos `.php`. Todo comportamiento de interfaz, gráficos, validaciones o inicialización de plugins debe vivir en su propio archivo `.js`.
- **Ubicación Ordenada**: Guardar los scripts del panel en `xontrol/_static/scripts/` replicando la estructura de módulos de `xontrol/` (por ejemplo: `dashboard.js`, `users/display-name.js`, `settings/index.js`, `components/wysi.js`). Para el sitio público usar `front/_static/scripts/`.
- **Reutilización**: Si varias vistas comparten el mismo comportamiento (por ejemplo, `users/new.php`, `users/edit.php` y `account/profile.php`), crear un único archivo `.js` compartido en lugar de duplicar código.
- **Única Excepción Inline**: El script breve de detección de tema claro/oscuro en `<head>` puede permanecer inline para evitar parpadeo visual al cargar la página.

## 2. Envío de Datos desde PHP hacia JavaScript

Cuando un script externo necesite datos generados en PHP, enviarlos desde un bloque `<script>` exclusivo para datos dentro de `script_start()` / `script_end()`, justo antes de cargar el archivo `.js` del módulo:

```php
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
```

Reglas obligatorias de este patrón:
- **Orden de Carga**: 1) Plugins/librerías, 2) Bloque `<script>` solo con datos en `window.<MODULO_DATOS>`, 3) Archivo `.js` del módulo.
- **Nomenclatura del Contenedor**: Usar un único objeto en `window` en `UPPER_SNAKE_CASE` específico del módulo (ej. `window.DASHBOARD_CHARTS`, `window.USERS_CONFIG`) para evitar colisiones.
- **Solo Datos en el Bloque Inline**: Ese bloque `<script>` no debe contener funciones, listeners ni lógica; únicamente asignación de datos con `json_encode(...)`.
- **Lectura Segura en el `.js` Externo**: Leer siempre con valores de respaldo para evitar errores si algún dato no existe:

```js
document.addEventListener("DOMContentLoaded", function () {
  const chartData = window.DASHBOARD_CHARTS || {};
  const monthlyData = chartData.monthlyData || [];
  const roleLabels = chartData.roleLabels || [];
  const roleData = chartData.roleData || [];
});
```

## 3. Estilo de Código JavaScript

- **Indentación**: 2 espacios.
- **Comillas**: Usar comillas dobles (`"`) por defecto.
- **Inicialización**: Envolver la lógica dependiente del DOM en `document.addEventListener("DOMContentLoaded", function () { ... });` y validar existencia de elementos y librerías externas antes de usarlos.
