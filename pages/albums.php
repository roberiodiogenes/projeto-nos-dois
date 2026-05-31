<?php
require_once __DIR__ . '/../includes/config.php';
requireCouple();

$pageTitle = 'Álbum de Fotos';
$db = getDB();
$couple = getCurrentCouple();
$user = getCurrentUser();
$coupleId = $couple['id'];

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create_album') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $date = $_POST['event_date'] ?: null;
        if ($title) {
            $stmt = $db->prepare("INSERT INTO albums (couple_id, created_by, title, description, event_date) VALUES (?,?,?,?,?)");
            $stmt->execute([$coupleId, $user['id'], $title, $desc, $date]);
            $_SESSION['flash']['success'] = 'Álbum criado! Agora adicione fotos. 📸';
        }
        header('Location: albums.php');
        exit;
    }
    if ($_POST['action'] === 'add_photo') {
        $albumId = (int)$_POST['album_id'];
        $caption = trim($_POST['caption'] ?? '');
        // Verificar album pertence ao casal
        $check = $db->prepare("SELECT id FROM albums WHERE id=? AND couple_id=?");
        $check->execute([$albumId, $coupleId]);
        if ($check->fetch() && isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $file = $_FILES['photo'];
            if (in_array($file['type'], ALLOWED_IMAGE_TYPES) && $file['size'] <= MAX_FILE_SIZE) {
                // Nome sempre .jpg (a compressão converte para JPEG)
                $filename  = getImageSaveName('photo', $user['id']);
                $uploadDir = UPLOADS_PATH . 'photos/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                // Salvar COM compressão (max 1200px, qualidade 78 ≈ 80-150KB)
                if (saveImageCompressed($file['tmp_name'], $uploadDir . $filename)) {
                    $stmt = $db->prepare("INSERT INTO photos (album_id, couple_id, uploaded_by, filename, caption) VALUES (?,?,?,?,?)");
                    $stmt->execute([$albumId, $coupleId, $user['id'], $filename, $caption]);
                    // Atualizar capa do álbum se for a primeira foto
                    $countStmt = $db->prepare("SELECT COUNT(*) FROM photos WHERE album_id=?");
                    $countStmt->execute([$albumId]);
                    if ($countStmt->fetchColumn() == 1) {
                        $db->prepare("UPDATE albums SET cover_image=? WHERE id=?")->execute([$filename, $albumId]);
                    }
                    $_SESSION['flash']['success'] = 'Foto adicionada! 🖼️';
                } else {
                    $_SESSION['flash']['error'] = 'Erro ao processar a imagem. Tente outro arquivo.';
                }
            } else {
                $_SESSION['flash']['error'] = 'Formato inválido ou arquivo muito grande (máx. ' . (MAX_FILE_SIZE / 1048576) . 'MB).';
            }
        }
        header('Location: albums.php?view=' . $albumId);
        exit;
    }
    if ($_POST['action'] === 'delete_album') {
        $id = (int)$_POST['album_id'];
        $db->prepare("DELETE FROM albums WHERE id=? AND couple_id=?")->execute([$id, $coupleId]);
        $_SESSION['flash']['success'] = 'Álbum removido.';
        header('Location: albums.php');
        exit;
    }
    if ($_POST['action'] === 'delete_photo') {
        $id = (int)$_POST['photo_id'];
        $albumId = (int)$_POST['album_id'];
        $stmt = $db->prepare("SELECT filename FROM photos WHERE id=? AND couple_id=?");
        $stmt->execute([$id, $coupleId]);
        $photo = $stmt->fetch();
        if ($photo) {
            @unlink(UPLOADS_PATH . 'photos/' . $photo['filename']);
            $db->prepare("DELETE FROM photos WHERE id=?")->execute([$id]);
            $_SESSION['flash']['success'] = 'Foto removida.';
        }
        header('Location: albums.php?view=' . $albumId);
        exit;
    }
}

// Ver álbum específico
$viewId = (int)($_GET['view'] ?? 0);
$viewAlbum = null;
$albumPhotos = [];
if ($viewId) {
    $stmt = $db->prepare("SELECT a.*, u.name as creator_name FROM albums a JOIN users u ON a.created_by = u.id WHERE a.id=? AND a.couple_id=?");
    $stmt->execute([$viewId, $coupleId]);
    $viewAlbum = $stmt->fetch();
    if ($viewAlbum) {
        $stmt = $db->prepare("SELECT p.*, u.name as uploader FROM photos p JOIN users u ON p.uploaded_by = u.id WHERE p.album_id=? ORDER BY p.created_at DESC");
        $stmt->execute([$viewId]);
        $albumPhotos = $stmt->fetchAll();
    }
}

