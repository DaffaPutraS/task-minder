<?php
require_once(__DIR__ . '/security.php');
tm_logout_admin();
header('Location: ../admin/login-page-admin.php');
exit();
