<?php
session_start();
unset($_SESSION['active_admin']);
header('Location: login.php');
exit;
