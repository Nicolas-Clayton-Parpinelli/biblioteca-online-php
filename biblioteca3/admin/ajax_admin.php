<?php
require_once '../config.php';


if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acesso negado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'toggle_book':
            $book_id = (int)($_POST['book_id'] ?? 0);
            $status = $_POST['status'] === 'true' ? 1 : 0;
            
            if (!$book_id) {
                throw new Exception('ID do livro inválido');
            }
            
            $stmt = $pdo->prepare("UPDATE livros SET ativo = ? WHERE idliv = ?");
            $stmt->execute([$status, $book_id]);
            
            if ($stmt->rowCount() > 0) {
                $action_text = $status ? 'ativado' : 'desativado';
                logError("Admin {$_SESSION['usuario_nome']} {$action_text} o livro ID: $book_id");
                
                echo json_encode([
                    'success' => true, 
                    'message' => "Livro $action_text com sucesso"
                ]);
            } else {
                throw new Exception('Livro não encontrado');
            }
            break;
            
        case 'toggle_user':
            $user_id = (int)($_POST['user_id'] ?? 0);
            $status = $_POST['status'] === 'true' ? 1 : 0;
            
            if (!$user_id) {
                throw new Exception('ID do usuário inválido');
            }
            
            
            if ($user_id == $_SESSION['usuario_id']) {
                throw new Exception('Você não pode desativar sua própria conta');
            }
            
            
            if (!$status) {
                $stmt = $pdo->prepare("SELECT tipo_usuario FROM usuarios WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
                
                if ($user && $user['tipo_usuario'] === 'admin') {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'admin' AND ativo = 1 AND id != ?");
                    $stmt->execute([$user_id]);
                    $admin_count = $stmt->fetchColumn();
                    
                    if ($admin_count == 0) {
                        throw new Exception('Não é possível desativar o último administrador');
                    }
                }
            }
            
            $stmt = $pdo->prepare("UPDATE usuarios SET ativo = ? WHERE id = ?");
            $stmt->execute([$status, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                $action_text = $status ? 'ativado' : 'desativado';
                logError("Admin {$_SESSION['usuario_nome']} {$action_text} o usuário ID: $user_id");
                
                echo json_encode([
                    'success' => true, 
                    'message' => "Usuário $action_text com sucesso"
                ]);
            } else {
                throw new Exception('Usuário não encontrado');
            }
            break;
            
        case 'delete_book':
            $book_id = (int)($_POST['book_id'] ?? 0);
            
            if (!$book_id) {
                throw new Exception('ID do livro inválido');
            }
            
            
            $stmt = $pdo->prepare("SELECT titulo, imagem, pdf FROM livros WHERE idliv = ?");
            $stmt->execute([$book_id]);
            $livro = $stmt->fetch();
            
            if (!$livro) {
                throw new Exception('Livro não encontrado');
            }
            
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("DELETE FROM acessos WHERE livro_id = ?");
            $stmt->execute([$book_id]);
            
            $stmt = $pdo->prepare("DELETE FROM favoritos WHERE livro_id = ?");
            $stmt->execute([$book_id]);
            
            $stmt = $pdo->prepare("DELETE FROM avaliacoes WHERE livro_id = ?");
            $stmt->execute([$book_id]);
            
            $stmt = $pdo->prepare("DELETE FROM livros WHERE idliv = ?");
            $stmt->execute([$book_id]);
            
            $pdo->commit();
            
            
            if ($livro['imagem'] && file_exists('../' . $livro['imagem'])) {
                unlink('../' . $livro['imagem']);
            }
            if ($livro['pdf'] && file_exists('../' . $livro['pdf'])) {
                unlink('../' . $livro['pdf']);
            }
            
            logError("Admin {$_SESSION['usuario_nome']} deletou o livro: {$livro['titulo']} (ID: $book_id)");
            
            echo json_encode([
                'success' => true, 
                'message' => 'Livro deletado com sucesso'
            ]);
            break;
            
        case 'get_stats':
            
            $stats = [];
            
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM livros WHERE ativo = 1");
            $stmt->execute();
            $stats['books'] = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE ativo = 1");
            $stmt->execute();
            $stats['users'] = $stmt->fetchColumn();
            
            $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM acessos 
                WHERE tipo_acesso = 'download' 
                AND DATE(data_acesso) = CURDATE()
            ");
            $stmt->execute();
            $stats['downloads_today'] = $stmt->fetchColumn();
             
            
             $stmt = $pdo->prepare("
                SELECT COUNT(*) FROM acessos 
                WHERE tipo_acesso = 'visualizacao' 
                AND DATE(data_acesso) = CURDATE()
            ");
            $stmt->execute();
            $stats['views_today'] = $stmt->fetchColumn();
            
             $stmt = $pdo->prepare("
                SELECT 
                    HOUR(data_acesso) as hora,
                    COUNT(*) as total
                FROM acessos 
                WHERE data_acesso >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                GROUP BY HOUR(data_acesso)
                ORDER BY hora
            ");
            $stmt->execute();
            $stats['activity_by_hour'] = $stmt->fetchAll();
            
            echo json_encode(['success' => true, 'data' => $stats]);
            break;
            
        case 'cleanup_system':
             
            if (ENVIRONMENT !== 'development') {
                throw new Exception('Operação não permitida em produção');
            }
            
            $pdo->beginTransaction();
            
             $stmt = $pdo->prepare("
                DELETE FROM acessos 
                WHERE data_acesso < DATE_SUB(NOW(), INTERVAL 6 MONTH)
            ");
            $stmt->execute();
            $deleted_access = $stmt->rowCount();
            
            
            
            $pdo->commit();
            
            logError("Admin {$_SESSION['usuario_nome']} executou limpeza do sistema. $deleted_access acessos removidos.");
            
            echo json_encode([
                'success' => true, 
                'message' => "Sistema limpo. $deleted_access registros antigos removidos."
            ]);
            break;
            
        case 'export_data':
            
            $export_type = $_POST['type'] ?? 'books';
            
            switch ($export_type) {
                case 'books':
                    $stmt = $pdo->prepare("
                        SELECT 
                            l.idliv,
                            l.titulo,
                            l.autor,
                            l.categoria,
                            l.ano,
                            l.editora,
                            l.isbn,
                            l.downloads,
                            l.visualizacoes,
                            l.data_cadastro,
                            u.nome as cadastrado_por
                        FROM livros l
                        JOIN usuarios u ON l.usuario_id = u.id
                        WHERE l.ativo = 1
                        ORDER BY l.data_cadastro DESC
                    ");
                    break;
                    
                case 'users':
                    $stmt = $pdo->prepare("
                        SELECT 
                            id,
                            nome,
                            email,
                            tipo_usuario,
                            data_cadastro,
                            ultimo_login
                        FROM usuarios
                        WHERE ativo = 1
                        ORDER BY data_cadastro DESC
                    ");
                    break;
                    
                case 'activity':
                    $stmt = $pdo->prepare("
                        SELECT 
                            a.data_acesso,
                            u.nome as usuario_nome,
                            l.titulo as livro_titulo,
                            a.tipo_acesso
                        FROM acessos a
                        JOIN usuarios u ON a.usuario_id = u.id
                        JOIN livros l ON a.livro_id = l.idliv
                        WHERE a.data_acesso >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                        ORDER BY a.data_acesso DESC
                    ");
                    break;
                    
                default:
                    throw new Exception('Tipo de export inválido');
            }
            
            $stmt->execute();
            $data = $stmt->fetchAll();
            
            
            $csv_content = '';
            if (!empty($data)) {
                
                $headers = array_keys($data[0]);
                $csv_content .= implode(',', $headers) . "\n";
                
                
                foreach ($data as $row) {
                    $csv_content .= implode(',', array_map(function($field) {
                        return '"' . str_replace('"', '""', $field) . '"';
                    }, $row)) . "\n";
                }
            }
            
            echo json_encode([
                'success' => true, 
                'data' => base64_encode($csv_content),
                'filename' => $export_type . '_' . date('Y-m-d') . '.csv'
            ]);
            break;
            
        default:
            throw new Exception('Ação não reconhecida');
    }
    
} catch (Exception $e) {
    
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    logError("Erro no painel admin: " . $e->getMessage(), [
        'action' => $action,
        'user_id' => $_SESSION['usuario_id'],
        'post_data' => $_POST
    ]);
    
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}
?>