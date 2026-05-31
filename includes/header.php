<?php
// includes/header.php
require_once __DIR__ . '/config.php';
startSession();

// Verificar modo de manutenção (exceto para admins)
if (getSetting('maintenance_mode') === '1' && !isset($_SESSION['admin_id'])) {
    include __DIR__ . '/../maintenance.php';
    exit;
}

$theme = getActiveTheme();
$navItems = getNavMenu();
$siteName = getSetting('site_name') ?? 'Projeto Nós Dois';
$siteTagline = getSetting('site_tagline') ?? 'A história de vocês dois';
$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF']);

// CSS vars de tema
$cssVars = '';
foreach ($theme['vars'] as $varName => $varValue) {
    $cssVars .= "$varName: $varValue;\n    ";
}
?>
<!DOCTYPE html>
<html lang="pt-BR" data-theme="<?= $theme['slug'] ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?><?= sanitize($siteName) ?></title>
    <meta name="description" content="<?= sanitize($siteTagline) ?>">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500&family=Lato:wght@300;400;700&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Source+Sans+3:wght@300;400;600&family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet">

    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons/dist/feather.min.js"></script>

    <style>
        /* ========== CSS VARIABLES DO TEMA ========== */
        :root {
            <?= $cssVars ?>
            --radius-sm: 6px;
            --radius-md: 12px;
            --radius-lg: 20px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,.08);
            --shadow-md: 0 4px 16px rgba(0,0,0,.10);
            --shadow-lg: 0 8px 32px rgba(0,0,0,.12);
            --transition: 0.25s ease;
            --nav-width: 260px;
        }

        /* ========== RESET & BASE ========== */
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        html { scroll-behavior: smooth; font-size: 16px; }

        body {
            font-family: var(--font-body, 'Lato', sans-serif);
            background: var(--color-bg);
            color: var(--color-text);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* ========== LAYOUT ========== */
        .app-wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* ========== SIDEBAR NAV ========== */
        .sidebar {
            width: var(--nav-width);
            background: var(--color-nav-bg);
            color: var(--color-nav-text);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 100;
            transition: transform var(--transition);
            overflow-y: auto;
        }

        .sidebar-logo {
            padding: 32px 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,.1);
        }

        .sidebar-logo .logo-name {
            font-family: var(--font-heading, 'Cormorant Garamond', serif);
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--color-nav-text);
            letter-spacing: .02em;
            text-decoration: none;
            display: block;
            line-height: 1.2;
        }

        .sidebar-logo .logo-tagline {
            font-size: .72rem;
            opacity: .6;
            letter-spacing: .08em;
            text-transform: uppercase;
            margin-top: 4px;
        }

        .sidebar-logo .heart-icon {
            width: 28px; height: 28px;
            margin-bottom: 8px;
            opacity: .85;
        }

        /* Perfil do casal na sidebar */
        .sidebar-couple {
            padding: 16px 24px;
            border-bottom: 1px solid rgba(255,255,255,.1);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sidebar-couple .couple-avatars {
            position: relative;
            width: 44px; height: 28px;
        }

        .sidebar-couple .couple-avatars img {
            width: 28px; height: 28px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--color-nav-bg);
            position: absolute;
        }

        .sidebar-couple .couple-avatars img:first-child { left: 0; z-index: 2; }
        .sidebar-couple .couple-avatars img:last-child { left: 16px; z-index: 1; }

        .sidebar-couple .couple-name {
            font-size: .82rem;
            font-weight: 600;
            opacity: .9;
        }

        .sidebar-couple .couple-since {
            font-size: .7rem;
            opacity: .5;
        }

        /* Nav links */
        .sidebar-nav {
            flex: 1;
            padding: 16px 12px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: var(--radius-sm);
            color: var(--color-nav-text);
            text-decoration: none;
            font-size: .88rem;
            font-weight: 400;
            letter-spacing: .01em;
            transition: background var(--transition), opacity var(--transition);
            opacity: .75;
            margin-bottom: 2px;
        }

        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,.12);
            opacity: 1;
        }

        .nav-link.active {
            background: rgba(255,255,255,.18);
            font-weight: 600;
        }

        .nav-link .nav-icon {
            width: 18px; height: 18px;
            flex-shrink: 0;
        }

        /* Seletor de tema na sidebar */
        .sidebar-theme {
            padding: 16px 24px;
            border-top: 1px solid rgba(255,255,255,.1);
        }

        .sidebar-theme label {
            font-size: .68rem;
            text-transform: uppercase;
            letter-spacing: .1em;
            opacity: .5;
            display: block;
            margin-bottom: 8px;
        }

        .theme-switcher {
            display: flex;
            gap: 6px;
        }

        .theme-btn {
            flex: 1;
            padding: 7px 4px;
            border: 1px solid rgba(255,255,255,.2);
            background: transparent;
            color: var(--color-nav-text);
            font-size: .68rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: all var(--transition);
            opacity: .6;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .theme-btn:hover, .theme-btn.active {
            background: rgba(255,255,255,.18);
            border-color: rgba(255,255,255,.4);
            opacity: 1;
        }

        .theme-btn.active {
            background: rgba(255,255,255,.22);
            border-color: rgba(255,255,255,.55);
        }

        /* ========== CONTEÚDO PRINCIPAL ========== */
        .main-content {
            flex: 1;
            margin-left: var(--nav-width);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Top bar */
        .topbar {
            background: var(--color-bg-card);
            border-bottom: 1px solid var(--color-border);
            padding: 0 32px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: var(--shadow-sm);
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .hamburger {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            color: var(--color-text);
            padding: 4px;
        }

        .page-breadcrumb {
            font-size: .82rem;
            color: var(--color-text-muted);
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            text-decoration: none;
            color: var(--color-text);
        }

        .user-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--color-border);
        }

        .user-name {
            font-size: .85rem;
            font-weight: 600;
        }

        /* ========== PAGE CONTENT ========== */
        .page-content {
            flex: 1;
            padding: 32px;
        }

        /* ========== COMPONENTES COMUNS ========== */
        .page-title {
            font-family: var(--font-heading, serif);
            font-size: 2rem;
            font-weight: 600;
            color: var(--color-primary);
            margin-bottom: 8px;
            letter-spacing: -.01em;
        }

        .page-subtitle {
            color: var(--color-text-muted);
            font-size: .9rem;
            margin-bottom: 32px;
        }

        .card {
            background: var(--color-bg-card);
            border: 1px solid var(--color-border);
            border-radius: var(--radius-md);
            padding: 24px;
            box-shadow: var(--shadow-sm);
            transition: box-shadow var(--transition);
        }

        .card:hover { box-shadow: var(--shadow-md); }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: var(--radius-sm);
            border: none;
            cursor: pointer;
            font-family: var(--font-body);
            font-size: .88rem;
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition);
            letter-spacing: .02em;
        }

        .btn-primary {
            background: var(--color-primary);
            color: #fff;
        }

        .btn-primary:hover {
            opacity: .88;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,.2);
        }

        .btn-secondary {
            background: transparent;
            color: var(--color-primary);
            border: 1.5px solid var(--color-primary);
        }

        .btn-secondary:hover {
            background: var(--color-primary);
            color: #fff;
        }

        .btn-accent {
            background: var(--color-accent);
            color: #fff;
        }

        .badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 99px;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
        }

        .badge-primary { background: var(--color-primary); color: #fff; }
        .badge-accent { background: var(--color-accent); color: #fff; }

        /* Grid Helpers */
        .grid-2 { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }

        /* Flash messages */
        .flash {
            padding: 12px 18px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            font-size: .88rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .flash-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .flash-error { background: #fdecea; color: #c62828; border: 1px solid #ffcdd2; }
        .flash-info { background: #e3f2fd; color: #1565c0; border: 1px solid #bbdefb; }

        /* ========== MOBILE ========== */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .hamburger { display: flex; }
            .page-content { padding: 20px 16px; }
            .topbar { padding: 0 16px; }
            .grid-2, .grid-3, .grid-4 { grid-template-columns: 1fr; }
        }
    </style>
    <!-- CSS & JS Globais -->
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/global.css">
    <?php if (isset($extraHead)) echo $extraHead; ?>
</head>
<body>

<?php
// Overlay mobile
echo '<div class="sidebar-overlay" onclick="closeSidebar()" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:99;" id="sidebarOverlay"></div>';
?>

<div class="app-wrapper">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-logo">
            <svg class="heart-icon" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg" style="color:var(--color-accent,#e8a4b8)">
                <path d="M12 21.593c-5.63-5.539-11-10.297-11-14.402 0-3.791 3.068-5.191 5.281-5.191 1.312 0 4.151.501 5.719 4.457 1.59-3.968 4.464-4.447 5.726-4.447 2.54 0 5.274 1.621 5.274 5.181 0 4.069-5.136 8.625-11 14.402z"/>
            </svg>
            <a href="<?= BASE_URL ?>/pages/dashboard.php" class="logo-name"><?= sanitize($siteName) ?></a>
            <div class="logo-tagline"><?= sanitize($siteTagline) ?></div>
        </div>

        <?php if ($currentUser && $currentUser['couple_db_id']): ?>
        <div class="sidebar-couple">
            <div class="couple-avatars">
                <img src="<?= $currentUser['user1_avatar'] ?? ASSETS_URL . '/images/avatar-placeholder.svg' ?>" alt="Parceiro 1">
                <img src="<?= $currentUser['user2_avatar'] ?? ASSETS_URL . '/images/avatar-placeholder.svg' ?>" alt="Parceiro 2">
            </div>
            <div>
                <div class="couple-name"><?= sanitize($currentUser['couple_name'] ?? 'Nosso Casal') ?></div>
                <?php if ($currentUser['relationship_start']): ?>
                <div class="couple-since">Desde <?= formatDate($currentUser['relationship_start'], 'd/m/Y') ?></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <nav class="sidebar-nav">
            <?php foreach ($navItems as $item): ?>
            <a href="<?= BASE_URL . $item['url'] ?>"
               class="nav-link <?= ($currentPage === basename($item['url'])) ? 'active' : '' ?>">
                <i data-feather="<?= htmlspecialchars($item['icon']) ?>" class="nav-icon"></i>
                <?= sanitize($item['label']) ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- Seletor de tema (preferência individual) -->
        <div class="sidebar-theme">
            <label>Meu tema</label>
            <div class="theme-switcher">
                <button class="theme-btn <?= $theme['slug'] === 'classic'   ? 'active' : '' ?>"
                        onclick="switchTheme('classic')"
                        title="Neutro — cremes e tons quentes">🌿 Neutro</button>
                <button class="theme-btn <?= $theme['slug'] === 'masculine' ? 'active' : '' ?>"
                        onclick="switchTheme('masculine')"
                        title="Masculino — azul petróleo e verde">🌊 Ele</button>
                <button class="theme-btn <?= $theme['slug'] === 'feminine'  ? 'active' : '' ?>"
                        onclick="switchTheme('feminine')"
                        title="Feminino — rose e ameixa">🌸 Ela</button>
            </div>
            <div style="font-size:.6rem;opacity:.38;margin-top:5px;text-align:center;line-height:1.3;">
                Só você vê este tema
            </div>
        </div>
    </aside>

    <!-- MAIN -->
    <div class="main-content">
        <header class="topbar">
            <div class="topbar-left">
                <button class="hamburger" onclick="toggleSidebar()">
                    <i data-feather="menu" style="width:22px;height:22px;"></i>
                </button>
                <?php if (isset($pageTitle)): ?>
                <span class="page-breadcrumb"><?= sanitize($pageTitle) ?></span>
                <?php endif; ?>
            </div>
            <div class="topbar-right">
                <?php if ($currentUser): ?>
                <a href="<?= BASE_URL ?>/pages/profile.php" class="user-menu">
                    <img src="<?= $currentUser['avatar'] ?? ASSETS_URL . '/images/avatar-placeholder.svg' ?>"
                         alt="<?= sanitize($currentUser['name']) ?>" class="user-avatar">
                    <span class="user-name"><?= sanitize(explode(' ', $currentUser['name'])[0]) ?></span>
                </a>
                <a href="<?= BASE_URL ?>/api/auth.php?action=logout" class="btn btn-secondary" style="padding:6px 14px;font-size:.8rem;">
                    <i data-feather="log-out" style="width:14px;height:14px;"></i> Sair
                </a>
                <?php else: ?>
                <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary" style="padding:6px 16px;">Entrar</a>
                <?php endif; ?>
            </div>
        </header>

        <main class="page-content">
            <?php
            // Flash messages
            if (isset($_SESSION['flash'])) {
                foreach ($_SESSION['flash'] as $type => $msg) {
                    $icon = $type === 'success' ? 'check-circle' : ($type === 'error' ? 'alert-circle' : 'info');
                    echo "<div class='flash flash-$type'><i data-feather='$icon' style='width:16px;height:16px;flex-shrink:0;'></i>" . sanitize($msg) . "</div>";
                }
                unset($_SESSION['flash']);
            }
            ?>
