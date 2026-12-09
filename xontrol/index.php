<?php

require_once __DIR__ . "/../includes/core.php";

if (isset($_SESSION["user_id"])) {
  header("Location: " . XONTROL_URL . "/dashboard.php");
  exit();
} else {
  header("Location: " . XONTROL_URL . "/login.php");
  exit();
}
