<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

unset($_SESSION['cl_user']);
header('Location: login.php');
exit;
