<?php
require_once '../config.php';

// Verificar se é admin
requireAdmin();

// Processar ações administrativas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'banir_usuario':
            $usuario_id = (int)($_POST['usuario_id'] ?? 0);
            $motivo = trim($_POST['motivo'] ?? '');
            $tipo_ban = $_POST['tipo_ban'] ?? 'temporario';
            $data_fim = $_POST['data_fim'] ?? null;
            
            if ($usuario_id && $motivo) {
                $stmt = $pdo->prepare("
                    INSERT INTO usuarios_banidos (usuario_id, admin_id, motivo, tipo_ban, data_fim) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $usuario_id, 
                    $_SESSION['usuario_id'], 
                    $motivo, 
                    $tipo_ban,
                    $tipo_ban === 'temporario' ? $data_fim : null
                ]);
                $_SESSION['success'] = 'Usuário banido com sucesso.';
            }
            break;
            
        case 'desbanir_usuario':
            $ban_id = (int)($_POST['ban_id'] ?? 0);
            if ($ban_id) {
                $stmt = $pdo->prepare("DELETE FROM usuarios_banidos WHERE id = ?");
                $stmt->execute([$ban_id]);
                $_SESSION['success'] = 'Ban removido com sucesso.';
            }
            break;
            
        case 'resolver_denuncia':
            $denuncia_id = (int)($_POST['denuncia_id'] ?? 0);
            $acao = $_POST['acao'] ?? '';
            
            if ($denuncia_id) {
                $stmt = $pdo->prepare("
                    UPDATE forum_denuncias 
                    SET status = 'resolvida', admin_responsavel = ?, data_resolucao = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$_SESSION['usuario_id'], $denuncia_id]);
                
                if ($acao === 'deletar_conteudo') {
                    // Buscar detalhes da denúncia
                    $stmt = $pdo->prepare("SELECT tipo, item_id FROM forum_denuncias WHERE id = ?");
                    $stmt->execute([$denuncia_id]);
                    $denuncia = $stmt->fetch();
                    
                    if ($denuncia) {
                        if ($denuncia['tipo'] === 'mensagem') {
                            $stmt = $pdo->prepare("DELETE FROM forum_mensagens WHERE id = ?");
                            $stmt->execute([$denuncia['item_id']]);
                        } elseif ($denuncia['tipo'] === 'topico') {
                            $stmt = $pdo->prepare("DELETE FROM forum_topicos WHERE id = ?");
                            $stmt->execute([$denuncia['item_id']]);
                        }
                    }
                }
                
                $_SESSION['success'] = 'Denúncia resolvida com sucesso.';
            }
            break;
    }
    
    header('Location: admin.php');
    exit;
}

// Buscar estatísticas
$stats = [];

// Total de usuários
$stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios");
$stmt->execute();
$stats['total_usuarios'] = $stmt->fetchColumn();

// Total de tópicos
$stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_topicos");
$stmt->execute();
$stats['total_topicos'] = $stmt->fetchColumn();

// Total de mensagens
$stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_mensagens");
$stmt->execute();
$stats['total_mensagens'] = $stmt->fetchColumn();

// Denúncias pendentes
$stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_denuncias WHERE status = 'pendente'");
$stmt->execute();
$stats['denuncias_pendentes'] = $stmt->fetchColumn();

// Usuários banidos
$stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios_banidos WHERE tipo_ban = 'permanente' OR data_fim > NOW()");
$stmt->execute();
$stats['usuarios_banidos'] = $stmt->fetchColumn();

