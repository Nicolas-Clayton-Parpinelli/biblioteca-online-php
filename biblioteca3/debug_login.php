<?php
require_once 'config.php';

echo "<h2>Debug do Sistema de Login</h2>";

// Testar credenciais manualmente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    
    echo "<h3>Testando Login:</h3>";
    echo "Email inserido: " . htmlspecialchars($email) . "<br>";
    echo "Senha inserida: " . str_repeat('*', strlen($senha)) . "<br>";
    
    try {
        // Buscar usuário
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND ativo = 1");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();
        
        if ($usuario) {
            echo "Usuário encontrado no banco<br>";
            echo "Nome: " . $usuario['nome'] . "<br>";
            echo "Tipo: " . $usuario['tipo_usuario'] . "<br>";
            
            // Verificar senha
            if (password_verify($senha, $usuario['senha'])) {
                echo "Senha correta!<br>";
                
                // Simular login
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['tipo_usuario'] = $usuario['tipo_usuario'];
                $_SESSION['foto_perfil'] = $usuario['foto_perfil'];
                
                echo "<div style='background: #d4edda; padding: 15px; border-radius: 8px; margin: 15px 0;'>";
                echo "<strong>LOGIN SIMULADO COM SUCESSO!</strong><br>";
                echo "Sessão criada com os seguintes dados:<br>";
                echo "• ID: " . $_SESSION['usuario_id'] . "<br>";
                echo "• Nome: " . $_SESSION['usuario_nome'] . "<br>";
                echo "• Email: " . $_SESSION['usuario_email'] . "<br>";
                echo "• Tipo: " . $_SESSION['tipo_usuario'] . "<br>";
                echo "</div>";
                
                echo "<a href='index.php' class='btn btn-primary'>Ir para a Biblioteca</a>";
                
            } else {
                echo "Senha incorreta!<br>";
                
                // Debug da senha
                echo "<br>Debug da senha:<br>";
                echo "Hash no banco: " . substr($usuario['senha'], 0, 50) . "...<br>";
                echo "Algoritmo detectado: " . (strpos($usuario['senha'], '$2y$') === 0 ? 'PASSWORD_DEFAULT (bcrypt)' : 'Outro') . "<br>";
                
                // Testar com senha em texto plano (caso seja um problema antigo)
                if ($senha === $usuario['senha']) {
                    echo "ATENÇÃO: Senha armazenada em texto plano! Corrigindo...<br>";
                    
                    $nova_senha = password_hash($senha, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
                    $stmt->execute([$nova_senha, $usuario['id']]);
                    
                    echo "Senha corrigida para hash seguro<br>";
                }
            }
            
        } else {
            echo "Usuário não encontrado ou inativo<br>";
            
            // Verificar se existe mas está inativo
            $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
            $stmt->execute([$email]);
            $usuario_inativo = $stmt->fetch();
            
            if ($usuario_inativo) {
                echo "Usuário existe mas está inativo. Ativando...<br>";
                $stmt = $pdo->prepare("UPDATE usuarios SET ativo = 1 WHERE email = ?");
                $stmt->execute([$email]);
                echo "Usuário ativado<br>";
            }
        }
        
    } catch (Exception $e) {
        echo "Erro na consulta: " . $e->getMessage() . "<br>";
    }
}

// Mostrar informações do sistema
echo "<h3>Informações do Sistema:</h3>";

try {
    // Listar todos os usuários
    $stmt = $pdo->prepare("SELECT id, nome, email, tipo_usuario, ativo, data_cadastro FROM usuarios ORDER BY id");
    $stmt->execute();
    $usuarios = $stmt->fetchAll();
    
    echo "<table style='width: 100%; border-collapse: collapse; margin: 15px 0;'>";
    echo "<tr style='background: #f8f9fa;'>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>ID</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>Nome</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>Email</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>Tipo</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>Ativo</th>";
    echo "<th style='padding: 10px; border: 1px solid #ddd;'>Cadastro</th>";
    echo "</tr>";
    
    foreach ($usuarios as $user) {
        echo "<tr>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . $user['id'] . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . htmlspecialchars($user['nome']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . htmlspecialchars($user['email']) . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . $user['tipo_usuario'] . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . ($user['ativo'] ? 'Sim' : 'Não') . "</td>";
        echo "<td style='padding: 8px; border: 1px solid #ddd;'>" . $user['data_cadastro'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Verificar sessão atual
    echo "<h3>Sessão Atual:</h3>";
    if (isLoggedIn()) {
        echo "Usuário logado: " . ($_SESSION['usuario_nome'] ?? 'N/A') . "<br>";
        echo "Email: " . ($_SESSION['usuario_email'] ?? 'N/A') . "<br>";
        echo "Tipo: " . ($_SESSION['tipo_usuario'] ?? 'N/A') . "<br>";
        echo "ID: " . ($_SESSION['usuario_id'] ?? 'N/A') . "<br>";
        
        if (isAdmin()) {
            echo "<strong>É ADMIN</strong><br>";
        } else {
            echo "É usuário comum<br>";
        }
    } else {
        echo "Nenhum usuário logado<br>";
    }
    
} catch (Exception $e) {
    echo "Erro ao buscar informações: " . $e->getMessage() . "<br>";
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Login - Biblioteca</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1000px;
            margin: 20px auto;
            padding: 20px;
            background: #f8f9fa;
            line-height: 1.6;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            max-width: 300px;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #1abc9c;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #16a085;
        }
        .btn-primary {
            background: #3498db;
        }
        .debug-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        table {
            font-size: 14px;
        }
        h2, h3 {
            color: #2c3e50;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="debug-form">
            <h3>Testar Login Manualmente</h3>
            <form method="POST">
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" required>
                </div>
                <button type="submit" class="btn">Testar Login</button>
            </form>
        </div>
        
        <div style="margin-top: 30px;">
            <a href="auth/login.php" class="btn btn-primary">Ir para Página de Login</a>
            <a href="index.php" class="btn">Voltar à Biblioteca</a>
            <a href="fix_admin_login.php" class="btn">Corrigir Admin</a>
        </div>
    </div>
</body>
</html>