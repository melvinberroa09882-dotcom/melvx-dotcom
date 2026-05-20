<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$error=''; $success='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $nombre=trim($_POST['nombre']??''); $email=trim($_POST['email']??'');
    $pass=$_POST['password']??''; $confirm=$_POST['confirm']??''; $tel=trim($_POST['telefono']??'');
    if (!$nombre||!$email||!$pass) $error="Todos los campos marcados son obligatorios.";
    elseif (strlen($pass)<6) $error="La contraseña debe tener al menos 6 caracteres.";
    elseif ($pass!==$confirm) $error="Las contraseñas no coinciden.";
    else {
        try {
            $pdo->prepare("INSERT INTO clientes(nombre,email,password,telefono) VALUES(?,?,?,?)")
                ->execute([$nombre,$email,password_hash($pass,PASSWORD_DEFAULT),$tel]);
            $success="¡Cuenta creada! Ya puedes iniciar sesión.";
        } catch(PDOException $e) { $error="Este correo ya está registrado."; }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Registro — Dulce Delicias</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{--wine:#8B0000;--wine2:#B00020;--cream:#FAF6F0;}
html,body{min-height:100%;font-family:'DM Sans',sans-serif;background:var(--cream);}
body{display:flex;align-items:center;justify-content:center;padding:32px 20px;min-height:100vh;}
.card{width:100%;max-width:460px;background:#fff;border-radius:24px;padding:44px 40px;box-shadow:0 8px 40px rgba(139,0,0,0.08),0 2px 8px rgba(0,0,0,0.04);border:1px solid rgba(139,0,0,0.07);}
.logo{text-align:center;margin-bottom:32px;}
.logo-icon{display:inline-flex;align-items:center;justify-content:center;width:56px;height:56px;background:linear-gradient(135deg,var(--wine),var(--wine2));border-radius:16px;font-size:1.6rem;margin-bottom:14px;box-shadow:0 6px 18px rgba(139,0,0,0.3);}
.logo h1{font-family:'Syne',sans-serif;font-size:1.55rem;font-weight:800;color:#1a0a10;}
.logo h1 em{font-style:italic;color:var(--wine);}
.logo p{font-size:.83rem;color:#9a7880;margin-top:4px;}
.fl{font-size:.7rem;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#9a7880;display:block;margin-bottom:6px;}
.fw{position:relative;margin-bottom:15px;}
.fi-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#c8a0a8;font-size:.88rem;}
.fi{width:100%;background:#FAF6F0;border:1.5px solid #ead8de;border-radius:12px;padding:12px 14px 12px 42px;color:#1a0a10;font-family:'DM Sans',sans-serif;font-size:.9rem;outline:none;transition:all .2s;}
.fi:focus{border-color:var(--wine);background:#fff;box-shadow:0 0 0 3px rgba(139,0,0,0.08);}
.fi::placeholder{color:#c8b0b4;}
.btn-s{width:100%;background:linear-gradient(135deg,var(--wine),var(--wine2));border:none;color:#fff;border-radius:12px;padding:14px;font-family:'Syne',sans-serif;font-size:.92rem;font-weight:700;cursor:pointer;transition:all .28s;margin-top:4px;}
.btn-s:hover{transform:translateY(-2px);box-shadow:0 12px 28px rgba(139,0,0,0.28);}
.msg-e{background:#fef2f2;border:1px solid #fecaca;color:#dc2626;border-radius:11px;padding:11px 14px;font-size:.83rem;margin-bottom:15px;display:flex;align-items:center;gap:7px;}
.msg-s{background:#f0fdf4;border:1px solid #bbf7d0;color:#15803d;border-radius:11px;padding:11px 14px;font-size:.83rem;margin-bottom:15px;display:flex;align-items:center;gap:7px;}
.links{text-align:center;margin-top:20px;font-size:.83rem;color:#9a7880;}
.links a{color:var(--wine);text-decoration:none;font-weight:600;}
</style>
</head>
<body>
<div class="card">
  <div class="logo">
    <div class="logo-icon">🎂</div>
    <h1>Dulce <em>Delicias</em></h1>
    <p>Crear cuenta de cliente</p>
  </div>
  <?php if($error): ?><div class="msg-e"><i class="bi bi-exclamation-circle-fill"></i><?=htmlspecialchars($error)?></div><?php endif; ?>
  <?php if($success): ?><div class="msg-s"><i class="bi bi-check-circle-fill"></i><?=$success?></div><?php endif; ?>
  <form method="POST">
    <label class="fl">Nombre completo *</label>
    <div class="fw"><i class="bi bi-person-fill fi-icon"></i><input type="text" name="nombre" class="fi" placeholder="Ej. María González" required></div>
    <label class="fl">Correo electrónico *</label>
    <div class="fw"><i class="bi bi-envelope-fill fi-icon"></i><input type="email" name="email" class="fi" placeholder="tu@correo.com" required></div>
    <label class="fl">Teléfono</label>
    <div class="fw"><i class="bi bi-telephone-fill fi-icon"></i><input type="tel" name="telefono" class="fi" placeholder="829-000-0000"></div>
    <label class="fl">Contraseña * <span style="font-size:.68rem;color:#c8b0b4;font-weight:400;">(mín. 6 caracteres)</span></label>
    <div class="fw"><i class="bi bi-lock-fill fi-icon"></i><input type="password" name="password" class="fi" placeholder="••••••••" required></div>
    <label class="fl">Confirmar contraseña *</label>
    <div class="fw"><i class="bi bi-lock-fill fi-icon"></i><input type="password" name="confirm" class="fi" placeholder="••••••••" required></div>
    <button type="submit" class="btn-s"><i class="bi bi-person-check-fill" style="margin-right:8px;"></i>Crear mi Cuenta</button>
  </form>
  <div class="links">¿Ya tienes cuenta? <a href="login_cliente.php">Inicia sesión</a></div>
</div>
</body>
</html>