// Lista de álbuns
$stmt = $db->prepare("SELECT a.*, u.name as creator_name, (SELECT COUNT(*) FROM photos WHERE album_id=a.id) as photo_count FROM albums a JOIN users u ON a.created_by = u.id WHERE a.couple_id=? ORDER BY a.created_at DESC");
$stmt->execute([$coupleId]);
$albums = $stmt->fetchAll();

$action = $_GET['action'] ?? '';
include __DIR__ . '/../includes/header.php';
?>
<style>
.albums-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;}
.albums-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:20px;}
.album-card{background:var(--color-bg-card);border:1px solid var(--color-border);border-radius:var(--radius-lg);overflow:hidden;transition:all var(--transition);text-decoration:none;color:var(--color-text);display:block;}
.album-card:hover{box-shadow:var(--shadow-md);transform:translateY(-3px);}
.album-cover{width:100%;height:160px;object-fit:cover;background:linear-gradient(135deg,var(--color-border),var(--color-bg));display:flex;align-items:center;justify-content:center;color:var(--color-text-muted);font-size:2.5rem;}
.album-cover img{width:100%;height:100%;object-fit:cover;}
.album-info{padding:16px;}
.album-title{font-family:var(--font-heading,serif);font-size:1.05rem;font-weight:600;color:var(--color-primary);margin-bottom:4px;}
.album-meta{font-size:.75rem;color:var(--color-text-muted);}
.album-count{display:inline-flex;align-items:center;gap:4px;background:var(--color-bg);border:1px solid var(--color-border);border-radius:99px;padding:3px 10px;font-size:.72rem;font-weight:700;margin-top:8px;}
.photos-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;}
.photo-item{position:relative;border-radius:var(--radius-md);overflow:hidden;aspect-ratio:1;background:var(--color-border);cursor:pointer;}
.photo-item img{width:100%;height:100%;object-fit:cover;transition:transform .3s ease;}
.photo-item:hover img{transform:scale(1.05);}
.photo-overlay{position:absolute;inset:0;background:rgba(0,0,0,0);transition:background .3s;display:flex;align-items:flex-end;padding:12px;}
.photo-item:hover .photo-overlay{background:rgba(0,0,0,.4);}
.photo-caption{color:#fff;font-size:.78rem;opacity:0;transition:opacity .3s;transform:translateY(4px);transition:all .3s;}
.photo-item:hover .photo-caption{opacity:1;transform:translateY(0);}
.photo-delete{position:absolute;top:8px;right:8px;background:rgba(192,57,43,.85);color:#fff;border:none;border-radius:50%;width:28px;height:28px;display:flex;align-items:center;justify-content:center;cursor:pointer;opacity:0;transition:opacity .2s;}
.photo-item:hover .photo-delete{opacity:1;}
.upload-zone{border:2px dashed var(--color-border);border-radius:var(--radius-md);padding:32px;text-align:center;color:var(--color-text-muted);cursor:pointer;transition:all .2s;}
.upload-zone:hover{border-color:var(--color-primary);background:rgba(0,0,0,.02);}
.lightbox{display:none;position:fixed;inset:0;background:rgba(0,0,0,.92);z-index:300;align-items:center;justify-content:center;}
.lightbox.open{display:flex;}
.lightbox img{max-width:90vw;max-height:90vh;border-radius:8px;box-shadow:0 0 60px rgba(0,0,0,.5);}
.lightbox-close{position:absolute;top:20px;right:24px;color:#fff;font-size:1.5rem;cursor:pointer;background:none;border:none;}
/* Modal */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:200;align-items:center;justify-content:center;}
.modal-overlay.open{display:flex;}
.modal{background:var(--color-bg-card);border-radius:var(--radius-lg);padding:32px;width:100%;max-width:500px;max-height:90vh;overflow-y:auto;box-shadow:var(--shadow-lg);animation:slideUp .3s ease;}
@keyframes slideUp{from{transform:translateY(30px);opacity:0;}to{transform:translateY(0);opacity:1;}}
.modal-title{font-family:var(--font-heading,serif);font-size:1.5rem;font-weight:600;margin-bottom:20px;color:var(--color-primary);}
.field{margin-bottom:16px;}
.field label{display:block;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--color-text-muted);margin-bottom:6px;}
.field input,.field textarea{width:100%;padding:11px 14px;border:1.5px solid var(--color-border);border-radius:var(--radius-sm);font-family:var(--font-body);font-size:.9rem;color:var(--color-text);background:var(--color-bg);outline:none;transition:border-color .2s;}
.field input:focus{border-color:var(--color-primary);}
</style>

<?php if ($viewAlbum): ?>
<!-- VER ÁLBUM -->
<div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <a href="albums.php" class="btn btn-secondary">
        <i data-feather="arrow-left" style="width:16px;height:16px;"></i> Álbuns
    </a>
    <div>
        <h1 class="page-title" style="margin-bottom:0;"><?= sanitize($viewAlbum['title']) ?></h1>
        <p style="font-size:.82rem;color:var(--color-text-muted);">
            <?= count($albumPhotos) ?> foto(s) · Criado por <?= sanitize($viewAlbum['creator_name']) ?>
            <?php if ($viewAlbum['event_date']): ?> · <?= formatDate($viewAlbum['event_date']) ?><?php endif; ?>
        </p>
    </div>
    <div style="margin-left:auto;display:flex;gap:8px;">
        <button class="btn btn-primary" onclick="document.getElementById('uploadModal').classList.add('open')">
            <i data-feather="upload" style="width:16px;height:16px;"></i> Adicionar foto
        </button>
        <form method="POST" onsubmit="return confirm('Excluir este álbum e todas as fotos?')">
            <input type="hidden" name="action" value="delete_album">
            <input type="hidden" name="album_id" value="<?= $viewAlbum['id'] ?>">
            <button type="submit" class="btn btn-secondary" style="color:#c0392b;border-color:#c0392b;">
                <i data-feather="trash-2" style="width:16px;height:16px;"></i>
            </button>
        </form>
    </div>
</div>

<?php if ($viewAlbum['description']): ?>
<p style="color:var(--color-text-muted);margin-bottom:24px;"><?= sanitize($viewAlbum['description']) ?></p>
<?php endif; ?>

<?php if (empty($albumPhotos)): ?>
<div class="upload-zone" onclick="document.getElementById('uploadModal').classList.add('open')">
    <div style="font-size:2.5rem;margin-bottom:8px;">📷</div>
    <div style="font-weight:600;">Nenhuma foto ainda</div>
    <div style="font-size:.82rem;margin-top:4px;">Clique para adicionar a primeira foto!</div>
</div>
<?php else: ?>
<div class="photos-grid">
    <?php foreach ($albumPhotos as $photo): ?>
    <div class="photo-item" onclick="openLightbox('<?= UPLOADS_URL ?>photos/<?= $photo['filename'] ?>')">
        <img src="<?= UPLOADS_URL ?>photos/<?= htmlspecialchars($photo['filename']) ?>" alt="<?= sanitize($photo['caption'] ?? '') ?>" loading="lazy">
        <div class="photo-overlay">
            <div class="photo-caption"><?= sanitize($photo['caption'] ?? '') ?></div>
        </div>
        <form method="POST" style="position:absolute;top:8px;right:8px;" onsubmit="return confirm('Remover esta foto?');event.stopPropagation();">
            <input type="hidden" name="action" value="delete_photo">
            <input type="hidden" name="photo_id" value="<?= $photo['id'] ?>">
            <input type="hidden" name="album_id" value="<?= $viewAlbum['id'] ?>">
            <button type="submit" class="photo-delete" onclick="event.stopPropagation()">✕</button>
        </form>
    </div>
    <?php endforeach; ?>
    <!-- Adicionar mais -->
    <div class="photo-item" style="background:var(--color-bg);border:2px dashed var(--color-border);cursor:pointer;" onclick="document.getElementById('uploadModal').classList.add('open')">
        <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--color-text-muted);">
            <i data-feather="plus" style="width:32px;height:32px;margin-bottom:6px;"></i>
            <span style="font-size:.78rem;">Adicionar</span>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal: Upload foto -->
