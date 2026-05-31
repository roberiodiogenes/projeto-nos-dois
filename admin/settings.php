<?php
$pageTitle = 'Configurações Gerais';
require_once __DIR__ . '/includes/admin-header.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_settings') {
        $keys = ['site_name','site_tagline','allow_registration','maintenance_mode',
                 'max_file_size_mb','mail_from','mail_from_name','mail_enabled','cron_key'];
        foreach ($keys as $key) {
            if (isset($_POST[$key])) {
                $db->prepare("UPDATE site_settings SET setting_value=? WHERE setting_key=?")
                   ->execute([$_POST[$key], $key]);
            }
        }
        $_SESSION['admin_flash']['success'] = 'Configurações salvas!';
        header('Location: settings.php'); exit;
    }
}

$stmt = $db->query("SELECT * FROM site_settings ORDER BY setting_group, setting_key");
$settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

$stmt = $db->query("SELECT * FROM site_settings");
$allSettings = [];
foreach ($stmt->fetchAll() as $row) {
    $allSettings[$row['setting_key']] = $row['setting_value'];
}
?>

<form method="POST">
    <input type="hidden" name="action" value="save_settings">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <!-- Geral -->
        <div class="acard">
            <div class="acard-title"><i data-feather="info" style="width:14px;height:14px;"></i> Informações do Site</div>
            <div class="afield">
                <label>Nome do site</label>
                <input type="text" name="site_name" value="<?= sanitize($allSettings['site_name'] ?? 'Projeto Nós Dois') ?>">
            </div>
            <div class="afield">
                <label>Slogan / tagline</label>
                <input type="text" name="site_tagline" value="<?= sanitize($allSettings['site_tagline'] ?? '') ?>">
            </div>
        </div>

        <!-- Acesso -->
        <div class="acard">
            <div class="acard-title"><i data-feather="shield" style="width:14px;height:14px;"></i> Acesso & Segurança</div>
            <div class="afield">
                <label>Permitir novos cadastros</label>
                <select name="allow_registration">
                    <option value="1" <?= ($allSettings['allow_registration'] ?? '1') == '1' ? 'selected' : '' ?>>Sim — aberto ao público</option>
                    <option value="0" <?= ($allSettings['allow_registration'] ?? '1') == '0' ? 'selected' : '' ?>>Não — somente via convite</option>
                </select>
            </div>
            <div class="afield">
                <label>Modo de manutenção</label>
                <select name="maintenance_mode">
                    <option value="0" <?= ($allSettings['maintenance_mode'] ?? '0') == '0' ? 'selected' : '' ?>>Desativado — site online</option>
                    <option value="1" <?= ($allSettings['maintenance_mode'] ?? '0') == '1' ? 'selected' : '' ?>>Ativado — site em manutenção</option>
                </select>
            </div>
        </div>

        <!-- Uploads -->
        <div class="acard">
            <div class="acard-title"><i data-feather="upload-cloud" style="width:14px;height:14px;"></i> Uploads</div>
            <div class="afield">
                <label>Tamanho máximo de arquivo (MB)</label>
                <input type="number" name="max_file_size_mb" value="<?= (int)($allSettings['max_file_size_mb'] ?? 10) ?>" min="1" max="100">
            </div>
            <div class="afield">
                <label>Tipos de arquivo permitidos</label>
                <input type="text" value="<?= sanitize($allSettings['allowed_file_types'] ?? 'jpg,jpeg,png,gif,webp,mp3,mp4') ?>" readonly style="opacity:.6;">
                <small style="color:var(--admin-muted);font-size:.72rem;">Edite diretamente no código (config.php) por segurança.</small>
            </div>
        </div>

        <!-- Info do sistema -->
        <div class="acard">
            <div class="acard-title"><i data-feather="cpu" style="width:14px;height:14px;"></i> Sistema</div>
            <table style="width:100%;font-size:.82rem;">
                <tr><td style="color:var(--admin-muted);padding:6px 0;">PHP</td><td style="color:#fff;"><?= phpversion() ?></td></tr>
                <tr><td style="color:var(--admin-muted);padding:6px 0;">MySQL</td><td style="color:#fff;"><?= $db->query('SELECT VERSION()')->fetchColumn() ?></td></tr>
                <tr><td style="color:var(--admin-muted);padding:6px 0;">Ambiente</td><td style="color:#fff;"><?= APP_ENV ?></td></tr>
                <tr><td style="color:var(--admin-muted);padding:6px 0;">URL base</td><td style="color:#fff;font-family:monospace;font-size:.75rem;"><?= BASE_URL ?></td></tr>
                <tr><td style="color:var(--admin-muted);padding:6px 0;">Fuso horário</td><td style="color:#fff;">America/Sao_Paulo</td></tr>
            </table>
        </div>

        <!-- E-mail -->
        <div class="acard">
            <div class="acard-title"><i data-feather="mail" style="width:14px;height:14px;"></i> E-mail & Notificações</div>
            <div class="afield">
                <label>E-mail remetente</label>
                <input type="email" name="mail_from" value="<?= sanitize($allSettings['mail_from'] ?? 'noreply@projetonosdois.com') ?>">
            </div>
            <div class="afield">
                <label>Nome do remetente</label>
                <input type="text" name="mail_from_name" value="<?= sanitize($allSettings['mail_from_name'] ?? 'Projeto Nós Dois') ?>">
            </div>
            <div class="afield">
                <label>Envio de e-mails</label>
                <select name="mail_enabled">
                    <option value="1" <?= ($allSettings['mail_enabled'] ?? '1') == '1' ? 'selected' : '' ?>>Ativado</option>
                    <option value="0" <?= ($allSettings['mail_enabled'] ?? '1') == '0' ? 'selected' : '' ?>>Desativado (apenas log)</option>
                </select>
            </div>
            <div class="afield">
                <label>Chave do Cron Job</label>
                <input type="text" name="cron_key" value="<?= sanitize($allSettings['cron_key'] ?? '') ?>"
                       placeholder="Chave secreta para api/cron.php">
            </div>
            <p style="color:var(--admin-muted);font-size:.72rem;margin-top:8px;line-height:1.5;">
                Configure o cron no HostGator:<br>
                <code style="font-size:.68rem;">*/5 * * * * curl -s "<?= BASE_URL ?>/api/cron.php?key=CHAVE"</code>
            </p>
        </div>
    </div>

    <div style="margin-top:20px;display:flex;justify-content:flex-end;">
        <button type="submit" class="abtn abtn-primary" style="padding:12px 28px;">
            <i data-feather="save" style="width:14px;height:14px;"></i> Salvar configurações
        </button>
    </div>
</form>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
