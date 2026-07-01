<?php
session_start();
session_unset();
session_destroy();

// Hapus cookie
setcookie('login_nim', '', time() - 3600, "/");
setcookie('login_role', '', time() - 3600, "/");

header("Location: login.php");
exit;
?>