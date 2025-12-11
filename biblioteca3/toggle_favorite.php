<?php
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuário não logado']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$livro_id = filter_var($input['livro_id'] ?? 0, FILTER_VALIDATE_INT);

if (!$livro_id) {
    echo json_encode(['success' => false, 'message' => 'ID do livro inválido']);
    exit;
}

try {
    $action = toggleFavorite($livro_id);
    
    if ($action) {
        echo json_encode([
            'success' => true,
            'action' => $action,
            'message' => $action === 'added' ? 'Livro adicionado aos favoritos!' : 'Livro removido dos favoritos!'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao processar favorito']);
    }
    
} catch (Exception $e) {
    error_log("Erro toggle favorite: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Erro interno do servidor']);
}
?>