<?php
// api/upload.php — Handler centralizado de uploads
require_once __DIR__ . '/../includes/config.php';
requireCouple();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$type = $_POST['type'] ?? ''; // 'photo', 'avatar', 'capsule_media'
$coupleId = getCurrentCouple()['id'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if (!$coupleId || !$userId) {
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errorCodes = [
        UPLOAD_ERR_INI_SIZE   => 'Arquivo muito grande (limite do servidor)',
        UPLOAD_ERR_FORM_SIZE  => 'Arquivo muito grande (limite do formulário)',
        UPLOAD_ERR_PARTIAL    => 'Upload incompleto',
        UPLOAD_ERR_NO_FILE    => 'Nenhum arquivo enviado',
        UPLOAD_ERR_NO_TMP_DIR => 'Pasta temporária não encontrada',
        UPLOAD_ERR_CANT_WRITE => 'Erro ao salvar arquivo',
    ];
    $code = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
    echo json_encode(['success' => false, 'error' => $errorCodes[$code] ?? 'Erro desconhecido']);
    exit;
}

$file = $_FILES['file'];

// Verificar tamanho
if ($file['size'] > MAX_FILE_SIZE) {
    echo json_encode(['success' => false, 'error' => 'Arquivo muito grande. Máximo: ' . (MAX_FILE_SIZE / 1048576) . 'MB']);
    exit;
}

// Definir tipo e pasta
$isImage = in_array($file['type'], ALLOWED_IMAGE_TYPES);
$isAudio = in_array($file['type'], ALLOWED_AUDIO_TYPES);
$isVideo = in_array($file['type'], ALLOWED_VIDEO_TYPES);

if (!$isImage && !$isAudio && !$isVideo) {
    echo json_encode(['success' => false, 'error' => 'Tipo de arquivo não permitido: ' . $file['type']]);
    exit;
}

$subdir = match(true) {
    $type === 'avatar'        => 'avatars',
    $type === 'capsule_media' && $isAudio => 'capsule/audio',
    $type === 'capsule_media' && $isVideo => 'capsule/video',
    $type === 'capsule_media' => 'capsule/photos',
    default                   => 'photos',
};

$uploadDir = UPLOADS_PATH . $subdir . '/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$filename = $type . '_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$fullPath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
    echo json_encode(['success' => false, 'error' => 'Erro ao salvar o arquivo no servidor']);
    exit;
}

// Para imagens: reprocessar com compressão
if ($isImage) {
    $compressed = dirname($fullPath) . '/' . getImageSaveName(pathinfo($fullPath, PATHINFO_FILENAME), $userId);
    if (saveImageCompressed($fullPath, $compressed, 1200, 1200, 78)) {
        @unlink($fullPath); // remove o original não comprimido
        $fullPath = $compressed;
        $filename = basename($compressed);
        $publicUrl = UPLOADS_URL . $subdir . '/' . $filename;
    }
}

// Retornar URL pública
$publicUrl = UPLOADS_URL . $subdir . '/' . $filename;

echo json_encode([
    'success'  => true,
    'filename' => $filename,
    'url'      => $publicUrl,
    'type'     => $isImage ? 'image' : ($isAudio ? 'audio' : 'video'),
]);
