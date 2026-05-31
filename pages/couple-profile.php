<?php
require_once __DIR__ . '/../includes/config.php';
requireCouple();

$pageTitle = 'Perfil do Casal';
$db = getDB();
$couple = getCurrentCouple();
$user = getCurrentUser();
$coupleId = $couple['id'];

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_couple') {
        $coupleName = trim($_POST['couple_name'] ?? '');
        $relStart = $_POST['relationship_start'] ?: null;
        $anniversary = $_POST['anniversary'] ?: null;
        $db->prepare("UPDATE couples SET couple_name=?, relationship_start=?, anniversary=? WHERE id=?")
           ->execute([$coupleName ?: null, $relStart, $anniversary, $coupleId]);
        $_SESSION['flash']['success'] = 'Perfil do casal atualizado! 💕';
        header('Location: couple-profile.php');
        exit;
    }
    if ($_POST['action'] === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $birthdate = $_POST['birthdate'] ?: null;
        if ($name) {
            // Upload avatar
            $avatarName = $user['avatar'];
            if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
                $file = $_FILES['avatar'];
                if (in_array($file['type'], ALLOWED_IMAGE_TYPES)) {
                    // Avatar: max 400px quadrado, qualidade 82
                    $avatarName = getImageSaveName('avatar', $user['id']);
                    $uploadDir  = UPLOADS_PATH . 'avatars/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    saveImageCompressed($file['tmp_name'], $uploadDir . $avatarName, 400, 400, 82);
                }
            }
            $db->prepare("UPDATE users SET name=?, bio=?, birthdate=?, avatar=? WHERE id=?")
               ->execute([$name, $bio, $birthdate, $avatarName, $user['id']]);
            $_SESSION['flash']['success'] = 'Seu perfil foi atualizado!';
            header('Location: couple-profile.php');
            exit;
        }
    }
    if ($_POST['action'] === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (verifyPassword($current, $user['password'])) {
            if ($new === $confirm && strlen($new) >= 8) {
                $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([hashPassword($new), $user['id']]);
                $_SESSION['flash']['success'] = 'Senha alterada com sucesso!';
            } else {
                $_SESSION['flash']['error'] = 'Senhas não conferem ou muito curta.';
            }
        } else {
            $_SESSION['flash']['error'] = 'Senha atual incorreta.';
        }
        header('Location: couple-profile.php');
        exit;
    }
}

// Dados do parceiro
$partnerId = ($couple['user1_id'] == $user['id']) ? $couple['user2_id'] : $couple['user1_id'];
$stmt = $db->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$partnerId]);
$partner = $stmt->fetch();

// Stats
$stmt = $db->prepare("SELECT COUNT(*) FROM timeline_events WHERE couple_id=?"); $stmt->execute([$coupleId]); $tEvents = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM photos WHERE couple_id=?"); $stmt->execute([$coupleId]); $tPhotos = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM letters WHERE couple_id=?"); $stmt->execute([$coupleId]); $tLetters = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM vouchers WHERE couple_id=?"); $stmt->execute([$coupleId]); $tVouchers = $stmt->fetchColumn();

$daysTogether = 0;
if ($couple['relationship_start']) {
    $start = new DateTime($couple['relationship_start']);
    $daysTogether = (new DateTime())->diff($start)->days;
}

