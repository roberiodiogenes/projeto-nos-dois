<?php
// ============================================================
// PROJETO NÓS DOIS — Configuração Principal
// ============================================================

// Ambiente: 'local' ou 'production'
define('APP_ENV', 'local');

// Configurações do banco de dados
if (APP_ENV === 'local') {
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'projeto_nos_dois');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_PORT', '3306');
} else {
    // Configurações de produção (HostGator)
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'SEU_BANCO_PRODUCAO');
    define('DB_USER', 'SEU_USUARIO_PRODUCAO');
    define('DB_PASS', 'SUA_SENHA_PRODUCAO');
    define('DB_PORT', '3306');
}

// URL base do site
define('BASE_URL', APP_ENV === 'local' ? 'http://localhost/projeto-nos-dois' : 'https://projetonosdois.com');
define('ASSETS_URL', BASE_URL . '/assets');
// __DIR__ é .../includes/ — subimos um nível para chegar na raiz do projeto
define('UPLOADS_PATH', dirname(__DIR__) . '/uploads/');
define('UPLOADS_URL', BASE_URL . '/uploads/');

// Chave de sessão e segurança
define('SESSION_NAME', 'nos_dois_session');
define('SECRET_KEY', 'TROQUE_ESTA_CHAVE_POR_UMA_SEGURA_32_CHARS');

// Configurações de e-mail
define('MAIL_FROM', 'noreply@projetonosdois.com');
define('MAIL_FROM_NAME', 'Projeto Nós Dois');

// Configurações de upload
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_AUDIO_TYPES', ['audio/mpeg', 'audio/wav', 'audio/ogg']);
define('ALLOWED_VIDEO_TYPES', ['video/mp4', 'video/webm']);

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// ============================================================
// CONEXÃO COM O BANCO DE DADOS (PDO)
// ============================================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            if (APP_ENV === 'local') {
                die('<div style="font-family:monospace;padding:20px;background:#fee;border:1px solid #f00;border-radius:8px;margin:20px;">
                    <strong>Erro de Conexão com BD:</strong><br>' . htmlspecialchars($e->getMessage()) . '</div>');
            } else {
                die('Serviço temporariamente indisponível. Tente novamente em instantes.');
            }
        }
    }
    return $pdo;
}

// ============================================================
// SESSÃO
// ============================================================
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 86400 * 30,
            'path' => '/',
            'secure' => APP_ENV === 'production',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// ============================================================
// FUNÇÕES AUXILIARES
// ============================================================
function getCurrentUser(): ?array {
    startSession();
    if (!isset($_SESSION['user_id'])) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT u.*, c.id as couple_db_id, c.relationship_start, c.couple_name
        FROM users u 
        LEFT JOIN couples c ON (c.user1_id = u.id OR c.user2_id = u.id) AND c.status = 'active'
        WHERE u.id = ? AND u.is_active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function getCurrentCouple(): ?array {
    $user = getCurrentUser();
    if (!$user || !$user['couple_db_id']) return null;
    $db = getDB();
    $stmt = $db->prepare("
        SELECT c.*, 
               u1.name as user1_name, u1.avatar as user1_avatar,
               u2.name as user2_name, u2.avatar as user2_avatar
        FROM couples c
        JOIN users u1 ON c.user1_id = u1.id
        JOIN users u2 ON c.user2_id = u2.id
        WHERE c.id = ? AND c.status = 'active'");
    $stmt->execute([$user['couple_db_id']]);
    return $stmt->fetch() ?: null;
}

function requireAuth(): void {
    startSession();
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/index.php?msg=login_required');
        exit;
    }
}

function requireCouple(): void {
    requireAuth();
    $couple = getCurrentCouple();
    if (!$couple) {
        header('Location: ' . BASE_URL . '/pages/connect-partner.php');
        exit;
    }
}

function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateToken(int $length = 32): string {
    return bin2hex(random_bytes($length));
}

function hashPassword(string $password): string {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

// ============================================================
// COMPRESSÃO E PROCESSAMENTO DE IMAGENS
// ============================================================

/**
 * Salva uma imagem com compressão e redimensionamento.
 * Sempre converte para JPEG para economia máxima de espaço.
 *
 * @param  string $tmpPath    Caminho temporário do upload ($_FILES[x]['tmp_name'])
 * @param  string $destPath   Caminho completo de destino (ex: /uploads/photos/foto.jpg)
 * @param  int    $maxWidth   Largura máxima em pixels (default 1200)
 * @param  int    $maxHeight  Altura máxima em pixels (default 1200)
 * @param  int    $quality    Qualidade JPEG 1-100 (default 80, gera ~80-150KB para fotos comuns)
 * @return bool
 */
function saveImageCompressed(
    string $tmpPath,
    string $destPath,
    int    $maxWidth  = 1200,
    int    $maxHeight = 1200,
    int    $quality   = 78
): bool {
    // Verificar se GD está disponível
    if (!extension_loaded('gd')) {
        // GD não disponível: salvar sem compressão como fallback
        return move_uploaded_file($tmpPath, $destPath);
    }

    // Obter informações da imagem original
    $info = @getimagesize($tmpPath);
    if (!$info) return false;

    [$origWidth, $origHeight, $type] = $info;

    // Criar recurso GD a partir do tipo
    $src = match($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmpPath),
        IMAGETYPE_PNG  => @imagecreatefrompng($tmpPath),
        IMAGETYPE_GIF  => @imagecreatefromgif($tmpPath),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmpPath) : false,
        default        => false,
    };

    if (!$src) return false;

    // Calcular novas dimensões mantendo proporção
    $ratio     = $origWidth / $origHeight;
    $newWidth  = $origWidth;
    $newHeight = $origHeight;

    if ($newWidth > $maxWidth) {
        $newWidth  = $maxWidth;
        $newHeight = (int)round($maxWidth / $ratio);
    }
    if ($newHeight > $maxHeight) {
        $newHeight = $maxHeight;
        $newWidth  = (int)round($maxHeight * $ratio);
    }

    // Criar imagem destino
    $dst = imagecreatetruecolor($newWidth, $newHeight);

    // Preservar transparência para PNG/GIF (antes do resize)
    if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_GIF) {
        imagepalettetotruecolor($dst);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
        imagefilledrectangle($dst, 0, 0, $newWidth, $newHeight, $transparent);
    }

    // Redimensionar com boa qualidade
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

    // Corrigir orientação EXIF (fotos de celular)
    if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($tmpPath);
        $orientation = $exif['Orientation'] ?? 1;
        $dst = match($orientation) {
            3 => imagerotate($dst, 180, 0),
            6 => imagerotate($dst, -90, 0),
            8 => imagerotate($dst, 90, 0),
            default => $dst,
        };
    }

    // Garantir que o diretório existe
    $dir = dirname($destPath);
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    // Salvar sempre como JPEG (melhor compressão para fotos)
    $result = imagejpeg($dst, $destPath, $quality);

    // Liberar memória
    imagedestroy($src);
    imagedestroy($dst);

    return $result;
}

