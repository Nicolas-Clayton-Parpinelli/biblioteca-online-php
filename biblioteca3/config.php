<?php
session_start();

// Configurações do banco de dados
$host = 'localhost';
$dbname = 'projeto';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    die("Erro de conexão: " . $e->getMessage());
}

// Função para verificar se usuário está logado
function isLoggedIn() {
    return isset($_SESSION['usuario_id']);
}

// Função para verificar se usuário é admin
function isAdmin() {
    return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin';
}

// Função para requerer login
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../auth/login.php');
        exit();
    }
}

// Função para requerer admin
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ../index.php');
        exit();
    }
}

// Função para sanitizar dados
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Função para validar email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Função para validar senha forte
function isStrongPassword($password) {
    return strlen($password) >= 6 && preg_match('/[A-Za-z]/', $password) && preg_match('/[0-9]/', $password);
}

// Função para obter a foto do usuário (com fallback para foto padrão)
function getUserPhoto($foto_perfil = null) {
    $foto_padrao = 'uploads/profiles/fotopadrao.jpg';
    
    // Se não tem foto ou a foto não existe, usa a padrão
    if (empty($foto_perfil) || !file_exists(__DIR__ . '/' . $foto_perfil)) {
        return $foto_padrao;
    }
    
    return $foto_perfil;
}

// Função para verificar e criar foto padrão se não existir
function ensureDefaultPhotoExists() {
    $foto_padrao_path = __DIR__ . '/uploads/profiles/fotopadrao.jpg';
    $upload_dir = dirname($foto_padrao_path);
    
    // Criar diretório se não existir
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Se a foto padrão não existe, criar uma
    if (!file_exists($foto_padrao_path)) {
        createDefaultAvatar($foto_padrao_path);
    }
}

// Função para criar um avatar padrão
function createDefaultAvatar($filepath) {
    // Verificar se a extensão GD está disponível
    if (!extension_loaded('gd')) {
        // Tentar baixar um placeholder
        $placeholder_content = @file_get_contents('https://via.placeholder.com/300x300/667eea/ffffff?text=USER');
        if ($placeholder_content) {
            file_put_contents($filepath, $placeholder_content);
            return true;
        }
        return false;
    }
    
    // Criar uma imagem 300x300 com GD
    $image = imagecreatetruecolor(300, 300);
    
    // Cores
    $bg_color = imagecolorallocate($image, 102, 126, 234); // #667eea
    $circle_color = imagecolorallocate($image, 255, 255, 255); // branco
    
    // Preencher fundo
    imagefill($image, 0, 0, $bg_color);
    
    // Desenhar círculo para a cabeça (avatar)
    $center_x = 150;
    $center_y = 110;
    $radius = 50;
    imagefilledellipse($image, $center_x, $center_y, $radius * 2, $radius * 2, $circle_color);
    
    // Desenhar corpo simplificado
    $body_width = 100;
    $body_height = 70;
    $body_x = $center_x - ($body_width / 2);
    $body_y = 190;
    
    // Criar arco para simular ombros
    imagefilledellipse($image, $center_x, $body_y, $body_width * 1.5, $body_height * 1.2, $circle_color);
    
    // Salvar como JPEG
    imagejpeg($image, $filepath, 85);
    imagedestroy($image);
    return true;
}

// Função para atualizar usuários sem foto para foto padrão
function updateUsersWithDefaultPhoto() {
    global $pdo;
    
    try {
        // Verificar se há usuários sem foto padrão
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM usuarios 
            WHERE foto_perfil IS NULL 
               OR foto_perfil = '' 
               OR foto_perfil = 'https://via.placeholder.com/40'
               OR foto_perfil LIKE '%placeholder%'
        ");
        $stmt->execute();
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            // Atualizar usuários sem foto
            $stmt = $pdo->prepare("
                UPDATE usuarios 
                SET foto_perfil = 'uploads/profiles/fotopadrao.jpg' 
                WHERE foto_perfil IS NULL 
                   OR foto_perfil = '' 
                   OR foto_perfil = 'https://via.placeholder.com/40'
                   OR foto_perfil LIKE '%placeholder%'
            ");
            $stmt->execute();
            
            return $stmt->rowCount();
        }
        
        return 0;
    } catch (Exception $e) {
        error_log("Erro ao atualizar fotos padrão: " . $e->getMessage());
        return 0;
    }
}

// Função para inicialização automática do sistema
function initializePhotoSystem() {
    // Criar foto padrão se não existir
    ensureDefaultPhotoExists();
    
    // Atualizar usuários sem foto
    updateUsersWithDefaultPhoto();
}

// Chamar inicialização automática
initializePhotoSystem();

