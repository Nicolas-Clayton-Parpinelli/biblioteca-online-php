<?php
require_once 'config.php';

try {
    // Criar diretórios de upload se não existirem
    $dirs = ['uploads', 'uploads/imagens', 'uploads/livros'];
    foreach ($dirs as $dir) {
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
            echo "Diretório $dir criado<br>";
        } else {
            echo "Diretório $dir já existe<br>";
        }
    }
    
    // Verificar se existem usuários
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios");
    $stmt->execute();
    $user_count = $stmt->fetchColumn();
    
    echo "Total de usuários no sistema: $user_count<br>";
    
    // Verificar se existem livros
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM livros");
    $stmt->execute();
    $book_count = $stmt->fetchColumn();
    
    echo "Total de livros no sistema: $book_count<br>";
    
    echo "<br><h3>Sistema configurado!</h3>";
    echo "<p>Os diretórios necessários foram criados.</p>";
    echo "<p><a href='index.php'>Ir para a Biblioteca</a></p>";
    echo "<p><a href='auth/login.php'>Fazer Login</a></p>";
    
    if ($user_count == 0) {
        echo "<br><p><em>Nenhum usuário encontrado. Será necessário registrar-se primeiro.</em></p>";
    }
    
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
?>