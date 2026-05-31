<?php
require_once __DIR__ . '/../includes/config.php';
requireCouple();

$pageTitle = 'Linha do Tempo';
$db = getDB();
$couple = getCurrentCouple();
$user = getCurrentUser();
$coupleId = $couple['id'];
$action = $_GET['action'] ?? '';

// Processar novo evento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_event') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $date = $_POST['event_date'] ?? '';
        $type = $_POST['event_type'] ?? 'other';
        if ($title && $date) {
            $stmt = $db->prepare("INSERT INTO timeline_events (couple_id, created_by, title, description, event_date, event_type) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$coupleId, $user['id'], $title, $desc, $date, $type]);
            $_SESSION['flash']['success'] = 'Momento adicionado à linha do tempo!';
        }
        header('Location: timeline.php');
        exit;
    }
    if ($_POST['action'] === 'delete_event') {
        $id = (int)$_POST['event_id'];
        $db->prepare("DELETE FROM timeline_events WHERE id = ? AND couple_id = ?")->execute([$id, $coupleId]);
        $_SESSION['flash']['success'] = 'Momento removido.';
        header('Location: timeline.php');
        exit;
    }
}

// Buscar todos os eventos
$stmt = $db->prepare("SELECT te.*, u.name as author_name FROM timeline_events te 
    JOIN users u ON te.created_by = u.id
    WHERE te.couple_id = ? ORDER BY te.event_date DESC");
$stmt->execute([$coupleId]);
$events = $stmt->fetchAll();

// Agrupar por ano
$eventsByYear = [];
foreach ($events as $ev) {
    $year = date('Y', strtotime($ev['event_date']));
    $eventsByYear[$year][] = $ev;
}
krsort($eventsByYear);

$eventTypes = [
    'first_date' => ['label' => 'Primeiro encontro', 'icon' => '💘', 'color' => '#e74c3c'],
    'anniversary' => ['label' => 'Aniversário', 'icon' => '🎉', 'color' => '#9b59b6'],
    'travel' => ['label' => 'Viagem', 'icon' => '✈️', 'color' => '#3498db'],
    'milestone' => ['label' => 'Marco importante', 'icon' => '⭐', 'color' => '#f39c12'],
    'special' => ['label' => 'Momento especial', 'icon' => '💕', 'color' => '#e84393'],
    'other' => ['label' => 'Outro', 'icon' => '📌', 'color' => '#95a5a6'],
];

include __DIR__ . '/../includes/header.php';
?>
<style>
.timeline-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 32px;
}
.timeline-track {
    position: relative;
    padding-left: 40px;
}
.timeline-track::before {
    content: '';
    position: absolute;
    left: 14px; top: 0; bottom: 0;
    width: 2px;
    background: var(--color-border);
}
.year-group { margin-bottom: 40px; }
.year-label {
    font-family: var(--font-heading, serif);
    font-size: 1.6rem;
    font-weight: 600;
    color: var(--color-primary);
    margin-bottom: 20px;
    margin-left: -40px;
    padding-left: 8px;
    border-left: 4px solid var(--color-accent);
}
.timeline-event {
    position: relative;
    margin-bottom: 20px;
    background: var(--color-bg-card);
    border: 1px solid var(--color-border);
    border-radius: var(--radius-md);
    padding: 20px 24px;
    transition: box-shadow var(--transition);
}
.timeline-event:hover { box-shadow: var(--shadow-md); }
.timeline-event::before {
    content: '';
    position: absolute;
    left: -33px; top: 20px;
    width: 12px; height: 12px;
    border-radius: 50%;
    background: var(--color-accent);
    border: 3px solid var(--color-bg);
    box-shadow: 0 0 0 2px var(--color-accent);
}
.event-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
.event-type-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 99px;
    font-size: .7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .05em;
    background: var(--type-color, #eee);
    color: #fff;
    margin-bottom: 6px;
}
.event-title {
    font-family: var(--font-heading, serif);
    font-size: 1.2rem;
    font-weight: 600;
    color: var(--color-primary);
}
.event-date-badge {
    font-size: .78rem;
    color: var(--color-text-muted);
    white-space: nowrap;
}
.event-desc {
    margin-top: 8px;
    font-size: .88rem;
    color: var(--color-text-muted);
    line-height: 1.6;
}
.event-footer {
    margin-top: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: .76rem;
    color: var(--color-text-muted);
}
.btn-delete {
    background: none;
    border: none;
    cursor: pointer;
    color: var(--color-text-muted);
    padding: 4px;
    border-radius: 4px;
    transition: color var(--transition);
}
.btn-delete:hover { color: #c0392b; }

/* Modal */
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.5);
    z-index: 200;
    align-items: center;
    justify-content: center;
}
.modal-overlay.open { display: flex; }
.modal {
    background: var(--color-bg-card);
    border-radius: var(--radius-lg);
    padding: 32px;
    width: 100%;
    max-width: 520px;
    box-shadow: var(--shadow-lg);
    animation: slideUp .3s ease;
}
@keyframes slideUp {
    from { transform: translateY(30px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
.modal-title {
    font-family: var(--font-heading, serif);
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 20px;
    color: var(--color-primary);
}
.field { margin-bottom: 16px; }
.field label {
    display: block;
    font-size: .75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--color-text-muted);
    margin-bottom: 6px;
}
.field input, .field select, .field textarea {
    width: 100%;
    padding: 11px 14px;
    border: 1.5px solid var(--color-border);
    border-radius: var(--radius-sm);
    font-family: var(--font-body);
    font-size: .9rem;
    color: var(--color-text);
    background: var(--color-bg);
    outline: none;
    transition: border-color .2s;
}
.field input:focus, .field select:focus, .field textarea:focus {
    border-color: var(--color-primary);
}
.field textarea { resize: vertical; min-height: 80px; }
.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--color-text-muted);
}
.empty-state .empty-icon { font-size: 3rem; margin-bottom: 12px; }
.empty-state h3 { font-family: var(--font-heading, serif); font-size: 1.3rem; color: var(--color-primary); margin-bottom: 8px; }
</style>