// Função para criar usuário com foto padrão
function createUserWithDefaultPhoto($nome, $email, $senha, $tipo_usuario = 'usuario') {
    global $pdo;
    
    $foto_padrao = 'uploads/profiles/fotopadrao.jpg';
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nome, email, senha, tipo_usuario, foto_perfil, data_cadastro) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $result = $stmt->execute([$nome, $email, $senha_hash, $tipo_usuario, $foto_padrao]);
        
        if ($result) {
            return $pdo->lastInsertId();
        }
        
        return false;
    } catch (PDOException $e) {
        error_log("Erro ao criar usuário: " . $e->getMessage());
        return false;
    }
}

// Função para formatar data brasileira
function formatDateBR($date) {
    return date('d/m/Y H:i', strtotime($date));
}

// Função para gerar token seguro
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Função para validar arquivo de imagem
function isValidImageFile($file) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (!in_array($file['type'], $allowed_types)) {
        return false;
    }
    
    if ($file['size'] > $max_size) {
        return false;
    }
    
    return true;
}

// Função para validar arquivo PDF
function isValidPDFFile($file) {
    $max_size = 50 * 1024 * 1024; // 50MB
    
    if ($file['type'] !== 'application/pdf') {
        return false;
    }
    
    if ($file['size'] > $max_size) {
        return false;
    }
    
    return true;
}

// Função para registrar acesso (download ou visualização)
function registerAccess($livro_id, $tipo_acesso = 'visualizacao') {
    global $pdo;
    
    if (!isLoggedIn()) {
        return false;
    }
    
    try {
        // Registrar acesso
        $stmt = $pdo->prepare("
            INSERT INTO acessos (usuario_id, livro_id, tipo_acesso, data_acesso) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$_SESSION['usuario_id'], $livro_id, $tipo_acesso]);
        
        // Atualizar contador no livro
        $campo = ($tipo_acesso === 'download') ? 'downloads' : 'visualizacoes';
        $stmt = $pdo->prepare("UPDATE livros SET $campo = $campo + 1 WHERE idliv = ?");
        $stmt->execute([$livro_id]);
        
        return true;
    } catch (Exception $e) {
        error_log("Erro ao registrar acesso: " . $e->getMessage());
        return false;
    }
}

// Função para verificar se usuário favoritou livro
function isFavorite($livro_id) {
    global $pdo;
    
    if (!isLoggedIn()) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT id FROM favoritos WHERE usuario_id = ? AND livro_id = ?");
        $stmt->execute([$_SESSION['usuario_id'], $livro_id]);
        return $stmt->fetch() !== false;
    } catch (Exception $e) {
        return false;
    }
}

// Função para toggle favorito
function toggleFavorite($livro_id) {
    global $pdo;
    
    if (!isLoggedIn()) {
        return false;
    }
    
    try {
        if (isFavorite($livro_id)) {
            // Remover dos favoritos
            $stmt = $pdo->prepare("DELETE FROM favoritos WHERE usuario_id = ? AND livro_id = ?");
            $stmt->execute([$_SESSION['usuario_id'], $livro_id]);
            return 'removed';
        } else {
            // Adicionar aos favoritos
            $stmt = $pdo->prepare("INSERT INTO favoritos (usuario_id, livro_id, data_favorito) VALUES (?, ?, NOW())");
            $stmt->execute([$_SESSION['usuario_id'], $livro_id]);
            return 'added';
        }
    } catch (Exception $e) {
        error_log("Erro ao toggle favorito: " . $e->getMessage());
        return false;
    }
}

