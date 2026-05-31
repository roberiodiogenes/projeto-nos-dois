<?php
$pageTitle = 'Gerenciar Cartas';
require_once __DIR__ . '/includes/admin-header.php';

$db = getDB();

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete') {
        $id = (int)$_POST['letter_id'];
        $db->prepare("DELETE FROM letters WHERE id = ?")->execute([$id]);
        $_SESSION['admin_flash']['success'] = 'Carta removida.';
        header('Location: letters.php'); exit;
    }
    if ($_POST['action'] === 'process_queue') {
        require_once __DIR__ . '/../includes/mailer.php';
        $n = processEmailQueue(50);
        $_SESSION['admin_flash']['success'] = "Fila processada: {$n} e-mail(s) enviado(s).";
        header('Location: letters.php'); exit;
    }
}

// Stats
$stmt = $db->query("SELECT letter_type, COUNT(*) as n FROM letters GROUP BY letter_type");
$typeStats = [];
foreach ($stmt->fetchAll() as $r) $typeStats[$r['letter_type']] = $r['n'];

$queuePending = $db->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending'")->fetchColumn();
$queueFailed  = $db->query("SELECT COUNT(*) FROM email_queue WHERE status = 'failed'")->fetchColumn();

// Cartas recentes
$letters = $db->query("SELECT l.*,
    ua.name as author_name, ur.name as rec_name,
    c.couple_name
    FROM letters l
    JOIN users ua  ON l.author_id    = ua.id
    JOIN users ur  ON l.recipient_id = ur.id
    JOIN couples c ON l.couple_id    = c.id
    ORDER BY l.created_at DESC LIMIT 40")->fetchAll();

// Fila de e-mail
$emailQueue = $db->query("SELECT * FROM email_queue ORDER BY created_at DESC LIMIT 20")->fetchAll();

$typeBadge = [
    'free'    => ['🟢 Aberta',  '#27ae60'],
    'together'=> ['🟣 Juntos',  '#8e44ad'],
    'dated'   => ['🔵 Datada',  '#2980b9'],
    'special' => ['🔴 Especial','#c0392b'],
];
?>

<!-- Stats -->
<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:24px;">
    <?php foreach ($typeBadge as $type => [$label, $color]): ?>
    <div class="stat-box">
        <div class="icon-wrap" style="background:<?= $color ?>22;">
            <div style="width:10px;height:10px;border-radius:50%;background:<?= $color ?>;"></div>
        </div>
        <div class="num"><?= $typeStats[$type] ?? 0 ?></div>
        <div class="lbl"><?= $label ?></div>
    </div>
    <?php endforeach; ?>
    <div class="stat-box">
        <div class="icon-wrap" style="background:rgba(245,158,11,.15);">
            <i data-feather="mail" style="width:16px;height:16px;color:#f59e0b;"></i>
        </div>
        <div class="num"><?= $queuePending ?></div>
        <div class="lbl">E-mails pendentes</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">

<!-- Cartas -->
<div class="acard">
    <div class="acard-title">
        <i data-feather="mail" style="width:15px;height:15px;"></i> Cartas Recentes
    </div>
    <table class="atable">
        <thead>
            <tr>
                <th>Título</th>
                <th>Tipo</th>
                <th>Casal</th>
                <th>De → Para</th>
                <th>Status</th>
                <th>Data</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($letters as $l): 
            [$label, $color] = $typeBadge[$l['letter_type']] ?? ['?','#666'];
        ?>
        <tr>
            <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#fff;">
                <?= sanitize($l['title']) ?>
            </td>
            <td><span style="background:<?= $color ?>22;color:<?= $color ?>;padding:2px 8px;border-radius:99px;font-size:.68rem;font-weight:700;">
                <?= $label ?>
            </span></td>
            <td style="color:var(--admin-muted);font-size:.8rem;"><?= sanitize($l['couple_name'] ?? '—') ?></td>
            <td style="font-size:.78rem;color:var(--admin-muted);">
                <?= sanitize($l['author_name']) ?> → <?= sanitize($l['rec_name']) ?>
            </td>
            <td style="font-size:.75rem;">
                <?php if ($l['is_rejected']): ?>
                <span style="color:#f87171;">✕ Recusada</span>
                <?php elseif ($l['is_read']): ?>
                <span style="color:#4ade80;">✓ Lida</span>
                <?php elseif ($l['letter_type']==='dated' && !$l['delivered']): ?>
                <span style="color:#60a5fa;">⏳ <?= formatDate($l['deliver_at'],'d/m/Y') ?></span>
                <?php elseif ($l['letter_type']==='special' && $l['released_at']): ?>
                <span style="color:#c084fc;">💜 Liberada</span>
                <?php elseif ($l['letter_type']==='special'): ?>
                <span style="color:var(--admin-muted);">🔒 Aguardando</span>
                <?php else: ?>
                <span style="color:var(--admin-muted);">Não lida</span>
                <?php endif; ?>
            </td>
            <td style="color:var(--admin-muted);font-size:.75rem;"><?= formatDate($l['created_at'],'d/m/Y') ?></td>
            <td>
                <form method="POST" onsubmit="return confirm('Remover esta carta?')">
                    <input type="hidden" name="action"    value="delete">
                    <input type="hidden" name="letter_id" value="<?= $l['id'] ?>">
                    <button type="submit" class="abtn abtn-danger" style="padding:4px 8px;">
                        <i data-feather="trash-2" style="width:12px;height:12px;"></i>
                    </button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Fila de E-mail -->
<div>
    <div class="acard" style="margin-bottom:16px;">
        <div class="acard-title">
            <i data-feather="send" style="width:15px;height:15px;"></i> Fila de E-mail
            <?php if ($queueFailed): ?>
            <span class="badge badge-red" style="margin-left:auto;"><?= $queueFailed ?> falhas</span>
            <?php endif; ?>
        </div>
        <p style="color:var(--admin-muted);font-size:.8rem;margin-bottom:12px;">
            Pendentes: <strong style="color:#fff;"><?= $queuePending ?></strong>
            &nbsp;·&nbsp;
            Falhas: <strong style="color:#f87171;"><?= $queueFailed ?></strong>
        </p>
        <form method="POST">
            <input type="hidden" name="action" value="process_queue">
            <button type="submit" class="abtn abtn-primary" style="width:100%;justify-content:center;">
                <i data-feather="send" style="width:13px;height:13px;"></i> Processar fila agora
            </button>
        </form>
        <p style="color:var(--admin-muted);font-size:.72rem;margin-top:10px;line-height:1.5;">
            Configure o Cron Job no cPanel do HostGator para rodar <code>api/cron.php</code> a cada 5 minutos para entrega automática.
        </p>
    </div>

    <div class="acard">
        <div class="acard-title"><i data-feather="list" style="width:15px;height:15px;"></i> Últimos e-mails</div>
        <?php foreach (array_slice($emailQueue, 0, 10) as $e): ?>
        <div style="padding:8px 0;border-bottom:1px solid var(--admin-border);font-size:.78rem;">
            <div style="color:#fff;margin-bottom:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                <?= sanitize($e['subject']) ?>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <span style="color:var(--admin-muted);"><?= sanitize($e['to_email']) ?></span>
                <span class="badge <?= $e['status']==='sent' ? 'badge-green' : ($e['status']==='failed' ? 'badge-red' : 'badge-blue') ?>"
                      style="font-size:.6rem;">
                    <?= $e['status'] ?>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

</div><!-- /grid -->

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