<div class="timeline-header">
    <div>
        <h1 class="page-title">Linha do Tempo</h1>
        <p class="page-subtitle">A história de vocês dois, registrada com carinho.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal()">
        <i data-feather="plus" style="width:16px;height:16px;"></i> Novo momento
    </button>
</div>

<?php if (empty($events)): ?>
<div class="empty-state card">
    <div class="empty-icon">📅</div>
    <h3>Nenhum momento ainda</h3>
    <p>Comece registrando o primeiro encontro, a data especial que uniu vocês dois.</p>
    <button class="btn btn-primary" onclick="openModal()" style="margin-top:16px;">Adicionar primeiro momento</button>
</div>
<?php else: ?>
<div class="timeline-track">
    <?php foreach ($eventsByYear as $year => $yearEvents): ?>
    <div class="year-group">
        <div class="year-label"><?= $year ?></div>
        <?php foreach ($yearEvents as $ev):
            $typeInfo = $eventTypes[$ev['event_type']] ?? $eventTypes['other'];
        ?>
        <div class="timeline-event">
            <div class="event-header">
                <div>
                    <div class="event-type-badge" style="--type-color:<?= $typeInfo['color'] ?>;">
                        <?= $typeInfo['icon'] ?> <?= $typeInfo['label'] ?>
                    </div>
                    <div class="event-title"><?= sanitize($ev['title']) ?></div>
                </div>
                <span class="event-date-badge"><?= formatDate($ev['event_date'], 'd/m/Y') ?></span>
            </div>
            <?php if ($ev['description']): ?>
            <div class="event-desc"><?= nl2br(sanitize($ev['description'])) ?></div>
            <?php endif; ?>
            <div class="event-footer">
                <span>Adicionado por <?= sanitize($ev['author_name']) ?></span>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Remover este momento?')">
                    <input type="hidden" name="action" value="delete_event">
                    <input type="hidden" name="event_id" value="<?= $ev['id'] ?>">
                    <button type="submit" class="btn-delete">
                        <i data-feather="trash-2" style="width:14px;height:14px;"></i>
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Modal: Novo evento -->
<div class="modal-overlay <?= $action === 'add' ? 'open' : '' ?>" id="addModal" onclick="closeModalOutside(event)">
    <div class="modal">
        <h2 class="modal-title">✨ Novo Momento</h2>
        <form method="POST">
            <input type="hidden" name="action" value="add_event">
            <div class="field">
                <label>Título</label>
                <input type="text" name="title" placeholder="ex: Primeiro encontro em..." required>
            </div>
            <div class="field">
                <label>Tipo de momento</label>
                <select name="event_type">
                    <?php foreach ($eventTypes as $val => $info): ?>
                    <option value="<?= $val ?>"><?= $info['icon'] ?> <?= $info['label'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Data</label>
                <input type="date" name="event_date" max="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="field">
                <label>Descrição (opcional)</label>
                <textarea name="description" placeholder="Conta um pouco sobre esse momento..."></textarea>
            </div>
            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar momento</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() { document.getElementById('addModal').classList.add('open'); }
function closeModal() { document.getElementById('addModal').classList.remove('open'); }
function closeModalOutside(e) { if(e.target === document.getElementById('addModal')) closeModal(); }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
