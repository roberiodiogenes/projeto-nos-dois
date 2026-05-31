<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/admin-header.php';

$db = getDB();

// Stats gerais
$stats = [];
$tables = ['users' => 'Usuários', 'couples' => 'Casais', 'timeline_events' => 'Momentos', 'photos' => 'Fotos', 'letters' => 'Cartas', 'vouchers' => 'Vales', 'time_capsules' => 'Cápsulas', 'albums' => 'Álbuns'];
foreach ($tables as $table => $label) {
    $stmt = $db->query("SELECT COUNT(*) FROM $table");
    $stats[$table] = ['count' => $stmt->fetchColumn(), 'label' => $label];
}

// Usuários recentes
$stmt = $db->query("SELECT u.*, c.couple_name FROM users u LEFT JOIN couples c ON (c.user1_id=u.id OR c.user2_id=u.id) ORDER BY u.created_at DESC LIMIT 8");
$recentUsers = $stmt->fetchAll();

// Tema ativo
$activeTheme = getActiveTheme();
?>

<div class="stat-grid">
    <?php
    $colors = ['#4A90D9','#7c3aed','#059669','#d97706','#dc2626','#0891b2','#db2777','#65a30d'];
    $icons  = ['users','heart','clock','image','mail','gift','archive','folder'];
    $i = 0;
    foreach (array_slice($stats, 0, 8) as $key => $s):
    ?>
    <div class="stat-box">
        <div class="icon-wrap" style="background:<?= $colors[$i] ?>22;">
            <i data-feather="<?= $icons[$i] ?>" style="width:18px;height:18px;color:<?= $colors[$i] ?>;"></i>
        </div>
        <div class="num"><?= number_format($s['count']) ?></div>
        <div class="lbl"><?= $s['label'] ?></div>
    </div>
    <?php $i++; endforeach; ?>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
    <!-- Usuários recentes -->
    <div class="acard">
        <div class="acard-title">
            <i data-feather="users" style="width:16px;height:16px;"></i> Usuários Recentes
            <a href="users.php" class="abtn abtn-ghost" style="margin-left:auto;padding:4px 10px;font-size:.72rem;">Ver todos</a>
        </div>
        <table class="atable">
            <thead>
                <tr>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Status</th>
                    <th>Cadastro</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentUsers as $u): ?>
                <tr>
                    <td><?= sanitize($u['name']) ?></td>
                    <td style="color:var(--admin-muted);"><?= sanitize($u['email']) ?></td>
                    <td>
                        <span class="badge <?= $u['couple_status'] === 'coupled' ? 'badge-green' : 'badge-blue' ?>">
                            <?= $u['couple_status'] === 'coupled' ? '💕 Casal' : 'Solteiro(a)' ?>
                        </span>
                    </td>
                    <td style="color:var(--admin-muted);"><?= formatDate($u['created_at'], 'd/m/Y') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Status do sistema -->
    <div style="display:flex;flex-direction:column;gap:16px;">
        <div class="acard">
            <div class="acard-title"><i data-feather="palette" style="width:16px;height:16px;"></i> Tema Ativo</div>
            <div style="font-size:1rem;font-weight:700;color:#fff;margin-bottom:6px;">
                <?= ucfirst($activeTheme['slug']) ?>
            </div>
            <div style="color:var(--admin-muted);font-size:.8rem;margin-bottom:14px;">
                Clique para gerenciar temas e cores
            </div>
            <a href="themes.php" class="abtn abtn-primary" style="width:100%;justify-content:center;">
                <i data-feather="edit" style="width:14px;height:14px;"></i> Gerenciar Temas
            </a>
        </div>

        <div class="acard">
            <div class="acard-title"><i data-feather="menu" style="width:16px;height:16px;"></i> Navegação</div>
            <div style="color:var(--admin-muted);font-size:.8rem;margin-bottom:14px;">
                Adicione, remova ou reorganize os itens do menu principal do site.
            </div>
            <a href="nav-manager.php" class="abtn abtn-ghost" style="width:100%;justify-content:center;">
                <i data-feather="list" style="width:14px;height:14px;"></i> Editar Menu
            </a>
        </div>

        <div class="acard">
            <div class="acard-title"><i data-feather="settings" style="width:16px;height:16px;"></i> Configurações</div>
            <a href="settings.php" class="abtn abtn-ghost" style="width:100%;justify-content:center;">Ver configurações</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
