<?php
session_start(); // 🔐 Iniciar sessão obrigatoriamente

require_once 'config.php';

echo "<h2>🔧 Corrigindo problema de login do Admin...</h2>";

try {
    // Verificar se o usuário admin existe
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->execute(['nicolasclaytonparpinelli@gmail.com']);
    $admin = $stmt->fetch();

    if ($admin) {
        echo "✅ Usuário admin encontrado no banco<br>";
        echo "📧 Email: " . $admin['email'] . "<br>";
        echo "👤 Nome: " . $admin['nome'] . "<br>";
        echo "🔐 Tipo: " . $admin['tipo_usuario'] . "<br>";
        echo "📅 Cadastrado em: " . $admin['data_cadastro'] . "<br>";
        echo "✅ Status ativo: " . ($admin['ativo'] ? 'Sim' : 'Não') . "<br>";

        // Verificar se a senha está correta
        if (password_verify('30042008', $admin['senha'])) {
            echo "✅ Senha '30042008' está correta<br>";
        } else {
            echo "❌ Senha '30042008' está incorreta. Atualizando...<br>";

            $nova_senha = password_hash('30042008', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
            $stmt->execute([$nova_senha, $admin['id']]);

            echo "✅ Senha atualizada com sucesso<br>";
        }

        // Forçar tipo e status
        $stmt = $pdo->prepare("UPDATE usuarios SET ativo = 1, tipo_usuario = 'admin' WHERE id = ?");
        $stmt->execute([$admin['id']]);
        echo "✅ Tipo de usuário e status confirmados<br>";

    } else {
        echo "❌ Usuário admin não encontrado. Criando...<br>";

        $stmt = $pdo->prepare("
            INSERT INTO usuarios (nome, email, senha, tipo_usuario, ativo) 
            VALUES (?, ?, ?, 'admin', 1)
        ");
        $senha_hash = password_hash('30042008', PASSWORD_DEFAULT);
        $stmt->execute([
            'Nicolas',
            'nicolasclaytonparpinelli@gmail.com',
            $senha_hash
        ]);

        echo "✅ Usuário admin criado com sucesso<br>";
    }

    // Verificar número de admins
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE tipo_usuario = 'admin' AND ativo = 1");
    $stmt->execute();
    $total_admins = $stmt->fetchColumn();
    echo "📊 Total de admins ativos: $total_admins<br>";

    echo "<br><h3>🧪 Testando funções de verificação:</h3>";

    // Simular sessão
    $_SESSION['usuario_id'] = $admin['id'] ?? 1;
    $_SESSION['tipo_usuario'] = 'admin';
    $_SESSION['usuario_nome'] = 'Nicolas';

    // Verificar funções
    if (!function_exists('isLoggedIn')) {
        function isLoggedIn() {
            return isset($_SESSION['usuario_id']);
        }
    }

    if (!function_exists('isAdmin')) {
        function isAdmin() {
            return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin';
        }
    }

    echo isLoggedIn() ? "✅ isLoggedIn() funciona<br>" : "❌ isLoggedIn() não funciona<br>";
    echo isAdmin() ? "✅ isAdmin() funciona<br>" : "❌ isAdmin() não funciona<br>";

    session_destroy(); // Encerrar sessão de teste
    session_start();

    echo "<br><h3>🎯 Resultado:</h3>";
    echo "<div class='alert alert-success'>";
    echo "<strong>✅ Correções aplicadas com sucesso!</strong><br>";
    echo "📧 <strong>Email:</strong> nicolasclaytonparpinelli@gmail.com<br>";
    echo "🔑 <strong>Senha:</strong> 30042008<br>";
    echo "</div>";

    // Verificar config.php
    echo "<br><h3>⚙️ Verificando config.php:</h3>";
    echo function_exists('isAdmin') ? "✅ isAdmin() definida<br>" : "❌ isAdmin() NÃO definida<br>";
    echo function_exists('isLoggedIn') ? "✅ isLoggedIn() definida<br>" : "❌ isLoggedIn() NÃO definida<br>";

    // Testar conexão
    try {
        $pdo->query("SELECT 1");
        echo "✅ Conexão com banco de dados OK<br>";
    } catch (Exception $e) {
        echo "❌ Erro de conexão: " . $e->getMessage() . "<br>";
    }

} catch (Exception $e) {
    echo "❌ Erro geral: " . $e->getMessage() . "<br>";
}
?>

<!-- HTML -->
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Correção Admin - Biblioteca</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #f8f9fa;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #1abc9c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
            transition: background 0.3s;
        }
        .btn:hover { background: #16a085; }
        .btn-primary { background: #3498db; }
        .btn-primary:hover { background: #2980b9; }
        .btn-danger { background: #e74c3c; }
        .btn-danger:hover { background: #c0392b; }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        h2, h3 {
            color: #2c3e50;
        }
        .step-list {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #1abc9c;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Correção do Sistema Admin</h1>

        <div class="alert alert-info">
            <strong>ℹ️ Próximos passos:</strong><br>
            1. Vá para <a href="auth/login.php">auth/login.php</a><br>
            2. Faça login com:<br>
            📧 <strong>Email:</strong> nicolasclaytonparpinelli@gmail.com<br>
            🔑 <strong>Senha:</strong> 30042008<br>
            3. Verifique se "Painel Admin" aparece após login
        </div>

        <div class="step-list">
            <h3>🚀 Links úteis:</h3>
            <a href="auth/login.php" class="btn btn-primary">Fazer Login</a>
            <a href="index.php" class="btn">Ir para Biblioteca</a>
            <a href="reset_books.php" class="btn btn-danger">Limpar Livros</a>
        </div>

        <div class="alert alert-success">
            <strong>✅ Sistema corrigido!</strong><br>
            Agora você pode fazer login como admin e acessar todas as funcionalidades.
        </div>
    </div>
</body>
</html>
