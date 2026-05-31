<?php
// admin/includes/admin-header.php
require_once __DIR__ . '/admin-config.php';
requireAdmin();
$admin = getCurrentAdmin();
$currentPage = basename($_SERVER['PHP_SELF']);

$adminNav = [
    ['url' => 'dashboard.php',  'label' => 'Dashboard',    'icon' => 'home'],
    ['url' => 'nav-manager.php','label' => 'Menu / Nav',   'icon' => 'menu'],
    ['url' => 'themes.php',     'label' => 'Temas & Cores','icon' => 'palette'],
    ['url' => 'settings.php',   'label' => 'Configurações','icon' => 'settings'],
    ['url' => 'users.php',      'label' => 'Usuários',     'icon' => 'users'],
    ['url' => 'couples.php',    'label' => 'Casais',       'icon' => 'heart'],
    ['url' => 'letters.php',    'label' => 'Cartas & E-mail','icon' => 'mail'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?>Admin · Projeto Nós Dois</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/feather-icons/dist/feather.min.js"></script>
    <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    :root{
        --admin-bg:#0f1117;
        --admin-sidebar:#161b27;
        --admin-card:#1c2130;
        --admin-border:rgba(255,255,255,.07);
        --admin-text:#e2e8f0;
        --admin-muted:rgba(255,255,255,.45);
        --admin-accent:#4A90D9;
        --admin-accent2:#7c3aed;
        --radius:10px;
        --nav-w:220px;
    }
    html,body{font-family:'Lato',sans-serif;background:var(--admin-bg);color:var(--admin-text);min-height:100vh;}
    .admin-layout{display:flex;min-height:100vh;}

    /* SIDEBAR */
    .admin-sidebar{
        width:var(--nav-w);
        background:var(--admin-sidebar);
        border-right:1px solid var(--admin-border);
        display:flex;flex-direction:column;
        position:fixed;top:0;left:0;bottom:0;z-index:100;
        overflow-y:auto;
    }
    .admin-logo{padding:24px 20px;border-bottom:1px solid var(--admin-border);}
    .admin-logo .name{font-family:'Cormorant Garamond',serif;font-size:1.3rem;font-weight:600;color:#fff;}
    .admin-logo .sub{font-size:.68rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.1em;margin-top:2px;}
    .admin-nav{flex:1;padding:16px 12px;}
    .admin-nav-link{
        display:flex;align-items:center;gap:10px;
        padding:10px 12px;border-radius:var(--radius);
        color:var(--admin-muted);text-decoration:none;
        font-size:.84rem;font-weight:400;
        transition:all .2s;margin-bottom:2px;
    }
    .admin-nav-link:hover,.admin-nav-link.active{
        background:rgba(74,144,217,.12);
        color:var(--admin-accent);
    }
    .admin-nav-link.active{font-weight:700;}
    .nav-icon{width:16px;height:16px;flex-shrink:0;}
    .admin-footer-nav{padding:16px 12px;border-top:1px solid var(--admin-border);}
    .admin-footer-nav a{
        display:flex;align-items:center;gap:8px;
        color:var(--admin-muted);font-size:.8rem;
        text-decoration:none;padding:8px;border-radius:var(--radius);
        transition:color .2s;
    }
    .admin-footer-nav a:hover{color:var(--admin-text);}

    /* MAIN */
    .admin-main{flex:1;margin-left:var(--nav-w);display:flex;flex-direction:column;min-height:100vh;}
    .admin-topbar{
        background:var(--admin-sidebar);
        border-bottom:1px solid var(--admin-border);
        padding:0 28px;height:60px;
        display:flex;align-items:center;justify-content:space-between;
        position:sticky;top:0;z-index:50;
    }
    .admin-topbar-title{font-size:1rem;font-weight:700;color:#fff;}
    .admin-user{display:flex;align-items:center;gap:10px;color:var(--admin-muted);font-size:.82rem;}
    .admin-role{background:rgba(74,144,217,.15);color:var(--admin-accent);border-radius:99px;padding:2px 10px;font-size:.7rem;font-weight:700;}
    .admin-content{flex:1;padding:28px;}

    /* COMPONENTS */
    .acard{background:var(--admin-card);border:1px solid var(--admin-border);border-radius:var(--radius);padding:22px;}
    .acard-title{font-size:.88rem;font-weight:700;color:#fff;margin-bottom:16px;display:flex;align-items:center;gap:8px;}
    .stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:28px;}
    .stat-box{background:var(--admin-card);border:1px solid var(--admin-border);border-radius:var(--radius);padding:18px 20px;}
    .stat-box .num{font-family:'Cormorant Garamond',serif;font-size:2rem;font-weight:600;color:#fff;}
    .stat-box .lbl{font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.06em;margin-top:2px;}
    .stat-box .icon-wrap{width:36px;height:36px;border-radius:8px;display:flex;align-items:center;justify-content:center;margin-bottom:10px;}
    .abtn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:var(--radius);border:none;cursor:pointer;font-family:'Lato',sans-serif;font-size:.82rem;font-weight:700;text-decoration:none;transition:all .2s;}
    .abtn-primary{background:var(--admin-accent);color:#fff;}
    .abtn-primary:hover{opacity:.85;}
    .abtn-ghost{background:rgba(255,255,255,.06);color:var(--admin-text);border:1px solid var(--admin-border);}
    .abtn-ghost:hover{background:rgba(255,255,255,.1);}
    .abtn-danger{background:#7f1d1d;color:#fca5a5;}
    .abtn-danger:hover{background:#991b1b;}
    .atable{width:100%;border-collapse:collapse;}
    .atable th{text-align:left;font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;color:var(--admin-muted);padding:10px 12px;border-bottom:1px solid var(--admin-border);}
    .atable td{padding:12px;border-bottom:1px solid var(--admin-border);font-size:.85rem;vertical-align:middle;}
    .atable tr:last-child td{border-bottom:none;}
    .atable tr:hover td{background:rgba(255,255,255,.02);}
    .badge{display:inline-block;padding:2px 9px;border-radius:99px;font-size:.68rem;font-weight:700;text-transform:uppercase;}
    .badge-green{background:rgba(34,197,94,.15);color:#4ade80;}
    .badge-red{background:rgba(239,68,68,.15);color:#f87171;}
    .badge-blue{background:rgba(74,144,217,.15);color:#60a5fa;}
    .afield{margin-bottom:14px;}
    .afield label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--admin-muted);margin-bottom:5px;}
    .afield input,.afield select,.afield textarea{
        width:100%;padding:9px 12px;
        border:1.5px solid var(--admin-border);
        border-radius:8px;
        font-family:'Lato',sans-serif;font-size:.88rem;
        color:var(--admin-text);background:rgba(255,255,255,.05);outline:none;
        transition:border-color .2s;
    }
    .afield input:focus,.afield select:focus,.afield textarea:focus{border-color:var(--admin-accent);}
    .afield select option{background:#1c2130;}
    .afield textarea{resize:vertical;min-height:80px;}
    .flash{padding:11px 16px;border-radius:8px;font-size:.85rem;margin-bottom:20px;}
    .flash-s{background:rgba(34,197,94,.1);color:#4ade80;border:1px solid rgba(34,197,94,.2);}
    .flash-e{background:rgba(239,68,68,.1);color:#f87171;border:1px solid rgba(239,68,68,.2);}
    @media(max-width:768px){.stat-grid{grid-template-columns:repeat(2,1fr);}}
    </style>
    <?php if (isset($adminExtraHead)) echo $adminExtraHead; ?>
</head>
<body>
<div class="admin-layout">

<aside class="admin-sidebar">
    <div class="admin-logo">
        <div class="name">⚙️ Painel Admin</div>
        <div class="sub">Projeto Nós Dois</div>
    </div>
    <nav class="admin-nav">
        <?php foreach ($adminNav as $item): ?>
        <a href="<?= BASE_URL ?>/admin/<?= $item['url'] ?>"
           class="admin-nav-link <?= $currentPage === $item['url'] ? 'active' : '' ?>">
            <i data-feather="<?= $item['icon'] ?>" class="nav-icon"></i>
            <?= $item['label'] ?>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-footer-nav">
        <a href="<?= BASE_URL ?>/pages/dashboard.php" target="_blank">
            <i data-feather="external-link" style="width:14px;height:14px;"></i> Ver site
        </a>
        <a href="<?= BASE_URL ?>/admin/logout.php" style="margin-top:4px;">
            <i data-feather="log-out" style="width:14px;height:14px;"></i> Sair
        </a>
    </div>
</aside>

<div class="admin-main">
    <header class="admin-topbar">
        <div class="admin-topbar-title"><?= isset($pageTitle) ? sanitize($pageTitle) : 'Dashboard' ?></div>
        <div class="admin-user">
            <span><?= sanitize($admin['name']) ?></span>
            <span class="admin-role"><?= strtoupper($admin['role']) ?></span>
        </div>
    </header>
    <div class="admin-content">
        <?php
        if (isset($_SESSION['admin_flash'])) {
            foreach ($_SESSION['admin_flash'] as $type => $msg) {
                $cls = $type === 'success' ? 'flash-s' : 'flash-e';
                echo "<div class='flash $cls'>" . sanitize($msg) . "</div>";
            }
            unset($_SESSION['admin_flash']);
        }
        ?>