<div class="modal-overlay" id="uploadModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal">
        <h2 class="modal-title">📷 Adicionar Foto</h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_photo">
            <input type="hidden" name="album_id" value="<?= $viewAlbum['id'] ?>">
            <div class="field">
                <label>Foto</label>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/gif,image/webp" required>
            </div>
            <div class="field">
                <label>Legenda (opcional)</label>
                <input type="text" name="caption" placeholder="Uma descrição carinhosa...">
            </div>
            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:16px;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('uploadModal').classList.remove('open')">Cancelar</button>
                <button type="submit" class="btn btn-primary">📤 Enviar foto</button>
            </div>
        </form>
    </div>
</div>

<!-- Lightbox -->
<div class="lightbox" id="lightbox" onclick="closeLightbox()">
    <button class="lightbox-close" onclick="closeLightbox()">✕</button>
    <img id="lightboxImg" src="" alt="">
</div>

<?php else: ?>
<!-- LISTA DE ÁLBUNS -->
<div class="albums-header">
    <div>
        <h1 class="page-title">Álbum de Fotos 📸</h1>
        <p class="page-subtitle">As memórias de vocês dois, em imagens.</p>
    </div>
    <button class="btn btn-primary" onclick="document.getElementById('createModal').classList.add('open')">
        <i data-feather="plus" style="width:16px;height:16px;"></i> Novo álbum
    </button>
