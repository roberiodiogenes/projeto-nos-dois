<?php
require_once __DIR__ . '/../includes/config.php';
requireCouple();

$pageTitle = 'Cápsula do Tempo';
$db = getDB();
$couple = getCurrentCouple();
$user = getCurrentUser();
$coupleId = $couple['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_capsule') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $unlock = $_POST['unlock_date'] ?? '';
        if ($title && $unlock) {
            $stmt = $db->prepare("INSERT INTO time_capsules (couple_id, created_by, title, description, unlock_date) VALUES (?,?,?,?,?)");
            $stmt->execute([$coupleId, $user['id'], $title, $desc, $unlock]);
            $_SESSION['flash']['success'] = 'Cápsula criada! 📦 Aguardem a data para abrir!';
        }
        header('Location: capsule.php');
        exit;
    }
    if ($_POST['action'] === 'add_item') {
        $capsuleId = (int)$_POST['capsule_id'];
        $type      = $_POST['item_type'] ?? 'text';
        $content   = trim($_POST['content'] ?? '');
        $title     = trim($_POST['item_title'] ?? '');

        // Verificar que a cápsula pertence ao casal e ainda está bloqueada
        $check = $db->prepare("SELECT id FROM time_capsules WHERE id=? AND couple_id=? AND is_locked=1 AND is_opened=0");
        $check->execute([$capsuleId, $coupleId]);

        if ($check->fetch()) {
            $filename = null;

            // Upload de foto
            if ($type === 'photo' && isset($_FILES['photo_file']) && $_FILES['photo_file']['error'] === 0) {
                $file = $_FILES['photo_file'];
                if (in_array($file['type'], ALLOWED_IMAGE_TYPES) && $file['size'] <= MAX_FILE_SIZE) {
                    $filename  = getImageSaveName('capsule', $user['id']);
                    $uploadDir = UPLOADS_PATH . 'capsule/photos/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                    if (!saveImageCompressed($file['tmp_name'], $uploadDir . $filename, 1200, 1200, 78)) {
                        $filename = null;
                        $_SESSION['flash']['error'] = 'Erro ao processar a imagem.';
                    }
                } else {
                    $_SESSION['flash']['error'] = 'Imagem inválida ou muito grande.';
                }
            }

            // Salvar item (texto sempre, foto só se upload ok)
            if ($type !== 'photo' || $filename) {
                $stmt = $db->prepare("INSERT INTO capsule_items (capsule_id, added_by, item_type, content, filename, title) VALUES (?,?,?,?,?,?)");
                $stmt->execute([$capsuleId, $user['id'], $type, $content ?: null, $filename, $title ?: null]);
                $_SESSION['flash']['success'] = 'Item adicionado à cápsula! 📦';
            }
        }
        header('Location: capsule.php?open=' . $capsuleId);
        exit;
    }
    if ($_POST['action'] === 'open_capsule') {
        $capsuleId = (int)$_POST['capsule_id'];
        $stmt = $db->prepare("SELECT * FROM time_capsules WHERE id=? AND couple_id=? AND is_locked=1");
        $stmt->execute([$capsuleId, $coupleId]);
        $cap = $stmt->fetch();
        if ($cap && strtotime($cap['unlock_date']) <= time()) {
            $db->prepare("UPDATE time_capsules SET is_opened=1, opened_at=NOW() WHERE id=?")->execute([$capsuleId]);
            $_SESSION['flash']['success'] = '🎉 Cápsula aberta! Que emoção!';
        }
        header('Location: capsule.php?open=' . $capsuleId);
        exit;
    }
}

$openId = (int)($_GET['open'] ?? 0);
$viewCapsule = null;
if ($openId) {
    $stmt = $db->prepare("SELECT * FROM time_capsules WHERE id=? AND couple_id=?");
    $stmt->execute([$openId, $coupleId]);
    $viewCapsule = $stmt->fetch();
    if ($viewCapsule) {
        $stmt = $db->prepare("SELECT ci.*, u.name as author_name FROM capsule_items ci JOIN users u ON ci.added_by = u.id WHERE ci.capsule_id=?");
        $stmt->execute([$openId]);
        $capsuleItems = $stmt->fetchAll();
    }
}

