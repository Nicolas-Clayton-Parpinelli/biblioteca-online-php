<?php
require_once 'config.php';

// Verificar se usuário está logado
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// ===== DEBUG INICIAL =====
error_log("=== INICIANDO UPLOAD DE LIVRO ===");
error_log("Usuário ID: " . $_SESSION['usuario_id']);
error_log("FILES recebidos: " . print_r($_FILES, true));
error_log("POST recebidos: " . print_r($_POST, true));

try {
    // Validar dados obrigatórios
    $titulo = sanitize($_POST['titulo'] ?? '');
    $autor = sanitize($_POST['autor'] ?? '');
    $categoria = sanitize($_POST['categoria'] ?? '');
    $ano = (int)($_POST['ano'] ?? date('Y'));
    $editora = sanitize($_POST['editora'] ?? '');
    $isbn = sanitize($_POST['isbn'] ?? '');
    $descricao = sanitize($_POST['descricao'] ?? '');
    
    $errors = [];
    
    // Validações
    if (empty($titulo)) $errors[] = 'Título é obrigatório.';
    if (empty($autor)) $errors[] = 'Autor é obrigatório.';
    if (empty($categoria)) $errors[] = 'Categoria é obrigatória.';
    if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Arquivo PDF é obrigatório.';
        error_log("ERRO PDF: " . ($_FILES['pdf']['error'] ?? 'Não enviado'));
    }
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode(' ', $errors);
        error_log("Erros de validação: " . implode(', ', $errors));
        header('Location: index.php');
        exit;
    }
    
    // ===== CRIAR DIRETÓRIOS =====
    $uploadDir = 'uploads/';
    $imgDir = $uploadDir . 'imagens/';
    $pdfDir = $uploadDir . 'livros/';
    
    // Criar diretórios com permissões corretas
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
        error_log("Criado diretório: $uploadDir");
    }
    if (!file_exists($imgDir)) {
        mkdir($imgDir, 0755, true);
        error_log("Criado diretório: $imgDir");
    }
    if (!file_exists($pdfDir)) {
        mkdir($pdfDir, 0755, true);
        error_log("Criado diretório: $pdfDir");
    }
    
    $caminhoImagem = '';
    $caminhoPDF = '';
    
    // ===== UPLOAD DA IMAGEM (OPCIONAL) =====
    if (isset($_FILES['capa']) && $_FILES['capa']['error'] === UPLOAD_ERR_OK) {
        try {
            error_log("Iniciando upload da imagem...");
            $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $caminhoImagem = uploadFile($_FILES['capa'], $imgDir, $allowedImageTypes);
            error_log("Imagem enviada: $caminhoImagem");
            
            // Verificar se arquivo foi criado
            if (!verificarArquivo($caminhoImagem)) {
                throw new RuntimeException("Arquivo de imagem não foi criado corretamente");
            }
            
        } catch (Exception $e) {
            error_log("Erro upload imagem: " . $e->getMessage());
            $errors[] = 'Erro no upload da imagem: ' . $e->getMessage();
        }
    } else {
        error_log("Nenhuma imagem enviada ou erro: " . ($_FILES['capa']['error'] ?? 'N/A'));
    }
    
    // ===== UPLOAD DO PDF (OBRIGATÓRIO) =====
    if (isset($_FILES['pdf']) && $_FILES['pdf']['error'] === UPLOAD_ERR_OK) {
        try {
            error_log("Iniciando upload do PDF...");
            error_log("Arquivo PDF: " . $_FILES['pdf']['name'] . " (" . $_FILES['pdf']['size'] . " bytes)");
            
            $allowedPdfTypes = ['application/pdf'];
            $caminhoPDF = uploadFile($_FILES['pdf'], $pdfDir, $allowedPdfTypes);
            error_log("PDF enviado: $caminhoPDF");
            
            // Verificar se arquivo foi criado
            if (!verificarArquivo($caminhoPDF)) {
                throw new RuntimeException("Arquivo PDF não foi criado corretamente");
            }
            
        } catch (Exception $e) {
            error_log("Erro upload PDF: " . $e->getMessage());
            $errors[] = 'Erro no upload do PDF: ' . $e->getMessage();
        }
    } else {
        error_log("ERRO: PDF não foi enviado corretamente");
        $errors[] = 'PDF é obrigatório e não foi enviado corretamente.';
    }
    
    // Verificar se houve erros nos uploads
    if (!empty($errors)) {
        $_SESSION['error'] = implode(' ', $errors);
        header('Location: index.php');
        exit;
    }
    
    // Verificar novamente se os arquivos existem antes de inserir no banco
    if (empty($caminhoPDF) || !file_exists($caminhoPDF)) {
        throw new RuntimeException("PDF não foi salvo corretamente");
    }
    
    // ===== INSERIR NO BANCO DE DADOS =====
    error_log("Inserindo no banco de dados...");
    
    $sql = "INSERT INTO livros (titulo, autor, categoria, ano, editora, isbn, descricao, imagem, pdf, usuario_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $pdo->prepare($sql);
    $resultado = $stmt->execute([
        $titulo,
        $autor, 
        $categoria,
        $ano,
        $editora,
        $isbn,
        $descricao,
        $caminhoImagem,
        $caminhoPDF,
        $_SESSION['usuario_id']
    ]);
    
    if (!$resultado) {
        throw new RuntimeException("Erro ao inserir no banco de dados");
    }
    
    $livro_id = $pdo->lastInsertId();
    error_log("Livro cadastrado com sucesso! ID: $livro_id");
    
    // ===== VERIFICAÇÃO FINAL =====
    // Verificar se o livro foi realmente inserido
    $stmt = $pdo->prepare("SELECT * FROM livros WHERE idliv = ?");
    $stmt->execute([$livro_id]);
    $livro_verificacao = $stmt->fetch();
    
    if (!$livro_verificacao) {
        throw new RuntimeException("Livro não foi encontrado no banco após inserção");
    }
    
    error_log("Verificação final OK: Livro existe no banco");
    error_log("=== UPLOAD CONCLUÍDO COM SUCESSO ===");
    
    // Redirecionar com sucesso
    $_SESSION['success'] = "Livro '$titulo' cadastrado com sucesso!";
    header('Location: index.php?status=success');
    exit;
    
} catch (Exception $e) {
    error_log("ERRO GERAL: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    // Limpar arquivos que possam ter sido criados
    if (!empty($caminhoImagem) && file_exists($caminhoImagem)) {
        unlink($caminhoImagem);
        error_log("Arquivo de imagem removido por erro: $caminhoImagem");
    }
    if (!empty($caminhoPDF) && file_exists($caminhoPDF)) {
        unlink($caminhoPDF);
        error_log("Arquivo PDF removido por erro: $caminhoPDF");
    }
    
    $_SESSION['error'] = 'Erro ao cadastrar livro: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}
?>