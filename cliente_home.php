<?php
require_once 'config/db.php';
require_once 'includes/session.php';
checkLogin('cliente');
$nombre    = htmlspecialchars($_SESSION['cliente_nombre']);
$cid       = $_SESSION['cliente_id'];
$cemail    = htmlspecialchars($_SESSION['cliente_email'] ?? '');
$productos = $pdo->query("SELECT * FROM productos WHERE estado=1 ORDER BY categoria,nombre")->fetchAll();
$cats      = array_unique(array_column($productos,'categoria'));
$mis_pedidos = $pdo->prepare("SELECT * FROM pedidos WHERE cliente_id=? ORDER BY fecha_pedido DESC LIMIT 6");
$mis_pedidos->execute([$cid]); $mis_pedidos = $mis_pedidos->fetchAll();
$msg = '';
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['hacer_pedido'])) {
    $fecha=$_POST['fecha_entrega']??''; $notas=trim($_POST['notas']??'');
    $pids=$_POST['producto_id']??[]; $cants=$_POST['cantidad']??[]; $especs=$_POST['especificaciones']??[];
    if (!empty($pids) && $fecha) {
        try {
            $pdo->beginTransaction(); $total=0; $items=[];
            foreach($pids as $i=>$pid) {
                if(!$pid) continue;
                $s=$pdo->prepare("SELECT precio FROM productos WHERE id=?"); $s->execute([$pid]);
                $precio=(float)$s->fetchColumn(); $cant=(int)($cants[$i]??1); $sub=$precio*$cant; $total+=$sub;
                $items[]=[$pid,$cant,$precio,$sub,$especs[$i]??''];
            }
            $pdo->prepare("INSERT INTO pedidos(cliente_id,fecha_entrega,total,notas) VALUES(?,?,?,?)")->execute([$cid,$fecha,$total,$notas]);
            $nid=$pdo->lastInsertId();
            $s2=$pdo->prepare("INSERT INTO detalles_pedido(pedido_id,producto_id,cantidad,precio_unitario,subtotal,especificaciones) VALUES(?,?,?,?,?,?)");
            foreach($items as $it) $s2->execute([$nid,$it[0],$it[1],$it[2],$it[3],$it[4]]);
            $pdo->commit(); $msg='ok|Pedido enviado. Te confirmaremos pronto por correo.';
            $mis_pedidos=$pdo->prepare("SELECT * FROM pedidos WHERE cliente_id=? ORDER BY fecha_pedido DESC LIMIT 6");
            $mis_pedidos->execute([$cid]); $mis_pedidos=$mis_pedidos->fetchAll();
        } catch(Exception $e){$pdo->rollBack(); $msg='err|Error al enviar. Inténtalo de nuevo.';}
    } else { $msg='err|Selecciona al menos un producto y la fecha.'; }
}
$pj=json_encode(array_column($productos,'precio','id'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Dulce Delicias</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=SF+Pro+Display:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;1,400;1,500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
/* ══ RESET & BASE ══ */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
:root{
  --black:#000;--white:#fff;--gray-100:#f5f5f7;--gray-200:#e8e8ed;
  --gray-300:#d2d2d7;--gray-500:#86868b;--gray-600:#6e6e73;
  --gray-800:#1d1d1f;--gray-900:#0a0a0a;
  --wine:#8B0000;--wine2:#A0001A;--gold:#C9963A;
  --font:-apple-system,BlinkMacSystemFont,'SF Pro Display','Playfair Display',sans-serif;
  --transition:cubic-bezier(0.25,0.46,0.45,0.94);
}
html{scroll-behavior:smooth;font-size:17px;}
body{font-family:var(--font);background:var(--white);color:var(--gray-800);overflow-x:hidden;-webkit-font-smoothing:antialiased;}
a{text-decoration:none;color:inherit;}
img{display:block;width:100%;}
/* ══ SCROLLBAR ══ */
::-webkit-scrollbar{width:0;}

/* ══ NAV ══ */
.nav{
  position:fixed;top:0;left:0;right:0;z-index:999;
  height:48px;display:flex;align-items:center;justify-content:space-between;
  padding:0 22px;
  background:rgba(255,255,255,0.85);
  backdrop-filter:saturate(180%) blur(20px);
  -webkit-backdrop-filter:saturate(180%) blur(20px);
  border-bottom:0.5px solid rgba(0,0,0,0.12);
  transition:background 0.3s var(--transition);
}
.nav.dark{background:rgba(29,29,31,0.85);border-color:rgba(255,255,255,0.12);}
.nav.dark .nav-link{color:rgba(255,255,255,0.7);}
.nav.dark .nav-brand{color:#fff;}
.nav.dark .nav-user{color:rgba(255,255,255,0.6);}
.nav-brand{font-size:.88rem;font-weight:600;letter-spacing:-.2px;color:var(--gray-800);transition:color .3s;}
.nav-links{display:flex;gap:22px;list-style:none;}
.nav-link{font-size:.76rem;color:var(--gray-600);font-weight:400;transition:color .2s;letter-spacing:.1px;}
.nav-link:hover{color:var(--gray-800);}
.nav-right{display:flex;align-items:center;gap:14px;}
.nav-user{font-size:.76rem;color:var(--gray-600);}
.btn-nav{background:var(--gray-800);color:#fff;border:none;border-radius:980px;padding:6px 14px;font-size:.76rem;font-weight:500;cursor:pointer;transition:all .2s;letter-spacing:-.1px;}
.btn-nav:hover{background:var(--gray-900);}
.btn-nav-out{background:transparent;border:none;color:var(--gray-600);font-size:.76rem;cursor:pointer;padding:6px 0;transition:color .2s;}
.btn-nav-out:hover{color:var(--gray-800);}
@media(max-width:768px){.nav-links,.nav-user{display:none;}.nav{padding:0 16px;}}

/* ══ HERO ══ */
.hero{
  min-height:100vh;
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  text-align:center;padding:48px 20px 80px;
  background:var(--white);
  position:relative;overflow:hidden;
}
.hero-bg{
  position:absolute;inset:0;z-index:0;
  background:
    radial-gradient(ellipse 80% 60% at 50% 100%,rgba(139,0,0,0.04),transparent),
    radial-gradient(ellipse 60% 40% at 20% 50%,rgba(201,150,58,0.03),transparent);
}
.hero-eyebrow{
  font-size:.88rem;font-weight:600;
  background:linear-gradient(135deg,var(--wine),var(--gold));
  -webkit-background-clip:text;-webkit-text-fill-color:transparent;
  letter-spacing:.5px;text-transform:uppercase;
  margin-bottom:16px;position:relative;z-index:1;
  animation:fadeUp .8s var(--transition) both;
}
.hero-title{
  font-size:clamp(3.5rem,8vw,6.5rem);font-weight:700;
  letter-spacing:-.04em;line-height:1.04;color:var(--gray-800);
  margin-bottom:20px;position:relative;z-index:1;
  animation:fadeUp .8s .1s var(--transition) both;
}
.hero-title em{font-style:italic;font-weight:400;color:var(--wine);font-family:'Playfair Display',serif;}
.hero-sub{
  font-size:clamp(1rem,2.5vw,1.3rem);font-weight:300;
  color:var(--gray-500);line-height:1.55;max-width:560px;
  margin:0 auto 40px;position:relative;z-index:1;
  animation:fadeUp .8s .2s var(--transition) both;
}
.hero-actions{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;position:relative;z-index:1;animation:fadeUp .8s .3s var(--transition) both;}
.btn-primary{
  background:var(--gray-800);color:#fff;border:none;
  border-radius:980px;padding:13px 28px;
  font-size:.95rem;font-weight:500;letter-spacing:-.1px;
  cursor:pointer;transition:all .25s var(--transition);
  display:inline-flex;align-items:center;gap:7px;
}
.btn-primary:hover{background:var(--gray-900);transform:scale(1.02);}
.btn-ghost{
  background:transparent;color:var(--wine);border:none;
  border-radius:980px;padding:13px 28px;
  font-size:.95rem;font-weight:500;letter-spacing:-.1px;
  cursor:pointer;transition:all .25s;
  display:inline-flex;align-items:center;gap:6px;
}
.btn-ghost:hover{background:rgba(139,0,0,0.05);}
/* Hero product strip */
.hero-strip{
  position:relative;z-index:1;margin-top:64px;width:100%;
  animation:fadeUp .8s .5s var(--transition) both;
}
.hero-strip-inner{
  display:flex;gap:16px;justify-content:center;flex-wrap:wrap;
}
.hero-product-chip{
  display:flex;align-items:center;gap:10px;
  background:var(--gray-100);border-radius:16px;
  padding:10px 16px;cursor:pointer;
  transition:all .25s var(--transition);border:1px solid transparent;
}
.hero-product-chip:hover{background:#fff;border-color:var(--gray-300);transform:translateY(-2px);box-shadow:0 8px 24px rgba(0,0,0,0.08);}
.chip-img{width:44px;height:44px;border-radius:10px;object-fit:cover;flex-shrink:0;}
.chip-name{font-size:.82rem;font-weight:600;color:var(--gray-800);}
.chip-price{font-size:.76rem;color:var(--wine);font-weight:500;}
@keyframes fadeUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:none;}}

/* ══ SECTION BASE ══ */
.section{padding:120px 0;}
.container{max-width:1080px;margin:0 auto;padding:0 22px;}
.section-label{font-size:.78rem;font-weight:600;letter-spacing:2px;text-transform:uppercase;color:var(--wine);margin-bottom:10px;}
.section-title{font-size:clamp(2rem,4vw,3.2rem);font-weight:700;letter-spacing:-.03em;line-height:1.1;color:var(--gray-800);margin-bottom:16px;}
.section-title em{font-style:italic;font-weight:400;color:var(--wine);font-family:'Playfair Display',serif;}
.section-body{font-size:1rem;color:var(--gray-500);line-height:1.7;max-width:460px;}

/* ══ BENTO GRID (About) ══ */
.bento{display:grid;grid-template-columns:repeat(3,1fr);grid-template-rows:auto auto;gap:12px;}
.bento-card{
  background:var(--gray-100);border-radius:24px;
  padding:32px;overflow:hidden;position:relative;
  transition:transform .3s var(--transition);
}
.bento-card:hover{transform:scale(1.01);}
.bento-card.span2{grid-column:span 2;}
.bento-card.dark{background:var(--gray-800);color:#fff;}
.bento-card.wine{background:linear-gradient(145deg,var(--wine),#5a0015);color:#fff;}
.bento-card.tall{grid-row:span 2;}
.bento-card img{width:100%;height:220px;object-fit:cover;border-radius:14px;margin-bottom:20px;}
.bento-num{font-size:3.5rem;font-weight:700;letter-spacing:-.04em;line-height:1;margin-bottom:6px;}
.bento-label{font-size:.82rem;opacity:.6;letter-spacing:.5px;text-transform:uppercase;}
.bento-h{font-size:1.2rem;font-weight:600;letter-spacing:-.02em;margin-bottom:8px;}
.bento-p{font-size:.87rem;opacity:.6;line-height:1.6;}
.bento-emoji{font-size:2.4rem;margin-bottom:16px;display:block;}
@media(max-width:768px){.bento{grid-template-columns:1fr;}.bento-card.span2,.bento-card.tall{grid-column:auto;grid-row:auto;}}

/* ══ CATALOG ══ */
.catalog-section{background:var(--gray-100);padding:100px 0;}
.section-center{text-align:center;margin-bottom:52px;}
.section-center .section-body{margin:0 auto;}
.filter-bar{display:flex;gap:6px;justify-content:center;flex-wrap:wrap;margin-bottom:44px;}
.filter-btn{
  background:#fff;border:0.5px solid var(--gray-300);color:var(--gray-600);
  border-radius:980px;padding:7px 18px;font-size:.82rem;font-weight:500;
  cursor:pointer;transition:all .2s;
}
.filter-btn:hover{border-color:var(--gray-800);color:var(--gray-800);}
.filter-btn.on{background:var(--gray-800);color:#fff;border-color:var(--gray-800);}
/* Products grid */
.products-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:3px;}
.pcard{
  background:#fff;position:relative;overflow:hidden;
  cursor:pointer;transition:all .35s var(--transition);
}
.pcard::after{content:'';position:absolute;inset:0;background:rgba(0,0,0,0);transition:background .3s;}
.pcard:hover::after{background:rgba(0,0,0,0.03);}
.pcard:hover .pcard-img{transform:scale(1.04);}
.pcard:hover .pcard-cta{opacity:1;transform:translateY(0);}
.pcard-img-wrap{overflow:hidden;height:260px;}
.pcard-img{width:100%;height:100%;object-fit:cover;transition:transform .5s var(--transition);}
.pcard-body{padding:20px 20px 24px;}
.pcard-cat{font-size:.7rem;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--gray-500);margin-bottom:6px;}
.pcard-name{font-size:1.05rem;font-weight:600;letter-spacing:-.02em;color:var(--gray-800);margin-bottom:4px;}
.pcard-desc{font-size:.82rem;color:var(--gray-500);line-height:1.5;margin-bottom:12px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;}
.pcard-price{font-size:.95rem;font-weight:600;color:var(--wine);letter-spacing:-.01em;}
.pcard-cta{
  position:absolute;bottom:0;left:0;right:0;
  background:rgba(255,255,255,0.96);
  backdrop-filter:blur(10px);
  padding:14px 20px;
  display:flex;align-items:center;justify-content:space-between;
  opacity:0;transform:translateY(8px);
  transition:all .3s var(--transition);
  border-top:0.5px solid var(--gray-200);
}
.cta-price{font-size:.9rem;font-weight:600;color:var(--gray-800);}
.cta-btn{background:var(--gray-800);color:#fff;border:none;border-radius:980px;padding:7px 16px;font-size:.78rem;font-weight:500;cursor:pointer;transition:background .2s;}
.cta-btn:hover{background:var(--gray-900);}

/* ══ FEATURED (big section) ══ */
.featured{background:var(--gray-900);padding:0;overflow:hidden;}
.featured-inner{display:grid;grid-template-columns:1fr 1fr;min-height:620px;}
.feat-left{display:flex;flex-direction:column;justify-content:center;padding:80px 60px;color:#fff;}
.feat-eyebrow{font-size:.78rem;font-weight:600;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:20px;}
.feat-title{font-size:clamp(2.4rem,4vw,3.8rem);font-weight:700;letter-spacing:-.04em;line-height:1.06;margin-bottom:20px;}
.feat-title em{font-style:italic;font-weight:400;font-family:'Playfair Display',serif;color:rgba(255,255,255,.6);}
.feat-body{font-size:1rem;color:rgba(255,255,255,.5);line-height:1.7;max-width:380px;margin-bottom:36px;}
.feat-right{position:relative;overflow:hidden;}
.feat-right img{width:100%;height:100%;object-fit:cover;transition:transform 8s linear;}
.featured:hover .feat-right img{transform:scale(1.04);}
.feat-right::before{content:'';position:absolute;inset:0;background:linear-gradient(90deg,rgba(10,10,10,0.4),transparent);z-index:1;}
@media(max-width:900px){.featured-inner{grid-template-columns:1fr;}.feat-right{height:300px;}.feat-left{padding:52px 28px;}}

/* ══ ORDER SECTION ══ */
.order-section{background:#fff;padding:100px 0;}
.order-wrap{max-width:640px;margin:0 auto;padding:0 22px;}
.order-header{text-align:center;margin-bottom:52px;}
.order-card{background:var(--gray-100);border-radius:24px;padding:40px;}
.o-label{font-size:.71rem;font-weight:600;letter-spacing:1.2px;text-transform:uppercase;color:var(--gray-500);display:block;margin-bottom:8px;}
.o-input{
  width:100%;background:#fff;border:0.5px solid var(--gray-300);
  border-radius:12px;padding:13px 16px;color:var(--gray-800);
  font-family:var(--font);font-size:.93rem;outline:none;
  transition:all .2s;-webkit-appearance:none;
}
.o-input:focus{border-color:var(--gray-800);box-shadow:0 0 0 3px rgba(0,0,0,0.06);}
.o-input::placeholder{color:var(--gray-300);}
.o-input option{background:#fff;}
.item-row{background:#fff;border-radius:14px;padding:14px 16px;margin-bottom:8px;border:0.5px solid var(--gray-200);}
.btn-add-row{
  width:100%;background:transparent;border:0.5px dashed var(--gray-300);
  border-radius:12px;padding:12px;color:var(--gray-500);
  font-family:var(--font);font-size:.85rem;cursor:pointer;
  transition:all .2s;margin-top:6px;
}
.btn-add-row:hover{border-color:var(--gray-600);color:var(--gray-800);}
.btn-rm{background:none;border:none;color:var(--gray-300);cursor:pointer;font-size:1rem;transition:color .2s;padding:4px;}
.btn-rm:hover{color:#ef4444;}
.total-row{
  display:flex;justify-content:space-between;align-items:center;
  padding:20px 0;border-top:0.5px solid var(--gray-200);margin-top:6px;
}
.total-label{font-size:.82rem;color:var(--gray-500);text-transform:uppercase;letter-spacing:1px;}
.total-val{font-size:1.6rem;font-weight:700;color:var(--gray-800);letter-spacing:-.03em;}
.btn-order{
  width:100%;background:var(--gray-800);color:#fff;border:none;
  border-radius:14px;padding:16px;
  font-family:var(--font);font-size:.95rem;font-weight:600;
  cursor:pointer;transition:all .28s var(--transition);letter-spacing:-.01em;
  display:flex;align-items:center;justify-content:center;gap:8px;
}
.btn-order:hover{background:var(--gray-900);transform:scale(1.01);}

/* ══ MY ORDERS ══ */
.orders-section{background:var(--gray-100);padding:80px 0;}
.olist{max-width:700px;margin:0 auto;padding:0 22px;}
.o-row{
  display:flex;align-items:center;gap:16px;
  background:#fff;border-radius:16px;padding:16px 20px;
  margin-bottom:8px;border:0.5px solid var(--gray-200);
  transition:all .2s;
}
.o-row:hover{border-color:var(--gray-300);box-shadow:0 4px 16px rgba(0,0,0,0.05);}
.o-id{font-size:.78rem;font-weight:700;color:var(--wine);min-width:76px;letter-spacing:.3px;}
.o-info{flex:1;}
.o-client{font-size:.88rem;font-weight:600;color:var(--gray-800);}
.o-date{font-size:.76rem;color:var(--gray-500);}
.o-total{font-size:.9rem;font-weight:700;color:var(--gray-800);white-space:nowrap;}
.status-chip{padding:4px 12px;border-radius:980px;font-size:.71rem;font-weight:600;white-space:nowrap;}

/* ══ CONTACT ══ */
.contact-section{background:#fff;padding:100px 0;}
.contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:60px;max-width:900px;margin:0 auto;padding:0 22px;}
.c-info-list{display:flex;flex-direction:column;gap:10px;margin-top:28px;}
.c-info-item{display:flex;align-items:flex-start;gap:14px;padding:16px;background:var(--gray-100);border-radius:14px;transition:background .2s;}
.c-info-item:hover{background:var(--gray-200);}
.c-icon{width:36px;height:36px;background:var(--gray-800);border-radius:10px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:.9rem;flex-shrink:0;}
.c-title{font-size:.82rem;font-weight:600;color:var(--gray-800);margin-bottom:2px;}
.c-val{font-size:.8rem;color:var(--gray-500);line-height:1.5;}
.cf-card{background:var(--gray-100);border-radius:24px;padding:32px;}
.cf-card h3{font-size:1.2rem;font-weight:600;letter-spacing:-.02em;color:var(--gray-800);margin-bottom:4px;}
.cf-card p{font-size:.84rem;color:var(--gray-500);margin-bottom:24px;}
.cf-field{width:100%;background:#fff;border:0.5px solid var(--gray-300);border-radius:12px;padding:12px 14px;font-family:var(--font);font-size:.88rem;color:var(--gray-800);outline:none;transition:all .2s;-webkit-appearance:none;margin-bottom:10px;}
.cf-field:focus{border-color:var(--gray-800);}
.cf-field::placeholder{color:var(--gray-300);}
.btn-cf{background:var(--gray-800);color:#fff;border:none;border-radius:12px;padding:12px 24px;font-family:var(--font);font-size:.88rem;font-weight:600;cursor:pointer;transition:all .25s;display:flex;align-items:center;gap:7px;}
.btn-cf:hover{background:var(--gray-900);transform:scale(1.01);}
@media(max-width:768px){.contact-grid{grid-template-columns:1fr;gap:32px;}}

/* ══ MAP ══ */
.map-section{padding:0;position:relative;}
.map-label-card{position:absolute;bottom:32px;left:32px;z-index:10;background:rgba(255,255,255,0.92);backdrop-filter:blur(20px);border-radius:18px;padding:18px 22px;box-shadow:0 4px 24px rgba(0,0,0,0.1);min-width:200px;}
.map-label-card h4{font-size:.97rem;font-weight:600;color:var(--gray-800);margin-bottom:8px;letter-spacing:-.01em;}
.mci{display:flex;align-items:center;gap:7px;font-size:.78rem;color:var(--gray-500);margin-bottom:4px;}
.mci i{color:var(--wine);}
@media(max-width:600px){.map-label-card{position:static;border-radius:0;}}

/* ══ FOOTER ══ */
.footer{background:var(--gray-100);border-top:0.5px solid var(--gray-300);padding:48px 0 28px;}
.footer-grid{display:grid;grid-template-columns:1.5fr 1fr 1fr;gap:40px;margin-bottom:40px;}
.fb{font-size:1.05rem;font-weight:600;color:var(--gray-800);letter-spacing:-.02em;margin-bottom:8px;}
.fd{font-size:.78rem;color:var(--gray-500);line-height:1.7;max-width:220px;}
.soc-row{display:flex;gap:8px;margin-top:14px;}
.soc{width:30px;height:30px;border-radius:8px;background:var(--gray-200);border:none;color:var(--gray-600);display:flex;align-items:center;justify-content:center;font-size:.82rem;cursor:pointer;transition:all .2s;text-decoration:none;}
.soc:hover{background:var(--gray-300);color:var(--gray-800);}
.fc h5{font-size:.68rem;font-weight:600;letter-spacing:1.5px;text-transform:uppercase;color:var(--gray-500);margin-bottom:12px;}
.fc a{display:block;font-size:.8rem;color:var(--gray-600);margin-bottom:8px;transition:color .2s;}
.fc a:hover{color:var(--gray-800);}
.footer-hr{border:none;border-top:0.5px solid var(--gray-300);margin-bottom:20px;}
.footer-bottom{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;}
.footer-bottom p{font-size:.74rem;color:var(--gray-500);}
@media(max-width:768px){.footer-grid{grid-template-columns:1fr 1fr;}.footer-bottom{flex-direction:column;align-items:flex-start;}}

/* ══ TOAST ══ */
.toast{
  position:fixed;bottom:28px;right:28px;z-index:9999;
  background:rgba(29,29,31,0.92);backdrop-filter:blur(20px);
  color:#fff;border-radius:14px;padding:14px 18px;
  font-size:.84rem;display:flex;align-items:center;gap:9px;
  box-shadow:0 8px 32px rgba(0,0,0,0.2);
  animation:toastIn .35s var(--transition);max-width:360px;
}
.toast.ok{background:rgba(0,0,0,0.88);}
.toast.err{background:rgba(220,38,38,0.9);}
@keyframes toastIn{from{opacity:0;transform:translateY(12px);}to{opacity:1;transform:none;}}

/* ══ SCROLL REVEAL ══ */
.sr{opacity:0;transform:translateY(28px);transition:opacity .7s var(--transition),transform .7s var(--transition);}
.sr.in{opacity:1;transform:none;}
.sr-l{opacity:0;transform:translateX(-28px);transition:opacity .7s var(--transition),transform .7s var(--transition);}
.sr-l.in{opacity:1;transform:none;}
.sr-r{opacity:0;transform:translateX(28px);transition:opacity .7s var(--transition),transform .7s var(--transition);}
.sr-r.in{opacity:1;transform:none;}
.d1{transition-delay:.1s;}.d2{transition-delay:.15s;}.d3{transition-delay:.2s;}.d4{transition-delay:.25s;}.d5{transition-delay:.3s;}
</style>
</head>
<body>

<?php if($msg): list($t,$m)=explode('|',$msg,2); ?>
<div class="toast <?=$t?>" id="toast">
  <i class="bi bi-<?=$t==='ok'?'check-circle-fill':'exclamation-circle-fill'?>"></i>
  <?=htmlspecialchars($m)?>
</div>
<?php endif; ?>

<!-- NAV -->
<nav class="nav dark" id="nav">
  <a href="#" class="nav-brand">Dulce Delicias</a>
  <ul class="nav-links">
    <li><a href="#sobre-nosotros" class="nav-link">Nosotros</a></li>
    <li><a href="#catalogo" class="nav-link">Catálogo</a></li>
    <li><a href="#pedido" class="nav-link">Pedidos</a></li>
    <li><a href="#mis-pedidos" class="nav-link">Mis Pedidos</a></li>
    <li><a href="#contacto" class="nav-link">Contacto</a></li>
  </ul>
  <div class="nav-right">
    <span class="nav-user d-none d-lg-inline"><?=$nombre?></span>
    <button class="btn-nav" onclick="document.getElementById('pedido').scrollIntoView({behavior:'smooth'})">Ordenar</button>
    <button class="btn-nav-out" onclick="location.href='logout_cliente.php'"><i class="bi bi-box-arrow-right"></i></button>
  </div>
</nav>

<!-- ══ HERO ══ -->
<section class="hero" id="inicio">
  <div class="hero-bg"></div>
  <div class="hero-eyebrow">🎂 Repostería Artesanal · Santo Domingo, RD</div>
  <h1 class="hero-title">
    Hecho con<br><em>amor</em> para<br>cada momento.
  </h1>
  <p class="hero-sub">Bizcochos, dulces y delicias dominicanas elaboradas a mano. Para las ocasiones que más importan.</p>
  <div class="hero-actions">
    <button class="btn-primary" onclick="document.getElementById('catalogo').scrollIntoView({behavior:'smooth'})">
      Explorar el catálogo <i class="bi bi-arrow-right"></i>
    </button>
    <button class="btn-ghost" onclick="document.getElementById('pedido').scrollIntoView({behavior:'smooth'})">
      Hacer un pedido
    </button>
  </div>
  <!-- Product chips -->
  <div class="hero-strip">
    <div class="hero-strip-inner">
      <?php foreach(array_slice($productos,0,4) as $p): ?>
      <div class="hero-product-chip" onclick="addToOrder(<?=$p['id']?>)">
        <img src="<?=htmlspecialchars($p['imagen_url']??'')?>" class="chip-img" onerror="this.src='https://images.unsplash.com/photo-1488477181946-6428a0291777?w=200'" alt="">
        <div>
          <div class="chip-name"><?=htmlspecialchars($p['nombre'])?></div>
          <div class="chip-price">RD$ <?=number_format((float)$p['precio'],0,'.',',')?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ ABOUT — BENTO GRID ══ -->
<section class="section" id="sobre-nosotros">
  <div class="container">
    <div class="sr" style="margin-bottom:52px;">
      <div class="section-label">Quiénes somos</div>
      <h2 class="section-title">Tradición en cada<br><em>bocado</em></h2>
    </div>
    <div class="bento sr">
      <div class="bento-card wine span2">
        <img src="https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=900&q=85" alt="Dulce Delicias" style="height:240px;">
        <div class="bento-h" style="color:#fff;">Repostería Artesanal Dominicana</div>
        <div class="bento-p" style="color:rgba(255,255,255,.6);">Cada pieza elaborada con ingredientes frescos, recetas tradicionales y el cariño que merece cada ocasión especial.</div>
      </div>
      <div class="bento-card dark tall">
        <span class="bento-emoji">🌿</span>
        <div class="bento-num" style="color:#fff;">100%</div>
        <div class="bento-label" style="color:rgba(255,255,255,.4);">Artesanal</div>
      </div>
      <div class="bento-card">
        <span class="bento-emoji">🎨</span>
        <div class="bento-h">Diseño a tu medida</div>
        <div class="bento-p">Personaliza colores, sabores y decoración para tu evento.</div>
      </div>
      <div class="bento-card dark">
        <span class="bento-emoji">🚚</span>
        <div class="bento-h" style="color:#fff;">Entrega a tiempo</div>
        <div class="bento-p" style="color:rgba(255,255,255,.5);">Puntualidad garantizada para cada celebración.</div>
      </div>
    </div>
  </div>
</section>

<!-- ══ CATALOG ══ -->
<section class="catalog-section" id="catalogo">
  <div class="container">
    <div class="section-center sr">
      <div class="section-label">Catálogo</div>
      <h2 class="section-title">Nuestras <em>delicias</em></h2>
      <p class="section-body">Todo elaborado a mano con los mejores ingredientes. Haz clic en cualquier producto para ordenarlo.</p>
    </div>
    <div class="filter-bar sr">
      <button class="filter-btn on" onclick="filtrar('todos',this)">Todos</button>
      <?php foreach($cats as $c): ?>
      <button class="filter-btn" onclick="filtrar('<?=htmlspecialchars($c)?>',this)"><?=htmlspecialchars($c)?></button>
      <?php endforeach; ?>
    </div>
    <div class="products-grid" id="prodGrid">
      <?php foreach($productos as $p): ?>
      <div class="pcard sr" data-cat="<?=htmlspecialchars($p['categoria'])?>">
        <div class="pcard-img-wrap">
          <img src="<?=htmlspecialchars($p['imagen_url']??'')?>" class="pcard-img"
               onerror="this.src='https://images.unsplash.com/photo-1488477181946-6428a0291777?w=400'" alt="<?=htmlspecialchars($p['nombre'])?>">
        </div>
        <div class="pcard-body">
          <div class="pcard-cat"><?=htmlspecialchars($p['categoria'])?></div>
          <div class="pcard-name"><?=htmlspecialchars($p['nombre'])?></div>
          <div class="pcard-desc"><?=htmlspecialchars($p['descripcion']??'')?></div>
          <div class="pcard-price">RD$ <?=number_format((float)$p['precio'],2,'.',',')?></div>
        </div>
        <div class="pcard-cta">
          <span class="cta-price">RD$ <?=number_format((float)$p['precio'],0,'.',',')?></span>
          <button class="cta-btn" onclick="addToOrder(<?=$p['id']?>)">Agregar</button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ FEATURED ══ -->
<div class="featured">
  <div class="featured-inner">
    <div class="feat-left">
      <div class="feat-eyebrow">Pedidos especiales</div>
      <h2 class="feat-title">Para tu <em>gran</em><br>celebración.</h2>
      <p class="feat-body">Bodas, quinceañeras, graduaciones y cumpleaños. Diseñamos el dulce perfecto para el momento más especial de tu vida.</p>
      <button class="btn-primary" onclick="document.getElementById('pedido').scrollIntoView({behavior:'smooth'})">Hacer un pedido especial</button>
    </div>
    <div class="feat-right">
      <img src="https://images.unsplash.com/photo-1535141192574-5d4897c12636?w=900&q=90" alt="Bizcocho especial">
    </div>
  </div>
</div>

<!-- ══ ORDER FORM ══ -->
<section class="order-section" id="pedido">
  <div class="order-wrap">
    <div class="order-header sr">
      <div class="section-label" style="justify-content:center;display:flex;">Hacer un pedido</div>
      <h2 class="section-title" style="text-align:center;">Tu pedido,<br><em>a tu manera</em></h2>
      <p style="text-align:center;font-size:.93rem;color:var(--gray-500);margin-top:12px;">Selecciona los productos, indica cuándo los necesitas y nosotros nos encargamos del resto.</p>
    </div>
    <div class="order-card sr">
      <form method="POST">
        <input type="hidden" name="hacer_pedido" value="1">
        <div style="margin-bottom:18px;">
          <label class="o-label">Fecha y hora de entrega</label>
          <input type="datetime-local" name="fecha_entrega" class="o-input" required min="<?=date('Y-m-d\TH:i',strtotime('+1 day'))?>">
        </div>
        <label class="o-label">Productos</label>
        <div id="items-c">
          <div class="item-row">
            <div style="display:grid;grid-template-columns:1fr auto auto auto;gap:8px;align-items:center;">
              <select name="producto_id[]" class="o-input prod-sel" style="min-width:0;" required onchange="calcTotal()">
                <option value="">Elige un producto...</option>
                <?php foreach($productos as $p): ?>
                <option value="<?=$p['id']?>" data-p="<?=$p['precio']?>"><?=htmlspecialchars($p['nombre'])?> — RD$<?=number_format((float)$p['precio'],0,'.',',')?></option>
                <?php endforeach; ?>
              </select>
              <input type="number" name="cantidad[]" class="o-input cant-inp" value="1" min="1" max="50" style="width:64px;text-align:center;" onchange="calcTotal()">
              <input type="text" name="especificaciones[]" class="o-input" placeholder="Notas" style="width:110px;">
              <button type="button" class="btn-rm" onclick="rmRow(this)"><i class="bi bi-x-lg"></i></button>
            </div>
          </div>
        </div>
        <button type="button" class="btn-add-row" onclick="addRow()">
          <i class="bi bi-plus" style="margin-right:6px;"></i>Añadir otro producto
        </button>
        <div class="total-row">
          <span class="total-label">Total estimado</span>
          <span class="total-val" id="totalDisp">RD$ 0</span>
        </div>
        <div style="margin-bottom:18px;">
          <label class="o-label">Notas del pedido</label>
          <textarea name="notas" class="o-input" rows="3" placeholder="Ej. Quinceañera, color rosa, nombre 'Valentina', flores de azúcar..."></textarea>
        </div>
        <button type="submit" class="btn-order">
          <i class="bi bi-bag-check"></i>Enviar Pedido
        </button>
      </form>
    </div>
  </div>
</section>

<!-- ══ MY ORDERS ══ -->
<section class="orders-section" id="mis-pedidos">
  <div class="olist">
    <div class="sr" style="text-align:center;margin-bottom:36px;">
      <div class="section-label" style="display:block;text-align:center;">Historial</div>
      <h2 class="section-title" style="text-align:center;">Mis <em>pedidos</em></h2>
    </div>
    <?php
    $sc=['Pendiente'=>['#F59E0B','#FEF3C7'],'Aceptado'=>['#2563EB','#DBEAFE'],'En Proceso'=>['#7C3AED','#EDE9FE'],'Listo'=>['#059669','#D1FAE5'],'Entregado'=>['#065F46','#D1FAE5'],'Cancelado'=>['#DC2626','#FEE2E2']];
    if(empty($mis_pedidos)): ?>
    <div class="sr" style="text-align:center;padding:52px;background:#fff;border-radius:20px;border:0.5px solid var(--gray-200);">
      <div style="font-size:2.5rem;margin-bottom:12px;">🛒</div>
      <p style="color:var(--gray-500);font-size:.9rem;">Aún no tienes pedidos. ¡Haz tu primer pedido!</p>
    </div>
    <?php else: foreach($mis_pedidos as $ped): $c=$sc[$ped['estado_produccion']]??['#888','#f5f5f5']; ?>
    <div class="o-row sr">
      <div class="o-id">#<?=str_pad($ped['id'],5,'0',STR_PAD_LEFT)?></div>
      <div class="o-info">
        <div class="o-client"><?=date('d/m/Y',strtotime($ped['fecha_pedido']))?></div>
        <div class="o-date"><?=$ped['fecha_entrega']?'Entrega: '.date('d/m/Y',strtotime($ped['fecha_entrega'])):'Sin fecha'?></div>
      </div>
      <span class="status-chip" style="background:<?=$c[1]?>;color:<?=$c[0]?>;"><?=$ped['estado_produccion']?></span>
      <div class="o-total">RD$ <?=number_format((float)$ped['total'],0,'.',',')?></div>
    </div>
    <?php endforeach; endif; ?>
  </div>
</section>

<!-- ══ CONTACT ══ -->
<section class="contact-section" id="contacto">
  <div class="contact-grid">
    <div class="sr-l">
      <div class="section-label">Contáctanos</div>
      <h2 class="section-title">Estamos aquí<br>para <em>ayudarte</em></h2>
      <p class="section-body" style="margin-top:12px;">¿Tienes preguntas? Escríbenos, llamanos o visítanos.</p>
      <div class="c-info-list">
        <div class="c-info-item"><div class="c-icon"><i class="bi bi-geo-alt-fill"></i></div><div><div class="c-title">Ubicación</div><div class="c-val">Calle Penetración 55, Buena Vista 2da<br>Santo Domingo, RD</div></div></div>
        <div class="c-info-item"><div class="c-icon"><i class="bi bi-telephone-fill"></i></div><div><div class="c-title">Teléfono</div><div class="c-val">(829) 990-7963<br>Lun–Sáb 8:00 AM – 7:00 PM</div></div></div>
        <div class="c-info-item"><div class="c-icon"><i class="bi bi-envelope-fill"></i></div><div><div class="c-title">Correo</div><div class="c-val">info@dulcedeliciasrd.com</div></div></div>
      </div>
    </div>
    <div class="sr-r">
      <div class="cf-card">
        <h3>Enviar mensaje</h3>
        <p>Cuéntanos sobre tu evento especial</p>
        <input type="text" class="cf-field" value="<?=$nombre?>" placeholder="Tu nombre">
        <input type="email" class="cf-field" value="<?=$cemail?>" placeholder="tucorreo@ejemplo.com">
        <select class="cf-field"><option>Consulta sobre producto</option><option>Pedido personalizado</option><option>Seguimiento de pedido</option><option>Otro</option></select>
        <textarea class="cf-field" rows="4" placeholder="Cuéntanos sobre tu evento, la fecha, el diseño..."></textarea>
        <button class="btn-cf" type="button" onclick="alert('Mensaje enviado. ¡Gracias! Te respondemos pronto.')"><i class="bi bi-send-fill"></i>Enviar mensaje</button>
      </div>
    </div>
  </div>
</section>

<!-- ══ MAP ══ -->
<div class="map-section">
  <div style="position:relative;">
    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3782.9!2d-69.9!3d18.5!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMTjCsDMwJzAwLjAiTiA2OcKwNTQnMDAuMCJX!5e0!3m2!1ses!2sdo!4v1620700000000!5m2!1ses!2sdo"
      width="100%" height="380" style="border:0;display:block;filter:grayscale(.2);" allowfullscreen loading="lazy"></iframe>
    <div class="map-label-card">
      <h4>Dulce Delicias RD</h4>
      <div class="mci"><i class="bi bi-geo-alt-fill"></i>Calle Penetración 55, Buena Vista 2da</div>
      <div class="mci"><i class="bi bi-clock-fill"></i>Lun–Sáb, 8:00 AM – 7:00 PM</div>
      <div class="mci"><i class="bi bi-telephone-fill"></i>(829) 990-7963</div>
    </div>
  </div>
</div>

<!-- ══ FOOTER ══ -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="fb">Dulce Delicias</div>
        <p class="fd">Repostería artesanal dominicana. Cada pieza, hecha con amor.</p>
        <div class="soc-row">
          <a href="#" class="soc"><i class="bi bi-facebook"></i></a>
          <a href="#" class="soc"><i class="bi bi-instagram"></i></a>
          <a href="#" class="soc"><i class="bi bi-whatsapp"></i></a>
        </div>
      </div>
      <div class="fc">
        <h5>Navegación</h5>
        <a href="#sobre-nosotros">Nosotros</a>
        <a href="#catalogo">Catálogo</a>
        <a href="#pedido">Hacer Pedido</a>
        <a href="#mis-pedidos">Mis Pedidos</a>
        <a href="#contacto">Contacto</a>
      </div>
      <div class="fc">
        <h5>Contacto</h5>
        <a href="#">info@dulcedeliciasrd.com</a>
        <a href="#">(829) 990-7963</a>
        <a href="#">Calle Penetración 55, SD</a>
        <a href="logout_cliente.php" style="margin-top:12px;color:var(--gray-300);">Cerrar sesión</a>
      </div>
    </div>
    <hr class="footer-hr">
    <div class="footer-bottom">
      <p>Copyright © 2025 Dulce Delicias RD. Todos los derechos reservados.</p>
      <p>Hecho con amor en Santo Domingo, RD.</p>
    </div>
  </div>
</footer>

<script>
/* NAV scroll */
const nav=document.getElementById('nav');
window.addEventListener('scroll',()=>{
  if(window.scrollY>80){nav.classList.remove('dark');nav.classList.add('light');}
  else{nav.classList.add('dark');nav.classList.remove('light');}
});

/* Filter */
function filtrar(cat,btn){
  document.querySelectorAll('.filter-btn').forEach(b=>b.classList.remove('on'));
  btn.classList.add('on');
  document.querySelectorAll('.pcard').forEach(c=>{
    const show=cat==='todos'||c.dataset.cat===cat;
    c.style.display=show?'':'none';
  });
}

/* Order */
const prc=<?=$pj?>;
function calcTotal(){
  let t=0;
  document.querySelectorAll('.item-row').forEach(r=>{
    const s=r.querySelector('.prod-sel'),q=r.querySelector('.cant-inp');
    if(s&&q&&s.value) t+=(parseFloat(prc[s.value])||0)*(parseInt(q.value)||1);
  });
  document.getElementById('totalDisp').textContent='RD$ '+Math.round(t).toLocaleString('es-DO');
}
function addRow(){
  const c=document.getElementById('items-c'),r=c.querySelector('.item-row').cloneNode(true);
  r.querySelector('.prod-sel').value=''; r.querySelector('.cant-inp').value='1';
  r.querySelector('input[name="especificaciones[]"]').value=''; c.appendChild(r);
}
function rmRow(btn){
  if(document.querySelectorAll('.item-row').length>1){btn.closest('.item-row').remove();calcTotal();}
}
function addToOrder(id){
  document.getElementById('pedido').scrollIntoView({behavior:'smooth'});
  setTimeout(()=>{const s=document.querySelector('.prod-sel');if(s){s.value=id;calcTotal();}},600);
}

/* Scroll reveal */
const obs=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting)e.target.classList.add('in');}),{threshold:.1});
document.querySelectorAll('.sr,.sr-l,.sr-r').forEach(el=>obs.observe(el));

/* Toast dismiss */
const toast=document.getElementById('toast');
if(toast) setTimeout(()=>{toast.style.opacity='0';toast.style.transition='opacity .4s';setTimeout(()=>toast.remove(),400);},5000);
</script>
</body>
</html>
