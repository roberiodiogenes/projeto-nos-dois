<?php
$pageTitle = 'Gerenciar Menu / Navegação';
require_once __DIR__ . '/includes/admin-header.php';

$db = getDB();

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_item') {
        $label = trim($_POST['label'] ?? '');
        $url   = trim($_POST['url'] ?? '');
        $icon  = trim($_POST['icon'] ?? 'link');
        $order = (int)($_POST['sort_order'] ?? 99);
        $auth  = isset($_POST['requires_auth']) ? 1 : 0;
        if ($label && $url) {
            $db->prepare("INSERT INTO nav_menu (label, url, icon, sort_order, requires_auth) VALUES (?,?,?,?,?)")
               ->execute([$label, $url, $icon, $order, $auth]);
            $_SESSION['admin_flash']['success'] = 'Item adicionado ao menu!';
        }
        header('Location: nav-manager.php'); exit;
    }
    if ($_POST['action'] === 'edit_item') {
        $id    = (int)$_POST['item_id'];
        $label = trim($_POST['label'] ?? '');
        $url   = trim($_POST['url'] ?? '');
        $icon  = trim($_POST['icon'] ?? 'link');
        $order = (int)($_POST['sort_order'] ?? 99);
        $active = isset($_POST['is_active']) ? 1 : 0;
        $auth   = isset($_POST['requires_auth']) ? 1 : 0;
        $db->prepare("UPDATE nav_menu SET label=?,url=?,icon=?,sort_order=?,is_active=?,requires_auth=? WHERE id=?")
           ->execute([$label, $url, $icon, $order, $active, $auth, $id]);
        $_SESSION['admin_flash']['success'] = 'Item atualizado!';
        header('Location: nav-manager.php'); exit;
    }
    if ($_POST['action'] === 'delete_item') {
        $id = (int)$_POST['item_id'];
        $db->prepare("DELETE FROM nav_menu WHERE id=?")->execute([$id]);
        $_SESSION['admin_flash']['success'] = 'Item removido.';
        header('Location: nav-manager.php'); exit;
    }
    if ($_POST['action'] === 'toggle_active') {
        $id = (int)$_POST['item_id'];
        $db->prepare("UPDATE nav_menu SET is_active = NOT is_active WHERE id=?")->execute([$id]);
        header('Location: nav-manager.php'); exit;
    }
    if ($_POST['action'] === 'reorder') {
        $ids = explode(',', $_POST['order'] ?? '');
        foreach ($ids as $pos => $id) {
            $db->prepare("UPDATE nav_menu SET sort_order=? WHERE id=?")->execute([$pos + 1, (int)$id]);
        }
        echo json_encode(['success' => true]);
        exit;
    }
}

$stmt = $db->query("SELECT * FROM nav_menu ORDER BY sort_order ASC");
$navItems = $stmt->fetchAll();

