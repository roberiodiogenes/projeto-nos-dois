<?php
require_once __DIR__ . '/../includes/admin-config.php';
startSession();

if (isset($_SESSION['admin_id'])) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email && $password) {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM admin_users WHERE email=? AND is_active=1");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        if ($admin && verifyPassword($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['id'];
            $db->prepare("UPDATE admin_users SET last_login=NOW() WHERE id=?")->execute([$admin['id']]);
            header('Location: ' . BASE_URL . '/admin/dashboard.php');
            exit;
        } else {
            $error = 'Credenciais inválidas.';
        }
    } else {
        $error = 'Preencha todos os campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — Projeto Nós Dois</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;600&family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:'Lato',sans-serif;background:#1a1f2e;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
    .admin-login{width:100%;max-width:400px;}
    .admin-logo{text-align:center;margin-bottom:32px;color:#fff;}
    .admin-logo h1{font-family:'Cormorant Garamond',serif;font-size:2rem;font-weight:600;}
    .admin-logo p{font-size:.78rem;opacity:.5;margin-top:4px;text-transform:uppercase;letter-spacing:.1em;}
    .card{background:#252b3b;border:1px solid rgba(255,255,255,.08);border-radius:16px;padding:32px;}
    .card-title{color:#fff;font-size:1.1rem;font-weight:700;margin-bottom:20px;}
    .flash{padding:12px 16px;border-radius:8px;font-size:.85rem;margin-bottom:16px;background:#4a1a1a;color:#ff8a8a;border:1px solid rgba(255,80,80,.2);}
    .field{margin-bottom:16px;}
    .field label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:rgba(255,255,255,.4);margin-bottom:6px;}
    .field input{width:100%;padding:12px 16px;border:1.5px solid rgba(255,255,255,.1);border-radius:8px;font-family:'Lato',sans-serif;font-size:.92rem;color:#fff;background:rgba(255,255,255,.05);outline:none;transition:border-color .2s;}
    .field input:focus{border-color:rgba(255,255,255,.3);}
    .btn{width:100%;padding:13px;background:#4A90D9;color:#fff;border:none;border-radius:8px;font-family:'Lato',sans-serif;font-size:.95rem;font-weight:700;cursor:pointer;transition:all .2s;margin-top:4px;}
    .btn:hover{background:#357abd;transform:translateY(-1px);}
    .back-link{display:block;text-align:center;margin-top:16px;color:rgba(255,255,255,.4);font-size:.8rem;text-decoration:none;}
    .back-link:hover{color:rgba(255,255,255,.7);}
    </style>
</head>
<body>
<div class="admin-login">
    <div class="admin-logo">
        <h1>⚙️ Admin</h1>
        <p>Projeto Nós Dois</p>
    </div>
    <div class="card">
        <div class="card-title">Acesso Restrito</div>
        <?php if ($error): ?>
        <div class="flash"><?= sanitize($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="field">
                <label>E-mail</label>
                <input type="email" name="email" required autofocus>
            </div>
            <div class="field">
                <label>Senha</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn">Entrar no painel</button>
        </form>
    </div>
    <a href="<?= BASE_URL ?>/index.php" class="back-link">← Voltar ao site</a>
</div>
</body>
</html>
