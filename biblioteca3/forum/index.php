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

// Buscar tópicos do fórum
$categoria = $_GET['categoria'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT t.*, u.nome as autor_nome, u.foto_perfil as autor_foto
        FROM forum_topicos t
        LEFT JOIN usuarios u ON t.usuario_id = u.id
        WHERE t.status IN ('ativo', 'fechado')";

$params = [];

if ($categoria && $categoria !== 'todas') {
    $sql .= " AND t.categoria = ?";
    $params[] = $categoria;
}

if ($search) {
    $sql .= " AND (t.titulo LIKE ? OR t.descricao LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY t.fixado DESC, t.data_atualizacao DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$topicos = $stmt->fetchAll();

// Buscar categorias disponíveis
$stmt = $pdo->prepare("SELECT DISTINCT categoria FROM forum_topicos ORDER BY categoria");
$stmt->execute();
$categorias = $stmt->fetchAll(PDO::FETCH_COLUMN);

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
    <title>Fórum Literário - Biblioteca Digital</title>
    <link href="https://fonts.googleapis.com/css2?family=Crimson+Text:ital,wght@0,400;0,600;1,400&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <style>
        :root {
            /* Cores principais - paleta literária refinada */
            --primary-dark: #2c1810;
            --primary-warm: #4a3728;
            --accent-gold: #d4a574;
            --accent-light: #f4e6d3;
            --literary-red: #8b2635;
            --literary-green: #5d7c54;
            --success: #22c55e;
            --warning: #f59e0b;
            --danger: #ef4444;
            
            /* Tons neutros */
            --gray-50: #fefefe;
            --gray-100: #f8f7f5;
            --gray-200: #e8e5e0;
            --gray-300: #d6d1c8;
            --gray-400: #b8b0a2;
            --gray-500: #8b8578;
            --gray-600: #6b6356;
            --gray-700: #4d4739;
            --gray-800: #3a352a;
            --gray-900: #2d2822;
            
            /* Sombras */
            --shadow-subtle: 0 1px 3px rgba(44, 24, 16, 0.08);
            --shadow-soft: 0 4px 12px rgba(44, 24, 16, 0.12);
            --shadow-medium: 0 8px 24px rgba(44, 24, 16, 0.15);
            --shadow-strong: 0 16px 40px rgba(44, 24, 16, 0.2);
            
            /* Tipografia */
            --font-serif: 'Crimson Text', Georgia, serif;
            --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            
            /* Layout */
            --border-radius: 12px;
            --border-radius-lg: 20px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --max-width: 1200px;
        }

        body {
            font-family: var(--font-sans);
            background: linear-gradient(135deg, #f8f7f5 0%, #e8e5e0 100%);
            color: var(--gray-800);
            line-height: 1.6;
            min-height: 100vh;
            padding-top: var(--header-height, 80px);
        }

        .main-container {
            max-width: var(--max-width);
            margin: 0 auto;
            padding: 2rem;
        }

        /* Hero do fórum - elegante e literário */
        .forum-hero {
            background: linear-gradient(135deg, white 0%, var(--gray-50) 100%);
            border-radius: var(--border-radius-lg);
            padding: 3rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
            text-align: center;
            position: relative;
            overflow: hidden;
            border: 1px solid var(--gray-200);
        }

        .forum-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--accent-gold) 0%, var(--literary-red) 50%, var(--literary-green) 100%);
        }

        .hero-content h1 {
            font-family: var(--font-serif);
            font-size: 2.5rem;
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 1rem;
            position: relative;
        }

        .hero-content p {
            font-size: 1.125rem;
            color: var(--gray-600);
            margin-bottom: 0;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Seção de filtros - refinada */
        .filters-section {
            background: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--gray-200);
        }

        .filters-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            gap: 2rem;
        }

        .filters-title {
            font-family: var(--font-serif);
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--primary-dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .search-container {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .search-wrapper {
            position: relative;
            flex: 1;
            min-width: 320px;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid var(--gray-200);
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            transition: var(--transition);
            background: var(--gray-50);
        }

        .search-input:focus {
            border-color: var(--accent-gold);
            outline: none;
            background: white;
            box-shadow: 0 0 0 3px rgba(212, 165, 116, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
        }

        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 0.75rem 1.25rem;
            border-radius: var(--border-radius);
            background: var(--gray-100);
            color: var(--gray-600);
            text-decoration: none;
            border: 2px solid transparent;
            transition: var(--transition);
            font-weight: 500;
            font-size: 0.875rem;
        }

        .filter-tab:hover {
            background: var(--accent-light);
            color: var(--primary-warm);
            border-color: var(--accent-gold);
        }

        .filter-tab.active {
            background: linear-gradient(135deg, var(--accent-gold) 0%, #e6bc7f 100%);
            color: white;
            border-color: transparent;
            box-shadow: var(--shadow-subtle);
        }

        /* Cards de tópicos - design literário */
        .topic-card {
            background: white;
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-soft);
            border: 1px solid var(--gray-200);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .topic-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, var(--accent-gold) 0%, var(--literary-red) 100%);
        }

        .topic-card.pinned::before {
            background: linear-gradient(180deg, var(--warning) 0%, #f59e0b 100%);
        }

        .topic-card.closed::before {
            background: linear-gradient(180deg, var(--gray-400) 0%, var(--gray-500) 100%);
        }

        .topic-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-medium);
            border-color: var(--accent-gold);
        }

        .topic-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .topic-title {
            font-family: var(--font-serif);
            font-size: 1.375rem;
            font-weight: 600;
            color: var(--primary-dark);
            text-decoration: none;
            flex: 1;
            line-height: 1.4;
            transition: var(--transition);
        }

        .topic-title:hover {
            color: var(--literary-red);
        }

        .topic-badges {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-left: 1rem;
        }

        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .badge.category {
            background: linear-gradient(135deg, var(--literary-green) 0%, #6d8c64 100%);
            color: white;
        }

        .badge.pinned {
            background: linear-gradient(135deg, var(--warning) 0%, #f59e0b 100%);
            color: white;
        }

        .badge.closed {
            background: linear-gradient(135deg, var(--gray-500) 0%, var(--gray-600) 100%);
            color: white;
        }

        .topic-excerpt {
            color: var(--gray-600);
            margin: 1rem 0;
            line-height: 1.7;
            font-size: 0.95rem;
        }

        .topic-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
            font-size: 0.875rem;
        }

        .topic-author {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--gray-600);
        }

        .author-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent-gold) 0%, var(--literary-red) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.875rem;
            border: 2px solid var(--gray-100);
            object-fit: cover;
        }

        .author-info {
            display: flex;
            flex-direction: column;
        }

        .author-name {
            font-weight: 600;
            color: var(--primary-dark);
        }

        .author-time {
            color: var(--gray-500);
            font-size: 0.75rem;
        }

        .topic-status {
            color: var(--gray-500);
            font-size: 0.875rem;
        }

        /* Estados vazios - elegante */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--gray-600);
        }

        .empty-state i {
            font-size: 4rem;
            color: var(--gray-300);
            margin-bottom: 1.5rem;
        }

        .empty-state h3 {
            font-family: var(--font-serif);
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--primary-dark);
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            max-width: 400px;
            margin: 0 auto;
        }

        .empty-state a {
            color: var(--literary-red);
            text-decoration: none;
            font-weight: 600;
        }

        .empty-state a:hover {
            text-decoration: underline;
        }

        /* Aviso de banimento */
        .ban-notice {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.05) 100%);
            border: 1px solid rgba(239, 68, 68, 0.2);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 2rem;
            border-left: 4px solid var(--danger);
        }

        .ban-notice h3 {
            color: var(--danger);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-family: var(--font-serif);
        }

        .ban-notice p {
            color: #991b1b;
            margin-bottom: 0.5rem;
        }

        /* Botão flutuante - estilo literário */
        .fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, var(--literary-red) 0%, #a03046 100%);
            color: white;
            border: none;
            border-radius: 50%;
            box-shadow: var(--shadow-strong);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            transition: var(--transition);
            z-index: 100;
        }

        .fab:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 20px 48px rgba(139, 38, 53, 0.4);
        }

        .fab:active {
            transform: translateY(0) scale(0.95);
        }

        /* Botões gerais */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-weight: 600;
            font-size: 0.875rem;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--literary-red) 0%, #a03046 100%);
            color: white;
            box-shadow: var(--shadow-subtle);
        }

        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-soft);
        }

        .btn-secondary {
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-300);
        }

        .btn-secondary:hover {
            background: var(--gray-200);
            border-color: var(--gray-400);
        }

        /* Responsividade */
        @media (max-width: 768px) {
            .main-container {
                padding: 1rem;
            }

            .forum-hero {
                padding: 2rem;
            }

            .hero-content h1 {
                font-size: 2rem;
            }

            .filters-header {
                flex-direction: column;
                gap: 1rem;
                align-items: stretch;
            }

            .search-wrapper {
                min-width: auto;
                width: 100%;
            }

            .topic-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }

            .topic-badges {
                margin-left: 0;
            }

            .topic-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.75rem;
            }

            .fab {
                bottom: 1rem;
                right: 1rem;
                width: 56px;
                height: 56px;
                font-size: 1.1rem;
            }
        }

        /* Animações sutis */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .topic-card {
            animation: fadeInUp 0.6s ease-out;
        }

        .topic-card:nth-child(2n) {
            animation-delay: 0.1s;
        }

        .topic-card:nth-child(3n) {
            animation-delay: 0.2s;
        }
    </style>
