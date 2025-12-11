<?php
require_once '../config.php';

// Verificar login
requireLogin();

// Verificar se usuário está banido
function verificarBan($pdo, $usuario_id) {
    $stmt = $pdo->prepare("
        SELECT * FROM usuarios_banidos 
        WHERE usuario_id = ? AND 
        (tipo_ban = 'permanente' OR (tipo_ban = 'temporario' AND data_fim > NOW()))
    ");
    $stmt->execute([$usuario_id]);
    return $stmt->fetch();
}

$usuario_banido = verificarBan($pdo, $_SESSION['usuario_id']);

if ($usuario_banido) {
    $_SESSION['error'] = 'Você está banido e não pode fazer denúncias.';
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? '';
    $item_id = (int)($_POST['item_id'] ?? 0);
    $motivo = trim($_POST['motivo'] ?? '');
    $detalhes = trim($_POST['detalhes'] ?? '');
    
    $errors = [];
    
    // Validações
    if (!in_array($tipo, ['topico', 'mensagem'])) {
        $errors[] = 'Tipo de conteúdo inválido.';
    }
    
    if (!$item_id) {
        $errors[] = 'Item não identificado.';
    }
    
    if (empty($motivo)) {
        $errors[] = 'Motivo é obrigatório.';
    }
    
    // Verificar se o item existe
    if (!empty($errors) === false) {
        if ($tipo === 'topico') {
            $stmt = $pdo->prepare("SELECT id FROM forum_topicos WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("SELECT id FROM forum_mensagens WHERE id = ?");
        }
        $stmt->execute([$item_id]);
        
        if (!$stmt->fetch()) {
            $errors[] = 'Conteúdo não encontrado.';
        }
    }
    
    // Verificar se já denunciou este conteúdo
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            SELECT id FROM forum_denuncias 
            WHERE tipo = ? AND item_id = ? AND usuario_denunciante = ?
        ");
        $stmt->execute([$tipo, $item_id, $_SESSION['usuario_id']]);
        
        if ($stmt->fetch()) {
            $errors[] = 'Você já denunciou este conteúdo.';
        }
    }
    
    // Se não há erros, processar a denúncia
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO forum_denuncias (tipo, item_id, usuario_denunciante, motivo, detalhes) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$tipo, $item_id, $_SESSION['usuario_id'], $motivo, $detalhes]);
            
            $_SESSION['success'] = 'Denúncia enviada com sucesso. Nossa equipe analisará o conteúdo.';
            
            // Redirecionar baseado no tipo
            if ($tipo === 'topico') {
                // Buscar o tópico para redirecionar
                $stmt = $pdo->prepare("SELECT id FROM forum_topicos WHERE id = ?");
                $stmt->execute([$item_id]);
                if ($stmt->fetch()) {
                    header("Location: topico.php?id=$item_id");
                    exit;
                }
            }
            
            // Fallback para index
            header('Location: index.php');
            exit;
            
        } catch (Exception $e) {
            $errors[] = 'Erro ao processar denúncia. Tente novamente.';
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode(' ', $errors);
        header('Location: ' . $_SERVER['HTTP_REFERER'] ?? 'index.php');
        exit;
    }
} else {
    // Se não é POST, redirecionar
    header('Location: index.php');
    exit;
}
?>