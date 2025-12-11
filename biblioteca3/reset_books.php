<?php
require_once 'config.php';

// Verificar se é admin ou permitir reset em ambiente de desenvolvimento
$allow_reset = true; // Defina como false em produção

if (!$allow_reset) {
    die("Reset não permitido em produção!");
}

try {
    // Iniciar transação
    $pdo->beginTransaction();
    
    // Deletar todos os registros relacionados aos livros
    echo "<h2>🗑️ Limpando dados da biblioteca...</h2>";
    
    // 1. Limpar acessos
    $stmt = $pdo->prepare("DELETE FROM acessos");
    $stmt->execute();
    $count = $stmt->rowCount();
    echo "✅ Removidos $count registros de acessos<br>";
    
    // 2. Limpar favoritos
    $stmt = $pdo->prepare("DELETE FROM favoritos");
    $stmt->execute();
    $count = $stmt->rowCount();
    echo "✅ Removidos $count favoritos<br>";
    
    // 3. Limpar avaliações
    $stmt = $pdo->prepare("DELETE FROM avaliacoes");
    $stmt->execute();
    $count = $stmt->rowCount();
    echo "✅ Removidas $count avaliações<br>";
    
    // 4. Limpar livros
    $stmt = $pdo->prepare("DELETE FROM livros");
    $stmt->execute();
    $count = $stmt->rowCount();
    echo "✅ Removidos $count livros<br>";
    
    // 5. Reset dos auto_increment IDs
    $pdo->exec("ALTER TABLE livros AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE acessos AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE favoritos AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE avaliacoes AUTO_INCREMENT = 1");
    echo "✅ IDs resetados<br>";
    
    // Confirmar transação
    $pdo->commit();
    
    echo "<br><h3>🎉 Limpeza concluída com sucesso!</h3>";
    echo "<p>Todos os livros foram removidos do sistema.</p>";
    echo "<p><a href='index.php' class='btn btn-primary'>Ir para a Biblioteca</a></p>";
    echo "<p><strong>Nota:</strong> Os usuários foram mantidos intactos.</p>";
    
    // Limpar diretórios de upload (opcional)
    echo "<br><h4>🗂️ Limpeza de arquivos:</h4>";
    
    $directories = ['uploads/livros/', 'uploads/imagens/'];
    
    foreach ($directories as $dir) {
        if (is_dir($dir)) {
            $files = glob($dir . '*');
            $fileCount = 0;
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                    $fileCount++;
                }
            }
            echo "✅ Removidos $fileCount arquivo(s) de $dir<br>";
        }
    }
    
} catch (Exception $e) {
    // Reverter transação em caso de erro
    $pdo->rollBack();
    echo "❌ Erro: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Biblioteca</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #1abc9c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #16a085;
        }
        .btn-primary {
            background: #3498db;
        }
        .btn-primary:hover {
            background: #2980b9;
        }
    </style>
</head>
<body>
    <!-- O conteúdo PHP já foi executado acima -->
</body>
</html>