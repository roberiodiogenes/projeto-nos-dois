<?php
$pageTitle = 'Temas & Cores';
require_once __DIR__ . '/includes/admin-header.php';

$db = getDB();

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'set_active_theme') {
        $slug = $_POST['theme_slug'] ?? 'classic';
        $db->prepare("UPDATE site_settings SET setting_value=? WHERE setting_key='active_theme'")->execute([$slug]);
        $_SESSION['admin_flash']['success'] = 'Tema ativo alterado!';
        header('Location: themes.php'); exit;
    }
    if ($_POST['action'] === 'update_var') {
        $id = (int)$_POST['var_id'];
        $value = trim($_POST['var_value'] ?? '');
        $db->prepare("UPDATE theme_variables SET var_value=? WHERE id=?")->execute([$value, $id]);
        $_SESSION['admin_flash']['success'] = 'Variável atualizada!';
        header('Location: themes.php?tab=' . ($_POST['theme_tab'] ?? 'classic')); exit;
    }
    if ($_POST['action'] === 'reset_theme') {
        $themeId = (int)$_POST['theme_id'];
        $slug = $_POST['theme_slug'] ?? '';
        // Redefinir para valores padrão
        $defaults = [
            'classic' => [
                '--color-primary'    => '#3D3530',
                '--color-secondary'  => '#8B7355',
                '--color-accent'     => '#A0522D',
                '--color-bg'         => '#F5F0E8',
                '--color-bg-card'    => '#FDFAF5',
                '--color-text'       => '#2E2824',
                '--color-text-muted' => '#8A7F74',
                '--color-border'     => '#DED5C4',
                '--color-nav-bg'     => '#2E2824',
                '--color-nav-text'   => '#F0EBE1',
                '--font-heading'     => '"Cormorant Garamond", serif',
                '--font-body'        => '"Lato", sans-serif',
            ],
            'masculine' => [
                '--color-primary'    => '#1C3A4A',
                '--color-secondary'  => '#2E5E4E',
                '--color-accent'     => '#4A90A4',
                '--color-bg'         => '#EEF1F3',
                '--color-bg-card'    => '#F8FAFB',
                '--color-text'       => '#1A2B35',
                '--color-text-muted' => '#5A7080',
                '--color-border'     => '#C8D4DA',
                '--color-nav-bg'     => '#1C3A4A',
                '--color-nav-text'   => '#E8F0F4',
                '--font-heading'     => '"Playfair Display", serif',
                '--font-body'        => '"Source Sans 3", sans-serif',
            ],
            'feminine' => [
                '--color-primary'    => '#6B3E5E',
                '--color-secondary'  => '#C4826E',
                '--color-accent'     => '#D4829C',
                '--color-bg'         => '#FDF5F0',
                '--color-bg-card'    => '#FFFBF9',
                '--color-text'       => '#3A2030',
                '--color-text-muted' => '#A07890',
                '--color-border'     => '#EDD8D8',
                '--color-nav-bg'     => '#6B3E5E',
                '--color-nav-text'   => '#FDF5F0',
                '--font-heading'     => '"Cormorant Garamond", serif',
                '--font-body'        => '"Nunito", sans-serif',
            ],
        ];
        if (isset($defaults[$slug])) {
            foreach ($defaults[$slug] as $varName => $varValue) {
                $db->prepare("UPDATE theme_variables SET var_value=? WHERE theme_id=? AND var_name=?")
                   ->execute([$varValue, $themeId, $varName]);
            }
            $_SESSION['admin_flash']['success'] = 'Tema resetado para os valores padrão!';
        }
        header('Location: themes.php?tab=' . $slug); exit;
    }
    if ($_POST['action'] === 'add_schedule') {
        $themeId = (int)$_POST['theme_id'];
        $label = trim($_POST['label'] ?? '');
        $start = $_POST['start_date'] ?? '';
        $end   = $_POST['end_date'] ?? '';
        if ($label && $start && $end) {
            $db->prepare("INSERT INTO theme_schedule (theme_id, label, start_date, end_date) VALUES (?,?,?,?)")
               ->execute([$themeId, $label, $start, $end]);
            $_SESSION['admin_flash']['success'] = 'Agendamento criado!';
        }
        header('Location: themes.php'); exit;
    }
    if ($_POST['action'] === 'delete_schedule') {
        $id = (int)$_POST['schedule_id'];
        $db->prepare("DELETE FROM theme_schedule WHERE id=?")->execute([$id]);
        header('Location: themes.php'); exit;
    }
}

