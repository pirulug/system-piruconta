# Spreadsheet - Manejo de Excel (.xlsx) y CSV

Librería ligera en PHP nativo (sin Composer) para leer, generar y descargar archivos Excel (.xlsx) y CSV (.csv) utilizando ZipArchive y SimpleXML.

## Requisitos

* PHP 8.0 o superior.
* Extensiones nativas `zip`, `SimpleXML` y `mbstring`.

## 1. Exportación y Descarga

```php
<?php
$headers = ["Código", "Producto", "Precio"];
$rows = [
  ["PRD-001", "Laptop Pro", 3499.90],
  ["PRD-002", "Mouse Inalámbrico", 89.50],
];

// Descargar Excel (.xlsx) directamente al navegador
Spreadsheet::downloadXlsx("productos.xlsx", $headers, $rows, "Productos");

// Descargar CSV (.csv) con UTF-8 BOM
Spreadsheet::downloadCsv("productos.csv", $headers, $rows, ",");

// Guardar archivos en disco
Spreadsheet::saveXlsx(PATH_STORAGE . "/uploads/productos.xlsx", $headers, $rows, "Productos");
Spreadsheet::saveCsv(PATH_STORAGE . "/uploads/productos.csv", $headers, $rows);
```

## 2. Lectura e Importación

```php
<?php
// Lectura unificada con detección automática (.xlsx o .csv)
$result = Spreadsheet::read($tmp_path, true, null, $original_filename);

// Resultado estandarizado:
// $result["format"]  => "xlsx" | "csv"
// $result["headers"] => ["Código", "Producto", "Precio"]
// $result["rows"]    => [...]
// $result["total"]   => 2

// Lectura explícita por formato
$csv_data  = Spreadsheet::readCsv($csv_path, true, ";");
$xlsx_data = Spreadsheet::readXlsx($xlsx_path, true, 1);
```
