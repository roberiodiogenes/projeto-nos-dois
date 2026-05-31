<?php
require_once __DIR__ . '/../includes/config.php';
requireCouple();

$pageTitle = 'Vales & Cupons';
$db = getDB();
$couple = getCurrentCouple();
$user = getCurrentUser();
$coupleId = $couple['id'];
$partnerId = ($couple['user1_id'] == $user['id']) ? $couple['user2_id'] : $couple['user1_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_voucher') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $type = $_POST['voucher_type'] ?? 'custom';
        $icon = $_POST['icon'] ?? 'gift';
        $color = $_POST['color'] ?? '#e8a4b8';
        $expires = $_POST['expires_at'] ?: null;
        if ($title) {
            $stmt = $db->prepare("INSERT INTO vouchers (couple_id, created_by, for_user_id, title, description, voucher_type, icon, color, expires_at) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$coupleId, $user['id'], $partnerId, $title, $desc, $type, $icon, $color, $expires]);
            $_SESSION['flash']['success'] = 'Vale criado! Que presente! 🎁';
        }
        header('Location: vouchers.php');
        exit;
    }
    if ($_POST['action'] === 'redeem') {
        $id = (int)$_POST['voucher_id'];
        $db->prepare("UPDATE vouchers SET is_redeemed=1, redeemed_at=NOW() WHERE id=? AND for_user_id=? AND is_redeemed=0")->execute([$id, $user['id']]);
        $_SESSION['flash']['success'] = 'Vale resgatado! Aproveite! 🎉';
        header('Location: vouchers.php');
        exit;
    }
    if ($_POST['action'] === 'delete') {
        $id = (int)$_POST['voucher_id'];
        $db->prepare("DELETE FROM vouchers WHERE id=? AND couple_id=? AND created_by=?")->execute([$id, $coupleId, $user['id']]);
        header('Location: vouchers.php');
        exit;
    }
}

// Vales para mim
$stmt = $db->prepare("SELECT v.*, u.name as creator_name FROM vouchers v JOIN users u ON v.created_by = u.id WHERE v.couple_id=? AND v.for_user_id=? ORDER BY v.is_redeemed ASC, v.created_at DESC");
$stmt->execute([$coupleId, $user['id']]);
$myVouchers = $stmt->fetchAll();

// Vales que criei
$stmt = $db->prepare("SELECT v.*, u.name as rec_name FROM vouchers v JOIN users u ON v.for_user_id = u.id WHERE v.couple_id=? AND v.created_by=? ORDER BY v.is_redeemed ASC, v.created_at DESC");
$stmt->execute([$coupleId, $user['id']]);
$createdVouchers = $stmt->fetchAll();

$presets = [
    ['type'=>'massage','icon'=>'✋','label'=>'Vale Massagem','color'=>'#e8a4b8','desc'=>'Uma massagem relaxante te espera'],
    ['type'=>'cinema','icon'=>'🎬','label'=>'Vale Cinema','color'=>'#5b8db8','desc'=>'Filme e pipoca por conta minha'],
    ['type'=>'dinner','icon'=>'🍽️','label'=>'Vale Jantar','color'=>'#8B6F47','desc'=>'Um jantar especial para nós dois'],
    ['type'=>'day_off','icon'=>'😴','label'=>'Dia de Folga','color'=>'#4A6741','desc'=>'Relaxe, hoje é seu dia'],
    ['type'=>'adventure','icon'=>'🗺️','label'=>'Vale Aventura','color'=>'#9b59b6','desc'=>'Uma surpresa especial te aguarda'],
    ['type'=>'custom','icon'=>'✨','label'=>'Personalizado','color'=>'#2C3E50','desc'=>'Crie seu próprio vale'],
];