// Buscar temas e variáveis
$stmt = $db->query("SELECT * FROM themes ORDER BY id ASC");
$themes = $stmt->fetchAll();

$themeVars = [];
foreach ($themes as $theme) {
    $stmt = $db->prepare("SELECT * FROM theme_variables WHERE theme_id=? ORDER BY var_group, var_name");
    $stmt->execute([$theme['id']]);
    $themeVars[$theme['id']] = $stmt->fetchAll();
}

// Tema ativo
$activeThemeSlug = getSetting('active_theme') ?? 'classic';

// Agendamentos
$stmt = $db->query("SELECT ts.*, t.name as theme_name FROM theme_schedule ts JOIN themes t ON ts.theme_id = t.id ORDER BY ts.start_date");
$schedules = $stmt->fetchAll();

$activeTab = $_GET['tab'] ?? $activeThemeSlug;
?>

<style>
.theme-tabs{display:flex;gap:8px;margin-bottom:24px;}
.ttab{padding:9px 20px;border:1.5px solid var(--admin-border);border-radius:99px;background:none;color:var(--admin-muted);font-family:'Lato',sans-serif;font-size:.82rem;cursor:pointer;transition:all .2s;font-weight:600;}
.ttab.active{background:var(--admin-accent);color:#fff;border-color:var(--admin-accent);}
.theme-panel{display:none;}
.theme-panel.active{display:block;}
.vars-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
.var-row{background:rgba(255,255,255,.04);border:1px solid var(--admin-border);border-radius:var(--radius);padding:14px 16px;display:flex;align-items:center;gap:12px;}
.var-label{font-size:.8rem;color:var(--admin-text);flex:1;}
.var-name{font-size:.68rem;font-family:monospace;color:var(--admin-muted);display:block;margin-top:2px;}
.color-input-wrap{display:flex;align-items:center;gap:8px;}
.color-swatch{width:32px;height:32px;border-radius:6px;border:2px solid rgba(255,255,255,.1);flex-shrink:0;}
.active-badge{display:inline-flex;align-items:center;gap:4px;background:rgba(34,197,94,.15);color:#4ade80;border-radius:99px;padding:3px 12px;font-size:.72rem;font-weight:700;}
.schedule-row{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.04);border:1px solid var(--admin-border);border-radius:var(--radius);padding:12px 16px;margin-bottom:8px;}
</style>

<!-- Tema ativo global -->
<div class="acard" style="margin-bottom:24px;">
    <div class="acard-title"><i data-feather="globe" style="width:16px;height:16px;"></i> Tema Ativo do Site</div>
    <form method="POST" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
        <input type="hidden" name="action" value="set_active_theme">
        <div class="afield" style="flex:1;min-width:200px;margin:0;">
            <label>Selecione o tema padrão</label>
            <select name="theme_slug">
                <?php foreach ($themes as $t): ?>
                <option value="<?= $t['slug'] ?>" <?= $activeThemeSlug === $t['slug'] ? 'selected' : '' ?>>
                    <?= sanitize($t['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="abtn abtn-primary">
            <i data-feather="check" style="width:14px;height:14px;"></i> Aplicar
        </button>
    </form>
    <p style="color:var(--admin-muted);font-size:.78rem;margin-top:10px;">
        ⚠️ Os agendamentos de tema (Natal, etc.) têm prioridade sobre o tema padrão quando ativos.
    </p>
</div>

<!-- Tabs dos temas -->
<div class="theme-tabs">
    <?php foreach ($themes as $t): ?>
    <button class="ttab <?= $activeTab === $t['slug'] ? 'active' : '' ?>" onclick="showThemeTab('<?= $t['slug'] ?>')">
        <?= sanitize($t['name']) ?>
        <?php if ($activeThemeSlug === $t['slug']): ?><span style="margin-left:4px;">✓</span><?php endif; ?>
    </button>
    <?php endforeach; ?>
    <button class="ttab <?= $activeTab === 'schedule' ? 'active' : '' ?>" onclick="showThemeTab('schedule')">
        📅 Agendamentos
    </button>
</div>

<!-- Painéis por tema -->
<?php foreach ($themes as $theme): ?>
<div id="panel-<?= $theme['slug'] ?>" class="theme-panel <?= $activeTab === $theme['slug'] ? 'active' : '' ?>">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;flex-wrap:wrap;">
        <h3 style="color:#fff;font-size:1rem;">Tema: <?= sanitize($theme['name']) ?></h3>
        <?php if ($activeThemeSlug === $theme['slug']): ?>
        <span class="active-badge">✓ Ativo agora</span>
        <?php endif; ?>
        <div style="margin-left:auto;display:flex;gap:8px;">
            <form method="POST" onsubmit="return confirm('Resetar todas as cores para o padrão?')">
                <input type="hidden" name="action" value="reset_theme">
                <input type="hidden" name="theme_id" value="<?= $theme['id'] ?>">
                <input type="hidden" name="theme_slug" value="<?= $theme['slug'] ?>">
                <input type="hidden" name="theme_tab" value="<?= $theme['slug'] ?>">
                <button type="submit" class="abtn abtn-ghost">
                    <i data-feather="rotate-ccw" style="width:13px;height:13px;"></i> Resetar padrão
                </button>
            </form>
        </div>
    </div>

    <?php
    $colorVars = array_filter($themeVars[$theme['id']], fn($v) => $v['var_group'] === 'colors');
    $typoVars  = array_filter($themeVars[$theme['id']], fn($v) => $v['var_group'] === 'typography');
    ?>

    <div class="acard" style="margin-bottom:16px;">
        <div class="acard-title"><i data-feather="droplet" style="width:14px;height:14px;"></i> Cores</div>
        <div class="vars-grid">
            <?php foreach ($colorVars as $var): ?>
            <div class="var-row">
                <div class="color-swatch" style="background:<?= htmlspecialchars($var['var_value']) ?>;"></div>
                <div style="flex:1;">
                    <div class="var-label"><?= sanitize($var['var_label'] ?? $var['var_name']) ?></div>
                    <div class="var-name"><?= sanitize($var['var_name']) ?></div>
                </div>
                <form method="POST" style="display:flex;align-items:center;gap:6px;">
                    <input type="hidden" name="action" value="update_var">
                    <input type="hidden" name="var_id" value="<?= $var['id'] ?>">
                    <input type="hidden" name="theme_tab" value="<?= $theme['slug'] ?>">
                    <input type="color" name="var_value" value="<?= htmlspecialchars($var['var_value']) ?>"
                           onchange="this.form.submit()"
                           style="width:36px;height:36px;border:none;background:none;cursor:pointer;border-radius:6px;">
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="acard">
        <div class="acard-title"><i data-feather="type" style="width:14px;height:14px;"></i> Tipografia</div>
        <?php foreach ($typoVars as $var): ?>
        <form method="POST" style="display:flex;align-items:center;gap:12px;margin-bottom:12px;">
            <input type="hidden" name="action" value="update_var">
            <input type="hidden" name="var_id" value="<?= $var['id'] ?>">
            <input type="hidden" name="theme_tab" value="<?= $theme['slug'] ?>">
            <div style="flex:1;">
                <div style="font-size:.78rem;color:var(--admin-muted);margin-bottom:4px;"><?= sanitize($var['var_label']) ?></div>
                <input type="text" name="var_value" value="<?= htmlspecialchars($var['var_value']) ?>"
                       style="width:100%;padding:8px 12px;border:1.5px solid var(--admin-border);border-radius:8px;font-family:'Lato',sans-serif;font-size:.85rem;color:var(--admin-text);background:rgba(255,255,255,.05);outline:none;">
            </div>
            <button type="submit" class="abtn abtn-ghost" style="padding:8px 12px;">
                <i data-feather="save" style="width:13px;height:13px;"></i>
            </button>
        </form>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>

<!-- Painel: Agendamentos -->
<div id="panel-schedule" class="theme-panel <?= $activeTab === 'schedule' ? 'active' : '' ?>">
    <div class="acard" style="margin-bottom:20px;">
        <div class="acard-title"><i data-feather="calendar" style="width:16px;height:16px;"></i> Novo Agendamento de Tema</div>
        <p style="color:var(--admin-muted);font-size:.82rem;margin-bottom:16px;">
            Configure um tema para ser ativado automaticamente em datas especiais (Natal, Dia dos Namorados, etc.)
        </p>
        <form method="POST" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr auto;gap:12px;align-items:flex-end;">
            <input type="hidden" name="action" value="add_schedule">
            <div class="afield" style="margin:0;">
                <label>Nome do evento</label>
                <input type="text" name="label" placeholder='ex: "Natal 2025"' required>
            </div>
            <div class="afield" style="margin:0;">
                <label>Tema</label>
                <select name="theme_id">
                    <?php foreach ($themes as $t): ?>
                    <option value="<?= $t['id'] ?>"><?= sanitize($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="afield" style="margin:0;">
                <label>Início</label>
                <input type="date" name="start_date" required>
            </div>
            <div class="afield" style="margin:0;">
                <label>Fim</label>
                <input type="date" name="end_date" required>
            </div>
            <button type="submit" class="abtn abtn-primary" style="margin-bottom:1px;">Agendar</button>
        </form>
    </div>

    <div class="acard">
        <div class="acard-title">📅 Agendamentos Configurados</div>
        <?php if (empty($schedules)): ?>
        <p style="color:var(--admin-muted);font-size:.85rem;">Nenhum agendamento ainda.</p>
        <?php else: ?>
        <?php foreach ($schedules as $s):
            $now = date('Y-m-d');
            $isActive = $s['start_date'] <= $now && $s['end_date'] >= $now;
        ?>
        <div class="schedule-row">
            <?php if ($isActive): ?><span class="active-badge">✓ Ativo agora</span><?php endif; ?>
            <div>
                <div style="font-weight:700;color:#fff;"><?= sanitize($s['label']) ?></div>
                <div style="font-size:.75rem;color:var(--admin-muted);">
                    Tema: <?= sanitize($s['theme_name']) ?> ·
                    <?= formatDate($s['start_date']) ?> até <?= formatDate($s['end_date']) ?>
                </div>
            </div>
            <div style="margin-left:auto;">
                <form method="POST" onsubmit="return confirm('Remover agendamento?')">
                    <input type="hidden" name="action" value="delete_schedule">
                    <input type="hidden" name="schedule_id" value="<?= $s['id'] ?>">
                    <button type="submit" class="abtn abtn-danger" style="padding:5px 10px;">
                        <i data-feather="trash-2" style="width:13px;height:13px;"></i>
                    </button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
feather.replace();
function showThemeTab(slug){
    document.querySelectorAll('.theme-panel').forEach(p=>p.classList.remove('active'));
    document.querySelectorAll('.ttab').forEach(t=>t.classList.remove('active'));
    document.getElementById('panel-'+slug).classList.add('active');
    event.target.classList.add('active');
}
</script>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
