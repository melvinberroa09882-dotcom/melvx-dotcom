<?php
session_start();
unset($_SESSION['cliente_id'],$_SESSION['cliente_nombre'],$_SESSION['cliente_email']);
if(!isset($_SESSION['admin_id'])) session_destroy();
header("Location: login_cliente.php"); exit();
