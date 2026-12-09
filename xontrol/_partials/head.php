<?php
$head_title = $page_title ?? ($GLOBALS["page_title"] ?? "");
if ($head_title === "") {
  $head_title = APP_NAME;
} elseif (!str_contains($head_title, APP_NAME)) {
  $head_title = $head_title . " - " . APP_NAME;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no" />
  <meta name="author" content="Pirulug" />
  <meta name="robots" content="index, follow" />
  <meta name="theme-color" content="#ff0055" />
  <!-- Primary Meta Tags-->
  <title><?= $head_title ?></title>

  <!-- Favicon-->
  <link rel="apple-touch-icon" sizes="180x180" href="<?= APP_URL ?>/xontrol/_static/assets/img/favicon/apple-touch-icon.png" />
  <link rel="icon" type="image/png" sizes="32x32" href="<?= APP_URL ?>/xontrol/_static/assets/img/favicon/favicon-32x32.png" />
  <link rel="icon" type="image/png" sizes="16x16" href="<?= APP_URL ?>/xontrol/_static/assets/img/favicon/favicon-16x16.png" />
  <link rel="manifest" href="<?= APP_URL ?>/xontrol/_static/assets/img/favicon/site.webmanifest" />
  <!-- Icons-->
  <link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/plugins/bootstrapicons/bootstrapicons.css" />
  <!-- Css-->
  <link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/css/piruadmin-fonts.css" />
  <link rel="stylesheet" href="<?= APP_URL ?>/xontrol/_static/assets/css/piruadmin.css" />
  <?php render_styles(); ?>
  <!-- Theme-->
  <script>
    (function () {
      const storedTheme = localStorage.getItem('theme');
      const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)').matches;
      const theme = storedTheme || (prefersDarkScheme ? 'dark' : 'light');
      document.documentElement.setAttribute('data-bs-theme', theme);
    })();
  </script>
</head>
