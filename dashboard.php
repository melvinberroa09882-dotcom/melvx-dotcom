<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/session.php';
checkLogin('admin');

$tema = $_SESSION['admin_tema'] ?? 'oscuro';
$stats = getDashboardStats($pdo);

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aceptar_pedido'])) {
    $pid = (int)$_POST['pedido_id']; $email = trim($_POST['correo_destino']);
    $stmt = $pdo->prepare("SELECT p.*,c.nombre AS cn FROM pedidos p JOIN clientes c ON p.cliente_id=c.id WHERE p.id=?");
    $stmt->execute([$pid]); $pd = $stmt->fetch();
    $stmt2 = $pdo->prepare("SELECT dp.*,pr.nombre AS producto_nombre FROM detalles_pedido dp JOIN productos pr ON dp.producto_id=pr.id WHERE dp.pedido_id=?");
    $stmt2->execute([$pid]); $detalles = $stmt2->fetchAll();
    if ($pd) {
        $pdo->prepare("UPDATE pedidos SET estado_produccion='Aceptado',notificado=1 WHERE id=?")->execute([$pid]);
        $ok = enviarFacturaCliente($pd, $detalles, ['nombre'=>$pd['cn'],'email'=>$email]);
        $msg = $ok ? "success|Pedido #".str_pad($pid,5,'0',STR_PAD_LEFT)." aceptado y factura enviada a $email."
                   : "warning|Pedido aceptado. No se pudo enviar el correo (verifica SMTP).";
    }
    $stats = getDashboardStats($pdo);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_producto'])) {
    $ac = $_POST['action_producto'];
    if ($ac === 'crear' || $ac === 'editar') {
        $n=trim($_POST['nombre']); $pr=(float)$_POST['precio']; $cat=$_POST['categoria'];
        $desc=trim($_POST['descripcion']); $img=trim($_POST['imagen_url']); $est=isset($_POST['estado'])?1:0;
        if ($ac==='crear') {
            $pdo->prepare("INSERT INTO productos(nombre,precio,categoria,descripcion,imagen_url,estado) VALUES(?,?,?,?,?,?)")->execute([$n,$pr,$cat,$desc,$img,$est]);
            $msg = "success|Producto '$n' creado correctamente.";
        } else {
            $id=(int)$_POST['producto_id'];
            $pdo->prepare("UPDATE productos SET nombre=?,precio=?,categoria=?,descripcion=?,imagen_url=?,estado=? WHERE id=?")->execute([$n,$pr,$cat,$desc,$img,$est,$id]);
            $msg = "success|Producto actualizado.";
        }
    } elseif ($ac==='eliminar') {
        $id=(int)$_POST['producto_id'];
        $pdo->prepare("DELETE FROM productos WHERE id=?")->execute([$id]);
        $msg="info|Producto eliminado.";
    } elseif ($ac==='toggle') {
        $id=(int)$_POST['producto_id'];
        $pdo->prepare("UPDATE productos SET estado=IF(estado=1,0,1) WHERE id=?")->execute([$id]);
    }
    $stats = getDashboardStats($pdo);
}
if (isset($_GET['toggle_tema'])) {
    $nuevo = ($tema==='oscuro') ? 'claro' : 'oscuro';
    if ($_SESSION['admin_id'] != 999) $pdo->prepare("UPDATE usuarios SET tema=? WHERE id=?")->execute([$nuevo,$_SESSION['admin_id']]);
    $_SESSION['admin_tema']=$nuevo; header("Location: dashboard.php"); exit();
}

