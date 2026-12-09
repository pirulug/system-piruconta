<?php

require_once dirname(__DIR__, 2) . "/includes/core.php";

check_role_access(["Administrador", "Usuario"]);

header("Location: " . XONTROL_URL . "/account/profile.php");
exit();
