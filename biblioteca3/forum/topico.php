<?php
require_once '../config.php';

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

$topico_id = (int)($_GET['id'] ?? 0);

if (!$topico_id) {
    header('Location: index.php');
    exit;
}

// Buscar tópico
$stmt = $pdo->prepare("
    SELECT t.*, u.nome as autor_nome, u.foto_perfil as autor_foto
    FROM forum_topicos t
    LEFT JOIN usuarios u ON t.usuario_id = u.id
    WHERE t.id = ?
");
$stmt->execute([$topico_id]);
$topico = $stmt->fetch();

if (!$topico) {
    header('Location: index.php');
    exit;
}

// Processar nova mensagem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $usuario_banido = verificarBan($pdo, $_SESSION['usuario_id']);
    
    if (!$usuario_banido && $topico['status'] === 'ativo') {
        $mensagem = trim($_POST['mensagem'] ?? '');
        
        if ($mensagem) {
            $stmt = $pdo->prepare("
                INSERT INTO forum_mensagens (topico_id, usuario_id, mensagem) 
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$topico_id, $_SESSION['usuario_id'], $mensagem]);
            
            // Atualizar data de atualização do tópico
            $stmt = $pdo->prepare("UPDATE forum_topicos SET data_atualizacao = NOW() WHERE id = ?");
            $stmt->execute([$topico_id]);
            
            header("Location: topico.php?id=$topico_id");
            exit;
        }
    }
}

// Processar ações de moderação
if (isset($_GET['action']) && isAdmin()) {
    $action = $_GET['action'];
    
    switch ($action) {
        case 'fechar':
            $stmt = $pdo->prepare("UPDATE forum_topicos SET status = 'fechado' WHERE id = ?");
            $stmt->execute([$topico_id]);
            break;
            
        case 'abrir':
            $stmt = $pdo->prepare("UPDATE forum_topicos SET status = 'ativo' WHERE id = ?");
            $stmt->execute([$topico_id]);
            break;
            
        case 'fixar':
            $stmt = $pdo->prepare("UPDATE forum_topicos SET fixado = 1 WHERE id = ?");
            $stmt->execute([$topico_id]);
            break;
            
        case 'desfixar':
            $stmt = $pdo->prepare("UPDATE forum_topicos SET fixado = 0 WHERE id = ?");
            $stmt->execute([$topico_id]);
            break;
            
        case 'deletar_topico':
            $stmt = $pdo->prepare("DELETE FROM forum_topicos WHERE id = ?");
            $stmt->execute([$topico_id]);
            $_SESSION['success'] = 'Tópico deletado com sucesso.';
            header('Location: index.php');
            exit;
            
        case 'deletar_mensagem':
            $mensagem_id = (int)($_GET['msg_id'] ?? 0);
            if ($mensagem_id) {
                $stmt = $pdo->prepare("DELETE FROM forum_mensagens WHERE id = ?");
                $stmt->execute([$mensagem_id]);
            }
            break;
    }
    
    header("Location: topico.php?id=$topico_id");
    exit;
}

