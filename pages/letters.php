<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/mailer.php';
requireCouple();

$pageTitle = 'Cartas';
$db        = getDB();
$couple    = getCurrentCouple();
$user      = getCurrentUser();
$coupleId  = $couple['id'];
$partnerId = ($couple['user1_id'] == $user['id']) ? $couple['user2_id'] : $couple['user1_id'];

// Buscar dados do parceiro
$stmtP = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmtP->execute([$partnerId]);
$partner = $stmtP->fetch();

// ============================================================
// VERIFICAR CARTAS DATADAS PARA ENTREGA (on-the-fly)
// ============================================================
$db->prepare("UPDATE letters
    SET delivered = 1
    WHERE couple_id = ? AND letter_type = 'dated'
      AND delivered = 0 AND deliver_at <= NOW()")
   ->execute([$coupleId]);

// ============================================================
// PROCESSAR AÇÕES POST
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // ------ ESCREVER CARTA ------
    if ($_POST['action'] === 'write_letter') {
        $type    = $_POST['letter_type'] ?? 'free';
        $title   = trim($_POST['title']   ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($title && $content) {
            $attachment  = null;
            $deliverAt   = null;
            $editUntil   = null;
            $specTrigger = null;
            $specLabel   = null;

            // Upload de anexo (tipos: together, special)
            if (in_array($type, ['together','special']) &&
                isset($_FILES['attachment']) && $_FILES['attachment']['error'] === 0) {
                $file = $_FILES['attachment'];
                if (in_array($file['type'], ALLOWED_IMAGE_TYPES) && $file['size'] <= MAX_FILE_SIZE) {
                    $fname = getImageSaveName('letter', $user['id']);
                    $dir   = UPLOADS_PATH . 'letters/';
                    if (!is_dir($dir)) mkdir($dir, 0755, true);
                    if (saveImageCompressed($file['tmp_name'], $dir . $fname, 1400, 1400, 82)) {
                        $attachment = $fname;
                    }
                }
            }

            // Carta Datada
            if ($type === 'dated') {
                $deliverAt = $_POST['deliver_at'] ?? null;
                if (!$deliverAt) { $_SESSION['flash']['error'] = 'Informe a data de entrega.'; header('Location: letters.php'); exit; }
            }

            // Carta Especial
            if ($type === 'special') {
                $specTrigger = $_POST['special_trigger'] ?? 'fight';
                $specLabel   = trim($_POST['special_label'] ?? '');
                if (!$specLabel) $specLabel = 'Carta especial';
                $editUntil   = date('Y-m-d H:i:s', strtotime('+' . min(7, max(1, (int)($_POST['editable_days'] ?? 3))) . ' days'));
            }

            $stmt = $db->prepare("INSERT INTO letters
                (couple_id, author_id, recipient_id, title, content, attachment,
                 letter_type, deliver_at, special_trigger, special_label, editable_until)
                VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $coupleId, $user['id'], $partnerId,
                $title, $content, $attachment,
                $type, $deliverAt, $specTrigger, $specLabel, $editUntil,
            ]);
            $letterId = (int)$db->lastInsertId();
            $letter   = ['id' => $letterId, 'title' => $title, 'special_label' => $specLabel];

            // Notificações
            if ($type === 'free')     notifyLetter($letter, 'new_free',          $user, $partner);
            if ($type === 'together') notifyLetter($letter, 'together_waiting',  $user, $partner);
            if ($type === 'dated')    queueEmail(  // avisa autor que criou
                $user['email'], $user['name'],
                "📬 Carta datada criada — " . (getSetting('site_name') ?? ''),
                mailTemplate("Carta datada criada",
                    "<p>Olá, <strong>{$user['name']}</strong>!</p>
                     <p>Sua carta <em>\"{$title}\"</em> será entregue em " .
                     date('d/m/Y \à\s H:i', strtotime($deliverAt)) . ".</p>
                     <p>Você pode editá-la até a data de entrega. 💌</p>",
                    "Ver a carta", BASE_URL . '/pages/letters.php'
                ), 'letter', $letterId
            );
            // Carta especial: silenciosa — sem notificação ao destinatário

            processEmailQueue();
            $_SESSION['flash']['success'] = 'Carta criada! 💌';
        } else {
            $_SESSION['flash']['error'] = 'Preencha título e conteúdo.';
        }
        header('Location: letters.php');
        exit;
    }

    // ------ EDITAR CARTA ------
    if ($_POST['action'] === 'edit_letter') {
        $id      = (int)$_POST['letter_id'];
        $title   = trim($_POST['title']   ?? '');
        $content = trim($_POST['content'] ?? '');

        // Buscar carta e validar permissão
        $stmt = $db->prepare("SELECT * FROM letters WHERE id = ? AND author_id = ? AND couple_id = ?");
        $stmt->execute([$id, $user['id'], $coupleId]);
        $letter = $stmt->fetch();

        if ($letter && $title && $content) {
            $canEdit = false;
            if ($letter['letter_type'] === 'free')    $canEdit = !$letter['is_read'];
            if ($letter['letter_type'] === 'dated')   $canEdit = !$letter['delivered'];
            if ($letter['letter_type'] === 'together') $canEdit = !$letter['opened_together_at'];
            if ($letter['letter_type'] === 'special')
                $canEdit = !$letter['is_locked'] && strtotime($letter['editable_until']) > time();

            if ($canEdit) {
                $db->prepare("UPDATE letters SET title = ?, content = ?, updated_at = NOW() WHERE id = ?")
                   ->execute([$title, $content, $id]);
                $_SESSION['flash']['success'] = 'Carta atualizada!';
            } else {
                $_SESSION['flash']['error'] = 'Esta carta não pode mais ser editada.';
            }
        }
        header('Location: letters.php?tab=sent');
        exit;
    }

    // ------ APAGAR CARTA ------
    if ($_POST['action'] === 'delete_letter') {
        $id = (int)$_POST['letter_id'];
        $stmt = $db->prepare("SELECT * FROM letters WHERE id = ? AND author_id = ? AND couple_id = ?");
        $stmt->execute([$id, $user['id'], $coupleId]);
        $letter = $stmt->fetch();

        if ($letter) {
            $canDelete = false;
            if ($letter['letter_type'] === 'free')    $canDelete = !$letter['is_read'];
            if ($letter['letter_type'] === 'dated')   $canDelete = !$letter['delivered'];
            if ($letter['letter_type'] === 'together') $canDelete = !$letter['opened_together_at'];
            if ($letter['letter_type'] === 'special')  $canDelete = !$letter['is_locked'];

            if ($canDelete) {
                if ($letter['attachment']) @unlink(UPLOADS_PATH . 'letters/' . $letter['attachment']);
                $db->prepare("DELETE FROM letters WHERE id = ?")->execute([$id]);
                $_SESSION['flash']['success'] = 'Carta removida.';
            } else {
                $_SESSION['flash']['error'] = 'Esta carta não pode ser apagada.';
            }
        }
        header('Location: letters.php?tab=sent');
        exit;
    }

    // ------ LER / ABRIR CARTA LIVRE ------
    if ($_POST['action'] === 'read_letter') {
        $id = (int)$_POST['letter_id'];
        $stmt = $db->prepare("SELECT l.*, u.name as author_name, u.email as author_email
            FROM letters l JOIN users u ON l.author_id = u.id
            WHERE l.id = ? AND l.recipient_id = ? AND l.couple_id = ?");
        $stmt->execute([$id, $user['id'], $coupleId]);
        $letter = $stmt->fetch();

        if ($letter && !$letter['is_read'] && $letter['letter_type'] === 'free') {
            $db->prepare("UPDATE letters SET is_read = 1, read_at = NOW() WHERE id = ?")->execute([$id]);
            $authorData = ['name' => $letter['author_name'], 'email' => $letter['author_email']];
            notifyLetter(array_merge($letter, ['id' => $id]), 'read', $authorData, $user);
            processEmailQueue();
        }
        header('Location: letters.php?open=' . $id);
        exit;
    }

    // ------ REJEITAR CARTA ------
    if ($_POST['action'] === 'reject_letter') {
        $id = (int)$_POST['letter_id'];
        $stmt = $db->prepare("SELECT l.*, u.name as author_name, u.email as author_email
            FROM letters l JOIN users u ON l.author_id = u.id
            WHERE l.id = ? AND l.recipient_id = ? AND l.letter_type = 'free' AND l.is_read = 0");
        $stmt->execute([$id, $user['id']]);
        $letter = $stmt->fetch();

        if ($letter) {
            $db->prepare("UPDATE letters SET is_rejected = 1, rejected_at = NOW() WHERE id = ?")->execute([$id]);
            $authorData = ['name' => $letter['author_name'], 'email' => $letter['author_email']];
            notifyLetter(array_merge($letter, ['id' => $id]), 'rejected', $authorData, $user);
            processEmailQueue();
            $_SESSION['flash']['success'] = 'Carta recusada.';
        }
        header('Location: letters.php');
        exit;
    }

    // ------ CONFIRMAR CARTA JUNTOS ------
    if ($_POST['action'] === 'confirm_together') {
        $id = (int)$_POST['letter_id'];
        $stmt = $db->prepare("SELECT * FROM letters WHERE id = ? AND couple_id = ? AND letter_type = 'together'");
        $stmt->execute([$id, $coupleId]);
        $letter = $stmt->fetch();

        if ($letter) {
            $isAuthor = $letter['author_id'] == $user['id'];
            $field    = $isAuthor ? 'author_confirmed' : 'recipient_confirmed';
            $db->prepare("UPDATE letters SET {$field} = 1 WHERE id = ?")->execute([$id]);

            // Verificar se ambos confirmaram
            $stmt2 = $db->prepare("SELECT * FROM letters WHERE id = ?");
            $stmt2->execute([$id]);
            $updated = $stmt2->fetch();

            if ($updated['author_confirmed'] && $updated['recipient_confirmed']) {
                $db->prepare("UPDATE letters SET is_read = 1, read_at = NOW(), opened_together_at = NOW() WHERE id = ?")
                   ->execute([$id]);
                $authorData    = ['name' => $couple['user1_name'], 'email' => ''];
                $recipientData = ['name' => $couple['user2_name'], 'email' => ''];
                // Buscar e-mails reais
                $s = $db->prepare("SELECT email FROM users WHERE id = ?");
                $s->execute([$letter['author_id']]); $authorData['email']    = $s->fetchColumn();
                $s->execute([$letter['recipient_id']]); $recipientData['email'] = $s->fetchColumn();
                notifyLetter($letter, 'together_opened', $authorData, $recipientData);
                processEmailQueue();
                header('Location: letters.php?open=' . $id);
                exit;
            }

            $_SESSION['flash']['success'] = 'Sua confirmação foi registrada! Aguardando ' . ($isAuthor ? $partner['name'] : 'você e ' . $partner['name']) . '.';
        }
        header('Location: letters.php?tab=together');
        exit;
    }

    // ------ REGISTRAR EVENTO DO CASAL (briga/término) ------
    if ($_POST['action'] === 'report_couple_event') {
        $eventType = $_POST['event_type'] ?? 'fight';
        $note      = trim($_POST['note'] ?? '');

        // Só um evento ativo por vez
        $check = $db->prepare("SELECT id FROM couple_events WHERE couple_id = ? AND resolved = 0");
        $check->execute([$coupleId]);
        if (!$check->fetch()) {
            $db->prepare("INSERT INTO couple_events (couple_id, reported_by, event_type, note) VALUES (?,?,?,?)")
               ->execute([$coupleId, $user['id'], $eventType, $note]);
            $eventId = (int)$db->lastInsertId();
            $event = ['id' => $eventId];
            notifyCoupleEvent($event, $user, $partner, 'fight_reported');
            processEmailQueue();
            $_SESSION['flash']['info'] = 'Registrado. Quando ' . $partner['name'] . ' também confirmar, as cartas especiais serão liberadas.';
        } else {
            $_SESSION['flash']['error'] = 'Já há um evento ativo. Aguarde a confirmação do parceiro.';
        }
        header('Location: letters.php?tab=special');
        exit;
    }

    // ------ CONFIRMAR EVENTO (parceiro) ------
    if ($_POST['action'] === 'confirm_couple_event') {
        $eventId = (int)$_POST['event_id'];
        $stmt = $db->prepare("SELECT * FROM couple_events WHERE id = ? AND couple_id = ? AND confirmed_by_partner = 0");
        $stmt->execute([$eventId, $coupleId]);
        $event = $stmt->fetch();

        if ($event && $event['reported_by'] != $user['id']) {
            $db->prepare("UPDATE couple_events SET confirmed_by_partner = 1, confirmed_at = NOW() WHERE id = ?")
               ->execute([$eventId]);

            // Liberar cartas especiais com o gatilho correspondente
            $trigger = $event['event_type'] === 'breakup' ? 'breakup' : 'fight';
            $db->prepare("UPDATE letters
                SET triggered_at = NOW(), released_at = NOW(), is_locked = 1
                WHERE couple_id = ? AND letter_type = 'special'
                  AND special_trigger = ? AND released_at IS NULL")
               ->execute([$coupleId, $trigger]);

            // Também liberar gatilho 'any'
            $db->prepare("UPDATE letters
                SET triggered_at = NOW(), released_at = NOW(), is_locked = 1
                WHERE couple_id = ? AND letter_type = 'special'
                  AND special_trigger = 'any' AND released_at IS NULL")
               ->execute([$coupleId]);

            // Notificar ambos
            $reporter = ['name' => '', 'email' => ''];
            $s = $db->prepare("SELECT name, email FROM users WHERE id = ?");
            $s->execute([$event['reported_by']]); $reporter = $s->fetch();
            notifyCoupleEvent($event, $reporter, $user, 'special_letters_released');

            // Notificar destinatário de cada carta liberada
            $letters = $db->prepare("SELECT l.*, u.name as author_name, u.email as author_email
                FROM letters l JOIN users u ON l.author_id = u.id
                WHERE l.couple_id = ? AND l.letter_type = 'special' AND l.triggered_at IS NOT NULL AND l.released_at IS NOT NULL");
            $letters->execute([$coupleId]);
            foreach ($letters->fetchAll() as $lt) {
                $recip = $db->prepare("SELECT name, email FROM users WHERE id = ?");
                $recip->execute([$lt['recipient_id']]);
                $recipData = $recip->fetch();
                notifyLetter($lt, 'special_released',
                    ['name' => $lt['author_name'], 'email' => $lt['author_email']],
                    $recipData
                );
            }

            processEmailQueue();
            $_SESSION['flash']['success'] = '💜 Cartas especiais liberadas para vocês dois.';
        }
        header('Location: letters.php?tab=special');
        exit;
    }

    // ------ MARCAR EVENTO RESOLVIDO ------
    if ($_POST['action'] === 'resolve_event') {
        $eventId = (int)$_POST['event_id'];
        $db->prepare("UPDATE couple_events SET resolved = 1, resolved_at = NOW() WHERE id = ? AND couple_id = ?")
           ->execute([$eventId, $coupleId]);
        $_SESSION['flash']['success'] = '💚 Que ótimo! Que vocês sigam juntos! 💕';
        header('Location: letters.php?tab=special');
        exit;
    }
}

// ============================================================
// LOCKING: travar cartas especiais fora da janela de edição
// ============================================================
$db->prepare("UPDATE letters SET is_locked = 1
    WHERE couple_id = ? AND letter_type = 'special' AND is_locked = 0
      AND editable_until IS NOT NULL AND editable_until < NOW()")
   ->execute([$coupleId]);

// ============================================================
// BUSCAR DADOS PARA EXIBIÇÃO
// ============================================================

// Carta aberta para leitura
$openId     = (int)($_GET['open'] ?? 0);
$openLetter = null;
if ($openId) {
    $stmt = $db->prepare("SELECT l.*, u.name as author_name, u.email as author_email
        FROM letters l JOIN users u ON l.author_id = u.id
        WHERE l.id = ? AND l.couple_id = ?");
    $stmt->execute([$openId, $coupleId]);
    $openLetter = $stmt->fetch();
}

// Cartas recebidas (livres + datadas entregues + juntos confirmadas)
$received = $db->prepare("SELECT l.*, u.name as author_name FROM letters l
    JOIN users u ON l.author_id = u.id
    WHERE l.couple_id = ? AND l.recipient_id = ? AND l.is_rejected = 0
      AND (
          (l.letter_type = 'free')
          OR (l.letter_type = 'dated' AND l.delivered = 1)
          OR (l.letter_type = 'together')
          OR (l.letter_type = 'special' AND l.released_at IS NOT NULL)
      )
    ORDER BY l.created_at DESC");
$received->execute([$coupleId, $user['id']]);
$received = $received->fetchAll();

// Cartas enviadas
$sent = $db->prepare("SELECT l.*, u.name as rec_name FROM letters l
    JOIN users u ON l.recipient_id = u.id
    WHERE l.couple_id = ? AND l.author_id = ?
    ORDER BY l.created_at DESC");
$sent->execute([$coupleId, $user['id']]);
$sent = $sent->fetchAll();

// Cartas juntas pendentes
$together = $db->prepare("SELECT l.*, u.name as author_name FROM letters l
    JOIN users u ON l.author_id = u.id
    WHERE l.couple_id = ? AND l.letter_type = 'together' AND l.opened_together_at IS NULL
    ORDER BY l.created_at DESC");
$together->execute([$coupleId]);
$together = $together->fetchAll();

// Cartas especiais do casal
$special = $db->prepare("SELECT l.*, u.name as author_name FROM letters l
    JOIN users u ON l.author_id = u.id
    WHERE l.couple_id = ? AND l.letter_type = 'special'
    ORDER BY l.released_at IS NULL DESC, l.created_at DESC");
$special->execute([$coupleId]);
$special = $special->fetchAll();

// Evento ativo do casal
$activeEvent = null;
$stmt = $db->prepare("SELECT ce.*, u.name as reporter_name FROM couple_events ce
    JOIN users u ON ce.reported_by = u.id
    WHERE ce.couple_id = ? AND ce.resolved = 0 ORDER BY ce.created_at DESC LIMIT 1");
$stmt->execute([$coupleId]);
$activeEvent = $stmt->fetch() ?: null;

$tab    = $_GET['tab'] ?? 'received';
$action = $_GET['action'] ?? '';

// Badges
$unreadCount   = count(array_filter($received, fn($l) => !$l['is_read'] && $l['letter_type'] === 'free'));
$togetherCount = count($together);

include __DIR__ . '/../includes/header.php';

$triggerOptions = [
    'fight'       => ['label' => '🤝 Para quando brigarmos',        'icon' => '🤝'],
    'breakup'     => ['label' => '💔 Se tudo der errado',           'icon' => '💔'],
    'anniversary' => ['label' => '🎉 No nosso aniversário',         'icon' => '🎉'],
    'birthday'    => ['label' => '🎂 No meu aniversário',           'icon' => '🎂'],
    'any'         => ['label' => '💜 Para quando eu precisar',       'icon' => '💜'],
    'custom'      => ['label' => '✏️ Outro (defina abaixo)',         'icon' => '✏️'],
];
?>
<style>
/* ===== LAYOUT ===== */
.letters-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:28px;gap:16px;flex-wrap:wrap;}
.letters-tabs{display:flex;gap:6px;margin-bottom:24px;flex-wrap:wrap;}
.tab-btn{padding:8px 16px;border:1.5px solid var(--color-border);border-radius:99px;background:none;
    color:var(--color-text-muted);font-family:var(--font-body);font-size:.82rem;cursor:pointer;
    transition:all var(--transition);font-weight:600;position:relative;}
.tab-btn.active{background:var(--color-primary);color:#fff;border-color:var(--color-primary);}
.tab-badge{position:absolute;top:-5px;right:-5px;width:18px;height:18px;background:var(--color-accent);
    color:#fff;border-radius:50%;font-size:.62rem;font-weight:700;display:flex;align-items:center;justify-content:center;}

/* ===== CARDS DE CARTA ===== */
.letters-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:16px;}
.letter-card{background:var(--color-bg-card);border:1px solid var(--color-border);border-radius:var(--radius-md);
    padding:20px;transition:all var(--transition);display:block;color:var(--color-text);text-decoration:none;position:relative;overflow:hidden;}
.letter-card:hover{box-shadow:var(--shadow-md);transform:translateY(-2px);}
.letter-card.unread{border-left:4px solid var(--color-accent);}
.letter-card.rejected{opacity:.5;}
.unread-dot{position:absolute;top:16px;right:16px;width:9px;height:9px;
    background:var(--color-accent);border-radius:50%;animation:blink 1.5s ease infinite;}
@keyframes blink{0%,100%{opacity:1;}50%{opacity:.2;}}
.ltype{display:inline-flex;align-items:center;gap:5px;padding:3px 10px;border-radius:99px;
    font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:10px;color:#fff;}
.ltype.free     {background:#27ae60;}
.ltype.together {background:#8e44ad;}
.ltype.dated    {background:#2980b9;}
.ltype.special  {background:#c0392b;}
.ltitle{font-family:var(--font-heading,serif);font-size:1.1rem;font-weight:600;color:var(--color-primary);margin-bottom:5px;}
.lpreview{font-size:.82rem;color:var(--color-text-muted);overflow:hidden;
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;}
.lmeta{margin-top:12px;font-size:.72rem;color:var(--color-text-muted);display:flex;gap:10px;flex-wrap:wrap;align-items:center;}
.lactions{display:flex;gap:6px;margin-top:12px;flex-wrap:wrap;}

/* ===== VISUALIZAR CARTA ===== */
.letter-view{background:var(--color-bg-card);border-radius:var(--radius-lg);
    padding:40px;max-width:700px;margin:0 auto;box-shadow:var(--shadow-md);border:1px solid var(--color-border);}
.lv-type{display:inline-flex;align-items:center;gap:6px;padding:4px 14px;border-radius:99px;
    font-size:.72rem;font-weight:700;text-transform:uppercase;margin-bottom:14px;color:#fff;}
.lv-title{font-family:var(--font-heading,serif);font-size:2rem;font-weight:600;margin-bottom:6px;}
.lv-meta{color:var(--color-text-muted);font-size:.84rem;margin-bottom:24px;
    padding-bottom:20px;border-bottom:1px solid var(--color-border);}
.lv-body{font-size:1rem;line-height:1.9;white-space:pre-wrap;}
.lv-attachment{margin-top:24px;border-radius:var(--radius-md);overflow:hidden;cursor:pointer;}
.lv-attachment img{width:100%;max-height:500px;object-fit:cover;display:block;}
.lv-sig{margin-top:32px;padding-top:20px;border-top:1px solid var(--color-border);text-align:right;}
.lv-sig em{font-family:var(--font-heading,serif);font-size:1.2rem;color:var(--color-secondary);}

/* ===== PAINEL DE EVENTO DO CASAL ===== */
.event-banner{background:linear-gradient(135deg,#7b1d1d,#991b1b);color:#fff;
    border-radius:var(--radius-md);padding:20px 24px;margin-bottom:24px;display:flex;
    align-items:center;gap:16px;flex-wrap:wrap;}
.event-banner .icon{font-size:2rem;}
.event-banner .info .title{font-weight:700;font-size:1rem;}
.event-banner .info .sub{font-size:.82rem;opacity:.8;margin-top:3px;}
.event-resolve{background:rgba(255,255,255,.2);border:1.5px solid rgba(255,255,255,.4);
    border-radius:99px;padding:7px 16px;color:#fff;font-size:.8rem;font-weight:700;cursor:pointer;
    font-family:var(--font-body);transition:background .2s;}
.event-resolve:hover{background:rgba(255,255,255,.3);}

/* ===== CARTAS ESPECIAIS ===== */
.special-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:16px;}
.special-card{border-radius:var(--radius-md);padding:20px;position:relative;overflow:hidden;
    border:1px solid var(--color-border);background:var(--color-bg-card);}
.special-card.locked{opacity:.75;filter:saturate(.6);}
.special-card.released{border-color:var(--color-accent);border-width:2px;}
.sc-trigger{font-size:1.4rem;margin-bottom:8px;}
.sc-label{font-weight:700;font-size:.95rem;color:var(--color-primary);margin-bottom:4px;}
.sc-sub{font-size:.78rem;color:var(--color-text-muted);}
.sc-lock{position:absolute;top:12px;right:12px;font-size:.9rem;opacity:.5;}

/* ===== MODAL ===== */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);
    z-index:200;align-items:center;justify-content:center;padding:16px;}
.modal-overlay.open{display:flex;}
.modal{background:var(--color-bg-card);border-radius:var(--radius-lg);padding:32px;
    width:100%;max-width:580px;max-height:92vh;overflow-y:auto;box-shadow:var(--shadow-lg);
    animation:slideUp .3s ease;}
@keyframes slideUp{from{transform:translateY(24px);opacity:0;}to{transform:translateY(0);opacity:1;}}
.modal-title{font-family:var(--font-heading,serif);font-size:1.5rem;font-weight:600;
    margin-bottom:20px;color:var(--color-primary);}
.field{margin-bottom:16px;}
.field label{display:block;font-size:.72rem;font-weight:700;text-transform:uppercase;
    letter-spacing:.06em;color:var(--color-text-muted);margin-bottom:6px;}
.field input,.field select,.field textarea{width:100%;padding:11px 14px;
    border:1.5px solid var(--color-border);border-radius:var(--radius-sm);font-family:var(--font-body);
    font-size:.9rem;color:var(--color-text);background:var(--color-bg);outline:none;transition:border-color .2s;}
.field input:focus,.field select:focus,.field textarea:focus{border-color:var(--color-primary);}
.field textarea{resize:vertical;min-height:160px;}
.type-pills{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:4px;}
.type-pill{padding:12px;border:2px solid var(--color-border);border-radius:var(--radius-md);
    cursor:pointer;text-align:center;transition:all .2s;background:var(--color-bg);}
.type-pill:hover,.type-pill.sel{border-color:var(--color-primary);background:var(--color-primary);color:#fff;}
.type-pill .tpicon{font-size:1.4rem;display:block;margin-bottom:4px;}
.type-pill .tplabel{font-size:.75rem;font-weight:600;}
.type-pill .tpdesc{font-size:.67rem;opacity:.75;margin-top:2px;}
.info-box{background:var(--color-bg);border:1px solid var(--color-border);border-radius:var(--radius-sm);
    padding:12px 14px;font-size:.82rem;color:var(--color-text-muted);margin-bottom:16px;line-height:1.6;}
.photo-preview{margin-top:8px;display:none;}
.photo-preview img{max-width:100%;max-height:180px;border-radius:8px;object-fit:cover;}
@media(max-width:600px){.type-pills{grid-template-columns:1fr 1fr;}.letters-grid{grid-template-columns:1fr;}}
</style>

<?php if ($openLetter): ?>
<div style="margin-bottom:20px;">
    <a href="letters.php?tab=<?= htmlspecialchars($tab) ?>" class="btn btn-secondary">
        <i data-feather="arrow-left" style="width:16px;height:16px;"></i> Voltar
    </a>
</div>

<?php
$typeInfo = [
    'free'    => ['bg'=>'#27ae60','label'=>'✉️ Carta Livre'],
    'together'=> ['bg'=>'#8e44ad','label'=>'🤝 Aberta Juntos'],
    'dated'   => ['bg'=>'#2980b9','label'=>'📅 Carta Datada'],
    'special' => ['bg'=>'#c0392b','label'=>'💜 Carta Especial'],
];
$ti = $typeInfo[$openLetter['letter_type']] ?? $typeInfo['free'];

// Verificar se pode ler (together: ambos confirmaram; dated: delivered; special: released)
$canRead = false;
if ($openLetter['letter_type'] === 'free')    $canRead = true;
if ($openLetter['letter_type'] === 'together') $canRead = (bool)$openLetter['opened_together_at'];
if ($openLetter['letter_type'] === 'dated')    $canRead = (bool)$openLetter['delivered'];
if ($openLetter['letter_type'] === 'special')  $canRead = (bool)$openLetter['released_at'];

if ($canRead):
?>
<div class="letter-view">
    <div class="lv-type" style="background:<?= $ti['bg'] ?>;"><?= $ti['label'] ?></div>
    <h1 class="lv-title"><?= sanitize($openLetter['title']) ?></h1>
    <div class="lv-meta">
        De <strong><?= sanitize($openLetter['author_name']) ?></strong>
        &nbsp;·&nbsp; <?= formatDate($openLetter['created_at'], 'd/m/Y') ?>
        <?php if ($openLetter['special_label']): ?>
        &nbsp;·&nbsp; <em><?= sanitize($openLetter['special_label']) ?></em>
        <?php endif; ?>
    </div>
    <div class="lv-body"><?= nl2br(sanitize($openLetter['content'])) ?></div>

    <?php if ($openLetter['attachment']): ?>
    <div class="lv-attachment" onclick="openAttachLightbox(this.querySelector('img').src)">
        <img src="<?= UPLOADS_URL ?>letters/<?= htmlspecialchars($openLetter['attachment']) ?>"
             alt="Anexo da carta" loading="lazy">
    </div>
    <?php endif; ?>

    <div class="lv-sig">
        <em>Com amor, <?= sanitize($openLetter['author_name']) ?></em>
    </div>
</div>

<div id="attachLb" onclick="this.style.display='none'"
     style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.93);z-index:300;
            align-items:center;justify-content:center;cursor:zoom-out;">
    <img id="attachLbImg" src="" style="max-width:92vw;max-height:92vh;border-radius:8px;">
</div>
<script>
function openAttachLightbox(src){
    document.getElementById('attachLbImg').src=src;
    document.getElementById('attachLb').style.display='flex';
}
document.addEventListener('keydown',e=>{if(e.key==='Escape')document.getElementById('attachLb').style.display='none';});
</script>

<?php else: ?>
<div class="card" style="text-align:center;padding:48px 24px;max-width:500px;margin:0 auto;">
    <div style="font-size:3rem;margin-bottom:16px;">🔒</div>
    <h2 class="page-title"><?= sanitize($openLetter['title']) ?></h2>
    <?php if ($openLetter['letter_type'] === 'together'): ?>
    <p style="color:var(--color-text-muted);margin:12px 0;">
        Esta carta será aberta quando <strong>ambos</strong> confirmarem juntos.
    </p>
    <p style="font-size:.85rem;color:var(--color-text-muted);">
        <?= $openLetter['author_confirmed']    ? '✅ ' . $couple['user1_name'] . ' confirmou' : '⏳ ' . $couple['user1_name'] . ' ainda não confirmou' ?><br>
        <?= $openLetter['recipient_confirmed'] ? '✅ ' . $couple['user2_name'] . ' confirmou' : '⏳ ' . $couple['user2_name'] . ' ainda não confirmou' ?>
    </p>
    <?php elseif ($openLetter['letter_type'] === 'special'): ?>
    <p style="color:var(--color-text-muted);margin:12px 0;">
        Esta carta especial ainda não foi liberada. Ela será entregue quando o momento certo chegar. 💜
    </p>
    <?php endif; ?>
    <a href="letters.php" class="btn btn-secondary" style="margin-top:20px;">Voltar</a>
</div>
<?php endif; ?>

<?php else: ?>
<?php if ($activeEvent): ?>
<div class="event-banner">
    <div class="icon">🕊️</div>
    <div class="info" style="flex:1;">
        <div class="title">
            <?= $activeEvent['event_type'] === 'breakup' ? '💔 Momento muito difícil registrado' : '🤝 Momento difícil registrado' ?>
        </div>
        <div class="sub">
            Registrado por <?= sanitize($activeEvent['reporter_name']) ?> em <?= formatDate($activeEvent['created_at'], 'd/m/Y') ?>.
            <?php if (!$activeEvent['confirmed_by_partner'] && $activeEvent['reported_by'] != $user['id']): ?>
            <strong>Você ainda não confirmou.</strong>
            <?php elseif (!$activeEvent['confirmed_by_partner']): ?>
            Aguardando confirmation de <?= sanitize($partner['name']) ?>.
            <?php else: ?>
            Ambos confirmaram. Cartas especiais liberadas. 💜
            <?php endif; ?>
        </div>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if (!$activeEvent['confirmed_by_partner'] && $activeEvent['reported_by'] != $user['id']): ?>
        <form method="POST">
            <input type="hidden" name="action" value="confirm_couple_event">
            <input type="hidden" name="event_id" value="<?= $activeEvent['id'] ?>">
            <button type="submit" class="event-resolve">💜 Confirmar e liberar cartas</button>
        </form>
        <?php endif; ?>
        <form method="POST" onsubmit="return confirm('Marcar como resolvido?')">
            <input type="hidden" name="action" value="resolve_event">
            <input type="hidden" name="event_id" value="<?= $activeEvent['id'] ?>">
            <button type="submit" class="event-resolve" style="background:rgba(255,255,255,.1);">💚 Resolvemos!</button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="letters-header">
    <div>
        <h1 class="page-title">Cartas 💌</h1>
        <p class="page-subtitle">Palavras que atravessam o tempo.</p>
    </div>
    <button class="btn btn-primary" onclick="Modal.open('writeModal')">
        <i data-feather="edit-3" style="width:16px;height:16px;"></i> Escrever carta
    </button>
</div>

<div class="letters-tabs">
    <button class="tab-btn <?= $tab==='received'  ? 'active' : '' ?>" onclick="showTab('received',this)">
        Recebidas
        <?php if ($unreadCount): ?><span class="tab-badge"><?= $unreadCount ?></span><?php endif; ?>
    </button>
    <button class="tab-btn <?= $tab==='sent'     ? 'active' : '' ?>" onclick="showTab('sent',this)">
        Enviadas
    </button>
    <button class="tab-btn <?= $tab==='together' ? 'active' : '' ?>" onclick="showTab('together',this)">
        🤝 Juntos
        <?php if ($togetherCount): ?><span class="tab-badge"><?= $togetherCount ?></span><?php endif; ?>
    </button>
    <button class="tab-btn <?= $tab==='special'  ? 'active' : '' ?>" onclick="showTab('special',this)">
        💜 Especiais
    </button>
</div>

<div id="tab-received" <?= $tab!=='received'?'style="display:none;"':'' ?>>
<?php if (empty($received)): ?>
<div class="card empty-state">
    <span class="empty-state-icon">💌</span>
    <div class="empty-state-title">Nenhuma carta ainda</div>
    <p>Quando <?= sanitize($partner['name']) ?> escrever, aparecerá aqui.</p>
</div>
<?php else: foreach ($received as $l):
    $ti = $typeInfo[$l['letter_type']] ?? $typeInfo['free'];
    $unread = !$l['is_read'] && !$l['is_rejected'];
?>
<div style="margin-bottom:12px;">
<div class="letter-card <?= $unread ? 'unread' : '' ?> <?= $l['is_rejected'] ? 'rejected' : '' ?>">
    <?php if ($unread): ?><div class="unread-dot"></div><?php endif; ?>
    <div class="ltype <?= $l['letter_type'] ?>"><?= $ti['label'] ?></div>
    <div class="ltitle"><?= sanitize($l['title']) ?></div>
    <div class="lpreview"><?= sanitize(mb_substr($l['content'], 0, 120)) ?>…</div>
    <div class="lmeta">
        <span>De <?= sanitize($l['author_name']) ?></span>
        <span>·</span>
        <span><?= timeAgo($l['created_at']) ?></span>
        <?php if ($l['is_read']): ?>
        <span style="color:#27ae60;">✓ Lida</span>
        <?php elseif ($l['is_rejected']): ?>
        <span style="color:#c0392b;">✕ Recusada</span>
        <?php endif; ?>
    </div>
    <div class="lactions">
        <?php if ($l['letter_type'] === 'free' && !$l['is_read'] && !$l['is_rejected']): ?>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action"    value="read_letter">
            <input type="hidden" name="letter_id" value="<?= $l['id'] ?>">
            <button class="btn btn-primary" style="padding:7px 14px;font-size:.8rem;">✉️ Ler agora</button>
        </form>
        <form method="POST" style="display:inline;" onsubmit="return confirm('Recusar esta carta?')">
            <input type="hidden" name="action"    value="reject_letter">
            <input type="hidden" name="letter_id" value="<?= $l['id'] ?>">
            <button class="btn btn-secondary" style="padding:7px 14px;font-size:.8rem;color:#c0392b;border-color:#c0392b;">✕ Recusar</button>
        </form>
        <?php elseif ($l['letter_type'] === 'free' && $l['is_read']): ?>
        <a href="?open=<?= $l['id'] ?>&tab=received" class="btn btn-secondary" style="padding:7px 14px;font-size:.8rem;">📖 Reler</a>
        <?php elseif ($l['letter_type'] === 'together'): ?>
        <?php $myField = ($l['author_id'] == $user['id']) ? 'author_confirmed' : 'recipient_confirmed'; ?>
        <?php if (!$l[$myField] && !$l['opened_together_at']): ?>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="action"    value="confirm_together">
            <input type="hidden" name="letter_id" value="<?= $l['id'] ?>">
            <button class="btn btn-primary" style="padding:7px 14px;font-size:.8rem;">🤝 Confirmar leitura</button>
        </form>
        <?php elseif ($l['opened_together_at']): ?>
        <a href="?open=<?= $l['id'] ?>&tab=received" class="btn btn-secondary" style="padding:7px 14px;font-size:.8rem;">📖 Ver</a>
        <?php else: ?>
        <span class="badge badge-primary" style="font-size:.72rem;">Aguardando <?= sanitize($partner['name']) ?></span>
        <?php endif; ?>
        <?php elseif ($l['letter_type'] === 'dated' && $l['delivered']): ?>
        <a href="?open=<?= $l['id'] ?>&tab=received" class="btn btn-secondary" style="padding:7px 14px;font-size:.8rem;">📬 Abrir</a>
        <?php elseif ($l['letter_type'] === 'special' && $l['released_at']): ?>
        <a href="?open=<?= $l['id'] ?>&tab=received" class="btn btn-primary" style="padding:7px 14px;font-size:.8rem;background:#c0392b;">💜 Ler carta especial</a>
        <?php endif; ?>
    </div>
</div>
</div>
<?php endforeach; endif; ?>
</div>

<div id="tab-sent" <?= $tab!=='sent'?'style="display:none;"':'' ?>>
<?php if (empty($sent)): ?>
<div class="card empty-state">
    <span class="empty-state-icon">✍️</span>
    <div class="empty-state-title">Você ainda não escreveu cartas</div>
    <p>Clique em "Escrever carta" para começar.</p>
</div>
<?php else: foreach ($sent as $l):
    $ti = $typeInfo[$l['letter_type']] ?? $typeInfo['free'];
    // Verificar editabilidade
    $editable = false;
    if ($l['letter_type']==='free')    $editable = !$l['is_read'] && !$l['is_rejected'];
    if ($l['letter_type']==='dated')   $editable = !$l['delivered'];
    if ($l['letter_type']==='together') $editable = !$l['opened_together_at'];
    if ($l['letter_type']==='special') $editable = !$l['is_locked'] && strtotime($l['editable_until']) > time();
?>
<div style="margin-bottom:12px;">
<div class="letter-card">
    <div class="ltype <?= $l['letter_type'] ?>"><?= $ti['label'] ?></div>
    <div class="ltitle"><?= sanitize($l['title']) ?></div>
    <div class="lpreview"><?= sanitize(mb_substr($l['content'], 0, 100)) ?>…</div>
    <div class="lmeta">
        <span>Para <?= sanitize($l['rec_name']) ?></span>
        <span>·</span>
        <span><?= timeAgo($l['created_at']) ?></span>
        <?php if ($l['letter_type']==='free'): ?>
            <?php if ($l['is_rejected']): ?><span style="color:#c0392b;">✕ Recusada</span>
            <?php elseif ($l['is_read']): ?><span style="color:#27ae60;">✓ Lida em <?= formatDate($l['read_at'],'d/m/Y') ?></span>
            <?php else: ?><span>Não lida</span>
            <?php endif; ?>
        <?php elseif ($l['letter_type']==='dated'): ?>
            <?php if ($l['delivered']): ?><span style="color:#27ae60;">📬 Entregue</span>
            <?php else: ?><span style="color:#2980b9;">⏳ Entrega em <?= formatDate($l['deliver_at'],'d/m/Y H:i') ?></span>
            <?php endif; ?>
        <?php elseif ($l['letter_type']==='special'): ?>
            <?php if ($l['released_at']): ?><span style="color:#c0392b;">💜 Liberada</span>
            <?php elseif ($l['is_locked']): ?><span style="color:var(--color-text-muted);">🔒 Travada (janela encerrada)</span>
            <?php else: ?><span style="color:#8e44ad;">✏️ Editável até <?= formatDate($l['editable_until'],'d/m H:i') ?></span>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <div class="lactions">
        <?php if ($editable): ?>
        <button class="btn btn-secondary" style="padding:6px 12px;font-size:.78rem;"
                onclick='openEditModal(<?= json_encode(['id'=>$l['id'],'title'=>$l['title'],'content'=>$l['content']]) ?>)'>
            <i data-feather="edit-2" style="width:13px;height:13px;"></i> Editar
        </button>
        <form method="POST" style="display:inline;" onsubmit="return confirm('Apagar esta carta permanentemente?')">
            <input type="hidden" name="action"    value="delete_letter">
            <input type="hidden" name="letter_id" value="<?= $l['id'] ?>">
            <button class="btn btn-secondary" style="padding:6px 12px;font-size:.78rem;color:#c0392b;border-color:#c0392b;">
                <i data-feather="trash-2" style="width:13px;height:13px;"></i>
            </button>
        </form>
        <?php else: ?>
        <span style="font-size:.75rem;color:var(--color-text-muted);font-style:italic;">Não editável</span>
        <?php endif; ?>
    </div>
</div>
</div>
<?php endforeach; endif; ?>
</div>

<div id="tab-together" <?= $tab!=='together'?'style="display:none;"':'' ?>>
<div class="info-box" style="margin-bottom:20px;">
    🤝 <strong>Cartas juntos</strong> — para abrir esta carta, ambos precisam confirmar no site ao mesmo tempo. Perfeito para revelar uma surpresa especial, como o sexo do bebê.
</div>
<?php if (empty($together)): ?>
<div class="card empty-state">
    <span class="empty-state-icon">🤝</span>
    <div class="empty-state-title">Nenhuma carta pendente</div>
    <p>Escreva uma carta do tipo "Juntos" para abrir com <?= sanitize($partner['name']) ?>.</p>
</div>
<?php else: foreach ($together as $l):
    $myField = ($l['author_id'] == $user['id']) ? 'author_confirmed' : 'recipient_confirmed';
    $myConf  = (bool)$l[$myField];
?>
<div style="margin-bottom:12px;">
<div class="letter-card" style="border-color:#8e44ad;">
    <div class="ltype together">🤝 Abrir Juntos</div>
    <div class="ltitle"><?= sanitize($l['title']) ?></div>
    <div class="lmeta">
        <span>De <?= sanitize($l['author_name']) ?></span>
        <span>·</span>
        <span><?= timeAgo($l['created_at']) ?></span>
    </div>
    <div style="margin-top:12px;display:flex;gap:8px;font-size:.8rem;flex-wrap:wrap;">
        <span style="color:<?= $l['author_confirmed']    ? '#27ae60' : '#c0392b' ?>;">
            <?= $l['author_confirmed']    ? '✅' : '⏳' ?> <?= sanitize($couple['user1_name']) ?>
        </span>
        <span style="color:<?= $l['recipient_confirmed'] ? '#27ae60' : '#c0392b' ?>;">
            <?= $l['recipient_confirmed'] ? '✅' : '⏳' ?> <?= sanitize($couple['user2_name']) ?>
        </span>
    </div>
    <?php if (!$myConf): ?>
    <div class="lactions">
        <form method="POST">
            <input type="hidden" name="action"    value="confirm_together">
            <input type="hidden" name="letter_id" value="<?= $l['id'] ?>">
            <button class="btn btn-primary">🤝 Confirmar minha leitura</button>
        </form>
    </div>
    <?php else: ?>
    <p style="font-size:.8rem;color:#8e44ad;margin-top:10px;">✅ Você confirmou. Aguardando <?= sanitize($partner['name']) ?>…</p>
    <?php endif; ?>
</div>
</div>
<?php endforeach; endif; ?>
</div>

<div id="tab-special" <?= $tab!=='special'?'style="display:none;"':'' ?>>
<div class="info-box" style="margin-bottom:16px;">
    💜 <strong>Cartas especiais</strong> são silenciosas — o destinatário não é avisado. O remetente pode editá-las por até 7 dias, depois ficam travadas. São liberadas quando o casal registra o evento correspondente (ex: uma briga).
</div>

<?php if (!$activeEvent): ?>
<div class="card" style="margin-bottom:20px;padding:20px 24px;">
    <div style="font-weight:700;margin-bottom:8px;color:var(--color-primary);">⚡ Registrar momento difícil</div>
    <p style="font-size:.84rem;color:var(--color-text-muted);margin-bottom:16px;">
        Quando ambos registrarem uma briga ou término, as cartas especiais correspondentes serão liberadas automaticamente.
    </p>
    <button class="btn btn-secondary" onclick="Modal.open('eventModal')" style="color:#c0392b;border-color:#c0392b;">
        <i data-feather="alert-circle" style="width:15px;height:15px;"></i> Registrar momento difícil
    </button>
</div>
<?php endif; ?>

<?php if (empty($special)): ?>
<div class="card empty-state">
    <span class="empty-state-icon">💜</span>
    <div class="empty-state-title">Nenhuma carta especial ainda</div>
    <p>Escreva uma carta especial para ser lida no momento certo.</p>
    <button class="btn btn-primary" onclick="Modal.open('writeModal')" style="margin-top:16px;">Escrever carta especial</button>
</div>
<?php else: ?>
<div class="special-grid">
<?php foreach ($special as $l):
    $isReleased = (bool)$l['released_at'];
    $isLocked   = (bool)$l['is_locked'];
    $isAuthor   = $l['author_id'] == $user['id'];
    $trigger    = $triggerOptions[$l['special_trigger']] ?? $triggerOptions['any'];
    $editable   = !$isLocked && $l['editable_until'] && strtotime($l['editable_until']) > time();
?>
<div class="special-card <?= $isReleased ? 'released' : ($isLocked ? 'locked' : '') ?>">
    <div class="sc-lock"><?= $isReleased ? '💜' : ($isLocked ? '🔒' : '✏️') ?></div>
    <div class="sc-trigger"><?= $trigger['icon'] ?></div>
    <div class="sc-label"><?= sanitize($l['special_label'] ?: $trigger['label']) ?></div>
    <div class="sc-sub">
        <?php if ($isAuthor): ?>
            Escrita por você para <?= sanitize($partner['name']) ?>
        <?php else: ?>
            Escrita por <?= sanitize($l['author_name']) ?> para você
        <?php endif; ?>
    </div>
    <div class="sc-sub" style="margin-top:4px;">
        <?php if ($isReleased): ?>
            💜 Liberada em <?= formatDate($l['released_at'], 'd/m/Y') ?>
        <?php elseif ($isLocked): ?>
            🔒 Travada — aguardando o evento
        <?php elseif ($editable && $isAuthor): ?>
            ✏️ Editável até <?= formatDate($l['editable_until'], 'd/m H:i') ?>
        <?php else: ?>
            Aguardando evento: <?= $trigger['label'] ?>
        <?php endif; ?>
    </div>
    <div style="margin-top:12px;display:flex;gap:6px;flex-wrap:wrap;">
        <?php if ($isReleased && $l['recipient_id'] == $user['id']): ?>
        <a href="?open=<?= $l['id'] ?>&tab=special" class="btn btn-primary"
           style="padding:6px 12px;font-size:.78rem;background:#c0392b;">💜 Ler</a>
        <?php elseif ($isReleased && $isAuthor): ?>
        <a href="?open=<?= $l['id'] ?>&tab=special" class="btn btn-secondary"
           style="padding:6px 12px;font-size:.78rem;">👁 Ver</a>
        <?php endif; ?>
        <?php if ($editable && $isAuthor): ?>
        <button class="btn btn-secondary" style="padding:6px 12px;font-size:.78rem;"
                onclick='openEditModal(<?= json_encode(['id'=>$l['id'],'title'=>$l['title'],'content'=>$l['content']]) ?>)'>
            ✏️ Editar
        </button>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
</div>

<?php endif; // fim bloco lista de cartas ?>

<div class="modal-overlay" id="writeModal" onclick="if(event.target===this)Modal.close('writeModal')">
<div class="modal">
    <h2 class="modal-title">✍️ Escrever Carta</h2>
    <form method="POST" enctype="multipart/form-data" id="writeForm">
        <input type="hidden" name="action"      value="write_letter">
        <input type="hidden" name="letter_type" id="ltypeInput" value="free">

        <div class="field">
            <label>Tipo de carta</label>
            <div class="type-pills">
                <div class="type-pill sel" onclick="selectType('free',this)">
                    <span class="tpicon">✉️</span>
                    <span class="tplabel">Aberta</span>
                    <span class="tpdesc">Lê quando quiser</span>
                </div>
                <div class="type-pill" onclick="selectType('together',this)">
                    <span class="tpicon">🤝</span>
                    <span class="tplabel">Juntos</span>
                    <span class="tpdesc">Abrem ao mesmo tempo</span>
                </div>
                <div class="type-pill" onclick="selectType('dated',this)">
                    <span class="tpicon">📅</span>
                    <span class="tplabel">Datada</span>
                    <span class="tpdesc">Entrega automática</span>
                </div>
                <div class="type-pill" onclick="selectType('special',this)">
                    <span class="tpicon">💜</span>
                    <span class="tplabel">Especial</span>
                    <span class="tpdesc">Liberada por evento</span>
                </div>
            </div>
        </div>

        <div id="typeInfoBox" class="info-box">
            ✉️ <strong>Carta Aberta:</strong> o destinatário pode ler ou recusar a qualquer momento. Você pode editar ou apagar enquanto não for lida. Ambos recebem notificações por e-mail.
        </div>

        <div class="field">
            <label>Título</label>
            <input type="text" name="title" placeholder="Um título especial..." required>
        </div>
        <div class="field">
            <label>Conteúdo</label>
            <textarea name="content" placeholder="Escreva do coração..." required></textarea>
        </div>

        <div id="field-dated" style="display:none;">
            <div class="field">
                <label>📅 Data e hora de entrega</label>
                <input type="datetime-local" name="deliver_at" min="<?= date('Y-m-d\TH:i', strtotime('+1 hour')) ?>">
            </div>
        </div>

        <div id="field-together-special" style="display:none;">
            <div class="field">
                <label>📎 Foto em anexo (opcional)</label>
                <input type="file" name="attachment" accept="image/*" onchange="previewAttach(this)">
                <div class="photo-preview" id="attachPreview">
                    <img id="attachPreviewImg" src="" alt="">
                </div>
            </div>
        </div>

        <div id="field-special" style="display:none;">
            <div class="field">
                <label>💜 Gatilho — quando será liberada?</label>
                <select name="special_trigger" id="specTrigger">
                    <?php foreach ($triggerOptions as $val => $opt): ?>
                    <option value="<?= $val ?>"><?= $opt['label'] ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" id="specLabelField">
                <label>Texto que o destinatário verá</label>
                <input type="text" name="special_label" placeholder='ex: "Para quando brigarmos"'>
            </div>
            <div class="field">
                <label>Janela de edição (1–7 dias)</label>
                <select name="editable_days">
                    <option value="1">1 dia</option>
                    <option value="3" selected>3 dias</option>
                    <option value="5">5 dias</option>
                    <option value="7">7 dias</option>
                </select>
            </div>
        </div>

        <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
            <button type="button" class="btn btn-secondary" onclick="Modal.close('writeModal')">Cancelar</button>
            <button type="submit" class="btn btn-primary">💌 Enviar carta</button>
        </div>
    </form>
</div>
</div>

<div class="modal-overlay" id="editModal" onclick="if(event.target===this)Modal.close('editModal')">
<div class="modal">
    <h2 class="modal-title">✏️ Editar Carta</h2>
    <form method="POST" id="editForm">
        <input type="hidden" name="action"    value="edit_letter">
        <input type="hidden" name="letter_id" id="editLetterId">
        <div class="field">
            <label>Título</label>
            <input type="text" name="title" id="editTitle" required>
        </div>
        <div class="field">
            <label>Conteúdo</label>
            <textarea name="content" id="editContent" style="min-height:200px;" required></textarea>
        </div>
        <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
            <button type="button" class="btn btn-secondary" onclick="Modal.close('editModal')">Cancelar</button>
            <button type="submit" class="btn btn-primary">Salvar alterações</button>
        </div>
    </form>
</div>
</div>

<div class="modal-overlay" id="eventModal" onclick="if(event.target===this)Modal.close('eventModal')">
<div class="modal">
    <h2 class="modal-title">⚡ Registrar Momento Difícil</h2>
    <div class="info-box">
        Quando <strong>ambos</strong> registrarem, o site ativa o modo de reconciliação e libera as cartas especiais correspondentes. Isso também acontece em caso de término — garantindo que as cartas cheguem ao destino.
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="report_couple_event">
        <div class="field">
            <label>Tipo do evento</label>
            <select name="event_type">
                <option value="fight">🤝 Passando por uma briga / período difícil</option>
                <option value="breakup">💔 Considerando o término</option>
            </select>
        </div>
        <div class="field">
            <label>Nota pessoal (opcional — só você vê)</label>
            <textarea name="note" placeholder="Como você está se sentindo..." style="min-height:80px;"></textarea>
        </div>
        <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
            <button type="button" class="btn btn-secondary" onclick="Modal.close('eventModal')">Cancelar</button>
            <button type="submit" class="btn btn-primary" style="background:#c0392b;">Registrar</button>
        </div>
    </form>
</div>
</div>

<script>
// Tipos de carta
const typeInfos = {
    free:     '✉️ <strong>Carta Aberta:</strong> o destinatário pode ler ou recusar a qualquer momento. Você pode editar/apagar enquanto não for lida. Ambos recebem e-mails.',
    together: '🤝 <strong>Abrir Juntos:</strong> ambos precisam confirmar no site para a carta ser revelada. Pode ter foto em anexo — perfeito para surpresas como revelar o sexo do bebê!',
    dated:    '📅 <strong>Carta Datada:</strong> o remetente pode editar antes da entrega. O destinatário só recebe na data e hora exata. Notificações de chegada, proximidade e abertura por e-mail.',
    special:  '💜 <strong>Carta Especial:</strong> silenciosa — o destinatário não é avisado. Você pode editar na janela escolhida (1–7 dias). É liberada automaticamente quando o casal registrar o evento gatilho.',
};

function selectType(type, el) {
    document.querySelectorAll('.type-pill').forEach(p => p.classList.remove('sel'));
    el.classList.add('sel');
    document.getElementById('ltypeInput').value = type;
    document.getElementById('typeInfoBox').innerHTML = typeInfos[type];

    // Mostrar/ocultar campos específicos
    document.getElementById('field-dated').style.display           = type === 'dated'   ? 'block' : 'none';
    document.getElementById('field-together-special').style.display = (type === 'together' || type === 'special') ? 'block' : 'none';
    document.getElementById('field-special').style.display          = type === 'special' ? 'block' : 'none';
}

function openEditModal(data) {
    document.getElementById('editLetterId').value = data.id;
    document.getElementById('editTitle').value    = data.title;
    document.getElementById('editContent').value  = data.content;
    Modal.open('editModal');
}

function showTab(tab, btn) {
    ['received','sent','together','special'].forEach(t => {
        document.getElementById('tab-'+t).style.display = 'none';
    });
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-'+tab).style.display = 'block';
    btn.classList.add('active');
}

function previewAttach(input) {
    if (!input.files[0]) return;
    const r = new FileReader();
    r.onload = e => {
        document.getElementById('attachPreviewImg').src = e.target.result;
        document.getElementById('attachPreview').style.display = 'block';
    };
    r.readAsDataURL(input.files[0]);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>