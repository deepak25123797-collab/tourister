<?php
require_once '../php/config.php';
require_once '../php/auth.php';

$auth = new Auth($conn);
$auth->logout();
redirect(SITE_URL . 'index.php');
?>