// Buscar denúncias pendentes
$stmt = $pdo->prepare("
    SELECT d.*, u1.nome as denunciante_nome, u2.nome as autor_conteudo_nome,
           CASE 
               WHEN d.tipo = 'topico' THEN (SELECT titulo FROM forum_topicos WHERE id = d.item_id)
               WHEN d.tipo = 'mensagem' THEN (SELECT SUBSTR(mensagem, 1, 100) FROM forum_mensagens WHERE id = d.item_id)
           END as conteudo_preview
    FROM forum_denuncias d
    LEFT JOIN usuarios u1 ON d.usuario_denunciante = u1.id
    LEFT JOIN usuarios u2 ON (
        CASE 
            WHEN d.tipo = 'topico' THEN (SELECT usuario_id FROM forum_topicos WHERE id = d.item_id)
            WHEN d.tipo = 'mensagem' THEN (SELECT usuario_id FROM forum_mensagens WHERE id = d.item_id)
        END
    ) = u2.id
    WHERE d.status = 'pendente'
    ORDER BY d.data_denuncia DESC
");
$stmt->execute();
$denuncias = $stmt->fetchAll();

// Buscar usuários banidos
$stmt = $pdo->prepare("
    SELECT b.*, u1.nome as usuario_nome, u1.email as usuario_email, u2.nome as admin_nome
    FROM usuarios_banidos b
    LEFT JOIN usuarios u1 ON b.usuario_id = u1.id
    LEFT JOIN usuarios u2 ON b.admin_id = u2.id
    WHERE b.tipo_ban = 'permanente' OR b.data_fim > NOW()
    ORDER BY b.data_inicio DESC
");
$stmt->execute();
$banidos = $stmt->fetchAll();

// Buscar usuários mais ativos - VERSÃO CORRIGIDA
$stmt = $pdo->prepare("
    SELECT u.id, u.nome, u.email, u.data_cadastro,
           COUNT(DISTINCT t.id) as total_topicos,
           COUNT(DISTINCT m.id) as total_mensagens,
           (COUNT(DISTINCT t.id) + COUNT(DISTINCT m.id)) as atividade_total
    FROM usuarios u
    LEFT JOIN forum_topicos t ON u.id = t.usuario_id
    LEFT JOIN forum_mensagens m ON u.id = m.usuario_id
    GROUP BY u.id, u.nome, u.email, u.data_cadastro
    HAVING atividade_total > 0
    ORDER BY atividade_total DESC
    LIMIT 10
");
$stmt->execute();
$usuarios_ativos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Fórum - Biblioteca Online</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        .admin-header {
            background: linear-gradient(135deg, var(--danger-color), #c0392b);
            color: white;
            padding: 30px 20px;
            text-align: center;
            margin-bottom: 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            text-align: center;
            border-left: 4px solid var(--accent-color);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-color);
            display: block;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .admin-sections {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
        }

        .admin-section {
            background: white;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
        }

        .section-header {
            background: var(--primary-color);
            color: white;
            padding: 20px;
            font-size: 1.2rem;
            font-weight: bold;
        }

        .section-content {
            padding: 20px;
        }

        .report-item {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid var(--warning-color);
        }

        .report-item.high-priority {
            border-left-color: var(--danger-color);
            background: #fff5f5;
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .report-meta {
            font-size: 0.9rem;
            color: #666;
        }

        .report-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .user-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }

        .user-item:last-child {
            border-bottom: none;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: bold;
            color: var(--primary-color);
        }

        .user-stats {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
        }

        .ban-item {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
        }

        .ban-info {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 10px;
        }

        .ban-details {
            flex: 1;
        }

        .ban-actions {
            margin-top: 15px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 2000;
        }

        .modal-content {
            background: white;
            max-width: 500px;
            margin: 50px auto;
            border-radius: 10px;
            overflow: hidden;
        }

        .modal-header {
            background: var(--danger-color);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .report-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .user-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <a href="../index.php" class="logo">Biblioteca Online</a>
            <nav>
                <ul class="nav-links">
                    <li><a href="../index.php">Livros</a></li>
                    <li><a href="index.php">Fórum</a></li>
                    <li><a href="../admin/painel.php">Admin Biblioteca</a></li>
                    <li><span>Admin: <?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></span></li>
                    <li><a href="../auth/logout.php">Sair</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Header Admin -->
    <div class="admin-header">
        <h1>Painel Administrativo do Fórum</h1>
        <p>Gerencie usuários, moderação e denúncias</p>
    </div>

    <div class="main-container">
        <main style="max-width: 1200px; margin: 0 auto; padding: 20px;">
            <!-- Mensagens -->
            <?php if (isset($_SESSION['success'])): ?>
                <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                    <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <!-- Estatísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['total_usuarios']; ?></span>
                    <div class="stat-label">Total de Usuários</div>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['total_topicos']; ?></span>
                    <div class="stat-label">Tópicos Criados</div>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['total_mensagens']; ?></span>
                    <div class="stat-label">Mensagens Postadas</div>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['denuncias_pendentes']; ?></span>
                    <div class="stat-label">Denúncias Pendentes</div>
                </div>
                <div class="stat-card">
                    <span class="stat-number"><?php echo $stats['usuarios_banidos']; ?></span>
                    <div class="stat-label">Usuários Banidos</div>
                </div>
            </div>

            <div class="admin-sections">
                <!-- Denúncias Pendentes -->
                <div class="admin-section">
                    <div class="section-header">
                        Denúncias Pendentes
                    </div>
                    <div class="section-content">
                        <?php if (empty($denuncias)): ?>
                            <div class="empty-state">
                                <h3>Nenhuma denúncia pendente</h3>
                                <p>Todas as denúncias foram resolvidas.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($denuncias as $denuncia): ?>
                                <div class="report-item <?php echo in_array($denuncia['motivo'], ['assedio', 'linguagem_ofensiva']) ? 'high-priority' : ''; ?>">
                                    <div class="report-header">
                                        <div>
                                            <strong><?php echo ucfirst($denuncia['tipo']); ?> denunciado</strong>
                                            <div class="report-meta">
                                                Por: <strong><?php echo htmlspecialchars($denuncia['denunciante_nome']); ?></strong>
                                                • <?php echo date('d/m/Y H:i', strtotime($denuncia['data_denuncia'])); ?>
                                                • Autor do conteúdo: <strong><?php echo htmlspecialchars($denuncia['autor_conteudo_nome']); ?></strong>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <strong>Motivo:</strong> <?php echo htmlspecialchars($denuncia['motivo']); ?><br>
                                        <?php if ($denuncia['detalhes']): ?>
                                            <strong>Detalhes:</strong> <?php echo htmlspecialchars($denuncia['detalhes']); ?><br>
                                        <?php endif; ?>
                                        <strong>Prévia do conteúdo:</strong> <?php echo htmlspecialchars($denuncia['conteudo_preview']); ?>
                                    </div>
                                    
                                    <div class="report-actions">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="resolver_denuncia">
                                            <input type="hidden" name="denuncia_id" value="<?php echo $denuncia['id']; ?>">
                                            <input type="hidden" name="acao" value="manter">
                                            <button type="submit" class="btn btn-primary">Manter Conteúdo</button>
                                        </form>
                                        
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="resolver_denuncia">
                                            <input type="hidden" name="denuncia_id" value="<?php echo $denuncia['id']; ?>">
                                            <input type="hidden" name="acao" value="deletar_conteudo">
                                            <button type="submit" class="btn btn-danger" 
                                                    onclick="return confirm('Deletar o conteúdo denunciado?')">
                                                Deletar Conteúdo
                                            </button>
                                        </form>
                                        
                                        <?php if ($denuncia['tipo'] === 'topico'): ?>
                                            <a href="topico.php?id=<?php echo $denuncia['item_id']; ?>" 
                                               class="btn btn-secondary" target="_blank">
                                                Ver Tópico
                                            </a>
                                        <?php endif; ?>
                                        
                                        <button class="btn btn-danger" 
                                                onclick="openBanModal(<?php echo $denuncia['usuario_id'] ?? 0; ?>, '<?php echo htmlspecialchars($denuncia['autor_conteudo_nome']); ?>')">
                                            Banir Usuário
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Usuários Banidos -->
                <div class="admin-section">
                    <div class="section-header">
                        Usuários Banidos
                    </div>
                    <div class="section-content">
                        <?php if (empty($banidos)): ?>
                            <div class="empty-state">
                                <h3>Nenhum usuário banido</h3>
                                <p>Não há usuários banidos no momento.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($banidos as $ban): ?>
                                <div class="ban-item">
                                    <div class="ban-info">
                                        <div class="ban-details">
                                            <strong><?php echo htmlspecialchars($ban['usuario_nome']); ?></strong>
                                            <br><small><?php echo htmlspecialchars($ban['usuario_email']); ?></small>
                                            <div style="margin-top: 10px;">
                                                <strong>Motivo:</strong> <?php echo htmlspecialchars($ban['motivo']); ?><br>
                                                <strong>Tipo:</strong> <?php echo ucfirst($ban['tipo_ban']); ?><br>
                                                <strong>Banido por:</strong> <?php echo htmlspecialchars($ban['admin_nome']); ?><br>
                                                <strong>Data:</strong> <?php echo date('d/m/Y H:i', strtotime($ban['data_inicio'])); ?>
                                                <?php if ($ban['data_fim']): ?>
                                                    <br><strong>Expira em:</strong> <?php echo date('d/m/Y H:i', strtotime($ban['data_fim'])); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="ban-actions">
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="desbanir_usuario">
                                            <input type="hidden" name="ban_id" value="<?php echo $ban['id']; ?>">
                                            <button type="submit" class="btn btn-primary" 
                                                    onclick="return confirm('Remover o ban deste usuário?')">
                                                Remover Ban
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Usuários Mais Ativos -->
                <div class="admin-section">
                    <div class="section-header">
                        Usuários Mais Ativos
                    </div>
                    <div class="section-content">
                        <?php foreach ($usuarios_ativos as $usuario): ?>
                            <div class="user-item">
                                <div class="user-info">
                                    <div class="user-name"><?php echo htmlspecialchars($usuario['nome']); ?></div>
                                    <div style="font-size: 0.9rem; color: #666;"><?php echo htmlspecialchars($usuario['email']); ?></div>
                                    <div class="user-stats">
                                        <?php echo $usuario['total_topicos']; ?> tópicos • 
                                        <?php echo $usuario['total_mensagens']; ?> mensagens •
                                        Membro desde <?php echo date('d/m/Y', strtotime($usuario['data_cadastro'])); ?>
                                    </div>
                                </div>
                                <div>
                                    <button class="btn btn-danger" 
                                            onclick="openBanModal(<?php echo $usuario['id']; ?>, '<?php echo htmlspecialchars($usuario['nome']); ?>')">
                                        Banir
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal de Ban -->
    <div id="banModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Banir Usuário</h2>
                <button class="close" onclick="closeBanModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form method="POST">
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