/**
 * Retorna extensão sempre como .jpg (pois sempre salvamos em JPEG)
 */
function getImageSaveName(string $prefix, string $userId): string {
    return $prefix . '_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.jpg';
}

function getActiveTheme(): array {
    $db  = getDB();
    $now = date('Y-m-d');

    // 1. Agendamento de tema (maior prioridade — ex: Natal)
    $stmt = $db->prepare("
        SELECT t.slug, tv.var_name, tv.var_value
        FROM theme_schedule ts
        JOIN themes t  ON ts.theme_id = t.id
        JOIN theme_variables tv ON tv.theme_id = t.id
        WHERE ts.is_active = 1 AND ts.start_date <= ? AND ts.end_date >= ?
        LIMIT 1");
    $stmt->execute([$now, $now]);
    $scheduled = $stmt->fetchAll();

    if (!empty($scheduled)) {
        $vars = [];
        foreach ($scheduled as $row) {
            $vars[$row['var_name']] = $row['var_value'];
        }
        return ['slug' => $scheduled[0]['slug'], 'vars' => $vars];
    }

    // 2. Preferência individual do usuário logado
    $slug = null;
    if (isset($_SESSION['user_id'])) {
        $stmt = $db->prepare("SELECT preferred_theme FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $pref = $stmt->fetchColumn();
        if ($pref) $slug = $pref;
    }

    // 3. Fallback: tema global definido pelo admin
    if (!$slug) {
        $stmt = $db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'active_theme'");
        $stmt->execute();
        $slug = $stmt->fetchColumn() ?: 'classic';
    }

    // Buscar variáveis do tema escolhido
    $stmt = $db->prepare("
        SELECT tv.var_name, tv.var_value
        FROM theme_variables tv
        JOIN themes t ON tv.theme_id = t.id
        WHERE t.slug = ?");
    $stmt->execute([$slug]);
    $rows = $stmt->fetchAll();

    $vars = [];
    foreach ($rows as $row) {
        $vars[$row['var_name']] = $row['var_value'];
    }

    return ['slug' => $slug, 'vars' => $vars];
}

function getNavMenu(): array {
    startSession();
    $db = getDB();
    $isLoggedIn = isset($_SESSION['user_id']);
    
    $stmt = $db->prepare("
        SELECT * FROM nav_menu 
        WHERE is_active = 1 AND parent_id IS NULL
        AND (requires_auth = 0 OR requires_auth = ?)
        ORDER BY sort_order ASC");
    $stmt->execute([$isLoggedIn ? 1 : 0]);
    return $stmt->fetchAll();
}

function getSetting(string $key): ?string {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM site_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    return $stmt->fetchColumn() ?: null;
}

function formatDate(string $date, string $format = 'd/m/Y'): string {
    return date($format, strtotime($date));
}

function timeAgo(string $datetime): string {
    $time = time() - strtotime($datetime);
    if ($time < 60) return 'agora mesmo';
    if ($time < 3600) return floor($time/60) . ' min atrás';
    if ($time < 86400) return floor($time/3600) . 'h atrás';
    if ($time < 2592000) return floor($time/86400) . ' dias atrás';
    return formatDate($datetime);
}