// Ícones feather disponíveis
$featherIcons = ['home','clock','image','archive','mail','gift','heart','user','users','settings','star','flag','map','camera','music','book','coffee','sun','moon','wind','zap','award','bookmark'];
?>
<style>
.nav-item-row{display:flex;align-items:center;gap:12px;background:var(--admin-card);border:1px solid var(--admin-border);border-radius:var(--radius);padding:14px 16px;margin-bottom:8px;transition:all .2s;cursor:grab;}
.nav-item-row:active{cursor:grabbing;opacity:.8;}
.nav-item-row.dragging{opacity:.4;border-style:dashed;}
.drag-handle{color:var(--admin-muted);cursor:grab;flex-shrink:0;}
.nav-order{width:28px;height:28px;background:rgba(255,255,255,.07);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:.78rem;font-weight:700;color:var(--admin-muted);flex-shrink:0;}
.nav-icon-preview{width:32px;height:32px;border-radius:8px;background:rgba(74,144,217,.15);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.nav-label{font-weight:700;font-size:.88rem;color:#fff;}
.nav-url{font-size:.75rem;color:var(--admin-muted);font-family:monospace;}
.nav-actions{margin-left:auto;display:flex;gap:6px;align-items:center;}
.icon-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:6px;max-height:200px;overflow-y:auto;margin-top:8px;}
.icon-opt{padding:8px;border:1.5px solid var(--admin-border);border-radius:6px;cursor:pointer;text-align:center;transition:all .2s;background:rgba(255,255,255,.03);}
.icon-opt:hover,.icon-opt.selected{border-color:var(--admin-accent);background:rgba(74,144,217,.12);}
.icon-opt .iname{font-size:.6rem;color:var(--admin-muted);margin-top:3px;display:block;}
/* Modal */
.amodal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:200;align-items:center;justify-content:center;}
.amodal-overlay.open{display:flex;}
.amodal{background:var(--admin-card);border:1px solid var(--admin-border);border-radius:14px;padding:28px;width:100%;max-width:500px;max-height:90vh;overflow-y:auto;animation:slideUp .25s ease;}
@keyframes slideUp{from{transform:translateY(20px);opacity:0;}to{transform:translateY(0);opacity:1;}}
.amodal-title{font-size:1rem;font-weight:700;color:#fff;margin-bottom:20px;}
</style>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
    <div>
        <p style="color:var(--admin-muted);font-size:.85rem;margin-top:4px;">Arraste os itens para reordenar. Alterações são salvas automaticamente.</p>
    </div>
    <button class="abtn abtn-primary" onclick="openAddModal()">
        <i data-feather="plus" style="width:14px;height:14px;"></i> Novo item
    </button>
</div>

<div id="navList">
    <?php foreach ($navItems as $item): ?>
    <div class="nav-item-row" data-id="<?= $item['id'] ?>">
        <div class="drag-handle"><i data-feather="grip-vertical" style="width:16px;height:16px;"></i></div>
        <div class="nav-order"><?= $item['sort_order'] ?></div>
        <div class="nav-icon-preview">
            <i data-feather="<?= htmlspecialchars($item['icon']) ?>" style="width:16px;height:16px;color:#4A90D9;"></i>
        </div>
        <div>
            <div class="nav-label"><?= sanitize($item['label']) ?></div>
            <div class="nav-url"><?= sanitize($item['url']) ?></div>
        </div>
        <div class="nav-actions">
            <span class="badge <?= $item['is_active'] ? 'badge-green' : 'badge-red' ?>">
                <?= $item['is_active'] ? 'Ativo' : 'Oculto' ?>
            </span>
            <span class="badge badge-blue"><?= $item['requires_auth'] ? '🔒 Auth' : '🌍 Público' ?></span>
            <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="toggle_active">
                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                <button type="submit" class="abtn abtn-ghost" style="padding:5px 10px;">
                    <i data-feather="<?= $item['is_active'] ? 'eye-off' : 'eye' ?>" style="width:13px;height:13px;"></i>
                </button>
            </form>
            <button class="abtn abtn-ghost" style="padding:5px 10px;" onclick='openEditModal(<?= json_encode($item) ?>)'>
                <i data-feather="edit-2" style="width:13px;height:13px;"></i>
            </button>
            <form method="POST" style="display:inline;" onsubmit="return confirm('Remover este item do menu?')">
                <input type="hidden" name="action" value="delete_item">
                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                <button type="submit" class="abtn abtn-danger" style="padding:5px 10px;">
                    <i data-feather="trash-2" style="width:13px;height:13px;"></i>
                </button>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Modal: Adicionar item -->
<div class="amodal-overlay" id="addModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="amodal">
        <div class="amodal-title">➕ Novo Item de Menu</div>
        <form method="POST">
            <input type="hidden" name="action" value="add_item">
            <div class="afield">
                <label>Rótulo (texto visível)</label>
                <input type="text" name="label" placeholder='ex: "Galeria"' required>
            </div>
            <div class="afield">
                <label>URL</label>
                <input type="text" name="url" placeholder='/pages/gallery.php' required>
            </div>
            <div class="afield">
                <label>Ícone Feather</label>
                <input type="text" name="icon" id="addIconInput" placeholder='ex: image' value="link">
                <div class="icon-grid" style="margin-top:8px;">
                    <?php foreach ($featherIcons as $ic): ?>
                    <div class="icon-opt" onclick="selectIcon('addIconInput','<?= $ic ?>',this)" title="<?= $ic ?>">
                        <i data-feather="<?= $ic ?>" style="width:16px;height:16px;"></i>
                        <span class="iname"><?= $ic ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="afield">
                <label>Ordem</label>
                <input type="number" name="sort_order" value="<?= count($navItems) + 1 ?>" min="1">
            </div>
            <div style="display:flex;gap:16px;margin-bottom:14px;">
                <label style="display:flex;align-items:center;gap:8px;color:var(--admin-text);font-size:.85rem;cursor:pointer;">
                    <input type="checkbox" name="requires_auth" checked> Requer login
                </label>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="abtn abtn-ghost" onclick="document.getElementById('addModal').classList.remove('open')">Cancelar</button>
                <button type="submit" class="abtn abtn-primary">Adicionar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Editar item -->
<div class="amodal-overlay" id="editModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="amodal">
        <div class="amodal-title">✏️ Editar Item de Menu</div>
        <form method="POST" id="editForm">
            <input type="hidden" name="action" value="edit_item">
            <input type="hidden" name="item_id" id="editId">
            <div class="afield">
                <label>Rótulo</label>
                <input type="text" name="label" id="editLabel" required>
            </div>
            <div class="afield">
                <label>URL</label>
                <input type="text" name="url" id="editUrl" required>
            </div>
            <div class="afield">
                <label>Ícone</label>
                <input type="text" name="icon" id="editIconInput">
                <div class="icon-grid" style="margin-top:8px;">
                    <?php foreach ($featherIcons as $ic): ?>
                    <div class="icon-opt" onclick="selectIcon('editIconInput','<?= $ic ?>',this)" title="<?= $ic ?>">
                        <i data-feather="<?= $ic ?>" style="width:16px;height:16px;"></i>
                        <span class="iname"><?= $ic ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="afield">
                <label>Ordem</label>
                <input type="number" name="sort_order" id="editOrder" min="1">
            </div>
            <div style="display:flex;gap:20px;margin-bottom:14px;">
                <label style="display:flex;align-items:center;gap:8px;color:var(--admin-text);font-size:.85rem;cursor:pointer;">
                    <input type="checkbox" name="is_active" id="editActive"> Ativo
                </label>
                <label style="display:flex;align-items:center;gap:8px;color:var(--admin-text);font-size:.85rem;cursor:pointer;">
                    <input type="checkbox" name="requires_auth" id="editAuth"> Requer login
                </label>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" class="abtn abtn-ghost" onclick="document.getElementById('editModal').classList.remove('open')">Cancelar</button>
                <button type="submit" class="abtn abtn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
feather.replace();

function openAddModal(){document.getElementById('addModal').classList.add('open');}

function openEditModal(item){
    document.getElementById('editId').value=item.id;
    document.getElementById('editLabel').value=item.label;
    document.getElementById('editUrl').value=item.url;
    document.getElementById('editIconInput').value=item.icon;
    document.getElementById('editOrder').value=item.sort_order;
    document.getElementById('editActive').checked=item.is_active==1;
    document.getElementById('editAuth').checked=item.requires_auth==1;
    document.getElementById('editModal').classList.add('open');
    feather.replace();
}

function selectIcon(inputId, icon, el){
    document.getElementById(inputId).value=icon;
    el.closest('.icon-grid').querySelectorAll('.icon-opt').forEach(o=>o.classList.remove('selected'));
    el.classList.add('selected');
}

// ===== DRAG & DROP REORDER =====
const list = document.getElementById('navList');
let dragging = null;

list.querySelectorAll('.nav-item-row').forEach(row => {
    row.addEventListener('dragstart', e => {
        dragging = row;
        row.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    });
    row.addEventListener('dragend', () => {
        row.classList.remove('dragging');
        dragging = null;
        saveOrder();
    });
    row.addEventListener('dragover', e => {
        e.preventDefault();
        if (dragging && dragging !== row) {
            const rect = row.getBoundingClientRect();
            const mid = rect.top + rect.height / 2;
            if (e.clientY < mid) {
                list.insertBefore(dragging, row);
            } else {
                list.insertBefore(dragging, row.nextSibling);
            }
        }
    });
    row.setAttribute('draggable', 'true');
});

function saveOrder(){
    const ids = [...list.querySelectorAll('.nav-item-row')].map(r=>r.dataset.id).join(',');
    fetch('nav-manager.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body: 'action=reorder&order=' + ids
    });
    // Update order badges
    list.querySelectorAll('.nav-order').forEach((el,i)=>el.textContent=i+1);
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