</div>

<?php if (empty($albums)): ?>
<div class="card" style="text-align:center;padding:60px 20px;">
    <div style="font-size:3rem;margin-bottom:12px;">📷</div>
    <h3 style="font-family:var(--font-heading,serif);font-size:1.3rem;color:var(--color-primary);margin-bottom:8px;">Nenhum álbum ainda</h3>
    <p style="color:var(--color-text-muted);">Crie o primeiro álbum de vocês dois!</p>
    <button class="btn btn-primary" onclick="document.getElementById('createModal').classList.add('open')" style="margin-top:16px;">Criar álbum</button>
</div>
<?php else: ?>
<div class="albums-grid">
    <?php foreach ($albums as $album): ?>
    <a href="?view=<?= $album['id'] ?>" class="album-card">
        <div class="album-cover">
            <?php if ($album['cover_image']): ?>
            <img src="<?= UPLOADS_URL ?>photos/<?= htmlspecialchars($album['cover_image']) ?>" alt="<?= sanitize($album['title']) ?>">
            <?php else: ?>
            📷
            <?php endif; ?>
        </div>
        <div class="album-info">
            <div class="album-title"><?= sanitize($album['title']) ?></div>
            <?php if ($album['event_date']): ?>
            <div class="album-meta"><?= formatDate($album['event_date']) ?></div>
            <?php endif; ?>
            <div class="album-count">
                <i data-feather="image" style="width:12px;height:12px;"></i>
                <?= $album['photo_count'] ?> foto(s)
            </div>
        </div>
    </a>
    <?php endforeach; ?>
    <!-- Card criar álbum -->
    <div class="album-card" onclick="document.getElementById('createModal').classList.add('open')" style="cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:220px;border-style:dashed;">
        <i data-feather="plus-circle" style="width:36px;height:36px;color:var(--color-text-muted);margin-bottom:8px;"></i>
        <div style="font-size:.88rem;color:var(--color-text-muted);">Novo álbum</div>
    </div>
</div>
<?php endif; ?>

<!-- Modal: Criar álbum -->
<div class="modal-overlay" id="createModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal">
        <h2 class="modal-title">📁 Novo Álbum</h2>
        <form method="POST">
            <input type="hidden" name="action" value="create_album">
            <div class="field">
                <label>Título do álbum</label>
                <input type="text" name="title" placeholder='ex: "Viagem para Floripa 2024"' required>
            </div>
            <div class="field">
                <label>Descrição (opcional)</label>
                <input type="text" name="description" placeholder="Uma frase sobre esse álbum...">
            </div>
            <div class="field">
                <label>Data do evento (opcional)</label>
                <input type="date" name="event_date">
            </div>
            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:16px;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('createModal').classList.remove('open')">Cancelar</button>
                <button type="submit" class="btn btn-primary">📁 Criar álbum</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openLightbox(src){
    document.getElementById('lightboxImg').src=src;
    document.getElementById('lightbox').classList.add('open');
}
function closeLightbox(){
    document.getElementById('lightbox').classList.remove('open');
    document.getElementById('lightboxImg').src='';
}
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeLightbox();});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
