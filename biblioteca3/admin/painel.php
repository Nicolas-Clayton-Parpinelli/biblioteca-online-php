<?php
require_once '../config.php';

// Verificar se é admin
requireAdmin();

// Buscar estatísticas do sistema
try {
    // Total de livros ativos
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM livros WHERE ativo = 1");
    $stmt->execute();
    $total_livros = $stmt->fetchColumn();

    // Total de usuários ativos
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM usuarios WHERE ativo = 1");
    $stmt->execute();
    $total_usuarios = $stmt->fetchColumn();

    // Total de downloads
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM acessos WHERE tipo_acesso = 'download'");
    $stmt->execute();
    $total_downloads = $stmt->fetchColumn() ?? 0;

    // Total de visualizações
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM acessos WHERE tipo_acesso = 'visualizacao'");
    $stmt->execute();
    $total_visualizacoes = $stmt->fetchColumn() ?? 0;

    // Downloads hoje
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM acessos WHERE tipo_acesso = 'download' AND DATE(data_acesso) = CURDATE()");
    $stmt->execute();
    $downloads_hoje = $stmt->fetchColumn() ?? 0;

    // Visualizações hoje
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM acessos WHERE tipo_acesso = 'visualizacao' AND DATE(data_acesso) = CURDATE()");
    $stmt->execute();
    $visualizacoes_hoje = $stmt->fetchColumn() ?? 0;

    // Livros mais populares
    $stmt = $pdo->prepare("
        SELECT 
            l.idliv,
            l.titulo, 
            l.autor, 
            l.categoria,
            COUNT(CASE WHEN a.tipo_acesso = 'download' THEN 1 END) as total_downloads,
            COUNT(CASE WHEN a.tipo_acesso = 'visualizacao' THEN 1 END) as total_visualizacoes
        FROM livros l
        LEFT JOIN acessos a ON l.idliv = a.livro_id
        WHERE l.ativo = 1 
        GROUP BY l.idliv, l.titulo, l.autor, l.categoria
        ORDER BY (COUNT(CASE WHEN a.tipo_acesso = 'download' THEN 1 END) + COUNT(CASE WHEN a.tipo_acesso = 'visualizacao' THEN 1 END)) DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $livros_populares = $stmt->fetchAll();

    // Usuários mais ativos
    $stmt = $pdo->prepare("
        SELECT u.id, u.nome, u.email, COUNT(a.id) as total_acessos
        FROM usuarios u
        LEFT JOIN acessos a ON u.id = a.usuario_id
        WHERE u.ativo = 1
        GROUP BY u.id, u.nome, u.email
        ORDER BY total_acessos DESC
        LIMIT 10
    ");
    $stmt->execute();
    $usuarios_ativos = $stmt->fetchAll();

    // Atividades recentes
    $stmt = $pdo->prepare("
        SELECT 
            a.data_acesso,
            u.nome as usuario_nome,
            l.titulo as livro_titulo,
            a.tipo_acesso
        FROM acessos a
        JOIN usuarios u ON a.usuario_id = u.id
        JOIN livros l ON a.livro_id = l.idliv
        ORDER BY a.data_acesso DESC
        LIMIT 20
    ");
    $stmt->execute();
    $atividades_recentes = $stmt->fetchAll();

    // Todos os livros para gestão
    $stmt = $pdo->prepare("
        SELECT 
            l.*,
            u.nome as usuario_nome,
            COUNT(CASE WHEN a.tipo_acesso = 'download' THEN 1 END) as total_downloads,
            COUNT(CASE WHEN a.tipo_acesso = 'visualizacao' THEN 1 END) as total_visualizacoes
        FROM livros l
        JOIN usuarios u ON l.usuario_id = u.id
        LEFT JOIN acessos a ON l.idliv = a.livro_id
        GROUP BY l.idliv
        ORDER BY l.data_cadastro DESC
    ");
    $stmt->execute();
    $todos_livros = $stmt->fetchAll();

    // Todos os usuários para gestão
    $stmt = $pdo->prepare("
        SELECT 
            u.*,
            COUNT(DISTINCT l.idliv) as total_livros,
            COUNT(DISTINCT a.id) as total_acessos
        FROM usuarios u
        LEFT JOIN livros l ON u.id = l.usuario_id AND l.ativo = 1
        LEFT JOIN acessos a ON u.id = a.usuario_id
        GROUP BY u.id
        ORDER BY u.data_cadastro DESC
    ");
    $stmt->execute();
    $todos_usuarios = $stmt->fetchAll();

} catch (PDOException $e) {
    logError("Erro ao buscar estatísticas: " . $e->getMessage());
    $total_livros = $total_usuarios = $total_downloads = $total_visualizacoes = 0;
    $downloads_hoje = $visualizacoes_hoje = 0;
    $livros_populares = $usuarios_ativos = $atividades_recentes = [];
    $todos_livros = $todos_usuarios = [];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo - Biblioteca Online</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            line-height: 1.6;
            color: #333;
        }

        /* Layout Principal */
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: rgba(44, 62, 80, 0.95);
            backdrop-filter: blur(10px);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }

        .sidebar-title {
            font-size: 1.5rem;
            margin-bottom: 8px;
            font-weight: 700;
        }

        .sidebar-subtitle {
            opacity: 0.7;
            font-size: 0.9rem;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            display: block;
            padding: 15px 25px;
            color: rgba(255,255,255,0.9);
            text-decoration: none;
            border-left: 4px solid transparent;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: #3498db;
            color: white;
        }

        .menu-item.active {
            background: rgba(52,152,219,0.2);
            border-left-color: #3498db;
            color: white;
        }

        .menu-item i {
            display: inline-block;
            width: 20px;
            margin-right: 12px;
            text-align: center;
        }

        /* Conteúdo Principal */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 25px;
            background: transparent;
        }

        /* Header */
        .page-header {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(15px);
            border-radius: 12px;
            padding: 25px 30px;
            margin-bottom: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-title {
            font-size: 2rem;
            color: #2c3e50;
            margin: 0;
            font-weight: 700;
        }

        .breadcrumb {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .current-time {
            font-size: 0.9rem;
            color: #666;
            padding: 8px 15px;
            background: rgba(52, 152, 219, 0.1);
            border-radius: 20px;
        }

        /* Cards de Estatísticas */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(15px);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: #3498db;
        }

        .stat-card.success::before { background: #27ae60; }
        .stat-card.warning::before { background: #f39c12; }
        .stat-card.danger::before { background: #e74c3c; }
        .stat-card.info::before { background: #17a2b8; }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 700;
            color: #2c3e50;
            line-height: 1;
            margin-bottom: 8px;
        }

        .stat-label {
            color: #666;
            font-size: 1rem;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .stat-change {
            font-size: 0.85rem;
            padding: 4px 10px;
            border-radius: 15px;
            font-weight: 500;
            display: inline-block;
        }

        .stat-change.positive {
            background: rgba(39,174,96,0.1);
            color: #27ae60;
        }

        .stat-change.negative {
            background: rgba(231,76,60,0.1);
            color: #e74c3c;
        }

        /* Seções */
        .section {
            display: none;
        }

        .section.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        .content-section {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(15px);
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            overflow: hidden;
        }

        .section-title {
            font-size: 1.4rem;
            color: #2c3e50;
            font-weight: 600;
            margin: 0 0 20px 0;
            padding: 25px 30px 0;
            border-bottom: 2px solid #ecf0f1;
            padding-bottom: 15px;
        }

        .section-content {
            padding: 0 30px 30px;
        }

        /* Quick Actions */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .quick-action {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(15px);
            border-radius: 12px;
            padding: 25px 20px;
            text-align: center;
            text-decoration: none;
            color: #2c3e50;
            transition: all 0.3s ease;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .quick-action::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #3498db, #17a2b8);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .quick-action:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            color: #2c3e50;
        }

        .quick-action:hover::before {
            transform: scaleX(1);
        }

        .quick-action-icon {
            font-size: 2.5rem;
            margin-bottom: 12px;
            display: block;
            opacity: 0.8;
        }

        .quick-action-label {
            font-weight: 600;
            font-size: 1rem;
        }

        /* Tabelas */
        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid #e9ecef;
            margin-top: 20px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            font-size: 0.9rem;
        }

        .data-table th {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            color: #2c3e50;
            font-weight: 600;
            padding: 15px 12px;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .data-table td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
        }

        .data-table tbody tr {
            transition: all 0.3s ease;
        }

        .data-table tbody tr:hover {
            background: rgba(52, 152, 219, 0.05);
        }

        .data-table tbody tr:nth-child(even) {
            background: rgba(248, 249, 250, 0.5);
        }

        /* Botões */
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            text-align: center;
            white-space: nowrap;
            line-height: 1.4;
        }

        .btn:focus {
            outline: none;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.25);
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            box-shadow: 0 2px 10px rgba(52, 152, 219, 0.3);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #2980b9, #3498db);
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(52, 152, 219, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            box-shadow: 0 2px 10px rgba(39, 174, 96, 0.3);
        }

        .btn-success:hover {
            background: linear-gradient(135deg, #229954, #27ae60);
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(39, 174, 96, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            box-shadow: 0 2px 10px rgba(231, 76, 60, 0.3);
        }

        .btn-danger:hover {
            background: linear-gradient(135deg, #c0392b, #e74c3c);
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(231, 76, 60, 0.4);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            box-shadow: 0 2px 10px rgba(243, 156, 18, 0.3);
        }

        .btn-warning:hover {
            background: linear-gradient(135deg, #e67e22, #f39c12);
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(243, 156, 18, 0.4);
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.8rem;
        }

        /* Status Badges */
        .status-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-block;
            white-space: nowrap;
        }

        .status-active {
            background: rgba(39, 174, 96, 0.1);
            color: #27ae60;
            border: 1px solid rgba(39, 174, 96, 0.2);
        }

        .status-inactive {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.2);
        }

        .status-pending {
            background: rgba(243, 156, 18, 0.1);
            color: #f39c12;
            border: 1px solid rgba(243, 156, 18, 0.2);
        }

        .status-info {
            background: rgba(52, 152, 219, 0.1);
            color: #3498db;
            border: 1px solid rgba(52, 152, 219, 0.2);
        }

        /* Notificações */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            max-width: 400px;
            padding: 20px;
            border-radius: 12px;
            color: white;
            font-weight: 500;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            z-index: 3000;
            transform: translateX(100%);
            transition: all 0.3s ease;
        }

        .notification.show {
            transform: translateX(0);
        }

        .notification.success {
            background: linear-gradient(135deg, #27ae60, #229954);
        }

        .notification.error {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .notification.warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }

        .notification.info {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }

        /* Animações */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(52, 152, 219, 0.3);
            border-top: 3px solid #3498db;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        /* Responsivo */
        @media (max-width: 768px) {
            .admin-layout {
                flex-direction: column;
            }
            
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
            
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }
            
            .quick-actions {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }

            .page-title {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-title">Biblioteca Admin</div>
                <div class="sidebar-subtitle">Olá, <?php echo htmlspecialchars($_SESSION['usuario_nome']); ?>!</div>
            </div>
            <nav class="sidebar-menu">
                <a href="#dashboard" class="menu-item active" onclick="showSection('dashboard')">
                    <i>📊</i> Dashboard
                </a>
                <a href="#books" class="menu-item" onclick="showSection('books')">
                    <i>📖</i> Gerenciar Livros
                </a>
                <a href="#users" class="menu-item" onclick="showSection('users')">
                    <i>👥</i> Usuários
                </a>
                <a href="#reports" class="menu-item" onclick="showSection('reports')">
                    <i>📈</i> Relatórios
                </a>
                <a href="../index.php" class="menu-item">
                    <i>↩️</i> Voltar ao Site
                </a>
                <a href="../auth/logout.php" class="menu-item">
                    <i>🚪</i> Sair
                </a>
            </nav>
        </aside>

        <!-- Conteúdo Principal -->
        <main class="main-content">
            <!-- Dashboard -->
            <div id="dashboard-section" class="section active">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">Dashboard</h1>
                        <div class="breadcrumb">Painel Administrativo > Dashboard</div>
                    </div>
                    <div>
                        <span class="current-time" id="current-time"></span>
                    </div>
                </div>

                <!-- Cards de Estatísticas -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($total_livros); ?></div>
                        <div class="stat-label">Total de Livros</div>
                        <div class="stat-change positive">📚 Ativos no sistema</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-number"><?php echo number_format($total_usuarios); ?></div>
                        <div class="stat-label">Usuários Cadastrados</div>
                        <div class="stat-change positive">👥 Membros ativos</div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-number"><?php echo number_format($total_downloads); ?></div>
                        <div class="stat-label">Downloads Totais</div>
                        <div class="stat-change positive">🔥 Arquivos baixados</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-number"><?php echo number_format($total_visualizacoes); ?></div>
                        <div class="stat-label">Visualizações</div>
                        <div class="stat-change positive">👀 Leituras online</div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <a href="../index.php" class="quick-action">
                        <span class="quick-action-icon">➕</span>
                        <div class="quick-action-label">Adicionar Livro</div>
                    </a>
                    <div class="quick-action" onclick="showSection('users')">
                        <span class="quick-action-icon">👤</span>
                        <div class="quick-action-label">Ver Usuários</div>
                    </div>
                    <div class="quick-action" onclick="showSection('reports')">
                        <span class="quick-action-icon">📊</span>
                        <div class="quick-action-label">Relatórios</div>
                    </div>
                    <a href="../index.php" class="quick-action">
                        <span class="quick-action-icon">🏠</span>
                        <div class="quick-action-label">Ir ao Site</div>
                    </a>
                </div>

                <!-- Atividade Recente -->
                <div class="content-section">
                    <h3 class="section-title">Atividade Recente</h3>
                    <div class="section-content">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Data/Hora</th>
                                        <th>Usuário</th>
                                        <th>Ação</th>
                                        <th>Livro</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($atividades_recentes)): ?>
                                        <?php foreach (array_slice($atividades_recentes, 0, 10) as $atividade): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y H:i', strtotime($atividade['data_acesso'])); ?></td>
                                                <td><?php echo htmlspecialchars($atividade['usuario_nome']); ?></td>
                                                <td>
                                                    <span class="status-badge <?php echo $atividade['tipo_acesso'] == 'download' ? 'status-active' : 'status-pending'; ?>">
                                                        <?php echo $atividade['tipo_acesso'] == 'download' ? '🔥 Download' : '👀 Visualização'; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($atividade['livro_titulo']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" style="text-align: center; color: #666;">Nenhuma atividade registrada</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Livros Mais Populares -->
                <div class="content-section">
                    <h3 class="section-title">Livros Mais Populares</h3>
                    <div class="section-content">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Título</th>
                                        <th>Autor</th>
                                        <th>Categoria</th>
                                        <th>Downloads</th>
                                        <th>Visualizações</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($livros_populares)): ?>
                                        <?php foreach ($livros_populares as $livro): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($livro['titulo']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($livro['autor']); ?></td>
                                                <td><span class="status-badge status-pending"><?php echo htmlspecialchars($livro['categoria']); ?></span></td>
                                                <td><?php echo number_format($livro['total_downloads']); ?></td>
                                                <td><?php echo number_format($livro['total_visualizacoes']); ?></td>
                                                <td><strong><?php echo number_format($livro['total_downloads'] + $livro['total_visualizacoes']); ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; color: #666;">Nenhum livro encontrado</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Seção de Gerenciar Livros -->
            <div id="books-section" class="section">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">Gerenciar Livros</h1>
                        <div class="breadcrumb">Painel Administrativo > Livros</div>
                    </div>
                    <a href="../index.php" class="btn btn-primary">
                        Adicionar Livro
                    </a>
                </div>

                <div class="content-section">
                    <h3 class="section-title">Lista de Livros (<?php echo count($todos_livros); ?> livros)</h3>
                    <div class="section-content">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Título</th>
                                        <th>Autor</th>
                                        <th>Categoria</th>
                                        <th>Ano</th>
                                        <th>Downloads</th>
                                        <th>Visualizações</th>
                                        <th>Status</th>
                                        <th>Cadastrado por</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($todos_livros)): ?>
                                        <?php foreach ($todos_livros as $livro): ?>
                                            <tr>
                                                <td><?php echo str_pad($livro['idliv'], 3, '0', STR_PAD_LEFT); ?></td>
                                                <td><strong><?php echo htmlspecialchars($livro['titulo']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($livro['autor']); ?></td>
                                                <td><span class="status-badge status-pending"><?php echo htmlspecialchars($livro['categoria']); ?></span></td>
                                                <td><?php echo $livro['ano']; ?></td>
                                                <td><?php echo number_format($livro['total_downloads']); ?></td>
                                                <td><?php echo number_format($livro['total_visualizacoes']); ?></td>
                                                <td>
                                                    <span class="status-badge <?php echo $livro['ativo'] ? 'status-active' : 'status-inactive'; ?>">
                                                        <?php echo $livro['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($livro['usuario_nome']); ?></td>
                                                <td>
                                                    <a href="../view_book.php?id=<?php echo $livro['idliv']; ?>" class="btn btn-primary btn-sm" target="_blank">Ver</a>
                                                    <button class="btn <?php echo $livro['ativo'] ? 'btn-danger' : 'btn-success'; ?> btn-sm" onclick="toggleBookStatus(<?php echo $livro['idliv']; ?>, <?php echo $livro['ativo'] ? 'false' : 'true'; ?>)">
                                                        <?php echo $livro['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="10" style="text-align: center; color: #666;">Nenhum livro cadastrado</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Seção de Usuários -->
            <div id="users-section" class="section">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">Gerenciar Usuários</h1>
                        <div class="breadcrumb">Painel Administrativo > Usuários</div>
                    </div>
                </div>

                <div class="content-section">
                    <h3 class="section-title">Lista de Usuários (<?php echo count($todos_usuarios); ?> usuários)</h3>
                    <div class="section-content">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nome</th>
                                        <th>Email</th>
                                        <th>Tipo</th>
                                        <th>Status</th>
                                        <th>Livros</th>
                                        <th>Acessos</th>
                                        <th>Cadastro</th>
                                        <th>Último Login</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($todos_usuarios)): ?>
                                        <?php foreach ($todos_usuarios as $usuario): ?>
                                            <tr>
                                                <td><?php echo str_pad($usuario['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                                <td><strong><?php echo htmlspecialchars($usuario['nome']); ?></strong></td>
                                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                                <td>
                                                    <span class="status-badge <?php echo $usuario['tipo_usuario'] == 'admin' ? 'status-active' : 'status-pending'; ?>">
                                                        <?php echo $usuario['tipo_usuario'] == 'admin' ? 'Admin' : 'Usuário'; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="status-badge <?php echo $usuario['ativo'] ? 'status-active' : 'status-inactive'; ?>">
                                                        <?php echo $usuario['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                                    </span>
                                                </td>
                                                <td><?php echo number_format($usuario['total_livros']); ?></td>
                                                <td><?php echo number_format($usuario['total_acessos']); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($usuario['data_cadastro'])); ?></td>
                                                <td><?php echo $usuario['ultimo_login'] ? date('d/m/Y H:i', strtotime($usuario['ultimo_login'])) : 'Nunca'; ?></td>
                                                <td>
                                                    <?php if ($usuario['id'] != $_SESSION['usuario_id']): ?>
                                                        <button class="btn <?php echo $usuario['ativo'] ? 'btn-danger' : 'btn-success'; ?> btn-sm" onclick="toggleUserStatus(<?php echo $usuario['id']; ?>, <?php echo $usuario['ativo'] ? 'false' : 'true'; ?>)">
                                                            <?php echo $usuario['ativo'] ? 'Desativar' : 'Ativar'; ?>
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="status-badge status-active">Você</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="10" style="text-align: center; color: #666;">Nenhum usuário encontrado</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Seção de Relatórios -->
            <div id="reports-section" class="section">
                <div class="page-header">
                    <h1 class="page-title">Relatórios</h1>
                    <div class="breadcrumb">Painel Administrativo > Relatórios</div>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo number_format($total_livros + $total_usuarios); ?></div>
                        <div class="stat-label">Total de Itens</div>
                        <div class="stat-change positive">Livros + Usuários</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-number"><?php echo $total_livros > 0 ? number_format($total_downloads / $total_livros, 1) : '0'; ?></div>
                        <div class="stat-label">Média Downloads/Livro</div>
                        <div class="stat-change positive">Por livro cadastrado</div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-number"><?php echo $total_usuarios > 0 ? number_format(($total_downloads + $total_visualizacoes) / $total_usuarios, 1) : '0'; ?></div>
                        <div class="stat-label">Atividade/Usuário</div>
                        <div class="stat-change positive">Acessos por usuário</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-number"><?php echo number_format($total_downloads + $total_visualizacoes); ?></div>
                        <div class="stat-label">Total de Acessos</div>
                        <div class="stat-change positive">Downloads + Visualizações</div>
                    </div>
                </div>

                <div class="content-section">
                    <h3 class="section-title">Usuários Mais Ativos</h3>
                    <div class="section-content">
                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Posição</th>
                                        <th>Usuário</th>
                                        <th>Email</th>
                                        <th>Total de Acessos</th>
                                        <th>Atividade</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($usuarios_ativos)): ?>
                                        <?php foreach (array_slice($usuarios_ativos, 0, 10) as $index => $usuario): ?>
                                            <tr>
                                                <td><strong><?php echo $index + 1; ?>º</strong></td>
                                                <td><?php echo htmlspecialchars($usuario['nome']); ?></td>
                                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                                <td><?php echo number_format($usuario['total_acessos']); ?></td>
                                                <td>
                                                    <span class="status-badge <?php echo $usuario['total_acessos'] > 10 ? 'status-active' : ($usuario['total_acessos'] > 5 ? 'status-pending' : 'status-inactive'); ?>">
                                                        <?php 
                                                        if ($usuario['total_acessos'] > 10) echo 'Muito Ativo';
                                                        elseif ($usuario['total_acessos'] > 5) echo 'Ativo';
                                                        else echo 'Pouco Ativo';
                                                        ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" style="text-align: center; color: #666;">Nenhuma atividade registrada</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="content-section">
                    <h3 class="section-title">Exportar Dados</h3>
                    <div class="section-content">
                        <div class="quick-actions">
                            <div class="quick-action" onclick="exportData('books')">
                                <span class="quick-action-icon">📚</span>
                                <div class="quick-action-label">Exportar Livros</div>
                            </div>
                            <div class="quick-action" onclick="exportData('users')">
                                <span class="quick-action-icon">👥</span>
                                <div class="quick-action-label">Exportar Usuários</div>
                            </div>
                            <div class="quick-action" onclick="exportData('activity')">
                                <span class="quick-action-icon">📊</span>
                                <div class="quick-action-label">Exportar Atividades</div>
                            </div>
                            <div class="quick-action" onclick="cleanupSystem()">
                                <span class="quick-action-icon">🧹</span>
                                <div class="quick-action-label">Limpeza do Sistema</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Navegação entre seções
        function showSection(sectionName) {
            // Ocultar todas as seções
            document.querySelectorAll('.section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Remover classe active de todos os itens do menu
            document.querySelectorAll('.menu-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Mostrar seção selecionada
            const targetSection = document.getElementById(sectionName + '-section');
            if (targetSection) {
                targetSection.classList.add('active');
            }
            
            // Adicionar classe active ao item do menu clicado
            if (event && event.target) {
                event.target.classList.add('active');
            }
        }

        // Atualizar horário atual
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleString('pt-BR', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
            const timeElement = document.getElementById('current-time');
            if (timeElement) {
                timeElement.textContent = timeString;
            }
        }

        // Sistema de notificações
        function showNotification(message, type = 'info') {
            // Remover notificações existentes
            const existingNotifications = document.querySelectorAll('.notification');
            existingNotifications.forEach(notification => {
                notification.remove();
            });

            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.classList.add('show');
            }, 100);
            
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.parentNode.removeChild(notification);
                    }
                }, 300);
            }, 4000);
        }

        // Alternar status do livro
        function toggleBookStatus(bookId, newStatus) {
            const action = newStatus === 'true' ? 'ativar' : 'desativar';
            if (confirm(`Tem certeza que deseja ${action} este livro?`)) {
                fetch('ajax_admin.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=toggle_book&book_id=${bookId}&status=${newStatus}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification('Erro: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    showNotification('Erro ao processar solicitação', 'error');
                });
            }
        }

        // Alternar status do usuário
        function toggleUserStatus(userId, newStatus) {
            const action = newStatus === 'true' ? 'ativar' : 'desativar';
            if (confirm(`Tem certeza que deseja ${action} este usuário?`)) {
                fetch('ajax_admin.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=toggle_user&user_id=${userId}&status=${newStatus}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showNotification('Erro: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    showNotification('Erro ao processar solicitação', 'error');
                });
            }
        }

        // Exportar dados
        function exportData(type) {
            showNotification(`Exportando dados de ${type}...`, 'info');
            
            fetch('ajax_admin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=export_data&type=${type}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(`Dados de ${type} exportados com sucesso!`, 'success');
                    
                    // Criar download do arquivo
                    const blob = new Blob([atob(data.data)], { type: 'text/csv' });
                    const url = window.URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = data.filename;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                } else {
                    showNotification('Erro: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                showNotification('Erro ao exportar dados', 'error');
            });
        }

        // Limpeza do sistema
        function cleanupSystem() {
            if (confirm('Tem certeza que deseja executar a limpeza do sistema? Esta ação removerá registros antigos e não pode ser desfeita.')) {
                showNotification('Iniciando limpeza do sistema...', 'warning');
                
                fetch('ajax_admin.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=cleanup_system'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                    } else {
                        showNotification('Erro: ' + data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    showNotification('Erro ao executar limpeza', 'error');
                });
            }
        }

        // Inicialização
        document.addEventListener('DOMContentLoaded', function() {
            // Atualizar horário
            updateTime();
            setInterval(updateTime, 60000);

            // Adicionar animações aos cards
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach((card, index) => {
                card.style.animation = `fadeIn 0.6s ease ${index * 0.1}s both`;
            });
        });

        // Auto-refresh das estatísticas a cada 5 minutos
        setInterval(() => {
            fetch('ajax_admin.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=get_stats'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Atualizar estatísticas na tela
                    console.log('Estatísticas atualizadas');
                }
            })
            .catch(error => {
                console.error('Erro ao atualizar estatísticas:', error);
            });
        }, 300000); // 5 minutos
    </script>
</body>
</html>