<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['admin_id'])) { header("Location: dashboard.php"); exit(); }

$error = "";
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $u = trim($_POST['usuario'] ?? '');
    $p = $_POST['password'] ?? '';

    if ($u === 'admin' && $p === '12345') {
        $_SESSION['admin_id']     = 999;
        $_SESSION['admin_nombre'] = 'Admin Sistema';
        $_SESSION['admin_rol']    = 'Admin Principal';
        $_SESSION['admin_email']  = 'admin@dulcedelicias.com';
        $_SESSION['admin_tema']   = 'oscuro';
        header("Location: dashboard.php"); exit();
    }
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email=? OR nombre=? LIMIT 1");
    $stmt->execute([$u, $u]);
    $user = $stmt->fetch();
    if ($user && password_verify($p, $user['password'])) {
        $_SESSION['admin_id']     = $user['id'];
        $_SESSION['admin_nombre'] = $user['nombre'];
        $_SESSION['admin_rol']    = $user['rol'];
        $_SESSION['admin_email']  = $user['email'];
        $_SESSION['admin_tema']   = $user['tema'] ?? 'oscuro';
        header("Location: dashboard.php"); exit();
    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Admin - Dulce Delicias</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        :root { --wine:#800020; }
        body { background:#0f0f0f url('https://images.unsplash.com/photo-1551024601-bec78aea704b?w=1920') center/cover no-repeat; height:100vh; display:flex; align-items:center; justify-content:center; position:relative; }
        body::before { content:''; position:absolute; inset:0; background:rgba(0,0,0,0.75); z-index:1; }
        .login-box { position:relative; z-index:2; width:100%; max-width:420px; background:rgba(255,255,255,0.05); backdrop-filter:blur(20px); border:1px solid rgba(255,255,255,0.1); border-radius:30px; padding:50px 40px; box-shadow:0 25px 50px rgba(0,0,0,0.5); text-align:center; }
        .logo-area h2 { font-weight:800; letter-spacing:-1px; color:white; margin-bottom:5px; }
        .logo-area span { color:var(--wine); }
        .form-label { color:#aaa; font-size:0.85rem; font-weight:600; text-align:left; display:block; margin-bottom:8px; }
        .input-group-text { background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:#888; border-radius:15px 0 0 15px; }
        .form-control { background:rgba(255,255,255,0.05); border:1px solid rgba(255,255,255,0.1); color:white; padding:12px 15px; border-radius:0 15px 15px 0; }
        .form-control:focus { background:rgba(255,255,255,0.1); border-color:var(--wine); color:white; box-shadow:none; }
        .btn-access { background:var(--wine); border:none; color:white; padding:15px; border-radius:15px; font-weight:700; width:100%; margin-top:20px; transition:0.3s; text-transform:uppercase; letter-spacing:1px; }
        .btn-access:hover { background:#a00028; transform:translateY(-3px); box-shadow:0 10px 20px rgba(128,0,32,0.4); }
        .credentials-hint { background:rgba(128,0,32,0.2); border:1px dashed rgba(128,0,32,0.5); border-radius:12px; padding:10px; margin-top:25px; font-size:0.8rem; color:#ff9999; }
    </style>
</head>
<body>
<div class="login-box">
    <div class="logo-area mb-5">
        <h2>DULCE <span>DELICIAS</span></h2>
        <p class="text-muted small">Panel de Gestión Administrativa</p>
    </div>
    <?php if($error): ?><div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger small py-2"><?=htmlspecialchars($error)?></div><?php endif; ?>
    <form method="POST">
        <div class="mb-4 text-start">
            <label class="form-label">USUARIO</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" name="usuario" class="form-control" required placeholder="Ingresa tu usuario">
            </div>
        </div>
        <div class="mb-4 text-start">
            <label class="form-label">CONTRASEÑA</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" class="form-control" required placeholder="••••••••">
            </div>
        </div>
        <button type="submit" class="btn btn-access">Ingresar al Sistema</button>
    </form>
    <div class="credentials-hint"><i class="bi bi-info-circle me-1"></i> Acceso Rápido:<br><strong>Usuario:</strong> admin | <strong>Clave:</strong> 12345</div>
    <div class="mt-4"><a href="login_cliente.php" class="text-muted small text-decoration-none"><i class="bi bi-arrow-left me-1"></i> ¿Eres cliente? Entra aquí</a></div>
</div>
</body></html>