$stmt = $db->prepare("SELECT tc.*, u.name as creator FROM time_capsules tc JOIN users u ON tc.created_by = u.id WHERE tc.couple_id=? ORDER BY tc.unlock_date ASC");
$stmt->execute([$coupleId]);
$capsules = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<style>
.capsule-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;}
.capsules-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px;}
.capsule-card{background:var(--color-bg-card);border:1px solid var(--color-border);border-radius:var(--radius-lg);padding:24px;transition:all var(--transition);position:relative;overflow:hidden;}
.capsule-card::before{content:'📦';position:absolute;right:-8px;bottom:-16px;font-size:5rem;opacity:.06;}
.capsule-card:hover{box-shadow:var(--shadow-md);transform:translateY(-2px);}
.capsule-card.unlocked{border-color:var(--color-accent);border-width:2px;}
.capsule-status{display:inline-flex;align-items:center;gap:4px;padding:4px 12px;border-radius:99px;font-size:.7rem;font-weight:700;text-transform:uppercase;margin-bottom:12px;}
.status-locked{background:#e8f0fe;color:#1a73e8;}
.status-ready{background:#e6f4ea;color:#137333;}
.status-opened{background:#f3e8fd;color:#7b1fa2;}
.capsule-title{font-family:var(--font-heading,serif);font-size:1.2rem;font-weight:600;color:var(--color-primary);margin-bottom:6px;}
.capsule-desc{font-size:.82rem;color:var(--color-text-muted);margin-bottom:16px;}
.capsule-countdown{font-size:.85rem;font-weight:600;color:var(--color-secondary);}
.capsule-footer{margin-top:16px;display:flex;gap:8px;flex-wrap:wrap;}
.item-card{background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-md);padding:20px;}
.item-type-tag{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-text-muted);margin-bottom:8px;}
.item-title{font-weight:600;font-size:.95rem;margin-bottom:8px;}
.item-content{font-size:.88rem;line-height:1.7;color:var(--color-text-muted);}
/* Modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:var(--color-bg-card);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:520px;max-height:90vh;overflow-y:auto;box-shadow:var(--shadow-lg);animation:slideUp .3s ease;}
@keyframes slideUp{from{transform:translateY(30px);opacity:0;}to{transform:translateY(0);opacity:1;}}
.modal-title{font-family:var(--font-heading,serif);font-size:1.5rem;font-weight:600;margin-bottom:20px;color:var(--color-primary);}
.field{margin-bottom:16px;}
.field label{display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-text-muted);margin-bottom:6px;}
.field input,.field select,.field textarea{width:100%;padding:11px 14px;border:1.5px solid var(--color-border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.9rem;color:var(--color-text);background:var(--color-bg);outline:none;transition:border-color .2s;}
.field input:focus,.field textarea:focus{border-color:var(--color-primary);}
.field textarea{resize:vertical;min-height:100px;}
.open-animation{text-align:center;padding:40px 20px;}
.open-animation .capsule-open-icon{font-size:4rem;animation:bounce .6s ease infinite alternate;}
@keyframes bounce{from{transform:translateY(0);}to{transform:translateY(-10px);}}
</style>

<?php if ($viewCapsule): ?>
<!-- Visualizar cápsula -->
<div style="margin-bottom:20px;">
    <a href="capsule.php" class="btn btn-secondary">
        <i data-feather="arrow-left" style="width:16px;height:16px;"></i> Voltar
    </a>
</div>
<?php if ($viewCapsule['is_opened']): ?>
<div class="open-animation">
    <div class="capsule-open-icon">🎉</div>
    <h1 class="page-title" style="margin-top:16px;"><?= sanitize($viewCapsule['title']) ?></h1>
    <p style="color:var(--color-text-muted);">Aberta em <?= formatDate($viewCapsule['opened_at'], 'd/m/Y \à\s H:i') ?></p>
</div>
<div class="grid-2" style="margin-top:24px;">
    <?php foreach ($capsuleItems as $item): ?>
    <div class="item-card">
        <div class="item-type-tag">
            <?= $item['item_type'] === 'text' ? '📝 Texto' : ($item['item_type'] === 'photo' ? '📷 Foto' : '🎵 Áudio') ?>
            · <?= sanitize($item['author_name']) ?>
        </div>
        <?php if ($item['title']): ?>
        <div class="item-title"><?= sanitize($item['title']) ?></div>
        <?php endif; ?>

        <?php if ($item['item_type'] === 'photo' && $item['filename']): ?>
            <img src="<?= UPLOADS_URL ?>capsule/photos/<?= htmlspecialchars($item['filename']) ?>"
                 alt="<?= sanitize($item['title'] ?? 'Foto') ?>"
                 style="width:100%;border-radius:8px;margin-top:8px;cursor:pointer;"
                 onclick="openLightbox(this.src)">
        <?php elseif ($item['content']): ?>
        <div class="item-content"><?= nl2br(sanitize($item['content'])) ?></div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>

<!-- Lightbox simples para fotos da cápsula -->
<div id="capsuleLightbox" onclick="this.style.display='none'"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.92);z-index:300;align-items:center;justify-content:center;cursor:zoom-out;">
    <img id="capsuleLbImg" src="" style="max-width:90vw;max-height:90vh;border-radius:8px;">
</div>
<script>
function openLightbox(src){
    document.getElementById('capsuleLbImg').src = src;
    document.getElementById('capsuleLightbox').style.display = 'flex';
}
document.addEventListener('keydown', e => { if(e.key==='Escape') document.getElementById('capsuleLightbox').style.display='none'; });
</script>
<?php else: ?>
<div class="card" style="text-align:center;padding:40px;">
    <div style="font-size:3rem;margin-bottom:16px;">🔒</div>
    <h2 class="page-title"><?= sanitize($viewCapsule['title']) ?></h2>
    <p style="color:var(--color-text-muted);margin-bottom:8px;"><?= sanitize($viewCapsule['description']) ?></p>
    <p style="font-size:.88rem;color:var(--color-secondary);font-weight:600;">
        Abre em <?= formatDate($viewCapsule['unlock_date'], 'd/m/Y \à\s H:i') ?>
    </p>
    <?php if (strtotime($viewCapsule['unlock_date']) <= time()): ?>
    <form method="POST" style="margin-top:20px;">
        <input type="hidden" name="action" value="open_capsule">
        <input type="hidden" name="capsule_id" value="<?= $viewCapsule['id'] ?>">
        <button type="submit" class="btn btn-primary" style="font-size:1rem;padding:14px 28px;">🎉 Abrir cápsula!</button>
    </form>
    <?php endif; ?>
</div>
<div style="margin-top:20px;">
    <h3 style="font-family:var(--font-heading,serif);margin-bottom:16px;">Itens dentro (<?= count($capsuleItems) ?>)</h3>
    <div class="grid-2">
    <?php foreach ($capsuleItems as $item): ?>
        <div class="item-card" style="opacity:.6;">
            <div class="item-type-tag">
                🔒
                <?php if ($item['item_type'] === 'photo'): ?>
                    📷 <?= sanitize($item['author_name']) ?> guardou uma foto
                <?php else: ?>
                    📝 <?= sanitize($item['author_name']) ?> deixou uma mensagem
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
    <!-- Adicionar item -->
    <button class="btn btn-secondary" onclick="openAddItem()" style="margin-top:16px;">
        <i data-feather="plus" style="width:16px;height:16px;"></i> Adicionar item
    </button>
</div>

<!-- Modal adicionar item -->
<div class="modal-overlay" id="addItemModal">
    <div class="modal">
        <h2 class="modal-title">Adicionar à Cápsula</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_item">
            <input type="hidden" name="capsule_id" value="<?= $viewCapsule['id'] ?>">
            <div class="field">
                <label>Tipo</label>
                <select name="item_type" id="capsuleItemType" onchange="toggleCapsuleFields()">
                    <option value="text">📝 Texto / Mensagem</option>
                    <option value="photo">📷 Foto</option>
                </select>
            </div>
            <div class="field">
                <label>Título (opcional)</label>
                <input type="text" name="item_title" placeholder="Um título para este item">
            </div>

            <!-- Campo de texto -->
            <div class="field" id="capsuleTextField">
                <label>Mensagem para o futuro</label>
                <textarea name="content" placeholder="Escreva uma mensagem para vocês dois leram daqui a anos..." style="min-height:120px;"></textarea>
            </div>

            <!-- Campo de foto -->
            <div class="field" id="capsulePhotoField" style="display:none;">
                <label>Foto</label>
                <input type="file" name="photo_file" accept="image/jpeg,image/png,image/gif,image/webp"
                       onchange="previewCapsulePhoto(this)">
                <div id="capsulePhotoPreview" style="margin-top:10px;display:none;">
                    <img id="capsulePreviewImg" src="" alt="Preview"
                         style="max-width:100%;max-height:200px;border-radius:8px;object-fit:cover;">
                </div>
                <small style="display:block;margin-top:6px;color:var(--color-text-muted);font-size:.75rem;">
                    A foto será comprimida automaticamente. Máx. <?= MAX_FILE_SIZE / 1048576 ?>MB.
                </small>
            </div>

            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:16px;">
                <button type="button" class="btn btn-secondary" onclick="closeAddItem()">Cancelar</button>
                <button type="submit" class="btn btn-primary">Adicionar 📦</button>
            </div>
        </form>
    </div>
</div>
<script>
function openAddItem(){ document.getElementById('addItemModal').style.display='flex'; }
function closeAddItem(){ document.getElementById('addItemModal').style.display='none'; }
document.getElementById('addItemModal').style.cssText='display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center;';

function toggleCapsuleFields() {
    const type = document.getElementById('capsuleItemType').value;
    document.getElementById('capsuleTextField').style.display  = type === 'text'  ? 'block' : 'none';
    document.getElementById('capsulePhotoField').style.display = type === 'photo' ? 'block' : 'none';
}

function previewCapsulePhoto(input) {
    if (!input.files[0]) return;
    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('capsulePreviewImg').src = e.target.result;
        document.getElementById('capsulePhotoPreview').style.display = 'block';
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
<?php endif; ?>

<?php else: ?>
<!-- Lista de cápsulas -->
<div class="capsule-header">
    <div>
        <h1 class="page-title">Cápsula do Tempo 📦</h1>
        <p class="page-subtitle">Guarde memórias para abrir em momentos especiais.</p>
    </div>
    <button class="btn btn-primary" onclick="openModal()">
        <i data-feather="plus" style="width:16px;height:16px;"></i> Nova cápsula
    </button>
</div>

<?php if (empty($capsules)): ?>
<div class="card" style="text-align:center;padding:60px 20px;">
    <div style="font-size:3rem;margin-bottom:12px;">📦</div>
    <h3 style="font-family:var(--font-heading,serif);font-size:1.3rem;color:var(--color-primary);margin-bottom:8px;">Nenhuma cápsula ainda</h3>
    <p style="color:var(--color-text-muted);">Crie sua primeira cápsula do tempo e guarde memórias para o futuro!</p>
    <button class="btn btn-primary" onclick="openModal()" style="margin-top:16px;">Criar cápsula</button>
</div>
<?php else: ?>
<div class="capsules-grid">
    <?php foreach ($capsules as $cap):
        $unlockTs = strtotime($cap['unlock_date']);
        $isReady = $unlockTs <= time() && !$cap['is_opened'];
        $isOpened = $cap['is_opened'];
        $diff = $unlockTs - time();
        $daysLeft = ceil($diff / 86400);
    ?>
    <div class="capsule-card <?= $isReady ? 'unlocked' : '' ?>">
        <div class="capsule-status <?= $isOpened ? 'status-opened' : ($isReady ? 'status-ready' : 'status-locked') ?>">
            <?= $isOpened ? '✓ Aberta' : ($isReady ? '🎉 Pronta para abrir!' : '🔒 Bloqueada') ?>
        </div>
        <div class="capsule-title"><?= sanitize($cap['title']) ?></div>
        <?php if ($cap['description']): ?>
        <div class="capsule-desc"><?= sanitize($cap['description']) ?></div>
        <?php endif; ?>
        <?php if (!$isOpened): ?>
        <div class="capsule-countdown">
            <?= $isReady ? '✨ Pode ser aberta agora!' : "Abre em $daysLeft dias — " . formatDate($cap['unlock_date'], 'd/m/Y') ?>
        </div>
        <?php else: ?>
        <div class="capsule-countdown">Aberta em <?= formatDate($cap['opened_at'], 'd/m/Y') ?></div>
        <?php endif; ?>
        <div class="capsule-footer">
            <a href="?open=<?= $cap['id'] ?>" class="btn btn-primary" style="padding:8px 14px;font-size:.8rem;">
                <?= $isOpened ? '📖 Ver conteúdo' : ($isReady ? '🎉 Abrir' : '📦 Ver / adicionar') ?>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Modal: Nova cápsula -->
<div class="modal-overlay" id="createModal" onclick="closeModalOutside(event)">
    <div class="modal">
        <h2 class="modal-title">📦 Nova Cápsula do Tempo</h2>
        <form method="POST">
            <input type="hidden" name="action" value="create_capsule">
            <div class="field">
                <label>Título</label>
                <input type="text" name="title" placeholder='ex: "Nossa cápsula do 1º aniversário"' required>
            </div>
            <div class="field">
                <label>Descrição (opcional)</label>
                <textarea name="description" placeholder="Uma mensagem para quando vocês abrirem..."></textarea>
            </div>
            <div class="field">
                <label>Data para abrir 🔓</label>
                <input type="datetime-local" name="unlock_date" min="<?= date('Y-m-d\TH:i') ?>" required>
            </div>
            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancelar</button>
                <button type="submit" class="btn btn-primary">📦 Criar cápsula</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openModal(){document.getElementById('createModal').classList.add('open');}
function closeModal(){document.getElementById('createModal').classList.remove('open');}
function closeModalOutside(e){if(e.target===document.getElementById('createModal'))closeModal();}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