include __DIR__ . '/../includes/header.php';
?>
<style>
.profile-hero{background:var(--color-primary);border-radius:var(--radius-lg);padding:36px;color:#fff;text-align:center;margin-bottom:32px;position:relative;overflow:hidden;}
.profile-hero::before{content:'♥';position:absolute;font-size:12rem;opacity:.04;right:-20px;top:-20px;}
.couple-avatars-large{display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:20px;}
.avatar-lg{width:80px;height:80px;border-radius:50%;object-fit:cover;border:4px solid rgba(255,255,255,.3);}
.heart-sep{font-size:1.5rem;margin:0 -8px;z-index:1;}
.couple-name-hero{font-family:var(--font-heading,serif);font-size:2rem;font-weight:600;margin-bottom:6px;}
.couple-since-hero{opacity:.75;font-size:.88rem;}
.stats-row{display:flex;justify-content:center;gap:32px;margin-top:20px;}
.stat-item{text-align:center;}
.stat-n{font-family:var(--font-heading,serif);font-size:1.8rem;font-weight:600;}
.stat-l{font-size:.72rem;opacity:.7;text-transform:uppercase;letter-spacing:.06em;}
.profile-sections{display:grid;grid-template-columns:1fr 1fr;gap:24px;}
.section-card{background:var(--color-bg-card);border:1px solid var(--color-border);border-radius:var(--radius-md);padding:24px;}
.section-title{font-family:var(--font-heading,serif);font-size:1.2rem;font-weight:600;color:var(--color-primary);margin-bottom:20px;display:flex;align-items:center;gap:8px;padding-bottom:12px;border-bottom:1px solid var(--color-border);}
.field{margin-bottom:16px;}
.field label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-text-muted);margin-bottom:6px;}
.field input,.field textarea{width:100%;padding:10px 14px;border:1.5px solid var(--color-border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.9rem;color:var(--color-text);background:var(--color-bg);outline:none;transition:border-color .2s;}
.field input:focus,.field textarea:focus{border-color:var(--color-primary);}
.field textarea{resize:vertical;min-height:70px;}
.partner-card{display:flex;align-items:center;gap:16px;padding:16px;background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-md);}
.partner-avatar{width:52px;height:52px;border-radius:50%;object-fit:cover;}
.partner-name{font-weight:600;}
.partner-sub{font-size:.78rem;color:var(--color-text-muted);}
.danger-zone{border-color:#ffcdd2;}
.danger-zone .section-title{color:#c0392b;}
@media(max-width:768px){.profile-sections{grid-template-columns:1fr;}.stats-row{gap:20px;}}
</style>

<!-- Hero do casal -->
<div class="profile-hero">
    <div class="couple-avatars-large">
        <img src="<?= $user['avatar'] ? UPLOADS_URL . 'avatars/' . $user['avatar'] : ASSETS_URL . '/images/avatar-placeholder.svg' ?>" alt="Você" class="avatar-lg">
        <div class="heart-sep">💕</div>
        <img src="<?= $partner['avatar'] ? UPLOADS_URL . 'avatars/' . $partner['avatar'] : ASSETS_URL . '/images/avatar-placeholder.svg' ?>" alt="<?= sanitize($partner['name']) ?>" class="avatar-lg">
    </div>
    <div class="couple-name-hero"><?= sanitize($couple['couple_name'] ?? $user['name'] . ' & ' . $partner['name']) ?></div>
    <?php if ($couple['relationship_start']): ?>
    <div class="couple-since-hero">Juntos desde <?= formatDate($couple['relationship_start']) ?> · <?= number_format($daysTogether, 0, ',', '.') ?> dias</div>
    <?php endif; ?>
    <div class="stats-row">
        <div class="stat-item"><div class="stat-n"><?= $tEvents ?></div><div class="stat-l">Momentos</div></div>
        <div class="stat-item"><div class="stat-n"><?= $tPhotos ?></div><div class="stat-l">Fotos</div></div>
        <div class="stat-item"><div class="stat-n"><?= $tLetters ?></div><div class="stat-l">Cartas</div></div>
        <div class="stat-item"><div class="stat-n"><?= $tVouchers ?></div><div class="stat-l">Vales</div></div>
    </div>
</div>

<div class="profile-sections">
    <!-- Perfil do casal -->
    <div class="section-card">
        <h2 class="section-title"><i data-feather="heart" style="width:18px;height:18px;"></i> Casal</h2>
        <form method="POST">
            <input type="hidden" name="action" value="update_couple">
            <div class="field">
                <label>Nome do casal</label>
                <input type="text" name="couple_name" value="<?= sanitize($couple['couple_name'] ?? '') ?>" placeholder='ex: "João & Maria"'>
            </div>
            <div class="field">
                <label>Data de início do relacionamento</label>
                <input type="date" name="relationship_start" value="<?= htmlspecialchars($couple['relationship_start'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Data de aniversário</label>
                <input type="date" name="anniversary" value="<?= htmlspecialchars($couple['anniversary'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Salvar</button>
        </form>
    </div>

    <!-- Meu perfil -->
    <div class="section-card">
        <h2 class="section-title"><i data-feather="user" style="width:18px;height:18px;"></i> Meu Perfil</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="update_profile">
            <div class="field">
                <label>Foto de perfil</label>
                <input type="file" name="avatar" accept="image/*">
            </div>
            <div class="field">
                <label>Nome</label>
                <input type="text" name="name" value="<?= sanitize($user['name']) ?>" required>
            </div>
            <div class="field">
                <label>Data de nascimento</label>
                <input type="date" name="birthdate" value="<?= htmlspecialchars($user['birthdate'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Bio</label>
                <textarea name="bio" placeholder="Uma frase sobre você..."><?= sanitize($user['bio'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Salvar</button>
        </form>
    </div>

    <!-- Parceiro(a) -->
    <div class="section-card">
        <h2 class="section-title"><i data-feather="users" style="width:18px;height:18px;"></i> Parceiro(a)</h2>
        <div class="partner-card">
            <img src="<?= $partner['avatar'] ? UPLOADS_URL . 'avatars/' . $partner['avatar'] : ASSETS_URL . '/images/avatar-placeholder.svg' ?>" alt="" class="partner-avatar">
            <div>
                <div class="partner-name"><?= sanitize($partner['name']) ?></div>
                <div class="partner-sub"><?= sanitize($partner['email']) ?></div>
                <?php if ($partner['bio']): ?>
                <div class="partner-sub" style="margin-top:4px;font-style:italic;">"<?= sanitize($partner['bio']) ?>"</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Alterar senha -->
    <div class="section-card">
        <h2 class="section-title"><i data-feather="lock" style="width:18px;height:18px;"></i> Alterar Senha</h2>
        <form method="POST">
            <input type="hidden" name="action" value="change_password">
            <div class="field">
                <label>Senha atual</label>
                <input type="password" name="current_password" required>
            </div>
            <div class="field">
                <label>Nova senha</label>
                <input type="password" name="new_password" minlength="8" required>
            </div>
            <div class="field">
                <label>Confirmar nova senha</label>
                <input type="password" name="confirm_password" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-secondary" style="width:100%;justify-content:center;">Alterar senha</button>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
