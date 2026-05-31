<?php
/**
 * PROJETO NÓS DOIS — Cron Job
 *
 * Configure no servidor (HostGator cPanel → Cron Jobs):
 *   */5 * * * *  curl -s "https://projetonosdois.com/api/cron.php?key=SEU_CRON_KEY" > /dev/null 2>&1
 *
 * Ou via CLI:
 *   php /path/to/api/cron.php
 *
 * Roda a cada 5 minutos e:
 *  1. Entrega cartas datadas no prazo
 *  2. Trava cartas especiais fora da janela de edição
 *  3. Envia aviso de carta datada próxima (24h antes)
 *  4. Processa a fila de e-mail
 */

// Segurança: só via CLI ou com chave correta
$isCli = php_sapi_name() === 'cli';
$key   = $_GET['key'] ?? '';
define('CRON_KEY', 'TROQUE_ESTA_CHAVE_CRON_POR_UMA_SEGURA');

if (!$isCli && $key !== CRON_KEY) {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/mailer.php';

$db  = getDB();
$now = date('Y-m-d H:i:s');
$log = [];

// ---- 1. Entregar cartas datadas ----
$stmt = $db->prepare("SELECT l.*, 
    ua.name as author_name,  ua.email as author_email,
    ur.name as rec_name,     ur.email as rec_email
    FROM letters l
    JOIN users ua ON l.author_id    = ua.id
    JOIN users ur ON l.recipient_id = ur.id
    WHERE l.letter_type = 'dated' AND l.delivered = 0 AND l.deliver_at <= ?");
$stmt->execute([$now]);
$toDeliver = $stmt->fetchAll();

foreach ($toDeliver as $l) {
    $db->prepare("UPDATE letters SET delivered = 1 WHERE id = ?")->execute([$l['id']]);
    notifyLetter(
        $l, 'dated_delivered',
        ['name' => $l['author_name'], 'email' => $l['author_email']],
        ['name' => $l['rec_name'],    'email' => $l['rec_email']]
    );
    $log[] = "Entregue carta datada #{$l['id']}: {$l['title']}";
}

// ---- 2. Travar cartas especiais fora da janela ----
$affected = $db->prepare("UPDATE letters SET is_locked = 1
    WHERE letter_type = 'special' AND is_locked = 0
      AND editable_until IS NOT NULL AND editable_until < ?")->execute([$now]);
if ($db->rowCount()) $log[] = "Cartas especiais travadas: " . $db->rowCount();

// ---- 3. Aviso de carta datada próxima (entre 23h e 25h) ----
$stmt = $db->prepare("SELECT l.*,
    ua.name as author_name, ua.email as author_email,
    ur.name as rec_name,    ur.email as rec_email
    FROM letters l
    JOIN users ua ON l.author_id    = ua.id
    JOIN users ur ON l.recipient_id = ur.id
    WHERE l.letter_type = 'dated' AND l.delivered = 0
      AND l.deliver_at BETWEEN ? AND ?
      AND (l.notif_sent IS NULL OR JSON_SEARCH(l.notif_sent, 'one', 'soon') IS NULL)");
$stmt->execute([
    date('Y-m-d H:i:s', strtotime('+23 hours')),
    date('Y-m-d H:i:s', strtotime('+25 hours')),
]);
$soonLetters = $stmt->fetchAll();

foreach ($soonLetters as $l) {
    notifyLetter(
        $l, 'dated_soon',
        ['name' => $l['author_name'], 'email' => $l['author_email']],
        ['name' => $l['rec_name'],    'email' => $l['rec_email']]
    );
    // Marcar notificação enviada
    $notif = json_decode($l['notif_sent'] ?? '[]', true);
    $notif[] = 'soon';
    $db->prepare("UPDATE letters SET notif_sent = ? WHERE id = ?")
       ->execute([json_encode($notif), $l['id']]);
    $log[] = "Aviso 'soon' enviado para carta #{$l['id']}";
}

// ---- 4. Processar fila de e-mail ----
$sent = processEmailQueue(30);
$log[] = "E-mails processados: {$sent}";

// Output
$out = date('Y-m-d H:i:s') . " | Cron OK | " . implode(' | ', $log);
if ($isCli) {
    echo $out . PHP_EOL;
} else {
    header('Content-Type: text/plain');
    echo $out;
}

// Log em arquivo
@file_put_contents(
    dirname(__DIR__) . '/logs/cron.log',
    $out . PHP_EOL,
    FILE_APPEND
);
