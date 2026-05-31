<?php
$pageTitle = 'Gerenciar Usuários';
require_once __DIR__ . '/includes/admin-header.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'toggle_user') {
        $id = (int)$_POST['user_id'];
        $db->prepare("UPDATE users SET is_active = NOT is_active WHERE id=?")->execute([$id]);
        header('Location: users.php'); exit;
    }
    if ($_POST['action'] === 'delete_user') {
        $id = (int)$_POST['user_id'];
        $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
        $_SESSION['admin_flash']['success'] = 'Usuário removido.';
        header('Location: users.php'); exit;
    }
}

$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$where = $search ? "WHERE u.name LIKE ? OR u.email LIKE ?" : "";
$params = $search ? ["%$search%", "%$search%"] : [];

$countStmt = $db->prepare("SELECT COUNT(*) FROM users u $where");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $db->prepare("
    SELECT u.*, c.id as couple_id, c.couple_name
    FROM users u
    LEFT JOIN couples c ON (c.user1_id=u.id OR c.user2_id=u.id) AND c.status='active'
    $where
    ORDER BY u.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <form style="display:flex;gap:10px;">
        <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="Buscar por nome ou e-mail..."
               style="padding:9px 14px;border:1.5px solid var(--admin-border);border-radius:var(--radius);background:rgba(255,255,255,.05);color:var(--admin-text);font-family:'Lato',sans-serif;font-size:.85rem;outline:none;width:280px;">
        <button type="submit" class="abtn abtn-primary">
            <i data-feather="search" style="width:14px;height:14px;"></i> Buscar
        </button>
        <?php if ($search): ?>
        <a href="users.php" class="abtn abtn-ghost">Limpar</a>
        <?php endif; ?>
    </form>
    <span style="color:var(--admin-muted);font-size:.82rem;"><?= number_format($total) ?> usuário(s)</span>
</div>

<div class="acard">
    <table class="atable">
        <thead>
            <tr>
                <th>#</th>
                <th>Nome</th>
                <th>E-mail</th>
                <th>Gênero</th>
                <th>Status</th>
                <th>Casal</th>
                <th>Cadastro</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td style="color:var(--admin-muted);"><?= $u['id'] ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <?php if ($u['avatar']): ?>
                        <img src="<?= UPLOADS_URL ?>avatars/<?= htmlspecialchars($u['avatar']) ?>" style="width:28px;height:28px;border-radius:50%;object-fit:cover;">
                        <?php else: ?>
                        <div style="width:28px;height:28px;border-radius:50%;background:rgba(74,144,217,.3);display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;color:#4A90D9;">
                            <?= strtoupper(substr($u['name'],0,1)) ?>
                        </div>
                        <?php endif; ?>
                        <span><?= sanitize($u['name']) ?></span>
                    </div>
                </td>
                <td style="color:var(--admin-muted);font-size:.82rem;"><?= sanitize($u['email']) ?></td>
                <td style="color:var(--admin-muted);">
                    <?= $u['gender'] === 'male' ? '♂️' : ($u['gender'] === 'female' ? '♀️' : '—') ?>
                </td>
                <td>
                    <span class="badge <?= $u['is_active'] ? 'badge-green' : 'badge-red' ?>">
                        <?= $u['is_active'] ? 'Ativo' : 'Inativo' ?>
                    </span>
                </td>
                <td>
                    <?php if ($u['couple_id']): ?>
                    <a href="couples.php" style="color:var(--admin-accent);font-size:.8rem;">
                        💕 <?= sanitize($u['couple_name'] ?? 'Ver casal') ?>
                    </a>
                    <?php else: ?>
                    <span style="color:var(--admin-muted);font-size:.8rem;">—</span>
                    <?php endif; ?>
                </td>
                <td style="color:var(--admin-muted);"><?= formatDate($u['created_at'], 'd/m/Y') ?></td>
                <td>
                    <div style="display:flex;gap:4px;">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="toggle_user">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="abtn abtn-ghost" style="padding:5px 8px;" title="<?= $u['is_active'] ? 'Desativar' : 'Ativar' ?>">
                                <i data-feather="<?= $u['is_active'] ? 'user-x' : 'user-check' ?>" style="width:13px;height:13px;"></i>
                            </button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Excluir este usuário permanentemente?')">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button type="submit" class="abtn abtn-danger" style="padding:5px 8px;">
                                <i data-feather="trash-2" style="width:13px;height:13px;"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
    <div style="display:flex;justify-content:center;gap:6px;margin-top:20px;">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <a href="?page=<?= $p ?><?= $search ? '&q=' . urlencode($search) : '' ?>"
           class="abtn <?= $p === $page ? 'abtn-primary' : 'abtn-ghost' ?>" style="padding:6px 12px;">
            <?= $p ?>
        </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
