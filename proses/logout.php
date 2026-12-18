<?php
require_once(__DIR__ . '/security.php');
tm_logout_user();
header('Location: ../login-page.php');
exit();
