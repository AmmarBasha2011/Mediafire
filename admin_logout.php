<?php
session_start();
unset($_SESSION['admin_id']);
unset($_SESSION['is_admin']);
session_destroy();
header('Location: admin_login.php');
exit();
?>