</head>
<body>
    <!-- Header Original (mantido do sistema existente) -->
    <header class="biblioteca-header">
        <div class="header-container">
            <!-- Logo e Brand -->
            <div class="brand-section">
                <a href="../index.php" class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-book-open"></i>
                        <div class="logo-sparkle"></div>
                    </div>
                    <div class="logo-text">
                        <span class="logo-title">Biblioteca</span>
                        <span class="logo-subtitle">Digital</span>
                    </div>
                </a>
            </div>

            <!-- Menu de Navegação -->
            <nav class="main-navigation">
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link active">
                            <i class="fas fa-comments"></i>
                            <span>Comunidade</span>
                        </a>
                    </li>
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <li class="nav-item">
                            <a href="../auth/favorites.php" class="nav-link">
                                <i class="fas fa-heart"></i>
                                <span>Favoritos</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>

            <!-- Seção do Usuário -->
            <div class="user-section">
                <!-- Busca Rápida -->
                <div class="quick-search">
                    <form method="GET" class="search-wrapper">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="search" class="search-input" 
                               placeholder="Buscar tópicos..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="categoria" value="<?php echo htmlspecialchars($categoria); ?>">
                        <button class="search-btn" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>

                <!-- Menu do Usuário -->
                <div class="user-menu">
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <!-- Usuário Logado -->
                        <div class="user-profile logged-in">
                            <div class="user-info">
                                <span class="user-greeting">Olá,</span>
                                <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></span>
                            </div>
                            <div class="user-avatar-container">
                                <img src="<?php echo function_exists('getUserPhoto') ? getUserPhoto($_SESSION['foto_perfil'] ?? null) : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['usuario_nome']) . '&background=3498db&color=fff'; ?>" 
                                     alt="Avatar" class="user-avatar">
                                <div class="status-indicator online"></div>
                            </div>
                            <div class="user-dropdown">
                                <div class="dropdown-header">
                                    <div class="user-details">
                                        <strong><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></strong>
                                        <span><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Email não disponível'); ?></span>
                                    </div>
                                </div>
                                <div class="dropdown-menu">
                                    <a href="../auth/profile.php" class="dropdown-item">
                                        <i class="fas fa-user"></i>
                                        Perfil
                                    </a>
                                    <a href="../auth/favorites.php" class="dropdown-item">
                                        <i class="fas fa-heart"></i>
                                        Favoritos
                                    </a>
                                    <?php if (function_exists('isAdmin') && isAdmin()): ?>
                                        <div class="dropdown-divider"></div>
                                        <a href="../admin/painel.php" class="dropdown-item admin-only">
                                            <i class="fas fa-shield-alt"></i>
                                            Administração
                                        </a>
                                    <?php endif; ?>
                                    <div class="dropdown-divider"></div>
                                    <a href="../auth/logout.php" class="dropdown-item logout">
                                        <i class="fas fa-sign-out-alt"></i>
                                        Sair
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Usuário Não Logado -->
                        <div class="auth-buttons logged-out">
                            <a href="../auth/login.php" class="btn btn-outline">
                                <i class="fas fa-sign-in-alt"></i>
                                Entrar
                            </a>
                            <a href="../auth/register.php" class="btn btn-primary">
                                <i class="fas fa-user-plus"></i>
                                Cadastrar
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Menu Mobile Toggle -->
                <button class="mobile-menu-toggle">
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                    <span class="hamburger-line"></span>
                </button>
            </div>
        </div>

        <!-- Menu Mobile Overlay -->
        <div class="mobile-menu-overlay">
            <div class="mobile-menu-content">
                <div class="mobile-menu-header">
                    <div class="mobile-logo">
                        <i class="fas fa-book-open"></i>
                        <span>Biblioteca Digital</span>
                    </div>
                    <button class="mobile-menu-close">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <!-- Busca Mobile -->
                <div class="mobile-search">
                    <form method="GET" class="mobile-search-form">
                        <div class="mobile-search-wrapper">
                            <i class="fas fa-search mobile-search-icon"></i>
                            <input type="text" name="search" class="mobile-search-input" 
                                   placeholder="Buscar tópicos..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                            <input type="hidden" name="categoria" value="<?php echo htmlspecialchars($categoria); ?>">
                            <button class="mobile-search-btn" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
                
                <nav class="mobile-navigation">
                    <a href="../index.php" class="mobile-nav-link">
                        <i class="fas fa-books"></i>
                        <span>Acervo</span>
                    </a>
                    <a href="index.php" class="mobile-nav-link active">
                        <i class="fas fa-comments"></i>
                        <span>Comunidade</span>
                    </a>
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <a href="../auth/favorites.php" class="mobile-nav-link">
                            <i class="fas fa-heart"></i>
                            <span>Favoritos</span>
                        </a>
                    <?php endif; ?>
                </nav>

                <div class="mobile-user-section">
                    <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>
                        <div class="mobile-user-info">
                            <div class="mobile-avatar">
                                <img src="<?php echo function_exists('getUserPhoto') ? getUserPhoto($_SESSION['foto_perfil'] ?? null) : 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['usuario_nome']) . '&background=3498db&color=fff'; ?>" 
                                     alt="Avatar">
                            </div>
                            <div class="mobile-user-details">
                                <strong><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></strong>
                                <span><?php echo htmlspecialchars($_SESSION['usuario_email'] ?? 'Email não disponível'); ?></span>
                            </div>
                        </div>
                        
                        <div class="mobile-user-actions">
                            <a href="../auth/profile.php" class="mobile-action-btn">
                                <i class="fas fa-user"></i>
                                Perfil
                            </a>
                            <?php if (function_exists('isAdmin') && isAdmin()): ?>
                                <a href="../admin/painel.php" class="mobile-action-btn">
                                    <i class="fas fa-shield-alt"></i>
                                    Administração
                                </a>
                            <?php endif; ?>
                            <a href="../auth/logout.php" class="mobile-action-btn logout">
                                <i class="fas fa-sign-out-alt"></i>
                                Sair
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="mobile-user-actions">
                            <a href="../auth/login.php" class="mobile-action-btn">
                                <i class="fas fa-sign-in-alt"></i>
                                Entrar
                            </a>
                            <a href="../auth/register.php" class="mobile-action-btn">
                                <i class="fas fa-user-plus"></i>
                                Cadastrar
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <div class="main-container">
        <!-- Hero do Fórum -->
        <div class="forum-hero">
            <div class="hero-content">
                <h1>
                    <i class="fas fa-feather-alt" style="margin-right: 0.75rem; color: var(--accent-gold);"></i>
                    Fórum Literário
                </h1>
                <p>Um espaço dedicado às paixões literárias, onde leitores se encontram para compartilhar descobertas, debates profundos e o amor pelos livros</p>
            </div>
        </div>

        <!-- Aviso de banimento -->
        <?php if ($usuario_banido): ?>
            <div class="ban-notice">
                <h3><i class="fas fa-exclamation-triangle"></i> Usuário Banido</h3>
                <p><strong>Motivo:</strong> <?php echo htmlspecialchars($usuario_banido['motivo']); ?></p>
                <?php if ($usuario_banido['tipo_ban'] === 'temporario'): ?>
                    <p><strong>Ban expira em:</strong> <?php echo date('d/m/Y H:i', strtotime($usuario_banido['data_fim'])); ?></p>
                <?php else: ?>
                    <p><strong>Ban permanente</strong> - Entre em contato com a administração se necessário.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="filters-section">
            <div class="filters-header">
                <h3 class="filters-title">
                    <i class="fas fa-layer-group"></i>
                    Categorias Literárias
                </h3>
                <form method="GET" class="search-container">
                    <div class="search-wrapper">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" name="search" class="search-input" 
                               placeholder="Buscar por título, autor ou tema..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="categoria" value="<?php echo htmlspecialchars($categoria); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                        Buscar
                    </button>
                </form>
            </div>
            
            <div class="filter-tabs">
                <a href="?" class="filter-tab <?php echo !$categoria || $categoria === 'todas' ? 'active' : ''; ?>">
                    Todas as Discussões
                </a>
                <?php foreach ($categorias as $cat): ?>
                    <a href="?categoria=<?php echo urlencode($cat); ?>" 
                       class="filter-tab <?php echo $categoria === $cat ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Lista de Tópicos -->
        <?php if (empty($topicos)): ?>
            <div class="empty-state">
                <i class="fas fa-book-open"></i>
                <h3>Nenhum tópico encontrado</h3>
                <p>
                    <?php if ($search || $categoria): ?>
                        Tente ajustar sua pesquisa ou <a href="index.php">ver todas as discussões</a>.
                    <?php else: ?>
                        Seja o primeiro a iniciar uma discussão literária!
                    <?php endif; ?>
                </p>
                <?php if (isLoggedIn() && !$usuario_banido): ?>
                    <div style="margin-top: 1.5rem;">
                        <a href="criar_topico.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i>
                            Criar Primeiro Tópico
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($topicos as $topico): ?>
                <div class="topic-card <?php echo $topico['fixado'] ? 'pinned' : ''; ?> <?php echo $topico['status'] === 'fechado' ? 'closed' : ''; ?>">
                    <div class="topic-header">
                        <a href="topico.php?id=<?php echo $topico['id']; ?>" class="topic-title">
                            <?php echo htmlspecialchars($topico['titulo']); ?>
                        </a>
                        <div class="topic-badges">
                            <?php if ($topico['fixado']): ?>
                                <span class="badge pinned">Fixado</span>
                            <?php endif; ?>
                            <?php if ($topico['status'] === 'fechado'): ?>
                                <span class="badge closed">Fechado</span>
                            <?php endif; ?>
                            <span class="badge category"><?php echo htmlspecialchars($topico['categoria']); ?></span>
                        </div>
                    </div>
                    
                    <div class="topic-excerpt">
                        <?php echo htmlspecialchars(substr($topico['descricao'], 0, 200)) . (strlen($topico['descricao']) > 200 ? '...' : ''); ?>
                    </div>
                    
                    <div class="topic-meta">
                        <div class="topic-author">
                            <?php if ($topico['autor_foto'] && file_exists('../' . $topico['autor_foto'])): ?>
                                <img src="../<?php echo htmlspecialchars($topico['autor_foto']); ?>" alt="Avatar" class="author-avatar">
                            <?php else: ?>
                                <div class="author-avatar">
                                    <?php echo strtoupper(substr($topico['autor_nome'], 0, 2)); ?>
                                </div>
                            <?php endif; ?>
                            <div class="author-info">
                                <div class="author-name"><?php echo htmlspecialchars($topico['autor_nome']); ?></div>
                                <div class="author-time"><?php echo date('d/m/Y H:i', strtotime($topico['data_criacao'])); ?></div>
                            </div>
                        </div>
                        <div class="topic-status">
                            <?php if ($topico['status'] === 'fechado'): ?>
                                <i class="fas fa-lock"></i> Discussão fechada
                            <?php else: ?>
                                <i class="fas fa-comments"></i> Aberto para discussão
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Botão flutuante para criar tópico -->
    <?php if (isLoggedIn() && !$usuario_banido): ?>
        <button class="fab" onclick="window.location.href='criar_topico.php'" title="Criar Nova Discussão">
            <i class="fas fa-feather-alt"></i>
        </button>
    <?php endif; ?>

    <script>
        // Animação suave para os cards
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Aplicar animações aos cards
        document.querySelectorAll('.topic-card').forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(30px)';
            card.style.transition = `all 0.6s ease ${index * 0.1}s`;
            observer.observe(card);
        });

        // Funcionalidade da busca
        const searchInput = document.querySelector('.search-input');
        if (searchInput) {
            searchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.target.form.submit();
                }
            });
        }

        // Funcionalidade dos filtros
        document.querySelectorAll('.filter-tab').forEach(tab => {
            tab.addEventListener('click', (e) => {
                // Remove active de todos
                document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
                
                // Adiciona active ao clicado
                tab.classList.add('active');
            });
        });

        // Efeito de hover nos cards
        document.querySelectorAll('.topic-card').forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-8px)';
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'translateY(0)';
            });
        });

        // Smooth scroll para links internos
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Destacar termo de busca nos resultados
        const searchTerm = '<?php echo addslashes($search); ?>';
        if (searchTerm) {
            document.querySelectorAll('.topic-title, .topic-excerpt').forEach(element => {
                const text = element.textContent;
                const regex = new RegExp(`(${searchTerm})`, 'gi');
                if (regex.test(text)) {
                    element.innerHTML = text.replace(regex, '<mark style="background: var(--accent-light); color: var(--primary-dark); padding: 2px 4px; border-radius: 4px;">$1</mark>');
                }
            });
        }
    </script>
</body>
</html>