<?php
require_once __DIR__ . '/../includes/config.php';
requireAuth();
startSession();

$pageTitle = 'Conectar Parceiro(a)';
$user = getCurrentUser();
$couple = getCurrentCouple();
$db = getDB();

// Se já tem casal, redireciona
if ($couple) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
$success = '';

// Processar convite
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $partnerEmail = trim($_POST['partner_email'] ?? '');
    if ($partnerEmail && filter_var($partnerEmail, FILTER_VALIDATE_EMAIL)) {
        if ($partnerEmail === $user['email']) {
            $error = 'Você não pode se convidar. 😄';
        } else {
            // Verificar se o parceiro existe e não tem casal
            $stmt = $db->prepare("SELECT id, name FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$partnerEmail]);
            $partner = $stmt->fetch();
            
            if ($partner) {
                // Verificar se parceiro já tem casal
                $checkCouple = $db->prepare("SELECT id FROM couples WHERE (user1_id=? OR user2_id=?) AND status='active'");
                $checkCouple->execute([$partner['id'], $partner['id']]);
                if ($checkCouple->fetch()) {
                    $error = 'Este usuário já está em um casal.';
                } else {
                    // Criar casal diretamente (em produção, usar convite por e-mail)
                    $stmt = $db->prepare("INSERT INTO couples (user1_id, user2_id, status) VALUES (?,?,'active')");
                    $stmt->execute([$user['id'], $partner['id']]);
                    $coupleId = $db->lastInsertId();
                    
                    // Atualizar status dos usuários
                    $db->prepare("UPDATE users SET couple_id=?, couple_status='coupled' WHERE id IN (?,?)")->execute([$coupleId, $user['id'], $partner['id']]);
                    
                    $success = "Vocês dois estão conectados! Bem-vindos, {$user['name']} & {$partner['name']}! 💕";
                    header('Location: ' . BASE_URL . '/pages/dashboard.php');
                    exit;
                }
            } else {
                $error = 'Nenhum usuário encontrado com este e-mail. Peça para seu parceiro(a) criar uma conta primeiro.';
            }
        }
    } else {
        $error = 'Por favor, insira um e-mail válido.';
    }
}