// Configurações globais
define('SITE_NAME', 'Biblioteca Online');
define('SITE_URL', 'http://localhost/biblioteca');
define('UPLOAD_PATH', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 50MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_PDF_TYPE', 'application/pdf');

// Headers de segurança
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

// Timezone
date_default_timezone_set('America/Sao_Paulo');

/**
 * Função para fazer upload de arquivos com validações de segurança
 * 
 * @param array $file Array do $_FILES
 * @param string $uploadDir Diretório de destino
 * @param array $allowedTypes Tipos MIME permitidos
 * @param int $maxSize Tamanho máximo em bytes (padrão: 50MB)
 * @return string Caminho do arquivo salvo
 * @throws Exception Em caso de erro
 */
function uploadFile($file, $uploadDir, $allowedTypes = [], $maxSize = 52428800) {
    // Verificar se houve erro no upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE => 'Arquivo muito grande (excede upload_max_filesize)',
            UPLOAD_ERR_FORM_SIZE => 'Arquivo muito grande (excede MAX_FILE_SIZE)',
            UPLOAD_ERR_PARTIAL => 'Upload incompleto',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo enviado',
            UPLOAD_ERR_NO_TMP_DIR => 'Diretório temporário não encontrado',
            UPLOAD_ERR_CANT_WRITE => 'Falha ao escrever arquivo no disco',
            UPLOAD_ERR_EXTENSION => 'Upload bloqueado por extensão'
        ];
        
        $message = $errorMessages[$file['error']] ?? 'Erro desconhecido no upload';
        throw new Exception($message);
    }
    
    // Verificar se é um upload válido
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new Exception('Arquivo não foi enviado via upload HTTP');
    }
    
    // Verificar tamanho
    if ($file['size'] > $maxSize) {
        $maxSizeMB = round($maxSize / 1024 / 1024, 2);
        throw new Exception("Arquivo muito grande. Máximo permitido: {$maxSizeMB}MB");
    }
    
    // Verificar tipo MIME se especificado
    if (!empty($allowedTypes)) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if (!in_array($mimeType, $allowedTypes)) {
            throw new Exception('Tipo de arquivo não permitido. Tipos aceitos: ' . implode(', ', $allowedTypes));
        }
        
        // Verificação adicional para PDFs
        if (in_array('application/pdf', $allowedTypes) && $mimeType === 'application/pdf') {
            if (!isPDF($file['tmp_name'])) {
                throw new Exception('Arquivo não é um PDF válido');
            }
        }
    }
    
    // Gerar nome único para o arquivo
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = uniqid('file_') . '_' . time() . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    
    // Verificar se o diretório existe e tem permissões
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception('Não foi possível criar o diretório de upload');
        }
    }
    
    if (!is_writable($uploadDir)) {
        throw new Exception('Diretório de upload não tem permissão de escrita');
    }
    
    // Mover arquivo do diretório temporário para o destino
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        throw new Exception('Falha ao mover arquivo para o destino');
    }
    
    // Verificar se o arquivo foi realmente criado
    if (!file_exists($filePath)) {
        throw new Exception('Arquivo não foi criado no destino');
    }
    
    // Log de sucesso
    error_log("Arquivo enviado com sucesso: $filePath (" . formatFileSize($file['size']) . ")");
    
    return $filePath;
}

/**
 * Verificar se um arquivo existe e tem conteúdo
 * 
 * @param string $filePath Caminho do arquivo
 * @return bool
 */
function verificarArquivo($filePath) {
    if (empty($filePath)) {
        return false;
    }
    
    if (!file_exists($filePath)) {
        error_log("Arquivo não existe: $filePath");
        return false;
    }
    
    if (filesize($filePath) === 0) {
        error_log("Arquivo está vazio: $filePath");
        return false;
    }
    
    return true;
}

/**
 * Verificar se um arquivo é um PDF válido
 * 
 * @param string $filePath Caminho do arquivo
 * @return bool
 */
function isPDF($filePath) {
    // Verificar se o arquivo existe
    if (!file_exists($filePath)) {
        return false;
    }
    
    // Ler os primeiros bytes para verificar a assinatura PDF
    $handle = fopen($filePath, 'rb');
    if (!$handle) {
        return false;
    }
    
    $header = fread($handle, 8);
    fclose($handle);
    
    // PDF deve começar com %PDF-
    return strpos($header, '%PDF-') === 0;
}

/**
 * Formatar tamanho de arquivo
 * 
 * @param int $size Tamanho em bytes
 * @return string
 */
function formatFileSize($size) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $unitIndex = 0;
    
    while ($size >= 1024 && $unitIndex < count($units) - 1) {
        $size /= 1024;
        $unitIndex++;
    }
    
    return round($size, 2) . ' ' . $units[$unitIndex];
}

/**
 * Validar extensão de arquivo
 * 
 * @param string $filename Nome do arquivo
 * @param array $allowedExtensions Extensões permitidas
 * @return bool
 */
function isAllowedExtension($filename, $allowedExtensions) {
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($extension, $allowedExtensions);
}

/**
 * Limpar nome de arquivo para ser seguro
 * 
 * @param string $filename Nome original
 * @return string Nome limpo
 */
function sanitizeFilename($filename) {
    // Remover caracteres especiais e espaços
    $filename = preg_replace('/[^A-Za-z0-9\-_\.]/', '_', $filename);
    
    // Remover múltiplos underscores
    $filename = preg_replace('/_+/', '_', $filename);
    
    // Remover underscore do início e fim
    $filename = trim($filename, '_');
    
    return $filename;
}

/**
 * Verificar se o diretório tem as permissões necessárias
 * 
 * @param string $directory Caminho do diretório
 * @return bool
 */
function checkDirectoryPermissions($directory) {
    if (!is_dir($directory)) {
        return false;
    }
    
    return is_readable($directory) && is_writable($directory);
}

/**
 * Criar diretório com permissões corretas se não existir
 * 
 * @param string $directory Caminho do diretório
 * @return bool
 */
