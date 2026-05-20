<?php
session_start();
unset($_SESSION['admin_id'],$_SESSION['admin_nombre'],$_SESSION['admin_rol'],$_SESSION['admin_email'],$_SESSION['admin_tema']);
if(!isset($_SESSION['cliente_id'])) session_destroy();
header("Location: login_admin.php"); exit();