$action = $_GET['action'] ?? '';
include __DIR__ . '/../includes/header.php';
?>
<style>
.vouchers-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;}
.vouchers-tabs{display:flex;gap:8px;margin-bottom:24px;}
.tab-btn{padding:8px 18px;border:1.5px solid var(--color-border);border-radius:99px;background:none;color:var(--color-text-muted);font-family:var(--font-body);font-size:.82rem;cursor:pointer;transition:all var(--transition);font-weight:600;}
.tab-btn.active{background:var(--color-primary);color:#fff;border-color:var(--color-primary);}
.vouchers-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;}
.voucher-card{border-radius:var(--radius-lg);padding:28px 24px;position:relative;overflow:hidden;transition:transform var(--transition),box-shadow var(--transition);color:#fff;}
.voucher-card:hover{transform:translateY(-4px);box-shadow:0 12px 32px rgba(0,0,0,.18);}
.voucher-card.redeemed{opacity:.55;filter:grayscale(.6);}
.voucher-bg{position:absolute;inset:0;opacity:.12;}
.voucher-bg-pattern{position:absolute;right:-20px;bottom:-30px;font-size:6rem;opacity:.15;}
.voucher-icon{font-size:2.2rem;margin-bottom:12px;}
.voucher-title{font-family:var(--font-heading,serif);font-size:1.25rem;font-weight:600;line-height:1.2;margin-bottom:6px;}
.voucher-desc{font-size:.82rem;opacity:.85;margin-bottom:16px;}
.voucher-footer{display:flex;justify-content:space-between;align-items:center;margin-top:auto;}
.voucher-creator{font-size:.7rem;opacity:.7;}
.btn-redeem{padding:8px 16px;background:rgba(255,255,255,.25);border:1.5px solid rgba(255,255,255,.4);border-radius:99px;color:#fff;font-size:.78rem;font-weight:700;cursor:pointer;font-family:var(--font-body);transition:background var(--transition);}
.btn-redeem:hover{background:rgba(255,255,255,.4);}
.redeemed-badge{display:inline-flex;align-items:center;gap:4px;background:rgba(255,255,255,.2);border-radius:99px;padding:4px 10px;font-size:.72rem;}
.presets-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:16px;}
.preset-btn{padding:12px;border:1.5px solid var(--color-border);border-radius:var(--radius-sm);background:var(--color-bg);cursor:pointer;text-align:center;transition:all var(--transition);font-family:var(--font-body);}
.preset-btn:hover,.preset-btn.selected{border-color:var(--color-primary);background:var(--color-primary);color:#fff;}
.preset-icon{font-size:1.4rem;display:block;margin-bottom:4px;}
.preset-label{font-size:.72rem;font-weight:600;}
/* Modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:var(--color-bg-card);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:560px;max-height:90vh;overflow-y:auto;box-shadow:var(--shadow-lg);animation:slideUp .3s ease;}
@keyframes slideUp{from{transform:translateY(30px);opacity:0;}to{transform:translateY(0);opacity:1;}}
.modal-title{font-family:var(--font-heading,serif);font-size:1.5rem;font-weight:600;margin-bottom:20px;color:var(--color-primary);}
.field{margin-bottom:16px;}
.field label{display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-text-muted);margin-bottom:6px;}
.field input,.field select,.field textarea{width:100%;padding:11px 14px;border:1.5px solid var(--color-border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.9rem;color:var(--color-text);background:var(--color-bg);outline:none;transition:border-color .2s;}
.field input:focus,.field textarea:focus{border-color:var(--color-primary);}
.field textarea{resize:vertical;min-height:80px;}
</style>

<div class="vouchers-header">
    <div>
        <h1 class="page-title">Vales & Cupons 🎁</h1>
        <p class="page-subtitle">Pequenos presentes que fazem grandes diferenças.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal()">
        <i data-feather="plus" style="width:16px;height:16px;"></i> Criar vale
    </button>
</div>

<div class="vouchers-tabs">
    <button class="tab-btn active" onclick="showTab('mine',this)">Meus vales (<?= count($myVouchers) ?>)</button>
    <button class="tab-btn" onclick="showTab('created',this)">Vales que criei (<?= count($createdVouchers) ?>)</button>
</div>

<!-- MEUS VALES -->
<div id="tab-mine" class="vouchers-grid">
    <?php if (empty($myVouchers)): ?>
    <div class="card" style="grid-column:1/-1;text-align:center;padding:40px;color:var(--color-text-muted);">
        Nenhum vale recebido ainda. Dê uma dica sutil para seu parceiro(a)! 😄
    </div>
    <?php else: ?>
    <?php foreach ($myVouchers as $v): ?>
    <div class="voucher-card <?= $v['is_redeemed'] ? 'redeemed' : '' ?>" style="background:<?= htmlspecialchars($v['color']) ?>;">
        <div class="voucher-bg-pattern">🎁</div>
        <div class="voucher-icon"><?= $v['icon'] ?></div>
        <div class="voucher-title"><?= sanitize($v['title']) ?></div>
        <?php if ($v['description']): ?>
        <div class="voucher-desc"><?= sanitize($v['description']) ?></div>
        <?php endif; ?>
        <div class="voucher-footer">
            <div class="voucher-creator">De <?= sanitize($v['creator_name']) ?></div>
            <?php if ($v['is_redeemed']): ?>
            <div class="redeemed-badge">✓ Resgatado</div>
            <?php else: ?>
            <form method="POST" onsubmit="return confirm('Resgatar este vale agora?')">
                <input type="hidden" name="action" value="redeem">
                <input type="hidden" name="voucher_id" value="<?= $v['id'] ?>">
                <button type="submit" class="btn-redeem">Resgatar ✨</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- VALES QUE CRIEI -->
<div id="tab-created" class="vouchers-grid" style="display:none;">
    <?php if (empty($createdVouchers)): ?>
    <div class="card" style="grid-column:1/-1;text-align:center;padding:40px;color:var(--color-text-muted);">
        Crie um vale especial para seu parceiro(a)! 💕
    </div>
    <?php else: ?>
    <?php foreach ($createdVouchers as $v): ?>
    <div class="voucher-card <?= $v['is_redeemed'] ? 'redeemed' : '' ?>" style="background:<?= htmlspecialchars($v['color']) ?>;">
        <div class="voucher-bg-pattern">🎁</div>
        <div class="voucher-icon"><?= $v['icon'] ?></div>
        <div class="voucher-title"><?= sanitize($v['title']) ?></div>
        <div class="voucher-footer">
            <div class="voucher-creator">Para <?= sanitize($v['rec_name']) ?></div>
            <?php if ($v['is_redeemed']): ?>
            <div class="redeemed-badge">✓ Resgatado</div>
            <?php else: ?>
            <form method="POST" onsubmit="return confirm('Excluir este vale?')">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="voucher_id" value="<?= $v['id'] ?>">
                <button type="submit" class="btn-redeem" style="background:rgba(0,0,0,.2);">🗑 Excluir</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal: Criar vale -->
<div class="modal-overlay <?= $action === 'create' ? 'open' : '' ?>" id="createModal" onclick="closeModalOutside(event)">
    <div class="modal">
        <h2 class="modal-title">🎁 Criar Vale</h2>
        <form method="POST" id="voucherForm">
            <input type="hidden" name="action" value="create_voucher">
            <input type="hidden" name="voucher_type" id="vType" value="custom">
            <input type="hidden" name="icon" id="vIcon" value="✨">
            <input type="hidden" name="color" id="vColor" value="#2C3E50">

            <div class="field">
                <label>Escolha um modelo</label>
                <div class="presets-grid">
                    <?php foreach ($presets as $p): ?>
                    <button type="button" class="preset-btn"
                        onclick="selectPreset('<?= $p['type'] ?>','<?= $p['icon'] ?>','<?= $p['color'] ?>','<?= $p['label'] ?>','<?= $p['desc'] ?>',this)">
                        <span class="preset-icon"><?= $p['icon'] ?></span>
                        <span class="preset-label"><?= $p['label'] ?></span>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="field">
                <label>Título do vale</label>
                <input type="text" name="title" id="vTitle" placeholder="ex: Vale Massagem" required>
            </div>
            <div class="field">
                <label>Descrição</label>
                <textarea name="description" id="vDesc" placeholder="Uma mensagem especial..."></textarea>
            </div>
            <div class="field">
                <label>Cor do cartão</label>
                <input type="color" name="color_picker" id="colorPicker" value="#2C3E50" onchange="document.getElementById('vColor').value=this.value" style="height:40px;width:100%;padding:4px;">
            </div>
            <div class="field">
                <label>Validade (opcional)</label>
                <input type="date" name="expires_at" min="<?= date('Y-m-d') ?>">
            </div>
            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
                <button type="button" class="btn btn-secondary" onclick="closeCreateModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">🎁 Criar vale</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(){document.getElementById('createModal').classList.add('open');}
function closeCreateModal(){document.getElementById('createModal').classList.remove('open');}
function closeModalOutside(e){if(e.target===document.getElementById('createModal'))closeCreateModal();}
function showTab(tab,btn){
    document.getElementById('tab-mine').style.display='none';
    document.getElementById('tab-created').style.display='none';
    document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
    document.getElementById('tab-'+tab).style.display='grid';
    btn.classList.add('active');
}
function selectPreset(type,icon,color,label,desc,btn){
    document.getElementById('vType').value=type;
    document.getElementById('vIcon').value=icon;
    document.getElementById('vColor').value=color;
    document.getElementById('colorPicker').value=color;
    document.getElementById('vTitle').value=label;
    document.getElementById('vDesc').value=desc;
    document.querySelectorAll('.preset-btn').forEach(b=>b.classList.remove('selected'));
    btn.classList.add('selected');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
