<?php
require_once __DIR__ . '/../includes/config.php';
requireCouple();

$pageTitle = 'Início';
$user = getCurrentUser();
$couple = getCurrentCouple();
$db = getDB();
$coupleId = $couple['id'];

// Buscar dados para o dashboard
$stmt = $db->prepare("SELECT COUNT(*) FROM timeline_events WHERE couple_id = ?");
$stmt->execute([$coupleId]); $totalEvents = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM photos WHERE couple_id = ?");
$stmt->execute([$coupleId]); $totalPhotos = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM letters WHERE couple_id = ? AND is_read = 0");
$stmt->execute([$coupleId]); $unreadLetters = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM vouchers WHERE couple_id = ? AND is_redeemed = 0");
$stmt->execute([$coupleId]); $activeVouchers = $stmt->fetchColumn();

// Próximas cápsulas para abrir
$stmt = $db->prepare("SELECT * FROM time_capsules WHERE couple_id = ? AND is_locked = 1 AND unlock_date > NOW() ORDER BY unlock_date ASC LIMIT 1");
$stmt->execute([$coupleId]); $nextCapsule = $stmt->fetch();

// Últimos eventos da linha do tempo
$stmt = $db->prepare("SELECT * FROM timeline_events WHERE couple_id = ? ORDER BY event_date DESC LIMIT 3");
$stmt->execute([$coupleId]); $recentEvents = $stmt->fetchAll();

// Calcular dias juntos
$daysTogether = 0;
if ($couple['relationship_start']) {
    $start = new DateTime($couple['relationship_start']);
    $now = new DateTime();
    $daysTogether = $start->diff($now)->days;
}

include __DIR__ . '/../includes/header.php';
?>

<style>
.dashboard-greeting {
    font-family: var(--font-heading, serif);
    font-size: 1.6rem;
    font-weight: 500;
    color: var(--color-primary);
    margin-bottom: 4px;
}
.dashboard-date {
    color: var(--color-text-muted);
    font-size: .88rem;
    margin-bottom: 32px;
}
.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    margin-bottom: 32px;
}
.stat-card {
    background: var(--color-bg-card);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    padding: 20px;
    text-align: center;
    transition: box-shadow var(--transition), transform var(--transition);
}
.stat-card:hover { box-shadow: var(--shadow-md); transform: translateY(-2px); }
.stat-icon {
    width: 40px; height: 40px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 12px;
    background: var(--color-primary);
    color: #fff;
}
.stat-number {
    font-family: var(--font-heading, serif);
    font-size: 2rem;
    font-weight: 600;
    color: var(--color-primary);
    line-height: 1;
}
.stat-label {
    font-size: .78rem;
    color: var(--color-text-muted);
    text-transform: uppercase;
    letter-spacing: .06em;
    margin-top: 4px;
}
.days-together-card {
    background: var(--color-primary);
    color: #fff;
    border-radius: var(--radius-lg);
    padding: 32px;
    text-align: center;
    margin-bottom: 32px;
    position: relative;
    overflow: hidden;
}
.days-together-card::before {
    content: '♥';
    position: absolute;
    font-size: 8rem;
    opacity: .06;
    right: -10px; bottom: -20px;
}
.days-number {
    font-family: var(--font-heading, serif);
    font-size: 4rem;
    font-weight: 600;
    line-height: 1;
}
.days-label { opacity: .75; margin-top: 8px; }
.couple-names {
    font-family: var(--font-heading, serif);
    font-size: 1.4rem;
    margin-top: 12px;
    opacity: .9;
    font-style: italic;
}
.section-title {
    font-family: var(--font-heading, serif);
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 16px;
    color: var(--color-primary);
    display: flex;
    align-items: center;
    gap: 10px;
}
.event-item {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    padding: 14px 0;
    border-bottom: 1px solid var(--color-border);
}
.event-item:last-child { border-bottom: none; }
.event-dot {
    width: 10px; height: 10px;
    border-radius: 50%;
    background: var(--color-accent);
    margin-top: 6px;
    flex-shrink: 0;
}
.event-title { font-weight: 600; font-size: .92rem; }
.event-date { font-size: .78rem; color: var(--color-text-muted); margin-top: 2px; }
.capsule-banner {
    background: linear-gradient(135deg, var(--color-secondary), var(--color-primary));
    color: #fff;
    border-radius: var(--radius-md);
    padding: 20px 24px;
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 32px;
}
.capsule-icon { font-size: 2rem; }
.capsule-info .title { font-weight: 700; }
.capsule-info .sub { font-size: .82rem; opacity: .8; margin-top: 2px; }
.quick-actions {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
    margin-bottom: 32px;
}
.quick-action-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    padding: 20px 12px;
    background: var(--color-bg-card);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    text-decoration: none;
    color: var(--color-text);
    transition: all var(--transition);
    font-size: .82rem;
    text-align: center;
}
.quick-action-btn:hover {
    background: var(--color-primary);
    color: #fff;
    border-color: var(--color-primary);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}
