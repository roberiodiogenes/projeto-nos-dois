<?php
/**
 * PROJETO NÓS DOIS — Sistema de E-mail
 *
 * Usa a fila email_queue para todos os envios.
 * Em produção: configure um cron job para processar a fila.
 * Em desenvolvimento: envia imediatamente via mail() ou log em arquivo.
 *
 * Para produção com HostGator: instale PHPMailer via Composer ou
 * baixe manualmente e descomente a seção PHPMailer abaixo.
 */

require_once __DIR__ . '/config.php';

// ============================================================
// CONFIGURAÇÕES DE E-MAIL
// ============================================================
define('MAIL_ENABLED', true);         // false = apenas loga, não envia
define('MAIL_USE_QUEUE', true);       // true = usa fila no BD; false = envia direto
define('MAIL_LOG_PATH', dirname(__DIR__) . '/logs/mail.log');

// ============================================================
// TEMPLATES DE E-MAIL
// ============================================================

function mailTemplate(string $heading, string $body, string $ctaLabel = '', string $ctaUrl = ''): string {
    $siteName = getSetting('site_name') ?? 'Projeto Nós Dois';
    $baseUrl  = BASE_URL;
    $cta      = $ctaLabel
        ? "<div style='text-align:center;margin:28px 0;'>
               <a href='{$ctaUrl}' style='background:#3D3530;color:#F0EBE1;padding:12px 28px;
                  border-radius:8px;text-decoration:none;font-weight:700;font-size:15px;
                  display:inline-block;'>{$ctaLabel}</a>
           </div>"
        : '';

    return "<!DOCTYPE html>
<html lang='pt-BR'>
<head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'>
<title>{$heading}</title></head>
<body style='margin:0;padding:0;background:#F5F0E8;font-family:Georgia,serif;'>
<table width='100%' cellpadding='0' cellspacing='0' style='background:#F5F0E8;padding:32px 0;'>
  <tr><td align='center'>
    <table width='560' cellpadding='0' cellspacing='0' style='max-width:560px;width:100%;'>

      <tr><td style='background:#2E2824;border-radius:12px 12px 0 0;padding:24px 32px;text-align:center;'>
        <div style='font-size:22px;color:#F0EBE1;font-weight:600;letter-spacing:.01em;'>{$siteName}</div>
        <div style='font-size:11px;color:rgba(240,235,225,.5);margin-top:4px;letter-spacing:.08em;text-transform:uppercase;'>A história de vocês dois</div>
      </td></tr>

      <tr><td style='background:#FDFAF5;padding:32px;border-left:1px solid #DED5C4;border-right:1px solid #DED5C4;'>
        <h2 style='margin:0 0 16px;color:#2E2824;font-size:22px;font-weight:600;line-height:1.3;'>{$heading}</h2>
        <div style='color:#3D3530;font-size:15px;line-height:1.8;'>{$body}</div>
        {$cta}
      </td></tr>

      <tr><td style='background:#F0EBE1;border-radius:0 0 12px 12px;padding:16px 32px;
                     text-align:center;border:1px solid #DED5C4;border-top:none;'>
        <p style='margin:0;font-size:11px;color:#8A7F74;line-height:1.6;'>
          Você recebeu este e-mail porque faz parte do <strong>{$siteName}</strong>.<br>
          <a href='{$baseUrl}' style='color:#A0522D;'>Acessar o site</a>
        </p>
      </td></tr>

    </table>
  </td></tr>
</table>
</body></html>";
}

// ============================================================
// FILA DE E-MAIL
// ============================================================

/**
 * Adiciona um e-mail à fila (ou envia direto se MAIL_USE_QUEUE=false)
 */
