<?php render_partial("xontrol/head", $data ?? []); ?>
<body>
  <div class="wrapper">
    <?php render_partial("xontrol/sidebar"); ?>
    <div class="main">
      <?php render_partial("xontrol/navbar"); ?>
      <!-- Content-->
      <main class="content">
        <?php Notifier::bootstrap()->show(); ?>
