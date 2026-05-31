<?php
// ============================================================
// TODA lógica PHP PRIMEIRO — antes de qualquer saída HTML
// ============================================================
require_once __DIR__ . '/includes/config.php';
startSession();

// Se já está logado, redirecionar
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error   = '';
$success = '';
$activeForm = $_GET['form'] ?? 'login';

// Processar POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'login') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email && $password) {
            $db   = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && verifyPassword($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                header('Location: ' . BASE_URL . '/pages/dashboard.php');
                exit;
            } else {
                $error      = 'E-mail ou senha incorretos.';
                $activeForm = 'login';
            }
        } else {
            $error      = 'Preencha e-mail e senha.';
            $activeForm = 'login';
        }
    }

    if ($_POST['action'] === 'register') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $gender   = $_POST['gender'] ?? 'other';
        $activeForm = 'register';

        if ($name && $email && strlen($password) >= 8) {
            $db    = getDB();
            $check = $db->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);

            if ($check->fetch()) {
                $error = 'Este e-mail já está cadastrado.';
            } else {
                $stmt = $db->prepare("INSERT INTO users (name, email, password, gender) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, hashPassword($password), $gender]);
                $_SESSION['user_id'] = $db->lastInsertId();
                header('Location: ' . BASE_URL . '/pages/connect-partner.php');
                exit;
            }
        } else {
            $error = 'Preencha todos os campos. A senha deve ter ao menos 8 caracteres.';
        }
    }
}
// ============================================================
// A partir daqui: somente HTML
// ============================================================
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projeto Nós Dois — Entre na sua história</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400;1,500&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary:   #2C3E50;
            --secondary: #8B6F47;
            --accent:    #C0392B;
            --bg:        #F8F6F3;
            --card:      #fff;
            --text:      #2C3E50;
            --muted:     #7F8C8D;
            --border:    #DDD5CB;
        }

        body {
            font-family: 'Lato', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
        }

        /* ===== PAINEL ESQUERDO ===== */
        .panel-left {
            width: 50%;
            background: var(--primary);
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px 48px;
            overflow: hidden;
        }

        .panel-left::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><defs><pattern id="dots" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.5" fill="rgba(255,255,255,0.06)"/></pattern></defs><rect width="200" height="200" fill="url(%23dots)"/></svg>');
        }

        .panel-left-content {
            position: relative;
            z-index: 1;
            text-align: center;
            color: #fff;
            max-width: 400px;
        }

        .hero-heart {
            width: 64px; height: 64px;
            margin: 0 auto 24px;
            animation: pulse 2s ease infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50%       { transform: scale(1.08); }
        }

        .hero-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 3rem;
            font-weight: 600;
            letter-spacing: -.01em;
            line-height: 1.15;
            margin-bottom: 16px;
        }

        .hero-title em {
            font-style: italic;
            color: rgba(255,255,255,.75);
        }

        .hero-subtitle {
            font-size: .95rem;
            opacity: .65;
            line-height: 1.7;
            margin-bottom: 40px;
        }

        .features-list {
            list-style: none;
            text-align: left;
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .features-list li {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: .88rem;
            opacity: .8;
        }

        .feature-dot {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: rgba(255,255,255,.6);
            flex-shrink: 0;
        }

        /* ===== PAINEL DIREITO — FORMULÁRIO ===== */
        .panel-right {
            width: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px;
            overflow-y: auto;
        }

        .auth-box {
            width: 100%;
            max-width: 420px;
        }

        .auth-tabs {
            display: flex;
            gap: 0;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 32px;
        }

        .auth-tab {
            flex: 1;
            padding: 11px;
            background: none;
            border: none;
            font-family: 'Lato', sans-serif;
            font-size: .88rem;
            font-weight: 600;
            cursor: pointer;
            color: var(--muted);
            transition: all .2s;
        }

        .auth-tab.active {
            background: var(--primary);
            color: #fff;
        }

        .auth-form { display: none; }
        .auth-form.active { display: block; }

        .form-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 1.8rem;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .form-subtitle {
            font-size: .85rem;
            color: var(--muted);
            margin-bottom: 28px;
        }

        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .field input,
        .field select {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-family: 'Lato', sans-serif;
            font-size: .92rem;
            color: var(--text);
            background: var(--card);
            transition: border-color .2s;
            outline: none;
        }

        .field input:focus,
        .field select:focus { border-color: var(--primary); }

        .field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: 'Lato', sans-serif;
            font-size: .95rem;
            font-weight: 700;
            cursor: pointer;
            transition: all .2s;
            margin-top: 8px;
        }

        .btn-submit:hover {
            opacity: .88;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(44,62,80,.25);
        }

        .flash-msg {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: .85rem;
            margin-bottom: 20px;
        }
        .flash-msg.error   { background: #fdecea; color: #c62828; border: 1px solid #ffcdd2; }
        .flash-msg.success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }

        @media (max-width: 768px) {
            body { flex-direction: column; }
            .panel-left  { width: 100%; padding: 40px 24px; min-height: 280px; }
            .hero-title  { font-size: 2rem; }
            .panel-right { width: 100%; padding: 32px 20px; }
            .field-row   { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- ESQUERDA: Hero -->
<div class="panel-left">
    <div class="panel-left-content">
        <svg class="hero-heart" viewBox="0 0 24 24" fill="#e8a4b8">
            <path d="M12 21.593c-5.63-5.539-11-10.297-11-14.402
                     0-3.791 3.068-5.191 5.281-5.191
                     1.312 0 4.151.501 5.719 4.457
                     1.59-3.968 4.464-4.447 5.726-4.447
                     2.54 0 5.274 1.621 5.274 5.181
                     0 4.069-5.136 8.625-11 14.402z"/>
        </svg>
        <h1 class="hero-title">Projeto<br><em>Nós Dois</em></h1>
        <p class="hero-subtitle">
            Um espaço só de vocês dois para guardar memórias,
            trocar cartas e celebrar cada momento da jornada juntos.
        </p>
        <ul class="features-list">
            <li><span class="feature-dot"></span>Linha do tempo da história de vocês</li>
            <li><span class="feature-dot"></span>Álbum de fotos compartilhado</li>
            <li><span class="feature-dot"></span>Cápsula do tempo com data programada</li>
            <li><span class="feature-dot"></span>Cartas para momentos especiais</li>
            <li><span class="feature-dot"></span>Vales e cupons personalizados</li>
        </ul>
    </div>
</div>

<!-- DIREITA: Formulário -->
<div class="panel-right">
    <div class="auth-box">

        <?php if ($error): ?>
        <div class="flash-msg error"><?= sanitize($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="flash-msg success"><?= sanitize($success) ?></div>
        <?php endif; ?>

        <div class="auth-tabs">
            <button class="auth-tab <?= $activeForm === 'login'    ? 'active' : '' ?>"
                    onclick="showForm('login')">Entrar</button>
            <button class="auth-tab <?= $activeForm === 'register' ? 'active' : '' ?>"
                    onclick="showForm('register')">Criar conta</button>
        </div>

        <!-- LOGIN -->
        <div class="auth-form <?= $activeForm === 'login' ? 'active' : '' ?>" id="form-login">
            <h2 class="form-title">Bem-vindo(a) de volta</h2>
            <p class="form-subtitle">Entre para continuar a história de vocês dois.</p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="login">
                <div class="field">
                    <label>E-mail</label>
                    <input type="email" name="email"
                           placeholder="seu@email.com" required autocomplete="email"
                           value="<?= isset($_POST['email']) && $_POST['action']==='login' ? sanitize($_POST['email']) : '' ?>">
                </div>
                <div class="field">
                    <label>Senha</label>
                    <input type="password" name="password"
                           placeholder="••••••••" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn-submit">Entrar</button>
            </form>
        </div>

        <!-- CADASTRO -->
        <div class="auth-form <?= $activeForm === 'register' ? 'active' : '' ?>" id="form-register">
            <h2 class="form-title">Comece a história</h2>
            <p class="form-subtitle">Crie sua conta. Depois, você convida seu parceiro(a).</p>
            <form method="POST" action="">
                <input type="hidden" name="action" value="register">
                <div class="field">
                    <label>Nome completo</label>
                    <input type="text" name="name" placeholder="Seu nome" required
                           value="<?= isset($_POST['name']) ? sanitize($_POST['name']) : '' ?>">
                </div>
                <div class="field-row">
                    <div class="field">
                        <label>E-mail</label>
                        <input type="email" name="email" placeholder="seu@email.com" required
                               value="<?= isset($_POST['email']) && $_POST['action']==='register' ? sanitize($_POST['email']) : '' ?>">
                    </div>
                    <div class="field">
                        <label>Gênero</label>
                        <select name="gender">
                            <option value="male"   <?= (($_POST['gender'] ?? '')==='male')   ? 'selected' : '' ?>>Masculino</option>
                            <option value="female" <?= (($_POST['gender'] ?? '')==='female') ? 'selected' : '' ?>>Feminino</option>
                            <option value="other"  <?= (($_POST['gender'] ?? 'other')==='other') ? 'selected' : '' ?>>Prefiro não dizer</option>
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label>Senha (mín. 8 caracteres)</label>
                    <input type="password" name="password"
                           placeholder="••••••••" required minlength="8">
                </div>
                <button type="submit" class="btn-submit">Criar minha conta</button>
            </form>
        </div>

    </div><!-- /auth-box -->
</div><!-- /panel-right -->

<script>
function showForm(form) {
    document.querySelectorAll('.auth-form').forEach(f => f.classList.remove('active'));
    document.querySelectorAll('.auth-tab').forEach(t => t.classList.remove('active'));
    document.getElementById('form-' + form).classList.add('active');
    // ativar o botão da aba correta
    document.querySelectorAll('.auth-tab').forEach(t => {
        if (t.getAttribute('onclick') === "showForm('" + form + "')") {
            t.classList.add('active');
        }
    });
}
</script>

</body>
</html>
