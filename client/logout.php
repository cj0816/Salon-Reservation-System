<?php
session_start();


$_SESSION = [];
session_destroy();


header("Location: /SALON/index.php");
exit;
?>