$pendientes = $pdo->query("SELECT p.*,c.nombre AS cn,c.email AS ce FROM pedidos p JOIN clientes c ON p.cliente_id=c.id WHERE p.estado_produccion='Pendiente' ORDER BY p.fecha_pedido DESC")->fetchAll();
$recientes  = $pdo->query("SELECT p.*,c.nombre AS cn FROM pedidos p JOIN clientes c ON p.cliente_id=c.id ORDER BY p.fecha_pedido DESC LIMIT 8")->fetchAll();
$productos  = $pdo->query("SELECT * FROM productos ORDER BY categoria,nombre")->fetchAll();
$clientes_all = $pdo->query("SELECT * FROM clientes ORDER BY fecha_registro DESC")->fetchAll();
$todos_pedidos = $pdo->query("SELECT p.*,c.nombre AS cn FROM pedidos p JOIN clientes c ON p.cliente_id=c.id ORDER BY p.fecha_pedido DESC LIMIT 50")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Dashboard — Dulce Delicias</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --wine:#8B0000; --wine2:#B00020; --gold:#C9963A; --gold2:#E8B84B;
  --bg:#0A0608; --s1:#110C0E; --s2:#1A1214; --s3:#221820;
  --bord:rgba(255,255,255,0.06); --bord2:rgba(255,255,255,0.1);
  --txt:#F0E8EA; --txt2:#A08088; --txt3:#6A5058;
  --sw:260px; --topbar:64px;
  --r:14px; --shadow:0 4px 24px rgba(0,0,0,0.3);
}
html,body{height:100%;}
body{font-family:'DM Sans',sans-serif;background:var(--bg);color:var(--txt);overflow-x:hidden;}
/* SCROLLBAR */
::-webkit-scrollbar{width:4px;height:4px;}
::-webkit-scrollbar-track{background:transparent;}
::-webkit-scrollbar-thumb{background:var(--s3);border-radius:4px;}
/* SIDEBAR */
.sidebar{
  position:fixed;top:0;left:0;bottom:0;width:var(--sw);
  background:var(--s1);border-right:1px solid var(--bord);
  display:flex;flex-direction:column;z-index:300;
  transition:transform .3s cubic-bezier(0.16,1,0.3,1);
}
.sb-head{padding:22px 20px 20px;border-bottom:1px solid var(--bord);}
.sb-brand{display:flex;align-items:center;gap:12px;}
.sb-icon{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,var(--wine),var(--wine2));display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;box-shadow:0 4px 14px rgba(139,0,0,0.35);}
.sb-brand-text h2{font-family:'Syne',sans-serif;font-size:.95rem;font-weight:800;color:var(--txt);letter-spacing:-.2px;}
.sb-brand-text span{font-size:.68rem;color:var(--txt3);letter-spacing:.5px;}
.sb-body{flex:1;padding:14px 10px;overflow-y:auto;}
.sb-section{font-size:.62rem;font-weight:700;letter-spacing:2px;text-transform:uppercase;color:var(--txt3);padding:12px 12px 6px;}
.sb-link{
  display:flex;align-items:center;gap:11px;padding:10px 13px;border-radius:11px;
  color:var(--txt2);font-size:.84rem;font-weight:500;text-decoration:none;
  border:none;background:none;width:100%;cursor:pointer;
  transition:all .18s;margin-bottom:2px;position:relative;
}
.sb-link i{font-size:1rem;width:20px;flex-shrink:0;}
.sb-link:hover{background:rgba(255,255,255,0.04);color:var(--txt);}
.sb-link.active{background:rgba(139,0,0,0.15);color:var(--txt);}
.sb-link.active::before{content:'';position:absolute;left:0;top:20%;bottom:20%;width:3px;background:var(--wine2);border-radius:0 3px 3px 0;}
.sb-badge{margin-left:auto;background:var(--wine2);color:#fff;font-size:.63rem;font-weight:700;padding:2px 7px;border-radius:20px;min-width:20px;text-align:center;}
.sb-foot{padding:12px 10px;border-top:1px solid var(--bord);}
.user-card{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:12px;background:var(--s2);}
.user-av{width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,var(--wine),var(--wine2));display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:800;font-size:.88rem;color:#fff;flex-shrink:0;}
.user-info p{font-size:.82rem;font-weight:600;color:var(--txt);margin:0;}
.user-info span{font-size:.7rem;color:var(--txt3);}
.user-out{margin-left:auto;color:var(--txt3);font-size:1.05rem;text-decoration:none;transition:color .2s;}
.user-out:hover{color:#f87171;}
/* MAIN */
.main{margin-left:var(--sw);min-height:100vh;display:flex;flex-direction:column;}
/* TOPBAR */
.topbar{
  position:sticky;top:0;z-index:200;height:var(--topbar);
  background:rgba(10,6,8,0.85);backdrop-filter:blur(20px);
  border-bottom:1px solid var(--bord);
  padding:0 28px;display:flex;align-items:center;justify-content:space-between;
}
.topbar-left h1{font-family:'Syne',sans-serif;font-size:1.05rem;font-weight:700;color:var(--txt);}
.topbar-left p{font-size:.74rem;color:var(--txt3);margin-top:1px;}
.topbar-right{display:flex;align-items:center;gap:10px;}
.pulse-wrap{display:flex;align-items:center;gap:7px;background:rgba(139,0,0,0.12);border:1px solid rgba(139,0,0,0.25);color:rgba(255,160,160,0.9);border-radius:50px;padding:6px 14px;font-size:.76rem;font-weight:600;}
.pulse{width:6px;height:6px;background:#ff4d6d;border-radius:50%;animation:pulse 1.5s infinite;}
@keyframes pulse{0%,100%{opacity:1;transform:scale(1);}50%{opacity:.4;transform:scale(.8);}}
.btn-top{background:linear-gradient(135deg,var(--wine),var(--wine2));color:#fff;border:none;border-radius:10px;padding:9px 18px;font-family:'DM Sans',sans-serif;font-size:.82rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;transition:all .2s;}
.btn-top:hover{transform:translateY(-1px);box-shadow:0 6px 18px rgba(139,0,0,0.35);}
/* CONTENT */
.content{padding:24px 28px;flex:1;}
/* ALERT */
.alert-bar{border-radius:12px;padding:12px 16px;font-size:.85rem;margin-bottom:20px;display:flex;align-items:center;gap:9px;animation:alertIn .35s ease;}
@keyframes alertIn{from{opacity:0;transform:translateY(-8px);}to{opacity:1;transform:none;}}
.alert-bar.success{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);color:#6ee7b7;}
.alert-bar.warning{background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.2);color:#fcd34d;}
.alert-bar.info{background:rgba(59,130,246,0.1);border:1px solid rgba(59,130,246,0.2);color:#93c5fd;}
/* TABS */
.tab-bar{display:flex;gap:3px;background:var(--s2);border-radius:12px;padding:4px;margin-bottom:22px;border:1px solid var(--bord);}
.tab-btn{flex:1;padding:9px 6px;background:transparent;border:none;border-radius:9px;color:var(--txt2);font-family:'DM Sans',sans-serif;font-size:.8rem;font-weight:600;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:6px;white-space:nowrap;}
.tab-btn.active{background:linear-gradient(135deg,var(--wine),var(--wine2));color:#fff;box-shadow:0 4px 12px rgba(139,0,0,0.3);}
.tab-btn:hover:not(.active){background:rgba(255,255,255,0.04);color:var(--txt);}
.tab-panel{display:none;}
.tab-panel.active{display:block;}
/* STAT CARDS */
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:22px;}
.stat-card{background:var(--s2);border:1px solid var(--bord);border-radius:var(--r);padding:20px;position:relative;overflow:hidden;transition:transform .2s,box-shadow .2s;}
.stat-card:hover{transform:translateY(-2px);box-shadow:var(--shadow);}
.stat-card::after{content:'';position:absolute;top:-1px;left:0;right:0;height:2px;border-radius:var(--r) var(--r) 0 0;}
.stat-card.c1::after{background:linear-gradient(90deg,#ef4444,#f87171);}
.stat-card.c2::after{background:linear-gradient(90deg,#3b82f6,#60a5fa);}
.stat-card.c3::after{background:linear-gradient(90deg,var(--gold),var(--gold2));}
.stat-card.c4::after{background:linear-gradient(90deg,#10b981,#34d399);}
.si{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem;margin-bottom:14px;}
.si.c1{background:rgba(239,68,68,0.12);color:#f87171;}
.si.c2{background:rgba(59,130,246,0.12);color:#60a5fa;}
.si.c3{background:rgba(201,150,58,0.12);color:var(--gold2);}
.si.c4{background:rgba(16,185,129,0.12);color:#34d399;}
.sv{font-family:'Syne',sans-serif;font-size:1.75rem;font-weight:800;color:var(--txt);line-height:1;}
.sl{font-size:.76rem;color:var(--txt3);margin-top:5px;}
/* PANELS */
.panel{background:var(--s2);border:1px solid var(--bord);border-radius:var(--r);overflow:hidden;margin-bottom:18px;}
.ph{padding:16px 20px;border-bottom:1px solid var(--bord);display:flex;align-items:center;justify-content:space-between;}
.ph h3{font-family:'Syne',sans-serif;font-size:.9rem;font-weight:700;color:var(--txt);}
.ph p{font-size:.75rem;color:var(--txt3);margin-top:2px;}
/* TABLE */
.dt{width:100%;border-collapse:collapse;}
.dt th{padding:11px 18px;font-size:.67rem;font-weight:700;letter-spacing:1.5px;text-transform:uppercase;color:var(--txt3);background:rgba(255,255,255,0.02);border-bottom:1px solid var(--bord);text-align:left;}
.dt td{padding:13px 18px;font-size:.84rem;border-bottom:1px solid rgba(255,255,255,0.03);vertical-align:middle;color:var(--txt);}
.dt tr:last-child td{border-bottom:none;}
.dt tr:hover td{background:rgba(255,255,255,0.02);}
.id-badge{font-family:'Syne',sans-serif;font-weight:700;color:var(--gold2);font-size:.82rem;}
/* PENDING CARDS */
.pc{display:flex;align-items:flex-start;gap:14px;padding:14px 18px;border-bottom:1px solid var(--bord);transition:background .15s;}
.pc:last-child{border-bottom:none;}
.pc:hover{background:rgba(255,255,255,0.02);}
.pc-av{width:38px;height:38px;border-radius:10px;background:linear-gradient(135deg,var(--s3),var(--wine));display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:800;font-size:.88rem;color:var(--txt);flex-shrink:0;}
.pc-id{font-size:.7rem;font-weight:700;color:var(--gold2);letter-spacing:.5px;}
.pc-name{font-weight:600;color:var(--txt);font-size:.87rem;}
.pc-email{font-size:.74rem;color:var(--txt3);}
.pc-total{font-family:'Syne',sans-serif;font-weight:700;color:var(--txt);white-space:nowrap;font-size:.88rem;}
.btn-accept{background:rgba(139,0,0,0.15);border:1px solid rgba(139,0,0,0.3);color:rgba(255,160,160,0.9);border-radius:9px;padding:7px 14px;font-size:.76rem;font-weight:600;cursor:pointer;transition:all .2s;white-space:nowrap;}
.btn-accept:hover{background:var(--wine2);color:#fff;border-color:var(--wine2);}
/* PRODUCTS GRID */
.prod-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px;padding:16px;}
.pcard{background:var(--s3);border:1px solid var(--bord);border-radius:12px;overflow:hidden;transition:all .25s;}
.pcard:hover{transform:translateY(-3px);box-shadow:0 14px 32px rgba(0,0,0,0.3);border-color:var(--bord2);}
.pcard-img{width:100%;height:140px;object-fit:cover;display:block;}
.pcard-body{padding:13px;}
.pcard-cat{background:rgba(139,0,0,0.15);color:rgba(255,160,160,0.8);border-radius:50px;padding:2px 10px;font-size:.64rem;font-weight:700;letter-spacing:.8px;text-transform:uppercase;display:inline-block;margin-bottom:7px;}
.pcard-name{font-weight:700;font-size:.87rem;color:var(--txt);margin-bottom:4px;}
.pcard-price{font-family:'Syne',sans-serif;font-size:1rem;font-weight:700;color:var(--gold2);}
.pcard-actions{display:flex;gap:6px;margin-top:10px;}
.btn-edit{background:rgba(59,130,246,0.1);color:#60a5fa;border:1px solid rgba(59,130,246,0.2);border-radius:8px;padding:6px 12px;font-size:.74rem;font-weight:600;cursor:pointer;flex:1;transition:all .2s;}
.btn-edit:hover{background:rgba(59,130,246,0.2);}
.btn-del{background:rgba(239,68,68,0.1);color:#f87171;border:1px solid rgba(239,68,68,0.2);border-radius:8px;padding:6px 10px;font-size:.74rem;cursor:pointer;transition:all .2s;}
.btn-del:hover{background:rgba(239,68,68,0.2);}
.toggle-chip{font-size:.68rem;padding:3px 9px;border-radius:20px;font-weight:700;cursor:pointer;border:none;transition:all .2s;}
.toggle-chip.on{background:rgba(16,185,129,0.12);color:#34d399;}
.toggle-chip.off{background:rgba(239,68,68,0.12);color:#f87171;}
/* MODAL */
.modal-content{background:var(--s2);border:1px solid var(--bord);border-radius:18px;color:var(--txt);}
.modal-header{border-bottom:1px solid var(--bord);padding:20px 24px;}
.modal-title{font-family:'Syne',sans-serif;font-weight:700;color:var(--txt);}
.modal-body{padding:22px 24px;}
.modal-footer{border-top:1px solid var(--bord);padding:16px 24px;}
.btn-close-white{filter:invert(1);}
.form-label{font-size:.7rem;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:var(--txt3);margin-bottom:7px;}
.form-control,.form-select{background:rgba(255,255,255,0.04);border:1px solid var(--bord);border-radius:10px;color:var(--txt);padding:11px 14px;font-family:'DM Sans',sans-serif;font-size:.88rem;transition:all .2s;}
.form-control:focus,.form-select:focus{background:rgba(255,255,255,0.07);border-color:var(--wine2);color:var(--txt);box-shadow:0 0 0 3px rgba(139,0,0,0.12);}
.form-control::placeholder{color:var(--txt3);}
.form-select option{background:var(--s2);}
.form-check-input{background:rgba(255,255,255,0.08);border-color:var(--bord2);}
.form-check-input:checked{background-color:var(--wine2);border-color:var(--wine2);}
/* BTN WINE */
.btn-wine{background:linear-gradient(135deg,var(--wine),var(--wine2));border:none;color:#fff;border-radius:10px;padding:10px 22px;font-family:'DM Sans',sans-serif;font-size:.85rem;font-weight:600;cursor:pointer;transition:all .2s;}
.btn-wine:hover{transform:translateY(-1px);box-shadow:0 8px 20px rgba(139,0,0,0.35);color:#fff;}
/* CLIENTS */
.av-circle{width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,var(--wine),var(--wine2));display:inline-flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:800;font-size:.82rem;color:#fff;}
/* EMPTY */
.empty{padding:44px;text-align:center;color:var(--txt3);}
.empty i{font-size:2.4rem;margin-bottom:12px;display:block;}
/* GRID 2 */
.g2{display:grid;grid-template-columns:1fr 1fr;gap:18px;}
/* RESPONSIVE */
@media(max-width:1100px){.stats-grid{grid-template-columns:repeat(2,1fr);}.g2{grid-template-columns:1fr;}}
@media(max-width:768px){.sidebar{transform:translateX(-100%);}.main{margin-left:0;}.tab-btn span{display:none;}}
</style>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar" id="sb">
  <div class="sb-head">
    <div class="sb-brand">
      <div class="sb-icon">🎂</div>
      <div class="sb-brand-text">
        <h2>Dulce Delicias</h2>
        <span>Panel Administrativo</span>
      </div>
    </div>
  </div>
  <nav class="sb-body">
    <div class="sb-section">Principal</div>
    <button class="sb-link active" id="sl-inicio" onclick="showTab('inicio',this)"><i class="bi bi-grid-fill"></i>Dashboard<?php if($stats['pendientes']>0): ?><span class="sb-badge"><?=$stats['pendientes']?></span><?php endif;?></button>
    <button class="sb-link" id="sl-pedidos" onclick="showTab('pedidos',this)"><i class="bi bi-bag-fill"></i>Pedidos</button>
    <div class="sb-section">Catálogo</div>
    <button class="sb-link" id="sl-productos" onclick="showTab('productos',this)"><i class="bi bi-cake2-fill"></i>Productos</button>
    <div class="sb-section">Clientes</div>
    <button class="sb-link" id="sl-clientes" onclick="showTab('clientes',this)"><i class="bi bi-people-fill"></i>Directorio</button>
    <?php if(isSuperAdmin()): ?>
    <div class="sb-section">Sistema</div>
    <button class="sb-link" id="sl-usuarios" onclick="showTab('usuarios',this)"><i class="bi bi-shield-fill"></i>Usuarios</button>
    <?php endif; ?>
    <div class="sb-section">Config</div>
    <a href="?toggle_tema=1" class="sb-link"><i class="bi bi-<?=$tema==='oscuro'?'sun':'moon'?>-fill"></i><?=$tema==='oscuro'?'Modo Claro':'Modo Oscuro'?></a>
  </nav>
  <div class="sb-foot">
    <div class="user-card">
      <div class="user-av"><?=strtoupper(substr($_SESSION['admin_nombre'],0,1))?></div>
      <div class="user-info">
        <p><?=htmlspecialchars($_SESSION['admin_nombre'])?></p>
        <span><?=htmlspecialchars($_SESSION['admin_rol'])?></span>
      </div>
      <a href="logout_admin.php" class="user-out"><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </div>
</aside>

<!-- MAIN -->
<main class="main">
  <div class="topbar">
    <div class="topbar-left">
      <h1 id="page-title">Dashboard</h1>
      <p><?=date('l, d \d\e F \d\e Y')?></p>
    </div>
    <div class="topbar-right">
      <?php if($stats['pendientes']>0): ?>
      <div class="pulse-wrap"><span class="pulse"></span><?=$stats['pendientes']?> pendiente<?=$stats['pendientes']>1?'s':''?></div>
      <?php endif; ?>
      <button class="btn-top" onclick="showTab('productos',document.getElementById('sl-productos'));abrirModalProducto()"><i class="bi bi-plus-lg"></i>Nuevo Producto</button>
    </div>
  </div>

  <div class="content">

    <?php if($msg): list($t,$m)=explode('|',$msg,2); ?>
    <div class="alert-bar <?=$t?>"><i class="bi bi-<?=$t==='success'?'check-circle-fill':($t==='warning'?'exclamation-triangle-fill':'info-circle-fill')?>"></i><?=htmlspecialchars($m)?></div>
    <?php endif; ?>

    <!-- TABS -->
    <div class="tab-bar">
      <button class="tab-btn active" id="tbtn-inicio" onclick="showTab('inicio',this)"><i class="bi bi-grid-fill"></i><span>Inicio</span></button>
      <button class="tab-btn" id="tbtn-pedidos" onclick="showTab('pedidos',this)"><i class="bi bi-bag-fill"></i><span>Pedidos</span></button>
      <button class="tab-btn" id="tbtn-productos" onclick="showTab('productos',this)"><i class="bi bi-cake2-fill"></i><span>Productos</span></button>
      <button class="tab-btn" id="tbtn-clientes" onclick="showTab('clientes',this)"><i class="bi bi-people-fill"></i><span>Clientes</span></button>
    </div>

    <!-- ══ TAB INICIO ══ -->
    <div class="tab-panel active" id="tab-inicio">
      <div class="stats-grid">
        <div class="stat-card c1"><div class="si c1"><i class="bi bi-hourglass-split"></i></div><div class="sv"><?=$stats['pendientes']?></div><div class="sl">Pedidos Pendientes</div></div>
        <div class="stat-card c2"><div class="si c2"><i class="bi bi-bag-check-fill"></i></div><div class="sv"><?=$stats['activos']?></div><div class="sl">Pedidos Activos</div></div>
        <div class="stat-card c3"><div class="si c3"><i class="bi bi-cash-stack"></i></div><div class="sv">RD$<?=number_format($stats['ingresos_mes']/1000,1)?>K</div><div class="sl">Ingresos del Mes</div></div>
        <div class="stat-card c4"><div class="si c4"><i class="bi bi-people-fill"></i></div><div class="sv"><?=$stats['clientes']?></div><div class="sl">Clientes · <?=$stats['productos']?> productos</div></div>
      </div>
      <div class="g2">
        <!-- Pendientes -->
        <div class="panel">
          <div class="ph"><div><h3><i class="bi bi-bell-fill" style="color:var(--wine2);margin-right:8px;"></i>Pedidos Pendientes</h3><p>Acepta y envía factura al cliente</p></div></div>
          <?php if(empty($pendientes)): ?>
          <div class="empty"><i class="bi bi-check-circle"></i><p style="font-size:.87rem;">Sin pedidos pendientes 🎉</p></div>
          <?php else: foreach($pendientes as $p): ?>
          <div class="pc">
            <div class="pc-av"><?=strtoupper(substr($p['cn'],0,1))?></div>
            <div style="flex:1;min-width:0;">
              <div class="pc-id">#<?=str_pad($p['id'],5,'0',STR_PAD_LEFT)?></div>
              <div class="pc-name"><?=htmlspecialchars($p['cn'])?></div>
              <div class="pc-email"><?=htmlspecialchars($p['ce'])?></div>
              <?php if($p['fecha_entrega']): ?><div style="font-size:.72rem;color:var(--txt3);margin-top:3px;"><i class="bi bi-calendar2"></i> <?=date('d/m/Y',strtotime($p['fecha_entrega']))?></div><?php endif; ?>
            </div>
            <div style="text-align:right;flex-shrink:0;">
              <div class="pc-total"><?=formatMoney((float)$p['total'])?></div>
              <button class="btn-accept mt-2" onclick="abrirModalAceptar(<?=$p['id']?>,'<?=addslashes($p['cn'])?>','<?=addslashes($p['ce'])?>','<?=formatMoney((float)$p['total'])?>')"><i class="bi bi-check2"></i> Aceptar</button>
            </div>
          </div>
          <?php endforeach; endif; ?>
        </div>
        <!-- Recientes -->
        <div class="panel">
          <div class="ph"><div><h3><i class="bi bi-clock-history" style="color:var(--gold2);margin-right:8px;"></i>Últimos Pedidos</h3></div><a href="#" onclick="showTab('pedidos',document.getElementById('tbtn-pedidos'));return false;" style="font-size:.77rem;color:var(--txt3);text-decoration:none;">Ver todos →</a></div>
          <?php if(empty($recientes)): ?>
          <div class="empty"><p style="font-size:.87rem;">Sin pedidos aún.</p></div>
          <?php else: ?>
          <table class="dt">
            <thead><tr><th>ID</th><th>Cliente</th><th>Total</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach($recientes as $r): ?>
            <tr>
              <td><span class="id-badge">#<?=str_pad($r['id'],5,'0',STR_PAD_LEFT)?></span></td>
              <td style="font-weight:600;"><?=htmlspecialchars($r['cn'])?></td>
              <td style="font-weight:600;"><?=formatMoney((float)$r['total'])?></td>
              <td><?=getStatusBadge($r['estado_produccion'])?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- ══ TAB PEDIDOS ══ -->
    <div class="tab-panel" id="tab-pedidos">
      <div class="panel">
        <div class="ph"><div><h3>Todos los Pedidos</h3><p>Historial completo</p></div></div>
        <?php if(empty($todos_pedidos)): ?>
        <div class="empty"><i class="bi bi-bag-x"></i><p>No hay pedidos registrados.</p></div>
        <?php else: ?>
        <div style="overflow-x:auto;">
        <table class="dt">
          <thead><tr><th>ID</th><th>Cliente</th><th>Fecha</th><th>Entrega</th><th>Total</th><th>Estado</th></tr></thead>
          <tbody>
          <?php foreach($todos_pedidos as $t): ?>
          <tr>
            <td><span class="id-badge">#<?=str_pad($t['id'],5,'0',STR_PAD_LEFT)?></span></td>
            <td style="font-weight:600;"><?=htmlspecialchars($t['cn'])?></td>
            <td style="color:var(--txt3);font-size:.8rem;"><?=date('d/m/Y',strtotime($t['fecha_pedido']))?></td>
            <td style="color:var(--txt3);font-size:.8rem;"><?=$t['fecha_entrega']?date('d/m/Y',strtotime($t['fecha_entrega'])):'—'?></td>
            <td style="font-weight:700;"><?=formatMoney((float)$t['total'])?></td>
            <td><?=getStatusBadge($t['estado_produccion'])?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ══ TAB PRODUCTOS ══ -->
    <div class="tab-panel" id="tab-productos">
      <div class="panel">
        <div class="ph">
          <div><h3><i class="bi bi-cake2-fill" style="color:var(--wine2);margin-right:8px;"></i>Productos</h3><p><?=count($productos)?> en total</p></div>
          <button class="btn-wine btn-sm" onclick="abrirModalProducto()"><i class="bi bi-plus-lg me-1"></i>Nuevo</button>
        </div>
        <?php if(empty($productos)): ?>
        <div class="empty"><i class="bi bi-bag-x"></i><p>Sin productos. ¡Agrega el primero!</p></div>
        <?php else: ?>
        <div class="prod-grid">
          <?php foreach($productos as $p): ?>
          <div class="pcard">
            <img src="<?=htmlspecialchars($p['imagen_url']??'')?>" class="pcard-img" onerror="this.src='https://images.unsplash.com/photo-1488477181946-6428a0291777?w=400&q=60'" alt="">
            <div class="pcard-body">
              <span class="pcard-cat"><?=htmlspecialchars($p['categoria'])?></span>
              <div class="pcard-name"><?=htmlspecialchars($p['nombre'])?></div>
              <div style="display:flex;align-items:center;justify-content:space-between;margin-top:5px;">
                <span class="pcard-price"><?=formatMoney((float)$p['precio'])?></span>
                <form method="POST" style="display:inline;"><input type="hidden" name="action_producto" value="toggle"><input type="hidden" name="producto_id" value="<?=$p['id']?>"><button type="submit" class="toggle-chip <?=$p['estado']?'on':'off'?>"><?=$p['estado']?'● Activo':'○ Inactivo'?></button></form>
              </div>
              <div class="pcard-actions">
                <button class="btn-edit" onclick="editarProducto(<?=htmlspecialchars(json_encode($p))?>)"><i class="bi bi-pencil me-1"></i>Editar</button>
                <form method="POST" onsubmit="return confirm('¿Eliminar producto?')" style="display:inline;"><input type="hidden" name="action_producto" value="eliminar"><input type="hidden" name="producto_id" value="<?=$p['id']?>"><button type="submit" class="btn-del"><i class="bi bi-trash"></i></button></form>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ══ TAB CLIENTES ══ -->
    <div class="tab-panel" id="tab-clientes">
      <div class="panel">
        <div class="ph"><div><h3><i class="bi bi-people-fill" style="color:var(--gold2);margin-right:8px;"></i>Directorio de Clientes</h3><p><?=count($clientes_all)?> registrados</p></div></div>
        <?php if(empty($clientes_all)): ?>
        <div class="empty"><i class="bi bi-people"></i><p>Sin clientes aún.</p></div>
        <?php else: ?>
        <table class="dt">
          <thead><tr><th></th><th>Nombre</th><th>Correo</th><th>Teléfono</th><th>Registro</th></tr></thead>
          <tbody>
          <?php foreach($clientes_all as $c): ?>
          <tr>
            <td><div class="av-circle"><?=strtoupper(substr($c['nombre'],0,1))?></div></td>
            <td style="font-weight:600;"><?=htmlspecialchars($c['nombre'])?></td>
            <td style="color:var(--txt3);"><?=htmlspecialchars($c['email'])?></td>
            <td style="color:var(--txt3);"><?=htmlspecialchars($c['telefono']??'—')?></td>
            <td style="color:var(--txt3);font-size:.8rem;"><?=date('d/m/Y',strtotime($c['fecha_registro']))?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>

  </div><!-- /content -->
</main>

<!-- MODAL ACEPTAR -->
<div class="modal fade" id="modalAceptar" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-envelope-check-fill me-2" style="color:var(--wine2);"></i>Aceptar Pedido y Enviar Factura</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST">
        <div class="modal-body">
          <input type="hidden" name="aceptar_pedido" value="1">
          <input type="hidden" name="pedido_id" id="m_pid">
          <div style="background:rgba(201,150,58,0.07);border:1px solid rgba(201,150,58,0.15);border-radius:10px;padding:13px 16px;margin-bottom:18px;">
            <div style="font-size:.73rem;color:var(--txt3);margin-bottom:2px;">Pedido seleccionado</div>
            <div id="m_resumen" style="font-weight:700;color:var(--txt);font-size:.92rem;"></div>
          </div>
          <label class="form-label">Correo del cliente *</label>
          <input type="email" name="correo_destino" id="m_email" class="form-control" placeholder="cliente@correo.com" required>
          <div style="font-size:.74rem;color:var(--txt3);margin-top:6px;"><i class="bi bi-info-circle me-1"></i>La factura de confirmación se enviará a este correo.</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn-wine"><i class="bi bi-send-fill me-2"></i>Aceptar y Enviar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- MODAL PRODUCTO -->
<div class="modal fade" id="modalProducto" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="mp_title"><i class="bi bi-cake2-fill me-2" style="color:var(--wine2);"></i>Nuevo Producto</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form method="POST" id="fprod">
        <div class="modal-body">
          <input type="hidden" name="action_producto" id="prod_action" value="crear">
          <input type="hidden" name="producto_id" id="prod_id">
          <div class="row g-3">
            <div class="col-md-8"><label class="form-label">Nombre *</label><input type="text" name="nombre" id="pn" class="form-control" required placeholder="Ej. Bizcocho de Chocolate"></div>
            <div class="col-md-4"><label class="form-label">Precio (RD$) *</label><input type="number" step="0.01" min="0" name="precio" id="pp" class="form-control" required placeholder="0.00"></div>
            <div class="col-md-6"><label class="form-label">Categoría</label><select name="categoria" id="pc" class="form-select"><option value="Bizcochos">🎂 Bizcochos</option><option value="Dulces">🍮 Dulces</option><option value="Salados">🥐 Salados</option><option value="Bebidas">🥤 Bebidas</option></select></div>
            <div class="col-md-6"><label class="form-label">Estado</label><div style="display:flex;align-items:center;gap:10px;margin-top:8px;"><input type="checkbox" name="estado" id="pe" class="form-check-input" checked style="width:20px;height:20px;"><label for="pe" style="color:var(--txt);font-size:.87rem;cursor:pointer;">Activo (visible para clientes)</label></div></div>
            <div class="col-12"><label class="form-label">URL de la Imagen</label><input type="url" name="imagen_url" id="pi" class="form-control" placeholder="https://..." oninput="prevImg(this.value)"></div>
            <div class="col-12" id="img-prev-wrap" style="display:none;"><img id="img-prev" src="" style="width:100%;height:180px;object-fit:cover;border-radius:10px;border:1px solid var(--bord);"></div>
            <div class="col-12"><label class="form-label">Descripción</label><textarea name="descripcion" id="pd" class="form-control" rows="3" placeholder="Describe el producto..."></textarea></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn-wine"><i class="bi bi-floppy-fill me-2"></i>Guardar Producto</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const titles={inicio:'Dashboard',pedidos:'Pedidos',productos:'Productos',clientes:'Clientes',usuarios:'Usuarios'};
function showTab(name,btn){
  document.querySelectorAll('.tab-panel').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  document.querySelectorAll('.sb-link').forEach(b=>b.classList.remove('active'));
  const panel=document.getElementById('tab-'+name);
  if(panel) panel.classList.add('active');
  document.getElementById('page-title').textContent=titles[name]||'Dashboard';
  if(btn) btn.classList.add('active');
  const sb=document.getElementById('sl-'+name);
  if(sb) sb.classList.add('active');
}
function abrirModalAceptar(id,nombre,email,total){
  document.getElementById('m_pid').value=id;
  document.getElementById('m_email').value=email;
  document.getElementById('m_resumen').textContent='#'+String(id).padStart(5,'0')+' — '+nombre+' — '+total;
  new bootstrap.Modal(document.getElementById('modalAceptar')).show();
}
function abrirModalProducto(){
  document.getElementById('prod_action').value='crear';
  document.getElementById('prod_id').value='';
  document.getElementById('fprod').reset();
  document.getElementById('pe').checked=true;
  document.getElementById('img-prev-wrap').style.display='none';
  document.getElementById('mp_title').innerHTML='<i class="bi bi-cake2-fill me-2" style="color:var(--wine2);"></i>Nuevo Producto';
  new bootstrap.Modal(document.getElementById('modalProducto')).show();
}
function editarProducto(p){
  document.getElementById('prod_action').value='editar';
  document.getElementById('prod_id').value=p.id;
  document.getElementById('pn').value=p.nombre;
  document.getElementById('pp').value=p.precio;
  document.getElementById('pc').value=p.categoria;
  document.getElementById('pd').value=p.descripcion||'';
  document.getElementById('pi').value=p.imagen_url||'';
  document.getElementById('pe').checked=p.estado==1;
  document.getElementById('mp_title').innerHTML='<i class="bi bi-pencil-fill me-2" style="color:var(--wine2);"></i>Editar Producto';
  if(p.imagen_url){document.getElementById('img-prev').src=p.imagen_url;document.getElementById('img-prev-wrap').style.display='block';}
  new bootstrap.Modal(document.getElementById('modalProducto')).show();
}
function prevImg(url){
  const w=document.getElementById('img-prev-wrap'),i=document.getElementById('img-prev');
  if(url.startsWith('http')){i.src=url;w.style.display='block';}else{w.style.display='none';}
}
<?php if($msg): ?>
showTab('productos',document.getElementById('tbtn-productos'));
document.getElementById('sl-productos').classList.add('active');
document.getElementById('sl-inicio').classList.remove('active');
<?php endif; ?>
</script>
</body>
</html>
