<?php
if(session_status()===PHP_SESSION_NONE) session_start();
if(isset($_SESSION['admin_id'])) { header("Location: dashboard.php"); exit(); }
if(isset($_SESSION['cliente_id'])) { header("Location: cliente_home.php"); exit(); }
header("Location: login_cliente.php"); exit();