function ensureDirectory($directory) {
    if (is_dir($directory)) {
        return checkDirectoryPermissions($directory);
    }
    
    if (mkdir($directory, 0755, true)) {
        return checkDirectoryPermissions($directory);
    }
    
    return false;
}

/**
 * Obter informações detalhadas de um arquivo
 * 
 * @param string $filePath Caminho do arquivo
 * @return array|false
 */
function getFileInfo($filePath) {
    if (!file_exists($filePath)) {
        return false;
    }
    
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $filePath);
    finfo_close($finfo);
    
    return [
        'size' => filesize($filePath),
        'size_formatted' => formatFileSize(filesize($filePath)),
        'mime_type' => $mimeType,
        'extension' => strtolower(pathinfo($filePath, PATHINFO_EXTENSION)),
        'basename' => basename($filePath),
        'created' => filemtime($filePath),
        'created_formatted' => date('Y-m-d H:i:s', filemtime($filePath))
    ];
}

/**
 * Validar imagem e redimensionar se necessário
 * 
 * @param string $imagePath Caminho da imagem
 * @param int $maxWidth Largura máxima
 * @param int $maxHeight Altura máxima
 * @param int $quality Qualidade JPEG (1-100)
 * @return bool
 */
function resizeImageIfNeeded($imagePath, $maxWidth = 800, $maxHeight = 600, $quality = 85) {
    if (!file_exists($imagePath)) {
        return false;
    }
    
    // Verificar se é uma imagem
    $imageInfo = getimagesize($imagePath);
    if (!$imageInfo) {
        return false;
    }
    
    [$currentWidth, $currentHeight, $imageType] = $imageInfo;
    
    // Se a imagem já está no tamanho correto, não fazer nada
    if ($currentWidth <= $maxWidth && $currentHeight <= $maxHeight) {
        return true;
    }
    
    // Calcular novas dimensões mantendo proporção
    $ratio = min($maxWidth / $currentWidth, $maxHeight / $currentHeight);
    $newWidth = intval($currentWidth * $ratio);
    $newHeight = intval($currentHeight * $ratio);
    
    // Criar imagem baseada no tipo
    switch ($imageType) {
        case IMAGETYPE_JPEG:
            $sourceImage = imagecreatefromjpeg($imagePath);
            break;
        case IMAGETYPE_PNG:
            $sourceImage = imagecreatefrompng($imagePath);
            break;
        case IMAGETYPE_GIF:
            $sourceImage = imagecreatefromgif($imagePath);
            break;
        default:
            return false;
    }
    
    if (!$sourceImage) {
        return false;
    }
    
    // Criar nova imagem redimensionada
    $newImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preservar transparência para PNG e GIF
    if ($imageType == IMAGETYPE_PNG || $imageType == IMAGETYPE_GIF) {
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
    }
    
    // Redimensionar
    imagecopyresampled($newImage, $sourceImage, 0, 0, 0, 0, $newWidth, $newHeight, $currentWidth, $currentHeight);
    
    // Salvar baseado no tipo original
    $result = false;
    switch ($imageType) {
        case IMAGETYPE_JPEG:
            $result = imagejpeg($newImage, $imagePath, $quality);
            break;
        case IMAGETYPE_PNG:
            $result = imagepng($newImage, $imagePath);
            break;
        case IMAGETYPE_GIF:
            $result = imagegif($newImage, $imagePath);
            break;
    }
    
    // Limpar memória
    imagedestroy($sourceImage);
    imagedestroy($newImage);
    
    return $result;
}

/**
 * Registrar acesso de usuário a um livro
 * 
 * @param PDO $pdo Conexão com banco
 * @param int $usuario_id ID do usuário
 * @param int $livro_id ID do livro
 * @param string $tipo_acesso Tipo: 'visualizacao' ou 'download'
 * @return bool
 */
function registrarAcesso($pdo, $usuario_id, $livro_id, $tipo_acesso = 'visualizacao') {
    try {
        // Verificar se já existe um acesso recente (últimos 5 minutos)
        $stmt = $pdo->prepare("
            SELECT id FROM acessos 
            WHERE usuario_id = ? AND livro_id = ? AND tipo_acesso = ? 
            AND data_acesso > DATE_SUB(NOW(), INTERVAL 5 MINUTE)
        ");
        $stmt->execute([$usuario_id, $livro_id, $tipo_acesso]);
        
        // Se já existe acesso recente, não registrar novamente
        if ($stmt->fetch()) {
            return true;
        }
        
        // Registrar novo acesso
        $stmt = $pdo->prepare("
            INSERT INTO acessos (usuario_id, livro_id, tipo_acesso, data_acesso) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$usuario_id, $livro_id, $tipo_acesso]);
        
        return true;
        
    } catch (Exception $e) {
        error_log("Erro ao registrar acesso: " . $e->getMessage());
        return false;
    }
}

?>