// Buscar mensagens do tópico
$stmt = $pdo->prepare("
    SELECT m.*, u.nome as autor_nome, u.foto_perfil as autor_foto, u.tipo_usuario
    FROM forum_mensagens m
    LEFT JOIN usuarios u ON m.usuario_id = u.id
    WHERE m.topico_id = ?
    ORDER BY m.data_criacao ASC
");
$stmt->execute([$topico_id]);
$mensagens = $stmt->fetchAll();

// Verificar se usuário está banido
$usuario_banido = null;
if (isLoggedIn()) {
    $usuario_banido = verificarBan($pdo, $_SESSION['usuario_id']);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($topico['titulo']); ?> - Fórum</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #1abc9c;
            --success-color: #27ae60;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --light-bg: #ecf0f1;
            --card-shadow: 0 4px 20px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
            --border-radius: 12px;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
            margin: 0;
            padding: 0;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 0;
            box-shadow: var(--card-shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 2rem;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: var(--primary-color);
            text-decoration: none;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 2rem;
            margin: 0;
            padding: 0;
            align-items: center;
        }

        .nav-links a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
        }

        .nav-links a:hover {
            color: var(--accent-color);
        }

        .main-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .topic-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            box-shadow: var(--card-shadow);
            position: relative;
        }

        .topic-title {
            font-size: 1.8rem;
            color: var(--primary-color);
            margin-bottom: 10px;
        }

        .topic-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #666;
            margin-bottom: 15px;
        }

        .topic-badges {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }

        .badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .badge.category {
            background: var(--accent-color);
            color: white;
        }

        .badge.pinned {
            background: var(--warning-color);
            color: white;
        }

        .badge.closed {
            background: #95a5a6;
            color: white;
        }

        .admin-menu {
            position: absolute;
            top: 20px;
            right: 20px;
        }

        .menu-dots {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
            padding: 8px;
            border-radius: 50%;
            transition: var(--transition);
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .menu-dots:hover {
            background: rgba(0, 0, 0, 0.1);
            color: var(--primary-color);
        }

        .admin-dropdown {
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            min-width: 150px;
            z-index: 1000;
            display: none;
            margin-top: 5px;
        }

        .admin-dropdown.show {
            display: block;
        }

        .admin-dropdown-item {
            padding: 12px 16px;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            transition: var(--transition);
            font-size: 0.9rem;
            color: var(--primary-color);
            text-decoration: none;
            display: block;
        }

        .admin-dropdown-item:hover {
            background: rgba(26, 188, 156, 0.1);
        }

        .admin-dropdown-item.danger {
            color: var(--danger-color);
        }

        .admin-dropdown-item.danger:hover {
            background: rgba(231, 76, 60, 0.1);
        }

        .message-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: var(--card-shadow);
            position: relative;
        }

        .message-header {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            object-fit: cover;
            border: 3px solid var(--accent-color);
        }

        .user-info h4 {
            margin: 0;
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .user-info small {
            color: #666;
        }

        .admin-badge {
            background: var(--danger-color);
            color: white;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.7rem;
            margin-left: 8px;
        }

        .message-content {
            line-height: 1.6;
            color: #333;
            margin-bottom: 10px;
        }

        .message-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            color: #999;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }

        .reply-form {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--card-shadow);
            margin-top: 20px;
        }

        .reply-form h3 {
            margin: 0 0 20px 0;
            color: var(--primary-color);
        }

        .reply-form textarea {
            width: 100%;
            min-height: 120px;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
            resize: vertical;
            transition: var(--transition);
            box-sizing: border-box;
        }

        .reply-form textarea:focus {
            border-color: var(--accent-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.1);
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            font-size: 0.9rem;
        }

        .btn-primary {
            background: linear-gradient(45deg, var(--accent-color), var(--success-color));
            color: white;
        }

        .btn-secondary {
            background: rgba(108, 117, 125, 0.1);
            color: #6c757d;
            border: 2px solid #6c757d;
        }

        .btn-danger {
            background: var(--danger-color);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .closed-notice {
            background: rgba(248, 215, 218, 0.9);
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-top: 20px;
        }

        .breadcrumb {
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(10px);
            padding: 15px 25px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .breadcrumb a {
            color: var(--accent-color);
            text-decoration: none;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
            z-index: 2000;
        }

        .modal-content {
            background: white;
            max-width: 500px;
            margin: 50px auto;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
        }

        .modal-header {
            background: var(--primary-color);
            color: white;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
        }

        .close {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: var(--transition);
            width: 35px;
            height: 35px;
        }

        .close:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .modal-body {
            padding: 2rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--primary-color);
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            box-sizing: border-box;
        }

        .form-control:focus {
            border-color: var(--accent-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.1);
        }

        @media (max-width: 768px) {
            .nav-container {
                padding: 0 1rem;
            }
            
            .main-container {
                padding: 1rem;
            }

            .topic-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .message-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .user-avatar {
                width: 40px;
                height: 40px;
            }

            .admin-menu {
                position: relative;
                top: auto;
                right: auto;
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="../index.php" class="logo">📚 Biblioteca Online</a>
            <nav>
                <ul class="nav-links">
                    <li><a href="../index.php">Livros</a></li>
                    <li><a href="index.php">Fórum</a></li>
                    <?php if (isLoggedIn()): ?>
                        <?php if (isAdmin()): ?>
                            <li><a href="admin.php">Admin</a></li>
                        <?php endif; ?>
                        <li><span>Olá, <?php echo htmlspecialchars($_SESSION['usuario_nome']); ?>!</span></li>
                        <li><a href="../auth/logout.php">Sair</a></li>
                    <?php else: ?>
                        <li><a href="../auth/login.php">Login</a></li>
                        <li><a href="../auth/register.php">Cadastrar</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <div class="main-container">
        <!-- Breadcrumb -->
        <div class="breadcrumb">
            <a href="../index.php">Início</a> > 
            <a href="index.php">Fórum</a> > 
            <?php echo htmlspecialchars($topico['titulo']); ?>
        </div>

        <!-- Cabeçalho do Tópico -->
        <div class="topic-header">
            <?php if (isAdmin()): ?>
                <div class="admin-menu">
                    <button class="menu-dots" onclick="toggleAdminMenu(this)">⋯</button>
                    <div class="admin-dropdown">
                        <?php if ($topico['fixado']): ?>
                            <a href="?id=<?php echo $topico_id; ?>&action=desfixar" class="admin-dropdown-item">Desfixar</a>
                        <?php else: ?>
                            <a href="?id=<?php echo $topico_id; ?>&action=fixar" class="admin-dropdown-item">📌 Fixar</a>
                        <?php endif; ?>
                        <a href="?id=<?php echo $topico_id; ?>&action=deletar_topico" 
                           class="admin-dropdown-item danger"
                           onclick="return confirm('Tem certeza que deseja deletar este tópico?')">🗑️ Excluir</a>
                        <button class="admin-dropdown-item danger" 
                                onclick="openBanModal(<?php echo $topico['usuario_id']; ?>, '<?php echo htmlspecialchars($topico['autor_nome']); ?>')">
                            🚫 Banir Usuário
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <h1 class="topic-title"><?php echo htmlspecialchars($topico['titulo']); ?></h1>
            
            <div class="topic-badges">
                <span class="badge category"><?php echo htmlspecialchars($topico['categoria']); ?></span>
                <?php if ($topico['fixado']): ?>
                    <span class="badge pinned">Fixado</span>
                <?php endif; ?>
                <?php if ($topico['status'] === 'fechado'): ?>
                    <span class="badge closed">Fechado</span>
                <?php endif; ?>
            </div>
            
            <div class="topic-info">
                <div>
                    <strong><?php echo htmlspecialchars($topico['autor_nome']); ?></strong>
                    • 📅 <?php echo date('d/m/Y H:i', strtotime($topico['data_criacao'])); ?>
                </div>
                <div>
                    💬 <?php echo count($mensagens); ?> mensagem<?php echo count($mensagens) != 1 ? 's' : ''; ?>
                </div>
            </div>
            
            <div class="message-content" style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee;">
                <?php echo nl2br(htmlspecialchars($topico['descricao'])); ?>
            </div>
        </div>

        <!-- Mensagens -->
        <?php if (!empty($mensagens)): ?>
            <?php foreach ($mensagens as $mensagem): ?>
                <div class="message-card">
                    <?php if (isAdmin()): ?>
                        <div class="admin-menu">
                            <button class="menu-dots" onclick="toggleAdminMenu(this)">⋯</button>
                            <div class="admin-dropdown">
                                <a href="?id=<?php echo $topico_id; ?>&action=deletar_mensagem&msg_id=<?php echo $mensagem['id']; ?>" 
                                   class="admin-dropdown-item danger"
                                   onclick="return confirm('Tem certeza que deseja deletar esta mensagem?')">🗑️ Excluir</a>
                                <button class="admin-dropdown-item danger" 
                                        onclick="openBanModal(<?php echo $mensagem['usuario_id']; ?>, '<?php echo htmlspecialchars($mensagem['autor_nome']); ?>')">
                                    🚫 Banir Usuário
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="message-header">
                        <img src="<?php echo $mensagem['autor_foto'] ?: 'https://via.placeholder.com/50'; ?>" 
                             alt="Avatar" class="user-avatar">
                        <div class="user-info">
                            <h4>
                                <?php echo htmlspecialchars($mensagem['autor_nome']); ?>
                                <?php if ($mensagem['tipo_usuario'] === 'admin'): ?>
                                    <span class="admin-badge">ADMIN</span>
                                <?php endif; ?>
                            </h4>
                            <small><?php echo date('d/m/Y H:i', strtotime($mensagem['data_criacao'])); ?></small>
                            <?php if ($mensagem['editada']): ?>
                                <small style="color: #999;"> • (editada)</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="message-content">
                        <?php echo nl2br(htmlspecialchars($mensagem['mensagem'])); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Formulário de Resposta -->
        <?php if (isLoggedIn() && !$usuario_banido && $topico['status'] === 'ativo'): ?>
            <div class="reply-form">
                <h3>Responder ao Tópico</h3>
                <form method="POST">
                    <textarea name="mensagem" placeholder="Escreva sua resposta..." required></textarea>
                    <div style="margin-top: 15px;">
                        <button type="submit" class="btn btn-primary">Enviar Resposta</button>
                        <button type="button" onclick="window.location.href='index.php'" class="btn btn-secondary">
                            Voltar ao Fórum
                        </button>
                    </div>
                </form>
            </div>
        <?php elseif (!isLoggedIn()): ?>
            <div class="closed-notice">
                <strong>Faça login para participar da discussão</strong><br>
                <a href="../auth/login.php" class="btn btn-primary" style="margin-top: 10px;">Fazer Login</a>
            </div>
        <?php elseif ($usuario_banido): ?>
            <div class="closed-notice">
                <strong>Você está banido e não pode participar do fórum</strong><br>
                Motivo: <?php echo htmlspecialchars($usuario_banido['motivo']); ?>
            </div>
        <?php elseif ($topico['status'] === 'fechado'): ?>
            <div class="closed-notice">
                <strong>Este tópico foi fechado para novas respostas</strong>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal de Ban -->
    <div id="banModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Banir Usuário</h2>
                <button class="close" onclick="closeBanModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form action="admin.php" method="POST">
                    <input type="hidden" name="action" value="banir_usuario">
                    <input type="hidden" id="ban_usuario_id" name="usuario_id">
                    
                    <p>Você está prestes a banir o usuário: <strong id="ban_usuario_nome"></strong></p>
                    
                    <div class="form-group">
                        <label>Tipo de Ban:</label>
                        <select name="tipo_ban" class="form-control" onchange="toggleDataFim()" id="tipo_ban">
                            <option value="temporario">Temporário</option>
                            <option value="permanente">Permanente</option>
                        </select>
                    </div>
                    
                    <div class="form-group" id="data_fim_group">
                        <label>Data de expiração:</label>
                        <input type="datetime-local" name="data_fim" class="form-control" 
                               min="<?php echo date('Y-m-d\TH:i'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Motivo do Ban:</label>
                        <select name="motivo" class="form-control" required>
                            <option value="">Selecione o motivo</option>
                            <option value="Spam">Spam</option>
                            <option value="Linguagem Ofensiva">Linguagem Ofensiva</option>
                            <option value="Assédio">Assédio</option>
                            <option value="Conteúdo Inadequado">Conteúdo Inadequado</option>
                            <option value="Violação das Regras">Violação das Regras</option>
                            <option value="Comportamento Disruptivo">Comportamento Disruptivo</option>
                            <option value="Outro">Outro</option>
                        </select>
                    </div>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" onclick="closeBanModal()" class="btn btn-secondary">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Banir Usuário</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleAdminMenu(button) {
            const dropdown = button.nextElementSibling;
            
            // Fechar outros dropdowns abertos
            document.querySelectorAll('.admin-dropdown.show').forEach(menu => {
                if (menu !== dropdown) {
                    menu.classList.remove('show');
                }
            });
            
            dropdown.classList.toggle('show');
        }

        function openBanModal(userId, userName) {
            document.getElementById('ban_usuario_id').value = userId;
            document.getElementById('ban_usuario_nome').textContent = userName;
            document.getElementById('banModal').style.display = 'block';
        }

        function closeBanModal() {
            document.getElementById('banModal').style.display = 'none';
        }

        function toggleDataFim() {
            const tipoBan = document.getElementById('tipo_ban').value;
            const dataFimGroup = document.getElementById('data_fim_group');
            
            if (tipoBan === 'permanente') {
                dataFimGroup.style.display = 'none';
            } else {
                dataFimGroup.style.display = 'block';
            }
        }

        // Fechar dropdowns ao clicar fora
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.admin-menu')) {
                document.querySelectorAll('.admin-dropdown.show').forEach(menu => {
                    menu.classList.remove('show');
                });
            }
        });

        // Fechar modal ao clicar fora
        document.getElementById('banModal').addEventListener('click', function(e) {
            if (e.target.id === 'banModal') {
                closeBanModal();
            }
        });

        // Inicializar toggle da data
        document.addEventListener('DOMContentLoaded', function() {
            toggleDataFim();
        });
    </script>
</body>
</html>