.qa-icon { width: 28px; height: 28px; }
@media (max-width: 768px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .quick-actions { grid-template-columns: repeat(2, 1fr); }
}
</style>

<div class="dashboard-greeting">
    Olá, <?= sanitize(explode(' ', $user['name'])[0]) ?> ♥
</div>
<div class="dashboard-date">
    <?= strftime('%A, %d de %B de %Y', time()) ?> — 
    <?= $couple['couple_name'] ? sanitize($couple['couple_name']) : 'Nosso casal' ?>
</div>

<!-- Dias juntos -->
<?php if ($daysTogether > 0): ?>
<div class="days-together-card">
    <div class="days-number"><?= number_format($daysTogether, 0, ',', '.') ?></div>
    <div class="days-label">dias juntos</div>
    <div class="couple-names">
        <?= sanitize($couple['user1_name']) ?> & <?= sanitize($couple['user2_name']) ?>
    </div>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="stats-grid">
    <a href="../pages/timeline.php" class="stat-card" style="text-decoration:none;">
        <div class="stat-icon"><i data-feather="clock" style="width:20px;height:20px;"></i></div>
        <div class="stat-number"><?= $totalEvents ?></div>
        <div class="stat-label">Momentos</div>
    </a>
    <a href="../pages/albums.php" class="stat-card" style="text-decoration:none;">
        <div class="stat-icon" style="background:var(--color-secondary);"><i data-feather="image" style="width:20px;height:20px;"></i></div>
        <div class="stat-number"><?= $totalPhotos ?></div>
        <div class="stat-label">Fotos</div>
    </a>
    <a href="../pages/letters.php" class="stat-card" style="text-decoration:none;">
        <div class="stat-icon" style="background:var(--color-accent);"><i data-feather="mail" style="width:20px;height:20px;"></i></div>
        <div class="stat-number"><?= $unreadLetters ?></div>
        <div class="stat-label">Cartas novas</div>
    </a>
    <a href="../pages/vouchers.php" class="stat-card" style="text-decoration:none;">
        <div class="stat-icon" style="background:#27AE60;"><i data-feather="gift" style="width:20px;height:20px;"></i></div>
        <div class="stat-number"><?= $activeVouchers ?></div>
        <div class="stat-label">Vales ativos</div>
    </a>
</div>

<!-- Cápsula próxima -->
<?php if ($nextCapsule): ?>
<div class="capsule-banner">
    <div class="capsule-icon">📦</div>
    <div class="capsule-info">
        <div class="title"><?= sanitize($nextCapsule['title']) ?></div>
        <div class="sub">Abre em <?= formatDate($nextCapsule['unlock_date'], 'd/m/Y') ?></div>
    </div>
    <a href="../pages/capsule.php" class="btn btn-secondary" style="margin-left:auto;color:#fff;border-color:rgba(255,255,255,.5);">Ver cápsulas</a>
</div>
<?php endif; ?>

<div class="grid-2" style="gap:24px;">
    <!-- Ações rápidas -->
    <div class="card">
        <div class="section-title"><i data-feather="zap" style="width:18px;height:18px;"></i> Ações Rápidas</div>
        <div class="quick-actions" style="grid-template-columns:repeat(2,1fr);">
            <a href="../pages/timeline.php?action=add" class="quick-action-btn">
                <i data-feather="plus-circle" class="qa-icon"></i>
                Novo momento
            </a>
            <a href="../pages/albums.php?action=upload" class="quick-action-btn">
                <i data-feather="upload" class="qa-icon"></i>
                Adicionar foto
            </a>
            <a href="../pages/letters.php?action=write" class="quick-action-btn">
                <i data-feather="edit-3" class="qa-icon"></i>
                Escrever carta
            </a>
            <a href="../pages/vouchers.php?action=create" class="quick-action-btn">
                <i data-feather="gift" class="qa-icon"></i>
                Criar vale
            </a>
        </div>
    </div>

    <!-- Últimos eventos -->
    <div class="card">
        <div class="section-title"><i data-feather="clock" style="width:18px;height:18px;"></i> Linha do Tempo</div>
        <?php if (empty($recentEvents)): ?>
        <p style="color:var(--color-text-muted);font-size:.88rem;">Nenhum momento registrado ainda. <a href="../pages/timeline.php?action=add">Adicione o primeiro!</a></p>
        <?php else: ?>
        <?php foreach ($recentEvents as $event): ?>
        <div class="event-item">
            <div class="event-dot"></div>
            <div>
                <div class="event-title"><?= sanitize($event['title']) ?></div>
                <div class="event-date"><?= formatDate($event['event_date']) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
        <a href="../pages/timeline.php" class="btn btn-secondary" style="margin-top:12px;width:100%;justify-content:center;">Ver toda a linha do tempo</a>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