// Verificar convite pendente recebido
$stmt = $db->prepare("SELECT ci.*, u.name as sender_name FROM couple_invites ci JOIN users u ON ci.sender_id = u.id WHERE ci.receiver_email = ? AND ci.status = 'pending' AND ci.expires_at > NOW()");
$stmt->execute([$user['email']]);
$pendingInvite = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conectar Parceiro(a) — Projeto Nós Dois</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,400&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
    body{font-family:'Lato',sans-serif;background:#F8F6F3;color:#2C3E50;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
    .connect-box{width:100%;max-width:480px;}
    .logo{text-align:center;margin-bottom:40px;}
    .logo-icon{font-size:2.5rem;margin-bottom:8px;}
    .logo-name{font-family:'Cormorant Garamond',serif;font-size:1.8rem;font-weight:600;color:#2C3E50;}
    .logo-sub{font-size:.8rem;color:#7F8C8D;margin-top:4px;}
    .card{background:#fff;border:1px solid #DDD5CB;border-radius:20px;padding:36px;box-shadow:0 4px 24px rgba(0,0,0,.08);}
    .card-title{font-family:'Cormorant Garamond',serif;font-size:1.6rem;font-weight:600;text-align:center;margin-bottom:8px;}
    .card-sub{font-size:.88rem;color:#7F8C8D;text-align:center;margin-bottom:28px;line-height:1.6;}
    .flash{padding:12px 16px;border-radius:8px;font-size:.85rem;margin-bottom:20px;}
    .flash.error{background:#fdecea;color:#c62828;border:1px solid #ffcdd2;}
    .flash.success{background:#e8f5e9;color:#2e7d32;border:1px solid #c8e6c9;}
    .field{margin-bottom:20px;}
    .field label{display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#7F8C8D;margin-bottom:6px;}
    .field input{width:100%;padding:13px 16px;border:1.5px solid #DDD5CB;border-radius:8px;font-family:'Lato',sans-serif;font-size:.95rem;outline:none;transition:border-color .2s;}
    .field input:focus{border-color:#2C3E50;}
    .btn{width:100%;padding:14px;border:none;border-radius:8px;font-family:'Lato',sans-serif;font-size:.95rem;font-weight:700;cursor:pointer;transition:all .2s;}
    .btn-primary{background:#2C3E50;color:#fff;}
    .btn-primary:hover{opacity:.88;transform:translateY(-1px);box-shadow:0 6px 20px rgba(44,62,80,.25);}
    .invite-card{background:linear-gradient(135deg,#e8f4fd,#f0e8fd);border:1px solid #c8d8f0;border-radius:12px;padding:20px;margin-bottom:24px;}
    .invite-from{font-weight:700;font-size:1rem;color:#2C3E50;}
    .invite-sub{font-size:.82rem;color:#7F8C8D;margin-top:4px;margin-bottom:16px;}
    .step{display:flex;gap:14px;align-items:flex-start;margin-bottom:16px;}
    .step-num{width:28px;height:28px;border-radius:50%;background:#2C3E50;color:#fff;font-size:.78rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
    .step-text{font-size:.85rem;color:#7F8C8D;line-height:1.5;}
    .divider{border:none;border-top:1px solid #DDD5CB;margin:24px 0;}
    .logout-link{text-align:center;margin-top:16px;font-size:.82rem;color:#7F8C8D;}
    .logout-link a{color:#2C3E50;font-weight:600;}
    </style>
</head>
<body>
<div class="connect-box">
    <div class="logo">
        <div class="logo-icon">💕</div>
        <div class="logo-name">Projeto Nós Dois</div>
        <div class="logo-sub">Olá, <?= sanitize($user['name']) ?>! Falta pouco...</div>
    </div>

    <div class="card">
        <?php if ($pendingInvite): ?>
        <div class="invite-card">
            <div class="invite-from">💌 <?= sanitize($pendingInvite['sender_name']) ?> te convidou!</div>
            <div class="invite-sub">Aceite o convite para começar a história de vocês.</div>
            <a href="<?= BASE_URL ?>/api/invite.php?token=<?= $pendingInvite['token'] ?>&action=accept" class="btn btn-primary" style="display:block;text-align:center;text-decoration:none;">Aceitar convite 💕</a>
        </div>
        <hr class="divider">
        <?php endif; ?>

        <h2 class="card-title">Conecte seu(sua) parceiro(a)</h2>
        <p class="card-sub">Digite o e-mail cadastrado do seu parceiro(a) para criar o casal.</p>

        <?php if ($error): ?>
        <div class="flash error"><?= sanitize($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="flash success"><?= sanitize($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="field">
                <label>E-mail do(a) parceiro(a)</label>
                <input type="email" name="partner_email" placeholder="parceiro@email.com" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary">Conectar agora 💕</button>
        </form>

        <hr class="divider">

        <div style="color:#7F8C8D;font-size:.82rem;margin-bottom:4px;font-weight:600;">Como funciona:</div>
        <div class="step">
            <div class="step-num">1</div>
            <div class="step-text">Seu(sua) parceiro(a) precisa criar uma conta no Projeto Nós Dois primeiro.</div>
        </div>
        <div class="step">
            <div class="step-num">2</div>
            <div class="step-text">Digite o e-mail que ele(a) usou no cadastro.</div>
        </div>
        <div class="step">
            <div class="step-num">3</div>
            <div class="step-text">Pronto! Vocês estarão conectados e podem começar a construir a história de vocês.</div>
        </div>
    </div>

    <div class="logout-link">
        <a href="<?= BASE_URL ?>/api/auth.php?action=logout">Sair da conta</a>
    </div>
</div>
</body>
</html>