function queueEmail(
    string $toEmail,
    string $toName,
    string $subject,
    string $bodyHtml,
    string $relatedType = '',
    int    $relatedId   = 0,
    ?string $scheduledAt = null
): bool {
    if (!MAIL_ENABLED) {
        logMail("DESABILITADO", $toEmail, $subject);
        return true;
    }

    if (!MAIL_USE_QUEUE) {
        return sendEmailNow($toEmail, $toName, $subject, $bodyHtml);
    }

    try {
        $db = getDB();
        $db->prepare("INSERT INTO email_queue
            (to_email, to_name, subject, body_html, related_type, related_id, scheduled_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)")
           ->execute([
               $toEmail, $toName, $subject, $bodyHtml,
               $relatedType ?: null,
               $relatedId   ?: null,
               $scheduledAt,
           ]);
        return true;
    } catch (Exception $e) {
        logMail("ERRO_QUEUE: " . $e->getMessage(), $toEmail, $subject);
        return false;
    }
}

/**
 * Envia e-mails pendentes da fila (chame via cron ou ao final de ações)
 */
function processEmailQueue(int $limit = 20): int {
    if (!MAIL_ENABLED) return 0;

    try {
        $db   = getDB();
        $now  = date('Y-m-d H:i:s');
        $stmt = $db->prepare("SELECT * FROM email_queue
            WHERE status = 'pending' AND attempts < 3
            AND (scheduled_at IS NULL OR scheduled_at <= ?)
            ORDER BY id ASC LIMIT ?");
        $stmt->execute([$now, $limit]);
        $emails = $stmt->fetchAll();
        $sent   = 0;

        foreach ($emails as $email) {
            $db->prepare("UPDATE email_queue SET attempts = attempts + 1 WHERE id = ?")
               ->execute([$email['id']]);

            $ok = sendEmailNow($email['to_email'], $email['to_name'], $email['subject'], $email['body_html']);

            $db->prepare("UPDATE email_queue SET status = ?, sent_at = ? WHERE id = ?")
               ->execute([$ok ? 'sent' : 'failed', $ok ? $now : null, $email['id']]);

            if ($ok) $sent++;
        }

        return $sent;
    } catch (Exception $e) {
        logMail("ERRO_PROCESS: " . $e->getMessage(), '', '');
        return 0;
    }
}

/**
 * Envio real de e-mail
 * Em produção: troque por PHPMailer com SMTP
 */
function sendEmailNow(string $toEmail, string $toName, string $subject, string $bodyHtml): bool {
    // --- Fallback: mail() nativo do PHP ---
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";
    $headers .= "Reply-To: " . MAIL_FROM . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";

    $ok = @mail($toEmail, '=?UTF-8?B?' . base64_encode($subject) . '?=', $bodyHtml, $headers);
    logMail($ok ? "SENT" : "FAILED_NATIVE", $toEmail, $subject);
    return $ok;
}

function logMail(string $status, string $to, string $subject): void {
    $dir = dirname(MAIL_LOG_PATH);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $line = date('Y-m-d H:i:s') . " | {$status} | {$to} | {$subject}\n";
    @file_put_contents(MAIL_LOG_PATH, $line, FILE_APPEND);
}

// ============================================================
// NOTIFICAÇÕES ESPECÍFICAS DE CARTAS
// ============================================================

/**
 * Notifica remetente e destinatário conforme evento da carta
 */
function notifyLetter(array $letter, string $event, array $author, array $recipient): void {
    $siteName = getSetting('site_name') ?? 'Projeto Nós Dois';
    $url      = BASE_URL . '/pages/letters.php?open=' . $letter['id'];

    $configs = [
        // evento => [assunto_autor, corpo_autor, assunto_dest, corpo_dest, cta_dest]
        'new_free' => [
            "✉️ Sua carta foi enviada — {$siteName}",
            "<p>Olá, <strong>{$author['name']}</strong>!</p>
             <p>Sua carta <em>\"{$letter['title']}\"</em> foi enviada para {$recipient['name']}. Ela pode ser lida a qualquer momento.</p>",
            "💌 Você tem uma nova carta de {$author['name']}",
            "<p>Olá, <strong>{$recipient['name']}</strong>!</p>
             <p><strong>{$author['name']}</strong> escreveu uma carta especial para você: <em>\"{$letter['title']}\"</em>.</p>
             <p>Abra quando quiser — ela ficará esperando por você. 💕</p>",
            "Ler a carta", $url,
        ],
        'read' => [
            "✅ {$recipient['name']} leu sua carta",
            "<p>Olá, <strong>{$author['name']}</strong>!</p>
             <p>{$recipient['name']} acabou de ler sua carta <em>\"{$letter['title']}\"</em>. 💕</p>",
            null, null, null, null,
        ],
        'rejected' => [
            "💔 Carta recusada por {$recipient['name']}",
            "<p>Olá, <strong>{$author['name']}</strong>!</p>
             <p>{$recipient['name']} preferiu não ler a carta <em>\"{$letter['title']}\"</em> agora. Não desanime — talvez não seja o momento certo. 💛</p>",
            null, null, null, null,
        ],
        'together_waiting' => [
            "🤝 Carta aguardando confirmação — {$siteName}",
            "<p>Olá, <strong>{$author['name']}</strong>!</p>
             <p>Sua carta <em>\"{$letter['title']}\"</em> está esperando que <strong>ambos</strong> confirmem a leitura juntos.</p>",
            "🤝 {$author['name']} quer abrir uma carta juntos!",
            "<p>Olá, <strong>{$recipient['name']}</strong>!</p>
             <p><strong>{$author['name']}</strong> escreveu a carta <em>\"{$letter['title']}\"</em> para ser aberta <strong>juntos</strong>. Entre no site e confirmem ao mesmo tempo! 💕</p>",
            "Abrir juntos", $url,
        ],
        'together_opened' => [
            "💑 Carta aberta juntos! — {$letter['title']}",
            "<p>Olá, <strong>{$author['name']}</strong>!</p>
             <p>A carta <em>\"{$letter['title']}\"</em> foi aberta por vocês dois juntos. Que momento especial! 🎉</p>",
            "💑 Carta aberta juntos! — {$letter['title']}",
            "<p>Olá, <strong>{$recipient['name']}</strong>!</p>
             <p>A carta <em>\"{$letter['title']}\"</em> foi aberta por vocês dois juntos. Que momento especial! 🎉</p>",
            "Ver a carta", $url,
        ],
        'dated_delivered' => [
            "📬 Sua carta chegou ao destino!",
            "<p>Olá, <strong>{$author['name']}</strong>!</p>
             <p>Sua carta datada <em>\"{$letter['title']}\"</em> acabou de ser entregue a {$recipient['name']}. 💌</p>",
            "📬 Uma carta especial chegou para você!",
            "<p>Olá, <strong>{$recipient['name']}</strong>!</p>
             <p><strong>{$author['name']}</strong> escreveu uma carta para você que só poderia ser entregue hoje. <em>\"{$letter['title']}\"</em> está pronta para ser lida. 💕</p>",
            "Abrir a carta", $url,
        ],
        'dated_soon' => [
            "⏰ Sua carta será entregue em breve",
            "<p>Olá, <strong>{$author['name']}</strong>!</p>
             <p>Sua carta <em>\"{$letter['title']}\"</em> será entregue a {$recipient['name']} in menos de 24 horas. Ainda dá tempo de editar se quiser.</p>",
            "⏰ Uma surpresa chega amanhã!",
            "<p>Olá, <strong>{$recipient['name']}</strong>!</p>
             <p>{$author['name']} preparou algo especial que chegará até você amanhã. Fique de olho no site! 💕</p>",
            null, null,
        ],
        'special_released' => [
            null, null,
            "💜 Uma carta especial foi liberada para você",
            "<p>Olá, <strong>{$recipient['name']}</strong>!</p>
             <p>Uma carta especial de <strong>{$author['name']}</strong> está disponível para você agora: <em>\"{$letter['special_label']}\"</em>.</p>
             <p>Abra com calma, com carinho. 💕</p>",
            "Ler a carta especial", $url,
        ],
    ];

    if (!isset($configs[$event])) return;
    [$subjA, $bodyA, $subjR, $bodyR, $ctaLabel, $ctaUrl] = $configs[$event];

    // Notificar autor
    if ($subjA && $bodyA) {
        queueEmail(
            $author['email'], $author['name'], $subjA,
            mailTemplate($subjA, $bodyA),
            'letter', $letter['id']
        );
    }

    // Notificar destinatário
   if ($subjR && $bodyR) {
        queueEmail(
            $recipient['email'], $recipient['name'], $subjR,
            mailTemplate($subjR, $bodyR, $ctaLabel ?? '', $ctaUrl ?? ''),
            'letter', $letter['id']
        );
    }
} // <-- Esta chave fecha a função notifyLetter

/**
 * Notifica sobre eventos do casal (briga/reconciliação)
 */
function notifyCoupleEvent(array $event, array $reporter, array $partner, string $type): void {
    $siteName = getSetting('site_name') ?? 'Projeto Nós Dois';
    $url      = BASE_URL . '/pages/letters.php?tab=special';

    if ($type === 'fight_reported') {
        // Notifica o parceiro para confirmar
        queueEmail(
            $partner['email'], $partner['name'],
            "🕊️ {$reporter['name']} registrou um momento difícil — {$siteName}",
            mailTemplate(
                "Um momento difícil foi registrado",
                "<p>Olá, <strong>{$partner['name']}</strong>!</p>
                 <p><strong>{$reporter['name']}</strong> registrou que estão passando por um momento difícil.</p>
                 <p>Quando você também confirmar, o site ativará o modo de reconciliação e cartas especiais ficarão disponíveis para vocês dois. 💛</p>
                 <p>Respire fundo. Vocês chegaram até aqui juntos. 💕</p>",
                "Confirmar e ver cartas especiais", $url
            ),
            'couple_event', $event['id']
        );
    }

    if ($type === 'special_letters_released') {
        foreach ([$reporter, $partner] as $person) {
            queueEmail(
                $person['email'], $person['name'],
                "💜 Cartas especiais liberadas — {$siteName}",
                mailTemplate(
                    "As cartas especiais de vocês estão disponíveis",
                    "<p>Olá, <strong>{$person['name']}</strong>!</p>
                     <p>Neste momento difícil, as cartas especiais que vocês escreveram um para o outro foram liberadas.</p>
                     <p>São palavras escritas com amor, para exatamente este momento. 💕</p>",
                    "Ver cartas especiais", $url
                ),
                'couple_event', $event['id']
            );
        }
    }
} // <-- Esta é a ÚLTIMA chave do arquivo. Não deve ter mais nada depois dela!