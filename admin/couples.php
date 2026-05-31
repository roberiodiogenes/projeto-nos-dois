<?php
$pageTitle = 'Gerenciar Casais';
require_once __DIR__ . '/includes/admin-header.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_couple') {
        $id = (int)$_POST['couple_id'];
        $db->prepare("UPDATE users SET couple_id=NULL, couple_status='single' WHERE couple_id=?")->execute([$id]);
        $db->prepare("DELETE FROM couples WHERE id=?")->execute([$id]);
        $_SESSION['admin_flash']['success'] = 'Casal removido.';
        header('Location: couples.php'); exit;
    }
}

$stmt = $db->query("
    SELECT c.*,
           u1.name as user1_name, u1.email as user1_email,
           u2.name as user2_name, u2.email as user2_email,
           (SELECT COUNT(*) FROM timeline_events WHERE couple_id=c.id) as events,
           (SELECT COUNT(*) FROM photos WHERE couple_id=c.id) as photos,
           (SELECT COUNT(*) FROM letters WHERE couple_id=c.id) as letters
    FROM couples c
    JOIN users u1 ON c.user1_id = u1.id
    JOIN users u2 ON c.user2_id = u2.id
    ORDER BY c.created_at DESC
");
$couples = $stmt->fetchAll();
?>

<div class="acard">
    <div class="acard-title"><i data-feather="heart" style="width:14px;height:14px;"></i> Casais Cadastrados (<?= count($couples) ?>)</div>
    <table class="atable">
        <thead>
            <tr>
                <th>#</th>
                <th>Nome do casal</th>
                <th>Parceiro 1</th>
                <th>Parceiro 2</th>
                <th>Juntos desde</th>
                <th>Atividade</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($couples as $c): ?>
            <tr>
                <td style="color:var(--admin-muted);"><?= $c['id'] ?></td>
                <td style="font-weight:700;color:#fff;">
                    <?= sanitize($c['couple_name'] ?? $c['user1_name'] . ' & ' . $c['user2_name']) ?>
                </td>
                <td>
                    <div style="font-size:.82rem;"><?= sanitize($c['user1_name']) ?></div>
                    <div style="font-size:.72rem;color:var(--admin-muted);"><?= sanitize($c['user1_email']) ?></div>
                </td>
                <td>
                    <div style="font-size:.82rem;"><?= sanitize($c['user2_name']) ?></div>
                    <div style="font-size:.72rem;color:var(--admin-muted);"><?= sanitize($c['user2_email']) ?></div>
                </td>
                <td style="color:var(--admin-muted);">
                    <?= $c['relationship_start'] ? formatDate($c['relationship_start']) : '—' ?>
                </td>
                <td>
                    <span style="font-size:.75rem;color:var(--admin-muted);">
                        📅 <?= $c['events'] ?> · 📷 <?= $c['photos'] ?> · ✉️ <?= $c['letters'] ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?= $c['status'] === 'active' ? 'badge-green' : 'badge-red' ?>">
                        <?= $c['status'] === 'active' ? '💕 Ativo' : 'Separados' ?>
                    </span>
                </td>
                <td>
                    <form method="POST" onsubmit="return confirm('Desfazer este casal? Todos os dados do casal serão perdidos.')">
                        <input type="hidden" name="action" value="delete_couple">
                        <input type="hidden" name="couple_id" value="<?= $c['id'] ?>">
                        <button type="submit" class="abtn abtn-danger" style="padding:5px 10px;">
                            <i data-feather="trash-2" style="width:13px;height:13px;"></i>
                        </button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
